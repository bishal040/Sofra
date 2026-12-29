<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyCodeRequest;
use App\Models\Claim;
use App\Models\DeliveryAssignment;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;

/**
 * Thin controller for F-08 (code-based pickup verification & handoff) and F-13 Code A / Code B.
 */
class HandoffController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
    ) {}

    public function confirmReceipt(Claim $claim): RedirectResponse
    {
        $this->claims->confirmRecipientReceipt($claim, request()->user());

        return redirect()->route('claims.show', $claim)->with('status', 'Receipt acknowledged. Show your 6-digit code to complete handoff.');
    }

    public function verifyDirect(VerifyCodeRequest $request, Claim $claim): RedirectResponse
    {
        $this->claims->verifyDirectPickupCode($claim, $request->user(), $request->validated('code'));

        return redirect()->route('claims.show', $claim)->with('status', 'Pickup verified! Food marked as fulfilled and points processed.');
    }

    public function verifyVolunteerPickup(VerifyCodeRequest $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->claims->verifyVolunteerPickupCode($assignment, $request->user(), $request->validated('code'));

        return redirect()->route('claims.show', $assignment->claim_id)->with('status', 'Code A verified! Food handed off to volunteer.');
    }

    public function verifyVolunteerDelivery(VerifyCodeRequest $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->claims->verifyVolunteerDeliveryCode($assignment, $request->user(), $request->validated('code'));

        return redirect()->route('volunteer.dashboard')->with('status', 'Code B verified! Delivery completed and points awarded.');
    }
}
