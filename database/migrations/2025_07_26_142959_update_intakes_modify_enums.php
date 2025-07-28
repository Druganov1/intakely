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
        Schema::table('intakes', function (Blueprint $table) {
            // First, we need to modify the enum values for timeline_flexibility
            // We'll do this by dropping and recreating the column with new enum values
            $table->enum('timeline_flexibility', ['flexible', 'soon', 'urgent'])->default('flexible')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('intakes', function (Blueprint $table) {
            // Revert back to the original enum values
            $table->enum('timeline_flexibility', ['strict', 'flexible', 'very_flexible'])->default('flexible')->change();
        });
    }
};
