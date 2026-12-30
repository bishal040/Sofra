<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\NotificationEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * F-18: Asynchronous external notification delivery with exponential backoff.
 */
class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly int $notificationId,
    ) {}

    public function handle(NotificationEngine $engine): void
    {
        $notification = Notification::query()->find($this->notificationId);
        if (! $notification) {
            return;
        }

        $engine->deliverNow($notification);
    }
}
