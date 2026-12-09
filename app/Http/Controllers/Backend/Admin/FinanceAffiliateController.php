<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateCommission;
use App\Models\AffiliateCommissionRule;
use App\Models\AffiliateProfile;
use App\Models\Location;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FinanceAffiliateController extends Controller
{
    /**
     * Wajib Role Finance atau Superadmin untuk mengakses seluruh fitur Finance Affiliate
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!$user || !in_array($user->role, ['finance', 'superadmin'], true)) {
                abort(403, 'Akses terbatas untuk Finance dan Superadmin.');
            }
            return $next($request);
        });
    }

    /**
     * Tampilkan Halaman Master Aturan Komisi (Finance & Superadmin).
     */
    public function rulesIndex()
    {
        $rules = AffiliateCommissionRule::with(['roomType', 'location', 'creator'])
            ->orderBy('id', 'desc')
            ->get();

        $locations = Location::all(['id', 'name']);
        $roomTypes = RoomType::all(['id', 'name']);

        return view('layouts.admin.affiliate.finance-rules', compact('rules', 'locations', 'roomTypes'));
    }

    /**
     * Simpan Aturan Komisi Baru.
     */
    public function storeRule(Request $request)
    {
        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'commission_percentage' => 'required|numeric|min:0.1|max:100',
            'room_type_id'          => 'nullable|exists:room_types,id',
            'location_id'           => 'nullable|exists:locations,id',
            'notes'                 => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['is_active']  = true;

        AffiliateCommissionRule::create($validated);

        return redirect()->route('admin.finance.affiliate.rules')
            ->with('success', 'Aturan komisi affiliate berhasil ditambahkan.');
    }

    /**
     * Update Aturan Komisi.
     */
    public function updateRule(Request $request, $id)
    {
        $rule = AffiliateCommissionRule::findOrFail($id);

        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'commission_percentage' => 'required|numeric|min:0.1|max:100',
            'room_type_id'          => 'nullable|exists:room_types,id',
            'location_id'           => 'nullable|exists:locations,id',
            'notes'                 => 'nullable|string',
        ]);

        $rule->update($validated);

        return redirect()->route('admin.finance.affiliate.rules')
            ->with('success', 'Aturan komisi berhasil diperbarui.');
    }

    /**
     * Toggle Status Aktif Aturan Komisi.
     */
    public function toggleRule($id)
    {
        $rule = AffiliateCommissionRule::findOrFail($id);
        $rule->update(['is_active' => !$rule->is_active]);

        $statusStr = $rule->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('admin.finance.affiliate.rules')
            ->with('success', "Aturan komisi berhasil {$statusStr}.");
    }

    /**
     * Hapus Aturan Komisi.
     */
    public function destroyRule($id)
    {
        $rule = AffiliateCommissionRule::findOrFail($id);
        $rule->delete();

        return redirect()->route('admin.finance.affiliate.rules')
            ->with('success', 'Aturan komisi berhasil dihapus.');
    }

    /**
     * Tampilkan Halaman Rekap & Pembayaran (Payout) Komisi Affiliate.
     */
    public function payoutIndex(Request $request)
    {
        $status = $request->get('status', 'earned'); // default 'earned' (siap cair)

        $query = AffiliateCommission::with([
            'affiliateProfile.user',
            'transaction',
            'invoice',
            'location'
        ])->orderBy('id', 'desc');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        $commissions = $query->paginate(20);

        // Rekap Statistik Keseluruhan
        $totalEarned = AffiliateCommission::where('status', 'earned')->sum('commission_amount');
        $totalPaid   = AffiliateCommission::where('status', 'paid')->sum('commission_amount');
        $totalPending= AffiliateCommission::where('status', 'pending')->sum('commission_amount');

        $locations = Location::all(['id', 'name']);

        // Data grup per affiliate untuk modal transfer batch
        $earnedByAffiliates = AffiliateProfile::whereHas('commissions', function ($q) {
            $q->where('status', 'earned');
        })->with(['user', 'commissions' => function ($q) {
            $q->where('status', 'earned');
        }])->get();

        return view('layouts.admin.affiliate.finance-payouts', compact(
            'commissions',
            'totalEarned',
            'totalPaid',
            'totalPending',
            'status',
            'locations',
            'earnedByAffiliates'
        ));
    }

    /**
     * Proses Pembayaran Komisi dengan Upload Bukti Transfer (Atomic & Anti-Race Condition).
     */
    public function processPayout(Request $request)
    {
        $request->validate([
            'commission_ids'    => 'required|array|min:1',
            'commission_ids.*'  => 'integer|exists:affiliate_commissions,id',
            'payment_reference' => 'nullable|string|max:100',
            'payout_proof'      => 'required_without:payment_proof|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'payment_proof'     => 'required_without:payout_proof|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'notes'             => 'nullable|string|max:500',
        ]);

        $proofFile = $request->file('payout_proof') ?? $request->file('payment_proof');
        $proofPath = $proofFile->store('affiliate-payouts', 'public');
        $paymentRef = $request->payment_reference ?: ('PAYOUT-' . strtoupper(uniqid()));

        try {
            DB::transaction(function () use ($request, $proofPath, $paymentRef) {
                // Kunci baris komisi dengan lockForUpdate untuk mencegah double payout (Race Condition Prevention)
                $commissions = AffiliateCommission::whereIn('id', $request->commission_ids)
                    ->where('status', 'earned')
                    ->lockForUpdate()
                    ->get();

                if ($commissions->isEmpty()) {
                    throw new \Exception('Tidak ada komisi berstatus "earned" yang valid untuk dicairkan.');
                }

                $paidAt = now();
                $paidBy = auth()->id();

                foreach ($commissions as $comm) {
                    $comm->update([
                        'status'            => 'paid',
                        'paid_at'           => $paidAt,
                        'paid_by'           => $paidBy,
                        'payment_reference' => $paymentRef,
                        'payout_proof_file' => $proofPath,
                        'notes'             => $request->notes ?: $comm->notes,
                    ]);
                }

                Log::info('Affiliate Commissions Payout Processed', [
                    'count'             => $commissions->count(),
                    'total_amount'      => $commissions->sum('commission_amount'),
                    'payment_reference' => $paymentRef,
                    'paid_by'           => $paidBy,
                ]);
            });

            return redirect()->route('admin.finance.affiliate.payouts')
                ->with('success', 'Pembayaran komisi berhasil diproses dan bukti transfer tersimpan.');

        } catch (\Exception $e) {
            // Hapus file yang sempat diupload jika transaksi DB gagal
            Storage::disk('public')->delete($proofPath);

            Log::error('Error processing affiliate payout: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Gagal memproses payout: ' . $e->getMessage());
        }
    }

    /**
     * Download Bukti Pembayaran Payout.
     */
    public function downloadProof($id)
    {
        $commission = AffiliateCommission::findOrFail($id);

        if (!$commission->payout_proof_file || !Storage::disk('public')->exists($commission->payout_proof_file)) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        return Storage::disk('public')->download($commission->payout_proof_file);
    }
}
