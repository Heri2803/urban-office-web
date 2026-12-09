<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->nullable()
                ->after('created_by')
                ->constrained('locations')
                ->nullOnDelete();
        });

        // Backfill existing surats using creator's location_id
        try {
            DB::statement("
                UPDATE surats s
                JOIN users u ON s.created_by = u.id
                SET s.location_id = u.location_id
                WHERE s.location_id IS NULL AND u.location_id IS NOT NULL
            ");
        } catch (\Throwable $e) {
            // Ignore during raw migration if table empty
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });
    }
};
