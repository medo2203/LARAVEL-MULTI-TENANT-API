<?php

namespace App\Services\Contracts;

use App\Http\Requests\Auth\RegisterManagerDto;
use App\Models\User;

/**
 * Authentication Service Interface
 * Defines contract for authentication operations
 */
interface AuthServiceInterface
{
    /**
     * Authenticate user with email/password
     */
    public function login(string $email, string $password): array;

    /**
     * Register a new manager user with their tenant organization
     */
    public function registerManager(array $userData, array $tenantData): array;

    /**
     * Logout user (revoke refresh token)
     */
    public function logout(string $refreshToken): bool;

    /**
     * Refresh access token using refresh token
     */
    public function refreshAccessToken(string $refreshToken): array;

    /**
     * Revoke all user sessions
     */
    public function revokeAllSessions(int $userId): bool;

    /**
     * Validate user credentials
     */
    public function validateCredentials(string $email, string $password): ?User;

    /**
     * Generate token pair (access + refresh)
     */
    public function generateTokenPair(User $user): array;
}