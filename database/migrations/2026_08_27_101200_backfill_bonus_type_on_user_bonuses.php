<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Backfill data user_bonuses lama ke model baru (bonus_type + monthly_quota_hours).
 *
 * ⚠️ Migrasi ini memutakhirkan DATA, termasuk menormalkan bonus_hours_total
 * untuk bonus monthly (kode lama keliru menyimpan nilai per-bulan sebagai total,
 * mis. 4, sehingga bonus habis setelah 1 bulan). Setelah normalisasi:
 *   total = monthly_quota_hours × durasi (default 12 bulan).
 *
 * Sebelum deploy ke production, pastikan asumsi ini sesuai data di sana.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Bonus dari rule Virtual Office (punya bonus_rule_id) → monthly.
        //    Kuota per bulan diambil dari nilai lama (yang tersimpan di bonus_hours_total).
        DB::statement("
            UPDATE user_bonuses ub
            JOIN bonus_rules br ON br.id = ub.bonus_rule_id
            SET ub.bonus_type = 'monthly',
                ub.monthly_quota_hours = GREATEST(ub.bonus_hours_total, 1)
            WHERE br.room_type_trigger = 'Virtual Office'
        ");

        // 2. Normalkan total untuk monthly: total = kuota × 12 (bila total masih <= kuota,
        //    artinya masih memakai nilai per-bulan lama).
        DB::statement("
            UPDATE user_bonuses
            SET bonus_hours_total = monthly_quota_hours * 12
            WHERE bonus_type = 'monthly'
              AND monthly_quota_hours IS NOT NULL
              AND bonus_hours_total <= monthly_quota_hours
        ");

        // 3. Sisanya (tanpa rule VO, mis. bonus manual) → one_time.
        DB::statement("
            UPDATE user_bonuses
            SET bonus_type = 'one_time',
                monthly_quota_hours = NULL
            WHERE bonus_type <> 'monthly'
        ");
    }

    public function down(): void
    {
        // Tidak reversible secara aman (nilai total lama tidak disimpan). No-op.
    }
};
