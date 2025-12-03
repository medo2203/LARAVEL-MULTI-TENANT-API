<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register custom authentication and authorization middleware
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JwtAuthMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'tenant.scope' => \App\Http\Middleware\TenantScopeMiddleware::class,
            'rate.limit' => \App\Http\Middleware\RateLimitMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle custom exceptions with their render methods
        $exceptions->render(function (\App\Exceptions\ValidationException $e) {
            return $e->render();
        });

        $exceptions->render(function (\App\Exceptions\AuthenticationException $e) {
            return $e->render();
        });

        $exceptions->render(function (\App\Exceptions\AuthorizationException $e) {
            return $e->render();
        });

        $exceptions->render(function (\App\Exceptions\ResourceNotFoundException $e) {
            return $e->render();
        });

        $exceptions->render(function (\App\Exceptions\BusinessLogicException $e) {
            return $e->render();
        });

        $exceptions->render(function (\App\Exceptions\RateLimitException $e) {
            return $e->render();
        });

        $exceptions->render(function (\App\Exceptions\ServiceUnavailableException $e) {
            return $e->render();
        });
    })->create();
