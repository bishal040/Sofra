<?php

namespace App\Enums;

/**
 * F-02 lifecycle: active -> claimed -> fulfilled -> archived | expired; removed = moderation/safety removal.
 */
enum ListingStatus: string
{
    case Active = 'active';
    case Claimed = 'claimed';
    case Fulfilled = 'fulfilled';
    case Archived = 'archived';
    case Expired = 'expired';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Claimed => 'Claimed',
            self::Fulfilled => 'Fulfilled',
            self::Archived => 'Archived',
            self::Expired => 'Expired',
            self::Removed => 'Removed',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
