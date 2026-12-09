<?php

namespace App\Services;

use App\Models\Addendum;
use App\Models\CafeVoucherClaim;
use App\Models\CafeVoucherRule;
use App\Models\Contract;
use App\Models\Location;
use App\Models\LunchOption;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserCafeVoucher;
use App\Services\PrivateOffice\LeasePeriodService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CafeVoucherService
{
    public function __construct(
        protected CafeInventoryService $inventoryService
    ) {}

    public function tablesReady(): bool
    {
        return Schema::hasTable('cafe_voucher_rules')
            && Schema::hasTable('user_cafe_vouchers')
            && Schema::hasTable('cafe_voucher_claims');
    }

    /**
     * Terbitkan voucher minuman otomatis ketika transaksi layanan utama mencapai settlement.
     */
    public function grantForSettledTransaction(Transaction $transaction): ?UserCafeVoucher
    {
        if (!$this->tablesReady()
            || $transaction->status !== 'settlement'
            || !$transaction->user_id
            || $transaction->room_type === 'Cafe Order'
        ) {
            return null;
        }

        // Bila transaksi berasal dari Addendum pindah ruangan (transfer), skip agar tidak ganda dalam periode berjalan.
        // Untuk Addendum perpanjangan (renewal), voucher baru diterbitkan untuk masa sewa baru.
        $addendum = Addendum::where('transaction_id', $transaction->id)->first();
        if ($addendum && ($addendum->po_kind ?? null) === 'transfer') {
            return null;
        }

        $rules = CafeVoucherRule::where('is_active', true)
            ->where('room_type_trigger', $transaction->room_type)
            ->where('min_gross_amount', '<=', (int) round((float) $transaction->gross_amount))
            ->orderByDesc('min_gross_amount')
            ->orderBy('id')
            ->get();

        $matchedRule = $this->pickBestMatchingRule($rules, $transaction);
        if (!$matchedRule) {
            return null;
        }

        try {
            // Anti double-grant: 1 transaksi sewa maksimal hanya berhak atas 1 voucher otomatis (meski rule diubah lalu di-sync)
            $alreadyExists = UserCafeVoucher::where('transaction_id', $transaction->id)->exists();

            if ($alreadyExists) {
                return null;
            }

            [$quotaTotal, $monthlyQuota, $validUntil] = $this->resolveGrantPeriodAndQuota($matchedRule, $transaction);

            if ($quotaTotal <= 0 || ($validUntil && $validUntil->lt(now()->startOfDay()))) {
                return null;
            }

            $voucher = UserCafeVoucher::firstOrCreate(
                [
                    'transaction_id'       => $transaction->id,
                    'cafe_voucher_rule_id' => $matchedRule->id,
                ],
                [
                    'user_id'           => $transaction->user_id,
                    'voucher_type'      => $matchedRule->voucher_type,
                    'quota_unit'        => $matchedRule->quota_unit,
                    'quota_total'       => $quotaTotal,
                    'quota_used'        => 0,
                    'monthly_quota'     => $monthlyQuota,
                    'max_price_per_cup' => $matchedRule->max_price_per_cup,
                    'allowed_menu_ids'  => $matchedRule->allowed_menu_ids,
                    'valid_until'       => $validUntil,
                    'status'            => 'active',
                    'notes'             => 'Voucher otomatis dari transaksi #' . $transaction->order_id . ' (' . $matchedRule->name . ')',
                    'created_by'        => $transaction->created_by ?? 1,
                ]
            );

            return $voucher->wasRecentlyCreated ? $voucher : null;
        } catch (\Throwable $e) {
            Log::error('Gagal menerbitkan voucher minuman cafe saat settlement.', [
                'transaction_id' => $transaction->id,
                'rule_id'        => $matchedRule->id,
                'error'          => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Sinkronisasi backfill voucher untuk tenant aktif yang sudah settlement sebelum rule dibuat.
     * Hanya menerbitkan ke transaksi yang masa sewanya masih berlaku hari ini (idempoten).
     *
     * @return array{checked_count: int, created_count: int}
     */
    public function syncActiveTenants(): array
    {
        if (!$this->tablesReady()) {
            return ['checked_count' => 0, 'created_count' => 0];
        }

        $roomTriggers = CafeVoucherRule::where('is_active', true)
            ->whereNotNull('room_type_trigger')
            ->pluck('room_type_trigger')
            ->filter()
            ->unique()
            ->values();

        if ($roomTriggers->isEmpty()) {
            return ['checked_count' => 0, 'created_count' => 0];
        }

        $today = now()->startOfDay();
        $transactions = Transaction::withoutGlobalScopes()
            ->where('status', 'settlement')
            ->whereNotNull('user_id')
            ->whereIn('room_type', $roomTriggers)
            ->orderBy('id')
            ->get();

        $installmentChildTxIds = [];
        if (Schema::hasTable('po_installment_payments') && Schema::hasTable('po_lease_installments')) {
            $installmentChildTxIds = DB::table('po_installment_payments as p')
                ->join('po_lease_installments as i', 'i.id', '=', 'p.installment_id')
                ->where('i.position', '>', 1)
                ->pluck('p.transaction_id')
                ->all();
        }
        $installmentChildMap = array_flip($installmentChildTxIds);

        $checked = 0;
        $created = 0;

        foreach ($transactions as $tx) {
            if (isset($installmentChildMap[$tx->id])) {
                continue;
            }

            if (!$this->isTransactionLeaseActive($tx, $today)) {
                continue;
            }

            $checked++;
            if ($this->grantForSettledTransaction($tx) !== null) {
                $created++;
            }
        }

        return [
            'checked_count' => $checked,
            'created_count' => $created,
        ];
    }

    /**
     * Periksa apakah transaksi sewa masih aktif hari ini (belum kadaluarsa atau terminated).
     */
    protected function isTransactionLeaseActive(Transaction $transaction, Carbon $today): bool
    {
        $addendum = Schema::hasTable('addendums')
            ? Addendum::where('transaction_id', $transaction->id)->first()
            : null;
        if ($addendum) {
            if (in_array($addendum->status, ['expired', 'terminated'], true) || ($addendum->po_kind ?? null) === 'transfer') {
                return false;
            }
            if (!empty($addendum->end_date)) {
                return Carbon::parse($addendum->end_date)->endOfDay()->gte($today);
            }
        }

        $contract = Schema::hasTable('contracts')
            ? Contract::where('transaction_id', $transaction->id)->first()
            : null;
        if ($contract) {
            if (in_array($contract->status, ['expired', 'terminated'], true)) {
                return false;
            }
            if (!empty($contract->end_date)) {
                return Carbon::parse($contract->end_date)->endOfDay()->gte($today);
            }
        }

        if (!empty($transaction->custom_end_date)) {
            return Carbon::parse($transaction->custom_end_date)->endOfDay()->gte($today);
        }

        $startRef = $transaction->booking_date ?: ($transaction->contract_date ?: $transaction->created_at);
        if (!$startRef) {
            return false;
        }
        $start = Carbon::parse($startRef);
        $paket = strtolower(trim((string) ($transaction->paket ?? '')));

        if ($transaction->tahun && (int) $transaction->tahun > 0) {
            $end = $start->copy()->addYears((int) $transaction->tahun);
        } elseif ($transaction->bulan && (int) $transaction->bulan > 0) {
            $end = $start->copy()->addMonths((int) $transaction->bulan);
        } elseif (in_array($paket, ['yearly', 'year', 'tahunan'], true)) {
            $end = $start->copy()->addYear();
        } elseif (in_array($paket, ['monthly', 'month', 'bulanan'], true) || (int) $transaction->service_category_id === 9) {
            $end = $start->copy()->addMonth();
        } elseif (!empty($transaction->hari) && (int) $transaction->hari > 0) {
            $end = $start->copy()->addDays((int) $transaction->hari);
        } else {
            $end = $start->copy()->endOfDay();
        }

        return $end->endOfDay()->gte($today);
    }

    /**
     * Pilih 1 rule paling spesifik untuk transaksi.
     */
    protected function pickBestMatchingRule(Collection $rules, Transaction $transaction): ?CafeVoucherRule
    {
        $candidates = $rules->filter(function (CafeVoucherRule $rule) use ($transaction) {
            if ($rule->service_category_id !== null && (int) $rule->service_category_id !== (int) $transaction->service_category_id) {
                return false;
            }

            return $this->matchesPaketTrigger($rule, $transaction);
        });

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates->sortByDesc(function (CafeVoucherRule $rule) {
            $score = 0;
            if ($rule->service_category_id !== null) {
                $score += 100;
            }
            if (!empty($rule->paket_trigger)) {
                $score += 20;
                if ($rule->paket_trigger !== 'monthly_or_yearly') {
                    $score += 10;
                }
            }
            return $score;
        })->first();
    }

    /**
     * Cocokkan filter paket/durasi (mis. Private Office Bulanan/Tahunan, Coworking Bulanan).
     */
    public function matchesPaketTrigger(CafeVoucherRule $rule, Transaction $transaction): bool
    {
        $trigger = $rule->paket_trigger ? strtolower(trim((string) $rule->paket_trigger)) : null;
        if (empty($trigger)) {
            return true;
        }

        $paket = strtolower(trim((string) ($transaction->paket ?? '')));
        $months = (int) ($transaction->bulan ?? 0);
        $years = (int) ($transaction->tahun ?? 0);
        $isNonMonthPass = in_array($paket, ['hourly', 'hour', 'daily', 'day', 'weekly', 'week'], true)
            || in_array((int) $transaction->service_category_id, [7, 8], true); // Daily Pass & Student Pass

        $hasCustomMonthlyPeriod = false;
        if (!$isNonMonthPass && !empty($transaction->custom_end_date)) {
            $startRef = $transaction->contract_date ?: $transaction->booking_date;
            if ($startRef) {
                $period = LeasePeriodService::decomposeInclusivePeriod(
                    Carbon::parse($startRef)->toDateString(),
                    Carbon::parse($transaction->custom_end_date)->toDateString()
                );
                $hasCustomMonthlyPeriod = ((int) ($period['months'] ?? 0)) >= 1;
            }
        }

        $isYearly = !$isNonMonthPass && (
            in_array($paket, ['yearly', 'year', 'tahunan'], true)
            || $years >= 1
            || $months >= 12
        );

        $isMonthly = !$isNonMonthPass && (
            in_array($paket, ['monthly', 'month', 'bulanan'], true)
            || $months >= 1
            || $hasCustomMonthlyPeriod
            || (int) $transaction->service_category_id === 9 // Membership Coworking Space
        );

        return match ($trigger) {
            'monthly' => $isMonthly && !$isYearly || (in_array($paket, ['monthly', 'month', 'bulanan'], true)),
            'yearly' => $isYearly,
            'monthly_or_yearly' => $isMonthly || $isYearly,
            default => $paket === $trigger,
        };
    }

    /**
     * Hitung total kuota, kuota bulanan, dan valid_until saat voucher diterbitkan.
     *
     * @return array{0: int, 1: ?int, 2: Carbon}
     */
    protected function resolveGrantPeriodAndQuota(CafeVoucherRule $rule, Transaction $transaction): array
    {
        $addendum = Addendum::where('transaction_id', $transaction->id)->first();
        $startRef = $addendum?->start_date
            ?: ($transaction->booking_date ?: ($transaction->contract_date ?: now()));
        $start = Carbon::parse($startRef);

        $paket = strtolower(trim((string) ($transaction->paket ?? '')));
        $months = null;
        $leaseEnd = null;

        if (!empty($transaction->custom_end_date)) {
            $period = LeasePeriodService::decomposeInclusivePeriod(
                $start->toDateString(),
                Carbon::parse($transaction->custom_end_date)->toDateString()
            );
            $months = max(1, (int) ($period['months'] ?? 1));
            $leaseEnd = Carbon::parse($transaction->custom_end_date)->endOfDay();
        } elseif ($addendum && !empty($addendum->end_date)) {
            $leaseEnd = Carbon::parse($addendum->end_date)->endOfDay();
            $period = LeasePeriodService::decomposeInclusivePeriod(
                $start->toDateString(),
                Carbon::parse($addendum->end_date)->toDateString()
            );
            $months = ($addendum->duration && (int) $addendum->duration > 0)
                ? (int) $addendum->duration * (strtolower((string) ($addendum->duration_type ?? '')) === 'year' ? 12 : 1)
                : max(1, (int) ($period['months'] ?? 1));
        } elseif ($transaction->tahun && (int) $transaction->tahun > 0) {
            $months = (int) $transaction->tahun * 12;
            $leaseEnd = $start->copy()->addMonths($months)->endOfDay();
        } elseif ($transaction->bulan && (int) $transaction->bulan > 0) {
            $months = (int) $transaction->bulan;
            $leaseEnd = $start->copy()->addMonths($months)->endOfDay();
        } elseif (in_array($paket, ['monthly', 'month', 'bulanan'], true)) {
            $months = 1;
            $leaseEnd = $start->copy()->addMonth()->endOfDay();
        } elseif (in_array($paket, ['yearly', 'year', 'tahunan'], true)) {
            $months = 12;
            $leaseEnd = $start->copy()->addYear()->endOfDay();
        }

        if ($rule->voucher_type === 'monthly') {
            $monthlyQuota = (int) ($rule->monthly_quota_value ?: $rule->quota_value);
            if ($months === null) {
                $months = max(1, (int) ($rule->duration_months ?: 1));
                $leaseEnd = $start->copy()->addMonths($months)->endOfDay();
            }

            return [$monthlyQuota * $months, $monthlyQuota, $leaseEnd];
        }

        $followLease = $rule->follow_lease_expiry ?? true;
        if ($followLease && $leaseEnd !== null) {
            $yearsScale = ($transaction->tahun && (int) $transaction->tahun > 0)
                ? (int) $transaction->tahun
                : (($months !== null && $months >= 12) ? (int) floor($months / 12) : 1);
            $totalQuota = (int) $rule->quota_value * max(1, $yearsScale);

            return [$totalQuota, null, $leaseEnd];
        }

        $totalQuota = (int) $rule->quota_value;
        $validUntil = now()->addDays(max(1, (int) ($rule->valid_days ?: 30)))->endOfDay();

        return [$totalQuota, null, $validUntil];
    }

    /**
     * Hitung sisa kuota aktual voucher (memperhitungkan klaim pending agar anti-race).
     */
    public function voucherRemaining(UserCafeVoucher $voucher, ?Carbon $now = null, bool $forUpdate = false): array
    {
        $now = $now ?: now();

        $pendingQuery = CafeVoucherClaim::where('user_cafe_voucher_id', $voucher->id)
            ->where('status', 'pending');
        if ($forUpdate) {
            $pendingQuery->lockForUpdate();
        }
        $pendingTotal = (int) $pendingQuery->sum('quota_used');

        $totalRemaining = max(0, (int) $voucher->quota_total - (int) $voucher->quota_used - $pendingTotal);
        $isExpired = $voucher->valid_until && $voucher->valid_until->lt($now->copy()->startOfDay());

        if ($isExpired || $voucher->status !== 'active') {
            return [
                'is_monthly' => $voucher->voucher_type === 'monthly',
                'quota_unit' => $voucher->quota_unit,
                'available_now' => 0,
                'quota' => (int) ($voucher->monthly_quota ?: $voucher->quota_total),
                'used_this_month' => 0,
                'remaining_this_month' => 0,
                'total_remaining' => $totalRemaining,
                'months_used' => (int) $voucher->months_activated,
                'months_remaining' => 0,
                'can_claim' => false,
            ];
        }

        if ($voucher->voucher_type === 'monthly') {
            $monthlyQuota = (int) ($voucher->monthly_quota ?: 0);
            $monthUsedQuery = CafeVoucherClaim::where('user_cafe_voucher_id', $voucher->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereYear('claim_date', $now->year)
                ->whereMonth('claim_date', $now->month);
            if ($forUpdate) {
                $monthUsedQuery->lockForUpdate();
            }
            $usedThisMonth = (int) $monthUsedQuery->sum('quota_used');

            $monthsQuery = CafeVoucherClaim::where('user_cafe_voucher_id', $voucher->id)
                ->whereIn('status', ['pending', 'confirmed']);
            if ($forUpdate) {
                $monthsQuery->lockForUpdate();
            }
            $monthsUsed = $monthsQuery
                ->pluck('claim_date')
                ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                ->unique()
                ->count();

            $maxMonths = $monthlyQuota > 0
                ? max(1, (int) ceil((int) $voucher->quota_total / $monthlyQuota))
                : 12;

            $remainingMonth = max(0, $monthlyQuota - $usedThisMonth);
            $canOpenNewMonth = !($monthsUsed >= $maxMonths && $usedThisMonth === 0);
            $availableNow = $canOpenNewMonth ? min($remainingMonth, $totalRemaining) : 0;

            return [
                'is_monthly' => true,
                'quota_unit' => $voucher->quota_unit,
                'available_now' => (int) $availableNow,
                'quota' => $monthlyQuota,
                'used_this_month' => $usedThisMonth,
                'remaining_this_month' => $remainingMonth,
                'total_remaining' => $totalRemaining,
                'months_used' => $monthsUsed,
                'months_remaining' => max(0, $maxMonths - $monthsUsed),
                'can_claim' => $availableNow > 0,
            ];
        }

        return [
            'is_monthly' => false,
            'quota_unit' => $voucher->quota_unit,
            'available_now' => $totalRemaining,
            'quota' => (int) $voucher->quota_total,
            'used_this_month' => (int) $voucher->quota_used + $pendingTotal,
            'remaining_this_month' => $totalRemaining,
            'total_remaining' => $totalRemaining,
            'months_used' => 0,
            'months_remaining' => null,
            'can_claim' => $totalRemaining > 0,
        ];
    }

    /**
     * Cek apakah suatu menu minuman masuk cakupan voucher.
     */
    public function isMenuEligibleForVoucher(LunchOption $menu, UserCafeVoucher $voucher): bool
    {
        $allowedIds = is_array($voucher->allowed_menu_ids)
            ? array_values(array_filter(array_map('intval', $voucher->allowed_menu_ids)))
            : [];

        if (!empty($allowedIds)) {
            if (!in_array((int) $menu->id, $allowedIds, true)) {
                return false;
            }
        } elseif (strtolower(trim((string) $menu->category)) !== 'minuman') {
            return false;
        }

        if ($voucher->quota_unit === 'cup' && $voucher->max_price_per_cup !== null) {
            if ((int) round((float) $menu->price) > (int) $voucher->max_price_per_cup) {
                return false;
            }
        }

        return true;
    }

    /**
     * Hitung simulasi potongan voucher untuk keranjang item.
     *
     * @param array<int, array{menu: LunchOption, qty: int}> $cartEntries
     */
    public function previewDiscount(UserCafeVoucher $voucher, array $cartEntries, int $availableQuota): array
    {
        $cartTotal = 0;
        $eligibleBuckets = [];
        $eligibleSubtotal = 0;
        $eligibleCount = 0;

        foreach ($cartEntries as $entry) {
            /** @var LunchOption $menu */
            $menu = $entry['menu'];
            $qty = max(1, (int) $entry['qty']);
            $unitPrice = max(0, (int) round((float) $menu->price));
            $cartTotal += $unitPrice * $qty;

            if ($this->isMenuEligibleForVoucher($menu, $voucher)) {
                $eligibleBuckets[] = ['price' => $unitPrice, 'qty' => $qty];
                $eligibleSubtotal += $unitPrice * $qty;
                $eligibleCount += $qty;
            }
        }

        if ($availableQuota <= 0 || $eligibleCount === 0) {
            return [
                'eligible_drink_count' => $eligibleCount,
                'eligible_subtotal' => $eligibleSubtotal,
                'quota_used' => 0,
                'discount_amount' => 0,
                'cart_total' => $cartTotal,
                'payable_amount' => $cartTotal,
            ];
        }

        if ($voucher->quota_unit === 'cup') {
            usort($eligibleBuckets, fn ($a, $b) => $b['price'] <=> $a['price']);
            $remainingCups = min($availableQuota, $eligibleCount);
            $quotaUsed = 0;
            $discountAmount = 0;
            foreach ($eligibleBuckets as $bucket) {
                if ($remainingCups <= 0) {
                    break;
                }
                $take = min($remainingCups, $bucket['qty']);
                $quotaUsed += $take;
                $discountAmount += $take * $bucket['price'];
                $remainingCups -= $take;
            }
        } else {
            $discountAmount = min($availableQuota, $eligibleSubtotal);
            $quotaUsed = $discountAmount;
        }

        return [
            'eligible_drink_count' => $eligibleCount,
            'eligible_subtotal' => $eligibleSubtotal,
            'quota_used' => (int) $quotaUsed,
            'discount_amount' => (int) $discountAmount,
            'cart_total' => (int) $cartTotal,
            'payable_amount' => max(0, (int) ($cartTotal - $discountAmount)),
        ];
    }

    /**
     * Ambil outlet Cafe utama yang dibuka untuk klaim voucher (default MERR).
     */
    public function voucherClaimLocation(?int $preferredLocationId = null): ?Location
    {
        if (!Schema::hasColumn('locations', 'cafe_voucher_claim_enabled')) {
            return $preferredLocationId
                ? Location::withoutGlobalScopes()->where('id', $preferredLocationId)->where('is_active', true)->first()
                : (Location::withoutGlobalScopes()->where('is_active', true)->whereRaw('LOWER(name) LIKE ?', ['%merr%'])->first()
                    ?? Location::withoutGlobalScopes()->where('is_active', true)->orderBy('id')->first());
        }

        if ($preferredLocationId) {
            $loc = Location::withoutGlobalScopes()->where('id', $preferredLocationId)->where('is_active', true)->first();
            if ($loc) {
                return $loc;
            }
        }

        return Location::withoutGlobalScopes()
            ->where('is_active', true)
            ->where('cafe_voucher_claim_enabled', true)
            ->orderByRaw("CASE WHEN LOWER(name) LIKE '%merr%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first()
            ?? Location::withoutGlobalScopes()
                ->where('is_active', true)
                ->whereRaw('LOWER(name) LIKE ?', ['%merr%'])
                ->first();
    }

    /**
     * Ringkasan pemakaian & sisa kuota promo terbuka bulan berjalan untuk outlet klaim (MERR).
     */
    public function monthlyPoolSummary(?Location $loc = null, ?Carbon $now = null, bool $forUpdate = false): array
    {
        $now = $now ?: now();
        $loc = $loc ?? $this->voucherClaimLocation();

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthLabel = ($monthNames[(int) $now->month] ?? $now->format('F')) . ' ' . $now->year;

        if (!$loc) {
            return [
                'location_id' => null,
                'location_name' => 'Urban Office - Merr',
                'claim_enabled' => false,
                'month_label' => $monthLabel,
                'cup_limit' => null,
                'cup_used' => 0,
                'cup_remaining' => null,
                'amount_limit' => null,
                'amount_used' => 0,
                'amount_remaining' => null,
            ];
        }

        $hasLimitCols = Schema::hasColumn('locations', 'cafe_voucher_claim_enabled');
        $claimEnabled = $hasLimitCols
            ? (bool) $loc->cafe_voucher_claim_enabled
            : (stripos((string) $loc->name, 'merr') !== false);

        $cupUsed = 0;
        $amountUsed = 0;
        if ($this->tablesReady()) {
            $cupQuery = CafeVoucherClaim::where('location_id', $loc->id)
                ->where('quota_unit', 'cup')
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereYear('claim_date', $now->year)
                ->whereMonth('claim_date', $now->month);
            if ($forUpdate) {
                $cupQuery->lockForUpdate();
            }
            $cupUsed = (int) $cupQuery->sum('quota_used');

            $amountQuery = CafeVoucherClaim::where('location_id', $loc->id)
                ->where('quota_unit', 'amount')
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereYear('claim_date', $now->year)
                ->whereMonth('claim_date', $now->month);
            if ($forUpdate) {
                $amountQuery->lockForUpdate();
            }
            $amountUsed = (int) $amountQuery->sum('quota_used');
        }

        $cupLimit = ($hasLimitCols && $loc->cafe_monthly_voucher_cup_limit !== null)
            ? (int) $loc->cafe_monthly_voucher_cup_limit
            : null;
        $amountLimit = ($hasLimitCols && $loc->cafe_monthly_voucher_amount_limit !== null)
            ? (int) $loc->cafe_monthly_voucher_amount_limit
            : null;

        return [
            'location_id' => $loc->id,
            'location_name' => $loc->name,
            'claim_enabled' => $claimEnabled,
            'month_label' => $monthLabel,
            'cup_limit' => $cupLimit,
            'cup_used' => $cupUsed,
            'cup_remaining' => $cupLimit !== null ? max(0, $cupLimit - $cupUsed) : null,
            'amount_limit' => $amountLimit,
            'amount_used' => $amountUsed,
            'amount_remaining' => $amountLimit !== null ? max(0, $amountLimit - $amountUsed) : null,
        ];
    }

    /**
     * Gabungkan sisa voucher user dengan batas kuota terbuka bulanan di outlet klaim.
     */
    public function effectiveAvailableQuota(UserCafeVoucher $voucher, ?Location $claimLoc = null, ?Carbon $now = null, bool $forUpdate = false): array
    {
        $now = $now ?: now();
        $userRem = $this->voucherRemaining($voucher, $now, $forUpdate);
        $pool = $this->monthlyPoolSummary($claimLoc, $now, $forUpdate);

        if (!$pool['claim_enabled']) {
            $targetName = $this->voucherClaimLocation()?->name ?? 'Urban Office - Merr';

            return array_merge($userRem, [
                'user_available' => $userRem['available_now'],
                'pool_remaining' => 0,
                'effective_available' => 0,
                'can_claim' => false,
                'pool_blocked_reason' => "Klaim voucher minuman saat ini hanya tersedia di cabang {$targetName}.",
            ]);
        }

        $poolRemaining = $voucher->quota_unit === 'cup'
            ? $pool['cup_remaining']
            : $pool['amount_remaining'];

        $effective = $poolRemaining !== null
            ? min($userRem['available_now'], $poolRemaining)
            : $userRem['available_now'];

        $blockedReason = null;
        if ($userRem['available_now'] > 0 && $poolRemaining !== null && $poolRemaining <= 0) {
            $blockedReason = "Kuota promo gratis bulan {$pool['month_label']} di {$pool['location_name']} sudah habis. Sisa voucher Anda tetap aman dan bisa diklaim lagi bulan depan.";
        }

        return array_merge($userRem, [
            'user_available' => $userRem['available_now'],
            'pool_remaining' => $poolRemaining,
            'effective_available' => (int) max(0, $effective),
            'can_claim' => $effective > 0,
            'pool_blocked_reason' => $blockedReason,
        ]);
    }

    /**
     * Daftar voucher aktif customer (dan simulasi potongan bila keranjang dikirim).
     *
     * @param array<int, array{menu: LunchOption, qty: int}> $cartEntries
     */
    public function eligibleVouchersForUser(int $userId, array $cartEntries = [], ?Carbon $now = null, ?Location $claimLocation = null): Collection
    {
        if (!$this->tablesReady()) {
            return collect();
        }

        $now = $now ?: now();
        $claimLocation = $claimLocation ?? $this->voucherClaimLocation();

        $vouchers = UserCafeVoucher::with(['rule', 'transaction.serviceCategory'])
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->orderBy('valid_until')
            ->get();

        return $vouchers->map(function (UserCafeVoucher $voucher) use ($cartEntries, $now, $claimLocation) {
            $info = $this->effectiveAvailableQuota($voucher, $claimLocation, $now);
            if ($info['user_available'] <= 0) {
                return null;
            }

            $preview = !empty($cartEntries)
                ? $this->previewDiscount($voucher, $cartEntries, $info['effective_available'])
                : null;

            $source = $voucher->rule?->name ?: ($voucher->notes ?: 'Voucher Minuman Cafe');
            $unitLabel = $voucher->quota_unit === 'cup'
                ? $info['effective_available'] . ' Cup'
                : 'Rp ' . number_format($info['effective_available'], 0, ',', '.');

            return [
                'id' => $voucher->id,
                'source_label' => $source,
                'voucher_type' => $voucher->voucher_type,
                'quota_unit' => $voucher->quota_unit,
                'available_now' => $info['effective_available'],
                'user_available' => $info['user_available'],
                'pool_remaining' => $info['pool_remaining'],
                'pool_blocked_reason' => $info['pool_blocked_reason'],
                'can_claim' => $info['can_claim'],
                'available_label' => $unitLabel,
                'quota' => $info['quota'],
                'total_remaining' => $info['total_remaining'],
                'max_price_per_cup' => $voucher->max_price_per_cup,
                'allowed_menu_ids' => $voucher->allowed_menu_ids,
                'valid_until' => $voucher->valid_until ? $voucher->valid_until->format('d M Y') : '-',
                'company_name' => $voucher->transaction?->company_name ?: '-',
                'preview' => $preview,
            ];
        })->filter()->values();
    }

    /**
     * Proses klaim voucher minuman dari Admin Panel (otomatis settlement Rp 0, masuk antrean dapur & potong stok).
     */
    public function claimFromAdmin(array $data, User $actor): array
    {
        return DB::transaction(function () use ($data, $actor) {
            $now = now();

            // Lock location terlebih dahulu untuk mencegah race condition kuota terbuka bulanan
            $location = Location::withoutGlobalScopes()->lockForUpdate()->findOrFail($data['location_id']);
            if (!$location->is_active || !$location->is_cafe_enabled) {
                throw new Exception("Operasional cafe di cabang {$location->name} sedang nonaktif.");
            }
            $hasClaimCol = Schema::hasColumn('locations', 'cafe_voucher_claim_enabled');
            $claimEnabled = $hasClaimCol
                ? (bool) $location->cafe_voucher_claim_enabled
                : (stripos((string) $location->name, 'merr') !== false);
            if (!$claimEnabled) {
                $targetName = $this->voucherClaimLocation()?->name ?? 'Urban Office - Merr';
                throw new Exception("Klaim voucher minuman saat ini hanya diarahkan ke cabang {$targetName}.");
            }

            $voucher = UserCafeVoucher::with('user')
                ->where('id', $data['user_cafe_voucher_id'])
                ->where('user_id', $data['user_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $remaining = $this->effectiveAvailableQuota($voucher, $location, $now, true);
            if ($remaining['user_available'] <= 0) {
                throw new Exception('Kuota voucher minuman customer sudah habis atau kadaluarsa.');
            }
            if ($remaining['effective_available'] <= 0) {
                throw new Exception($remaining['pool_blocked_reason'] ?: 'Kuota promo terbuka bulan ini sudah habis.');
            }

            $cartEntries = [];
            $preparedLines = [];
            $menuSummary = [];
            $inventoryReady = $this->inventoryService->tablesReady();

            foreach ($data['items'] as $item) {
                $query = LunchOption::withoutGlobalScopes();
                if ($inventoryReady) {
                    $query->with('recipes.ingredient');
                }
                $menu = $query->findOrFail($item['id']);

                if ($menu->location_id !== null && (int) $menu->location_id !== (int) $location->id) {
                    throw new Exception("Menu '{$menu->name}' tidak tersedia di cabang {$location->name}.");
                }
                if (!$menu->is_available) {
                    throw new Exception("Menu '{$menu->name}' sedang dinonaktifkan.");
                }
                if (!$this->isMenuEligibleForVoucher($menu, $voucher)) {
                    throw new Exception("Menu '{$menu->name}' tidak termasuk dalam cakupan voucher ini.");
                }

                $qty = max(1, (int) $item['qty']);
                $unitPrice = max(0, (int) round((float) $menu->price));
                $cartEntries[] = ['menu' => $menu, 'qty' => $qty];
                $preparedLines[] = [
                    'lunch_option_id' => $menu->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $qty,
                ];
                $menuSummary[] = "{$qty}x {$menu->name}";
            }

            $preview = $this->previewDiscount($voucher, $cartEntries, $remaining['effective_available']);
            if ($preview['quota_used'] <= 0 || $preview['payable_amount'] > 0) {
                $isPoolCapped = $remaining['pool_remaining'] !== null && $remaining['pool_remaining'] < $remaining['user_available'];
                if ($voucher->quota_unit === 'cup') {
                    throw new Exception(
                        $isPoolCapped
                            ? "Maksimal {$remaining['effective_available']} cup yang bisa diklaim karena dibatasi sisa kuota terbuka bulan ini di {$location->name}."
                            : "Jumlah gelas melebihi sisa kuota voucher ({$remaining['effective_available']} cup)."
                    );
                }
                throw new Exception(
                    $isPoolCapped
                        ? 'Total minuman melebihi sisa kuota promo terbuka bulan ini (tersisa Rp ' . number_format($remaining['effective_available'], 0, ',', '.') . ').'
                        : 'Total harga minuman melebihi sisa saldo voucher (Rp ' . number_format($remaining['effective_available'], 0, ',', '.') . ').'
                );
            }

            // Validasi stok bahan baku resep di cabang dengan row lock
            $this->inventoryService->validateCartStock($cartEntries, (int) $location->id, true);

            $customer = $voucher->user;
            $roomId = null;
            $parentId = null;
            $modType = null;
            $deliveryPrefix = '[Klaim Voucher Admin - Ambil di Barista] ';

            if (($data['delivery_type'] ?? 'dine_in') === 'room_delivery' && !empty($data['booking_id'])) {
                $parentBooking = Transaction::where('id', $data['booking_id'])
                    ->where('user_id', $customer->id)
                    ->where('location_id', $location->id)
                    ->whereNull('parent_id')
                    ->where('status', 'settlement')
                    ->whereDate('booking_date', Carbon::today()->toDateString())
                    ->with('room')
                    ->first();

                if (!$parentBooking) {
                    throw new Exception('Reservasi aktif hari ini di cabang ini tidak ditemukan untuk antar ke ruangan.');
                }

                $roomId = $parentBooking->room_id;
                $parentId = $parentBooking->id;
                $modType = 'cafe_addon';
                $roomLabel = $parentBooking->room?->room_number ? 'Ruang ' . $parentBooking->room->room_number : $parentBooking->room_type;
                $deliveryPrefix = "[Klaim Voucher Admin - Antar ke {$roomLabel}] ";
            }

            $orderId = 'CAFE-VCR-' . date('YmdHis') . '-' . strtoupper(Str::random(4));
            $notes = trim($deliveryPrefix . ($data['notes'] ?? ''));

            $transaction = Transaction::create([
                'user_id' => $customer->id,
                'city_id' => $location->city_id,
                'location_id' => $location->id,
                'room_id' => $roomId,
                'city' => $location->city?->name ?? 'Surabaya',
                'room_type' => 'Cafe Order',
                'paket' => 'cafe',
                'nama_lengkap' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->telephone ?? $customer->phone ?? '-',
                'order_id' => $orderId,
                'lunch_total' => $preview['cart_total'],
                'bonus_discount' => $preview['discount_amount'],
                'gross_amount' => 0,
                'payment_type' => 'cafe_voucher',
                'parent_id' => $parentId,
                'modification_type' => $modType,
                'additional_notes' => $notes,
                'notes' => $notes,
                'status' => 'settlement',
                'cafe_kitchen_status' => 'processing',
                'transaction_time' => $now,
                'is_read' => false,
                'created_by' => $actor->id,
            ]);

            foreach ($preparedLines as $line) {
                $transaction->lunches()->create($line);
            }

            $claim = CafeVoucherClaim::create([
                'user_cafe_voucher_id' => $voucher->id,
                'cafe_transaction_id' => $transaction->id,
                'location_id' => $location->id,
                'admin_id' => $actor->id,
                'claim_channel' => 'admin',
                'quota_unit' => $voucher->quota_unit,
                'quota_used' => $preview['quota_used'],
                'discount_amount' => $preview['discount_amount'],
                'claim_date' => $now->toDateString(),
                'status' => 'confirmed',
                'notes' => implode(', ', $menuSummary) . (!empty($data['notes']) ? ' | ' . $data['notes'] : ''),
            ]);

            $this->applyConfirmedQuotaUsage($voucher, $preview['quota_used'], $now);

            // Potong stok bahan baku cabang secara langsung & idempoten
            $this->inventoryService->deductForSettledOrder($transaction);

            return [
                'claim' => $claim->fresh(['userVoucher.user', 'cafeTransaction', 'location']),
                'transaction' => $transaction->fresh(),
            ];
        });
    }

    /**
     * Terapkan pemotongan kuota voucher yang sudah confirmed + sync status fully_used.
     */
    public function applyConfirmedQuotaUsage(UserCafeVoucher $voucher, int $quotaUsed, ?Carbon $now = null): void
    {
        $now = $now ?: now();
        $voucher->quota_used = (int) $voucher->quota_used + $quotaUsed;

        if ($voucher->voucher_type === 'monthly') {
            $voucher->last_claim_month = $now->month;
            $voucher->last_claim_year = $now->year;
            $voucher->months_activated = CafeVoucherClaim::where('user_cafe_voucher_id', $voucher->id)
                ->where('status', 'confirmed')
                ->pluck('claim_date')
                ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                ->unique()
                ->count();
        }

        if ((int) $voucher->quota_used >= (int) $voucher->quota_total) {
            $voucher->status = 'fully_used';
        }

        $voucher->save();
    }

    /**
     * Finalisasi klaim voucher customer berstatus pending ketika transaksi Midtrans settlement.
     */
    public function finalizePendingClaimsForTransaction(Transaction $transaction): void
    {
        if (!$this->tablesReady()) {
            return;
        }

        $pendingClaimIds = CafeVoucherClaim::where('cafe_transaction_id', $transaction->id)
            ->where('status', 'pending')
            ->pluck('id');

        foreach ($pendingClaimIds as $claimId) {
            try {
                DB::transaction(function () use ($claimId) {
                    // Kunci baris klaim terlebih dahulu (urutan lock konsisten: claim -> voucher)
                    $claim = CafeVoucherClaim::whereKey($claimId)
                        ->lockForUpdate()
                        ->first();

                    if (!$claim || $claim->status !== 'pending') {
                        return;
                    }

                    $voucher = UserCafeVoucher::where('id', $claim->user_cafe_voucher_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$voucher) {
                        $claim->update(['status' => 'canceled']);
                        return;
                    }

                    $remainingTotal = max(0, (int) $voucher->quota_total - (int) $voucher->quota_used);
                    $take = min((int) $claim->quota_used, $remainingTotal);
                    if ($take <= 0) {
                        $claim->update(['status' => 'canceled']);
                        return;
                    }

                    // Update status klaim ke 'confirmed' SEBELUM applyConfirmedQuotaUsage agar hitungan months_activated akurat
                    $claim->update([
                        'status' => 'confirmed',
                        'quota_used' => $take,
                    ]);

                    $this->applyConfirmedQuotaUsage($voucher, $take, now());
                });
            } catch (\Throwable $e) {
                Log::error('Gagal memfinalisasi klaim voucher minuman customer.', [
                    'claim_id' => $claimId,
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Lepas klaim pending jika transaksi Midtrans batal / expired / gagal.
     */
    public function releasePendingClaimsForTransaction(Transaction $transaction): void
    {
        if (!$this->tablesReady()) {
            return;
        }

        CafeVoucherClaim::where('cafe_transaction_id', $transaction->id)
            ->where('status', 'pending')
            ->update(['status' => 'canceled']);
    }

    /**
     * Batalkan klaim voucher yang belum selesai dibuat di dapur & kembalikan kuota + stok bahan.
     */
    public function cancelClaim(int $claimId, User $actor, ?string $reason = null): CafeVoucherClaim
    {
        return DB::transaction(function () use ($claimId, $actor, $reason) {
            $claim = CafeVoucherClaim::with(['userVoucher', 'cafeTransaction'])
                ->lockForUpdate()
                ->findOrFail($claimId);

            if ($claim->status === 'canceled') {
                throw new Exception('Klaim voucher ini sudah dibatalkan sebelumnya.');
            }

            $tx = $claim->cafe_transaction_id
                ? Transaction::withoutGlobalScopes()->whereKey($claim->cafe_transaction_id)->lockForUpdate()->first()
                : null;
            if ($tx && $tx->cafe_kitchen_status === 'completed') {
                throw new Exception('Pesanan minuman sudah selesai dibuat/diantar sehingga klaim tidak dapat dibatalkan.');
            }
            if ($tx && $tx->status === 'settlement' && (int) $tx->gross_amount > 0) {
                throw new Exception('Pesanan cafe yang sudah dibayar via pembayaran berbayar (Midtrans) tidak dapat dibatalkan langsung dari menu klaim voucher. Proses refund terlebih dahulu melalui Finance.');
            }

            $wasConfirmed = $claim->status === 'confirmed';
            $voucher = UserCafeVoucher::where('id', $claim->user_cafe_voucher_id)
                ->lockForUpdate()
                ->first();

            $claim->status = 'canceled';
            if ($reason) {
                $claim->notes = trim(($claim->notes ? $claim->notes . ' | ' : '') . 'Dibatalkan: ' . $reason);
            }
            $claim->save();

            if ($voucher && $wasConfirmed) {
                $voucher->quota_used = max(0, (int) $voucher->quota_used - (int) $claim->quota_used);
                $isExpired = $voucher->valid_until && $voucher->valid_until->lt(now()->startOfDay());
                if (!$isExpired && $voucher->quota_used < $voucher->quota_total) {
                    $voucher->status = 'active';
                }
                if ($voucher->voucher_type === 'monthly') {
                    $voucher->months_activated = CafeVoucherClaim::where('user_cafe_voucher_id', $voucher->id)
                        ->where('status', 'confirmed')
                        ->pluck('claim_date')
                        ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                        ->unique()
                        ->count();
                }
                $voucher->save();
            }

            if ($tx) {
                $tx->status = 'cancel';
                $tx->saveQuietly();
                $tx->invoice?->update(['status' => 'cancel']);

                $this->inventoryService->restoreForCanceledOrder($tx, $actor->id);
            }

            return $claim->fresh(['userVoucher.user', 'cafeTransaction', 'location']);
        });
    }
}
