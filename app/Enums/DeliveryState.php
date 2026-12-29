<?php

namespace App\Enums;

/**
 * F-18 external (email/SMS) delivery state of a notification.
 */
enum DeliveryState: string
{
    case InAppOnly = 'in_app_only';
    case Pending = 'pending';
    case QueuedDigest = 'queued_digest';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::InAppOnly => 'In-app only',
            self::Pending => 'Pending',
            self::QueuedDigest => 'Queued digest',
            self::Sent => 'Sent',
            self::Failed => 'Failed',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
