<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = Plan::all();

        if ($plans->count() > 0) {
            // Create subscriptions using existing plans
            foreach ($plans->take(3) as $plan) {
                Subscription::factory()->active()->withPlan($plan)->create();
            }

            // Create some additional test subscriptions using existing plans
            Subscription::factory(3)->active()->create();
            Subscription::factory(2)->expired()->create();
            Subscription::factory(1)->canceled()->create();
        }
    }
}
