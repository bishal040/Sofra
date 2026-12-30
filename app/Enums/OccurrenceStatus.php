<?php

namespace App\Enums;

/**
 * F-03 one generated run of a recurring schedule.
 */
enum OccurrenceStatus: string
{
    case AwaitingResponse = 'awaiting_response';
    case Confirmed = 'confirmed';
    case Adjusted = 'adjusted';
    case Skipped = 'skipped';
    case AutoPublished = 'auto_published';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingResponse => 'Awaiting response',
            self::Confirmed => 'Confirmed',
            self::Adjusted => 'Adjusted',
            self::Skipped => 'Skipped',
            self::AutoPublished => 'Auto published',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
