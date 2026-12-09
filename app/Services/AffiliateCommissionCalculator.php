<?php

namespace App\Services;

use App\Models\AffiliateCommissionRule;
use App\Models\RoomType;
use Illuminate\Support\Facades\Log;

class AffiliateCommissionCalculator
{
    /**
     * Hitung persentase dan nominal komisi berdasarkan cabang dan tipe layanan/ruang.
     *
     * Prioritas aturan (Most Specific Matching):
     * 1. Match spesifik: location_id DAN room_type_id
     * 2. Match produk: room_type_id (location_id null / all branches)
     * 3. Match cabang: location_id (room_type_id null / all products)
     * 4. Match umum: location_id null DAN room_type_id null
     * 5. Fallback default: 5.00%
     *
     * @param int|null $locationId
     * @param int|string|null $roomType Identifikator room_type (ID atau string nama)
     * @param float $grossAmount
     * @return array{percentage: float, amount: float, rule_id: int|null, rule_name: string}
     */
    public function calculate(?int $locationId, $roomType, float $grossAmount): array
    {
        $roomTypeId = null;

        if (is_numeric($roomType)) {
            $roomTypeId = (int) $roomType;
        } elseif (is_string($roomType)) {
            $rt = RoomType::where('name', $roomType)->first();
            $roomTypeId = $rt ? $rt->id : null;
        }

        // Ambil semua aturan aktif
        $activeRules = AffiliateCommissionRule::active()->get();

        $matchedRule = null;

        // 1. Lokasi & Produk Cocok Spesifik
        if ($locationId && $roomTypeId) {
            $matchedRule = $activeRules->first(function ($rule) use ($locationId, $roomTypeId) {
                return (int) $rule->location_id === (int) $locationId
                    && (int) $rule->room_type_id === (int) $roomTypeId;
            });
        }

        // 2. Produk Cocok (Semua Lokasi)
        if (!$matchedRule && $roomTypeId) {
            $matchedRule = $activeRules->first(function ($rule) use ($roomTypeId) {
                return (int) $rule->room_type_id === (int) $roomTypeId
                    && is_null($rule->location_id);
            });
        }

        // 3. Lokasi Cocok (Semua Produk)
        if (!$matchedRule && $locationId) {
            $matchedRule = $activeRules->first(function ($rule) use ($locationId) {
                return (int) $rule->location_id === (int) $locationId
                    && is_null($rule->room_type_id);
            });
        }

        // 4. Aturan Global (Semua Lokasi & Semua Produk)
        if (!$matchedRule) {
            $matchedRule = $activeRules->first(function ($rule) {
                return is_null($rule->location_id) && is_null($rule->room_type_id);
            });
        }

        $percentage = $matchedRule ? (float) $matchedRule->commission_percentage : 5.00;
        $ruleId     = $matchedRule ? $matchedRule->id : null;
        $ruleName   = $matchedRule ? $matchedRule->name : 'Default Fallback (5%)';

        // Cegah persentase negatif atau melebihi 100%
        $percentage = max(0.0, min(100.0, $percentage));
        $amount     = round(($grossAmount * ($percentage / 100)), 2);

        Log::info('Affiliate Commission Calculated', [
            'location_id'  => $locationId,
            'room_type_id' => $roomTypeId,
            'gross_amount' => $grossAmount,
            'percentage'   => $percentage,
            'amount'       => $amount,
            'rule_id'      => $ruleId,
        ]);

        return [
            'percentage' => $percentage,
            'amount'     => $amount,
            'rule_id'    => $ruleId,
            'rule_name'  => $ruleName,
        ];
    }
}
