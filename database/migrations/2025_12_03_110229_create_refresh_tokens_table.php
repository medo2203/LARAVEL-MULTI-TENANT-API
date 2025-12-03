<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('refresh_tokens', function (Blueprint $table) {
            $table->id();

            // User relationship
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Hashed token for security (never store plaintext)
            $table->string('token_hash', 255)->unique();

            // Token metadata
            $table->timestamp('expires_at');
            $table->timestamp('last_used_at')->nullable();
            $table->boolean('is_revoked')->default(false);

            // Security tracking
            $table->string('user_agent')->nullable();
            $table->ipAddress('ip_address')->nullable();

            $table->timestamps();

            // Indexes for performance
            $table->index(['user_id', 'is_revoked']);
            $table->index(['token_hash', 'is_revoked']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refresh_tokens');
    }
};
