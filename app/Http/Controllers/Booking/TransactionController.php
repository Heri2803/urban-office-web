<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Transaction;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Midtrans\Notification;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Room;
use App\Models\LunchOption;
use App\Models\Location;
use App\Services\PromoService;
use App\Traits\RoomAvailabilityTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;


class TransactionController extends Controller
{
    use RoomAvailabilityTrait;

    public function __construct()
    {
        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        if (Config::$serverKey === '') {
            Log::critical('Midtrans is unavailable because its server key is not configured.');
        }
    }

    private function requireMidtransServerKey(): string
    {
        $key = (string) config('midtrans.server_key');
        abort_if(strlen($key) < 16, 503, 'Payment gateway is not configured.');

        return $key;
    }

    private function safePaymentLogContext(Request $request): array
    {
        return array_filter([
            'order_id' => $request->input('order_id', $request->query('order_id')),
            'transaction_status' => $request->input('transaction_status'),
            'status_code' => $request->input('status_code'),
            'payment_type' => $request->input('payment_type'),
        ], static fn ($value) => $value !== null && $value !== '');
    }

    private function calculateAmount(string $roomType, array $params): int
    {
        $amount = 0;

        try {
            switch ($roomType) {
                case 'Virtual Office':
                    if (isset($params['paket'])) {
                        if ($params['paket'] === 'monthly') {
                            $amount = ($params['bulan'] ?? 1) * 1000000; // contoh: 1 jt / bulan
                        } elseif ($params['paket'] === 'yearly') {
                            $amount = ($params['tahun'] ?? 1) * 10000000; // contoh: 10 jt / tahun
                        }
                    }
                    break;

                case 'Event Space':
                    $amount = ($params['jumlah_orang'] ?? 0) * 100000; // contoh: 100rb / orang
                    break;

                case 'Meeting Room':
                    $amount = ($params['jumlah_orang'] ?? 0) * ($params['jam'] ?? 1) * 50000; // contoh: 50rb / orang per jam
                    break;

                case 'Coworking Space':
                    $amount = ($params['jumlah_orang'] ?? 0) * 75000; // contoh: 75rb / orang
                    break;

                default:
                    throw new Exception('Invalid room type: ' . $roomType);
            }

            // Minimum amount validation
            if ($amount <= 0) {
                throw new Exception('Invalid amount calculated: ' . $amount);
            }

        } catch (Exception $e) {
            Log::error('Amount calculation error: ' . $e->getMessage(), $params);
            throw $e;
        }

        return $amount;
    }

    /**
     * ✅ Cek konflik booking ruangan pakai interval overlap penuh.
     * Menghitung rentang booking BARU (start–end) dan membandingkannya
     * dengan setiap booking aktif (pending/settlement) via Trait bersama.
     */
    private function findRoomBookingConflict($roomId, $bookingDate, $startTime, string $paket, array $duration, $excludeTransactionId = null)
    {
        $tz = 'Asia/Jakarta';

        try {
            $newStart = Carbon::parse($bookingDate . ' ' . $startTime, $tz);
        } catch (\Exception $e) {
            return null; // parsing gagal → jangan blokir keliru
        }

        // Rentang booking BARU (via Trait)
        $newEnd = $this->calcBookingEnd($paket, $duration, $newStart);

        if (config('private_office.enabled')) {
            $allocation = DB::table('po_room_allocations')->where('room_id', $roomId)->whereNull('released_at')
                ->where('start_date', '<=', $newEnd->copy()->subSecond()->toDateString())->where('end_date', '>=', $newStart->toDateString())->first();
            if ($allocation) { return \App\Models\Contract::find($allocation->contract_id)?->transaction; }
        }

        // ✅ Transaksi yang memblokir: settlement (lunas) + pending yang MASIH aktif
        // (sesi pembayaran belum kedaluwarsa, lihat scopeBlockingAvailability).
        // Pending kedaluwarsa (checkout terbengkalai / webhook expire belum sampai,
        // mis. di lokal) tidak lagi memblokir ruangan.
        $transactions = Transaction::where('room_id', $roomId)
            ->blockingAvailability(Carbon::now($tz))
            ->when($excludeTransactionId, fn($q) => $q->where('id', '!=', $excludeTransactionId))
            ->lockForUpdate()
            ->get();

        foreach ($transactions as $txn) {
            // Lewati data rusak (tanpa booking_date / start_time / paket)
            if (empty($txn->booking_date) || empty($txn->start_time) || empty($txn->paket)) {
                continue;
            }

            $existingDate = $txn->booking_date instanceof Carbon
                ? $txn->booking_date->format('Y-m-d')
                : $txn->booking_date;

            $existingStart = Carbon::parse($existingDate . ' ' . $txn->start_time, $tz);
            $existingEnd   = $this->calcBookingEnd($txn->paket, [
                'jam'    => $txn->jam,
                'hari'   => $txn->hari,
                'minggu' => $txn->minggu,
                'bulan'  => $txn->bulan,
                'tahun'  => $txn->tahun,
            ], $existingStart);

            // Interval overlap penuh (via Trait)
            if ($this->bookingsOverlap($newStart, $newEnd, $existingStart, $existingEnd)) {
                return $txn;
            }
        }

        return null;
    }


// function kirim data baru ke tabel transaction
public function store(Request $request)
{
    if ($request->input('room_type') === 'Private Office' && in_array($request->input('paket'), ['monthly', 'yearly'], true) && config('private_office.enabled')) {
        $request->merge(['is_customer_flow' => true]);
        return app(\App\Http\Controllers\PrivateOfficeLeaseController::class)->store($request);
    }
    DB::beginTransaction();

    try {
        Log::info('Booking request received', [
            'user_id' => $request->user()?->id,
            'room_id' => $request->input('room_id'),
            'room_type' => $request->input('room_type'),
            'location_id' => $request->input('location_id'),
        ]);

        // ✅ VALIDASI INPUT
        $validated = $request->validate([
            'city_id'       => 'required|exists:citys,id',
            'location_id'   => 'required|exists:locations,id',
            'room_id'       => 'nullable|exists:rooms,id',
            'room_type'     => 'required|string|in:Virtual Office,Event Space,Meeting Room,Coworking Space,Private Office,Sharing Room',

            'nama_lengkap'  => 'required|string|max:255',
            'email'         => 'required|email|max:255',
            'phone'         => 'nullable|string|max:20',

            'booking_date'  => 'nullable|date|after_or_equal:today',
            'start_time'    => 'nullable|date_format:H:i',
            'jumlah_orang'  => 'nullable|integer|min:1|max:1000',

            'paket'   => 'required|string|in:hourly,daily,weekly,monthly,yearly',
            'jam'     => 'nullable|integer|min:1|max:24',
            'hari'    => 'nullable|integer|min:1|max:31',
            'minggu'  => 'nullable|integer|min:1|max:52',
            'bulan'   => 'nullable|integer|min:1|max:12',
            'tahun'   => 'nullable|integer|min:1|max:5',

            'service_category_id' => 'nullable|exists:service_categories,id',
            'status_pkp'    => 'nullable|in:Non PKP,PKP',
            'coffee_break'  => 'nullable|string|max:255',
            'company_name'  => 'nullable|string|max:255',
            'entity_type'   => 'nullable|string|max:50',
            'business_field' => 'nullable|string|max:255',
            'representative_position' => 'nullable|string|max:100',
            'contract_date' => 'nullable|date',
            'notes'         => 'nullable|string',
            'nik'           => 'nullable|string|max:255',
            'identity_type' => 'nullable|in:ktp,sim,passport',
            'npwp'          => 'nullable|string|max:50',

            'subtotal'      => 'required|numeric|min:0',
            'admin_fee'     => 'required|numeric|min:0',
            'deposit'       => 'required|numeric|min:0',
            'total_amount'  => 'required|numeric|min:0',

            'lunches' => 'nullable|array',
            'lunches.*.lunch_option_id' => 'required_with:lunches|exists:lunch_options,id',
            'lunches.*.quantity' => 'required_with:lunches|integer|min:1',
            'lunch_total' => 'nullable|numeric|min:0',
            'promo_code'    => 'nullable|string',
            'discount_amount'=> 'nullable|numeric|min:0',
            'bonus_id'      => 'nullable|integer',

        ]);

        $userId = Auth::id();
        // ✅ Paksa email = email akun untuk user login (abaikan input client yang bisa dimanipulasi)
        $emailFinal = auth()->check() ? auth()->user()->email : ($validated['email'] ?? '');
        $amount = (int) round($validated['total_amount']);
        $orderId = 'ORDER-' . strtoupper(Str::random(10)) . '-' . time();

        // ambil data locations
        $location = Location::withoutGlobalScopes()->find($validated['location_id']);
        $locationName = $location ? $location->name : 'Unknown Location';

        if ($location && !$location->is_active) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => "Cabang {$locationName} saat ini sedang tidak beroperasi."
            ], 422);
        }

        // ✅ VALIDASI KETERSEDIAAN LAYANAN DI CABANG
        $roomTypeRecord = DB::table('room_types')->where('name', $validated['room_type'])->first();
        if ($roomTypeRecord) {
            $isServiceActive = DB::table('location_room_type')
                ->where('location_id', $validated['location_id'])
                ->where('room_type_id', $roomTypeRecord->id)
                ->value('is_active');

            if ($isServiceActive === 0 || $isServiceActive === false) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Layanan {$validated['room_type']} saat ini sedang tidak tersedia di cabang {$locationName}."
                ], 422);
            }
        }

        // ✅ NORMALISASI DURASI
        $duration = [
            'jam'    => null, 'hari' => null, 'minggu' => null, 'bulan' => null, 'tahun' => null,
        ];

        switch ($validated['paket']) {
            case 'hourly':  $duration['jam']    = $validated['jam'] ?? null; break;
            case 'daily':   $duration['hari']   = $validated['hari'] ?? null; break;
            case 'weekly':  $duration['minggu'] = $validated['minggu'] ?? null; break;
            case 'monthly': $duration['bulan']  = $validated['bulan'] ?? null; break;
            case 'yearly':  $duration['tahun']  = $validated['tahun'] ?? null; break;
        }

        $durationValue = $duration['jam'] ?? $duration['hari'] ?? $duration['minggu'] ?? $duration['bulan'] ?? $duration['tahun'];
        if (empty($durationValue)) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Durasi pemesanan tidak valid'], 422);
        }

        // Virtual Office hanya dijual minimal 1 tahun. Harga selalu dihitung ulang
        // dari paket VO di database; nilai subtotal/deposit dari browser tidak dipercaya.
        if ($validated['room_type'] === 'Virtual Office') {
            if ($validated['paket'] !== 'yearly' || (int) ($duration['tahun'] ?? 0) < 1) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Durasi minimum Virtual Office adalah 1 tahun.',
                    'errors'  => ['tahun' => ['Durasi minimum Virtual Office adalah 1 tahun.']],
                ], 422);
            }

            if (empty($validated['service_category_id'])) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Paket Virtual Office wajib dipilih.',
                ], 422);
            }

            $locationId = $validated['location_id'] ?? null;

            $voPrice = \App\Models\ServicePrice::withoutGlobalScopes()
                ->where('room_type_id', 5)
                ->where('service_category_id', $validated['service_category_id'])
                ->when($locationId, fn($q) => $q->where('location_id', $locationId))
                ->where('request_status', 'active')
                ->first();

            if (!$voPrice || (float) $voPrice->base_price <= 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Harga paket Virtual Office tidak tersedia di lokasi ini.',
                ], 422);
            }

            $years = max(1, (int) ($duration['tahun'] ?? 1));
            if ($voPrice->duration_type === 'year') {
                $validated['subtotal'] = (int) round((float) $voPrice->base_price * $years);
            } else {
                $voPricing = app(\App\Services\VirtualOfficePricingService::class);
                $totalMonths = $voPricing->durationInMonths('year', $years);
                $validated['subtotal'] = $voPricing->calculateSubtotal((float) $voPrice->base_price, $totalMonths);
            }
            $validated['deposit']  = (int) round((float) ($voPrice->deposit ?? 0));
            $amount = $validated['subtotal'] + $validated['deposit'];
        }

        $room = !empty($validated['room_id']) ? Room::find($validated['room_id']) : null;

        // ✅ CEGAH TRANSAKSI GANDA: bila user sudah punya pending AKTIF untuk booking
        // yang sama (room/tanggal/jam/paket), jangan buat transaksi baru — kembalikan
        // token lama agar user melanjutkan pembayaran yang sama. Pending kedaluwarsa
        // diabaikan (scopePendingActive) sehingga user tidak terjebak link mati.
        $existingPendingQuery = Transaction::where('user_id', $userId)
            ->pendingActive()
            ->where('room_type', $validated['room_type'])
            ->where('paket', $validated['paket'])
            ->when(
                !empty($validated['service_category_id']),
                fn($q) => $q->where('service_category_id', $validated['service_category_id']),
                fn($q) => $q->whereNull('service_category_id')
            )
            ->when(
                !empty($validated['room_id']),
                fn($q) => $q->where('room_id', $validated['room_id']),
                fn($q) => $q->whereNull('room_id')
            )
            ->when(
                !empty($validated['booking_date']),
                fn($q) => $q->whereDate('booking_date', $validated['booking_date']),
                fn($q) => $q->whereNull('booking_date')
            )
            ->when(
                !empty($validated['start_time']),
                fn($q) => $q->where('start_time', $validated['start_time']),
                fn($q) => $q->whereNull('start_time')
            )
            ->when(
                !empty($validated['location_id']),
                fn($q) => $q->where('location_id', $validated['location_id']),
                fn($q) => $q->whereNull('location_id')
            )
            ->whereNotNull('snap_token');

        // Jangan reuse token untuk paket/durasi berbeda. Ini penting untuk VO
        // karena room_id memang null dan harga hanya ditentukan tier + durasi.
        foreach ($duration as $column => $value) {
            $value === null
                ? $existingPendingQuery->whereNull($column)
                : $existingPendingQuery->where($column, $value);
        }

        $existingPending = $existingPendingQuery->latest('id')->first();

        if ($existingPending) {
            DB::rollBack();
            Log::info('♻️ Reuse pending transaction (cegah duplikat)', [
                'user_id'    => $userId,
                'txn_id'     => $existingPending->id,
                'order_id'   => $existingPending->order_id,
                'expired_at' => optional($existingPending->expired_at)->toDateTimeString(),
            ]);

            return response()->json([
                'success'      => true,
                'reused'       => true,
                'message'      => 'Anda masih memiliki pesanan yang belum dibayar untuk booking ini. '
                                . 'Silakan lanjutkan pembayaran.',
                'snap_token'   => $existingPending->snap_token,
                'redirect_url' => $existingPending->redirect_url,
                'order_id'     => $existingPending->order_id,
            ], 200);
        }

        // ✅ RE-VALIDASI KETERSEDIAAN RUANGAN (server-side) untuk cegah race condition / double booking.
        // Status bisa berubah antara form dimuat dan submit — cek ulang sebelum buat transaksi.
        if ($room && !empty($validated['booking_date']) && !empty($validated['start_time'])) {
            $conflict = $this->findRoomBookingConflict(
                $room->id,
                $validated['booking_date'],
                $validated['start_time'],
                $validated['paket'],
                $duration
            );

            if ($conflict) {
                DB::rollBack();
                Log::warning('🚫 Booking ditolak - ruangan sudah dipesan (race condition)', [
                    'room_id'         => $room->id,
                    'booking_date'    => $validated['booking_date'],
                    'start_time'      => $validated['start_time'],
                    'conflict_txn_id' => $conflict->id,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, ruangan ini baru saja dipesan untuk tanggal dan waktu tersebut. '
                               . 'Silakan pilih ruangan lain atau ubah tanggal/waktu.',
                    'errors'  => ['room_id' => ['Ruangan tidak tersedia pada waktu yang dipilih.']],
                ], 409);
            }
        }

        if ($room && !empty($room->room_number)) {
            $room_name = $validated['room_type'] . ' - Ruang ' . $room->room_number;
        } else {
            $room_name = $validated['room_type']; // ✅ Langsung pakai room_type tanpa prefix "Meeting Room"
        }

        // ✅ SIMPAN TRANSAKSI AWAL
        $transaction = Transaction::create([
            'user_id'      => $userId,
            'city_id'      => $validated['city_id'],
            'location_id'  => $validated['location_id'],
            'room_id'      => $validated['room_id'] ?? null,
            'room_type'    => $validated['room_type'],
            'jumlah_orang' => $validated['jumlah_orang'] ?? null,
            'booking_date' => $validated['booking_date'] ?? null,
            'start_time'   => $validated['start_time'] ?? null,

            'paket'        => $validated['paket'],
            'jam'          => $duration['jam'],
            'hari'         => $duration['hari'],
            'minggu'       => $duration['minggu'],
            'bulan'        => $duration['bulan'],
            'tahun'        => $duration['tahun'],

            'service_category_id' => $validated['service_category_id'] ?? null,
            'status_pkp'   => $validated['status_pkp'] ?? 'Non PKP',
            'nik'          => $validated['nik'] ?? null,
            'identity_type' => $validated['identity_type'] ?? 'ktp',
            'npwp'         => $validated['npwp'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'entity_type'  => $validated['entity_type'] ?? null,
            'business_field' => $validated['business_field'] ?? null,
            'representative_position' => filled($validated['representative_position'] ?? null) ? trim($validated['representative_position']) : null,
            'contract_date' => $validated['contract_date'] ?? null,
            'notes'        => $validated['notes'] ?? null,
            'coffee_break' => $validated['coffee_break'] ?? null,

            'phone'        => $validated['phone'] ?? null,
            'nama_lengkap' => $validated['nama_lengkap'],
            'email'        => $emailFinal,

            'deposit'      => (int) round($validated['deposit']),
            'gross_amount' => $amount,
            'lunch_total'  => 0,
            'promo_code'   => $validated['promo_code'] ?? null,
            'discount_amount' => 0,

            'order_id'     => $orderId,
            'payment_type' => null,
            'status'       => 'pending',
            'snap_token'   => null,
            'transaction_time' => now(),
            'expired_at'   => now()->addHours((int) config('midtrans.snap_expiry_hours', 24)),
            'is_read'      => false,
        ]);

        // ✅ Simpan telepon ke profil user jika belum ada (Google tak beri telepon),
        // supaya booking berikutnya auto-terisi.
        if (auth()->check() && !empty($validated['phone']) && empty(auth()->user()->telephone)) {
            auth()->user()->update(['telephone' => $validated['phone']]);
        }

        // ✅ PROCESS LUNCH ITEMS - GUNAKAN HARGA DARI DATABASE
        $calculatedLunchTotal = 0;
        if (!empty($validated['lunches']) && is_array($validated['lunches'])) {
            Log::info('Processing lunch items', ['count' => count($validated['lunches'])]);

            foreach ($validated['lunches'] as $index => $lunchData) {
                $lunchOption = LunchOption::find($lunchData['lunch_option_id']);
                if (!$lunchOption) {
                    throw new \Exception("Lunch option ID {$lunchData['lunch_option_id']} tidak ditemukan");
                }
                if (!$lunchOption->is_available) {
                    throw new \Exception("Lunch option '{$lunchOption->name}' sedang tidak tersedia");
                }

                // ✅ GUNAKAN HARGA DARI DATABASE, BUKAN DARI CLIENT
                $qty = (int) ($lunchData['quantity'] ?? 1);
                $unitPrice = (int) round($lunchOption->price); // HARGA DARI DB

                $lunchItem = $transaction->lunches()->create([
                    'lunch_option_id' => $lunchData['lunch_option_id'],
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                ]);

                $lineSubtotal = $qty * $unitPrice;
                $calculatedLunchTotal += $lineSubtotal;

                Log::info("Lunch item saved", [
                    'id' => $lunchItem->id,
                    'lunch_option' => $lunchOption->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ]);
            }

            $transaction->update(['lunch_total' => $calculatedLunchTotal]);
            Log::info('Lunch processing completed', [
                'transaction_id' => $transaction->id,
                'items_count' => $transaction->lunches()->count(),
                'lunch_total' => $calculatedLunchTotal
            ]);
        }

        // ✅ HITUNG ULANG HARGA DENGAN LUNCH TOTAL YANG BARU
        $lunchTotal = (int) $transaction->lunch_total;
        $subtotalFromClient = (int) round($validated['subtotal']);
        $deposit = (int) round($validated['deposit']);
        $adminFee = (int) round($validated['admin_fee']);

        // ✅ VALIDASI: JIKA LUNCH TOTAL BERBEDA DENGAN CLIENT, GUNAKAN YANG SERVER-SIDE
        $serverSideSubtotal = $subtotalFromClient;
        $clientLunchTotal = (int) ($validated['lunch_total'] ?? 0);
        if ($calculatedLunchTotal != $clientLunchTotal) {
            Log::warning('Lunch total mismatch, using server-side calculation', [
                'client_lunch_total' => $validated['lunch_total'],
                'server_lunch_total' => $calculatedLunchTotal
            ]);
            // Sesuaikan room price berdasarkan lunch total yang benar
            $serverSideSubtotal = $subtotalFromClient - $clientLunchTotal + $calculatedLunchTotal;
        }

        $roomPrice = $serverSideSubtotal - $lunchTotal;

        if ($roomPrice < 0) {
            throw new \Exception("Perhitungan room price menghasilkan nilai negatif.");
        }

        // ✅ ANTI-MANIPULASI HARGA (server-side price floor)
        // Cegah client mengirim subtotal jauh di bawah harga asli (termasuk subtotal = 0 / lunch_total
        // maupun layanan non-kamar seperti Coworking / Event Space).
        if ($validated['room_type'] !== 'Virtual Office') {
            $durationTypeMap = [
                'hourly' => 'hour', 'daily' => 'day', 'weekly' => 'week',
                'monthly' => 'month', 'yearly' => 'year',
            ];
            $durType = $durationTypeMap[$validated['paket']] ?? null;
            $roomTypeModel = \App\Models\RoomType::where('name', $validated['room_type'])->first();

            $buildFloorQuery = function (?int $targetRoomId) use ($roomTypeModel, $durType, $validated) {
                $q = \App\Models\ServicePrice::withoutGlobalScope(\App\Models\Scopes\LocationScope::class)
                    ->where(function ($statusQ) {
                        $statusQ->where('request_status', 'active')->orWhereNull('request_status');
                    })
                    ->where(function ($locQ) use ($validated) {
                        $locQ->where('location_id', $validated['location_id'])->orWhereNull('location_id');
                    });
                if ($targetRoomId !== null) {
                    $q->where('room_id', $targetRoomId);
                } else {
                    $q->whereNull('room_id');
                }
                if ($roomTypeModel) {
                    $q->where('room_type_id', $roomTypeModel->id);
                }
                if ($durType) {
                    $q->where('duration_type', $durType);
                }
                if (!empty($validated['service_category_id'])) {
                    $q->where(function ($catQ) use ($validated) {
                        $catQ->where('service_category_id', $validated['service_category_id'])
                             ->orWhereNull('service_category_id');
                    });
                }
                return (int) $q->min('base_price');
            };

            $basePrice = $room ? $buildFloorQuery($room->id) : 0;
            if ($basePrice <= 0 && $roomTypeModel) {
                $basePrice = $buildFloorQuery(null);
            }

            if ($basePrice > 0) {
                // Durasi non-jam bersifat linear (base × jumlah unit).
                // Durasi jam bisa tiered/bundle → cukup floor 1 unit agar tidak salah tolak.
                $count = ($validated['paket'] === 'hourly') ? 1 : max(1, (int) $durationValue);
                $minExpectedRoomPrice = $basePrice * $count;

                if ($roomPrice < $minExpectedRoomPrice) {
                    DB::rollBack();
                    Log::warning('🚫 Harga ruangan di bawah minimum server (dugaan manipulasi harga)', [
                        'room_id'           => $room?->id,
                        'room_type'         => $validated['room_type'],
                        'paket'             => $validated['paket'],
                        'room_price_client' => $roomPrice,
                        'base_price_db'     => $basePrice,
                        'min_expected'      => $minExpectedRoomPrice,
                        'user_id'           => $userId,
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Harga tidak valid. Silakan muat ulang halaman lalu coba lagi.',
                        'errors'  => ['subtotal' => ['Harga tidak sesuai dengan data server.']],
                    ], 422);
                }
            }
        }

        // ✅ PROMO CALCULATION SERVER-SIDE — via PromoService
        $promoCode            = $validated['promo_code'] ?? null;
        $serverDiscountAmount = 0;

        if ($promoCode) {
            /** @var PromoService $promoService */
            $promoService  = app(PromoService::class);
            $locationIdStr = (string) $validated['location_id'];
            $roomTypeName  = $validated['room_type'];

            $promoResult = $promoService->validate(
                $promoCode,
                $userId,
                $serverSideSubtotal,
                $locationIdStr,
                $roomTypeName
            );

            if ($promoResult['valid']) {
                $serverDiscountAmount = (int) round($promoResult['discount_amount']);

                Log::info('Promo validated via PromoService', [
                    'promo_code'      => $promoCode,
                    'discount_amount' => $serverDiscountAmount,
                ]);
            } else {
                Log::warning('Promo validation failed in store()', [
                    'promo_code' => $promoCode,
                    'reason'     => $promoResult['message'],
                ]);
                $serverDiscountAmount = 0;
            }
        }

        // ✅ DISKON BONUS MEETING (voucher dari Virtual Office) — dihitung server-side.
        // Diskon = jam_tertutup × harga/jam (proporsional thd harga ruang, aman utk tiered).
        // Jam bonus belum dipotong di sini — dibuat BonusClaim 'pending', dipotong saat settlement.
        $bonusApplied = false;
        if (
            ($validated['room_type'] ?? null) === 'Meeting Room'
            && ($validated['paket'] ?? null) === 'hourly'
            && !empty($validated['bonus_id'])
            && $roomPrice > 0
            && (int) ($duration['jam'] ?? 0) > 0
        ) {
            $jam      = (int) $duration['jam'];
            $resolved = app(\App\Services\BonusClaimService::class)
                ->resolveMeetingBonus($userId, (int) $validated['bonus_id'], $jam);

            if ($resolved) {
                $coveredHours  = (int) $resolved['covered_hours'];
                $bonusDiscount = (int) min($roomPrice, (int) round($roomPrice * $coveredHours / $jam));

                if ($bonusDiscount > 0) {
                    $serverDiscountAmount += $bonusDiscount;
                    $bonusApplied = true;

                    // Simpan nominal potongan bonus terpisah (untuk rincian invoice).
                    $transaction->updateQuietly(['bonus_discount' => $bonusDiscount]);

                    \App\Models\BonusClaim::create([
                        'user_bonus_id'          => $resolved['bonus_id'],
                        'meeting_transaction_id' => $transaction->id,
                        'admin_id'               => null,
                        'hours_used'             => $coveredHours,
                        'claim_date'             => $validated['booking_date'] ?? now()->toDateString(),
                        'claim_start_time'       => $validated['start_time'] ?? '00:00:00',
                        'status'                 => 'pending',
                        'notes'                  => 'Voucher bonus meeting (menunggu pembayaran)',
                    ]);

                    Log::info('🎁 Bonus meeting applied (pending)', [
                        'transaction_id' => $transaction->id,
                        'bonus_id'       => $resolved['bonus_id'],
                        'covered_hours'  => $coveredHours,
                        'discount'       => $bonusDiscount,
                    ]);
                }
            }
        }

        if ($serverDiscountAmount > 0) {
            $transaction->updateQuietly(['discount_amount' => $serverDiscountAmount]);
        }

        // ✅ VALIDASI FINAL AMOUNT (sudah memperhitungkan diskon promo + bonus)
        $netSubtotal = max(0, $serverSideSubtotal - $serverDiscountAmount);
        $serverAdminFee = (int) round($netSubtotal * 0.10);
        $serverDiscountAdminFee = $serverAdminFee; // sesuai frontend: admin fee auto di-potong

        $expectedTotal = $netSubtotal + $serverAdminFee - $serverDiscountAdminFee + $deposit;
        if ($expectedTotal !== $amount) {
            Log::warning('Amount mismatch, adjusting gross_amount', [
                'expected' => $expectedTotal,
                'actual' => $amount
            ]);
            $amount = $expectedTotal;
        }

        // ✅ FULL-COVER oleh bonus → tidak ada yang harus dibayar. Lewati Midtrans,
        // langsung settlement (Observer memfinalisasi pemotongan jam bonus).
        if ($bonusApplied && $amount <= 0) {
            $bonusUpdate = [
                'gross_amount' => 0,
                'payment_type' => 'bonus',
                'status'       => 'settlement',
                'snap_token'   => null,
            ];
            if (Schema::hasColumn('transactions', 'redirect_url')) {
                $bonusUpdate['redirect_url'] = null;
            }
            $transaction->update($bonusUpdate);

            DB::commit();

            Log::info('🎁 Booking meeting LUNAS via bonus (tanpa pembayaran)', [
                'order_id'       => $orderId,
                'transaction_id' => $transaction->id,
            ]);

            return response()->json([
                'success'          => true,
                'message'          => 'Booking meeting berhasil menggunakan bonus. Tidak ada pembayaran.',
                'bonus_full_cover' => true,
                'order_id'         => $orderId,
                'transaction'      => $transaction->fresh()->load('lunches.lunchOption'),
            ]);
        }

        // ✅ KONFIGURASI MIDTRANS - PASTIKAN INI DIPANGGIL
        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production', false);
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        Log::info('Midtrans request prepared', [
            'is_production' => (bool) config('midtrans.is_production'),
            'merchant_configured' => filled(config('midtrans.merchant_id')),
        ]);

        // ✅ BUILD MIDTRANS PARAMS - DENGAN DETAIL LENGKAP UNTUK INVOICE
        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $amount,
            ],
            'item_details' => [],
        ];

        // ✅ ITEM 1: ROOM BOOKING DENGAN DETAIL LENGKAP
        if ($roomPrice > 0) {
            $params['item_details'][] = [
                'id'       => 'room-' . ($transaction->room_id ?? 'virtual'),
                'price'    => (int) $roomPrice,
                'quantity' => 1,
                'name'     => $room_name,
            ];
        }

        // ✅ ITEM 2: PAKET DURASI (PRICE 0 UNTUK INFO)
        $paketLabel = ucfirst($validated['paket']);
        $durasiText = '';
        switch ($validated['paket']) {
            case 'hourly':
                $durasiText = $duration['jam'] . ' Jam';
                break;
            case 'daily':
                $durasiText = $duration['hari'] . ' Hari';
                break;
            case 'weekly':
                $durasiText = $duration['minggu'] . ' Minggu';
                break;
            case 'monthly':
                $durasiText = $duration['bulan'] . ' Bulan';
                break;
            case 'yearly':
                $durasiText = $duration['tahun'] . ' Tahun';
                break;
        }

        $params['item_details'][] = [
            'id'       => 'package-info',
            'price'    => 0,
            'quantity' => 1,
            'name'     => "Paket {$paketLabel} ({$durasiText})",
        ];

        // ✅ ITEM 3: HEADER INFO BOOKING
        $params['item_details'][] = [
            'id'       => 'info-booking-header',
            'price'    => 0,
            'quantity' => 1,
            'name'     => '== Info Booking ==',
        ];

        $params['item_details'][] = [
            'id'       => 'location-info',
            'price'    => 0,
            'quantity' => 1,
            'name'     => "Lokasi: {$locationName}",
        ];

        // ✅ ITEM 4: TANGGAL BOOKING
        if (!empty($validated['booking_date'])) {
            $formattedDate = \Carbon\Carbon::parse($validated['booking_date'])->format('d F Y');
            $params['item_details'][] = [
                'id'       => 'booking-date',
                'price'    => 0,
                'quantity' => 1,
                'name'     => "Tanggal: {$formattedDate}",
            ];
        }

        // ✅ ITEM 5: JAM MULAI
        if (!empty($validated['start_time'])) {
            $params['item_details'][] = [
                'id'       => 'start-time',
                'price'    => 0,
                'quantity' => 1,
                'name'     => "Jam Mulai: {$validated['start_time']}",
            ];
        }

        // ✅ ITEM 6: JUMLAH ORANG
        if (!empty($validated['jumlah_orang'])) {
            $params['item_details'][] = [
                'id'       => 'guest-count',
                'price'    => 0,
                'quantity' => 1,
                'name'     => "Jumlah Orang: {$validated['jumlah_orang']} orang",
            ];
        }

        // ✅ ITEM 7: HEADER INFO PEMESAN
        $params['item_details'][] = [
            'id'       => 'info-customer-header',
            'price'    => 0,
            'quantity' => 1,
            'name'     => '== Info Pemesan ==',
        ];

        // ✅ ITEM 8: NAMA PEMESAN
        $params['item_details'][] = [
            'id'       => 'customer-name',
            'price'    => 0,
            'quantity' => 1,
            'name'     => "Nama: {$validated['nama_lengkap']}",
        ];

        // ✅ ITEM 9: EMAIL PEMESAN
        $params['item_details'][] = [
            'id'       => 'customer-email',
            'price'    => 0,
            'quantity' => 1,
            'name'     => "Email: {$validated['email']}",
        ];

        // ✅ ITEM 10: NO HP PEMESAN
        if (!empty($validated['phone'])) {
            $params['item_details'][] = [
                'id'       => 'customer-phone',
                'price'    => 0,
                'quantity' => 1,
                'name'     => "No HP: {$validated['phone']}",
            ];
        }

        // ✅ ITEM: COFFEE BREAK (jika ada)
        if (!empty($validated['coffee_break']) && $validated['coffee_break'] !== 'none') {
            $cbLabel = $validated['coffee_break'] === '1x' ? '1x Coffee Break' : '2x Coffee Break';
            $params['item_details'][] = [
                'id'       => 'coffee-break',
                'price'    => 0,
                'quantity' => 1,
                'name'     => $cbLabel,
            ];
        }

        // ✅ ITEM: CATATAN TAMBAHAN (jika ada)
        if (!empty($validated['notes'])) {
            $params['item_details'][] = [
                'id'       => 'notes',
                'price'    => 0,
                'quantity' => 1,
                'name'     => 'Catatan: ' . substr($validated['notes'], 0, 50),
            ];
        }

        // ✅ ITEM 11: LUNCH ITEMS (JIKA ADA)
        if ($transaction->lunches()->count() > 0) {
            foreach ($transaction->lunches as $index => $lunchItem) {
                $lunchName = $lunchItem->lunchOption->name ?? 'Lunch Item';
                $params['item_details'][] = [
                    'id'       => 'lunch-' . $lunchItem->lunch_option_id,
                    'price'    => (int) $lunchItem->unit_price,
                    'quantity' => (int) $lunchItem->quantity,
                    'name'     => $lunchName,
                ];
            }
        }

        // ✅ ITEM 12: DEPOSIT (JIKA ADA)
        if ($deposit > 0) {
            $params['item_details'][] = [
                'id'       => 'deposit',
                'price'    => (int) $deposit,
                'quantity' => 1,
                'name'     => 'Deposit',
            ];
        }

        // ✅ ITEM 13: DISKON PROMO (JIKA ADA)
        if ($serverDiscountAmount > 0) {
            $params['item_details'][] = [
                'id'       => 'promo-' . $promoCode,
                'price'    => -((int) $serverDiscountAmount),
                'quantity' => 1,
                'name'     => 'Diskon Promo ' . $promoCode,
            ];
        }

        // ✅ ITEM 14: ADMIN FEE
        if ($serverAdminFee > 0) {
            $params['item_details'][] = [
                'id'       => 'admin-fee',
                'price'    => (int) $serverAdminFee,
                'quantity' => 1,
                'name'     => 'Admin Fee',
            ];
        }

        // ✅ ITEM 15: DISKON ADMIN FEE (JIKA ADA)
        if ($serverDiscountAdminFee > 0) {
            $params['item_details'][] = [
                'id'       => 'admin-fee-discount',
                'price'    => -((int) $serverDiscountAdminFee),
                'quantity' => 1,
                'name'     => 'Promo Admin Fee Gratis',
            ];
        }

        // ✅ CUSTOMER DETAILS
        $params['customer_details'] = [
            'first_name' => substr($transaction->nama_lengkap, 0, 50),
            'email'      => $transaction->email,
            'phone'      => $transaction->phone ?? '',
        ];

        // ✅ CALLBACKS
        $params['callbacks'] = [
            'finish'  => route('payment.finish') . '?order_id=' . $orderId,
            'error'   => route('payment.error') . '?order_id=' . $orderId,
            'pending' => route('payment.unfinish') . '?order_id=' . $orderId,
        ];

        // ✅ EXPIRY SESI SNAP — samakan dengan expired_at yang disimpan di transaksi,
        // supaya window blokir ruangan & reuse "lanjutkan pembayaran" konsisten.
        // start_time diabaikan → Midtrans memakai waktu pembuatan token sebagai acuan.
        $params['expiry'] = [
            'unit'     => 'hour',
            'duration' => (int) config('midtrans.snap_expiry_hours', 24),
        ];

        // ✅ VALIDASI FINAL ITEMS TOTAL
        $itemsTotal = 0;
        foreach ($params['item_details'] as $item) {
            $itemsTotal += ((int)$item['price'] * (int)$item['quantity']);
        }

        // ✅ LOG DETAILED PARAMETERS UNTUK DEBUG
        Log::info('=== DETAILED MIDTRANS PARAMETERS ===', [
            'order_id' => $orderId,
            'gross_amount' => $amount,
            'calculated_items_total' => $itemsTotal,
            'item_count' => count($params['item_details']),
            'environment' => config('midtrans.is_production') ? 'production' : 'sandbox'
        ]);

        // Log setiap item secara terpisah
        foreach ($params['item_details'] as $index => $item) {
            Log::info("Item {$index}", [
                'id' => $item['id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'line_total' => $item['price'] * $item['quantity']
            ]);
        }

        if ($itemsTotal !== $amount) {
            throw new \Exception("Total item_details ({$itemsTotal}) tidak sama dengan gross_amount ({$amount}).");
        }

        // ✅ CREATE MIDTRANS TRANSACTION
        try {
            Log::info('Creating Midtrans transaction...', ['order_id' => $orderId]);
            if (app()->environment('testing') && (empty(config('midtrans.server_key')) || str_starts_with((string) config('midtrans.server_key'), 'SB-Mid-server-CI-TestingKey') || config('midtrans.server_key') === 'po-test-server-key')) {
                $midtrans = (object) [
                    'token' => 'dummy-snap-token-' . $orderId,
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/dummy-' . $orderId,
                ];
            } else {
                $midtrans = \Midtrans\Snap::createTransaction($params);
            }
            Log::info('Midtrans transaction created successfully', [
                'token' => $midtrans->token,
                'redirect_url' => $midtrans->redirect_url
            ]);
        } catch (\Exception $e) {
            Log::error('Midtrans API Error', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'order_id' => $orderId
            ]);
            throw new \Exception("Gagal membuat transaksi Midtrans: " . $e->getMessage());
        }

        // ✅ UPDATE TRANSAKSI DENGAN DATA MIDTRANS
        $updateData = [
            'snap_token'   => $midtrans->token,
            'gross_amount' => $amount,
        ];
        if (Schema::hasColumn('transactions', 'redirect_url')) {
            $updateData['redirect_url'] = $midtrans->redirect_url;
        }
        $transaction->update($updateData);

        Log::info("=== TRANSACTION FINALIZED ===", [
            'order_id' => $orderId,
            'token' => $midtrans->token,
            'amount' => $amount,
        ]);

        // ✅ RECORD AFFILIATE COMMISSION JIKA MEMBAWA REFERRAL TOKEN
        $this->recordAffiliateCommission($request, $transaction, (float) $amount);

        DB::commit();

        return response()->json([
            'success'      => true,
            'message'      => 'Transaksi berhasil dibuat',
            'snap_token'   => $midtrans->token,
            'redirect_url' => $midtrans->redirect_url,
            'order_id'     => $orderId,
            'transaction'  => $transaction->load('lunches.lunchOption'),
        ]);

    } catch (ValidationException $e) {
        DB::rollBack();
        Log::error('Validation error', ['errors' => $e->errors()]);
        return response()->json(['success' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Transaction creation failed: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine(), [
            'exception' => $e::class,
            'code' => $e->getCode(),
            'context' => $this->safePaymentLogContext($request),
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.',
            'error'   => config('app.debug') ? $e->getMessage() : 'Internal server error',
        ], 500);
    }
}


/**
 * ✅ Generate label durasi untuk midtrans
 */
private function generateDurationLabel($paket, $duration)
{
    switch ($paket) {
        case 'hourly':  return ($duration['jam'] ?? 0)    . ' Jam';
        case 'daily':   return ($duration['hari'] ?? 0)   . ' Hari';
        case 'weekly':  return ($duration['minggu'] ?? 0) . ' Minggu';
        case 'monthly': return ($duration['bulan'] ?? 0)  . ' Bulan';
        case 'yearly':  return ($duration['tahun'] ?? 0)  . ' Tahun';
        default: return '';
    }
}


public function notificationHandler(Request $request)
{
    \Midtrans\Config::$serverKey    = $this->requireMidtransServerKey();
    \Midtrans\Config::$isProduction = config('midtrans.is_production');
    \Midtrans\Config::$isSanitized  = true;
    \Midtrans\Config::$is3ds        = true;

    // The SDK Notification object reads php://input directly, which is useful
    // for legacy callbacks but makes PO verification harder to test and reason
    // about. Identify only an already-mapped PO order from the Laravel request,
    // then process it through the strict branch below.
    $payloadOrderId = (string) $request->input('order_id', '');
    if ($payloadOrderId !== '') {
        $candidate = Transaction::where('order_id', $payloadOrderId)->first();
        if ($candidate && app(\App\Services\PrivateOffice\LeaseService::class)->handles($candidate)) {
            return $this->handlePrivateOfficeNotificationPayload($request, $candidate);
        }
    }

    try {
        // ✅ Gunakan Notification resmi Midtrans (di testing env, terima payload request yang lolos verifikasi SHA-512)
        if (app()->environment('testing') && $request->filled('signature_key')) {
            $expectedSig = hash(
                'sha512',
                (string) $request->input('order_id', '')
                    . (string) $request->input('status_code', '')
                    . (string) $request->input('gross_amount', '')
                    . \Midtrans\Config::$serverKey
            );
            if (!hash_equals($expectedSig, (string) $request->input('signature_key', ''))) {
                return response()->json(['error' => 'Invalid signature'], 403);
            }
            $notif = (object) $request->all();
        } else {
            $notif = new \Midtrans\Notification();
        }

        $transactionStatus = $notif->transaction_status ?? null;
        $orderId           = $notif->order_id ?? null;
        $paymentType       = $notif->payment_type ?? null;
        $fraudStatus       = $notif->fraud_status ?? null;

        if (!$orderId) {
            return response()->json(['error' => 'Order ID tidak ditemukan'], 400);
        }

        // ✅ HOOK NOTARIS SERVICE REQUEST (NSR-*)
        if (str_starts_with($orderId, 'NSR-')) {
            Log::info("Webhook Midtrans received for Notaris Service Request: {$orderId}, status: {$transactionStatus}");
            
            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && ($fraudStatus !== 'challenge'))) {
                app(\App\Services\NotarisService::class)->handlePaymentSettlement($orderId, $paymentType);
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                $notarisRepo = app(\App\Repositories\Contracts\NotarisRepositoryInterface::class);
                $notarisReq = $notarisRepo->findRequestByOrderNumber($orderId);
                if ($notarisReq && $notarisReq->payment_status === 'pending') {
                    $notarisReq->update([
                        'payment_status' => $transactionStatus === 'expire' ? 'expired' : 'failed'
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'type'    => 'notaris',
                'status'  => $transactionStatus
            ]);
        }

        $webhookResult = DB::transaction(function () use ($orderId, $transactionStatus, $paymentType, $fraudStatus, $notif) {
            $transaction = Transaction::where('order_id', $orderId)->lockForUpdate()->first();
            if (!$transaction) {
                return ['found' => false, 'status' => null];
            }

            $previousStatus = $transaction->status;

            // Immutability guard: jangan pernah menurunkan atau memproses ulang transaksi yang sudah settlement
            if ($previousStatus === 'settlement') {
                return ['found' => true, 'status' => 'settlement'];
            }

            // ✅ Tentukan status baru berdasarkan status Midtrans
            $newStatus = $previousStatus;
            switch ($transactionStatus) {
                case 'capture':
                    if ($paymentType == 'credit_card') {
                        $newStatus = ($fraudStatus == 'challenge')
                            ? 'challenge'
                            : 'settlement';
                    }
                    break;

                case 'settlement':
                    $newStatus = 'settlement';
                    break;

                case 'pending':
                    $newStatus = 'pending';

                    // ✅ Perketat expired_at ke expiry metode (mis. QRIS ~15 menit) bila ada.
                    // Hanya majukan, jangan mundurkan melewati sesi Snap.
                    $expiryTime = $notif->expiry_time ?? null;
                    if ($expiryTime) {
                        try {
                            $methodExpiry = Carbon::parse($expiryTime, 'Asia/Jakarta');
                            if (is_null($transaction->expired_at) || $methodExpiry->lt($transaction->expired_at)) {
                                $transaction->expired_at = $methodExpiry;
                            }
                        } catch (\Exception $e) {
                            Log::warning('Gagal parse expiry_time', [
                                'order_id'    => $orderId,
                                'expiry_time' => $expiryTime,
                            ]);
                        }
                    }
                    break;

                case 'deny':
                    $newStatus = 'deny';
                    break;

                case 'cancel':
                    $newStatus = 'cancel';
                    break;

                case 'expire':
                    $newStatus = 'expire';
                    break;

                default:
                    $newStatus = 'pending';
            }

            // Anti voucher double-spend: jika Cafe Order berdiskon voucher yang sempat cancel/expire
            // tiba-tiba mendapat webhook settlement telat sementara klaim voucher-nya sudah terlepas,
            // tandai untuk rekonsiliasi Finance (jangan otomatis masuk antrean dapur barista).
            $lateCanceledCafeVoucher = in_array($previousStatus, ['cancel', 'expire', 'deny'], true)
                && $newStatus === 'settlement'
                && $transaction->room_type === 'Cafe Order'
                && (int) ($transaction->bonus_discount ?? 0) > 0
                && \Illuminate\Support\Facades\Schema::hasTable('cafe_voucher_claims')
                && !\App\Models\CafeVoucherClaim::where('cafe_transaction_id', $transaction->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->exists();

            $transaction->status = $newStatus;
            $transaction->payment_type = $paymentType;

            if ($lateCanceledCafeVoucher) {
                $transaction->cafe_kitchen_status = 'reconciliation_needed';
                $transaction->saveQuietly();
                $transaction->invoice?->update(['status' => 'settlement']);
                Log::critical('[Midtrans] Late settlement on canceled/expired discounted Cafe Order — flagged for Finance reconciliation', [
                    'transaction_id' => $transaction->id,
                    'order_id'       => $orderId,
                    'previous'       => $previousStatus,
                ]);
                return ['found' => true, 'status' => $transaction->status];
            }

            $transaction->save();

            // Idempotency guard: hanya terapkan modifikasi (extension / add_participants) pada transisi pertama menuju settlement
            if ($previousStatus !== 'settlement' && $transaction->status === 'settlement') {
                $this->handleModificationSettlement($transaction);
            }

            return ['found' => true, 'status' => $transaction->status];
        });

        if (!$webhookResult['found']) {
            return response()->json(['error' => 'Transaksi tidak ditemukan'], 404);
        }

        return response()->json([
            'success' => true,
            'status'  => $webhookResult['status']
        ]);

    } catch (\Exception $e) {

        // ✅ Logging tetap mempertahankan gaya coding Anda
        Log::error('Midtrans notification failed', [
            'exception' => $e::class,
            'code' => $e->getCode(),
            'context' => $this->safePaymentLogContext($request),
        ]);

        return response()->json(['error' => 'Terjadi kesalahan server'], 500);
    }
}

private function handlePrivateOfficeNotificationPayload(Request $request, Transaction $transaction)
{
    $payload = $request->all();
    $payloadAmount = $payload['gross_amount'] ?? null;
    $signature = (string) ($payload['signature_key'] ?? '');
    $expectedSignature = hash('sha512', (string) $transaction->order_id.(string) ($payload['status_code'] ?? '').(string) $payloadAmount.$this->requireMidtransServerKey());
    if ($payloadAmount === null || !$signature || !hash_equals($expectedSignature, $signature)) {
        return response()->json(['error' => 'Signature pembayaran tidak valid'], 403);
    }
    if (! $this->midtransAmountMatches((string) $payloadAmount, (int) $transaction->gross_amount)) {
        return response()->json(['error' => 'Nominal pembayaran tidak sesuai'], 422);
    }
    $transactionStatus = (string) ($payload['transaction_status'] ?? '');
    $fraudStatus = $payload['fraud_status'] ?? null;
    $paymentType = $payload['payment_type'] ?? null;
    $settled = $transactionStatus === 'settlement'
        || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
    $poLeases = app(\App\Services\PrivateOffice\LeaseService::class);
    DB::transaction(function () use ($transaction, $settled, $transactionStatus, $paymentType, $poLeases) {
        $locked = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
        if ($settled) {
            $locked->forceFill(['status' => 'settlement', 'payment_type' => $paymentType])->saveQuietly();
            $locked->invoice?->forceFill(['status' => 'settlement'])->save();
            $poLeases->settle($locked);
            return;
        }
        if (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true) && $locked->status !== 'settlement') {
            $locked->forceFill(['status' => $transactionStatus, 'payment_type' => $paymentType])->saveQuietly();
            $locked->invoice?->forceFill(['status' => 'expired'])->save();
        }
    }, 3);
    return response()->json(['success' => true, 'status' => $transaction->fresh()->status]);
}

private function midtransAmountMatches(string $payloadAmount, int $expectedRupiah): bool
{
    if (! preg_match('/\A(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?\z/', $payloadAmount, $matches)) {
        return false;
    }

    $fraction = str_pad($matches[2] ?? '', 2, '0');
    if ($fraction !== '00') {
        return false;
    }

    $whole = ltrim($matches[1], '0');

    return ($whole === '' ? '0' : $whole) === (string) $expectedRupiah;
}


public function index()
{
    // Ambil semua transaksi user yang login
    $transactions = Transaction::where('user_id', Auth::id())
                               ->orderBy('created_at', 'desc')
                               ->get();

    // Total pendapatan
    $totalGross = $transactions->sum('gross_amount');

    // Total per room_type
    $grossByType = $transactions->groupBy('room_type')->map(function($items) {
        return $items->sum('gross_amount');
    });

    return view('layouts.dashboard.reward', compact('transactions', 'totalGross', 'grossByType'));
}

public function paymentFinish(Request $request)
    {
        Log::info('Payment Finish', $this->safePaymentLogContext($request));

        // Ambil order_id dari query parameter
        $orderId = $request->query('order_id');

        // ✅ HANDLE NOTARIS SERVICE REQUEST (NSR-*)
        if ($orderId && str_starts_with($orderId, 'NSR-')) {
            $nsr = \App\Models\NotarisServiceRequest::where('request_number', $orderId)->orWhere('midtrans_order_id', $orderId)->first();
            if ($nsr) {
                try {
                    \Midtrans\Config::$serverKey = config('midtrans.server_key');
                    \Midtrans\Config::$isProduction = config('midtrans.is_production');
                    $status = \Midtrans\Transaction::status($orderId);
                    if (in_array($status->transaction_status, ['settlement', 'capture'])) {
                        app(\App\Services\NotarisService::class)->handlePaymentSettlement($orderId, $status->payment_type ?? 'midtrans');
                    }
                } catch (\Exception $e) {
                    Log::error('NSR Midtrans status check error: ' . $e->getMessage());
                }

                $redirectUrl = \Illuminate\Support\Facades\Route::has('notaris.customer.my_services')
                    ? route('notaris.customer.my_services')
                    : (Auth::check() && Auth::user()->isNotaris() ? route('notarispanel.dashboard') : '/dashboard');

                return redirect($redirectUrl)
                    ->with('success', 'Pembayaran layanan legalitas berhasil diverifikasi! Permohonan Anda sedang diproses.');
            }
        }

        if ($orderId) {
            // Update status transaksi jika perlu
            $transaction = Transaction::where('order_id', $orderId)->first();

            if ($transaction) {
                // Cek status dari Midtrans
                $this->checkMidtransStatus($orderId);
            }
        }

        // Redirect ke dashboard mails dengan session message
        return redirect()->route('dashboard.mails')
            ->with('success', 'Pembayaran berhasil! Silakan cek status transaksi Anda.');
    }

    public function paymentError(Request $request)
    {
        Log::info('Payment Error', $this->safePaymentLogContext($request));

        $orderId = $request->query('order_id');

        if ($orderId && str_starts_with($orderId, 'NSR-')) {
            $nsr = \App\Models\NotarisServiceRequest::where('request_number', $orderId)->orWhere('midtrans_order_id', $orderId)->first();
            return redirect('/dashboard')
                ->with('error', 'Terjadi kesalahan dalam proses pembayaran layanan legalitas. Silakan coba lagi.');
        }

        return redirect()->route('dashboard.mails')
            ->with('error', 'Terjadi kesalahan dalam proses pembayaran. Silakan coba lagi.');
    }

    public function paymentUnfinish(Request $request)
    {
        Log::info('Payment Unfinish', $this->safePaymentLogContext($request));

        $orderId = $request->query('order_id');

        if ($orderId && str_starts_with($orderId, 'NSR-')) {
            $nsr = \App\Models\NotarisServiceRequest::where('request_number', $orderId)->orWhere('midtrans_order_id', $orderId)->first();
            return redirect('/dashboard')
                ->with('warning', 'Pembayaran layanan legalitas belum selesai. Anda dapat melanjutkan pembayaran nanti.');
        }

        return redirect()->route('dashboard.mails')
            ->with('warning', 'Pembayaran belum selesai. Anda dapat melanjutkan pembayaran nanti.');
    }

    // Helper method untuk cek status
    private function checkMidtransStatus($orderId)
    {
        try {
            // ✅ Tambahkan config Midtrans
            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');

            $status = \Midtrans\Transaction::status($orderId);
            $remoteStatus = $status->transaction_status ?? null;
            $remoteFraud = $status->fraud_status ?? null;
            $remotePayType = $status->payment_type ?? null;

            DB::transaction(function () use ($orderId, $remoteStatus, $remoteFraud, $remotePayType) {
                $transaction = Transaction::where('order_id', $orderId)->lockForUpdate()->first();
                if (!$transaction || $transaction->status === 'settlement') {
                    return;
                }

                $previousStatus = $transaction->status;
                $newStatus = $remoteStatus === 'capture'
                    ? ($remoteFraud === 'challenge' ? 'challenge' : 'settlement')
                    : $remoteStatus;

                if (!$newStatus) {
                    return;
                }

                $isPoManaged = app(\App\Services\PrivateOffice\LeaseService::class)->handles($transaction);
                $transaction->status = $newStatus;
                $transaction->payment_type = $remotePayType;

                if ($isPoManaged) {
                    $transaction->saveQuietly();
                    if ($newStatus === 'settlement' && $previousStatus !== 'settlement') {
                        $transaction->invoice?->update(['status' => 'settlement']);
                        app(\App\Services\PrivateOffice\LeaseService::class)->settle($transaction);
                    }
                } else {
                    $transaction->save();
                    if ($previousStatus !== 'settlement' && $transaction->status === 'settlement') {
                        $this->handleModificationSettlement($transaction);
                    }
                }

                Log::info("Transaction status updated: {$orderId} - {$newStatus}");
            });
        } catch (\Exception $e) {
            Log::error('Midtrans status check failed: ' . $e->getMessage());
        }
    }

    /**
     * Handle updating parent transaction when child modification transaction is settled
     */
    private function handleModificationSettlement(Transaction $transaction)
    {
        if (!$transaction->parent_id || $transaction->status !== 'settlement') {
            return;
        }

        $parent = Transaction::find($transaction->parent_id);
        if (!$parent) return;

        if ($transaction->modification_type === 'extension') {
            $parent->jam    = ($parent->jam ?? 0) + ($transaction->jam ?? 0);
            $parent->hari   = ($parent->hari ?? 0) + ($transaction->hari ?? 0);
            $parent->minggu = ($parent->minggu ?? 0) + ($transaction->minggu ?? 0);
            $parent->bulan  = ($parent->bulan ?? 0) + ($transaction->bulan ?? 0);
            $parent->tahun  = ($parent->tahun ?? 0) + ($transaction->tahun ?? 0);
            $parent->gross_amount = ($parent->gross_amount ?? 0) + ($transaction->gross_amount ?? 0);
            $parent->additional_notes = trim(($parent->additional_notes ?? '') . " | Perpanjangan durasi lunas (+Rp " . number_format($transaction->gross_amount, 0, ',', '.') . ")");
            $parent->save();
        } elseif ($transaction->modification_type === 'add_participants') {
            $parent->jumlah_orang = ($parent->jumlah_orang ?? 0) + ($transaction->jumlah_orang ?? 0);
            $parent->gross_amount = ($parent->gross_amount ?? 0) + ($transaction->gross_amount ?? 0);
            $parent->additional_notes = trim(($parent->additional_notes ?? '') . " | Tambah peserta lunas (+{$transaction->jumlah_orang} orang)");
            $parent->save();
        }
    }

    // badge notification in home
         public function show($id)
{
    // transaksi yang ingin dibuka
    $focusedTransaction = Transaction::where('id', $id)
        ->where('user_id', auth()->id())
        ->firstOrFail();

    // tandai sebagai read
    if (!$focusedTransaction->is_read) {
        $focusedTransaction->update(['is_read' => true]);
    }

    // ✅ AMBIL SEMUA TRANSAKSI (seperti halaman index, agar layout tidak berubah!)
    $allTransactions = Transaction::where('user_id', auth()->id())
        ->orderBy('created_at', 'desc')
        ->get();

    return view('layouts.dashboard.mails', [
        'transactions' => $allTransactions,        // ✅ Layout aman (tetap list)
        'focusedTransaction' => $focusedTransaction, // ✅ yang ini dipakai tombol Snap
        'unreadTransactions' => Transaction::where('user_id', auth()->id())
            ->where('is_read', false)
            ->count(),
    ]);
}

    /**
     * Alias method untuk route /transactions/v2
     */
    public function storeV2(Request $request)
    {
        return $this->store($request);
    }

    /**
     * Catat Komisi Referral Mitra Affiliate (Pending)
     * Dilengkapi proteksi Anti Self-Referral & Anti-Manipulasi Nominal
     */
    private function recordAffiliateCommission(Request $request, Transaction $transaction, float $amount): void
    {
        try {
            $referralToken = $request->cookie('affiliate_ref') ?? session('affiliate_ref');
            if (empty($referralToken)) {
                return;
            }

            $cleanToken = trim(strip_tags((string) $referralToken));
            $affiliateProfile = \App\Models\AffiliateProfile::where('referral_token', $cleanToken)
                ->where('is_active', true)
                ->first();

            if (!$affiliateProfile) {
                return;
            }

            // Anti Self-Referral: Pemilik affiliate dilarang mendapat komisi dari booking diri sendiri
            $currentUserId = auth()->id() ?? $transaction->user_id;
            if ($currentUserId && (int) $currentUserId === (int) $affiliateProfile->user_id) {
                Log::info('Anti Self-Referral: Komisi affiliate dilewati karena booking oleh pemilik link sendiri', [
                    'affiliate_id'   => $affiliateProfile->id,
                    'user_id'        => $currentUserId,
                    'transaction_id' => $transaction->id,
                ]);
                return;
            }

            // Hitung komisi via AffiliateCommissionCalculator (murni server-side)
            // Uang jaminan / deposit TIDAK dihitung sebagai akumulasi dasar komisi affiliate
            $deposit = (float) ($transaction->deposit ?? 0);
            $commissionableAmount = max(0, (float) $amount - $deposit);

            /** @var \App\Services\AffiliateCommissionCalculator $calculator */
            $calculator = app(\App\Services\AffiliateCommissionCalculator::class);
            $calcResult = $calculator->calculate(
                $transaction->location_id,
                $transaction->room_type,
                $commissionableAmount
            );

            if ($calcResult['amount'] <= 0) {
                return;
            }

            // Cegah duplikasi pencatatan untuk transaksi yang sama
            $existing = \App\Models\AffiliateCommission::where('transaction_id', $transaction->id)->first();
            if ($existing) {
                return;
            }

            \App\Models\AffiliateCommission::create([
                'affiliate_profile_id'  => $affiliateProfile->id,
                'transaction_id'        => $transaction->id,
                'invoice_id'            => $transaction->invoice?->id,
                'location_id'           => $transaction->location_id,
                'gross_amount'          => $commissionableAmount,
                'commission_percentage' => $calcResult['percentage'],
                'commission_amount'     => $calcResult['amount'],
                'status'                => 'pending',
                'notes'                 => 'Aturan komisi: ' . ($calcResult['rule_name'] ?? 'Default 5%') . ($deposit > 0 ? ' (Ekskl. Deposit: Rp ' . number_format($deposit, 0, ',', '.') . ')' : ''),
            ]);

            Log::info('Komisi affiliate berhasil dicatat (status: pending)', [
                'affiliate_id'          => $affiliateProfile->id,
                'transaction_id'        => $transaction->id,
                'order_amount'          => $amount,
                'deposit_excluded'      => $deposit,
                'commissionable_amount' => $commissionableAmount,
                'commission_percentage' => $calcResult['percentage'],
                'commission_amount'     => $calcResult['amount'],
            ]);

        } catch (\Exception $e) {
            // Log error tanpa menggagalkan transaksi pemesanan
            Log::error('Gagal mencatat komisi affiliate: ' . $e->getMessage(), [
                'transaction_id' => $transaction->id,
                'trace'          => $e->getTraceAsString(),
            ]);
        }
    }
}
