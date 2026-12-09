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
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'parent_id')) {
                $table->foreignId('parent_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('transactions')
                    ->onDelete('cascade');
            }

            if (!Schema::hasColumn('transactions', 'modification_type')) {
                $table->string('modification_type', 50)
                    ->nullable()
                    ->after('parent_id')
                    ->comment('extension, reschedule, add_participants');
            }

            if (!Schema::hasColumn('transactions', 'additional_notes')) {
                $table->text('additional_notes')
                    ->nullable()
                    ->after('notes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'parent_id')) {
                $table->dropForeign(['parent_id']);
                $table->dropColumn('parent_id');
            }

            if (Schema::hasColumn('transactions', 'modification_type')) {
                $table->dropColumn('modification_type');
            }

            if (Schema::hasColumn('transactions', 'additional_notes')) {
                $table->dropColumn('additional_notes');
            }
        });
    }
};
