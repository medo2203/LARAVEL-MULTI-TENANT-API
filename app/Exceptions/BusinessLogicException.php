<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Responses\ErrorResponse;

/**
 * Business Logic Exception
 * Handles application-specific business rule violations
 */
class BusinessLogicException extends Exception
{
    public function __construct(string $message = 'Business rule violation', int $code = 409)
    {
        parent::__construct($message, $code);
    }

    /**
     * Render the exception as an HTTP response
     */
    public function render(): JsonResponse
    {
        return ErrorResponse::conflict($this->getMessage());
    }
}