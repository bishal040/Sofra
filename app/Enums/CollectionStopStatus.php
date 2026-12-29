<?php

namespace App\Enums;

/**
 * F-14 per-donor stop state.
 */
enum CollectionStopStatus: string
{
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Collected = 'collected';
    case Missed = 'missed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingConfirmation => 'Awaiting confirmation',
            self::Confirmed => 'Confirmed',
            self::Declined => 'Declined',
            self::Collected => 'Collected',
            self::Missed => 'Missed',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
