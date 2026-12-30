<?php

namespace App\Jobs;

use App\Services\ListingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-03: Runs every minute to generate due recurring donation occurrences and auto-publish after 30 min.
 */
class GenerateRecurringListingsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ListingService $listings): void
    {
        $listings->processRecurringSchedules();
    }
}
