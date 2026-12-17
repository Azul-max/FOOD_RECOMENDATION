<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Has the user finished the first-time questionnaire?
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('onboarded_at')->nullable()->after('is_active');
        });
        // Accounts that already exist skip the questionnaire (they can retake it from Settings)
        DB::table('users')->update(['onboarded_at' => now()]);

        Schema::table('user_preferences', function (Blueprint $table) {
            $table->boolean('prefer_michelin')->default(false)->after('spice_tolerance');
        });

        // Recently viewed restaurants: one row per user and restaurant, refreshed on every visit
        Schema::create('restaurant_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->timestamp('viewed_at')->useCurrent();

            $table->unique(['user_id', 'restaurant_id']);
            $table->index(['user_id', 'viewed_at']);
        });

        // Recent searches, so the user can repeat them with one tap
        Schema::create('search_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('query', 100)->nullable();
            $table->json('filters')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_history');
        Schema::dropIfExists('restaurant_views');
        Schema::table('user_preferences', function (Blueprint $table) {
            $table->dropColumn('prefer_michelin');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('onboarded_at');
        });
    }
};