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
        Schema::table('mitra', function (Blueprint $table) {
            if (!Schema::hasColumn('mitra', 'referral_code')) {
                $table->string('referral_code', 50)->nullable()->unique()->after('revenue_share');
            }
            if (!Schema::hasColumn('mitra', 'referral_commission_percentage')) {
                $table->decimal('referral_commission_percentage', 5, 2)->default(5.00)->after('referral_code')->comment('Persentase komisi referral legalitas mitra (%)');
            }
        });

        // Generate default referral_code for existing mitras if empty
        $mitras = DB::table('mitra')->get();
        foreach ($mitras as $m) {
            $code = 'REF-MITRA-' . $m->id;
            DB::table('mitra')->where('id', $m->id)->update([
                'referral_code' => $m->referral_code ?: $code,
                'referral_commission_percentage' => $m->referral_commission_percentage ?? 5.00,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mitra', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('mitra', 'referral_code')) $cols[] = 'referral_code';
            if (Schema::hasColumn('mitra', 'referral_commission_percentage')) $cols[] = 'referral_commission_percentage';
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
