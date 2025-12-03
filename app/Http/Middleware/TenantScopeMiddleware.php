<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant Scoping Middleware
 * Ensures all tenant-specific queries respect tenant boundaries
 */
class TenantScopeMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user) {
            return $this->forbiddenResponse('Authentication required');
        }

        // Get current tenant ID from JWT payload (considering impersonation)
        $currentTenantId = $request->attributes->get('current_tenant_id');

        // Super admins can access any tenant (especially when impersonating)
        if ($user->isSuperAdmin()) {
            // Set tenant context for queries
            if ($currentTenantId) {
                $this->setTenantContext($currentTenantId);
            }
            return $next($request);
        }

        // Regular users must have a tenant
        if (!$user->tenant_id) {
            Log::error('User without tenant tried to access tenant-scoped resource', [
                'user_id' => $user->id,
                'role' => $user->role->value,
                'endpoint' => $request->getPathInfo(),
            ]);
            return $this->forbiddenResponse('No tenant association found');
        }

        // Verify user belongs to the tenant they're trying to access
        if ($currentTenantId && $currentTenantId !== $user->tenant_id) {
            \App\Services\AuthLogService::logCrossTenantAttempt([
                'user_id' => $user->id,
                'user_tenant_id' => $user->tenant_id,
                'requested_tenant_id' => $currentTenantId,
                'endpoint' => $request->getPathInfo(),
            ]);
            return $this->forbiddenResponse('Access denied to this tenant');
        }

        // Set tenant context for database queries
        $this->setTenantContext($user->tenant_id);

        // Add tenant ID to request for controllers
        $request->attributes->set('scoped_tenant_id', $user->tenant_id);

        return $next($request);
    }

    /**
     * Set global tenant context for database queries
     */
    private function setTenantContext(int $tenantId): void
    {
        // Store tenant ID in app container for global access
        app()->instance('current_tenant_id', $tenantId);

        // You could also set a global scope here if needed
        // This would automatically filter all Eloquent queries by tenant_id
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
