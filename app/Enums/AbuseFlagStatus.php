<?php

namespace App\Enums;

/**
 * F-10 abuse flag review states.
 */
enum AbuseFlagStatus: string
{
    case Open = 'open';
    case Released = 'released';
    case Upheld = 'upheld';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Released => 'Released',
            self::Upheld => 'Upheld',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
