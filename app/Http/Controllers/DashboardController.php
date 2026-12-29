<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\DeliveryStatus;
use App\Enums\ListingStatus;
use App\Enums\UserRole;
use App\Models\Claim;
use App\Models\CollectionSchedule;
use App\Models\DeliveryAssignment;
use App\Models\FoodListing;
use App\Services\AnalyticsService;
use App\Services\ImpactCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for role-specific dashboards and F-20 (donor impact dashboard).
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly ImpactCalculator $impact,
        private readonly AnalyticsService $analytics,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('level');

        return match ($user->role) {
            UserRole::Donor => view('dashboard.donor', [
                'impact' => $this->impact->forDonor($user),
                'activeListings' => FoodListing::query()
                    ->with(['category', 'claims'])
                    ->where('user_id', $user->id)
                    ->whereIn('status', [ListingStatus::Active->value, ListingStatus::Claimed->value])
                    ->latest()
                    ->limit(8)
                    ->get(),
                'incomingClaims' => Claim::query()
                    ->with(['listing', 'claimant', 'verificationCode', 'deliveryAssignment.volunteer'])
                    ->whereHas('listing', fn ($q) => $q->where('user_id', $user->id))
                    ->whereIn('status', ClaimStatus::activeValues())
                    ->latest('claimed_at')
                    ->limit(8)
                    ->get(),
            ]),
            UserRole::Volunteer => view('dashboard.volunteer', [
                'availableCount' => DeliveryAssignment::query()->where('status', DeliveryStatus::Pending->value)->count(),
                'myAssignments' => DeliveryAssignment::query()
                    ->with(['claim.listing.donor', 'claim.claimant', 'pickupCode'])
                    ->where('volunteer_id', $user->id)
                    ->latest()
                    ->limit(10)
                    ->get(),
            ]),
            UserRole::Ngo => view('dashboard.ngo', [
                'schedules' => CollectionSchedule::query()
                    ->with(['donors', 'occurrences.stops'])
                    ->where('ngo_user_id', $user->id)
                    ->latest()
                    ->get(),
                'activeClaims' => Claim::query()
                    ->with(['listing', 'verificationCode'])
                    ->where('user_id', $user->id)
                    ->whereIn('status', ClaimStatus::activeValues())
                    ->get(),
            ]),
            UserRole::Admin => view('dashboard.admin', [
                'summary' => $this->analytics->summary(now()->subDays(30), now()),
            ]),
            default => view('dashboard.recipient', [
                'activeClaims' => Claim::query()
                    ->with(['listing.donor', 'verificationCode', 'deliveryAssignment.volunteer'])
                    ->where('user_id', $user->id)
                    ->whereIn('status', ClaimStatus::activeValues())
                    ->latest('claimed_at')
                    ->get(),
                'nearbyListings' => FoodListing::query()
                    ->publiclyDiscoverable()
                    ->with(['category', 'donor'])
                    ->latest('published_at')
                    ->limit(6)
                    ->get(),
                'watchZonesCount' => $user->watchZones()->count(),
            ]),
        };
    }

    /**
     * F-20: Dedicated Donor Impact Dashboard (Chart.js, heatmap, streaks, CO2e, cached 1h).
     */
    public function impact(Request $request): View
    {
        $force = $request->boolean('refresh');

        return view('dashboard.impact', [
            'impact' => $this->impact->forDonor($request->user(), $force),
        ]);
    }
}
