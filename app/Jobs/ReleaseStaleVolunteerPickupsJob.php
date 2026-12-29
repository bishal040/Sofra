<?php

namespace App\Jobs;

use App\Services\ClaimService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-13: Releases unaccepted-pickup volunteer deliveries after 1 hour.
 */
class ReleaseStaleVolunteerPickupsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ClaimService $claims): void
    {
        $claims->releaseStaleVolunteerPickups();
    }
}
