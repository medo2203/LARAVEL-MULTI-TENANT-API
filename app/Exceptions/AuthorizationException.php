<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Responses\ErrorResponse;

/**
 * Authorization Exception
 * Handles permission/role-based access failures
 */
class AuthorizationException extends Exception
{
    public function __construct(string $message = 'Insufficient permissions', int $code = 403)
    {
        parent::__construct($message, $code);
    }

    /**
     * Render the exception as an HTTP response
     */
    public function render(): JsonResponse
    {
        return ErrorResponse::forbidden($this->getMessage());
    }
}