<?php

namespace App\Enums;

/**
 * F-17 flag severity; queue is sorted severity -> age.
 */
enum ModerationSeverity: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Critical => 'Critical',
        };
    }

    /** Numeric weight used to sort the review queue (severity -> age, F-17/F-23). */
    public function rank(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
            self::Critical => 4,
        };
    }

    /** High and critical flags hide the listing until an admin reviews it. */
    public function hidesListing(): bool
    {
        return $this->rank() >= self::High->rank();
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
