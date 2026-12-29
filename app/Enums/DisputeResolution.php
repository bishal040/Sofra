<?php

namespace App\Enums;

/**
 * F-09 admin rulings.
 */
enum DisputeResolution: string
{
    case FavorReporter = 'favor_reporter';
    case FavorRespondent = 'favor_respondent';
    case WarnBoth = 'warn_both';

    public function label(): string
    {
        return match ($this) {
            self::FavorReporter => 'Favor reporter',
            self::FavorRespondent => 'Favor respondent',
            self::WarnBoth => 'Warn both',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
