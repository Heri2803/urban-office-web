<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * admin_id pada bonus_claims dibuat nullable: klaim bonus meeting dari sisi
 * customer (voucher di booking form) tidak dilakukan oleh admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE bonus_claims MODIFY admin_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE bonus_claims MODIFY admin_id BIGINT UNSIGNED NOT NULL');
    }
};
