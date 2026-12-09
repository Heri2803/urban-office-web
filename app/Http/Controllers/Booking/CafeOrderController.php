<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\CafeVoucherClaim;
use App\Models\Location;
use App\Models\LunchOption;
use App\Models\Transaction;
use App\Models\TransactionLunch;
use App\Models\UserCafeVoucher;
use App\Services\CafeInventoryService;
use App\Services\CafeVoucherService;
use Midtrans\Config;
use Midtrans\Snap;
use Exception;

class CafeOrderController extends Controller
{
    public function __construct()
    {
        try {
            Config::$serverKey    = config('midtrans.server_key');
            Config::$isProduction = config('midtrans.is_production', false);
            Config::$isSanitized  = true;
            Config::$is3ds        = true;
        } catch (Exception $e) {
            Log::error('Midtrans configuration error in CafeOrderController: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan Halaman Katalog Pemesanan Cafe Customer
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Ambil seluruh cabang aktif (sehingga customer tetap dapat melihat status seluruh outlet)
        $availableLocations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($availableLocations->isEmpty()) {
            return view('layouts.dashboard.cafe', [
                'availableLocations' => collect(),
                'selectedLocation'   => null,
                'isCafeOpen'         => false,
                'menus'              => collect(),
                'activeBookings'     => collect(),
                'eligibleVouchers'   => collect(),
                'user'               => $user,
                'cafeDisabled'       => true,
            ]);
        }

        // 2. Tentukan cabang yang sedang dipilih:
        //    Prioritas: (a) query param ?location_id, (b) transaksi fisik/cafe terakhir user login (kecuali VO & Notaris), (c) default MERR
        $defaultLocation = $availableLocations->first(function ($loc) {
            return stripos((string) $loc->name, 'merr') !== false;
        }) ?? $availableLocations->first();

        $selectedLocation = null;

        if ($request->filled('location_id')) {
            $selectedLocation = $availableLocations->firstWhere('id', (int) $request->input('location_id'));
        } elseif ($user) {
            $lastPhysicalLocationId = Transaction::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('status', 'settlement')
                ->whereIn('location_id', $availableLocations->pluck('id'))
                ->where(function ($q) {
                    $q->whereNull('room_type')
                      ->orWhere(function ($sub) {
                          $sub->whereRaw('LOWER(room_type) NOT LIKE ?', ['%virtual office%'])
                              ->whereRaw('LOWER(room_type) NOT LIKE ?', ['%notaris%'])
                              ->whereRaw('LOWER(room_type) NOT LIKE ?', ['%legalitas%']);
                      });
                })
                ->where(function ($q) {
                    $q->whereNull('paket')
                      ->orWhere(function ($sub) {
                          $sub->whereRaw('LOWER(paket) NOT LIKE ?', ['%virtual%'])
                              ->whereRaw('LOWER(paket) NOT LIKE ?', ['%notaris%'])
                              ->whereRaw('LOWER(paket) NOT LIKE ?', ['%legalitas%']);
                      });
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('location_id');

            if ($lastPhysicalLocationId) {
                $selectedLocation = $availableLocations->firstWhere('id', (int) $lastPhysicalLocationId);
            }
        }

        $selectedLocation = $selectedLocation ?? $defaultLocation;
        
        // Cek status sakelar cafe di cabang terpilih
        $isCafeOpen = (bool) ($selectedLocation->is_cafe_enabled ?? false);

        // 3. Ambil menu cabang ini (termasuk global). Tampilkan juga menu habis/nonaktif sebagai Read-Only
        $menuQuery = LunchOption::withoutGlobalScopes()->byLocation($selectedLocation->id);

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $menuQuery->byCategory($request->input('category'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $menuQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $menus = $menuQuery->orderBy('category')->orderBy('name')->get();
        app(CafeInventoryService::class)->enrichMenusForLocation($menus, (int) $selectedLocation->id);

        // 4. Cek apakah customer (yang sudah login) memiliki reservasi ruangan fisik yang sedang aktif saat ini di cabang ini (untuk opsi "Antar ke Ruangan")
        $activeBookings = collect();
        if ($user) {
            $nowWib = Carbon::now('Asia/Jakarta');
            $today = $nowWib->toDateString();
            $activeBookings = Transaction::where('user_id', $user->id)
                ->where('location_id', $selectedLocation->id)
                ->whereNull('parent_id')
                ->where('status', 'settlement')
                ->whereDate('booking_date', '<=', $today)
                ->with(['room', 'contract'])
                ->get()
                ->filter(fn (Transaction $tx) => $this->isPhysicalRoomActiveNow($tx, $nowWib))
                ->values();
        }

        $voucherService = app(CafeVoucherService::class);
        $voucherClaimLocation = $voucherService->voucherClaimLocation();
        $monthlyVoucherPool = $voucherService->monthlyPoolSummary($selectedLocation);
        $canClaimVoucherHere = (bool) ($monthlyVoucherPool['claim_enabled'] ?? false);
        $voucherClaimOutletName = $voucherClaimLocation?->name ?? 'Urban Office - Merr';

        $eligibleVouchers = $user
            ? $voucherService->eligibleVouchersForUser((int) $user->id, [], null, $selectedLocation)
            : collect();

        return view('layouts.dashboard.cafe', compact(
            'availableLocations',
            'selectedLocation',
            'isCafeOpen',
            'menus',
            'activeBookings',
            'eligibleVouchers',
            'monthlyVoucherPool',
            'canClaimVoucherHere',
            'voucherClaimOutletName',
            'user'
        ));
    }

    /**
     * Proses Checkout Pesanan Cafe & Generate Midtrans Snap Token
     */
    public function checkout(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'location_id'          => 'required|exists:locations,id',
            'items'                => 'required|array|min:1|max:50',
            'items.*.id'           => 'required|exists:lunch_options,id',
            'items.*.qty'          => 'required|integer|min:1|max:50',
            'delivery_type'        => 'required|in:dine_in,room_delivery',
            'booking_id'           => 'nullable|exists:transactions,id',
            'user_cafe_voucher_id' => 'nullable|integer|exists:user_cafe_vouchers,id',
            'notes'                => 'nullable|string|max:500',
        ]);

        $location = Location::findOrFail($validated['location_id']);

        // Validasi: Cabang harus aktif dan mengaktifkan cafe
        if (!$location->is_active || !$location->is_cafe_enabled) {
            return response()->json([
                'success' => false,
                'message' => "Operasional cafe di cabang {$location->name} saat ini sedang tutup.",
            ], 422);
        }

        $transaction = null;
        $orderId = null;
        $payableAmount = 0;
        $midtransParams = null;

        DB::beginTransaction();
        try {
            // Kunci Location & UserCafeVoucher di AWAL transaksi (sebelum SELECT lain) agar InnoDB REPEATABLE READ
            // tidak mengambil snapshot basi saat memvalidasi pool bulanan & kuota voucher.
            $lockedLocation = null;
            $selectedVoucher = null;
            if (!empty($validated['user_cafe_voucher_id'])) {
                $lockedLocation = Location::withoutGlobalScopes()
                    ->lockForUpdate()
                    ->findOrFail($location->id);

                $selectedVoucher = UserCafeVoucher::where('id', (int) $validated['user_cafe_voucher_id'])
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (!$selectedVoucher) {
                    throw new Exception('Voucher minuman tidak ditemukan atau bukan milik akun Anda.');
                }
            }

            $totalAmount = 0;
            $midtransItems = [];
            $preparedLunchItems = [];
            $cartEntries = [];
            $inventory = app(CafeInventoryService::class);
            $inventoryReady = $inventory->tablesReady();

            foreach ($validated['items'] as $item) {
                $menuLookup = LunchOption::withoutGlobalScopes();
                if ($inventoryReady) {
                    $menuLookup->with('recipes.ingredient');
                }
                $menu = $menuLookup->find($item['id']);

                if (!$menu) {
                    throw new Exception('Salah satu menu yang dipilih tidak ditemukan.');
                }

                if ($menu->location_id !== null && (int) $menu->location_id !== (int) $location->id) {
                    throw new Exception("Menu '{$menu->name}' tidak tersedia untuk outlet {$location->name}.");
                }

                if (!$menu->is_available) {
                    throw new Exception("Menu '{$menu->name}' sedang tidak tersedia.");
                }

                $qty = (int) $item['qty'];
                $cartEntries[] = ['menu' => $menu, 'qty' => $qty];
                $unitPrice = (int) round($menu->price);
                $subtotal = $qty * $unitPrice;
                $totalAmount += $subtotal;

                $preparedLunchItems[] = [
                    'lunch_option_id' => $menu->id,
                    'quantity'        => $qty,
                    'unit_price'      => $unitPrice,
                    'subtotal'        => $subtotal,
                ];

                $midtransItems[] = [
                    'id'       => 'fnb-' . $menu->id,
                    'price'    => $unitPrice,
                    'quantity' => $qty,
                    'name'     => Str::limit($menu->name, 45),
                ];
            }

            if ($totalAmount <= 0) {
                throw new Exception("Total pesanan tidak valid.");
            }

            // Validasi agregat ketersediaan bahan baku resep dengan row lock (anti overselling concurrent)
            $inventory->validateCartStock($cartEntries, (int) $location->id, true);

            // Evaluasi voucher minuman customer (opsional) dengan current-read lock
            $voucherService = app(CafeVoucherService::class);
            $voucherDiscountInfo = null;
            $discountAmount = 0;
            $payableAmount = $totalAmount;

            if ($selectedVoucher && $lockedLocation) {
                $remaining = $voucherService->effectiveAvailableQuota($selectedVoucher, $lockedLocation, null, true);
                if ($remaining['user_available'] <= 0) {
                    throw new Exception('Kuota voucher minuman sudah habis atau masa berlaku berakhir.');
                }
                if ($remaining['effective_available'] <= 0) {
                    throw new Exception($remaining['pool_blocked_reason'] ?: 'Voucher tidak dapat diklaim di cabang ini atau kuota promo bulan ini sudah habis.');
                }

                $voucherDiscountInfo = $voucherService->previewDiscount(
                    $selectedVoucher,
                    $cartEntries,
                    $remaining['effective_available']
                );

                if ($voucherDiscountInfo['quota_used'] <= 0 || $voucherDiscountInfo['discount_amount'] <= 0) {
                    throw new Exception('Voucher yang dipilih tidak berlaku untuk item minuman di keranjang Anda.');
                }

                $discountAmount = $voucherDiscountInfo['discount_amount'];
                $payableAmount = $voucherDiscountInfo['payable_amount'];
            }

            // Generate order_id unik
            $orderId = 'CAFE-' . date('YmdHis') . '-' . strtoupper(Str::random(4));

            // Tentukan room & notes
            $roomId = null;
            $parentId = null;
            $modType = null;
            $deliveryNote = '';

            if ($validated['delivery_type'] === 'room_delivery') {
                if (empty($validated['booking_id'])) {
                    throw new Exception('Pilih ruangan / reservasi aktif Anda terlebih dahulu untuk pengiriman ke ruangan.');
                }

                $parentBooking = Transaction::where('id', $validated['booking_id'])
                    ->where('user_id', $user->id)
                    ->where('location_id', $location->id)
                    ->whereNull('parent_id')
                    ->where('status', 'settlement')
                    ->with(['room', 'contract'])
                    ->first();

                if (!$parentBooking || !$this->isPhysicalRoomActiveNow($parentBooking)) {
                    throw new Exception("Tidak ada booking ruangan yang sedang aktif pada jam ini di cabang {$location->name}. Silakan pesan ruangan terlebih dahulu atau ganti opsi menjadi Ambil di Bar (Pick Up).");
                }

                $roomId = $parentBooking->room_id;
                $parentId = $parentBooking->id;
                $modType = 'cafe_addon';
                $roomLabel = $parentBooking->room?->room_number
                    ? 'Ruang ' . $parentBooking->room->room_number
                    : null;
                $roomName = $roomLabel
                    ? ($parentBooking->room_type . ' - ' . $roomLabel)
                    : $parentBooking->room_type;
                $deliveryNote = "[Antar ke Ruangan: {$roomName}] ";
            } else {
                $deliveryNote = "[Dine-in / Ambil di Barista] ";
            }

            $finalNotes = $deliveryNote . ($validated['notes'] ?? '');
            $isZeroPayment = ($payableAmount <= 0 && $selectedVoucher !== null);

            // 1. Simpan Transaksi Utama
            $txAttributes = [
                'user_id'             => $user->id,
                'city_id'             => $location->city_id,
                'location_id'         => $location->id,
                'room_id'             => $roomId,
                'city'                => $location->city?->name ?? 'Jakarta',
                'room_type'           => 'Cafe Order',
                'paket'               => 'cafe',
                'nama_lengkap'        => $user->name,
                'email'               => $user->email,
                'phone'               => $user->telephone ?? $user->phone ?? '-',
                'order_id'            => $orderId,
                'gross_amount'        => $payableAmount,
                'lunch_total'         => $totalAmount,
                'parent_id'           => $parentId,
                'modification_type'   => $modType,
                'additional_notes'    => $finalNotes,
                'notes'               => $finalNotes,
                'status'              => $isZeroPayment ? 'settlement' : 'pending',
                'transaction_time'    => now(),
                'expired_at'          => $isZeroPayment ? null : now()->addHours(2),
                'is_read'             => false,
            ];
            if ($isZeroPayment) {
                $txAttributes['payment_type'] = 'cafe_voucher';
                if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'cafe_kitchen_status')) {
                    $txAttributes['cafe_kitchen_status'] = 'processing';
                }
            }
            if ($discountAmount > 0 && \Illuminate\Support\Facades\Schema::hasColumn('transactions', 'bonus_discount')) {
                $txAttributes['bonus_discount'] = $discountAmount;
            }
            $transaction = Transaction::create($txAttributes);

            // 2. Simpan Item Menu ke transaction_lunches
            foreach ($preparedLunchItems as $lunchData) {
                $transaction->lunches()->create($lunchData);
            }

            // 2b. Catat klaim voucher bila dipakai
            if ($selectedVoucher && $voucherDiscountInfo) {
                $itemNamesSummary = collect($cartEntries)
                    ->map(fn ($entry) => $entry['qty'] . 'x ' . $entry['menu']->name)
                    ->implode(', ');

                CafeVoucherClaim::create([
                    'user_cafe_voucher_id' => $selectedVoucher->id,
                    'cafe_transaction_id'  => $transaction->id,
                    'location_id'          => $location->id,
                    'admin_id'             => null,
                    'claim_channel'        => 'customer',
                    'quota_unit'           => $selectedVoucher->quota_unit,
                    'quota_used'           => $voucherDiscountInfo['quota_used'],
                    'discount_amount'      => $discountAmount,
                    'claim_date'           => now()->toDateString(),
                    'status'               => $isZeroPayment ? 'confirmed' : 'pending',
                    'notes'                => $itemNamesSummary,
                ]);

                if ($isZeroPayment) {
                    $voucherService->applyConfirmedQuotaUsage($selectedVoucher, $voucherDiscountInfo['quota_used'], now());
                }
            }

            if ($isZeroPayment) {
                $inventory->deductForSettledOrder($transaction);
                DB::commit();

                return response()->json([
                    'success'      => true,
                    'zero_payment' => true,
                    'message'      => 'Klaim voucher minuman berhasil! Pesanan langsung masuk antrean barista.',
                    'order_id'     => $orderId,
                    'gross_amount' => 0,
                ]);
            }

            // Siapkan payload Midtrans sebelum melepas DB lock
            if ($discountAmount > 0 && $selectedVoucher) {
                $midtransItems[] = [
                    'id'       => 'voucher-' . $selectedVoucher->id,
                    'price'    => -$discountAmount,
                    'quantity' => 1,
                    'name'     => 'Voucher Minuman Cafe',
                ];
            }

            $midtransParams = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => $payableAmount,
                ],
                'customer_details' => [
                    'first_name' => $user->name,
                    'email'      => $user->email,
                    'phone'      => $user->telephone ?? $user->phone ?? '',
                ],
                'item_details' => $midtransItems,
            ];

            // Commit transaksi pending + klaim pending dulu agar DB row lock tidak ditahan selama network I/O ke Midtrans
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating cafe order: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pesanan: ' . $e->getMessage(),
            ], 422);
        }

        // 3. Generate Midtrans Snap Token di luar DB lock; bila gagal, batalkan tx pending agar klaim voucher dilepas kembali
        try {
            $snapToken = app()->environment('testing')
                ? 'TEST-SNAP-' . $orderId
                : Snap::getSnapToken($midtransParams);
            $transaction->update(['snap_token' => $snapToken]);

            Log::info('Cafe order created successfully', [
                'transaction_id' => $transaction->id,
                'order_id'       => $orderId,
                'total'          => $payableAmount,
                'user_id'        => $user->id,
            ]);

            return response()->json([
                'success'      => true,
                'zero_payment' => false,
                'message'      => 'Pesanan berhasil dibuat. Membuka pembayaran...',
                'snap_token'   => $snapToken,
                'order_id'     => $orderId,
                'gross_amount' => $payableAmount,
            ]);
        } catch (Exception $e) {
            try {
                $transaction->update(['status' => 'cancel']);
            } catch (\Throwable $cleanupErr) {
                Log::warning('Gagal merilis transaksi cafe pending pasca gagal Snap token', [
                    'transaction_id' => $transaction->id,
                    'error'          => $cleanupErr->getMessage(),
                ]);
            }

            Log::error('Error generating Midtrans Snap token for cafe order: ' . $e->getMessage(), [
                'user_id'        => $user->id,
                'transaction_id' => $transaction->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungkan ke layanan pembayaran Midtrans. Kuota voucher Anda telah dikembalikan, silakan coba lagi.',
            ], 502);
        }
    }

    /**
     * Cek apakah transaksi adalah reservasi ruangan fisik yang sedang aktif pada jam sekarang.
     * Mengecualikan Virtual Office, Cafe Order, dan layanan non-ruangan serta jadwal yang belum mulai / sudah berakhir.
     */
    private function isPhysicalRoomActiveNow(Transaction $booking, ?Carbon $now = null): bool
    {
        if ($booking->status !== 'settlement' || $booking->parent_id !== null) {
            return false;
        }

        $roomTypeLower = strtolower(trim((string) $booking->room_type));
        if ($roomTypeLower === '' ||
            str_contains($roomTypeLower, 'virtual office') ||
            str_contains($roomTypeLower, 'cafe') ||
            str_contains($roomTypeLower, 'legalitas') ||
            str_contains($roomTypeLower, 'notaris')
        ) {
            return false;
        }

        $now = $now ? $now->copy()->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $todayStart = $now->copy()->startOfDay();
        $startDateRef = $booking->booking_date ?: $booking->contract_date;
        if (!$startDateRef) {
            return false;
        }

        $startDate = Carbon::parse($startDateRef, 'Asia/Jakarta')->startOfDay();
        $paket = strtolower(trim((string) ($booking->paket ?? '')));

        // Hitung tanggal berakhir reservasi (untuk harian/mingguan/bulanan/tahunan/Private Office)
        if (!empty($booking->custom_end_date)) {
            $endDate = Carbon::parse($booking->custom_end_date, 'Asia/Jakarta')->endOfDay();
        } elseif ($booking->contract && !empty($booking->contract->end_date)) {
            $endDate = Carbon::parse($booking->contract->end_date, 'Asia/Jakarta')->endOfDay();
        } elseif ((int) ($booking->tahun ?? 0) > 0) {
            $endDate = $startDate->copy()->addYears((int) $booking->tahun)->subDay()->endOfDay();
        } elseif ((int) ($booking->bulan ?? 0) > 0) {
            $endDate = $startDate->copy()->addMonths((int) $booking->bulan)->subDay()->endOfDay();
        } elseif ((int) ($booking->minggu ?? 0) > 0) {
            $endDate = $startDate->copy()->addWeeks((int) $booking->minggu)->subDay()->endOfDay();
        } elseif ((int) ($booking->hari ?? 0) > 1) {
            $endDate = $startDate->copy()->addDays((int) $booking->hari - 1)->endOfDay();
        } elseif (in_array($paket, ['yearly', 'year', 'tahunan'], true)) {
            $endDate = $startDate->copy()->addYear()->subDay()->endOfDay();
        } elseif (in_array($paket, ['monthly', 'month', 'bulanan'], true)) {
            $endDate = $startDate->copy()->addMonth()->subDay()->endOfDay();
        } else {
            $endDate = $startDate->copy()->endOfDay();
        }

        if ($todayStart->lt($startDate) || $now->gt($endDate)) {
            return false;
        }

        // Jika booking punya jam mulai spesifik dan berdurasi jam (misal Meeting Room / Event Space / Coworking per jam),
        // pastikan waktu saat ini berada dalam rentang [start_time - 15 menit, start_time + jam].
        if (!empty($booking->start_time) && (int) ($booking->jam ?? 0) > 0) {
            try {
                $timeStr = trim((string) $booking->start_time);
                $slotStart = Carbon::parse($startDate->toDateString() . ' ' . $timeStr, 'Asia/Jakarta');
                $slotEnd = $slotStart->copy()->addHours((int) $booking->jam);
                $slotAllowedStart = $slotStart->copy()->subMinutes(15);

                return $now->between($slotAllowedStart, $slotEnd);
            } catch (\Throwable $e) {
                return false;
            }
        }

        return true;
    }
}
