<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-Based Authorization Middleware
 * Restricts access based on user roles: ADMIN, MANAGER, ASSISTANT
 */
class RoleMiddleware
{
    /**
     * Handle an incoming request.
     * 
     * @param string ...$allowedRoles Roles allowed to access this endpoint
     */
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = auth()->user();

        if (!$user) {
            return $this->forbiddenResponse('Authentication required');
        }

        // Convert string roles to Role enum instances for comparison
        $allowedRoleEnums = array_map(function ($role) {
            return Role::tryFrom(strtoupper($role));
        }, $allowedRoles);

        // Remove any invalid role strings
        $allowedRoleEnums = array_filter($allowedRoleEnums);

        if (empty($allowedRoleEnums)) {
            Log::error('Invalid roles specified in RoleMiddleware', [
                'provided_roles' => $allowedRoles,
                'endpoint' => $request->getPathInfo(),
            ]);
            return $this->forbiddenResponse('Invalid role configuration');
        }

        // Check if user's role is in the allowed roles
        if (!in_array($user->role, $allowedRoleEnums)) {
            \App\Services\AuthLogService::logAccessDenied([
                'user_id' => $user->id,
                'user_role' => $user->role->value,
                'required_roles' => array_map(fn($role) => $role->value, $allowedRoleEnums),
                'endpoint' => $request->getMethod() . ' ' . $request->getPathInfo(),
            ]);

            return $this->forbiddenResponse(
                'Insufficient privileges. Required roles: ' .
                implode(', ', array_map(fn($role) => $role->value, $allowedRoleEnums))
            );
        }

        return $next($request);
    }

    /**
     * Return forbidden response
     */
    private function forbiddenResponse(string $message): JsonResponse
    {
        return response()->json([
            'error' => 'Forbidden',
            'message' => $message,
        ], 403);
    }
}
