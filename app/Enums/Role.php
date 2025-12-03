<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'ADMIN';        // Super Admin
    case MANAGER = 'MANAGER';    // Tenant owner
    case ASSISTANT = 'ASSISTANT';// Assigned by manager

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
            self::ADMIN => 'Administrator',
            self::MANAGER => 'Manager',
            self::ASSISTANT => 'Assistant',
        };
    }

    /**
     * Check if the role is admin
     */
    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    /**
     * Check if the role is a manager
     */
    public function isManager(): bool
    {
        return $this === self::MANAGER;
    }

    /**
     * Check if the role is assistant
     */
    public function isAssistant(): bool
    {
        return $this === self::ASSISTANT;
    }

    /**
     * Check if role has any elevated privileges (admin or manager)
     */
    public function isElevated(): bool
    {
        return in_array($this, [self::ADMIN, self::MANAGER]);
    }
}
