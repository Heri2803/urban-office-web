<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\MitraPayout;
use App\Models\ReferralCode;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MitraController extends Controller
{
    /**
     * Tampilkan daftar seluruh Mitra (All Mitra).
     */
    public function index()
    {
        $mitras = Mitra::with('referralCodeRecord')->withCount('locations')
            ->orderBy('nama_lengkap_ktp', 'asc')
            ->get()
            ->map(function ($mitra) {
                // Total omset dari cabang-cabang milik mitra ini
                $totalRevenue = Transaction::whereIn('location_id', $mitra->locations->pluck('id'))
                    ->where('status', 'like', 'settlement%')
                    ->sum('gross_amount');

                return [
                    'id'                             => $mitra->id,
                    'nama_lengkap_ktp'               => $mitra->nama_lengkap_ktp,
                    'alamat_email'                   => $mitra->alamat_email ?: '-',
                    'alamat_properti'                => $mitra->alamat_properti ?: '-',
                    'nik'                            => $mitra->nik ?: '-',
                    'status'                         => $mitra->status ?: 'pending',
                    'revenue_share'                  => (int) ($mitra->revenue_share ?? 70),
                    'referral_code'                  => $mitra->referral_code ?: ('REF-MITRA-' . $mitra->id),
                    'referral_commission_percentage' => (float) ($mitra->referral_commission_percentage ?? 5.00),
                    'bank_name'                      => $mitra->bank_name ?: '-',
                    'bank_account_number'            => $mitra->bank_account_number ?: '-',
                    'bank_account_holder'            => $mitra->bank_account_holder ?: '-',
                    'locations_count'                => $mitra->locations_count,
                    'total_revenue'                  => (float) $totalRevenue,
                    'created_at'                     => optional($mitra->created_at)->format('d M Y'),
                ];
            });

        return view('layouts.superadmin.mitra-all', compact('mitras'));
    }

    /**
     * Simpan Mitra baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap_ktp'               => 'required|string|max:255',
            'alamat_email'                   => 'required|email|unique:mitra,alamat_email',
            'nik'                            => 'nullable|string|max:50',
            'alamat_properti'                => 'nullable|string',
            'revenue_share'                  => 'required|integer|min:0|max:100',
            'referral_code'                  => 'nullable|string|max:50|unique:referral_codes,code',
            'referral_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'bank_name'                      => 'nullable|string|max:100',
            'bank_account_number'            => 'nullable|string|max:100',
            'bank_account_holder'            => 'nullable|string|max:100',
            'status'                         => 'required|string|in:approved,active,pending,inactive',
        ]);

        $customReferralCode = $validated['referral_code'] ?? null;
        $referralCommission = isset($validated['referral_commission_percentage'])
            ? (float) $validated['referral_commission_percentage']
            : 5.00;
        unset($validated['referral_code'], $validated['referral_commission_percentage']);

        $mitra = Mitra::create($validated);

        $finalCode = !empty($customReferralCode)
            ? strtoupper(trim($customReferralCode))
            : ('REF-MITRA-' . $mitra->id);

        $mitra->referralCodeRecord()->create([
            'code'             => $finalCode,
            'commission_type'  => 'percentage',
            'commission_value' => $referralCommission,
            'is_active'        => true,
        ]);

        return redirect()->route('superadmin.mitra.all')->with('success', 'Mitra berhasil ditambahkan.');
    }

    /**
     * Update data Mitra.
     */
    public function update(Request $request, Mitra $mitra)
    {
        $existingRefId = $mitra->referralCodeRecord?->id;

        $validated = $request->validate([
            'nama_lengkap_ktp'               => 'required|string|max:255',
            'alamat_email'                   => 'required|email|unique:mitra,alamat_email,' . $mitra->id,
            'nik'                            => 'nullable|string|max:50',
            'alamat_properti'                => 'nullable|string',
            'revenue_share'                  => 'required|integer|min:0|max:100',
            'referral_code'                  => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('referral_codes', 'code')->ignore($existingRefId),
            ],
            'referral_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'bank_name'                      => 'nullable|string|max:100',
            'bank_account_number'            => 'nullable|string|max:100',
            'bank_account_holder'            => 'nullable|string|max:100',
            'status'                         => 'required|string|in:approved,active,pending,inactive',
        ]);

        $customReferralCode = $validated['referral_code'] ?? null;
        $referralCommission = isset($validated['referral_commission_percentage'])
            ? (float) $validated['referral_commission_percentage']
            : (float) ($mitra->referral_commission_percentage ?? 5.00);

        unset($validated['referral_code'], $validated['referral_commission_percentage']);

        $mitra->update($validated);

        $finalCode = !empty($customReferralCode)
            ? strtoupper(trim($customReferralCode))
            : ($mitra->referralCodeRecord?->code ?: ('REF-MITRA-' . $mitra->id));

        $mitra->referralCodeRecord()->updateOrCreate(
            ['referrer_type' => Mitra::class, 'referrer_id' => $mitra->id],
            [
                'code'             => $finalCode,
                'commission_type'  => 'percentage',
                'commission_value' => $referralCommission,
                'is_active'        => true,
            ]
        );

        return redirect()->route('superadmin.mitra.all')->with('success', 'Data Mitra berhasil diperbarui.');
    }

    /**
     * Toggle status aktif Mitra.
     */
    public function toggleStatus(Mitra $mitra)
    {
        $newStatus = in_array($mitra->status, ['approved', 'active']) ? 'inactive' : 'approved';
        $mitra->update(['status' => $newStatus]);

        return redirect()->route('superadmin.mitra.all')->with('success', "Status Mitra #{$mitra->id} diubah menjadi {$newStatus}.");
    }

    /**
     * Hapus Mitra (Guarded jika punya cabang/transaksi).
     */
    public function destroy(Mitra $mitra)
    {
        if ($mitra->locations()->exists()) {
            return redirect()->route('superadmin.mitra.all')->with('error', 'Gagal menghapus Mitra: Mitra ini masih memiliki cabang terikat.');
        }

        $mitra->delete();

        return redirect()->route('superadmin.mitra.all')->with('success', 'Mitra berhasil dihapus.');
    }

    /**
     * Laporan Bagi Hasil Revenue Mitra (Revenue Share Report).
     */
    public function revenueShare(Request $request)
    {
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');

        $mitras = Mitra::with('locations')->orderBy('nama_lengkap_ktp')->get();

        $revenueShares = $mitras->map(function ($mitra) use ($startDate, $endDate) {
            $locationIds = $mitra->locations->pluck('id');

            $query = Transaction::whereIn('location_id', $locationIds)
                ->where('status', 'like', 'settlement%');

            if ($startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            }

            $totalGross = (float) $query->sum('gross_amount');
            $totalCount = $query->count();

            $sharePct = (int) ($mitra->revenue_share ?? 70);
            $mitraAmount = round($totalGross * ($sharePct / 100));
            $companyAmount = $totalGross - $mitraAmount;

            // Breakdown per cabang milik mitra ini
            $branchBreakdown = $mitra->locations->map(function ($loc) use ($startDate, $endDate) {
                $q = Transaction::where('location_id', $loc->id)->where('status', 'like', 'settlement%');
                if ($startDate) $q->whereDate('created_at', '>=', $startDate);
                if ($endDate) $q->whereDate('created_at', '<=', $endDate);
                $gross = (float) $q->sum('gross_amount');
                $cnt = $q->count();
                return [
                    'name'         => $loc->name,
                    'status'       => $loc->is_active ? 'Active' : 'Inactive',
                    'revenue'      => $gross,
                    'transactions' => $cnt,
                ];
            })->values();

            // Breakdown per tipe layanan room
            $serviceBreakdown = DB::table('transactions')
                ->whereIn('location_id', $locationIds)
                ->where('status', 'like', 'settlement%')
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->select(DB::raw("COALESCE(NULLIF(room_type, ''), 'Meeting Room') as service_name"), DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(gross_amount) as total_rev'))
                ->groupBy('service_name')
                ->get()
                ->map(function ($t) use ($sharePct) {
                    $rev = (float) $t->total_rev;
                    $mitraShare = round($rev * ($sharePct / 100));
                    return [
                        'service'      => $t->service_name,
                        'transactions' => $t->tx_count,
                        'revenue'      => $rev,
                        'share'        => $mitraShare,
                    ];
                })->values();

            return [
                'id'                  => $mitra->id,
                'name'                => $mitra->nama_lengkap_ktp,
                'email'               => $mitra->alamat_email ?: '-',
                'branches_count'      => $mitra->locations->count(),
                'branches_list'       => $mitra->locations->pluck('name')->implode(', ') ?: '-',
                'revenue_share_pct'   => $sharePct,
                'company_share_pct'   => 100 - $sharePct,
                'total_transactions'  => $totalCount,
                'total_revenue'       => $totalGross,
                'mitra_share_amount'  => $mitraAmount,
                'company_share_amount'=> $companyAmount,
                'bank_name'           => $mitra->bank_name ?: '-',
                'bank_account_number' => $mitra->bank_account_number ?: '-',
                'bank_account_holder' => $mitra->bank_account_holder ?: '-',
                'branch_breakdown'    => $branchBreakdown,
                'service_breakdown'   => $serviceBreakdown,
            ];
        });

        // Metrics Agregat Summary
        $summary = [
            'totalRevenue'      => $revenueShares->sum('total_revenue'),
            'totalMitraShare'   => $revenueShares->sum('mitra_share_amount'),
            'totalCompanyShare' => $revenueShares->sum('company_share_amount'),
            'totalTransactions' => $revenueShares->sum('total_transactions'),
        ];

        // Paginate items (10 per page)
        $perPage = 10;
        $page = (int) $request->input('page', 1);
        $paginatedShares = new LengthAwarePaginator(
            $revenueShares->forPage($page, $perPage)->values(),
            $revenueShares->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('layouts.superadmin.revenue-share-mitra', [
            'revenueShares' => $paginatedShares,
            'summary'       => $summary,
            'startDate'     => $startDate,
            'endDate'       => $endDate,
        ]);
    }

    /**
     * Display all Mitra Payout requests for Finance / Superadmin disbursement.
     */
    public function payouts(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = MitraPayout::with(['mitra.user', 'mitra.locations', 'location']);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('payout_number', 'like', "%{$search}%")
                  ->orWhere('bank_reference', 'like', "%{$search}%")
                  ->orWhereHas('mitra', function ($mq) use ($search) {
                      $mq->where('nama_lengkap_ktp', 'like', "%{$search}%")
                         ->orWhere('alamat_email', 'like', "%{$search}%");
                  });
            });
        }

        $payouts = $query->latest()->paginate(15);

        // Quick metrics for top stat cards
        $totalPending = (float) MitraPayout::where('status', 'pending')->sum('mitra_amount');
        $totalPaid = (float) MitraPayout::where('status', 'paid')->sum('mitra_amount');
        $countPending = MitraPayout::where('status', 'pending')->count();
        $countPaid = MitraPayout::where('status', 'paid')->count();

        return view('layouts.superadmin.mitra.payouts', compact(
            'payouts', 'status', 'search', 'totalPending', 'totalPaid', 'countPending', 'countPaid'
        ));
    }

    /**
     * Mark a Mitra payout request as Paid with bank reference and transfer proof attachment.
     */
    public function markPayoutPaid(Request $request, $id)
    {
        $payout = MitraPayout::findOrFail($id);

        $request->validate([
            'transfer_date'   => 'required|date',
            'bank_reference'  => 'nullable|string|max:100',
            'transfer_proof'  => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes'           => 'nullable|string|max:500',
        ]);

        $proofPath = $payout->transfer_proof_path;
        if ($request->hasFile('transfer_proof')) {
            $proofPath = $request->file('transfer_proof')->store('payout_proofs/mitra', 'public');
        }

        $payout->update([
            'status'              => 'paid',
            'transfer_date'       => $request->input('transfer_date'),
            'bank_reference'      => $request->input('bank_reference') ?: ('TRX-BCA-' . date('Ymd') . rand(1000, 9999)),
            'transfer_proof_path' => $proofPath,
            'notes'               => $request->input('notes'),
        ]);

        return back()->with('success', "Pencairan dana {$payout->payout_number} sebesar Rp " . number_format($payout->mitra_amount, 0, ',', '.') . " berhasil ditandai Lunas dan bukti transfer telah dicatat.");
    }

    /**
     * Reject a Mitra payout request with notes.
     */
    public function rejectPayout(Request $request, $id)
    {
        $payout = MitraPayout::findOrFail($id);

        $request->validate([
            'notes' => 'required|string|max:500',
        ]);

        $payout->update([
            'status' => 'rejected',
            'notes'  => $request->input('notes'),
        ]);

        return back()->with('success', "Pengajuan pencairan {$payout->payout_number} telah ditolak.");
    }
}
