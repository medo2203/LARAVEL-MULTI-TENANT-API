<?php

namespace Database\Factories;

use App\Enums\SubscriptionPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['CLASSIC', 'PREMIUM']),
            'period' => fake()->randomElement(SubscriptionPeriod::values()),
            'price' => fake()->randomFloat(2, 9.99, 99.99),
            'features' => fake()->randomElements([
                'unlimited_exports',
                'advanced_reports',
                'api_access',
                'custom_branding',
                'priority_support',
                'multi_user',
                'data_backup',
                'custom_fields'
            ], fake()->numberBetween(3, 6)),
            'description' => fake()->sentence(10),
            'is_active' => true,
        ];
    }

    /**
     * Create a CLASSIC plan
     */
    public function classic(): static
    {
        return $this->state(fn(array $attributes) => [
            'name' => 'CLASSIC',
            'features' => [
                'unlimited_exports',
                'basic_reports',
                'email_support'
            ],
        ]);
    }

    /**
     * Create a PREMIUM plan
     */
    public function premium(): static
    {
        return $this->state(fn(array $attributes) => [
            'name' => 'PREMIUM',
            'features' => [
                'unlimited_exports',
                'advanced_reports',
                'api_access',
                'custom_branding',
                'priority_support',
                'multi_user'
            ],
        ]);
    }

    /**
     * Create monthly plan
     */
    public function monthly(): static
    {
        return $this->state(fn(array $attributes) => [
            'period' => SubscriptionPeriod::MONTHLY,
        ]);
    }

    /**
     * Create yearly plan
     */
    public function yearly(): static
    {
        return $this->state(fn(array $attributes) => [
            'period' => SubscriptionPeriod::YEARLY,
        ]);
    }
}
