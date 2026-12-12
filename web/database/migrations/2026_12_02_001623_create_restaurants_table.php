<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('cuisine_type', 60);
            $table->foreignId('category_id')->constrained('food_categories');
            $table->foreignId('location_id')->constrained('locations');
            $table->string('address', 255);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->enum('price_range', ['budget', 'moderate', 'expensive'])->default('moderate');
            $table->boolean('halal_status')->default(false);
            $table->string('image_url', 255)->nullable();
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_ratings')->default(0);
            $table->string('operating_hours', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('cuisine_type');
            $table->index('price_range');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};