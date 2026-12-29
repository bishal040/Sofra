<?php

namespace App\Enums;

/**
 * F-03 recurring schedule states.
 */
enum ScheduleStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Paused => 'Paused',
            self::Deleted => 'Deleted',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
