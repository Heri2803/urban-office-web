<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{

    /**
     * Cari invoice berdasarkan invoice_number (untuk customer profile page).
     * Hanya menampilkan invoice milik user yang sedang login.
     */
    public function searchByNumber(Request $request)
    {
        $request->validate([
            'invoice_number' => 'required|string|min:3',
        ]);

        $invoiceNumber = trim($request->input('invoice_number'));

        $user = Auth::user();
        $normalizedEmail = $user ? strtolower(trim((string) $user->email)) : '';
        $isEmailVerified = $user && !is_null($user->email_verified_at) && $normalizedEmail !== '';

        $invoice = Invoice::with([
                'transaction.location',
                'transaction.room',
                'transaction.serviceCategory',
                'creator',
            ])
            ->where('invoice_number', $invoiceNumber)
            ->whereHas('transaction', function ($q) use ($user, $isEmailVerified, $normalizedEmail) {
                // Batasi hanya invoice milik user yang login (fallback email hanya jika verified & transaksi belum bertuan)
                $q->where('user_id', $user->id);
                if ($isEmailVerified) {
                    $q->orWhere(function ($emailQ) use ($normalizedEmail) {
                        $emailQ->whereNull('user_id')
                            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail]);
                    });
                }
            })
            ->first();

        if (!$invoice) {
            return response()->json([
                'found'   => false,
                'message' => 'Invoice tidak ditemukan. Pastikan nomor invoice sudah benar.',
            ]);
        }

        $transaction = $invoice->transaction;

        return response()->json([
            'found' => true,
            'data'  => [
                // --- Invoice ---
                'invoice_number'  => $invoice->invoice_number,
                'status'          => $invoice->status,
                'created_by_name' => $invoice->creator_name,
                'formatted_date'  => $invoice->formatted_date,
                'formatted_total' => $invoice->formatted_total,

                // --- Transaksi ---
                'order_id'        => $transaction->order_id,
                'nama_lengkap'    => $transaction->nama_lengkap,
                'email'           => $transaction->email,
                'phone'           => $transaction->phone,
                'company_name'    => $transaction->company_name ?? '-',
                'room_type'       => $transaction->room_type,
                'paket'           => $transaction->paket ?? '-',
                'booking_date'    => $transaction->booking_date
                                        ? $transaction->booking_date->format('d F Y')
                                        : '-',
                'duration_text'   => $transaction->duration_text,
                'participants_text'=> $transaction->participants_text,
                'location_name'   => $transaction->location->name ?? '-',
                'room_name'       => $transaction->room->name ?? '-',
                'gross_amount'    => 'Rp ' . number_format($transaction->gross_amount, 0, ',', '.'),
            ],
        ]);
    }

    public function index()
    {
        $user = Auth::user();
        $normalizedEmail = strtolower(trim((string) $user->email));
        $isEmailVerified = !is_null($user->email_verified_at) && $normalizedEmail !== '';

        $applyOwnership = function ($query) use ($user, $isEmailVerified, $normalizedEmail) {
            $query->where('user_id', $user->id);
            if ($isEmailVerified) {
                $query->orWhere(function ($emailQ) use ($normalizedEmail) {
                    $emailQ->whereNull('user_id')
                        ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail]);
                });
            }
        };

        // Fail-safe auto-sync Midtrans untuk transaksi pending terbaru (maks 5 transaksi dalam 7 hari terakhir)
        $pendingTransactions = Transaction::where($applyOwnership)
        ->where('status', 'pending')
        ->where('created_at', '>=', now()->subDays(7))
        ->take(5)
        ->get();

        foreach ($pendingTransactions as $pendingTx) {
            $this->trySyncMidtrans($pendingTx);
        }

        // Menggabungkan transaksi milik user_id ini ATAU transaksi orphan (user_id NULL) untuk email yang sudah terverifikasi
        $transactions = Transaction::where($applyOwnership)
                            ->orderBy('created_at', 'desc')
                            ->get();

        $mappedTransactions = $transactions->map(function ($transaction) {
            return [
                'id'           => $transaction->id,
                'order_id'     => $transaction->order_id,
                'room_type'    => $transaction->room_type,
                'nama_lengkap' => $transaction->nama_lengkap,
                'created_at'   => $transaction->created_at,
                'status'       => $transaction->status, // pending, settlement, expire, dll
                'gross_amount' => $transaction->gross_amount, 
                'total_amount' => $transaction->total_amount, // termasuk biaya lunch jika ada
                'snap_token'   => $transaction->snap_token,
            ];
        });

        return view('layouts.dashboard.invoice', [
            'transactions' => $mappedTransactions
        ]);
    }

    /**
     * AJAX endpoint untuk sinkronisasi manual status transaksi dengan Midtrans API.
     */
    public function syncStatus($order_id)
    {
        $user = Auth::user();
        $normalizedEmail = strtolower(trim((string) $user->email));
        $isEmailVerified = !is_null($user->email_verified_at) && $normalizedEmail !== '';

        $transaction = Transaction::where('order_id', $order_id)
            ->where(function ($query) use ($user, $isEmailVerified, $normalizedEmail) {
                $query->where('user_id', $user->id);
                if ($isEmailVerified) {
                    $query->orWhere(function ($emailQ) use ($normalizedEmail) {
                        $emailQ->whereNull('user_id')
                            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail]);
                    });
                }
            })
            ->firstOrFail();

        $synced = $this->trySyncMidtrans($transaction);
        $transaction->refresh();

        return response()->json([
            'success' => true,
            'status' => $transaction->status,
            'synced' => $synced,
            'message' => $transaction->status === 'settlement' 
                ? 'Pembayaran berhasil diverifikasi (Lunas).' 
                : 'Status transaksi saat ini: ' . ucfirst($transaction->status),
        ]);
    }

    /**
     * Coba sinkronkan status transaksi pending langsung ke Midtrans API (fail-safe tanpa ngrok / webhook delay).
     */
    public function trySyncMidtrans(Transaction $transaction): bool
    {
        $serverKey = (string) config('midtrans.server_key');
        if (strlen($serverKey) < 16 || empty($transaction->order_id)) {
            return false;
        }

        try {
            \Midtrans\Config::$serverKey = $serverKey;
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');

            $status = \Midtrans\Transaction::status($transaction->order_id);
            $txStatus = is_object($status) ? ($status->transaction_status ?? null) : ($status['transaction_status'] ?? null);
            $fraudStatus = is_object($status) ? ($status->fraud_status ?? null) : ($status['fraud_status'] ?? null);
            $paymentType = is_object($status) ? ($status->payment_type ?? null) : ($status['payment_type'] ?? null);

            $isSettled = $txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept');

            if ($isSettled && $transaction->status !== 'settlement') {
                $transaction->status = 'settlement';
                if ($paymentType) {
                    $transaction->payment_type = $paymentType;
                }
                $transaction->save();
                $transaction->invoice?->update(['status' => 'settlement']);
                return true;
            } elseif (in_array($txStatus, ['expire', 'cancel', 'deny', 'failure'], true) && $transaction->status !== $txStatus) {
                $transaction->status = $txStatus;
                $transaction->save();
                $transaction->invoice?->update(['status' => $txStatus]);
                return true;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::info('[InvoiceSync] Midtrans sync skipped: ' . $e->getMessage(), [
                'order_id' => $transaction->order_id,
            ]);
        }

        return false;
    }

    /**
     * Generate & download PDF invoice untuk transaksi tertentu.
     */
    public function generate($order_id)
    {
        // ========== LOAD TRANSACTION DENGAN EAGER LOADING ==========
        $transaction = Transaction::with([
            'location',
            'city',
            'serviceCategory',
            'room',
            'lunches.lunchOption',
            'invoice',  // load invoice untuk tampilkan invoice_number di PDF
            'renewalAddendum',
        ])->where('order_id', $order_id)->firstOrFail();

        // ========== 🔒 KEAMANAN: cegah IDOR (akses invoice orang lain) ==========
        abort_if(!auth()->check(), 403, 'Silakan login terlebih dahulu.');

        $u = auth()->user();
        $isOwner = ($transaction->user_id !== null && (int) $transaction->user_id === (int) $u->id)
                   || ($transaction->user_id === null && !empty($transaction->email) && $u->email_verified_at !== null && strcasecmp($transaction->email, $u->email) === 0);

        $isAdmin = in_array($u->role, ['finance', 'superadmin'], true)
                   || ($u->role === 'admin' && $u->location_id && (int) $u->location_id === (int) $transaction->location_id);

        abort_if(!$isOwner && !$isAdmin, 403, 'Anda tidak berhak mengakses invoice ini.');

        // Ambil invoice jika sudah ada (auto-generated oleh observer)
        $invoice = $transaction->invoice;

        // ========== HITUNG LUNCH TOTAL ==========
        // Karena field lunch_total mungkin tidak selalu update, hitung ulang
        $lunchTotal = $transaction->calculateLunchTotal();

        // Update lunch_total jika berbeda (opsional, bisa di-save jika perlu)
        if ($lunchTotal != $transaction->lunch_total) {
            // Jika ingin update database:
            // $transaction->update(['lunch_total' => $lunchTotal]);

            // Atau cukup set di object untuk view saja:
            $transaction->lunch_total = $lunchTotal;
        }

        // ========== HITUNG BIAYA SEWA (TANPA DEPOSIT DAN LUNCH) ==========
        $sewaAmount = $transaction->gross_amount - ($transaction->deposit ?? 0) - $transaction->lunch_total;
        $sewaAmount = max(0, $sewaAmount); // Pastikan tidak negatif

        // ========== HITUNG TOTAL AMOUNT ==========
        $totalAmount = $sewaAmount + $transaction->lunch_total + ($transaction->deposit ?? 0);

        // ========== BACKGROUND INVOICE ==========
        $backgroundPath = base_path('public/assets/Invoice Virtual Office Mentahan.png');

        if (!File::exists($backgroundPath)) {
            $backgroundPath = public_path('assets/Invoice Virtual Office Mentahan.png');
        }

        $backgroundImage = null;
        if (File::exists($backgroundPath)) {
            try {
                $imageData = File::get($backgroundPath);
                $backgroundImage = 'data:image/png;base64,' . base64_encode($imageData);
            } catch (\Exception $e) {
                \Log::error('Failed to load invoice background: ' . $e->getMessage());
                $backgroundImage = '';
            }
        }

        // ========== TTD SIGNATURE ==========
        $ttdPath = base_path('public/assets/ttd_pak_mega.jpeg');

        if (!File::exists($ttdPath)) {
            $ttdPath = public_path('assets/ttd_pak_mega.jpeg');
        }

        $ttdImage = null;
        if (File::exists($ttdPath)) {
            try {
                $imageData = File::get($ttdPath);
                $ttdImage = 'data:image/jpeg;base64,' . base64_encode($imageData);
            } catch (\Exception $e) {
                \Log::error('Failed to load TTD image: ' . $e->getMessage());
                $ttdImage = '';
            }
        }

        // ========== GENERATE PDF ==========
        $pdf = Pdf::loadView('layouts.invoices.pdf', [
            'transaction' => $transaction,
            'backgroundImage' => $backgroundImage,
            'hasBackground' => !empty($backgroundImage),
            'ttdImage' => $ttdImage,
            'hasTTD' => !empty($ttdImage),
            // TAMBAHKAN VARIABLE BARU INI:
            'lunchTotal' => $lunchTotal,
            'sewaAmount' => $sewaAmount,
            'totalAmount' => $totalAmount
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Invoice-{$transaction->order_id}.pdf");
    }
}
