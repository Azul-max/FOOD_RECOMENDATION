<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('saji_halal_label', 30)->nullable()->after('halal_source');
            $table->string('michelin', 30)->nullable()->after('saji_halal_label');
            $table->boolean('is_24h')->default(false)->after('operating_hours');
            $table->string('saji_id', 120)->nullable()->index()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['saji_halal_label', 'michelin', 'is_24h', 'saji_id']);
        });
    }
};