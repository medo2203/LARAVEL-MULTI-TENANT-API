<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'status' => fake()->randomElement(TenantStatus::values()),
            'subscription_id' => Subscription::factory(),
        ];
    }

    /**
     * Create an active tenant
     */
    public function active(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TenantStatus::ACTIVE->value,
        ]);
    }

    /**
     * Create an inactive tenant
     */
    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TenantStatus::INACTIVE->value,
        ]);
    }

    /**
     * Create a suspended tenant
     */
    public function suspended(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TenantStatus::SUSPENDED->value,
        ]);
    }
}