<?php

namespace App\Http\Requests;

use App\Http\Requests\Contracts\DtoInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Exceptions\ValidationException;

/**
 * Abstract Base DTO Class
 * Provides common functionality for all DTOs
 */
abstract class BaseDto implements DtoInterface
{
    /**
     * Create DTO from array data with validation
     */
    public static function fromArray(array $data): static
    {
        $instance = new static();
        $instance->fill($data);
        $instance->validateOrFail();
        return $instance;
    }

    /**
     * Create DTO from request with validation
     */
    public static function fromRequest(Request $request): static
    {
        return static::fromArray($request->all());
    }

    /**
     * Fill DTO properties from array data
     */
    protected function fill(array $data): void
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    /**
     * Convert DTO to array (only public properties)
     */
    public function toArray(): array
    {
        $reflection = new \ReflectionClass($this);
        $properties = $reflection->getProperties(\ReflectionProperty::IS_PUBLIC);

        $array = [];
        foreach ($properties as $property) {
            $array[$property->getName()] = $property->getValue($this);
        }

        return $array;
    }

    /**
     * Validate DTO data and return errors if any
     */
    public function validate(): array
    {
        $validator = Validator::make($this->toArray(), static::rules());
        return $validator->errors()->toArray();
    }

    /**
     * Validate DTO data and throw exception if validation fails
     */
    public function validateOrFail(): void
    {
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new ValidationException('Validation failed', $errors);
        }
    }

    /**
     * Check if DTO data is valid
     */
    public function isValid(): bool
    {
        return empty($this->validate());
    }

    /**
     * Get validation rules - must be implemented by child classes
     */
    public static function rules(): array
    {
        return [];
    }
}