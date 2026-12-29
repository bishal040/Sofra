<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\DisputeStatus;
use App\Enums\IncidentStatus;
use App\Enums\ListingStatus;
use App\Enums\ModerationFlagStatus;
use App\Enums\UserRole;
use App\Models\AnalyticsCache;
use App\Models\Claim;
use App\Models\Dispute;
use App\Models\FoodListing;
use App\Models\IncidentReport;
use App\Models\Level;
use App\Models\ModerationFlag;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Platform-wide admin analytics and CSV export dataset builder (F-21).
 */
class AnalyticsService
{
    public function __construct(
        private readonly ImpactCalculator $impact,
    ) {}

    /**
     * Compute platform-wide metrics for the given date range (F-21).
     *
     * @return array<string, mixed>
     */
    public function summary(Carbon $start, Carbon $end): array
    {
        $from = $start->copy()->startOfDay();
        $to = $end->copy()->endOfDay();

        // Users by role
        $usersByRole = User::query()
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role')
            ->all();

        // Listings & statuses within range
        $listingsInRange = FoodListing::query()->whereBetween('created_at', [$from, $to]);
        $totalListings = (clone $listingsInRange)->count();
        $expiredListings = (clone $listingsInRange)->where('status', ListingStatus::Expired->value)->count();
        $fulfilledListings = (clone $listingsInRange)->where('status', ListingStatus::Fulfilled->value)->count();

        // Claims within range
        $claimsInRange = Claim::query()->with('listing:id,unit,published_at,created_at')->whereBetween('claimed_at', [$from, $to])->get();
        $totalClaims = $claimsInRange->count();
        $fulfilledClaims = $claimsInRange->where('status', ClaimStatus::Fulfilled);

        // Claim rate % (listings that received at least 1 claim / total listings)
        $listingsWithClaim = $claimsInRange->pluck('food_listing_id')->unique()->count();
        $claimRatePct = $totalListings > 0 ? round(($listingsWithClaim / $totalListings) * 100, 1) : 0.0;

        // Food redistributed (kg) & CO2e
        $kgRedistributed = 0.0;
        $co2SavedKg = 0.0;
        foreach ($fulfilledClaims as $c) {
            $conv = $this->impact->convertQuantity((float) $c->quantity_claimed, $c->listing?->unit ?? 'servings');
            $kgRedistributed += $conv['food_kg'];
            $co2SavedKg += $conv['co2_kg'];
        }

        // Average time-to-claim (minutes)
        $claimDurations = $claimsInRange->map(function (Claim $c) {
            $pub = $c->listing?->published_at ?? $c->listing?->created_at;
            if (! $pub || ! $c->claimed_at) {
                return null;
            }

            return max(0, $pub->diffInMinutes($c->claimed_at, false));
        })->filter(fn ($v) => $v !== null);

        $avgTimeToClaimMin = $claimDurations->isNotEmpty() ? round($claimDurations->avg(), 1) : 0.0;

        // Disputes & Moderation queue depth
        $openDisputes = Dispute::query()->whereIn('status', [DisputeStatus::Open->value, DisputeStatus::Investigating->value])->count();
        $resolvedDisputes = Dispute::query()->where('status', DisputeStatus::Resolved->value)->whereBetween('resolved_at', [$from, $to])->count();
        $pendingFlags = ModerationFlag::query()->where('status', ModerationFlagStatus::Pending->value)->count();
        $openIncidents = IncidentReport::query()->where('status', IncidentStatus::Open->value)->count();

        // Point distribution by level
        $levels = Level::query()->orderBy('min_points')->get();
        $pointDistribution = $levels->map(fn (Level $lvl) => [
            'level' => $lvl->name,
            'users' => User::query()->where('level_id', $lvl->id)->count(),
        ])->all();

        // Geographic density heatmap points (uses approximate_lat/lng ONLY to protect household privacy)
        $geoDensity = FoodListing::query()
            ->select([
                DB::raw('ROUND(approximate_lat, 2) as lat_bin'),
                DB::raw('ROUND(approximate_lng, 2) as lng_bin'),
                DB::raw('COUNT(*) as count'),
            ])
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('lat_bin', 'lng_bin')
            ->get()
            ->map(fn ($r) => ['lat' => (float) $r->lat_bin, 'lng' => (float) $r->lng_bin, 'count' => (int) $r->count])
            ->all();

        // Daily listings vs claims series (diagram: listingTrends)
        $dailyListings = FoodListing::query()
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as c'))
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('d')
            ->orderBy('d')
            ->pluck('c', 'd')
            ->all();

        $dailyClaims = Claim::query()
            ->select(DB::raw('DATE(claimed_at) as d'), DB::raw('COUNT(*) as c'))
            ->whereBetween('claimed_at', [$from, $to])
            ->groupBy('d')
            ->orderBy('d')
            ->pluck('c', 'd')
            ->all();

        // Top donors & top recipients (diagram: topDonors, topRecipients)
        $topDonors = User::query()
            ->where('role', UserRole::Donor->value)
            ->orderByDesc('total_points')
            ->limit(5)
            ->get(['id', 'name', 'donor_type', 'total_points'])
            ->map(fn (User $u) => ['name' => $u->name, 'donor_type' => $u->donor_type?->value, 'points' => $u->total_points])
            ->all();

        $topRecipients = Claim::query()
            ->select('user_id', DB::raw('COUNT(*) as claims_count'))
            ->where('status', ClaimStatus::Fulfilled->value)
            ->whereBetween('claimed_at', [$from, $to])
            ->groupBy('user_id')
            ->orderByDesc('claims_count')
            ->with('claimant:id,name')
            ->limit(5)
            ->get()
            ->map(fn ($r) => ['name' => $r->claimant?->name ?? 'User #'.$r->user_id, 'fulfilled_claims' => (int) $r->claims_count])
            ->all();

        $payload = [
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
            'users_by_role' => $usersByRole,
            'total_users' => array_sum($usersByRole),
            'total_listings' => $totalListings,
            'fulfilled_listings' => $fulfilledListings,
            'expired_listings' => $expiredListings,
            'total_claims' => $totalClaims,
            'fulfilled_claims' => $fulfilledClaims->count(),
            'claim_rate_pct' => $claimRatePct,
            'kg_redistributed' => round($kgRedistributed, 2),
            'co2_saved_kg' => round($co2SavedKg, 2),
            'avg_time_to_claim_minutes' => $avgTimeToClaimMin,
            'open_disputes' => $openDisputes,
            'resolved_disputes' => $resolvedDisputes,
            'moderation_queue_depth' => $pendingFlags,
            'open_incidents' => $openIncidents,
            'point_distribution' => $pointDistribution,
            'geo_density' => $geoDensity,
            'daily_listings' => $dailyListings,
            'daily_claims' => $dailyClaims,
            'top_donors' => $topDonors,
            'top_recipients' => $topRecipients,
        ];

        AnalyticsCache::updateOrCreate(
            ['start_date' => $from->toDateString(), 'end_date' => $to->toDateString()],
            ['payload' => $payload, 'refreshed_at' => now()],
        );

        return $payload;
    }

    /**
     * Tabular rows for Maatwebsite/Laravel-Excel CSV export (F-21).
     *
     * @return array<int, array<int, scalar>>
     */
    public function exportRows(Carbon $start, Carbon $end): array
    {
        $summary = $this->summary($start, $end);

        return [
            ['Metric', 'Value', 'Date Range'],
            ['Total Users', $summary['total_users'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Total Listings', $summary['total_listings'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Fulfilled Listings', $summary['fulfilled_listings'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Expired Listings', $summary['expired_listings'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Total Claims', $summary['total_claims'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Fulfilled Claims', $summary['fulfilled_claims'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Claim Rate (%)', $summary['claim_rate_pct'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Food Redistributed (kg)', $summary['kg_redistributed'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['CO2e Saved (kg)', $summary['co2_saved_kg'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Avg Time to Claim (min)', $summary['avg_time_to_claim_minutes'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Open Disputes', $summary['open_disputes'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Moderation Queue Depth', $summary['moderation_queue_depth'], "{$summary['start_date']} to {$summary['end_date']}"],
            ['Open Safety Incidents', $summary['open_incidents'], "{$summary['start_date']} to {$summary['end_date']}"],
        ];
    }
}
