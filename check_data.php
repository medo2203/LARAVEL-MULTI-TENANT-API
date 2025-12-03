<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;

echo "=== PLANS ===\n";
foreach (Plan::all() as $plan) {
    echo "ID: {$plan->id}, Name: {$plan->name}, Period: {$plan->period->value}, Price: \${$plan->price}, Features: " . json_encode($plan->features) . "\n";
}

echo "\n=== SUBSCRIPTIONS ===\n";
foreach (Subscription::with('plan')->get() as $subscription) {
    echo "ID: {$subscription->id}, Plan: {$subscription->plan->name} ({$subscription->plan->period->value}), Status: " . ($subscription->isActive() ? 'Active' : 'Inactive') . "\n";
}

echo "\n=== TENANTS ===\n";
foreach (Tenant::with('subscription.plan')->get() as $tenant) {
    $planInfo = $tenant->subscription ? $tenant->subscription->plan->name . ' (' . $tenant->subscription->plan->period->value . ')' : 'No subscription';
    echo "ID: {$tenant->id}, Name: {$tenant->name}, Status: {$tenant->status->value}, Plan: {$planInfo}\n";
}

echo "\n=== USERS ===\n";
echo "Total users: " . User::count() . "\n";
foreach (User::with('tenant.subscription.plan')->take(5)->get() as $user) {
    $tenantInfo = $user->tenant ? $user->tenant->name : 'No tenant';
    $planInfo = ($user->tenant && $user->tenant->subscription) ? $user->tenant->subscription->plan->name : 'No subscription';
    echo "ID: {$user->id}, Name: {$user->name}, Tenant: {$tenantInfo}, Plan: {$planInfo}\n";
}