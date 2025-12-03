<?php

use App\Enums\Currency;
use App\Enums\Language;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            // Foreign key to users
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete(); // or ->nullOnDelete() if optional

            $table->enum('language', Language::values())->default(Language::ENGLISH->value);
            $table->enum('currency', Currency::values())->default(Currency::USD->value);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
