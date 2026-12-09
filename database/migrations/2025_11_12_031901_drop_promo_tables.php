<?php
// database/migrations/2024_01_01_000000_drop_promo_tables.php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up()
    {
        // Historical cleanup migration. The timestamp places this migration
        // after the canonical promo type/category creation migration, so
        // dropping the tables here breaks every fresh installation. Keep it
        // as a no-op; databases that already ran it remain unaffected.
    }

    public function down()
    {
        // Optional: bisa recreate tables jika rollback needed
        // Tapi untuk case ini, kita tidak perlu
    }
};
