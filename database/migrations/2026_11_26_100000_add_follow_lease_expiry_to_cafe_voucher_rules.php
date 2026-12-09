<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('cafe_voucher_rules', 'follow_lease_expiry')) {
            Schema::table('cafe_voucher_rules', function (Blueprint $table) {
                $table->boolean('follow_lease_expiry')->default(true)->after('valid_days');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cafe_voucher_rules', 'follow_lease_expiry')) {
            Schema::table('cafe_voucher_rules', function (Blueprint $table) {
                $table->dropColumn('follow_lease_expiry');
            });
        }
    }
};
