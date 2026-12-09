<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Transaction;
use App\Models\Room;
use App\Models\LunchOption;
use App\Traits\RoomAvailabilityTrait;
use Midtrans\Config;
use Midtrans\Snap;
use Carbon\Carbon;
use Exception;

class BookingHistoryController extends Controller
{
    use RoomAvailabilityTrait;

    public const MAX_PAYMENT_METHOD_CHANGES = 3;

    public function __construct()
    {
        try {
            Config::$serverKey    = config('midtrans.server_key');
            Config::$isProduction = config('midtrans.is_production');
            Config::$isSanitized  = true;
            Config::$is3ds        = true;
        } catch (Exception $e) {
            Log::error('Midtrans configuration error in BookingHistoryController: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan Halaman Riwayat Pemesanan Customer
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $statusFilter = $request->input('status', 'all');
        $searchQuery  = $request->input('search');
        $today        = Carbon::today('Asia/Jakarta')->toDateString();

        // Query utama: ambil transaksi milik customer login (kecuali child modifikasi sewa; Cafe Order antar ruangan tetap tampil mandiri)
        $query = Transaction::where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('parent_id')
                  ->orWhere('room_type', 'Cafe Order');
            })
            ->with(['room', 'location', 'city', 'invoice', 'children' => function($q) {
                $q->where('room_type', '!=', 'Cafe Order')
                  ->orderBy('created_at', 'desc');
            }])
            ->orderBy('created_at', 'desc');

        // Filter status yang akurat:
        // 'active'    = lunas dan jadwal hari ini / mendatang (atau belum lewat)
        // 'pending'   = menunggu pembayaran
        // 'completed' = lunas tapi jadwal sudah lewat, atau status dibatalkan/expired/gagal
        if ($statusFilter === 'active') {
            $query->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                  ->where(function($q) use ($today) {
                      $q->whereNull('booking_date')
                        ->orWhere('booking_date', '>=', $today);
                  });
        } elseif ($statusFilter === 'pending') {
            $query->where('status', 'pending');
        } elseif ($statusFilter === 'completed') {
            $query->where(function($q) use ($today) {
                $q->whereIn('status', ['expire', 'expired', 'cancel', 'cancelled', 'deny', 'failed'])
                  ->orWhere(function($q2) use ($today) {
                      $q2->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                         ->where('booking_date', '<', $today);
                  });
            });
        }

        // Search query
        if (!empty($searchQuery)) {
            $query->where(function($q) use ($searchQuery) {
                $q->where('order_id', 'LIKE', "%{$searchQuery}%")
                  ->orWhere('room_type', 'LIKE', "%{$searchQuery}%")
                  ->orWhereHas('location', function($lq) use ($searchQuery) {
                      $lq->where('name', 'LIKE', "%{$searchQuery}%");
                  })
                  ->orWhereHas('city', function($cq) use ($searchQuery) {
                      $cq->where('name', 'LIKE', "%{$searchQuery}%");
                  });
            });
        }

        $transactions = $query->paginate(10)->appends($request->all());

        // Stat ringkasan (Query count langsung ke DB agar cepat dan hemat memori)
        $baseQuery = Transaction::where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('parent_id')
                  ->orWhere('room_type', 'Cafe Order');
            });
        $stats = [
            'total'     => (clone $baseQuery)->count(),
            'active'    => (clone $baseQuery)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where(function($q) use ($today) {
                    $q->whereNull('booking_date')
                      ->orWhere('booking_date', '>=', $today);
                })->count(),
            'pending'   => (clone $baseQuery)->where('status', 'pending')->count(),
            'completed' => (clone $baseQuery)
                ->where(function($q) use ($today) {
                    $q->whereIn('status', ['expire', 'expired', 'cancel', 'cancelled', 'deny', 'failed'])
                      ->orWhere(function($q2) use ($today) {
                          $q2->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                             ->where('booking_date', '<', $today);
                      });
                })->count(),
        ];

        return view('layouts.dashboard.history', compact('transactions', 'stats', 'statusFilter', 'searchQuery', 'user'));
    }

    /**
     * Handle Perpanjangan Masa Sewa (Tambah Durasi)
     */
    public function extend(Request $request, $id)
    {
        $request->validate([
            'additional_duration' => 'required|integer|min:1',
        ]);

        $parentTransaction = Transaction::where('user_id', Auth::id())
            ->where('id', $id)
            ->firstOrFail();

        // Virtual office tidak diperpanjang lewat jam ruangan (menggunakan mekanisme kontrak/addendum)
        if ($parentTransaction->room_type === 'Virtual Office') {
            return response()->json([
                'success' => false,
                'message' => 'Layanan Virtual Office diperpanjang melalui menu Kontrak (Addendum).',
            ], 422);
        }

        if (!in_array($parentTransaction->status, ['settlement', 'capture', 'paid', 'success'])) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya transaksi aktif / lunas yang dapat diperpanjang.',
            ], 422);
        }

        $currentEnd = $this->getBookingEndTime($parentTransaction);
        if ($currentEnd->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Waktu sewa pemesanan ini sudah selesai. Silakan lakukan pemesanan baru.',
            ], 422);
        }

        $additionalDuration = (int) $request->additional_duration;
        $paket = strtolower($parentTransaction->paket ?? 'hourly');

        // Hitung estimasi harga unit tambahan berdasarkan murni biaya sewa awal (tanpa catering & deposit)
        $unitPrice = (int) round($this->calculateUnitPrice($parentTransaction));
        if ($unitPrice <= 0) {
            $unitPrice = 100000;
        }
        $amount = $additionalDuration * $unitPrice; // integer eksak agar tidak ada rounding error Midtrans

        // Susun durasi baru untuk child transaction
        $durationArr = [
            'jam'    => 0,
            'hari'   => 0,
            'minggu' => 0,
            'bulan'  => 0,
            'tahun'  => 0,
        ];

        switch ($paket) {
            case 'hourly':  $durationArr['jam'] = $additionalDuration; break;
            case 'daily':   $durationArr['hari'] = $additionalDuration; break;
            case 'weekly':  $durationArr['minggu'] = $additionalDuration; break;
            case 'monthly': $durationArr['bulan'] = $additionalDuration; break;
            case 'yearly':  $durationArr['tahun'] = $additionalDuration; break;
            default:        $durationArr['jam'] = $additionalDuration; break;
        }

        $extStart = $currentEnd->copy();
        $extEnd   = $this->calcBookingEnd($paket, $durationArr, $extStart);

        // Cek konflik ketersediaan jika room_id ada
        if ($parentTransaction->room_id && in_array($parentTransaction->room_type, ['Meeting Room', 'Event Space', 'Coworking Space', 'Private Office'])) {
            $conflict = $this->checkOverlapForRoom($parentTransaction->room_id, $extStart, $extEnd, null, $parentTransaction->id);
            if ($conflict) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, waktu perpanjangan yang dipilih bentrok dengan jadwal pemesanan lain.',
                ], 409);
            }
        }

        DB::beginTransaction();
        try {
            $orderId = 'EXT-' . Str::upper(Str::random(6)) . '-' . time();

            // Batalkan transaksi pending perpanjangan sebelumnya dari parent ini agar tidak menumpuk
            Transaction::where('parent_id', $parentTransaction->id)
                ->where('modification_type', 'extension')
                ->where('status', 'pending')
                ->update(['status' => 'expire']);

            $childTransaction = Transaction::create([
                'parent_id'           => $parentTransaction->id,
                'modification_type'   => 'extension',
                'user_id'             => Auth::id(),
                'city_id'             => $parentTransaction->city_id,
                'location_id'         => $parentTransaction->location_id,
                'room_id'             => $parentTransaction->room_id,
                'city'                => $parentTransaction->city,
                'room_type'           => $parentTransaction->room_type,
                'jumlah_orang'        => $parentTransaction->jumlah_orang,
                'booking_date'        => $extStart->format('Y-m-d'),
                'start_time'          => $extStart->format('H:i'),
                'paket'               => $parentTransaction->paket,
                'jam'                 => $durationArr['jam'],
                'hari'                => $durationArr['hari'],
                'minggu'              => $durationArr['minggu'],
                'bulan'               => $durationArr['bulan'],
                'tahun'               => $durationArr['tahun'],
                'service_category_id' => $parentTransaction->service_category_id,
                'phone'               => $parentTransaction->phone,
                'nama_lengkap'        => $parentTransaction->nama_lengkap,
                'email'               => $parentTransaction->email,
                'order_id'            => $orderId,
                'gross_amount'        => $amount,
                'status'              => 'pending',
                'transaction_time'    => now(),
                'expired_at'          => now()->addHours((int) config('midtrans.snap_expiry_hours', 24)),
                'additional_notes'    => "Perpanjangan durasi +{$additionalDuration} (" . ucfirst($paket) . ")",
            ]);

            $cleanName = Str::limit('Perpanjang ' . $parentTransaction->room_type . " (+{$additionalDuration})", 50);

            // Generate Snap Token Midtrans
            $midtransParams = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => [
                    'first_name' => $parentTransaction->nama_lengkap,
                    'email'      => $parentTransaction->email,
                    'phone'      => $parentTransaction->phone,
                ],
                'item_details' => [
                    [
                        'id'       => (string) $parentTransaction->id,
                        'price'    => $unitPrice,
                        'quantity' => $additionalDuration,
                        'name'     => $cleanName,
                    ]
                ],
                'expiry' => [
                    'start_time' => now()->format('Y-m-d H:i:s O'),
                    'unit'       => 'hour',
                    'duration'   => (int) config('midtrans.snap_expiry_hours', 24),
                ],
            ];

            $snapToken = Snap::getSnapToken($midtransParams);
            $childTransaction->update(['snap_token' => $snapToken]);

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => 'Transaksi perpanjangan berhasil dibuat.',
                'snap_token'   => $snapToken,
                'order_id'     => $orderId,
                'gross_amount' => $amount,
                'child_id'     => $childTransaction->id,
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error extending booking: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses perpanjangan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle Reschedule (Perubahan Jadwal)
     * Tidak ada biaya tambahan jika hanya ubah jadwal/ruangan (sesuai arahan user).
     */
    public function reschedule(Request $request, $id)
    {
        $request->validate([
            'new_booking_date' => 'required|date|after_or_equal:today',
            'new_start_time'   => 'required|string',
        ]);

        $transaction = Transaction::where('user_id', Auth::id())
            ->where('id', $id)
            ->firstOrFail();

        if ($transaction->room_type === 'Virtual Office') {
            return response()->json([
                'success' => false,
                'message' => 'Layanan Virtual Office tidak memerlukan perubahan jadwal jam atau ruangan.',
            ], 422);
        }

        if (!in_array($transaction->status, ['settlement', 'capture', 'paid', 'success'])) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya transaksi aktif / lunas yang dapat di-reschedule.',
            ], 422);
        }

        // Format waktu mulai baru (HH:mm)
        $newTimeClean = date('H:i', strtotime($request->new_start_time));
        $newDate      = $request->new_booking_date;
        $newStart     = Carbon::parse("{$newDate} {$newTimeClean}", 'Asia/Jakarta');

        // Validasi: Waktu baru tidak boleh sudah lewat dari saat ini
        if ($newStart->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal baru tidak boleh di waktu yang sudah terlewat.',
            ], 422);
        }

        // Validasi: Waktu booking lama tidak boleh sudah dimulai/berlalu
        $oldDateStr = $transaction->booking_date ? $transaction->booking_date->format('Y-m-d') : '';
        $oldTimeStr = $transaction->start_time ? date('H:i', strtotime($transaction->start_time)) : '09:00';
        $currentStart = Carbon::parse("{$oldDateStr} {$oldTimeStr}", 'Asia/Jakarta');

        if ($currentStart->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Perubahan jadwal hanya dapat dilakukan sebelum waktu pemesanan dimulai.',
            ], 422);
        }

        $paket = strtolower($transaction->paket ?? 'hourly');
        $durations = [
            'jam'    => $transaction->jam ?? 1,
            'hari'   => $transaction->hari ?? 1,
            'minggu' => $transaction->minggu ?? 1,
            'bulan'  => $transaction->bulan ?? 1,
            'tahun'  => $transaction->tahun ?? 1,
        ];

        // Cek bentrok ketersediaan di waktu baru
        if ($transaction->room_id) {
            $newEnd = $this->calcBookingEnd($paket, $durations, $newStart);

            $conflict = $this->checkOverlapForRoom($transaction->room_id, $newStart, $newEnd, $transaction->id, $transaction->id);
            if ($conflict) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, jadwal baru yang dipilih sudah terisi oleh pemesanan lain.',
                ], 409);
            }
        }

        // Langsung update jadwal tanpa biaya tambahan (bebas biaya reschedule)
        $oldDate = $transaction->booking_date ? $transaction->booking_date->format('Y-m-d') : '-';
        $oldTime = $transaction->start_time ? date('H:i', strtotime($transaction->start_time)) : '-';

        $transaction->update([
            'booking_date'     => $newDate,
            'start_time'       => $newTimeClean,
            'additional_notes' => trim(($transaction->additional_notes ?? '') . " | Rescheduled dari {$oldDate} {$oldTime} ke {$newDate} {$newTimeClean} pada " . now()->format('Y-m-d H:i')),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal pemesanan berhasil diperbarui tanpa biaya tambahan.',
        ]);
    }

    /**
     * Handle Penambahan Orang saat Acara (Khusus Meeting Room & Event Space)
     */
    public function addParticipants(Request $request, $id)
    {
        $request->validate([
            'additional_people' => 'required|integer|min:1',
        ]);

        $parentTransaction = Transaction::where('user_id', Auth::id())
            ->where('id', $id)
            ->firstOrFail();

        if (!in_array($parentTransaction->room_type, ['Meeting Room', 'Event Space'])) {
            return response()->json([
                'success' => false,
                'message' => 'Penambahan orang hanya berlaku untuk Meeting Room dan Event Space.',
            ], 422);
        }

        if (!in_array($parentTransaction->status, ['settlement', 'capture', 'paid', 'success'])) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya transaksi aktif / lunas yang dapat menambah peserta.',
            ], 422);
        }

        $currentBookingEnd = $this->getBookingEndTime($parentTransaction);
        if ($currentBookingEnd->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Waktu acara pemesanan ini sudah berlalu. Penambahan peserta hanya dapat dilakukan sebelum acara selesai.',
            ], 422);
        }

        $additionalPeople = (int) $request->additional_people;
        $currentPeople    = (int) ($parentTransaction->jumlah_orang ?? 1);
        $newTotalPeople   = $currentPeople + $additionalPeople;

        // Validasi Kapasitas Ruangan
        if ($parentTransaction->room_id) {
            $room = Room::find($parentTransaction->room_id);
            if ($room && !empty($room->capacity) && $newTotalPeople > $room->capacity) {
                return response()->json([
                    'success' => false,
                    'message' => "Jumlah total peserta ({$newTotalPeople} orang) melebihi kapasitas maksimum ruangan ({$room->capacity} orang).",
                ], 422);
            }
        }

        $durationHours = max(1, (int) ($parentTransaction->jam ?? 1));
        
        // Murni sewa awal (tanpa catering / deposit)
        $baseRent = (float) $parentTransaction->gross_amount;
        if (!empty($parentTransaction->deposit)) $baseRent -= (float) $parentTransaction->deposit;
        if (!empty($parentTransaction->lunch_total)) $baseRent -= (float) $parentTransaction->lunch_total;
        $baseRent = max(0, $baseRent);

        if ($parentTransaction->room_type === 'Event Space') {
            $ratePerPerson = ($currentPeople > 0) ? ($baseRent / $currentPeople) : 100000;
            $amount = (int) round($additionalPeople * $ratePerPerson);
        } else {
            // Meeting Room
            $ratePerPersonPerHour = 50000;
            if ($currentPeople > 0 && $durationHours > 0) {
                $calculatedRate = $baseRent / ($currentPeople * $durationHours);
                if ($calculatedRate > 0) {
                    $ratePerPersonPerHour = $calculatedRate;
                }
            }
            $amount = (int) round($additionalPeople * $durationHours * $ratePerPersonPerHour);
        }

        if ($amount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung biaya penambahan peserta.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $orderId = 'ADD-PAX-' . Str::upper(Str::random(6)) . '-' . time();

            // Batalkan transaksi pending penambahan peserta sebelumnya dari parent ini agar tidak menumpuk
            Transaction::where('parent_id', $parentTransaction->id)
                ->where('modification_type', 'add_participants')
                ->where('status', 'pending')
                ->update(['status' => 'expire']);

            $childTransaction = Transaction::create([
                'parent_id'           => $parentTransaction->id,
                'modification_type'   => 'add_participants',
                'user_id'             => Auth::id(),
                'city_id'             => $parentTransaction->city_id,
                'location_id'         => $parentTransaction->location_id,
                'room_id'             => $parentTransaction->room_id,
                'city'                => $parentTransaction->city,
                'room_type'           => $parentTransaction->room_type,
                'jumlah_orang'        => $additionalPeople,
                'booking_date'        => $parentTransaction->booking_date,
                'start_time'          => $parentTransaction->start_time,
                'paket'               => $parentTransaction->paket,
                'jam'                 => $parentTransaction->jam,
                'hari'                => $parentTransaction->hari,
                'service_category_id' => ($newTotalPeople > 6 && $parentTransaction->room_type === 'Meeting Room') ? 2 : $parentTransaction->service_category_id,
                'phone'               => $parentTransaction->phone,
                'nama_lengkap'        => $parentTransaction->nama_lengkap,
                'email'               => $parentTransaction->email,
                'order_id'            => $orderId,
                'gross_amount'        => $amount,
                'status'              => 'pending',
                'transaction_time'    => now(),
                'expired_at'          => now()->addHours((int) config('midtrans.snap_expiry_hours', 24)),
                'additional_notes'    => "Penambahan peserta +{$additionalPeople} orang (Total baru: {$newTotalPeople} orang)",
            ]);

            $cleanRoom = Str::limit($parentTransaction->room_type, 15);
            $cleanName = Str::limit("Tambah Peserta ({$cleanRoom}) +{$additionalPeople} org", 50);

            $midtransParams = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => [
                    'first_name' => $parentTransaction->nama_lengkap,
                    'email'      => $parentTransaction->email,
                    'phone'      => $parentTransaction->phone,
                ],
                'item_details' => [
                    [
                        'id'       => (string) $parentTransaction->id,
                        'price'    => $amount,
                        'quantity' => 1,
                        'name'     => $cleanName,
                    ]
                ],
                'expiry' => [
                    'start_time' => now()->format('Y-m-d H:i:s O'),
                    'unit'       => 'hour',
                    'duration'   => (int) config('midtrans.snap_expiry_hours', 24),
                ],
            ];

            $snapToken = Snap::getSnapToken($midtransParams);
            $childTransaction->update(['snap_token' => $snapToken]);

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => 'Transaksi penambahan peserta berhasil dibuat.',
                'snap_token'   => $snapToken,
                'order_id'     => $orderId,
                'gross_amount' => $amount,
                'child_id'     => $childTransaction->id,
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error adding participants: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses penambahan peserta: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cek dan Sinkronisasi Status Pembayaran Transaksi secara Langsung ke Midtrans API
     */
    public function checkPaymentStatus(Request $request, $id)
    {
        $transaction = Transaction::where('user_id', Auth::id())
            ->where(function($q) use ($id) {
                $q->where('id', $id)
                  ->orWhere('parent_id', $id);
            })
            ->orderByRaw("CASE WHEN id = ? THEN 0 ELSE 1 END", [$id])
            ->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        try {
            Config::$serverKey    = config('midtrans.server_key');
            Config::$isProduction = config('midtrans.is_production');

            // 1. Jika transaksi induk memiliki child pending, periksa status child terlebih dahulu
            $pendingChildren = Transaction::where('parent_id', $transaction->id)
                ->where('status', 'pending')
                ->get();

            $childSettled = false;

            foreach ($pendingChildren as $child) {
                try {
                    $status = \Midtrans\Transaction::status($child->order_id);
                    $txStatus = $status->transaction_status ?? null;
                    $fraudStatus = $status->fraud_status ?? null;
                    $paymentType = $status->payment_type ?? null;

                    if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus !== 'challenge')) {
                        $didSettleChild = DB::transaction(function () use ($child, $paymentType) {
                            $lockedChild = Transaction::withoutGlobalScopes()
                                ->whereKey($child->id)
                                ->lockForUpdate()
                                ->first();

                            if (!$lockedChild || $lockedChild->status === 'settlement') {
                                return false;
                            }

                            $lockedChild->status = 'settlement';
                            if ($paymentType) {
                                $lockedChild->payment_type = $paymentType;
                            }
                            $lockedChild->save();
                            $this->handleModificationSettlement($lockedChild);
                            return true;
                        });
                        if ($didSettleChild) {
                            $childSettled = true;
                        }
                    } elseif (in_array($txStatus, ['expire', 'cancel', 'deny'])) {
                        DB::transaction(function () use ($child, $txStatus) {
                            $lockedChild = Transaction::withoutGlobalScopes()
                                ->whereKey($child->id)
                                ->lockForUpdate()
                                ->first();

                            if ($lockedChild && $lockedChild->status !== 'settlement') {
                                $lockedChild->status = $txStatus;
                                $lockedChild->save();
                            }
                        });
                    }
                } catch (Exception $e) {
                    // Abaikan jika child belum pernah checkout di Midtrans
                }
            }

            // 2. Cek status transaksi utama / transaksi yang diminta
            $status = \Midtrans\Transaction::status($transaction->order_id);
            $transactionStatus = $status->transaction_status ?? null;
            $fraudStatus       = $status->fraud_status ?? null;
            $paymentType       = $status->payment_type ?? null;

            $newStatus = $transaction->status;

            switch ($transactionStatus) {
                case 'capture':
                    $newStatus = ($fraudStatus === 'challenge') ? 'challenge' : 'settlement';
                    break;
                case 'settlement':
                    $newStatus = 'settlement';
                    break;
                case 'pending':
                    $newStatus = 'pending';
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
            }

            $transaction = DB::transaction(function () use ($transaction, $newStatus, $paymentType) {
                $lockedTx = Transaction::withoutGlobalScopes()
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->first() ?? $transaction;

                // Jangan pernah menurunkan status transaksi yang sudah settlement
                if ($lockedTx->status === 'settlement') {
                    return $lockedTx;
                }

                $wasSettled = $lockedTx->status === 'settlement';
                $isPoManaged = app(\App\Services\PrivateOffice\LeaseService::class)->handles($lockedTx);

                $lockedTx->status = $newStatus;
                if ($paymentType) {
                    $lockedTx->payment_type = $paymentType;
                }

                if ($isPoManaged) {
                    $lockedTx->saveQuietly();
                    if ($newStatus === 'settlement' && !$wasSettled) {
                        $lockedTx->invoice?->update(['status' => 'settlement']);
                        app(\App\Services\PrivateOffice\LeaseService::class)->settle($lockedTx);
                    }
                } else {
                    $lockedTx->save();
                    // Jika transaksi adalah child dan BARU pertama kali lunas, sinkronkan ke parent (idempotent)
                    if (!$wasSettled && $newStatus === 'settlement' && $lockedTx->parent_id) {
                        $this->handleModificationSettlement($lockedTx);
                    }
                }

                return $lockedTx;
            });

            $isLunas = in_array($transaction->status, ['settlement', 'capture', 'paid', 'success']);

            return response()->json([
                'success'       => true,
                'status'        => $transaction->status,
                'payment_type'  => $transaction->payment_type,
                'is_settlement' => $isLunas,
                'child_settled' => $childSettled,
                'message'       => $isLunas
                    ? 'Pembayaran berhasil dikonfirmasi: Lunas / Settlement!'
                    : ($transaction->status === 'pending'
                        ? 'Status saat ini masih Menunggu Pembayaran di Midtrans.'
                        : 'Status transaksi: ' . ucfirst($transaction->status)),
            ]);

        } catch (Exception $e) {
            Log::error('Check payment status error: ' . $e->getMessage(), ['id' => $id]);
            return response()->json([
                'success' => false,
                'message' => 'Status belum diperbarui di Midtrans: ' . $e->getMessage(),
                'current_status' => $transaction->status,
            ], 500);
        }
    }

    /**
     * Ganti Metode Pembayaran Midtrans untuk transaksi pending.
     *
     * Alur aman:
     * 1. Validasi kepemilikan (anti-IDOR 403), status pending, batas revisi (maks 3x), dan validitas tanggal.
     * 2. Pull-check status Midtrans untuk mencegah double-payment jika ternyata sudah lunas.
     * 3. Batalkan order_id lama di Midtrans (jika masih pending), lalu buat order_id revisi (-R1..-R3) & snap_token baru
     *    pada baris transaksi yang sama (relasi Invoice / CafeVoucherClaim / Contract tetap mengikat ke transaction_id).
     */
    public function changePaymentMethod(Request $request, $id)
    {
        $ownerCheck = Transaction::withoutGlobalScopes()->find($id);
        if (!$ownerCheck) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        if ((int) $ownerCheck->user_id !== (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke transaksi ini.',
            ], 403);
        }

        try {
            Config::$serverKey    = config('midtrans.server_key');
            Config::$isProduction = config('midtrans.is_production');
            Config::$isSanitized  = true;
            Config::$is3ds        = true;

            $result = DB::transaction(function () use ($id) {
                $transaction = Transaction::withoutGlobalScopes()
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (!$transaction) {
                    return ['http' => 404, 'payload' => ['success' => false, 'message' => 'Transaksi tidak ditemukan.']];
                }

                if ($transaction->status !== 'pending') {
                    return [
                        'http' => 422,
                        'payload' => [
                            'success' => false,
                            'message' => 'Hanya transaksi berstatus Menunggu Pembayaran yang dapat mengganti metode bayar.',
                        ],
                    ];
                }

                if ((int) $transaction->gross_amount <= 0 || empty($transaction->snap_token)) {
                    return [
                        'http' => 422,
                        'payload' => [
                            'success' => false,
                            'message' => 'Transaksi ini tidak menggunakan pembayaran online Midtrans Snap.',
                        ],
                    ];
                }

                if (!empty($transaction->expired_at) && Carbon::parse($transaction->expired_at)->isPast()) {
                    return [
                        'http' => 422,
                        'payload' => [
                            'success' => false,
                            'message' => 'Waktu pembayaran transaksi ini sudah berakhir. Silakan buat pemesanan baru.',
                        ],
                    ];
                }

                if ($transaction->room_type !== 'Cafe Order' && !empty($transaction->booking_date)) {
                    $bookingDate = Carbon::parse($transaction->booking_date)->startOfDay();
                    if ($bookingDate->lt(Carbon::today('Asia/Jakarta'))) {
                        return [
                            'http' => 422,
                            'payload' => [
                                'success' => false,
                                'message' => 'Tanggal booking sudah lewat. Silakan buat pemesanan baru.',
                            ],
                        ];
                    }
                }

                [$baseOrderId, $currentRev] = self::parsePaymentRevision((string) $transaction->order_id);
                if ($currentRev >= self::MAX_PAYMENT_METHOD_CHANGES) {
                    return [
                        'http' => 422,
                        'payload' => [
                            'success' => false,
                            'message' => 'Batas maksimal ganti metode pembayaran (' . self::MAX_PAYMENT_METHOD_CHANGES . 'x) telah tercapai. Silakan selesaikan pembayaran saat ini atau buat pesanan baru.',
                        ],
                    ];
                }

                $oldOrderId = (string) $transaction->order_id;
                $isNotFoundException = static function (Exception $e): bool {
                    $msg = strtolower($e->getMessage());
                    return (int) $e->getCode() === 404
                        || str_contains($msg, '404')
                        || str_contains($msg, "doesn't exist")
                        || str_contains($msg, 'not found');
                };

                $settleLockedTransaction = function (Transaction $tx, ?string $remotePaymentType) {
                    $isPoManaged = app(\App\Services\PrivateOffice\LeaseService::class)->handles($tx);
                    $tx->status = 'settlement';
                    if (!empty($remotePaymentType)) {
                        $tx->payment_type = $remotePaymentType;
                    }
                    if ($isPoManaged) {
                        $tx->saveQuietly();
                        $tx->invoice?->update(['status' => 'settlement']);
                        app(\App\Services\PrivateOffice\LeaseService::class)->settle($tx);
                    } else {
                        $tx->save();
                        if ($tx->parent_id) {
                            $this->handleModificationSettlement($tx);
                        }
                    }
                };

                // 1. Pull-check ke Midtrans terlebih dahulu (anti double-pay, fail-closed untuk error non-404)
                $remoteStatus = null;
                $remoteFraud = null;
                $remotePaymentType = null;
                try {
                    $remote = $this->midtransStatus($oldOrderId);
                    $remoteStatus = is_object($remote)
                        ? ($remote->transaction_status ?? null)
                        : ($remote['transaction_status'] ?? null);
                    $remoteFraud = is_object($remote)
                        ? ($remote->fraud_status ?? null)
                        : ($remote['fraud_status'] ?? null);
                    $remotePaymentType = is_object($remote)
                        ? ($remote->payment_type ?? null)
                        : ($remote['payment_type'] ?? null);
                } catch (Exception $e) {
                    if (!$isNotFoundException($e)) {
                        Log::warning('[ChangePaymentMethod] Midtrans status check failed (non-404)', [
                            'order_id' => $oldOrderId,
                            'reason'   => $e->getMessage(),
                        ]);
                        return [
                            'http' => 502,
                            'payload' => [
                                'success' => false,
                                'message' => 'Gagal memverifikasi status pembayaran ke Midtrans. Silakan coba lagi sebentar.',
                            ],
                        ];
                    }

                    // 404 wajar jika customer belum sempat memilih metode di Snap
                    Log::info('[ChangePaymentMethod] Midtrans status check skipped/not found', [
                        'order_id' => $oldOrderId,
                        'reason'   => $e->getMessage(),
                    ]);
                }

                if ($remoteStatus === 'settlement' || ($remoteStatus === 'capture' && $remoteFraud !== 'challenge')) {
                    $settleLockedTransaction($transaction, $remotePaymentType);

                    return [
                        'http' => 409,
                        'payload' => [
                            'success' => false,
                            'already_settled' => true,
                            'message' => 'Pembayaran Anda ternyata sudah diterima (Lunas)! Halaman akan dimuat ulang.',
                        ],
                    ];
                }

                if ($remoteStatus === 'capture' && $remoteFraud === 'challenge') {
                    return [
                        'http' => 409,
                        'payload' => [
                            'success' => false,
                            'message' => 'Pembayaran Anda sedang dalam verifikasi keamanan (challenge). Mohon tunggu konfirmasi sebelum mengganti metode.',
                        ],
                    ];
                }

                if (in_array($remoteStatus, ['expire', 'cancel', 'deny'], true)) {
                    $isPoManaged = app(\App\Services\PrivateOffice\LeaseService::class)->handles($transaction);
                    $transaction->status = $remoteStatus;
                    if ($isPoManaged) {
                        $transaction->saveQuietly();
                        $transaction->invoice?->update(['status' => $remoteStatus]);
                    } else {
                        $transaction->save();
                    }

                    return [
                        'http' => 422,
                        'payload' => [
                            'success' => false,
                            'message' => 'Transaksi ini sudah kedaluwarsa atau dibatalkan di Midtrans. Silakan buat pemesanan baru.',
                        ],
                    ];
                }

                // 2. Batalkan order_id lama di Midtrans jika masih pending (fail-closed bila gagal cancel)
                if ($remoteStatus === 'pending') {
                    try {
                        $this->midtransCancel($oldOrderId);
                    } catch (Exception $e) {
                        Log::warning('[ChangePaymentMethod] Gagal cancel order lama di Midtrans', [
                            'order_id' => $oldOrderId,
                            'reason'   => $e->getMessage(),
                        ]);

                        // Re-check apakah barusan dibayar oleh customer (misal HTTP 412)
                        try {
                            $recheck = $this->midtransStatus($oldOrderId);
                            $recheckStatus = is_object($recheck)
                                ? ($recheck->transaction_status ?? null)
                                : ($recheck['transaction_status'] ?? null);
                            $recheckFraud = is_object($recheck)
                                ? ($recheck->fraud_status ?? null)
                                : ($recheck['fraud_status'] ?? null);
                            $recheckPayType = is_object($recheck)
                                ? ($recheck->payment_type ?? null)
                                : ($recheck['payment_type'] ?? null);

                            if ($recheckStatus === 'settlement' || ($recheckStatus === 'capture' && $recheckFraud !== 'challenge')) {
                                $settleLockedTransaction($transaction, $recheckPayType);

                                return [
                                    'http' => 409,
                                    'payload' => [
                                        'success' => false,
                                        'already_settled' => true,
                                        'message' => 'Pembayaran Anda ternyata sudah diterima (Lunas)! Halaman akan dimuat ulang.',
                                    ],
                                ];
                            }
                        } catch (Exception $recheckErr) {
                            // Biarkan fail-closed di bawah
                        }

                        return [
                            'http' => 409,
                            'payload' => [
                                'success' => false,
                                'message' => 'Gagal membatalkan tagihan sebelumnya di Midtrans. Silakan muat ulang status pembayaran Anda terlebih dahulu.',
                            ],
                        ];
                    }
                }

                // 3. Bentuk order_id baru (maks 50 karakter sesuai batas API Midtrans)
                $nextRev = $currentRev + 1;
                $suffix = '-R' . $nextRev;
                $trimmedBase = substr($baseOrderId, 0, 50 - strlen($suffix));
                $newOrderId = $trimmedBase . $suffix;

                $user = Auth::user();
                $grossAmount = (int) $transaction->gross_amount;
                $cleanItemName = Str::limit(
                    trim(preg_replace('/[^A-Za-z0-9 \-]/', '', ($transaction->room_type ?: 'Urban Office') . ' #' . $transaction->id)),
                    50,
                    ''
                );

                $isCafe = $transaction->room_type === 'Cafe Order';
                $expiryHours = (int) config('midtrans.snap_expiry_hours', 24);
                $midtransParams = [
                    'transaction_details' => [
                        'order_id'     => $newOrderId,
                        'gross_amount' => $grossAmount,
                    ],
                    'customer_details' => [
                        'first_name' => $transaction->nama_lengkap ?: ($user->name ?? 'Customer'),
                        'email'      => $transaction->email ?: ($user->email ?? 'customer@urbanoffice.id'),
                        'phone'      => $transaction->phone ?: ($user->phone ?? '081234567890'),
                    ],
                    'item_details' => [
                        [
                            'id'       => 'TX-' . $transaction->id . '-R' . $nextRev,
                            'price'    => $grossAmount,
                            'quantity' => 1,
                            'name'     => $cleanItemName ?: 'Pembayaran Urban Office',
                        ],
                    ],
                    'expiry' => [
                        'start_time' => now()->format('Y-m-d H:i:s O'),
                        'unit'       => $isCafe ? 'minute' : 'hour',
                        'duration'   => $isCafe ? 30 : $expiryHours,
                    ],
                ];

                $newSnapToken = $this->midtransSnapToken($midtransParams);

                $transaction->order_id = $newOrderId;
                $transaction->snap_token = $newSnapToken;
                $transaction->payment_type = null;
                if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'expired_at')) {
                    $transaction->expired_at = $isCafe ? now()->addMinutes(30) : now()->addHours($expiryHours);
                }
                $transaction->saveQuietly();

                return [
                    'http' => 200,
                    'payload' => [
                        'success'           => true,
                        'message'           => 'Metode pembayaran berhasil di-reset. Silakan pilih metode pembayaran baru.',
                        'order_id'          => $newOrderId,
                        'snap_token'        => $newSnapToken,
                        'changes_used'      => $nextRev,
                        'changes_remaining' => max(0, self::MAX_PAYMENT_METHOD_CHANGES - $nextRev),
                    ],
                ];
            });

            return response()->json($result['payload'], $result['http']);
        } catch (Exception $e) {
            Log::error('[ChangePaymentMethod] Error: ' . $e->getMessage(), ['id' => $id]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengganti metode pembayaran. Silakan coba kembali.',
            ], 500);
        }
    }

    /**
     * Parsing base order_id dan nomor revisi (-R1, -R2, -R3).
     *
     * @return array{0: string, 1: int}
     */
    public static function parsePaymentRevision(string $orderId): array
    {
        if (preg_match('/^(.*)-R(\d+)$/', $orderId, $matches)) {
            return [$matches[1], (int) $matches[2]];
        }

        return [$orderId, 0];
    }

    protected function midtransStatus(string $orderId)
    {
        return \Midtrans\Transaction::status($orderId);
    }

    protected function midtransCancel(string $orderId)
    {
        return \Midtrans\Transaction::cancel($orderId);
    }

    protected function midtransSnapToken(array $params): string
    {
        return Snap::getSnapToken($params);
    }

    /**
     * Batalkan Transaksi Penyesuaian Sewa (Child) yang Masih Pending
     */
    public function cancelPendingChild(Request $request, $id)
    {
        return DB::transaction(function () use ($id) {
            $child = Transaction::where('id', $id)
                ->where('user_id', Auth::id())
                ->whereNotNull('parent_id')
                ->where('status', 'pending')
                ->lockForUpdate()
                ->firstOrFail();

            // Anti voucher double-spend: untuk Cafe Order yang memakai voucher atau punya Snap token,
            // wajib membatalkan tagihan di Midtrans terlebih dahulu sebelum melepas klaim voucher lokal.
            $hasPendingCafeVoucher = $child->room_type === 'Cafe Order'
                && \Illuminate\Support\Facades\Schema::hasTable('cafe_voucher_claims')
                && \App\Models\CafeVoucherClaim::where('cafe_transaction_id', $child->id)
                    ->where('status', 'pending')
                    ->exists();

            if ($hasPendingCafeVoucher && !empty($child->snap_token)) {
                Config::$serverKey    = config('midtrans.server_key');
                Config::$isProduction = config('midtrans.is_production');

                try {
                    $this->midtransCancel((string) $child->order_id);
                } catch (Exception $e) {
                    $msg = strtolower($e->getMessage());
                    $isNotFound = (int) $e->getCode() === 404
                        || str_contains($msg, '404')
                        || str_contains($msg, "doesn't exist")
                        || str_contains($msg, 'not found');

                    if (!$isNotFound) {
                        Log::warning('[CancelPendingChild] Gagal membatalkan Cafe Order di Midtrans', [
                            'transaction_id' => $child->id,
                            'order_id'       => $child->order_id,
                            'reason'         => $e->getMessage(),
                        ]);

                        return response()->json([
                            'success' => false,
                            'message' => 'Gagal membatalkan tagihan di Midtrans. Silakan cek status pembayaran terlebih dahulu.',
                        ], 409);
                    }
                }
            }

            $child->update(['status' => 'cancel']);

            return response()->json([
                'success' => true,
                'message' => 'Tagihan penyesuaian sewa berhasil dibatalkan.',
            ]);
        });
    }

    // =========================================================
    // HELPER PRIVATE METHODS
    // =========================================================

    private function handleModificationSettlement(Transaction $transaction): void
    {
        if (!$transaction->parent_id || !in_array($transaction->status, ['settlement', 'capture', 'paid', 'success'])) {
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
            if ($parent->room_type === 'Meeting Room' && $parent->jumlah_orang > 6) {
                $parent->service_category_id = $transaction->service_category_id ?? 2;
            }
            $parent->additional_notes = trim(($parent->additional_notes ?? '') . " | Tambah peserta lunas (+{$transaction->jumlah_orang} orang)");
            $parent->save();
        }
    }

    private function calculateUnitPrice(Transaction $tx): float
    {
        $paket = strtolower($tx->paket ?? 'hourly');
        $duration = 1;

        switch ($paket) {
            case 'hourly':  $duration = max(1, (int) ($tx->jam ?? 1)); break;
            case 'daily':   $duration = max(1, (int) ($tx->hari ?? 1)); break;
            case 'weekly':  $duration = max(1, (int) ($tx->minggu ?? 1)); break;
            case 'monthly': $duration = max(1, (int) ($tx->bulan ?? 1)); break;
            case 'yearly':  $duration = max(1, (int) ($tx->tahun ?? 1)); break;
        }

        // Murni sewa ruangan (tanpa deposit dan katering)
        $baseRent = (float) $tx->gross_amount;
        if (!empty($tx->deposit)) {
            $baseRent -= (float) $tx->deposit;
        }
        if (!empty($tx->lunch_total)) {
            $baseRent -= (float) $tx->lunch_total;
        }
        $baseRent = max(0, $baseRent);

        return ($baseRent > 0 && $duration > 0) ? ($baseRent / $duration) : 100000;
    }

    private function getBookingEndTime(Transaction $tx): Carbon
    {
        $dateStr  = $tx->booking_date ? $tx->booking_date->format('Y-m-d') : now()->format('Y-m-d');
        $timeStr  = $tx->start_time ? date('H:i:s', strtotime($tx->start_time)) : '09:00:00';
        $start    = Carbon::parse("{$dateStr} {$timeStr}", 'Asia/Jakarta');

        $durations = [
            'jam'    => $tx->jam ?? 1,
            'hari'   => $tx->hari ?? 1,
            'minggu' => $tx->minggu ?? 1,
            'bulan'  => $tx->bulan ?? 1,
            'tahun'  => $tx->tahun ?? 1,
        ];

        return $this->calcBookingEnd(strtolower($tx->paket ?? 'hourly'), $durations, $start);
    }

    private function checkOverlapForRoom($roomId, Carbon $start, Carbon $end, $excludeId = null, $excludeParentId = null): bool
    {
        $tz = 'Asia/Jakarta';

        $query = Transaction::where('room_id', $roomId)
            ->where(function($q) {
                $q->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                  ->orWhere(function($q2) {
                      $q2->where('status', 'pending')
                         ->where('expired_at', '>', now());
                  });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        // Abaikan transaksi turunan (pending / child) dari booking yang sama agar tidak bentrok dengan diri sendiri
        if ($excludeParentId) {
            $query->where(function($q) use ($excludeParentId) {
                $q->whereNull('parent_id')
                  ->orWhere('parent_id', '!=', $excludeParentId);
            });
        }

        // Abaikan jenis modifikasi penambahan peserta karena memakai ruang dan waktu yang sama dengan induk
        $query->where(function($q) {
            $q->whereNull('modification_type')
              ->orWhere('modification_type', '!=', 'add_participants');
        });

        $existingBookings = $query->get();

        foreach ($existingBookings as $existing) {
            $exDateStr = $existing->booking_date ? $existing->booking_date->format('Y-m-d') : null;
            if (!$exDateStr) continue;

            $exTimeStr = $existing->start_time ? date('H:i:s', strtotime($existing->start_time)) : '09:00:00';
            $exStart   = Carbon::parse("{$exDateStr} {$exTimeStr}", $tz);

            $exDurations = [
                'jam'    => $existing->jam ?? 1,
                'hari'   => $existing->hari ?? 1,
                'minggu' => $existing->minggu ?? 1,
                'bulan'  => $existing->bulan ?? 1,
                'tahun'  => $existing->tahun ?? 1,
            ];

            $exEnd = $this->calcBookingEnd(strtolower($existing->paket ?? 'hourly'), $exDurations, $exStart);

            if ($this->bookingsOverlap($start, $end, $exStart, $exEnd)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil Menu Cafe yang Tersedia untuk Cabang Transaksi Booking Ini
     */
    public function getCafeOptions($id)
    {
        $transaction = Transaction::where('user_id', Auth::id())
            ->whereNull('parent_id')
            ->findOrFail($id);

        $location = $transaction->location;
        if (!$location || !$location->is_cafe_enabled) {
            return response()->json([
                'success' => false,
                'is_cafe_enabled' => false,
                'message' => 'Layanan cafe di cabang ' . ($location?->name ?? '') . ' sedang tidak aktif.',
            ]);
        }

        $menus = LunchOption::withoutGlobalScopes()
            ->byLocation($location->id)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'is_cafe_enabled' => true,
            'location_name' => $location->name,
            'menus' => $menus,
        ]);
    }

    /**
     * Buat Transaksi Tambahan (Child Transaction: cafe_addon) untuk Pesanan Cafe dari Riwayat
     */
    public function orderCafeAddon(Request $request, $id)
    {
        $parent = Transaction::where('user_id', Auth::id())
            ->whereNull('parent_id')
            ->findOrFail($id);

        if ($parent->status !== 'settlement') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan konsumsi hanya dapat ditambahkan pada transaksi yang sudah lunas.',
            ], 422);
        }

        $location = $parent->location;
        if (!$location || !$location->is_cafe_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan cafe di cabang ini sedang tidak aktif.',
            ], 422);
        }

        $validated = $request->validate([
            'items'       => 'required|array|min:1',
            'items.*.id'  => 'required|exists:lunch_options,id',
            'items.*.qty' => 'required|integer|min:1',
            'notes'       => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $totalAmount = 0;
            $midtransItems = [];
            $preparedLunchItems = [];

            foreach ($validated['items'] as $item) {
                $menu = LunchOption::find($item['id']);
                if (!$menu || !$menu->is_available) {
                    throw new Exception("Menu '{$menu->name}' sedang tidak tersedia.");
                }

                $qty = (int) $item['qty'];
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
                throw new Exception("Total pesanan konsumsi tidak valid.");
            }

            $orderId = 'ADDON-FNB-' . date('YmdHis') . '-' . strtoupper(Str::random(4));
            $roomName = $parent->room ? $parent->room->name : $parent->room_type;
            $notes = "[Antar ke Ruangan: {$roomName}] " . ($validated['notes'] ?? '');

            // 1. Buat Child Transaction
            $child = Transaction::create([
                'user_id'          => $parent->user_id,
                'parent_id'        => $parent->id,
                'modification_type'=> 'cafe_addon',
                'city_id'          => $parent->city_id,
                'location_id'      => $parent->location_id,
                'room_id'          => $parent->room_id,
                'city'             => $parent->city,
                'room_type'        => $parent->room_type,
                'paket'            => $parent->paket,
                'nama_lengkap'     => $parent->nama_lengkap,
                'email'            => $parent->email,
                'phone'            => $parent->phone,
                'order_id'         => $orderId,
                'gross_amount'     => $totalAmount,
                'lunch_total'      => $totalAmount,
                'additional_notes' => $notes,
                'notes'            => $notes,
                'status'           => 'pending',
                'transaction_time' => now(),
                'expired_at'       => now()->addHours(2),
                'is_read'          => false,
            ]);

            // 2. Simpan Item Konsumsi ke transaction_lunches
            foreach ($preparedLunchItems as $lunchData) {
                $child->lunches()->create($lunchData);
            }

            // 3. Generate Snap Token Midtrans
            $midtransParams = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => $totalAmount,
                ],
                'customer_details' => [
                    'first_name' => $parent->nama_lengkap,
                    'email'      => $parent->email,
                    'phone'      => $parent->phone ?? '',
                ],
                'item_details' => $midtransItems,
            ];

            $snapToken = Snap::getSnapToken($midtransParams);
            $child->update(['snap_token' => $snapToken]);

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => 'Tagihan penambahan konsumsi berhasil dibuat.',
                'snap_token'   => $snapToken,
                'order_id'     => $orderId,
                'gross_amount' => $totalAmount,
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating cafe add-on: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses konsumsi: ' . $e->getMessage(),
            ], 422);
        }
    }
}

