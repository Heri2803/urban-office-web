<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BonusRule;

/**
 * Rule bonus meeting per PAKET Virtual Office.
 * Idempotent: aman dijalankan berulang (updateOrCreate per service_category_id).
 *
 * ⚠️ ANGKA JAM DI BAWAH MASIH PLACEHOLDER — sesuaikan dengan kebijakan bisnis.
 *    monthly_quota_hours = jam meeting per BULAN; duration_months = lama berlaku.
 *    Total jam = monthly_quota_hours × duration_months (dihitung saat bonus dibuat).
 */
class BonusRuleSeeder extends Seeder
{
    public function run(): void
    {
        // [nama paket => [jam/bulan, durasi bulan]]
        $packages = [
            'Starter'  => [2, 12],
            'Luxury'   => [4, 12],
            'Priority' => [6, 12],
            'Empire'   => [8, 12],
        ];

        foreach ($packages as $label => [$quota, $months]) {
            $category = \App\Models\ServiceCategory::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($label)])->first();
            if (!$category) {
                continue;
            }

            BonusRule::updateOrCreate(
                ['service_category_id' => $category->id],
                [
                    'name'                => "Bonus Meeting {$label} - {$quota} jam/bulan × {$months} bulan",
                    'room_type_trigger'   => 'Virtual Office',
                    'bonus_type'          => 'monthly',
                    'monthly_quota_hours' => $quota,
                    'duration_months'     => $months,
                    'bonus_hours'         => 0,   // tidak dipakai untuk monthly
                    'min_gross_amount'    => 0,   // tidak dipakai (matching via paket)
                    'valid_days'          => 30,  // tidak dipakai untuk monthly
                    'is_active'           => true,
                    'created_by'          => 1,
                ]
            );
        }

        // Nonaktifkan rule VO lama berbasis nominal harga (tanpa service_category_id),
        // agar tidak bentrok dengan penentuan berbasis paket.
        BonusRule::whereNull('service_category_id')
            ->where('room_type_trigger', 'Virtual Office')
            ->update(['is_active' => false]);
    }
}
