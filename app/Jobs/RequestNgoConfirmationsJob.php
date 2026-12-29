<?php

namespace App\Jobs;

use App\Enums\CollectionOccurrenceStatus;
use App\Enums\CollectionScheduleStatus;
use App\Enums\CollectionStopStatus;
use App\Models\CollectionOccurrence;
use App\Models\CollectionSchedule;
use App\Services\ClaimService;
use App\Services\NotificationEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-14: Ensures upcoming occurrences exist for active NGO recurring routes and sends
 * 24-hour confirmation requests to opted-in donors.
 */
class RequestNgoConfirmationsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ClaimService $claims, NotificationEngine $notifications): void
    {
        // Ensure active schedules have their next occurrence generated
        $schedules = CollectionSchedule::query()
            ->with('donors.locations')
            ->where('status', CollectionScheduleStatus::Active->value)
            ->get();

        foreach ($schedules as $schedule) {
            if ($schedule->donors->isEmpty()) {
                continue;
            }
            $next = now()->isoWeekday() === $schedule->collection_day
                ? now()->copy()->setTimeFromTimeString($schedule->collection_time)
                : now()->next($schedule->collection_day)->setTimeFromTimeString($schedule->collection_time);

            if ($next->isFuture() && $next->lte(now()->addHours(24))) {
                $claims->generateOccurrenceForCollectionSchedule($schedule, $schedule->donors, $next);
            }
        }

        $occurrences = CollectionOccurrence::query()
            ->with(['schedule.ngo', 'stops.donor'])
            ->where('status', CollectionOccurrenceStatus::Scheduled->value)
            ->whereNull('confirmations_requested_at')
            ->where('scheduled_at', '<=', now()->addHours(24))
            ->where('scheduled_at', '>', now())
            ->get();

        foreach ($occurrences as $occ) {
            foreach ($occ->stops as $stop) {
                if ($stop->status === CollectionStopStatus::AwaitingConfirmation && $stop->donor) {
                    $notifications->send($stop->donor, 'ngo.confirm_stop', [
                        'ngo' => $occ->schedule->ngo?->organization_name ?? $occ->schedule->ngo?->name ?? 'NGO Partner',
                        'when' => $occ->scheduled_at->format('M d, H:i'),
                    ], route('ngo.donor.stops'));
                }
            }

            $occ->forceFill(['confirmations_requested_at' => now()])->save();
        }
    }
}
