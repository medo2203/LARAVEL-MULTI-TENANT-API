<?php

namespace App\Services;

use App\Models\User;
use App\Models\Tenant;
use App\Enums\Role;
use App\Enums\TenantStatus;
use App\Services\Contracts\UserServiceInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Exceptions\ValidationException;
use App\Exceptions\BusinessLogicException;

/**
 * User Service Implementation
 * Handles user management operations with business logic
 */
class UserService implements UserServiceInterface
{
    private UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Create a new user with specified data
     */
    public function createUser(array $userData): User
    {
        // Validate required fields
        $this->validateUserData($userData);

        // Hash password if provided
        if (isset($userData['password'])) {
            $userData['password'] = Hash::make($userData['password']);
        }

        // Create user
        $user = User::create($userData);

        // Create default user settings
        $user->settings()->create([
            'language' => \App\Enums\Language::ENGLISH,
            'currency' => \App\Enums\Currency::USD,
        ]);

        \App\Services\AuthLogService::logUserCreated([
            'user_id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role->value,
            'tenant_id' => $user->tenant_id,
        ]);

        return $user->fresh(['settings']);
    }

    /**
     * Create a manager user with tenant
     */
    public function createManagerWithTenant(array $userData, array $tenantData): array
    {
        return DB::transaction(function () use ($userData, $tenantData) {
            // Validate manager role
            if (isset($userData['role']) && $userData['role'] !== Role::MANAGER) {
                throw new ValidationException('Invalid role for manager registration');
            }

            // Create tenant first
            $tenant = Tenant::create([
                'name' => $tenantData['name'],
                'status' => $tenantData['status'] ?? TenantStatus::ACTIVE,
            ]);

            // Add tenant_id to user data and set role
            $userData['tenant_id'] = $tenant->id;
            $userData['role'] = Role::MANAGER;

            // Create user
            $user = $this->createUser($userData);

            \App\Services\AuthLogService::logManagerRegistered([
                'user_id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
            ]);

            return [
                'user' => $user,
                'tenant' => $tenant,
            ];
        });
    }

    /**
     * Update user information
     */
    public function updateUser(int $userId, array $userData): User
    {
        $user = User::findOrFail($userId);

        // Remove password from update if empty
        if (isset($userData['password']) && empty($userData['password'])) {
            unset($userData['password']);
        }

        // Hash new password if provided
        if (isset($userData['password'])) {
            $userData['password'] = Hash::make($userData['password']);
        }

        $user->update($userData);

        \App\Services\AuthLogService::logUserUpdated([
            'user_id' => $user->id,
            'updated_fields' => array_keys($userData),
        ]);

        return $user->fresh(['tenant', 'settings']);
    }

    /**
     * Deactivate user (soft delete)
     */
    public function deactivateUser(int $userId): bool
    {
        $user = User::findOrFail($userId);

        // Cannot deactivate super admin
        if ($user->isSuperAdmin()) {
            throw new BusinessLogicException('Cannot deactivate super admin user');
        }

        $success = $user->delete();

        if ($success) {
            \App\Services\AuthLogService::logUserDeactivated([
                'user_id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ]);
        }

        return $success;
    }

    /**
     * Activate user (restore from soft delete)
     */
    public function activateUser(int $userId): bool
    {
        $user = User::withTrashed()->findOrFail($userId);
        $success = $user->restore();

        if ($success) {
            \App\Services\AuthLogService::logUserActivated([
                'user_id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ]);
        }

        return $success;
    }

    /**
     * Check if email is available
     */
    public function isEmailAvailable(string $email): bool
    {
        return !User::where('email', $email)->exists();
    }

    /**
     * Check if username is available
     */
    public function isUsernameAvailable(string $username): bool
    {
        return !User::where('username', $username)->exists();
    }

    /**
     * Validate user data
     */
    private function validateUserData(array $userData): void
    {
        $requiredFields = ['username', 'first_name', 'last_name', 'email', 'role'];

        foreach ($requiredFields as $field) {
            if (!isset($userData[$field]) || empty($userData[$field])) {
                throw new ValidationException("Field '{$field}' is required");
            }
        }

        // Validate role is valid enum
        if (!($userData['role'] instanceof Role)) {
            throw new ValidationException('Invalid role provided');
        }

        // Check email uniqueness
        if (!$this->isEmailAvailable($userData['email'])) {
            throw new ValidationException('Email address is already registered');
        }

        // Check username uniqueness
        if (!$this->isUsernameAvailable($userData['username'])) {
            throw new ValidationException('Username is already taken');
        }
    }
}