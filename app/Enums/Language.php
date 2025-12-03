<?php

namespace App\Enums;

enum Language: string
{
    case ENGLISH = 'en';
    case FRENCH = 'fr';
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
     * Get enum label for display purposes
     */
    public function label(): string
    {
        return match ($this) {
            self::ENGLISH => 'English',
            self::FRENCH => 'French'
        };
    }

    /**
     * Get native name of the language
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::ENGLISH => 'English',
            self::FRENCH => 'Français',
        };
    }
}