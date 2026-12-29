<?php

namespace App\Enums;

/**
 * F-08/F-13/F-14 code purposes. pickup = claim code held by the recipient (also Code B for deliveries).
 */
enum VerificationCodeType: string
{
    case Pickup = 'pickup';
    case DeliveryPickup = 'delivery_pickup';
    case Collection = 'collection';

    public function label(): string
    {
        return match ($this) {
            self::Pickup => 'Pickup',
            self::DeliveryPickup => 'Code A (volunteer pickup)',
            self::Collection => 'Collection',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
