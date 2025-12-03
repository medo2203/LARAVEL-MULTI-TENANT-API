<?php

namespace App\Services;

use App\Models\User;
use App\Enums\Role;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\Contracts\JwtServiceInterface;
use App\Services\Contracts\UserServiceInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\RefreshTokenRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Authentication Service Implementation
 * Handles all authentication business logic with enterprise security
 */
class AuthService implements AuthServiceInterface
{
    private JwtServiceInterface $jwtService;
    private UserRepositoryInterface $userRepository;
    private RefreshTokenRepositoryInterface $refreshTokenRepository;
    private UserServiceInterface $userService;

    public function __construct(
        JwtServiceInterface $jwtService,
        UserRepositoryInterface $userRepository,
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        UserServiceInterface $userService
    ) {
        $this->jwtService = $jwtService;
        $this->userRepository = $userRepository;
        $this->refreshTokenRepository = $refreshTokenRepository;
        $this->userService = $userService;
    }

    /**
     * Authenticate user with email/password
     */
    public function login(string $email, string $password): array
    {
        // Rate limiting would be handled by middleware
        $user = $this->validateCredentials($email, $password);

        if (!$user) {
            \App\Services\AuthLogService::logFailedLogin([
                'email' => $email,
                'reason' => 'invalid_credentials',
            ]);

            throw ValidationException::withMessages([
                'email' => ['Invalid credentials provided.'],
            ]);
        }

        // Check if user account is active (not soft deleted)
        if ($user->trashed()) {
            throw ValidationException::withMessages([
                'email' => ['Account is deactivated. Please contact support.'],
            ]);
        }

        // Generate token pair
        $tokens = $this->generateTokenPair($user);

        \App\Services\AuthLogService::logLogin([
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role->value,
            'tenant_id' => $user->tenant_id,
        ]);

        return [
            'user' => $user->load(['tenant', 'settings']),
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'expires_in' => config('auth.jwt.access_token_lifetime', 3600),
        ];
    }

    /**
     * Register a new manager user with their tenant organization
     */
    public function registerManager(array $userData, array $tenantData): array
    {
        try {
            // Create manager and tenant using UserService
            $result = $this->userService->createManagerWithTenant($userData, $tenantData);

            $user = $result['user'];
            $tenant = $result['tenant'];

            // Generate initial token pair for immediate login
            $tokens = $this->generateTokenPair($user);

            return [
                'user' => $user,
                'tenant' => $tenant,
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'expires_in' => config('auth.jwt.access_token_lifetime', 3600),
                'message' => 'Manager registration successful. Welcome to the platform!',
            ];

        } catch (\Exception $e) {
            \App\Services\AuthLogService::logFailedLogin([
                'email' => $userData['email'] ?? 'unknown',
                'reason' => 'registration_failed',
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Logout user (revoke refresh token)
     */
    public function logout(string $refreshToken): bool
    {
        $hashedToken = hash('sha256', $refreshToken);

        $token = $this->refreshTokenRepository->findValidToken($hashedToken);
        if (!$token) {
            return false; // Token not found or already expired
        }

        $success = $this->refreshTokenRepository->revokeToken($hashedToken);

        if ($success) {
            \App\Services\AuthLogService::logLogout([
                'user_id' => $token->user_id,
            ]);
        }

        return $success;
    }

    /**
     * Refresh access token using refresh token
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        $hashedToken = hash('sha256', $refreshToken);

        $tokenRecord = $this->refreshTokenRepository->findValidToken($hashedToken);
        if (!$tokenRecord) {
            Log::warning('Invalid refresh token used', [
                'ip' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
            ]);

            throw ValidationException::withMessages([
                'refresh_token' => ['Invalid or expired refresh token.'],
            ]);
        }

        $user = $tokenRecord->user;

        // Check if user still exists and is active
        if (!$user || $user->trashed()) {
            $this->refreshTokenRepository->revokeToken($hashedToken);
            throw ValidationException::withMessages([
                'refresh_token' => ['User account is no longer active.'],
            ]);
        }

        // Update last used timestamp
        $this->refreshTokenRepository->updateLastUsed($hashedToken);

        // Generate new access token
        $accessToken = $this->jwtService->generateAccessToken($user);

        \App\Services\AuthLogService::logTokenRefresh([
            'user_id' => $user->id,
        ]);

        return [
            'access_token' => $accessToken,
            'expires_in' => config('auth.jwt.access_token_lifetime', 3600),
            'user' => $user->load(['tenant', 'settings']),
        ];
    }



    /**
     * Revoke all user sessions
     */
    public function revokeAllSessions(int $userId): bool
    {
        $success = $this->refreshTokenRepository->revokeAllUserTokens($userId);

        if ($success) {
            \App\Services\AuthLogService::logSessionRevoked([
                'user_id' => $userId,
                'revocation_type' => 'all',
            ]);
        }

        return $success;
    }

    /**
     * Validate user credentials
     */
    public function validateCredentials(string $email, string $password): ?User
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user || !Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Generate token pair (access + refresh)
     */
    public function generateTokenPair(User $user): array
    {
        // Handle existing tokens based on configuration
        $allowMultipleSessions = config('auth.jwt.allow_multiple_sessions', false);
        $maxActiveSessions = config('auth.jwt.max_active_sessions', 5);

        if (!$allowMultipleSessions) {
            // Single session mode: revoke all existing tokens
            $this->refreshTokenRepository->revokeAllUserTokens($user->id);

            \App\Services\AuthLogService::logSessionRevoked([
                'user_id' => $user->id,
                'revocation_type' => 'previous_sessions_on_login',
                'reason' => 'single_session_mode',
            ]);
        } else {
            // Multi-session mode: enforce session limit
            $activeCount = $this->refreshTokenRepository->getActiveTokensCount($user->id);

            if ($activeCount >= $maxActiveSessions) {
                // Revoke oldest tokens to make room
                $this->revokeOldestTokens($user->id, $activeCount - $maxActiveSessions + 1);

                \App\Services\AuthLogService::logSessionRevoked([
                    'user_id' => $user->id,
                    'revocation_type' => 'oldest_sessions',
                    'reason' => 'session_limit_reached',
                    'max_sessions' => $maxActiveSessions,
                ]);
            }
        }

        // Generate access token
        $accessToken = $this->jwtService->generateAccessToken($user);        // Generate refresh token
        $refreshToken = $this->jwtService->generateRefreshToken();
        $hashedRefreshToken = hash('sha256', $refreshToken);

        // Store refresh token in database
        $expiresAt = Carbon::now()->addDays(config('auth.jwt.refresh_token_days', 30));
        $this->refreshTokenRepository->store($user->id, $hashedRefreshToken, $expiresAt);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
        ];
    }

    /**
     * Revoke oldest tokens for a user (used for session limit enforcement)
     */
    private function revokeOldestTokens(int $userId, int $count): void
    {
        $this->refreshTokenRepository->revokeOldestTokens($userId, $count);
    }
}