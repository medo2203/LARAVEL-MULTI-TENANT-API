<?php

use App\Enums\SubscriptionPeriod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // CLASSIC, PREMIUM
            $table->enum('period', SubscriptionPeriod::values()); // MONTHLY, YEARLY
            $table->decimal('price', 8, 2);
            $table->json('features'); // Array of features
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Make combination of name and period unique
            $table->unique(['name', 'period']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
