<?php

namespace App\Enums;

/**
 * F-13 volunteer delivery states.
 */
enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case EnRoute = 'en_route';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Accepted => 'Accepted',
            self::EnRoute => 'En route',
            self::PickedUp => 'Picked up',
            self::Delivered => 'Delivered',
            self::Released => 'Released',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
