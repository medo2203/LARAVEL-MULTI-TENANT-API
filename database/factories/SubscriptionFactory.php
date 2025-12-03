<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', 'now');

        return [
            'plan_id' => Plan::inRandomOrder()->first()?->id ?? Plan::factory(),
            'start_date' => $startDate,
            'next_billing_date' => fake()->dateTimeBetween($startDate, '+1 year'),
            'renewed_at' => fake()->boolean(70) ? fake()->dateTimeBetween($startDate, 'now') : null,
            'canceled_at' => fake()->boolean(20) ? fake()->dateTimeBetween($startDate, 'now') : null,
        ];
    }    /**
         * Create an active subscription
         */
    public function active(): static
    {
        return $this->state(fn(array $attributes) => [
            'start_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'next_billing_date' => fake()->dateTimeBetween('now', '+1 year'),
            'canceled_at' => null,
        ]);
    }

    /**
     * Create a canceled subscription
     */
    public function canceled(): static
    {
        return $this->state(fn(array $attributes) => [
            'canceled_at' => fake()->dateTimeBetween('-3 months', 'now'),
        ]);
    }

    /**
     * Create an expired subscription
     */
    public function expired(): static
    {
        return $this->state(fn(array $attributes) => [
            'start_date' => fake()->dateTimeBetween('-1 year', '-3 months'),
            'next_billing_date' => fake()->dateTimeBetween('-3 months', '-1 day'),
            'canceled_at' => null,
        ]);
    }

    /**
     * Create subscription with specific plan
     */
    public function withPlan(Plan $plan): static
    {
        return $this->state(fn(array $attributes) => [
            'plan_id' => $plan->id,
        ]);
    }
}
