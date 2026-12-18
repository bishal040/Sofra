<?php

namespace App\Jobs;

use App\Services\ListingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-02: Nightly job to archive terminal listings older than 30 days and write ArchiveLog rows.
 */
class ArchiveOldListingsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ListingService $listings): void
    {
        $listings->archiveOldListings(30);
    }
}
