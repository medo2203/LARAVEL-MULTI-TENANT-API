<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

/**
 * Error Response Mapper
 * Handles all error responses with consistent format
 */
class ErrorResponse
{
    /**
     * Bad Request (400)
     */
    public static function badRequest(string $message = 'Bad request', array $errors = [], mixed $data = null): JsonResponse
    {
        return self::errorResponse(400, 'Bad Request', $message, $errors, $data);
    }

    /**
     * Unauthorized (401)
     */
    public static function unauthorized(string $message = 'Unauthorized access', array $errors = []): JsonResponse
    {
        return self::errorResponse(401, 'Unauthorized', $message, $errors);
    }

    /**
     * Forbidden (403)
     */
    public static function forbidden(string $message = 'Access forbidden', array $errors = []): JsonResponse
    {
        return self::errorResponse(403, 'Forbidden', $message, $errors);
    }

    /**
     * Not Found (404)
     */
    public static function notFound(string $message = 'Resource not found', array $errors = []): JsonResponse
    {
        return self::errorResponse(404, 'Not Found', $message, $errors);
    }

    /**
     * Method Not Allowed (405)
     */
    public static function methodNotAllowed(string $message = 'Method not allowed', array $errors = []): JsonResponse
    {
        return self::errorResponse(405, 'Method Not Allowed', $message, $errors);
    }

    /**
     * Validation Error (422)
     */
    public static function validationError(string $message = 'Validation failed', array $errors = []): JsonResponse
    {
        return self::errorResponse(422, 'Validation Error', $message, $errors);
    }

    /**
     * Too Many Requests (429)
     */
    public static function tooManyRequests(string $message = 'Too many requests', array $data = []): JsonResponse
    {
        return self::errorResponse(429, 'Too Many Requests', $message, [], $data);
    }

    /**
     * Internal Server Error (500)
     */
    public static function internalServerError(string $message = 'Internal server error', array $errors = []): JsonResponse
    {
        return self::errorResponse(500, 'Internal Server Error', $message, $errors);
    }

    /**
     * Service Unavailable (503)
     */
    public static function serviceUnavailable(string $message = 'Service temporarily unavailable', array $errors = []): JsonResponse
    {
        return self::errorResponse(503, 'Service Unavailable', $message, $errors);
    }

    /**
     * Conflict (409)
     */
    public static function conflict(string $message = 'Resource conflict', array $errors = []): JsonResponse
    {
        return self::errorResponse(409, 'Conflict', $message, $errors);
    }

    /**
     * Gone (410)
     */
    public static function gone(string $message = 'Resource no longer available', array $errors = []): JsonResponse
    {
        return self::errorResponse(410, 'Gone', $message, $errors);
    }

    /**
     * Unprocessable Entity (422) - Alternative to validation error
     */
    public static function unprocessableEntity(string $message = 'Unprocessable entity', array $errors = []): JsonResponse
    {
        return self::errorResponse(422, 'Unprocessable Entity', $message, $errors);
    }

    /**
     * Generic error response builder
     */
    private static function errorResponse(int $status, string $error, string $message, array $errors = [], mixed $data = null): JsonResponse
    {
        $response = [
            'success' => false,
            'error' => $error,
            'message' => $message,
            'meta' => [
                'timestamp' => Carbon::now()->toISOString(),
                'request_id' => self::getRequestId(),
                'status_code' => $status,
            ],
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        // Add debug information in non-production environments
        if (config('app.debug') && app()->environment() !== 'production') {
            $response['debug'] = [
                'file' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['file'] ?? 'unknown',
                'line' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['line'] ?? 'unknown',
            ];
        }

        return response()->json($response, $status);
    }

    /**
     * Get unique request ID for tracing
     */
    private static function getRequestId(): string
    {
        return request()->header('X-Request-ID') ?? uniqid('req_', true);
    }
}