<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Responses\ErrorResponse;

/**
 * Rate Limit Exception
 * Handles rate limiting errors
 */
class RateLimitException extends Exception
{
    public function __construct(string $message = 'Rate limit exceeded', int $code = 429)
    {
        parent::__construct($message, $code);
    }

    /**
     * Render the exception as an HTTP response
     */
    public function render(): JsonResponse
    {
        return ErrorResponse::tooManyRequests($this->getMessage());
    }
}