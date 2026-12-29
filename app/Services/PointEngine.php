<?php

namespace App\Services;

use App\Enums\AbuseFlagStatus;
use App\Enums\ClaimStatus;
use App\Enums\PointStatus;
use App\Models\AbuseFlag;
use App\Models\Claim;
use App\Models\DailyPointCap;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Point earning engine with anti-abuse validation (F-10).
 *
 * Rules read from point_rules table:
 *  - standard_fulfillment: 10
 *  - large_quantity_fulfillment (>=10): 15
 *  - streak_7_days: +25
 *  - weekly_first_donation: +5
 *  - volunteer_delivery: 10
 *  - high_rating_bonus (>=4.5): +5
 *
 * Anti-abuse:
 *  - no self-claim points
 *  - listing must have been active >= 15 min
 *  - per-rule daily caps (DailyPointCap)
 *  - spike detection (high cancellations/claims in 1h)
 * Failed checks => stored as `withheld` + AbuseFlag, never silently dropped.
 */
class PointEngine
{
    public function __construct(
        private readonly GamificationService $gamification,
        private readonly AuditService $audit,
    ) {}

    /**
     * Award points to a donor (and optionally bonus rules) after a claim is fulfilled (F-08, F-10).
     */
    public function awardForFulfilledClaim(Claim $claim): PointTransaction
    {
        $claim->loadMissing(['listing.donor', 'claimant']);
        $donor = $claim->listing->donor;
        $listing = $claim->listing;

        $actionKey = (float) $claim->quantity_claimed >= 10.0
            ? 'large_quantity_fulfillment'
            : 'standard_fulfillment';

        $abuseReasons = $this->checkClaimAbuse($donor, $claim);

        $tx = $this->award(
            user: $donor,
            actionKey: $actionKey,
            eventKey: "claim:{$claim->id}:donor:{$actionKey}",
            claim: $claim,
            precomputedAbuseReasons: $abuseReasons,
        );

        // Only evaluate bonuses if the base award succeeded
        if ($tx->status === PointStatus::Awarded) {
            // Weekly first donation bonus (+5)
            $weekStart = now()->startOfWeek();
            $weekKey = "weekly_first:{$donor->id}:".$weekStart->format('o-W');
            if (! PointTransaction::query()->where('event_key', $weekKey)->exists()) {
                $this->award($donor, 'weekly_first_donation', $weekKey, $claim);
            }

            // 7-day consecutive donation streak bonus (+25)
            if ($this->hasConsecutiveDonationDays($donor, 7)) {
                $streakKey = "streak_7:{$donor->id}:".now()->format('Y-m-d');
                $recentStreakAward = PointTransaction::query()
                    ->where('user_id', $donor->id)
                    ->where('event_key', 'like', "streak_7:{$donor->id}:%")
                    ->where('created_at', '>=', now()->subDays(6))
                    ->exists();

                if (! $recentStreakAward) {
                    $this->award($donor, 'streak_7_days', $streakKey, $claim);
                }
            }
        }

        return $tx;
    }

    /**
     * Award points to a volunteer upon completing Code B drop-off (F-10, F-13).
     */
    public function awardForVolunteerDelivery(User $volunteer, Claim $claim): PointTransaction
    {
        $reasons = [];
        if ($claim->user_id === $volunteer->id || $claim->listing?->user_id === $volunteer->id) {
            $reasons[] = 'Self-delivery is not eligible for points.';
        }

        return $this->award(
            user: $volunteer,
            actionKey: 'volunteer_delivery',
            eventKey: "claim:{$claim->id}:volunteer:{$volunteer->id}",
            claim: $claim,
            precomputedAbuseReasons: $reasons,
        );
    }

    /**
     * Award high donor rating bonus (>= 4.5) when a donor receives a qualifying rating (F-10, F-15).
     */
    public function awardForHighRating(User $donor, Claim $claim, int $score): ?PointTransaction
    {
        if ($score < 5 && ($donor->reputation_score ?? 0) < 4.5) {
            return null;
        }

        return $this->award(
            user: $donor,
            actionKey: 'high_rating_bonus',
            eventKey: "claim:{$claim->id}:high_rating:{$donor->id}",
            claim: $claim,
        );
    }

    /**
     * Core point award method with idempotency, daily cap enforcement, and withholding + AbuseFlag.
     *
     * @param  array<int, string>  $precomputedAbuseReasons
     */
    public function award(
        User $user,
        string $actionKey,
        string $eventKey,
        ?Claim $claim = null,
        array $precomputedAbuseReasons = [],
    ): PointTransaction {
        // Idempotent: never double-award the same eventKey
        $existing = PointTransaction::query()->where('event_key', $eventKey)->first();
        if ($existing) {
            return $existing;
        }

        $rule = PointRule::query()->where('action_key', $actionKey)->where('active', true)->firstOrFail();

        return DB::transaction(function () use ($user, $rule, $eventKey, $claim, $precomputedAbuseReasons) {
            $reasons = $precomputedAbuseReasons;

            // Check per-rule daily cap (F-10)
            $today = now()->toDateString();
            $cap = DailyPointCap::query()->firstOrCreate(
                ['user_id' => $user->id, 'point_rule_id' => $rule->id, 'date' => $today],
                ['earned_points' => 0],
            );

            if ($rule->daily_limit !== null && ($cap->earned_points + $rule->points) > $rule->daily_limit) {
                $reasons[] = "Daily point cap ({$rule->daily_limit} pts) exceeded for {$rule->action_key}.";
            }

            if ($reasons !== []) {
                // F-10: Failed checks => store as withheld + AbuseFlag, never silently dropped
                $tx = PointTransaction::create([
                    'user_id' => $user->id,
                    'point_rule_id' => $rule->id,
                    'claim_id' => $claim?->id,
                    'points' => $rule->points,
                    'status' => PointStatus::Withheld,
                    'reason' => implode(' ', $reasons),
                    'event_key' => $eventKey,
                ]);

                AbuseFlag::create([
                    'user_id' => $user->id,
                    'point_transaction_id' => $tx->id,
                    'reason' => implode(' ', $reasons),
                    'severity' => 'medium',
                    'status' => AbuseFlagStatus::Open,
                ]);

                return $tx;
            }

            $tx = PointTransaction::create([
                'user_id' => $user->id,
                'point_rule_id' => $rule->id,
                'claim_id' => $claim?->id,
                'points' => $rule->points,
                'status' => PointStatus::Awarded,
                'reason' => $rule->name,
                'event_key' => $eventKey,
            ]);

            $cap->increment('earned_points', $rule->points);
            $this->gamification->syncUserPointsAndProgression($user);

            return $tx;
        });
    }

    /**
     * Deduct points (e.g. dispute penalty, F-09). Append-only negative ledger row.
     */
    public function deduct(User $user, int $points, string $reason, ?User $admin = null, ?Claim $claim = null): PointTransaction
    {
        return DB::transaction(function () use ($user, $points, $reason, $admin, $claim) {
            $tx = PointTransaction::create([
                'user_id' => $user->id,
                'claim_id' => $claim?->id,
                'points' => -abs($points),
                'status' => PointStatus::Deducted,
                'reason' => $reason,
                'decision_admin_id' => $admin?->id,
            ]);

            $this->gamification->syncUserPointsAndProgression($user);

            return $tx;
        });
    }

    /**
     * Admin reviews an AbuseFlag: release withheld points or uphold rejection (F-10, F-23).
     */
    public function reviewAbuseFlag(AbuseFlag $flag, User $admin, bool $release): AbuseFlag
    {
        return DB::transaction(function () use ($flag, $admin, $release) {
            $flag->loadMissing('transaction.user');

            $flag->forceFill([
                'status' => $release ? AbuseFlagStatus::Released : AbuseFlagStatus::Upheld,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $orig = $flag->transaction;
            if ($orig && $orig->status === PointStatus::Withheld) {
                // Append-only decision record referencing original_transaction_id
                PointTransaction::create([
                    'user_id' => $orig->user_id,
                    'point_rule_id' => $orig->point_rule_id,
                    'claim_id' => $orig->claim_id,
                    'points' => $release ? $orig->points : 0,
                    'status' => $release ? PointStatus::Released : PointStatus::Rejected,
                    'reason' => $release ? 'Admin released withheld points' : 'Admin upheld abuse flag',
                    'original_transaction_id' => $orig->id,
                    'decision_admin_id' => $admin->id,
                ]);

                if ($release && $orig->user) {
                    $this->gamification->syncUserPointsAndProgression($orig->user);
                }
            }

            $this->audit->log($admin, $release ? 'abuse_flag.released' : 'abuse_flag.upheld', $flag);

            return $flag->fresh();
        });
    }

    /**
     * @return array<int, string>
     */
    private function checkClaimAbuse(User $donor, Claim $claim): array
    {
        $reasons = [];
        $listing = $claim->listing;

        // 1. No self-claim points (diagram: checkSelfClaim)
        if ($claim->user_id === $donor->id) {
            $reasons[] = 'Self-claim detected.';
        }

        // 2. Device / IP collusion check (diagram: checkDeviceIP)
        if ($this->checkDeviceIpCollusion($donor, $claim)) {
            $reasons[] = 'Claim originated from the same device or non-local IP as the donor.';
        }

        // 3. Listing must have been active >= 15 min (F-10)
        $minMinutes = (int) SystemSetting::getValue('points.min_listing_active_minutes', 15);
        $publishedAt = $listing->published_at ?? $listing->created_at;
        $ageMinutes = $publishedAt ? $publishedAt->diffInMinutes(now(), false) : 0;
        if ($ageMinutes < $minMinutes) {
            $reasons[] = "Listing active for only {$ageMinutes} min (minimum {$minMinutes} min required).";
        }

        // 4. Spike detection: >= 5 cancelled/no-show claims by donor's listings in last 24h (diagram: detectCancelSpike)
        $recentCancellations = Claim::query()
            ->whereHas('listing', fn ($q) => $q->where('user_id', $donor->id))
            ->whereIn('status', [ClaimStatus::Cancelled->value, ClaimStatus::NoShow->value])
            ->where('updated_at', '>=', now()->subDay())
            ->count();

        if ($recentCancellations >= 5) {
            $reasons[] = "Suspicious cancellation spike ({$recentCancellations} in 24 h).";
        }

        return $reasons;
    }

    /**
     * F-10 / diagram: checkDeviceIP — detects matching device fingerprint or shared public IP between donor and claimant.
     */
    public function checkDeviceIpCollusion(User $donor, Claim $claim): bool
    {
        if (! empty($donor->device_fingerprint) && ! empty($claim->device_fingerprint)
            && hash_equals($donor->device_fingerprint, $claim->device_fingerprint)) {
            return true;
        }

        $loopback = ['127.0.0.1', '::1', 'localhost'];
        if (! empty($donor->last_ip) && ! empty($claim->claim_ip)
            && ! in_array($claim->claim_ip, $loopback, true)
            && $donor->last_ip === $claim->claim_ip) {
            return true;
        }

        return false;
    }

    private function hasConsecutiveDonationDays(User $donor, int $days): bool
    {
        $dates = Claim::query()
            ->where('status', ClaimStatus::Fulfilled->value)
            ->whereHas('listing', fn ($q) => $q->where('user_id', $donor->id))
            ->where('fulfilled_at', '>=', now()->subDays($days + 2))
            ->pluck('fulfilled_at')
            ->map(fn ($dt) => $dt->toDateString())
            ->unique()
            ->values();

        for ($i = 0; $i < $days; $i++) {
            if (! $dates->contains(now()->subDays($i)->toDateString())) {
                return false;
            }
        }

        return true;
    }
}
