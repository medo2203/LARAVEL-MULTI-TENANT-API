<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * User Repository Interface
 * Defines contract for user data access operations
 */
interface UserRepositoryInterface
{
    /**
     * Find user by email with tenant relationship
     */
    public function findByEmail(string $email): ?User;

    /**
     * Find user by ID with optional tenant loading
     */
    public function findById(int $id, bool $withTenant = false): ?User;

    /**
     * Find user by username
     */
    public function findByUsername(string $username): ?User;

    /**
     * Get all users for a specific tenant
     */
    public function getUsersByTenant(int $tenantId): Collection;

    /**
     * Get all managers (one per tenant)
     */
    public function getManagers(): Collection;

    /**
     * Get assistants for a specific tenant
     */
    public function getAssistantsByTenant(int $tenantId): Collection;

    /**
     * Create a new user
     */
    public function create(array $userData): User;

    /**
     * Update user data
     */
    public function update(int $userId, array $userData): bool;

    /**
     * Soft delete user
     */
    public function delete(int $userId): bool;

    /**
     * Check if user has access to tenant
     */
    public function hasAccessToTenant(int $userId, int $tenantId): bool;
}