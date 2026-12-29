<?php

namespace App\Enums;

/**
 * F-07/F-08 claim states. pending = waiting for a volunteer (delivery requested).
 */
enum ClaimStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Fulfilled = 'fulfilled';
    case Unverified = 'unverified';
    case Released = 'released';
    case NoShow = 'no_show';
    case Disputed = 'disputed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Fulfilled => 'Fulfilled',
            self::Unverified => 'Unverified',
            self::Released => 'Released',
            self::NoShow => 'No-show',
            self::Disputed => 'Disputed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Statuses that count toward the F-07 "max 3 active claims" limit.
     *
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [self::Pending->value, self::Confirmed->value];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeValues(), true);
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
