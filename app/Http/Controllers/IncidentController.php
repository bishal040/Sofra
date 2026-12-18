<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentRequest;
use App\Models\FoodListing;
use App\Models\IncidentReport;
use App\Models\User;
use App\Services\AuditService;
use App\Services\FoodSafetyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Thin controller for F-16 (food safety incident reporting & admin confirmation).
 */
class IncidentController extends Controller
{
    public function __construct(
        private readonly FoodSafetyService $safety,
        private readonly AuditService $audit,
    ) {}

    public function storeUserReport(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reported_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = User::query()->findOrFail($data['reported_user_id']);
        $this->audit->submitUserReport($request->user(), $target, $data['reason'], $data['description'] ?? null);

        return back()->with('status', 'User report submitted to administrators.');
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $listing = FoodListing::query()->findOrFail($data['food_listing_id']);
        $photoPath = $request->file('photo')?->store('incidents', 'public');

        $this->safety->submitIncident(
            $listing,
            $request->user(),
            $data['reason_category'],
            $data['description'],
            isset($data['claim_id']) ? (int) $data['claim_id'] : null,
            $photoPath,
        );

        return back()->with('status', 'Food safety incident submitted to the priority admin queue.');
    }

    public function review(Request $request, IncidentReport $incident): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:confirm,dismiss'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->safety->reviewIncident(
            $incident,
            $request->user(),
            $data['decision'] === 'confirm',
            $data['notes'] ?? null,
        );

        return back()->with('status', 'Incident report reviewed.');
    }
}
