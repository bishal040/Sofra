<?php

namespace App\Jobs;

use App\Services\ListingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-02: Runs every 5 minutes to expire overdue listings and release their active claims.
 */
class ExpireListingsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ListingService $listings): void
    {
        $listings->expireOverdueListings();
    }
}
