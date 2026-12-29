<?php

namespace App\Jobs;

use App\Services\ClaimService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-07: Releases timed-out claims and records no-shows (3 in 30 days => 7-day restriction).
 */
class ReleaseTimedOutClaimsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ClaimService $claims): void
    {
        $claims->releaseTimedOutClaims();
    }
}
