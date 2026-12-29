<?php

namespace App\Enums;

/**
 * F-09 consequence applied to the losing party.
 */
enum DisputeConsequence: string
{
    case PointDeduction = 'point_deduction';
    case Strike = 'strike';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::PointDeduction => 'Point deduction',
            self::Strike => 'Strike',
            self::None => 'None',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
