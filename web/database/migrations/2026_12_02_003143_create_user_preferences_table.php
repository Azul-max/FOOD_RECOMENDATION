<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->json('cuisine_types')->nullable();
            $table->json('dietary_requirements')->nullable();
            $table->decimal('budget_min', 6, 2)->default(0);
            $table->decimal('budget_max', 6, 2)->default(50);
            $table->enum('spice_tolerance', ['none', 'mild', 'medium', 'hot'])->default('mild');
            $table->foreignId('preferred_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};