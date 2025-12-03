<?php

namespace App\Services\Contracts;

use App\Models\User;

/**
 * JWT Service Interface
 * Defines contract for JWT token operations
 */
interface JwtServiceInterface
{
    /**
     * Generate access token for user
     */
    public function generateAccessToken(User $user): string;

    /**
     * Generate refresh token
     */
    public function generateRefreshToken(): string;

    /**
     * Validate and decode JWT token
     */
    public function validateToken(string $token): ?array;

    /**
     * Extract user ID from token
     */
    public function getUserIdFromToken(string $token): ?int;

    /**
     * Extract tenant ID from token
     */
    public function getTenantIdFromToken(string $token): ?int;

    /**
     * Check if token is expired
     */
    public function isTokenExpired(string $token): bool;

    /**
     * Get token payload without validation (for debugging)
     */
    public function getTokenPayload(string $token): ?array;
}