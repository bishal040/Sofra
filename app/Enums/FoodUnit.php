<?php

namespace App\Enums;

/**
 * Units a listing quantity can be expressed in.
 */
enum FoodUnit: string
{
    case Servings = 'servings';
    case Kg = 'kg';
    case Items = 'items';
    case Packs = 'packs';
    case Liters = 'liters';

    public function label(): string
    {
        return match ($this) {
            self::Servings => 'Servings',
            self::Kg => 'Kg',
            self::Items => 'Items',
            self::Packs => 'Packs',
            self::Liters => 'Liters',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
