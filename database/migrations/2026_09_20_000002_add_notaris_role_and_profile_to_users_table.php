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
        // 1. Tambahkan role 'notaris' ke enum role di tabel 'users'
        DB::statement("ALTER TABLE `users` 
            MODIFY COLUMN `role` 
            ENUM('customer', 'mitra', 'admin', 'superadmin', 'finance', 'notaris') 
            NOT NULL DEFAULT 'customer'");

        // 2. Tambahkan foreign key notaris_profile_id ke tabel 'users'
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('notaris_profile_id')->nullable()->after('mitra_id');

            $table->foreign('notaris_profile_id')
                  ->references('id')
                  ->on('notaris_profiles')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['notaris_profile_id']);
            $table->dropColumn('notaris_profile_id');
        });

        DB::statement("ALTER TABLE `users` 
            MODIFY COLUMN `role` 
            ENUM('customer', 'mitra', 'admin', 'superadmin', 'finance') 
            NOT NULL DEFAULT 'customer'");
    }
};
