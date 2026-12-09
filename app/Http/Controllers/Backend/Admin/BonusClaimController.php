<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\UserBonus;
use App\Models\Transaction;
use App\Models\Room;
use App\Models\User;
use App\Models\BonusClaim;
use App\Models\Scopes\LocationScope;
use App\Services\BonusClaimService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class BonusClaimController extends Controller
{
    use ScopesByLocation;

    protected $bonusClaimService;

    public function __construct(BonusClaimService $bonusClaimService)
    {
        $this->bonusClaimService = $bonusClaimService;
    }

    /**
     * Batasi query UserBonus ke lokasi admin login (lewat transaksi asal bonus).
     * - Bypass (finance / superadmin sementara): tanpa filter.
     * - Admin biasa: hanya bonus yang transaksi asalnya di lokasinya.
     *   (Bonus manual tanpa transaksi tidak terlihat admin biasa — fail-closed.)
     */
    protected function scopeUserBonusByLocation($query)
    {
        if ($this->canBypassLocation()) {
            return $query;
        }

        $locationId = optional(Auth::user())->location_id;

        if (is_null($locationId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('transaction', function ($q) use ($locationId) {
            $q->withoutGlobalScope(LocationScope::class)
              ->where('location_id', $locationId);
        });
    }

    /**
     * Hitung sisa jam yang relevan untuk sebuah bonus, sesuai tipenya.
     * - monthly : sisa JAM BULAN INI (kuota - terpakai bulan ini)
     * - one_time: sisa TOTAL (total - terpakai)
     */
    protected function bonusRemaining(UserBonus $bonus, Carbon $now): array
    {
        $usedThisMonth = BonusClaim::where('user_bonus_id', $bonus->id)
            ->whereYear('claim_date', $now->year)
            ->whereMonth('claim_date', $now->month)
            ->sum('hours_used');

        $monthsUsed = BonusClaim::where('user_bonus_id', $bonus->id)
            ->distinct()
            ->count(DB::raw('CONCAT(YEAR(claim_date), "-", MONTH(claim_date))'));

        if ($bonus->bonus_type === 'monthly') {
            $quota     = $bonus->monthly_quota_hours ?: 4;
            $maxMonths = $bonus->duration_months ?: 12;

            return [
                'is_monthly'      => true,
                'remaining'       => max(0, $quota - $usedThisMonth),   // sisa bulan ini
                'quota'           => $quota,
                'used_this_month' => (int) $usedThisMonth,
                'months_used'     => (int) $monthsUsed,
                'months_remaining'=> max(0, $maxMonths - $monthsUsed),
                'total_remaining' => $bonus->bonus_hours_total - $bonus->bonus_hours_used,
                'can_claim'       => $usedThisMonth < $quota && $monthsUsed < $maxMonths,
            ];
        }

        $totalRemaining = $bonus->bonus_hours_total - $bonus->bonus_hours_used;

        return [
            'is_monthly'      => false,
            'remaining'       => max(0, $totalRemaining),
            'quota'           => $bonus->bonus_hours_total,
            'used_this_month' => (int) $usedThisMonth,
            'months_used'     => (int) $monthsUsed,
            'months_remaining'=> null,
            'total_remaining' => $totalRemaining,
            'can_claim'       => $totalRemaining > 0,
        ];
    }

    /**
     * GET /admin/bonus/customers/{user_id}
     * Lihat bonus customer untuk keperluan klaim (scoped lokasi).
     */
    public function customerBonuses($userId)
    {
        $now = now();

        $query = UserBonus::where('user_id', $userId)
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->whereRaw('bonus_hours_total > bonus_hours_used');

        $bonuses = $this->scopeUserBonusByLocation($query)
            ->get()
            ->map(function (UserBonus $bonus) use ($now) {
                $info = $this->bonusRemaining($bonus, $now);

                return [
                    'id'             => $bonus->id,
                    'bonus_type'     => $bonus->bonus_type,
                    'remaining_hours'=> $info['remaining'],        // sesuai tipe (bulan ini / total)
                    'total_hours'    => $bonus->bonus_hours_total,
                    'used_hours'     => $bonus->bonus_hours_used,
                    'total_remaining'=> $info['total_remaining'],
                    'quota'          => $info['quota'],
                    'can_claim'      => $info['can_claim'],
                    'valid_until'    => $bonus->valid_until->format('d M Y'),
                    'notes'          => $bonus->notes,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $bonuses->values(),
        ]);
    }

    /**
     * GET /admin/bonus/rooms/available
     * List room tersedia berdasarkan tanggal & jam (scoped lokasi).
     */
    public function availableRooms(Request $request)
    {
        $request->validate([
            'booking_date' => 'required|date',
            'start_time'   => 'required',
            'duration'     => 'required|integer|min:1',
        ]);

        // Room di-scope ke lokasi admin. Bypass boleh menentukan location_id manual.
        $locationId = $this->canBypassLocation()
            ? ($request->location_id ?? optional(Auth::user())->location_id)
            : optional(Auth::user())->location_id;

        $roomsQuery = Room::where('status', 'available');
        if ($locationId) {
            $roomsQuery->where('location_id', $locationId);
        } elseif (!$this->canBypassLocation()) {
            // Admin tanpa lokasi tidak boleh melihat apa pun.
            return response()->json(['success' => true, 'data' => []]);
        }

        // Hanya ruang meeting: bertipe 'Meeting Room' ATAU tanpa tipe (ruang serba-guna
        // yang muncul di Private Office sekaligus Meeting Room). Private Office / Sharing
        // Room yang bertipe eksplisit dikecualikan.
        $meetingTypeId = \App\Models\RoomType::where('name', 'Meeting Room')->value('id') ?? 2;
        $roomsQuery->where(function ($q) use ($meetingTypeId) {
            $q->where('room_type_id', $meetingTypeId)
              ->orWhereNull('room_type_id');
        });

        $availableRooms = $roomsQuery->get()->filter(function ($room) use ($request) {
            return !Transaction::hasBookingConflict(
                $room->id,
                $request->booking_date,
                $request->start_time,
                $request->duration
            );
        });

        return response()->json([
            'success' => true,
            'data'    => $availableRooms->values(),
        ]);
    }

    /**
     * POST /admin/bonus/claim
     * Proses klaim bonus & generate transaction (scoped lokasi).
     */
    public function claim(Request $request)
    {
        $validated = $request->validate([
            'user_id'       => 'required|exists:users,id',
            'user_bonus_id' => 'required|exists:user_bonuses,id',
            'room_id'       => 'required|exists:rooms,id',
            'booking_date'  => 'required|date',
            'start_time'    => 'required',
            'duration'      => 'required|integer|min:1',
            'jumlah_orang'  => 'nullable|integer|min:1',
            'notes'         => 'nullable|string',
        ]);

        // Pastikan room berada di lokasi admin (cegah klaim lintas cabang via tebak ID).
        $room = Room::findOrFail($validated['room_id']);
        $this->authorizeLocationId($room->location_id);

        try {
            $claim = $this->bonusClaimService->claimBonus($validated, Auth::id());

            return response()->json([
                'success' => true,
                'message' => 'Bonus claimed successfully, meeting transaction created',
                'data'    => $claim,
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * GET /admin/bonus/claims
     * Riwayat klaim bonus (scoped lokasi lewat transaksi meeting).
     */
    public function index()
    {
        $query = BonusClaim::with(['userBonus.user', 'meetingTransaction.room', 'admin'])
            ->orderBy('created_at', 'desc');

        if (!$this->canBypassLocation()) {
            $locationId = optional(Auth::user())->location_id;
            if (is_null($locationId)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('meetingTransaction', function ($q) use ($locationId) {
                    $q->withoutGlobalScope(LocationScope::class)
                      ->where('location_id', $locationId);
                });
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $query->paginate(15),
        ]);
    }

    /**
     * POST /admin/bonus/claims/{id}/cancel
     * Batalkan klaim (soft cancel) — scoped lokasi.
     */
    public function cancel($id)
    {
        $claim = BonusClaim::with(['userBonus', 'meetingTransaction'])->findOrFail($id);

        // Cegah admin membatalkan klaim lokasi lain.
        $claimLocationId = optional($claim->meetingTransaction)->location_id;
        $this->authorizeLocationId($claimLocationId);

        DB::transaction(function () use ($claim) {
            $claim->update(['status' => 'canceled']);

            $userBonus = $claim->userBonus;
            $userBonus->bonus_hours_used -= $claim->hours_used;
            if ($userBonus->bonus_hours_used < 0) {
                $userBonus->bonus_hours_used = 0;
            }
            $userBonus->status = 'active';
            $userBonus->save();

            Transaction::where('id', $claim->meeting_transaction_id)
                ->update(['status' => 'canceled']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Claim cancelled successfully',
        ]);
    }

    /**
     * Base query bonus aktif (masih ada sisa total) yang sudah di-scope lokasi,
     * beserta relasi untuk nama/perusahaan/paket.
     */
    protected function activeBonusQuery(Carbon $now)
    {
        $query = UserBonus::query()
            ->with(['user', 'transaction.serviceCategory'])
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $now->toDateString())
            ->whereRaw('bonus_hours_total > bonus_hours_used');

        return $this->scopeUserBonusByLocation($query);
    }

    /**
     * Susun 1 baris data bonus (dipakai picker & monitoring) — termasuk
     * perusahaan & paket dari transaksi asal.
     */
    protected function mapBonusRow(UserBonus $bonus, Carbon $now): array
    {
        $info    = $this->bonusRemaining($bonus, $now);
        $company = optional($bonus->transaction)->company_name;
        $package = ($bonus->transaction && $bonus->transaction->service_category_id)
            ? optional($bonus->transaction->serviceCategory)->name
            : null;

        return [
            'user_id'          => $bonus->user_id,
            'bonus_id'         => $bonus->id,
            'name'             => optional($bonus->user)->name,
            'email'            => optional($bonus->user)->email,
            'phone'            => optional($bonus->user)->telephone ?? optional($bonus->user)->phone ?? '-',
            'company_name'     => $company ?: '-',
            'package'          => $package ?: '-',
            'bonus_type'       => $bonus->bonus_type,
            'remaining_hours'  => $info['remaining'],
            'quota'            => $info['quota'],
            'used_this_month'  => $info['used_this_month'],
            'months_used'      => $info['months_used'],
            'months_remaining' => $info['months_remaining'],
            'total_remaining'  => $info['total_remaining'],
            'can_claim'        => $info['can_claim'],
            'is_monthly'       => $info['is_monthly'],
            'month_name'       => $now->format('F Y'),
            'valid_until'      => Carbon::parse($bonus->valid_until)->format('d M Y'),
        ];
    }

    /**
     * GET /admin/bonus/customers-with-active-bonus
     * Daftar bonus aktif (untuk combobox pemilih claim) — semua, scoped lokasi.
     */
    public function customersWithActiveBonus()
    {
        $now = now();

        $data = $this->activeBonusQuery($now)->get()
            ->map(fn ($b) => $this->mapBonusRow($b, $now))
            ->filter(fn ($r) => !($r['is_monthly'] && $r['months_remaining'] <= 0))
            ->sortByDesc('remaining_hours')
            ->values();

        return response()->json([
            'success'        => true,
            'data'           => $data,
            'count'          => $data->count(),
            'current_period' => [
                'month'      => $now->month,
                'year'       => $now->year,
                'month_name' => $now->format('F Y'),
            ],
        ]);
    }

    /**
     * GET /admin/bonus/monitoring
     * Monitoring bonus per-bonus (per perusahaan) dengan filter & pagination.
     */
    public function monitoring(Request $request)
    {
        $now   = now();
        $query = $this->activeBonusQuery($now);

        // Filter: cari nama customer / nama perusahaan
        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('transaction', function ($t) use ($search) {
                      $t->withoutGlobalScope(LocationScope::class)
                        ->where('company_name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter: paket (service_category_id)
        if ($package = $request->get('package')) {
            $query->whereHas('transaction', function ($t) use ($package) {
                $t->withoutGlobalScope(LocationScope::class)
                  ->where('service_category_id', $package);
            });
        }

        // Filter: tipe bonus
        if (in_array($request->get('type'), ['monthly', 'one_time'], true)) {
            $query->where('bonus_type', $request->get('type'));
        }

        // Filter: status (subquery korelasi → aman untuk pagination)
        $usedThisMonthSql = '(SELECT COALESCE(SUM(hours_used),0) FROM bonus_claims bc
            WHERE bc.user_bonus_id = user_bonuses.id
              AND YEAR(bc.claim_date) = ? AND MONTH(bc.claim_date) = ?)';

        switch ($request->get('status')) {
            case 'expiring':
                $query->whereDate('valid_until', '<=', $now->copy()->addDays(30)->toDateString());
                break;
            case 'can_claim':
                $query->where('bonus_type', 'monthly')
                    ->whereRaw("{$usedThisMonthSql} < user_bonuses.monthly_quota_hours", [$now->year, $now->month]);
                break;
            case 'exhausted_month':
                $query->where('bonus_type', 'monthly')
                    ->whereRaw("{$usedThisMonthSql} >= user_bonuses.monthly_quota_hours", [$now->year, $now->month]);
                break;
        }

        $paginator = $query->orderByDesc('valid_until')->paginate(15)->withQueryString();
        $paginator->getCollection()->transform(fn ($b) => $this->mapBonusRow($b, $now));

        return response()->json([
            'success'        => true,
            'data'           => $paginator->items(),
            'meta'           => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
            'current_period' => ['month_name' => $now->format('F Y')],
        ]);
    }

    /**
     * GET /admin/bonus/bonuses/{id}/detail
     * Rincian pemakaian per bulan (maks 12 bulan) untuk satu bonus.
     */
    public function bonusMonthlyDetail($id)
    {
        $now   = now();
        $bonus = UserBonus::with('transaction')->findOrFail($id);

        // Guard lokasi (bonus tanpa transaksi hanya untuk user bypass).
        $this->authorizeLocationId(optional($bonus->transaction)->location_id);

        $quota      = $bonus->monthly_quota_hours ?: 4;
        $validUntil = Carbon::parse($bonus->valid_until);
        $months     = [];

        for ($i = 0; $i < 12; $i++) {
            $target = $now->copy()->addMonths($i);
            if ($validUntil->lt($target->copy()->startOfMonth())) {
                break;
            }

            $used = BonusClaim::where('user_bonus_id', $bonus->id)
                ->whereYear('claim_date', $target->year)
                ->whereMonth('claim_date', $target->month)
                ->sum('hours_used');

            $months[] = [
                'month_name' => $target->format('F Y'),
                'is_current' => $i === 0,
                'quota'      => $quota,
                'used'       => (int) $used,
                'remaining'  => max(0, $quota - $used),
            ];
        }

        return response()->json([
            'success'     => true,
            'bonus_type'  => $bonus->bonus_type,
            'data'        => $months,
        ]);
    }
}
