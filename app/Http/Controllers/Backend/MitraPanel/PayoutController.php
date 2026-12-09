<?php

namespace App\Http\Controllers\Backend\MitraPanel;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Mitra;
use App\Models\MitraPayout;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayoutController extends Controller
{
    /**
     * Tampilkan Halaman Riwayat Payout & Bagi Hasil Mitra
     */
    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $mitraId = $user->mitra_id;

            if (!$mitraId) {
                return redirect()->route('mitrapanel.dashboard')
                    ->with('error', 'User tidak terasosiasi dengan mitra');
            }

            $mitra = Mitra::with('locations')->find($mitraId);
            $revenueSharePct = (int) ($mitra->revenue_share ?? 70);

            // Filter Tahun (Default tahun berjalan)
            $selectedYear = (int) $request->get('year', date('Y'));
            $locations = $mitra->locations;
            $locationIds = $locations->pluck('id')->toArray();

            // 1. Hitung Payout Riil / Record dari Database
            $payouts = MitraPayout::with('location')
                ->where('mitra_id', $mitraId)
                ->where('period_year', $selectedYear)
                ->orderBy('period_month', 'desc')
                ->orderByDesc('transfer_date')
                ->orderByDesc('id')
                ->get();

            // Jika tabel mitra_payouts belum terisi (awal implementasi), buat kalkulasi bulanan otomatis
            if ($payouts->isEmpty()) {
                $payouts = $this->generateVirtualPayouts($mitra, $locationIds, $selectedYear, $revenueSharePct);
            }

            // 2. Metrics Summary (Skema Multi-Tier: VO 30%, Lainnya 20%)
            $totalPayoutYtd = (float) $payouts->where('status', 'paid')->sum('mitra_amount');
            
            // Filter ID transaksi VO dari paket Bundling yang status pengerjaan Notarisnya BELUM selesai (Escrow)
            $uncompletedVoTxIds = Transaction::whereIn('location_id', $locationIds)
                ->where('order_id', 'like', 'VO-NSR-%')
                ->get()
                ->filter(function ($tx) {
                    $reqNum = str_replace('VO-', '', $tx->order_id);
                    $req = \App\Models\NotarisServiceRequest::where('request_number', $reqNum)->first();
                    return $req && $req->status !== 'completed';
                })
                ->pluck('id')
                ->toArray();

            $currentMonthVoGross = (float) Transaction::whereIn('location_id', $locationIds)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where('room_type', 'Virtual Office')
                ->whereNotIn('id', $uncompletedVoTxIds)
                ->whereYear('booking_date', date('Y'))
                ->whereMonth('booking_date', date('m'))
                ->sum('gross_amount');

            // Tambahkan komponen sewa VO dari paket Bundling Legalitas di cabang milik mitra (hanya jika belum tercatat di Transaction dan sudah completed)
            $currentMonthVoGrossBundling = (float) \App\Models\NotarisServiceRequest::whereIn('location_id', $locationIds)
                ->whereIn('payment_status', ['paid', 'settlement'])
                ->where('status', 'completed')
                ->whereNull('transaction_id')
                ->where('vo_component_price', '>', 0)
                ->whereYear('created_at', date('Y'))
                ->whereMonth('created_at', date('m'))
                ->sum('vo_component_price');

            $currentMonthVoGross += $currentMonthVoGrossBundling;

            $currentMonthOtherGross = (float) Transaction::whereIn('location_id', $locationIds)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where(function($q) {
                    $q->whereNull('room_type')->orWhere('room_type', '!=', 'Virtual Office');
                })
                ->whereYear('booking_date', date('Y'))
                ->whereMonth('booking_date', date('m'))
                ->sum('gross_amount');

            $currentMonthGross = $currentMonthVoGross + $currentMonthOtherGross;
            $currentMonthMitraAmount = round(($currentMonthVoGross * 0.40) + ($currentMonthOtherGross * 0.80));

            // Total penarikan yang sudah berhasil dicairkan (paid) pada bulan ini
            $paidThisMonth = (float) $payouts->where('period_month', (int) date('m'))->where('status', 'paid')->sum('mitra_amount');
            $remainingCurrentMonthAmount = max(0, $currentMonthMitraAmount - $paidThisMonth);

            // Jika tahun berjalan dan belum ada payout bulanan reguler (PAY-...) untuk bulan ini,
            // dan masih ada sisa bagi hasil yang belum ditarik oleh mitra
            $hasCurrentMonthRegular = $payouts->contains(function ($item) {
                return $item->period_month == (int) date('m') && !str_starts_with($item->payout_number ?? '', 'WD-');
            });

            if ($selectedYear == (int) date('Y') && !$hasCurrentMonthRegular && $remainingCurrentMonthAmount > 0) {
                $currentMonthDate = Carbon::createFromDate($selectedYear, (int) date('m'), 1);
                $ongoingPayout = (object) [
                    'id' => 0,
                    'payout_number' => sprintf('PAY-%04d-%02d (Berjalan)', $selectedYear, (int) date('m')),
                    'period_month' => (int) date('m'),
                    'period_year' => $selectedYear,
                    'period_label' => $currentMonthDate->translatedFormat('F Y'),
                    'location_name' => $mitra->locations->pluck('name')->implode(', ') ?: 'Cabang Mitra',
                    'location_id' => $locationIds[0] ?? null,
                    'location' => $mitra->locations->first(),
                    'total_gross_revenue' => $currentMonthGross,
                    'revenue_share_percentage' => '40% VO • 80% Fisik',
                    'mitra_amount' => $remainingCurrentMonthAmount,
                    'company_amount' => $currentMonthGross - $currentMonthMitraAmount,
                    'status' => 'pending', // Menunggu Tgl 5
                    'transfer_date' => $currentMonthDate->copy()->addMonth()->setDay(5)->toDateString(),
                    'bank_reference' => null,
                    'transfer_proof_path' => null,
                    'notes' => 'Estimasi akumulasi bagi hasil sewa bulan berjalan (jadwal transfer tgl 5 bulan depan)',
                ];
                $payouts->prepend($ongoingPayout);
            }

            // Ambil pencairan terakhir yang benar-benar paling baru (berdasarkan transfer_date dan id)
            $lastPaidPayout = MitraPayout::where('mitra_id', $mitraId)
                ->where('status', 'paid')
                ->orderByDesc('transfer_date')
                ->orderByDesc('id')
                ->first();

            // Ambil semua user_id yang terafiliasi dengan mitra ini
            $mitraUserIds = \App\Models\User::where('mitra_id', $mitraId)->pluck('id')->toArray();
            if (!in_array($user->id, $mitraUserIds)) {
                $mitraUserIds[] = $user->id;
            }

            // 1.5 Transaksi Legalitas (Komisi Referral dan/atau Komponen Sewa VO Bundling Cabang - Case 2 & 4)
            $legalitasReferrals = \App\Models\NotarisServiceRequest::with(['service', 'location'])
                ->where(function ($q) use ($mitraUserIds, $locationIds) {
                    $q->whereIn('referral_user_id', $mitraUserIds);
                    if (!empty($locationIds)) {
                        $q->orWhere(function ($sub) use ($locationIds) {
                            $sub->whereIn('location_id', $locationIds)
                                ->where('vo_component_price', '>', 0);
                        });
                    }
                })
                ->whereIn('payment_status', ['paid', 'settlement'])
                ->latest()
                ->get();

            // Hitung hak perolehan mitra per transaksi
            foreach ($legalitasReferrals as $ref) {
                $voShare = in_array($ref->location_id, $locationIds) ? (0.40 * (float)$ref->vo_component_price) : 0;
                $refShare = in_array($ref->referral_user_id, $mitraUserIds) ? (float)$ref->referral_fee_amount : 0;
                $ref->calculated_mitra_share = $voShare + $refShare;
                $ref->is_vo_bundling = ($voShare > 0);
                $ref->is_referral_commission = ($refShare > 0);
            }

            // 🛡️ STATUS GATE: Hanya komisi dari layanan yang sudah diselesaikan notaris (status = completed) yang masuk ke saldo withdrawable
            $totalLegalitasKomisi = (float) \App\Models\NotarisServiceRequest::whereIn('referral_user_id', $mitraUserIds)
                ->whereIn('payment_status', ['paid', 'settlement'])
                ->where('status', 'completed')
                ->sum('referral_fee_amount');

            // Total yang sudah diajukan withdraw (pending) atau sudah cair (paid)
            $totalPendingWithdraw = (float) MitraPayout::where('mitra_id', $mitraId)->where('status', 'pending')->sum('mitra_amount');
            $totalPaidWithdraw = (float) MitraPayout::where('mitra_id', $mitraId)->where('status', 'paid')->sum('mitra_amount');

            // Saldo Komisi yang Tersedia (tidak bisa asal withdraw)
            $availableBalance = max(0.00, round(($currentMonthMitraAmount + $totalLegalitasKomisi) - ($totalPendingWithdraw + $totalPaidWithdraw), 2));

            // Evaluasi status pencairan dinamis tiap item komisi referral legalitas
            $paidPayouts = MitraPayout::where('mitra_id', $mitraId)->where('status', 'paid')->orderBy('created_at')->get();
            $pendingPayouts = MitraPayout::where('mitra_id', $mitraId)->where('status', 'pending')->orderBy('created_at')->get();

            $remainingPaid = (float) $totalPaidWithdraw;
            $remainingPending = (float) $totalPendingWithdraw;

            foreach ($legalitasReferrals->sortBy('created_at') as $ref) {
                $fee = (float) ($ref->calculated_mitra_share ?? $ref->referral_fee_amount);

                // 🛡️ STATUS GATE: Jika status legalitas belum selesai, dana tertahan di Escrow
                if ($ref->status !== 'completed') {
                    $ref->payout_status = 'escrow';
                    $ref->payout_status_label = 'Menunggu Layanan Selesai';
                    $ref->matched_payout = null;
                    continue;
                }

                if ($remainingPaid >= $fee && $fee > 0) {
                    $ref->payout_status = 'paid';
                    $ref->payout_status_label = 'Lunas Ditransfer';
                    $ref->matched_payout = $paidPayouts->first();
                    $remainingPaid -= $fee;
                } elseif (($remainingPaid + $remainingPending) >= $fee && $fee > 0) {
                    $ref->payout_status = 'pending';
                    $ref->payout_status_label = 'Menunggu Transfer';
                    $ref->matched_payout = $pendingPayouts->first();
                    $remainingPending -= max(0, $fee - $remainingPaid);
                    $remainingPaid = 0;
                } else {
                    $ref->payout_status = 'ready';
                    $ref->payout_status_label = 'Siap Diajukan Withdraw';
                    $ref->matched_payout = null;
                }
            }

            $summary = [
                'total_payout_ytd'           => $totalPayoutYtd,
                'current_month_gross'        => $currentMonthGross,
                'current_month_mitra_amount' => $currentMonthMitraAmount,
                'total_legalitas_referral'   => $totalLegalitasKomisi,
                'available_balance'          => $availableBalance,
                'total_pending_withdraw'     => $totalPendingWithdraw,
                'last_paid_amount'           => $lastPaidPayout ? (float) $lastPaidPayout->mitra_amount : 0,
                'last_paid_date'             => $lastPaidPayout && $lastPaidPayout->transfer_date ? Carbon::parse($lastPaidPayout->transfer_date)->format('d M Y') : '-',
                'revenue_share_pct'          => '40% VO • 80% Fisik',
                'bank_name'                  => $mitra->bank_name ?: 'BCA',
                'bank_account_number'        => $mitra->bank_account_number ?: '8735091xxx',
                'bank_account_holder'        => $mitra->bank_account_holder ?: ($mitra->nama_lengkap_ktp ?: $user->name),
            ];

            return view('layouts.mitrapanel.payouts', compact(
                'mitra',
                'payouts',
                'summary',
                'selectedYear',
                'locations',
                'legalitasReferrals'
            ));

        } catch (\Exception $e) {
            Log::error('Error in PayoutController@index: ' . $e->getMessage());
            return redirect()->route('mitrapanel.dashboard')
                ->with('error', 'Terjadi kesalahan saat memuat data payout: ' . $e->getMessage());
        }
    }

    /**
     * Fitur Request Withdraw / Pengajuan Pencairan Dana dari Mitra
     */
    public function requestWithdraw(Request $request)
    {
        try {
            $user = auth()->user();
            $mitra = Mitra::find($user->mitra_id);
            if (!$mitra) {
                return back()->with('error', 'Data mitra tidak ditemukan.');
            }

            // Hitung saldo riil yang benar-benar berhak ditarik mitra (cegah isi nominal asal-asalan)
            $locationIds = $mitra->locations->pluck('id')->toArray();
            // Filter ID transaksi VO dari paket Bundling yang status pengerjaan Notarisnya BELUM selesai (Escrow)
            $uncompletedVoTxIds = Transaction::whereIn('location_id', $locationIds)
                ->where('order_id', 'like', 'VO-NSR-%')
                ->get()
                ->filter(function ($tx) {
                    $reqNum = str_replace('VO-', '', $tx->order_id);
                    $req = \App\Models\NotarisServiceRequest::where('request_number', $reqNum)->first();
                    return $req && $req->status !== 'completed';
                })
                ->pluck('id')
                ->toArray();

            $voGross = (float) Transaction::whereIn('location_id', $locationIds)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where('room_type', 'Virtual Office')
                ->whereNotIn('id', $uncompletedVoTxIds)
                ->whereYear('booking_date', date('Y'))
                ->whereMonth('booking_date', date('m'))
                ->sum('gross_amount');

            // Tambahkan komponen sewa VO dari paket Bundling Legalitas di cabang milik mitra (hanya jika belum tercatat di Transaction dan sudah completed)
            $voGrossBundling = (float) \App\Models\NotarisServiceRequest::whereIn('location_id', $locationIds)
                ->whereIn('payment_status', ['paid', 'settlement'])
                ->where('status', 'completed')
                ->whereNull('transaction_id')
                ->where('vo_component_price', '>', 0)
                ->whereYear('created_at', date('Y'))
                ->whereMonth('created_at', date('m'))
                ->sum('vo_component_price');

            $voGross += $voGrossBundling;

            $otherGross = (float) Transaction::whereIn('location_id', $locationIds)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where(function($q) {
                    $q->whereNull('room_type')->orWhere('room_type', '!=', 'Virtual Office');
                })
                ->whereYear('booking_date', date('Y'))
                ->whereMonth('booking_date', date('m'))
                ->sum('gross_amount');

            $roomMitraAmount = round(($voGross * 0.40) + ($otherGross * 0.80));

            $mitraUserIds = \App\Models\User::where('mitra_id', $mitra->id)->pluck('id')->toArray();
            if (!in_array($user->id, $mitraUserIds)) {
                $mitraUserIds[] = $user->id;
            }

            // 🛡️ STATUS GATE: Hanya komisi dari permohonan yang sudah diselesaikan notaris
            $legalitasKomisi = (float) \App\Models\NotarisServiceRequest::whereIn('referral_user_id', $mitraUserIds)
                ->whereIn('payment_status', ['paid', 'settlement'])
                ->where('status', 'completed')
                ->sum('referral_fee_amount');

            $totalRequested = (float) MitraPayout::where('mitra_id', $mitra->id)
                ->whereIn('status', ['pending', 'paid'])
                ->sum('mitra_amount');

            $availableBalance = max(0.00, round(($roomMitraAmount + $legalitasKomisi) - $totalRequested, 2));

            // Validasi: Nominal wajib min 50rb dan TIDAK BOLEH melebihi saldo komisi riil
            $request->validate([
                'amount' => "required|numeric|min:50000|max:{$availableBalance}",
                'notes'  => 'nullable|string|max:500'
            ], [
                'amount.min' => 'Batas minimum penarikan dana adalah Rp 50.000.',
                'amount.max' => 'Nominal penarikan (Rp ' . number_format((float) $request->amount, 0, ',', '.') . ') melebihi saldo komisi yang dapat Anda tarik (Rp ' . number_format($availableBalance, 0, ',', '.') . ').',
            ]);

            $amount = (float) $request->amount;
            $month = (int) date('m');
            $year = (int) date('Y');
            $payoutNumber = sprintf('WD-%04d%02d-%04d', $year, $month, rand(1000, 9999));

            // Deteksi sumber dana: apakah murni referral legalitas atau bagi hasil ruangan
            $isReferralLegalitas = false;
            if ($legalitasKomisi > 0 && ($roomMitraAmount <= 0 || $amount <= $legalitasKomisi)) {
                $isReferralLegalitas = true;
            }

            MitraPayout::create([
                'mitra_id' => $mitra->id,
                'location_id' => $mitra->locations->first()->id ?? null,
                'payout_number' => $payoutNumber,
                'period_month' => $month,
                'period_year' => $year,
                'total_gross_revenue' => $amount,
                'revenue_share_percentage' => $isReferralLegalitas ? (float)($mitra->referral_commission_percentage ?? 5.00) : 80,
                'mitra_amount' => $amount,
                'company_amount' => 0,
                'status' => 'pending',
                'transfer_date' => null,
                'bank_reference' => null,
                'notes' => $request->notes ?: ($isReferralLegalitas ? 'Penarikan Komisi Referral Layanan Legalitas & Notaris.' : 'Pengajuan penarikan dana (Withdraw) oleh Mitra.'),
            ]);

            return back()->with('success', 'Pengajuan penarikan dana sebesar Rp ' . number_format($amount, 0, ',', '.') . ' (' . $payoutNumber . ') berhasil dikirim ke Admin Finance.');

        } catch (\Illuminate\Validation\ValidationException $ve) {
            return back()->withErrors($ve->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Error in PayoutController@requestWithdraw: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses pengajuan penarikan: ' . $e->getMessage());
        }
    }

    /**
     * Helper untuk generate kalkulasi payout otomatis (Skema VO 40% & Fisik 80%)
     */
    private function generateVirtualPayouts($mitra, array $locationIds, int $year, int $sharePct)
    {
        $virtualPayouts = collect();
        $currentMonth = date('Y') == $year ? (int) date('m') : 12;

        for ($m = $currentMonth; $m >= 1; $m--) {
            $monthDate = Carbon::createFromDate($year, $m, 1);
            $start = $monthDate->copy()->startOfMonth()->toDateString();
            $end = $monthDate->copy()->endOfMonth()->toDateString();

            $voGross = (float) Transaction::whereIn('location_id', $locationIds)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where('room_type', 'Virtual Office')
                ->whereBetween('booking_date', [$start, $end])
                ->sum('gross_amount');

            $otherGross = (float) Transaction::whereIn('location_id', $locationIds)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->where(function($q) {
                    $q->whereNull('room_type')->orWhere('room_type', '!=', 'Virtual Office');
                })
                ->whereBetween('booking_date', [$start, $end])
                ->sum('gross_amount');

            $gross = $voGross + $otherGross;
            $mitraAmount = round(($voGross * 0.40) + ($otherGross * 0.80));
            $companyAmount = $gross - $mitraAmount;

            $isCurrentMonth = ($year == date('Y') && $m == (int) date('m'));
            $status = $isCurrentMonth ? 'pending' : ($gross > 0 ? 'paid' : 'draft');
            $transferDate = $isCurrentMonth ? null : $monthDate->copy()->addMonth()->setDay(3)->toDateString();

            $virtualPayouts->push((object) [
                'id' => $m,
                'payout_number' => sprintf('PAY-%04d-%02d-001', $year, $m),
                'period_month' => $m,
                'period_year' => $year,
                'period_label' => $monthDate->translatedFormat('F Y'),
                'location_name' => $mitra->locations->pluck('name')->implode(', ') ?: 'Cabang Mitra',
                'total_gross_revenue' => $gross,
                'revenue_share_percentage' => '40% VO • 80% Fisik',
                'mitra_amount' => $mitraAmount,
                'company_amount' => $companyAmount,
                'status' => $status,
                'transfer_date' => $transferDate,
                'bank_reference' => $status === 'paid' ? sprintf('TRX-BCA-%05d', 80000 + ($year * 10) + $m) : null,
                'transfer_proof_path' => null,
            ]);
        }

        return $virtualPayouts;
    }
}
