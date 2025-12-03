<?php

namespace App\Enums;

enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case MAD = 'MAD';

    /**
     * Get all enum values as an array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get all enum names as an array
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /**
     * Get enum label with symbol for display purposes
     */
    public function label(): string
    {
        return match ($this) {
            self::USD => 'US Dollar ($)',
            self::EUR => 'Euro (€)',
            self::GBP => 'British Pound (£)',
            self::MAD => 'Moroccan Dirham (MAD)',
        };
    }

    /**
     * Get currency symbol
     */
    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::EUR => '€',
            self::GBP => '£',
            self::MAD => 'MAD',
        };
    }
}