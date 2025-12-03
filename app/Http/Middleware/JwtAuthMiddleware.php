<?php

namespace App\Http\Middleware;

use App\Services\Contracts\JwtServiceInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * JWT Authentication Middleware
 * Validates JWT tokens and sets authenticated user context
 */
class JwtAuthMiddleware
{
    private JwtServiceInterface $jwtService;
    private UserRepositoryInterface $userRepository;

    public function __construct(
        JwtServiceInterface $jwtService,
        UserRepositoryInterface $userRepository
    ) {
        $this->jwtService = $jwtService;
        $this->userRepository = $userRepository;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Extract token from Authorization header
        $token = $this->extractToken($request);

        if (!$token) {
            return $this->unauthorizedResponse('Missing authorization token');
        }

        // Validate JWT token
        $payload = $this->jwtService->validateToken($token);
        if (!$payload) {
            return $this->unauthorizedResponse('Invalid or expired token');
        }

        // Get user from token payload
        $userId = $payload['sub'] ?? null;
        if (!$userId) {
            return $this->unauthorizedResponse('Invalid token payload');
        }

        $user = $this->userRepository->findById($userId, true);
        if (!$user || $user->trashed()) {
            \App\Services\AuthLogService::logTokenValidationFailed([
                'error' => 'inactive_user_account',
                'user_id' => $userId,
            ]);
            return $this->unauthorizedResponse('User account is inactive');
        }

        // Set authenticated user context
        auth()->setUser($user);

        // Add JWT payload to request for middleware chain
        $request->attributes->set('jwt_payload', $payload);

        // Add current tenant ID
        $currentTenantId = $payload['tenant_id'] ?? null;
        $request->attributes->set('current_tenant_id', $currentTenantId);

        // Log access for audit (only for sensitive endpoints)
        if ($this->shouldLogAccess($request)) {
            \App\Services\AuthLogService::logApiAccess([
                'user_id' => $user->id,
                'role' => $user->role->value,
                'tenant_id' => $currentTenantId,
                'endpoint' => $request->getPathInfo(),
                'method' => $request->getMethod(),
            ]);
        }

        return $next($request);
    }

    /**
     * Extract JWT token from request
     */
    private function extractToken(Request $request): ?string
    {
        $authorization = $request->header('Authorization');

        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            return null;
        }

        return substr($authorization, 7); // Remove 'Bearer ' prefix
    }

    /**
     * Return unauthorized response
     */
    private function unauthorizedResponse(string $message): JsonResponse
    {
        return response()->json([
            'error' => 'Unauthorized',
            'message' => $message,
        ], 401);
    }

    /**
     * Determine if access should be logged for audit
     */
    private function shouldLogAccess(Request $request): bool
    {
        $sensitiveEndpoints = [
            'admin',
            'tenant',
            'switch',
            'users',
        ];

        $path = $request->getPathInfo();
        foreach ($sensitiveEndpoints as $endpoint) {
            if (str_contains($path, $endpoint)) {
                return true;
            }
        }

        return false;
    }
}
