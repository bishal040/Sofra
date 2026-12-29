<?php

namespace App\Enums;

/**
 * F-10 append-only point ledger states.
 */
enum PointStatus: string
{
    case Awarded = 'awarded';
    case Withheld = 'withheld';
    case Released = 'released';
    case Rejected = 'rejected';
    case Deducted = 'deducted';

    public function label(): string
    {
        return match ($this) {
            self::Awarded => 'Awarded',
            self::Withheld => 'Withheld',
            self::Released => 'Released',
            self::Rejected => 'Rejected',
            self::Deducted => 'Deducted',
        };
    }

    /**
     * Ledger rows that count toward a user's effective total (F-10).
     *
     * @return array<int, string>
     */
    public static function effectiveValues(): array
    {
        return [self::Awarded->value, self::Released->value, self::Deducted->value];
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
