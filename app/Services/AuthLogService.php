<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Enhanced Authentication Logging Service
 * Provides structured logging for authentication and security events
 * with daily rotation and ELK stack preparation
 */
class AuthLogService
{
    /**
     * Log successful authentication
     */
    public static function logLogin(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_login',
            'success' => true,
            'user_id' => $data['user_id'] ?? null,
            'email' => $data['email'] ?? null,
            'role' => $data['role'] ?? null,
            'tenant_id' => $data['tenant_id'] ?? null,
        ]);

        Log::channel('auth')->info('User login successful', $logData);
    }

    /**
     * Log failed authentication attempt
     */
    public static function logFailedLogin(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_login',
            'status' => 'failed',
            'email' => $data['email'] ?? null,
            'reason' => $data['reason'] ?? 'invalid_credentials',
        ]);

        Log::channel('security')->warning('Failed login attempt', $logData);
    }

    /**
     * Log user logout
     */
    public static function logLogout(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_logout',
            'success' => true,
            'user_id' => $data['user_id'] ?? null,
            'session_duration' => $data['session_duration'] ?? null,
        ]);

        Log::channel('auth')->info('User logout', $logData);
    }

    /**
     * Log JWT token generation
     */
    public static function logTokenGenerated(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'jwt_token_generated',
            'user_id' => $data['user_id'] ?? null,
            'role' => $data['role'] ?? null,
            'tenant_id' => $data['tenant_id'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        Log::channel('auth')->info('JWT token generated', $logData);
    }

    /**
     * Log token validation failures
     */
    public static function logTokenValidationFailed(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'jwt_validation_failed',
            'error' => $data['error'] ?? null,
            'token_snippet' => $data['token_snippet'] ?? null,
        ]);

        Log::channel('security')->warning('JWT token validation failed', $logData);
    }



    /**
     * Log access token refresh
     */
    public static function logTokenRefresh(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'token_refresh',
            'user_id' => $data['user_id'] ?? null,
        ]);

        Log::channel('auth')->info('Access token refreshed', $logData);
    }

    /**
     * Log role-based access denial
     */
    public static function logAccessDenied(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'access_denied',
            'reason' => 'insufficient_role',
            'user_id' => $data['user_id'] ?? null,
            'user_role' => $data['user_role'] ?? null,
            'required_roles' => $data['required_roles'] ?? null,
            'endpoint' => $data['endpoint'] ?? null,
        ]);

        Log::channel('security')->warning('Role-based access denied', $logData);
    }

    /**
     * Log cross-tenant access attempt
     */
    public static function logCrossTenantAttempt(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'cross_tenant_access_attempt',
            'user_id' => $data['user_id'] ?? null,
            'user_tenant_id' => $data['user_tenant_id'] ?? null,
            'requested_tenant_id' => $data['requested_tenant_id'] ?? null,
            'endpoint' => $data['endpoint'] ?? null,
        ]);

        Log::channel('security')->error('Cross-tenant access attempt', $logData);
    }

    /**
     * Log API access for sensitive endpoints
     */
    public static function logApiAccess(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'api_access',
            'user_id' => $data['user_id'] ?? null,
            'role' => $data['role'] ?? null,
            'tenant_id' => $data['tenant_id'] ?? null,
            'endpoint' => $data['endpoint'] ?? null,
            'method' => $data['method'] ?? null,
        ]);

        Log::channel('access')->info('API endpoint accessed', $logData);
    }

    /**
     * Log rate limiting violations
     */
    public static function logRateLimitExceeded(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'rate_limit_exceeded',
            'limit_key' => $data['limit_key'] ?? null,
            'endpoint' => $data['endpoint'] ?? null,
        ]);

        Log::channel('security')->warning('Rate limit exceeded', $logData);
    }

    /**
     * Log session revocation
     */
    public static function logSessionRevoked(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'session_revoked',
            'user_id' => $data['user_id'] ?? null,
            'revoked_sessions_count' => $data['revoked_sessions_count'] ?? 1,
            'revocation_type' => $data['revocation_type'] ?? 'single', // 'single' or 'all'
        ]);

        Log::channel('auth')->info('User session(s) revoked', $logData);
    }

    /**
     * Log user creation
     */
    public static function logUserCreated(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_created',
            'user_id' => $data['user_id'] ?? null,
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
            'role' => $data['role'] ?? null,
            'tenant_id' => $data['tenant_id'] ?? null,
        ]);

        Log::channel('audit')->info('New user created', $logData);
    }

    /**
     * Log manager registration
     */
    public static function logManagerRegistered(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'manager_registered',
            'user_id' => $data['user_id'] ?? null,
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
            'tenant_id' => $data['tenant_id'] ?? null,
            'tenant_name' => $data['tenant_name'] ?? null,
        ]);

        Log::channel('audit')->info('Manager registered with new tenant', $logData);
    }

    /**
     * Log user update
     */
    public static function logUserUpdated(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_updated',
            'user_id' => $data['user_id'] ?? null,
            'updated_fields' => $data['updated_fields'] ?? [],
        ]);

        Log::channel('audit')->info('User information updated', $logData);
    }

    /**
     * Log user deactivation
     */
    public static function logUserDeactivated(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_deactivated',
            'user_id' => $data['user_id'] ?? null,
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
        ]);

        Log::channel('audit')->warning('User account deactivated', $logData);
    }

    /**
     * Log user activation
     */
    public static function logUserActivated(array $data): void
    {
        $logData = self::enrichLogData([
            'event' => 'user_activated',
            'user_id' => $data['user_id'] ?? null,
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
        ]);

        Log::channel('audit')->info('User account activated', $logData);
    }

    /**
     * Enrich log data with standard fields for ELK stack compatibility
     */
    private static function enrichLogData(array $data): array
    {
        return array_merge($data, [
            '@timestamp' => Carbon::now()->toISOString(),
            'application' => config('app.name', 'ExportPro'),
            'environment' => config('app.env', 'production'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'request_id' => request()->header('X-Request-ID') ?? uniqid('req_', true),
            'session_id' => session()->getId(),
        ]);
    }
}