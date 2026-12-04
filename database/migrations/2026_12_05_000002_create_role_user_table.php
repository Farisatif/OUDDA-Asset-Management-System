<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['role_id', 'user_id']);
            $table->index('user_id');
        });

        // Preserve legacy single-role assignments when the multi-role pivot is introduced.
        DB::statement(
            'INSERT INTO role_user (role_id, user_id, created_at, updated_at)
             SELECT role_id, id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
             FROM users
             WHERE role_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
