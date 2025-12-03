<?php

namespace App\Services\Contracts;

use App\Models\User;
use App\Models\Tenant;

/**
 * User Service Interface
 * Defines contract for user management operations
 */
interface UserServiceInterface
{
    /**
     * Create a new user with specified data
     */
    public function createUser(array $userData): User;

    /**
     * Create a manager user with tenant
     */
    public function createManagerWithTenant(array $userData, array $tenantData): array;

    /**
     * Update user information
     */
    public function updateUser(int $userId, array $userData): User;

    /**
     * Deactivate user (soft delete)
     */
    public function deactivateUser(int $userId): bool;

    /**
     * Activate user (restore from soft delete)
     */
    public function activateUser(int $userId): bool;

    /**
     * Check if email is available
     */
    public function isEmailAvailable(string $email): bool;

    /**
     * Check if username is available
     */
    public function isUsernameAvailable(string $username): bool;
}