<?php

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
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('image_source', 40)->nullable()->after('image_url');
            $table->text('image_creator')->nullable()->after('image_source');
            $table->string('image_license', 120)->nullable()->after('image_creator');
            $table->text('image_attribution')->nullable()->after('image_license');
            $table->text('image_source_url')->nullable()->after('image_attribution');
            $table->string('image_type', 20)->nullable()->after('image_source_url');
            $table->string('image_status', 20)->default('pending')->after('image_type');
            $table->string('image_source_identifier', 255)->nullable()->unique()->after('image_status');
            $table->timestamp('image_retrieved_at')->nullable()->after('image_source_identifier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropUnique(['image_source_identifier']);
            $table->dropColumn([
                'image_source',
                'image_creator',
                'image_license',
                'image_attribution',
                'image_source_url',
                'image_type',
                'image_status',
                'image_source_identifier',
                'image_retrieved_at',
            ]);
        });
    }
};
