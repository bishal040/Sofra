<?php

namespace App\Http\Controllers;

use App\Enums\DisputeConsequence;
use App\Enums\DisputeResolution;
use App\Http\Requests\ResolveDisputeRequest;
use App\Http\Requests\StoreDisputeRequest;
use App\Models\Claim;
use App\Models\Dispute;
use App\Services\DisputeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-09 (claim dispute resolution).
 */
class DisputeController extends Controller
{
    public function __construct(
        private readonly DisputeService $disputes,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $list = Dispute::query()
            ->with(['claim.listing', 'reporter', 'respondent'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('reporter_id', $user->id)->orWhere('respondent_id', $user->id))
            ->latest('opened_at')
            ->paginate(15);

        return view('disputes.index', ['disputes' => $list]);
    }

    public function store(StoreDisputeRequest $request, Claim $claim): RedirectResponse
    {
        $data = $request->validated();

        $dispute = $this->disputes->openDispute(
            $claim,
            $request->user(),
            $data['reason_category'],
            $data['description'],
            $request->file('photos', []),
        );

        return redirect()->route('disputes.show', $dispute)->with('status', 'Dispute opened and submitted to the admin console.');
    }

    public function show(Request $request, Dispute $dispute): View
    {
        $user = $request->user();
        if (! $user->isAdmin() && $dispute->reporter_id !== $user->id && $dispute->respondent_id !== $user->id) {
            abort(403);
        }

        $dispute->load(['claim.listing', 'reporter', 'respondent', 'evidence', 'resolver']);

        return view('disputes.show', ['dispute' => $dispute]);
    }

    public function resolve(ResolveDisputeRequest $request, Dispute $dispute): RedirectResponse
    {
        $data = $request->validated();

        $this->disputes->resolveDispute(
            $dispute,
            $request->user(),
            DisputeResolution::from($data['resolution']),
            DisputeConsequence::from($data['consequence']),
            $data['resolution_note'],
            (int) ($data['point_deduction'] ?? 25),
        );

        return redirect()->route('admin.console')->with('status', "Dispute #{$dispute->id} resolved.");
    }
}
