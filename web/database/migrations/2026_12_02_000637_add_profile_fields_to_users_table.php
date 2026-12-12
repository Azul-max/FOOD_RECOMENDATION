<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->string('nationality', 60)->nullable()->after('email');
            $table->string('profile_picture', 255)->default('default.png');
            $table->enum('role', ['tourist', 'admin'])->default('tourist');
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username', 'nationality', 'profile_picture', 'role',
                'is_active', 'failed_attempts', 'locked_until', 'last_login',
            ]);
        });
    }
};