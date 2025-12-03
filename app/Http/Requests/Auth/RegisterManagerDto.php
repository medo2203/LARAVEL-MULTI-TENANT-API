<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseDto;

/**
 * Register Manager Request DTO
 * Handles manager registration data with validation
 * This creates both a manager user and their tenant organization
 */
class RegisterManagerDto extends BaseDto
{
    // Manager/User fields
    public ?string $username = null;
    public ?string $first_name = null;
    public ?string $last_name = null;
    public ?string $email = null;
    public ?string $password = null;
    public ?string $password_confirmation = null;

    // Tenant/Organization fields
    public ?string $company_name = null;
    public ?string $company_description = null;    /**
             * Get validation rules for manager registration
             */
    public static function rules(): array
    {
        return [
            // User validation rules
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9_-]+$/',
                'unique:users,username',
            ],
            'first_name' => [
                'required',
                'string',
                'min:2',
                'max:50',
                'regex:/^[a-zA-Z\s\'-]+$/',
            ],
            'last_name' => [
                'required',
                'string',
                'min:2',
                'max:50',
                'regex:/^[a-zA-Z\s\'-]+$/',
            ],
            'email' => [
                'required',
                'email:rfc,dns',
                'max:255',
                'unique:users,email',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:255',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
            ],
            'password_confirmation' => [
                'required',
                'string',
                'same:password',
            ],

            // Tenant validation rules
            'company_name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                'unique:tenants,name',
                'regex:/^[a-zA-Z0-9\s\.\-_&]+$/',
            ],
            'company_description' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /**
     * Get custom validation messages
     */
    public static function messages(): array
    {
        return [
            // User field messages
            'username.required' => 'Username is required.',
            'username.min' => 'Username must be at least 3 characters long.',
            'username.max' => 'Username cannot exceed 50 characters.',
            'username.regex' => 'Username can only contain letters, numbers, underscores, and hyphens.',
            'username.unique' => 'This username is already taken.',

            'first_name.required' => 'First name is required.',
            'first_name.min' => 'First name must be at least 2 characters long.',
            'first_name.regex' => 'First name can only contain letters, spaces, apostrophes, and hyphens.',

            'last_name.required' => 'Last name is required.',
            'last_name.min' => 'Last name must be at least 2 characters long.',
            'last_name.regex' => 'Last name can only contain letters, spaces, apostrophes, and hyphens.',

            'email.required' => 'Email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'email.regex' => 'Email format is invalid.',

            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters long.',
            'password.confirmed' => 'Password confirmation does not match.',
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',

            'password_confirmation.required' => 'Password confirmation is required.',
            'password_confirmation.same' => 'Password confirmation must match the password.',

            // Tenant field messages
            'company_name.required' => 'Company name is required.',
            'company_name.min' => 'Company name must be at least 2 characters long.',
            'company_name.max' => 'Company name cannot exceed 100 characters.',
            'company_name.unique' => 'This company name is already registered.',
            'company_name.regex' => 'Company name contains invalid characters.',

            'company_description.max' => 'Company description cannot exceed 500 characters.',
        ];
    }

    /**
     * Get sanitized data for user creation
     */
    public function getUserData(): array
    {
        return [
            'username' => $this->username ?? '',
            'first_name' => $this->first_name ?? '',
            'last_name' => $this->last_name ?? '',
            'email' => $this->email ?? '',
            'password' => $this->password ?? '',
            'role' => \App\Enums\Role::MANAGER,
        ];
    }

    /**
     * Get sanitized data for tenant creation
     */
    public function getTenantData(): array
    {
        return [
            'name' => $this->company_name ?? '',
            'status' => \App\Enums\TenantStatus::ACTIVE,
        ];
    }

    /**
     * Get the full name for display purposes
     */
    public function getFullName(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }
}