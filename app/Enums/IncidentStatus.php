<?php

namespace App\Enums;

/**
 * F-16 incident report states.
 */
enum IncidentStatus: string
{
    case Open = 'open';
    case Confirmed = 'confirmed';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Confirmed => 'Confirmed',
            self::Dismissed => 'Dismissed',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
