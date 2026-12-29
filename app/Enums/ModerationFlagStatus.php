<?php

namespace App\Enums;

/**
 * F-17 review outcome.
 */
enum ModerationFlagStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Removed => 'Removed',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
