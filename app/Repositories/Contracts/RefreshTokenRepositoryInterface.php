<?php

namespace App\Repositories\Contracts;

use App\Models\RefreshToken;

/**
 * Refresh Token Repository Interface
 * Defines contract for refresh token data access operations
 */
interface RefreshTokenRepositoryInterface
{
    /**
     * Store a new refresh token for user
     */
    public function store(int $userId, string $hashedToken, \DateTime $expiresAt): RefreshToken;

    /**
     * Find valid refresh token by hashed token
     */
    public function findValidToken(string $hashedToken): ?RefreshToken;

    /**
     * Revoke a specific refresh token
     */
    public function revokeToken(string $hashedToken): bool;

    /**
     * Revoke all refresh tokens for a user
     */
    public function revokeAllUserTokens(int $userId): bool;

    /**
     * Revoke all expired tokens (cleanup job)
     */
    public function revokeExpiredTokens(): int;

    /**
     * Get active tokens count for user
     */
    public function getActiveTokensCount(int $userId): int;

    /**
     * Update token last used timestamp
     */
    public function updateLastUsed(string $hashedToken): bool;

    /**
     * Revoke oldest tokens for a user (for session limit enforcement)
     */
    public function revokeOldestTokens(int $userId, int $count): int;
}