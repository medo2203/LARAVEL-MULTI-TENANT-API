<?php

namespace Database\Seeders;

use App\Enums\SubscriptionPeriod;
use App\Models\Plan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create CLASSIC plans (monthly and yearly)
        Plan::factory()->classic()->monthly()->create([
            'price' => 19.99,
            'description' => 'Perfect for small businesses getting started with export management.',
        ]);

        Plan::factory()->classic()->yearly()->create([
            'price' => 199.99,
            'description' => 'Perfect for small businesses getting started with export management. Save 17% with yearly billing.',
        ]);

        // Create PREMIUM plans (monthly and yearly)
        Plan::factory()->premium()->monthly()->create([
            'price' => 49.99,
            'description' => 'Advanced features for growing businesses with complex export needs.',
        ]);

        Plan::factory()->premium()->yearly()->create([
            'price' => 499.99,
            'description' => 'Advanced features for growing businesses with complex export needs. Save 17% with yearly billing.',
        ]);
    }
}
