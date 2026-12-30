<?php

namespace App\Jobs;

use App\Enums\ListingStatus;
use App\Models\FoodListing;
use App\Models\WatchZone;
use App\Services\GeoService;
use App\Services\NotificationEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-06: Batches newly published listings every 5 minutes and notifies matching watch-zone owners
 * once per zone to prevent alert storms.
 */
class BatchProximityAlertsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(GeoService $geo, NotificationEngine $notifications): void
    {
        $newListings = FoodListing::query()
            ->with('donor')
            ->where('status', ListingStatus::Active->value)
            ->where('under_review', false)
            ->whereNull('alerts_dispatched_at')
            ->where('safe_until', '>', now())
            ->get();

        if ($newListings->isEmpty()) {
            return;
        }

        $zones = WatchZone::query()
            ->with('user')
            ->where('active', true)
            ->get();

        foreach ($zones as $zone) {
            if (! $zone->user) {
                continue;
            }

            $matches = $newListings->filter(function (FoodListing $listing) use ($geo, $zone) {
                if ($listing->user_id === $zone->user_id) {
                    return false;
                }

                return $geo->withinWatchZone($zone, $listing);
            });

            if ($matches->isEmpty()) {
                continue;
            }

            $titles = $matches->pluck('title')->take(3)->implode(', ');
            if ($matches->count() > 3) {
                $titles .= ' +'.($matches->count() - 3).' more';
            }

            $notifications->send($zone->user, 'proximity.batch', [
                'count' => $matches->count(),
                'zone' => $zone->label ?: 'Watch Zone #'.$zone->id,
                'titles' => $titles,
            ], route('map.index'));
        }

        FoodListing::query()
            ->whereIn('id', $newListings->pluck('id'))
            ->update(['alerts_dispatched_at' => now()]);
    }
}
