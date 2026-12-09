<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            if (!Schema::hasColumn('locations', 'cafe_voucher_claim_enabled')) {
                $table->boolean('cafe_voucher_claim_enabled')->default(false)->after('is_cafe_enabled');
            }
            if (!Schema::hasColumn('locations', 'cafe_monthly_voucher_cup_limit')) {
                $table->unsignedInteger('cafe_monthly_voucher_cup_limit')->nullable()->after('cafe_voucher_claim_enabled');
            }
            if (!Schema::hasColumn('locations', 'cafe_monthly_voucher_amount_limit')) {
                $table->unsignedBigInteger('cafe_monthly_voucher_amount_limit')->nullable()->after('cafe_monthly_voucher_cup_limit');
            }
        });

        // Aktifkan default klaim voucher minuman khusus untuk cabang MERR
        DB::table('locations')
            ->whereRaw('LOWER(name) LIKE ?', ['%merr%'])
            ->update(['cafe_voucher_claim_enabled' => true]);
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            foreach ([
                'cafe_monthly_voucher_amount_limit',
                'cafe_monthly_voucher_cup_limit',
                'cafe_voucher_claim_enabled',
            ] as $col) {
                if (Schema::hasColumn('locations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
