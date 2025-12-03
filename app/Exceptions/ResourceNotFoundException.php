<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Responses\ErrorResponse;

/**
 * Resource Not Found Exception
 * Handles 404 errors
 */
class ResourceNotFoundException extends Exception
{
    public function __construct(string $message = 'Resource not found', int $code = 404)
    {
        parent::__construct($message, $code);
    }

    /**
     * Render the exception as an HTTP response
     */
    public function render(): JsonResponse
    {
        return ErrorResponse::notFound($this->getMessage());
    }
}