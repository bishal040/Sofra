<?php

namespace App\Http\Controllers;

use App\Enums\ScheduleStatus;
use App\Http\Requests\StoreScheduleRequest;
use App\Models\DonationSchedule;
use App\Models\FoodCategory;
use App\Models\ScheduleOccurrence;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-03 (recurring donation schedules).
 */
class ScheduleController extends Controller
{
    public function __construct(
        private readonly ListingService $listings,
    ) {}

    public function index(Request $request): View
    {
        $schedules = DonationSchedule::query()
            ->with(['template.category', 'occurrences' => fn ($q) => $q->latest()->limit(5)])
            ->where('user_id', $request->user()->id)
            ->where('status', '!=', ScheduleStatus::Deleted->value)
            ->latest()
            ->get();

        return view('schedules.index', [
            'schedules' => $schedules,
            'categories' => FoodCategory::query()->orderBy('name')->get(),
            'defaultCenter' => config('sofra.default_center'),
        ]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $this->listings->createRecurringSchedule($request->user(), $request->validated());

        return redirect()->route('schedules.index')->with('status', 'Recurring donation schedule created.');
    }

    public function toggle(Request $request, DonationSchedule $schedule): RedirectResponse
    {
        $this->listings->toggleSchedule($schedule, $request->user());

        return back()->with('status', 'Schedule status updated.');
    }

    public function destroy(Request $request, DonationSchedule $schedule): RedirectResponse
    {
        $this->listings->deleteSchedule($schedule, $request->user());

        return back()->with('status', 'Recurring schedule deleted.');
    }

    public function respond(Request $request, ScheduleOccurrence $occurrence): RedirectResponse
    {
        $occurrence->loadMissing('schedule');
        if ($occurrence->schedule->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'action' => ['required', 'in:confirm,adjust,skip'],
            'adjusted_quantity' => ['nullable', 'required_if:action,adjust', 'numeric', 'min:0.1'],
        ]);

        $this->listings->respondToOccurrence(
            $occurrence,
            $data['action'],
            isset($data['adjusted_quantity']) ? (float) $data['adjusted_quantity'] : null,
        );

        return back()->with('status', 'Occurrence response recorded.');
    }
}
