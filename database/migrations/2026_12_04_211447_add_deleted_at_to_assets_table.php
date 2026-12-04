<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // deleted_at already exists in the assets table.
    }

    public function down(): void
    {
        // Keep the existing deleted_at column.
    }
};
