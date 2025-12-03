<?php

namespace App\Repositories;

use App\Models\User;
use App\Enums\Role;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * User Repository Implementation
 * Handles all database operations for users with proper tenant scoping
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * Find user by email with tenant relationship
     */
    public function findByEmail(string $email): ?User
    {
        return User::with(['tenant', 'settings'])
            ->where('email', $email)
            ->first();
    }

    /**
     * Find user by ID with optional tenant loading
     */
    public function findById(int $id, bool $withTenant = false): ?User
    {
        $query = User::query();

        if ($withTenant) {
            $query->with(['tenant', 'settings']);
        }

        return $query->find($id);
    }

    /**
     * Find user by username
     */
    public function findByUsername(string $username): ?User
    {
        return User::with(['tenant', 'settings'])
            ->where('username', $username)
            ->first();
    }

    /**
     * Get all users for a specific tenant
     */
    public function getUsersByTenant(int $tenantId): Collection
    {
        return User::with('settings')
            ->where('tenant_id', $tenantId)
            ->orderBy('role')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Get all managers (one per tenant)
     */
    public function getManagers(): Collection
    {
        return User::with(['tenant', 'settings'])
            ->where('role', Role::MANAGER)
            ->get();
    }

    /**
     * Get assistants for a specific tenant
     */
    public function getAssistantsByTenant(int $tenantId): Collection
    {
        return User::with('settings')
            ->where('tenant_id', $tenantId)
            ->where('role', Role::ASSISTANT)
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Create a new user
     */
    public function create(array $userData): User
    {
        return User::create($userData);
    }

    /**
     * Update user data
     */
    public function update(int $userId, array $userData): bool
    {
        return User::where('id', $userId)->update($userData);
    }

    /**
     * Soft delete user
     */
    public function delete(int $userId): bool
    {
        $user = User::find($userId);
        return $user ? $user->delete() : false;
    }

    /**
     * Check if user has access to tenant
     */
    public function hasAccessToTenant(int $userId, int $tenantId): bool
    {
        $user = User::find($userId);

        if (!$user) {
            return false;
        }

        // Super admin has access to all tenants
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Regular users must belong to the tenant
        return $user->tenant_id === $tenantId;
    }
}