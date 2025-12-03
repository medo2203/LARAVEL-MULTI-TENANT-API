<?php

namespace App\Enums;

enum TenantStatus: string
{
    case ACTIVE = 'ACTIVE';                // Tenant is fully active (paid or within grace period)
    case SUSPENDED = 'SUSPENDED';          // Access restricted due to failed payment or admin action
    case INACTIVE = 'INACTIVE';            // Tenant disabled manually or expired trial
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

}