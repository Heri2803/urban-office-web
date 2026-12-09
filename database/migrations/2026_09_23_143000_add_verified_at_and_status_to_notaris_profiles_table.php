<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notaris_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('notaris_profiles', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('notaris_profiles', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('notes');
            }
        });

        // Update status enum to include 'rejected'
        try {
            DB::statement("ALTER TABLE notaris_profiles MODIFY COLUMN status ENUM('pending', 'approved', 'suspended', 'rejected') NOT NULL DEFAULT 'pending'");
        } catch (\Throwable $e) {
            // Fallback for non-MySQL or if already modified
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('notaris_profiles', 'verified_at')) {
                $table->dropColumn('verified_at');
            }
            if (Schema::hasColumn('notaris_profiles', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
        });
    }
};
