<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Authentication Service Provider
 * Binds authentication interfaces to implementations
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind repository interfaces to implementations
        $this->app->bind(
            \App\Repositories\Contracts\UserRepositoryInterface::class,
            \App\Repositories\UserRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\RefreshTokenRepositoryInterface::class,
            \App\Repositories\RefreshTokenRepository::class
        );

        // Bind service interfaces to implementations
        $this->app->bind(
            \App\Services\Contracts\JwtServiceInterface::class,
            \App\Services\JwtService::class
        );

        $this->app->bind(
            \App\Services\Contracts\AuthServiceInterface::class,
            \App\Services\AuthService::class
        );

        $this->app->bind(
            \App\Services\Contracts\UserServiceInterface::class,
            \App\Services\UserService::class
        );

        // Register JWT service as singleton for performance
        $this->app->singleton(\App\Services\JwtService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
