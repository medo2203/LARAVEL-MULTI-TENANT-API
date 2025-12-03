<?php

namespace App\Http\Requests\Contracts;

/**
 * Data Transfer Object Interface
 * Base contract for all DTOs in the application
 */
interface DtoInterface
{
    /**
     * Create DTO from array data
     */
    public static function fromArray(array $data): static;

    /**
     * Create DTO from request
     */
    public static function fromRequest(\Illuminate\Http\Request $request): static;

    /**
     * Convert DTO to array
     */
    public function toArray(): array;

    /**
     * Validate the DTO data
     */
    public function validate(): array;

    /**
     * Get validation rules
     */
    public static function rules(): array;
}