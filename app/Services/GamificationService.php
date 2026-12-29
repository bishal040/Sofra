<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\DeliveryStatus;
use App\Enums\DonorType;
use App\Enums\PointStatus;
use App\Enums\UserRole;
use App\Models\Badge;
use App\Models\BadgeAward;
use App\Models\Claim;
use App\Models\DeliveryAssignment;
use App\Models\LeaderboardCache;
use App\Models\Level;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Levels & milestone badges (F-11) and dynamic cached leaderboard (F-12).
 */
class GamificationService
{
    public const PUBLIC_LIMIT = 50;

    public function __construct(
        private readonly NotificationEngine $notifications,
    ) {}

    /**
     * Recompute user's effective points from the append-only ledger, update level,
     * fire level-up notification if increased, and award any newly earned milestone badges.
     */
    public function syncUserPointsAndProgression(User $user): void
    {
        $total = (int) PointTransaction::query()
            ->where('user_id', $user->id)
            ->whereIn('status', PointStatus::effectiveValues())
            ->sum('points');

        $total = max(0, $total);
        $oldLevelId = $user->level_id;
        $oldMinPoints = $user->level?->min_points ?? -1;

        $newLevel = $this->resolveLevel($total);

        $user->forceFill([
            'total_points' => $total,
            'level_id' => $newLevel?->id,
        ])->save();

        // F-11: level-up triggers notification
        if ($newLevel && $newLevel->id !== $oldLevelId && $newLevel->min_points > $oldMinPoints && $oldMinPoints >= 0) {
            $this->notifications->send($user, 'gamification.level_up', [
                'level' => $newLevel->name,
                'points' => $total,
            ], route('points.index'));
        }

        $this->evaluateMilestoneBadges($user);
    }

    /**
     * Derive level from DB thresholds (never hard-coded, F-11).
     */
    public function resolveLevel(int $points): ?Level
    {
        return Level::query()
            ->where('min_points', '<=', $points)
            ->where(function ($q) use ($points) {
                $q->whereNull('max_points')->orWhere('max_points', '>=', $points);
            })
            ->orderByDesc('min_points')
            ->first()
            ?? Level::query()->orderBy('min_points')->first();
    }

    /**
     * Idempotent milestone badge awarding (F-11).
     */
    public function evaluateMilestoneBadges(User $user): void
    {
        $badges = Badge::query()->where('active', true)->get();
        if ($badges->isEmpty()) {
            return;
        }

        $donationCount = Claim::query()
            ->where('status', ClaimStatus::Fulfilled->value)
            ->whereHas('listing', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $mealsShared = (float) Claim::query()
            ->where('status', ClaimStatus::Fulfilled->value)
            ->whereHas('listing', fn ($q) => $q->where('user_id', $user->id))
            ->sum('quantity_claimed');

        $deliveries = DeliveryAssignment::query()
            ->where('volunteer_id', $user->id)
            ->where('status', DeliveryStatus::Delivered->value)
            ->count();

        $streakDays = $this->longestDonationStreak($user);

        foreach ($badges as $badge) {
            $metric = match ($badge->criteria_type) {
                'donation_count' => $donationCount,
                'meals_shared' => $mealsShared,
                'streak_days' => $streakDays,
                'deliveries' => $deliveries,
                default => 0,
            };

            if ($metric >= $badge->criteria_value) {
                $award = BadgeAward::firstOrCreate(
                    ['user_id' => $user->id, 'badge_id' => $badge->id],
                    ['awarded_at' => now()],
                );

                if ($award->wasRecentlyCreated) {
                    $this->notifications->send($user, 'gamification.badge', [
                        'badge' => $badge->name,
                    ], route('badges.index'));
                }
            }
        }
    }

    /**
     * Compute longest consecutive-day donation streak for a user.
     */
    public function longestDonationStreak(User $user): int
    {
        $dates = Claim::query()
            ->where('status', ClaimStatus::Fulfilled->value)
            ->whereHas('listing', fn ($q) => $q->where('user_id', $user->id))
            ->whereNotNull('fulfilled_at')
            ->pluck('fulfilled_at')
            ->map(fn ($dt) => Carbon::parse($dt)->toDateString())
            ->unique()
            ->sort()
            ->values();

        if ($dates->isEmpty()) {
            return 0;
        }

        $longest = 1;
        $current = 1;
        for ($i = 1; $i < $dates->count(); $i++) {
            $prev = Carbon::parse($dates[$i - 1]);
            $curr = Carbon::parse($dates[$i]);
            if ($prev->diffInDays($curr) === 1) {
                $current++;
                $longest = max($longest, $current);
            } else {
                $current = 1;
            }
        }

        return $longest;
    }

    /**
     * F-12: Refresh all cached leaderboard combinations (called every 15 min by RefreshLeaderboardCacheJob).
     */
    public function refreshAllLeaderboards(): void
    {
        $periods = ['week', 'month', 'all'];
        $categories = ['all', 'restaurant', 'household', 'volunteer'];

        foreach ($periods as $period) {
            foreach ($categories as $category) {
                $this->refreshLeaderboard($period, $category);
            }
        }
    }

    /**
     * Compute and persist top-50 leaderboard for one period + category (F-12).
     *
     * @return array<int, array<string, mixed>>
     */
    public function refreshLeaderboard(string $period = 'all', string $category = 'all'): array
    {
        $since = match ($period) {
            'week' => now()->subDays(7),
            'month' => now()->subDays(30),
            default => null,
        };

        $txQuery = PointTransaction::query()
            ->select('user_id', DB::raw('SUM(points) as period_points'))
            ->whereIn('status', PointStatus::effectiveValues())
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id');

        $usersQuery = User::query()
            ->select([
                'users.id', 'users.name', 'users.display_name', 'users.role', 'users.donor_type',
                'users.anonymous_leaderboard', 'users.anonymous_alias', 'users.level_id',
                DB::raw('COALESCE(pts.period_points, 0) as period_points'),
            ])
            ->with('level:id,name,badge_icon')
            ->joinSub($txQuery, 'pts', 'pts.user_id', '=', 'users.id')
            ->where('pts.period_points', '>', 0);

        match ($category) {
            'restaurant' => $usersQuery->where('users.role', UserRole::Donor->value)->where('users.donor_type', DonorType::Restaurant->value),
            'household' => $usersQuery->where('users.role', UserRole::Donor->value)->where('users.donor_type', DonorType::Household->value),
            'volunteer' => $usersQuery->where('users.role', UserRole::Volunteer->value),
            default => $usersQuery->whereIn('users.role', [UserRole::Donor->value, UserRole::Volunteer->value]),
        };

        $rows = $usersQuery->orderByDesc('period_points')->limit(self::PUBLIC_LIMIT)->get();

        $entries = $rows->values()->map(function ($u, int $idx) {
            return [
                'rank' => $idx + 1,
                'user_id' => $u->id,
                'display_name' => $u->publicName(),
                'anonymous' => (bool) $u->anonymous_leaderboard,
                'role' => $u->role?->value,
                'donor_type' => $u->donor_type?->value,
                'level' => $u->level?->name ?? 'Bronze',
                'level_icon' => $u->level?->badge_icon ?? '🥉',
                'points' => (int) $u->period_points,
            ];
        })->all();

        LeaderboardCache::updateOrCreate(
            ['period' => $period, 'category' => $category],
            ['entries' => $entries, 'refreshed_at' => now()],
        );

        return $entries;
    }

    /**
     * F-12: Update a user's anonymous leaderboard display preference and refresh caches.
     */
    public function updateLeaderboardPrivacy(User $user, bool $anonymous, ?string $alias = null): User
    {
        $user->forceFill([
            'anonymous_leaderboard' => $anonymous,
            'anonymous_alias' => $alias ? trim($alias) : null,
        ])->save();

        $this->refreshAllLeaderboards();

        return $user->fresh();
    }

    /**
     * Get cached leaderboard + own rank if user is outside top 50 (F-12).
     *
     * @return array{entries: array<int, array<string, mixed>>, refreshed_at: ?Carbon, own_rank: ?array<string, mixed>}
     */
    public function getLeaderboard(string $period = 'all', string $category = 'all', ?User $viewer = null): array
    {
        $cache = LeaderboardCache::query()
            ->where('period', $period)
            ->where('category', $category)
            ->first();

        if (! $cache || $cache->refreshed_at->lt(now()->subMinutes(15))) {
            $entries = $this->refreshLeaderboard($period, $category);
            $refreshedAt = now();
        } else {
            $entries = $cache->entries ?? [];
            $refreshedAt = $cache->refreshed_at;
        }

        $ownRank = null;
        if ($viewer) {
            $found = collect($entries)->firstWhere('user_id', $viewer->id);
            if ($found) {
                $ownRank = $found;
            } else {
                $ownRank = $this->computeOwnRank($viewer, $period, $category);
            }
        }

        return [
            'entries' => $entries,
            'refreshed_at' => $refreshedAt,
            'own_rank' => $ownRank,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function computeOwnRank(User $viewer, string $period, string $category): ?array
    {
        $since = match ($period) {
            'week' => now()->subDays(7),
            'month' => now()->subDays(30),
            default => null,
        };

        $myPoints = (int) PointTransaction::query()
            ->where('user_id', $viewer->id)
            ->whereIn('status', PointStatus::effectiveValues())
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->sum('points');

        $higherCount = PointTransaction::query()
            ->select('user_id', DB::raw('SUM(points) as total'))
            ->whereIn('status', PointStatus::effectiveValues())
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')
            ->havingRaw('SUM(points) > ?', [$myPoints])
            ->get()
            ->count();

        return [
            'rank' => $higherCount + 1,
            'user_id' => $viewer->id,
            'display_name' => $viewer->publicName(),
            'anonymous' => (bool) $viewer->anonymous_leaderboard,
            'level' => $viewer->level?->name ?? 'Bronze',
            'level_icon' => $viewer->level?->badge_icon ?? '🥉',
            'points' => $myPoints,
        ];
    }
}
