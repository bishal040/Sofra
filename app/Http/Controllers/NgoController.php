<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreCollectionScheduleRequest;
use App\Http\Requests\VerifyCodeRequest;
use App\Models\CollectionSchedule;
use App\Models\CollectionStop;
use App\Models\User;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-14 (NGO recurring bulk collection routes with nearest-neighbour ordering).
 * All business rules live in ClaimService & GeoService (NFR-16).
 */
class NgoController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
    ) {}

    public function index(Request $request): View
    {
        $schedules = CollectionSchedule::query()
            ->with(['donors', 'occurrences.stops.donor', 'occurrences.stops.verificationCode'])
            ->where('ngo_user_id', $request->user()->id)
            ->latest()
            ->get();

        $optedInDonors = User::query()
            ->where('role', UserRole::Donor->value)
            ->where('ngo_opt_in', true)
            ->orderBy('name')
            ->get();

        return view('ngo.index', [
            'schedules' => $schedules,
            'optedInDonors' => $optedInDonors,
            'defaultCenter' => config('sofra.default_center'),
        ]);
    }

    public function store(StoreCollectionScheduleRequest $request): RedirectResponse
    {
        $this->claims->createCollectionSchedule($request->user(), $request->validated());

        return redirect()->route('ngo.index')->with('status', 'NGO bulk collection route created and sorted by nearest-neighbour.');
    }

    public function donorStops(Request $request): View
    {
        $stops = CollectionStop::query()
            ->with(['occurrence.schedule.ngo', 'verificationCode'])
            ->where('donor_id', $request->user()->id)
            ->latest()
            ->get();

        return view('ngo.donor-stops', ['stops' => $stops]);
    }

    public function toggleOptIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['ngo_opt_in' => ['sometimes', 'boolean']]);
        $this->claims->updateDonorNgoOptIn($request->user(), ! empty($data['ngo_opt_in']));

        return back()->with('status', 'NGO bulk collection opt-in preference updated.');
    }

    public function confirmStop(Request $request, CollectionStop $stop): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:confirm,decline'],
            'confirmed_quantity' => ['nullable', 'required_if:action,confirm', 'numeric', 'min:0.5'],
        ]);

        $this->claims->respondToCollectionStop(
            $stop,
            $request->user(),
            $data['action'],
            isset($data['confirmed_quantity']) ? (float) $data['confirmed_quantity'] : null,
        );

        return back()->with('status', 'NGO collection stop response saved.');
    }

    public function verifyStop(VerifyCodeRequest $request, CollectionStop $stop): RedirectResponse
    {
        $qty = $request->filled('collected_quantity') ? (float) $request->input('collected_quantity') : null;
        $this->claims->verifyCollectionStop($stop, $request->user(), $request->validated('code'), $qty);

        return back()->with('status', 'Stop verified and recorded!');
    }
}
