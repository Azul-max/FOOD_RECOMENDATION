<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating_score');
            $table->text('review_text')->nullable();
            $table->date('visit_date')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'restaurant_id']);
        });

        DB::statement('ALTER TABLE ratings ADD CONSTRAINT chk_rating_score CHECK (rating_score BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};