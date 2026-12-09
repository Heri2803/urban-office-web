<?php

namespace App\Services;

use App\Models\UserBonus;
use App\Models\Transaction;
use App\Models\BonusClaim;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BonusClaimService
{
    /**
     * Validasi claim untuk monthly bonus
     */
    private function validateMonthlyClaim(UserBonus $userBonus, int $duration): array
    {
        $now = now();

        // Kuota & durasi diambil dari snapshot bonus (bukan hardcode).
        $quota    = $userBonus->monthly_quota_hours ?: 4;
        $maxMonths = $userBonus->duration_months ?: 12;

        // 1. Hitung total jam yang sudah dipakai BULAN INI
        $usedThisMonth = BonusClaim::where('user_bonus_id', $userBonus->id)
            ->whereYear('claim_date', $now->year)
            ->whereMonth('claim_date', $now->month)
            ->sum('hours_used');

        // 2. Hitung total BULAN yang sudah dipakai (distinct month)
        $monthsUsed = BonusClaim::where('user_bonus_id', $userBonus->id)
            ->distinct()
            ->count(DB::raw('CONCAT(YEAR(claim_date), "-", MONTH(claim_date))'));

        // 3. Validasi: max {quota} jam per bulan
        if (($usedThisMonth + $duration) > $quota) {
            $remainingThisMonth = $quota - $usedThisMonth;
            return [
                'valid' => false,
                'message' => "Maksimum {$quota} jam per bulan. Sisa jam bulan ini: {$remainingThisMonth} jam"
            ];
        }

        // 4. Validasi: max {maxMonths} bulan total
        if ($monthsUsed >= $maxMonths && $usedThisMonth == 0) {
            return [
                'valid' => false,
                'message' => "Bonus sudah mencapai {$maxMonths} bulan penggunaan"
            ];
        }

        return [
            'valid' => true,
            'used_this_month' => $usedThisMonth,
            'months_used' => $monthsUsed,
            'remaining_this_month' => $quota - ($usedThisMonth + $duration)
        ];
    }

    /**
     * Claim bonus (support both one-time dan monthly)
     */
    public function claimBonus(array $data, int $adminId)
    {
        return DB::transaction(function () use ($data, $adminId) {
            // 1. Validasi bonus dengan LOCK
            $userBonus = UserBonus::where('id', $data['user_bonus_id'])
                ->where('user_id', $data['user_id'])
                ->where('status', 'active')
                ->whereDate('valid_until', '>=', now()->toDateString())
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Cek sisa jam total
            $remainingTotal = $userBonus->bonus_hours_total - $userBonus->bonus_hours_used;
            if ($remainingTotal < $data['duration']) {
                throw new \Exception('Sisa bonus total tidak mencukupi');
            }

            // 3. Tipe bonus dibaca dari snapshot (bukan tebakan).
            $isMonthlyBonus = ($userBonus->bonus_type === 'monthly');
            
            if ($isMonthlyBonus) {
                $validation = $this->validateMonthlyClaim($userBonus, $data['duration']);
                if (!$validation['valid']) {
                    throw new \Exception($validation['message']);
                }
            }
            
            // 4. Ambil data room dengan relasi
            $room = Room::with(['location.city'])->where('id', $data['room_id'])->firstOrFail();
            
            // 5. Cek konflik booking (overlap dua arah, lihat Transaction::hasBookingConflict)
            $conflict = Transaction::hasBookingConflict(
                $data['room_id'],
                $data['booking_date'],
                $data['start_time'],
                $data['duration']
            );

            if ($conflict) {
                throw new \Exception('Room sudah dibooking di jam tersebut');
            }
            
            // ✅ HITUNG START DATETIME YANG BENAR
            $startDateTime = Carbon::parse($data['booking_date'] . ' ' . $data['start_time']);
            
            // 6. Generate transaction meeting
            $transaction = Transaction::create([
                // ===== USER & BOOKING INFO =====
                'user_id' => $data['user_id'],
                'room_id' => $data['room_id'],
                'room_type' => 'Meeting Room',
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'jam' => $data['duration'],
                'hari' => 0,
                'minggu' => 0,
                'bulan' => 0,
                'tahun' => 0,
                'paket' => 'hourly',
                'jumlah_orang' => $data['jumlah_orang'] ?? 1,
                
                // ===== LOCATION & CITY INFO =====
                'location_id' => $room->location_id,
                'city_id' => $room->location->city_id ?? null,
                'city' => $room->location->city->name ?? null,
                
                // ===== MITRA INFO =====
                'mitra_id' => $room->location->mitra_id ?? null,
                
                // ===== PAYMENT INFO =====
                'gross_amount' => 0,
                'payment_type' => 'bonus',
                'status' => 'settlement',
                'order_id' => 'BONUS-' . date('Ymd') . '-' . time() . '-' . $data['user_id'],
                
                // ===== CUSTOMER INFO =====
                'nama_lengkap' => $userBonus->user->name ?? 'Customer',
                'email' => $userBonus->user->email ?? 'customer@example.com',
                'phone' => $userBonus->user->phone ?? null,
                
                // ===== TIMESTAMPS =====
                // ✅ UBAH: transaction_time diisi dengan waktu booking yang benar
                'transaction_time' => $startDateTime->format('Y-m-d H:i:s'),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // 7. Update bonus used
            $userBonus->bonus_hours_used += $data['duration'];
            
            if ($isMonthlyBonus) {
                $userBonus->last_claim_month = now()->month;
                $userBonus->last_claim_year = now()->year;
                $userBonus->months_activated = BonusClaim::where('user_bonus_id', $userBonus->id)
                    ->distinct()
                    ->count(DB::raw('CONCAT(YEAR(claim_date), "-", MONTH(claim_date))'));
            }
            
            if ($userBonus->bonus_hours_used >= $userBonus->bonus_hours_total) {
                $userBonus->status = 'fully_used';
            }
            $userBonus->save();
            
            // 8. Create bonus claim log
            $claim = BonusClaim::create([
                'user_bonus_id' => $userBonus->id,
                'meeting_transaction_id' => $transaction->id,
                'admin_id' => $adminId,
                'hours_used' => $data['duration'],
                'claim_date' => $data['booking_date'],
                'claim_start_time' => $data['start_time'],
                'status' => 'confirmed',
                'notes' => $data['notes'] ?? ($isMonthlyBonus 
                    ? 'Monthly bonus claim - ' . now()->format('F Y')
                    : 'Booking dari klaim bonus')
            ]);
            
            // 9. Return response
            $response = [
                'claim_id' => $claim->id,
                'meeting_transaction_id' => $transaction->id,
                'hours_used' => $data['duration'],
                'remaining_bonus' => $userBonus->bonus_hours_total - $userBonus->bonus_hours_used,
                'room' => $room->room_number,
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                // ✅ TAMBAHKAN: Data untuk real-time update di frontend
                'room_update' => [
                    'id' => $room->id,
                    'number' => $room->room_number,
                    'booking' => [
                        'orderId' => $transaction->order_id,
                        'customerName' => $userBonus->user->name ?? 'Customer',
                        'startDateTime' => $startDateTime->toISOString(),
                        'duration' => $data['duration']
                    ]
                ]
            ];
            
            if ($isMonthlyBonus) {
                $maxMonths = $userBonus->duration_months ?: 12;
                $response['monthly_info'] = [
                    'claim_month' => now()->format('F Y'),
                    'used_this_month' => $validation['used_this_month'] + $data['duration'],
                    'months_used' => $validation['months_used'],
                    'months_remaining' => max(0, $maxMonths - $validation['months_used'])
                ];
            }

            return $response;
        });
    }

    /**
     * Get customer's monthly bonus status (untuk frontend)
     */
    public function getCustomerMonthlyStatus(int $userId)
    {
        $now = now();

        $bonuses = UserBonus::where('user_id', $userId)
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->where('bonus_type', 'monthly')
            ->get();

        return $bonuses->map(function($bonus) use ($now) {
            $quota     = $bonus->monthly_quota_hours ?: 4;
            $maxMonths = $bonus->duration_months ?: 12;

            $usedThisMonth = BonusClaim::where('user_bonus_id', $bonus->id)
                ->whereYear('claim_date', $now->year)
                ->whereMonth('claim_date', $now->month)
                ->sum('hours_used');

            $monthsUsed = BonusClaim::where('user_bonus_id', $bonus->id)
                ->distinct()
                ->count(DB::raw('CONCAT(YEAR(claim_date), "-", MONTH(claim_date))'));

            return [
                'bonus_id' => $bonus->id,
                'total_hours_remaining' => $bonus->bonus_hours_total - $bonus->bonus_hours_used,
                'hours_used_this_month' => $usedThisMonth,
                'hours_remaining_this_month' => max(0, $quota - $usedThisMonth),
                'can_claim_this_month' => $usedThisMonth < $quota,
                'months_used' => $monthsUsed,
                'months_remaining' => max(0, $maxMonths - $monthsUsed),
                'valid_until' => $bonus->valid_until->format('d M Y')
            ];
        });
    }

    /**
     * Daftar bonus monthly milik user yang eligible untuk voucher meeting
     * (aktif, belum kadaluarsa, masih ada sisa jam BULAN INI). Diurut dari sisa
     * jam bulan ini terbanyak (= diskon terbesar) lebih dulu.
     *
     * Sisa bulan ini memperhitungkan klaim 'pending' + 'confirmed' agar reservasi
     * yang belum dibayar tidak dihitung ganda.
     */
    public function eligibleMeetingBonuses(int $userId, ?Carbon $now = null)
    {
        $now = $now ?: now();

        return UserBonus::with(['transaction.serviceCategory'])
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->where('bonus_type', 'monthly')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->whereRaw('bonus_hours_total > bonus_hours_used')
            ->get()
            ->map(function (UserBonus $b) use ($now) {
                $usedThisMonth = BonusClaim::where('user_bonus_id', $b->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->whereYear('claim_date', $now->year)
                    ->whereMonth('claim_date', $now->month)
                    ->sum('hours_used');

                $quota          = $b->monthly_quota_hours ?: 4;
                $remainingMonth = max(0, $quota - $usedThisMonth);
                $remainingTotal = $b->bonus_hours_total - $b->bonus_hours_used;
                $available      = (int) min($remainingMonth, $remainingTotal);

                $company = optional($b->transaction)->company_name;
                $package = ($b->transaction && $b->transaction->service_category_id)
                    ? optional($b->transaction->serviceCategory)->name
                    : null;

                return [
                    'bonus_id'             => $b->id,
                    'company_name'         => $company ?: '-',
                    'package'              => $package ?: '-',
                    'quota'                => (int) $quota,
                    'remaining_this_month' => $available,
                    'valid_until'          => $b->valid_until->format('d M Y'),
                ];
            })
            ->filter(fn ($r) => $r['remaining_this_month'] > 0)
            ->sortByDesc('remaining_this_month')
            ->values();
    }

    /**
     * Tentukan bonus yang dipakai untuk sebuah booking meeting.
     * - $bonusId null → pilih diskon terbesar (sisa jam bulan ini terbanyak).
     * - Mengembalikan ['bonus_id','covered_hours'] atau null bila tak ada yang valid.
     */
    public function resolveMeetingBonus(int $userId, ?int $bonusId, int $durationHours, ?Carbon $now = null): ?array
    {
        $now      = $now ?: now();
        $eligible = $this->eligibleMeetingBonuses($userId, $now);

        if ($eligible->isEmpty() || $durationHours < 1) {
            return null;
        }

        $chosen = $bonusId
            ? $eligible->firstWhere('bonus_id', $bonusId)
            : $eligible->first();

        if (!$chosen) {
            return null;
        }

        $covered = (int) min($chosen['remaining_this_month'], $durationHours);
        if ($covered <= 0) {
            return null;
        }

        return [
            'bonus_id'      => $chosen['bonus_id'],
            'covered_hours' => $covered,
            'meta'          => $chosen,
        ];
    }
}