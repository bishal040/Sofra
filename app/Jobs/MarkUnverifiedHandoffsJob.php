<?php

namespace App\Jobs;

use App\Services\ClaimService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-08: Marks claims with no handoff confirmation after 48 h as `unverified` (no points).
 */
class MarkUnverifiedHandoffsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ClaimService $claims): void
    {
        $claims->markUnverifiedHandoffs();
    }
}
