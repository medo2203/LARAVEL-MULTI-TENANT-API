<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     * Default role is MANAGER since they create their own accounts and then create assistants.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'username' => fake()->unique()->userName(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('P@$$w0rd!'),
            'role' => Role::MANAGER->value, // Default role is MANAGER
        ];
    }

    /**
     * Create a super admin user (no tenant or optional root tenant)
     * Represents the platform administrator with full privileges
     */
    public function admin(): static
    {
        return $this->state(fn(array $attributes) => [
            'tenant_id' => null, // Super admin has no tenant
            'role' => Role::ADMIN->value,
        ]);
    }

    /**
     * Create a manager user (tenant owner/creator)
     * Each tenant must have exactly one manager
     */
    public function manager(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => Role::MANAGER->value,
            // tenant_id will be set when creating the manager
        ]);
    }

    /**
     * Create an assistant user (belongs to a tenant)
     * Created by the manager, can have assigned permissions
     */
    public function assistant(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => Role::ASSISTANT->value,
            // tenant_id will be set when creating the assistant
        ]);
    }

    /**
     * Create an assistant for a specific manager's tenant
     * This helps link assistants to their managers
     */
    public function assistantForTenant($tenantId): static
    {
        return $this->state(fn(array $attributes) => [
            'tenant_id' => $tenantId,
            'role' => Role::ASSISTANT->value,
        ]);
    }

    /**
     * Create a manager for a specific tenant
     */
    public function managerForTenant($tenantId): static
    {
        return $this->state(fn(array $attributes) => [
            'tenant_id' => $tenantId,
            'role' => Role::MANAGER->value,
        ]);
    }
}
