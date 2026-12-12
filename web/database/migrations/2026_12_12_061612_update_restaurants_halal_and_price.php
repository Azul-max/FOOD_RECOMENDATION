<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn('halal_status');
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->enum('halal_status', ['halal_certified', 'not_halal', 'unknown'])
                  ->default('unknown')->after('price_range');
            $table->string('halal_source', 255)->nullable()->after('halal_status');
            $table->decimal('avg_price', 6, 2)->nullable()->after('halal_source');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['halal_status', 'halal_source', 'avg_price']);
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->boolean('halal_status')->default(false)->after('price_range');
        });
    }
};