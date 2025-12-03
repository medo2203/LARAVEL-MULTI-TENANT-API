<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\Language;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserSettings>
 */
class UserSettingsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \App\Models\UserSettings::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'language' => fake()->randomElement(Language::values()),
            'currency' => fake()->randomElement(Currency::values()),
        ];
    }

    /**
     * Create settings with English language and USD currency
     */
    public function defaultSettings(): static
    {
        return $this->state(fn(array $attributes) => [
            'language' => Language::ENGLISH->value,
            'currency' => Currency::USD->value,
        ]);
    }

    /**
     * Create settings with specific language
     */
    public function withLanguage(Language $language): static
    {
        return $this->state(fn(array $attributes) => [
            'language' => $language->value,
        ]);
    }

    /**
     * Create settings with specific currency
     */
    public function withCurrency(Currency $currency): static
    {
        return $this->state(fn(array $attributes) => [
            'currency' => $currency->value,
        ]);
    }
}
