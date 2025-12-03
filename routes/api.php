<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;


// Root endpoint for API health check
Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'API v1 is running',
    ]);
});

Route::prefix('v1')->group(function () {



    // Authentication routes (public)
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])
            ->middleware(['rate.limit:5,60']); // 5 attempts per minute
        Route::post('register', [AuthController::class, 'register'])
            ->middleware(['rate.limit:3,60']); // 3 registration attempts per minute
        Route::post('refresh', [AuthController::class, 'refresh'])
            ->middleware(['rate.limit:10,60']); // 10 refreshes per minute
        Route::get('health', [AuthController::class, 'healthCheck']);

        // Protected auth routes (require JWT authentication)
        Route::middleware(['jwt.auth'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::post('revoke-sessions', [AuthController::class, 'revokeAllSessions'])
                ->middleware(['rate.limit:3,300']); // 3 revokes per 5 minutes


        });
    });

    // Protected API routes (require JWT authentication)
    Route::middleware(['jwt.auth'])->group(function () {

        // Tenant-scoped routes (require tenant association)
        Route::middleware(['tenant.scope'])->group(function () {

            // Manager and Admin routes
            Route::middleware(['role:admin,manager'])->prefix('management')->group(function () {
                // User management endpoints will go here
                Route::get('users', function () {
                    return response()->json(['message' => 'User management endpoint']);
                });
            });

            // Assistant level routes (all authenticated users)
            Route::prefix('workspace')->group(function () {
                // Regular workspace endpoints will go here
                Route::get('dashboard', function () {
                    return response()->json(['message' => 'Dashboard endpoint']);
                });
            });
        });

        // Super admin routes (no tenant scoping required)
        Route::middleware(['role:admin'])->prefix('admin')->group(function () {
            Route::get('tenants', function () {
                return response()->json(['message' => 'Admin tenants endpoint']);
            });
        });
    });

});