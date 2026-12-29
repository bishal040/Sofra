<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Models\DeliveryAssignment;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-13 (volunteer delivery assignments).
 */
class VolunteerController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $available = DeliveryAssignment::query()
            ->with(['claim.listing.donor', 'claim.claimant'])
            ->where('status', DeliveryStatus::Pending->value)
            ->whereHas('claim.listing', fn ($q) => $q->where('delivery_welcome', true)->where('safe_until', '>', now()))
            ->latest()
            ->get();

        $mine = DeliveryAssignment::query()
            ->with(['claim.listing.donor', 'claim.claimant', 'pickupCode'])
            ->where('volunteer_id', $user->id)
            ->latest()
            ->get();

        return view('volunteer.index', [
            'available' => $available,
            'myAssignments' => $mine,
        ]);
    }

    public function accept(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->claims->acceptDeliveryAssignment($assignment, $request->user());

        return redirect()->route('volunteer.dashboard')->with('status', 'Delivery accepted! Code A generated for donor pickup.');
    }

    public function markEnRoute(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->claims->markDeliveryEnRoute($assignment, $request->user());

        return back()->with('status', 'Marked en route to donor.');
    }
}
