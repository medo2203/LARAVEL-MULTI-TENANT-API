<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Responses\ErrorResponse;

/**
 * Service Unavailable Exception
 * Handles temporary service failures
 */
class ServiceUnavailableException extends Exception
{
    public function __construct(string $message = 'Service temporarily unavailable', int $code = 503)
    {
        parent::__construct($message, $code);
    }

    /**
     * Render the exception as an HTTP response
     */
    public function render(): JsonResponse
    {
        return ErrorResponse::serviceUnavailable($this->getMessage());
    }
}