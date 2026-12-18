<?php

namespace App\Enums;

/**
 * Roles are a single column on users, not separate tables (SRS §2.3).
 */
enum UserRole: string
{
    case Donor = 'donor';
    case Recipient = 'recipient';
    case Volunteer = 'volunteer';
    case Ngo = 'ngo';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Donor => 'Donor',
            self::Recipient => 'Recipient',
            self::Volunteer => 'Volunteer',
            self::Ngo => 'NGO Representative',
            self::Admin => 'Admin',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
