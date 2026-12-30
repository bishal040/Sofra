<?php

namespace App\Jobs;

use App\Services\NotificationEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-18 / F-06: Sends morning 07:00 quiet-hour digests and 4-hour low-priority batches.
 */
class SendDigestJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $mode = 'morning',
    ) {}

    public function handle(NotificationEngine $engine): void
    {
        $engine->sendDigests($this->mode);
    }
}
