<?php

namespace App\Enums;

enum SubscriptionPeriod: string
{
    case MONTHLY = 'MONTHLY';
    case YEARLY = 'YEARLY';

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
            self::MONTHLY => 'Monthly subscription',
            self::YEARLY => 'Yearly subscription',
        };
    }
}