<?php

namespace App\Enums;

/**
 * Restaurant/business vs household donor (SRS §2.3).
 */
enum DonorType: string
{
    case Restaurant = 'restaurant';
    case Household = 'household';

    public function label(): string
    {
        return match ($this) {
            self::Restaurant => 'Restaurant',
            self::Household => 'Household',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
