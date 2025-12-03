<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

/**
 * Standardized API Response Mapper
 * Provides consistent response format across the application
 */
class ApiResponse
{
    /**
     * Success response (200)
     */
    public static function success(string $message = 'Operation successful', mixed $data = null, array $meta = []): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => array_merge([
                'timestamp' => Carbon::now()->toISOString(),
                'request_id' => self::getRequestId(),
            ], $meta),
        ], 200);
    }

    /**
     * Created response (201)
     */
    public static function created(string $message = 'Resource created successfully', mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => [
                'timestamp' => Carbon::now()->toISOString(),
                'request_id' => self::getRequestId(),
            ],
        ], 201);
    }

    /**
     * No content response (204)
     */
    public static function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    /**
     * Paginated response with metadata
     */
    public static function paginated(mixed $data, array $pagination, string $message = 'Data retrieved successfully'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'pagination' => $pagination,
            'meta' => [
                'timestamp' => Carbon::now()->toISOString(),
                'request_id' => self::getRequestId(),
            ],
        ], 200);
    }

    /**
     * Get unique request ID for tracing
     */
    private static function getRequestId(): string
    {
        return request()->header('X-Request-ID') ?? uniqid('req_', true);
    }
}