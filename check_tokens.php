<?php

require_once 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Current Refresh Token Status:\n";
echo "============================\n";
echo "Total tokens: " . \App\Models\RefreshToken::count() . "\n";
echo "Active tokens: " . \App\Models\RefreshToken::where('is_revoked', false)->count() . "\n";

$activeTokens = \App\Models\RefreshToken::with('user:id,email')
    ->where('is_revoked', false)
    ->get(['user_id', 'created_at', 'ip_address']);

if ($activeTokens->count() > 0) {
    echo "\nActive tokens by user:\n";
    foreach ($activeTokens->groupBy('user_id') as $userId => $tokens) {
        $user = $tokens->first()->user;
        echo "  User {$userId} ({$user->email}): {$tokens->count()} active tokens\n";
    }
}

echo "\nNow testing multiple logins...\n";