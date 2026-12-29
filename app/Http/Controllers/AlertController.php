<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWatchZoneRequest;
use App\Models\WatchZone;
use App\Services\GeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin controller for F-06 (proximity alert watch zones: max 3 per user, radius 0.5-10 km).
 */
class AlertController extends Controller
{
    public function __construct(
        private readonly GeoService $geo,
    ) {}

    public function index(Request $request): View
    {
        return view('alerts.index', [
            'zones' => WatchZone::query()->where('user_id', $request->user()->id)->latest()->get(),
            'maxZones' => GeoService::MAX_WATCH_ZONES,
            'defaultCenter' => config('sofra.default_center'),
        ]);
    }

    public function store(StoreWatchZoneRequest $request): RedirectResponse
    {
        $this->geo->createWatchZone($request->user(), $request->validated());

        return redirect()->route('alerts.index')->with('status', 'Watch zone saved.');
    }

    public function destroy(Request $request, WatchZone $zone): RedirectResponse
    {
        $this->geo->deleteWatchZone($request->user(), $zone);

        return redirect()->route('alerts.index')->with('status', 'Watch zone removed.');
    }
}
