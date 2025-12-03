<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Http\Responses\ErrorResponse;
use App\Exceptions\RateLimitException;
use App\Services\AuthLogService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Configurable Rate Limiting Middleware
 * Handles rate limiting for different endpoints with custom limits and windows
 */
class RateLimitMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param string $prefix Rate limit key prefix (e.g., 'login', 'api')
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $decayMinutes Time window in minutes
     */
    public function handle(Request $request, Closure $next, string $prefix = 'api', int $maxAttempts = 60, int $decayMinutes = 1): Response
    {
        $key = $this->buildRateLimitKey($prefix, $request);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $this->logRateLimitExceeded($key, $request, $prefix);

            throw new RateLimitException(
                "Too many {$prefix} attempts. Please try again later."
            );
        }

        // Execute the request
        $response = $next($request);

        // Add rate limit headers to response
        $this->addRateLimitHeaders($response, $key, $maxAttempts);

        return $response;
    }

    /**
     * Build rate limit key based on IP and optional user identification
     */
    private function buildRateLimitKey(string $prefix, Request $request): string
    {
        $ip = $request->ip();

        // For authenticated requests, also include user ID for more granular limiting
        if (auth()->check()) {
            $userId = auth()->id();
            return "{$prefix}:user:{$userId}:{$ip}";
        }

        return "{$prefix}:ip:{$ip}";
    }

    /**
     * Log rate limit exceeded event
     */
    private function logRateLimitExceeded(string $key, Request $request, string $prefix): void
    {
        AuthLogService::logRateLimitExceeded([
            'limit_key' => $key,
            'endpoint' => $request->getMethod() . ' ' . $request->getPathInfo(),
            'prefix' => $prefix,
        ]);
    }

    /**
     * Add rate limit information to response headers
     */
    private function addRateLimitHeaders($response, string $key, int $maxAttempts): void
    {
        $remaining = RateLimiter::remaining($key, $maxAttempts);
        $retryAfter = RateLimiter::availableIn($key);

        if (method_exists($response, 'header')) {
            $response->header('X-RateLimit-Limit', $maxAttempts);
            $response->header('X-RateLimit-Remaining', max(0, $remaining));

            if ($remaining === 0) {
                $response->header('X-RateLimit-Reset', now()->addSeconds($retryAfter)->timestamp);
            }
        }
    }
}
