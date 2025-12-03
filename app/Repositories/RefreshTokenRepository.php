<?php

namespace App\Repositories;

use App\Models\RefreshToken;
use App\Repositories\Contracts\RefreshTokenRepositoryInterface;
use Carbon\Carbon;

/**
 * Refresh Token Repository Implementation
 * Handles all database operations for refresh tokens with proper security
 */
class RefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    /**
     * Store a new refresh token for user
     */
    public function store(int $userId, string $hashedToken, \DateTime $expiresAt): RefreshToken
    {
        return RefreshToken::create([
            'user_id' => $userId,
            'token_hash' => $hashedToken,
            'expires_at' => $expiresAt,
            'user_agent' => request()->header('User-Agent'),
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Find valid refresh token by hashed token
     */
    public function findValidToken(string $hashedToken): ?RefreshToken
    {
        return RefreshToken::with('user')
            ->where('token_hash', $hashedToken)
            ->valid()
            ->first();
    }

    /**
     * Revoke a specific refresh token
     */
    public function revokeToken(string $hashedToken): bool
    {
        return RefreshToken::where('token_hash', $hashedToken)
            ->update(['is_revoked' => true]);
    }

    /**
     * Revoke all refresh tokens for a user
     */
    public function revokeAllUserTokens(int $userId): bool
    {
        return RefreshToken::where('user_id', $userId)
            ->where('is_revoked', false)
            ->update(['is_revoked' => true]);
    }

    /**
     * Revoke all expired tokens (cleanup job)
     */
    public function revokeExpiredTokens(): int
    {
        return RefreshToken::expired()
            ->where('is_revoked', false)
            ->update(['is_revoked' => true]);
    }

    /**
     * Get active tokens count for user
     */
    public function getActiveTokensCount(int $userId): int
    {
        return RefreshToken::where('user_id', $userId)
            ->valid()
            ->count();
    }

    /**
     * Update token last used timestamp
     */
    public function updateLastUsed(string $hashedToken): bool
    {
        return RefreshToken::where('token_hash', $hashedToken)
            ->update(['last_used_at' => Carbon::now()]);
    }

    /**
     * Revoke oldest tokens for a user (for session limit enforcement)
     */
    public function revokeOldestTokens(int $userId, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        // Get the oldest active tokens for the user
        $oldestTokens = RefreshToken::where('user_id', $userId)
            ->valid()
            ->orderBy('last_used_at', 'asc')
            ->orderBy('created_at', 'asc')
            ->take($count)
            ->pluck('id');

        if ($oldestTokens->isEmpty()) {
            return 0;
        }

        // Revoke the oldest tokens
        return RefreshToken::whereIn('id', $oldestTokens)
            ->update(['is_revoked' => true]);
    }
}