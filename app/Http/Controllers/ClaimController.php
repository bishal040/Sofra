<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClaimRequest;
use App\Models\Claim;
use App\Models\FoodListing;
use App\Services\ClaimService;
use App\Services\GeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-07 (claiming workflow with anti-hoarding).
 */
class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
        private readonly GeoService $geo,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $myClaims = Claim::query()
            ->with(['listing.donor', 'verificationCode', 'deliveryAssignment.volunteer', 'chatThread'])
            ->where('user_id', $user->id)
            ->latest('claimed_at')
            ->paginate(15);

        return view('claims.index', ['claims' => $myClaims]);
    }

    public function store(StoreClaimRequest $request, FoodListing $listing): RedirectResponse
    {
        $data = $request->validated();

        $claim = $this->claims->createClaim(
            claimant: $request->user(),
            listing: $listing,
            quantityClaimed: (float) $data['quantity_claimed'],
            deliveryRequested: (bool) ($data['delivery_requested'] ?? false),
            dropoffAddress: $data['dropoff_address'] ?? null,
            dropoffLat: isset($data['dropoff_lat']) ? (float) $data['dropoff_lat'] : null,
            dropoffLng: isset($data['dropoff_lng']) ? (float) $data['dropoff_lng'] : null,
            ip: $request->ip(),
        );

        return redirect()->route('claims.show', $claim)->with('status', 'Food claimed! Your 6-digit pickup code is ready.');
    }

    public function show(Request $request, Claim $claim): View
    {
        $claim->load([
            'listing.donor',
            'listing.category',
            'claimant',
            'verificationCode',
            'deliveryAssignment.volunteer',
            'deliveryAssignment.pickupCode',
            'chatThread.messages.sender',
            'ratings',
            'disputes',
        ]);

        $user = $request->user();
        $allowed = in_array($user->id, array_filter([
            $claim->user_id,
            $claim->listing->user_id,
            $claim->deliveryAssignment?->volunteer_id,
        ]), true) || $user->isAdmin();

        if (! $allowed) {
            abort(403);
        }

        $canViewExact = $this->geo->canViewExactLocation($user, $claim->listing);

        return view('claims.show', [
            'claim' => $claim,
            'canViewExact' => $canViewExact,
        ]);
    }

    public function cancel(Request $request, Claim $claim): RedirectResponse
    {
        $this->claims->cancelClaim($claim, $request->user());

        return redirect()->route('claims.index')->with('status', 'Claim cancelled and food returned to the community.');
    }
}
