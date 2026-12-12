<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->decimal('similarity_score', 5, 4);
            $table->enum('recommendation_type', ['content', 'collaborative', 'hybrid']);
            $table->string('session_id', 64);
            $table->unsignedTinyInteger('rank_position')->nullable();
            $table->string('reason', 255)->nullable();
            $table->boolean('is_viewed')->default(false);
            $table->timestamps();

            $table->index('session_id');
            $table->index(['user_id', 'session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};