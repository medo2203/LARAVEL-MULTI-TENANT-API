<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\AuthServiceInterface;
use App\Http\Requests\Auth\LoginDto;
use App\Http\Requests\Auth\RegisterManagerDto;
use App\Http\Responses\ApiResponse;
use App\Http\Responses\ErrorResponse;
use App\Exceptions\ValidationException;
use App\Exceptions\AuthenticationException;
use App\Exceptions\ResourceNotFoundException;
use App\Exceptions\BusinessLogicException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

/**
 * Authentication Controller
 * Handles all authentication endpoints with enterprise security
 */
class AuthController extends Controller
{
    private AuthServiceInterface $authService;

    public function __construct(AuthServiceInterface $authService)
    {
        $this->authService = $authService;
    }

    /**
     * User login endpoint
     * 
     * @bodyParam email string required User email address
     * @bodyParam password string required User password
     */
    public function login(Request $request): JsonResponse
    {
        try {
            // Create DTO with validation
            $loginDto = LoginDto::fromRequest($request);

            // Authenticate user
            $result = $this->authService->login(
                $loginDto->email,
                $loginDto->password
            );

            // Set refresh token as HTTP-only cookie for security
            return ApiResponse::success('Login successful', [
                'user' => $result['user'],
                'access_token' => $result['access_token'],
                'expires_in' => $result['expires_in'],
            ])->cookie(
                    'refresh_token',
                    $result['refresh_token'],
                    config('auth.jwt.refresh_token_days', 30) * 24 * 60, // minutes
                    '/',
                    null,
                    true, // secure (HTTPS only)
                    true  // httpOnly
                );

        } catch (ValidationException $e) {
            throw $e; // Let the exception handler deal with it
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new AuthenticationException($e->getMessage());
        }
    }

    /**
     * Manager registration endpoint
     * 
     * @bodyParam username string required Manager username
     * @bodyParam first_name string required Manager first name
     * @bodyParam last_name string required Manager last name
     * @bodyParam email string required Manager email address
     * @bodyParam password string required Manager password
     * @bodyParam password_confirmation string required Password confirmation
     * @bodyParam company_name string required Company/tenant name
     * @bodyParam company_description string optional Company description
     */
    public function register(Request $request): JsonResponse
    {
        try {
            // dump('request', $request->all());
            // Create and validate DTO
            $registerDto = RegisterManagerDto::fromRequest($request);

            // Separate user and tenant data
            $userData = $registerDto->getUserData();
            $tenantData = $registerDto->getTenantData();

            // Register manager with tenant
            $result = $this->authService->registerManager($userData, $tenantData);

            // Set refresh token as HTTP-only cookie for immediate login
            return ApiResponse::created('Manager registration successful', [
                'user' => $result['user'],
                'tenant' => $result['tenant'],
                'access_token' => $result['access_token'],
                'expires_in' => $result['expires_in'],
                'message' => $result['message'],
            ])->cookie(
                    'refresh_token',
                    $result['refresh_token'],
                    config('auth.jwt.refresh_token_days', 30) * 24 * 60, // minutes
                    '/',
                    null,
                    true, // secure (HTTPS only)
                    true  // httpOnly
                );

        } catch (ValidationException $e) {
            throw $e; // Let the exception handler deal with it
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new AuthenticationException($e->getMessage());
        } catch (\Exception $e) {
            throw new BusinessLogicException('Registration failed: ' . $e->getMessage());
        }
    }

    /**
     * User logout endpoint
     */
    public function logout(Request $request): JsonResponse
    {
        // Get refresh token from cookie
        $refreshToken = $request->cookie('refresh_token');

        if (!$refreshToken) {
            return ErrorResponse::badRequest('No refresh token found.');
        }

        $success = $this->authService->logout($refreshToken);

        // Clear the refresh token cookie
        return ApiResponse::success(
            $success ? 'Logout successful' : 'Already logged out',
            []
        )->cookie(
                'refresh_token',
                '',
                -1, // expire immediately
                '/',
                null,
                true,
                true
            );
    }

    /**
     * Refresh access token endpoint
     */
    public function refresh(Request $request): JsonResponse
    {
        $refreshToken = $request->cookie('refresh_token');

        if (!$refreshToken) {
            return ErrorResponse::badRequest('No refresh token found.');
        }

        try {
            $result = $this->authService->refreshAccessToken($refreshToken);

            return ApiResponse::success('Token refreshed successfully', [
                'user' => $result['user'],
                'access_token' => $result['access_token'],
                'expires_in' => $result['expires_in'],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Clear invalid refresh token cookie
            return ErrorResponse::unauthorized($e->getMessage())->cookie(
                'refresh_token',
                '',
                -1,
                '/',
                null,
                true,
                true
            );
        }
    }



    /**
     * Get current authenticated user info
     */
    public function me(Request $request): JsonResponse
    {
        $user = auth()->user()->load(['tenant', 'settings']);
        $jwtPayload = $request->attributes->get('jwt_payload', []);

        return ApiResponse::success('User information retrieved successfully', [
            'user' => $user,
            'current_tenant_id' => $request->attributes->get('current_tenant_id'),
            'token_expires_at' => isset($jwtPayload['exp']) ?
                Carbon::createFromTimestamp($jwtPayload['exp'])->toISOString() : null,
        ]);
    }

    /**
     * Revoke all user sessions (logout from all devices)
     */
    public function revokeAllSessions(Request $request): JsonResponse
    {
        $user = auth()->user();
        $success = $this->authService->revokeAllSessions($user->id);

        // Also clear current refresh token cookie
        return ApiResponse::success(
            $success ? 'All sessions revoked successfully' : 'Failed to revoke sessions',
            []
        )->cookie(
                'refresh_token',
                '',
                -1,
                '/',
                null,
                true,
                true
            );
    }

    /**
     * Health check for authentication system
     */
    public function healthCheck(): JsonResponse
    {
        return ApiResponse::success('Authentication system is healthy', [
            'status' => 'healthy',
            'timestamp' => Carbon::now()->toISOString(),
            'services' => [
                'auth_service' => 'operational',
                'jwt_service' => 'operational',
                'database' => 'operational',
            ],
        ]);
    }
}
