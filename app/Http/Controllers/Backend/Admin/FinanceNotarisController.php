<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Constants\NotarisConstants;
use App\Http\Controllers\Concerns\ManagesNotarisServices;
use App\Http\Controllers\Controller;
use App\Models\NotarisPayout;
use App\Models\NotarisProfile;
use App\Models\NotarisServiceRequest;
use App\Models\ReferralCode;
use App\Models\User;
use App\Services\NotarisService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FinanceNotarisController extends Controller
{
    use ManagesNotarisServices;

    protected NotarisService $notarisService;

    public function __construct(NotarisService $notarisService)
    {
        $this->notarisService = $notarisService;
    }

    /**
     * Index fallback: route to appropriate page
     */
    public function index(Request $request)
    {
        $tab = $request->query('tab');
        if ($tab === 'orders') {
            return redirect()->route('admin.notaris.orders');
        }
        if ($tab === 'payouts') {
            return redirect()->route('admin.notaris.payouts');
        }
        if ($tab === 'services') {
            return redirect()->route('admin.notaris.services');
        }

        return $this->rekanan($request);
    }

    /**
     * Halaman 4: Katalog Tarif & Layanan Legalitas (Khusus Finance & Superadmin)
     */
    public function services(Request $request)
    {
        $this->authorizeNotarisServiceManager();

        $viewData = $this->buildNotarisServicesViewData($request);
        $viewData['pendingPayoutsCount'] = NotarisPayout::where('status', 'pending')->count();

        return view('layouts.admin.notaris.services', $viewData);
    }

    /**
     * Halaman 1: Rekanan & Pengaturan Komisi Notaris
     */
    public function rekanan(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $query = NotarisProfile::with(['user', 'payouts', 'serviceRequests', 'referralCodeRecord']);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_sk', 'like', "%{$search}%")
                  ->orWhere('wilayah_kerja', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $notarisList = $query->latest()->paginate(12)->withQueryString();

        $counts = [
            'all'       => NotarisProfile::count(),
            'approved'  => NotarisProfile::where('status', 'approved')->count(),
            'pending'   => NotarisProfile::where('status', 'pending')->count(),
            'suspended' => NotarisProfile::where('status', 'suspended')->count(),
        ];

        $pendingPayoutsCount = NotarisPayout::where('status', 'pending')->count();
        $avgCommission = round((float) (NotarisProfile::where('status', 'approved')->avg('fee_share') ?: 60.0), 1);

        return view('layouts.admin.notaris.rekanan', compact(
            'notarisList',
            'counts',
            'status',
            'search',
            'pendingPayoutsCount',
            'avgCommission'
        ));
    }

    /**
     * Halaman 2: Pesanan Layanan Legalitas & Komisi Notaris
     */
    public function orders(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');

        $query = NotarisServiceRequest::with(['service', 'user', 'notarisProfile', 'branchLocation', 'documents', 'contract']);

        if ($status && $status !== 'all') {
            if ($status === 'unpaid') {
                $query->where('payment_status', '!=', NotarisConstants::PAYMENT_PAID)
                      ->where('status', '!=', NotarisConstants::STATUS_CANCELLED);
            } elseif ($status === 'paid') {
                $query->where('payment_status', NotarisConstants::PAYMENT_PAID);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                  ->orWhereHas('notarisProfile', fn($nq) => $nq->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all'         => NotarisServiceRequest::count(),
            'unpaid'      => NotarisServiceRequest::where('payment_status', '!=', NotarisConstants::PAYMENT_PAID)->where('status', '!=', NotarisConstants::STATUS_CANCELLED)->count(),
            'paid'        => NotarisServiceRequest::where('payment_status', NotarisConstants::PAYMENT_PAID)->count(),
            'completed'   => NotarisServiceRequest::where('status', 'completed')->count(),
            'in_progress' => NotarisServiceRequest::where('status', 'in_progress')->count(),
            'cancelled'   => NotarisServiceRequest::where('status', 'cancelled')->count(),
        ];

        $metrics = [
            'total_revenue'      => (float) NotarisServiceRequest::where('payment_status', 'paid')->sum('total_package_price'),
            'total_pending'      => (float) NotarisServiceRequest::where('payment_status', '!=', 'paid')->where('status', '!=', 'cancelled')->sum('total_package_price'),
            'total_notaris_fee'  => (float) NotarisServiceRequest::where('payment_status', 'paid')->sum('notaris_fee'),
            'total_platform_fee' => (float) NotarisServiceRequest::where('payment_status', 'paid')->sum('urban_fee'),
        ];

        $pendingPayoutsCount = NotarisPayout::where('status', 'pending')->count();

        return view('layouts.admin.notaris.orders', compact(
            'orders',
            'counts',
            'status',
            'search',
            'metrics',
            'pendingPayoutsCount'
        ));
    }

    /**
     * Konfirmasi pembayaran lunas secara manual oleh tim Finance.
     */
    public function confirmPayment(Request $request, $id)
    {
        $order = NotarisServiceRequest::findOrFail($id);
        if ($order->isPaid()) {
            return back()->with('info', "Pesanan {$order->request_number} sudah berstatus lunas.");
        }

        $paymentType = $request->input('payment_type', 'manual_transfer');
        $this->notarisService->handlePaymentSettlement($order->midtrans_order_id ?: $order->request_number, $paymentType);

        return back()->with('success', "Pembayaran pesanan {$order->request_number} berhasil diverifikasi & dicatat lunas oleh Finance.");
    }

    /**
     * Halaman 3: Pencairan Komisi (Payouts) Notaris
     */
    public function payouts(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $query = NotarisPayout::with(['notarisProfile.user', 'approvedBy']);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('payout_number', 'like', "%{$search}%")
                  ->orWhereHas('notarisProfile', fn($nq) => $nq->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $payouts = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all'      => NotarisPayout::count(),
            'pending'  => NotarisPayout::where('status', 'pending')->count(),
            'paid'     => NotarisPayout::where('status', 'paid')->count(),
            'rejected' => NotarisPayout::where('status', 'rejected')->count(),
        ];

        $metrics = [
            'total_paid'     => (float) NotarisPayout::where('status', 'paid')->sum('amount'),
            'total_pending'  => (float) NotarisPayout::where('status', 'pending')->sum('amount'),
            'pending_count'  => (int) $counts['pending'],
        ];

        $pendingPayoutsCount = $counts['pending'];

        return view('layouts.admin.notaris.payouts', compact(
            'payouts',
            'counts',
            'status',
            'search',
            'metrics',
            'pendingPayoutsCount'
        ));
    }

    /**
     * Update Persentase Komisi & Detail Rekanan Notaris
     */
    public function updateCommission(Request $request, $id)
    {
        $profile = NotarisProfile::findOrFail($id);

        $request->validate([
            'fee_share'                      => 'required|numeric|min:0|max:100',
            'referral_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'nama_lengkap'                   => 'required|string|max:255',
            'phone'                          => 'required|string|max:20',
            'wilayah_kerja'                  => 'required|string|max:100',
            'bank_name'                      => 'nullable|string|max:100',
            'bank_account_number'            => 'nullable|string|max:50',
            'bank_account_holder'            => 'nullable|string|max:255',
            'status'                         => 'required|in:approved,pending,suspended',
        ]);

        $profile->update([
            'fee_share'           => $request->input('fee_share'),
            'nama_lengkap'        => $request->input('nama_lengkap'),
            'phone'               => $request->input('phone'),
            'wilayah_kerja'       => $request->input('wilayah_kerja'),
            'bank_name'           => $request->input('bank_name'),
            'bank_account_number' => $request->input('bank_account_number'),
            'bank_account_holder' => $request->input('bank_account_holder'),
            'status'              => $request->input('status'),
        ]);

        if ($request->filled('referral_commission_percentage')) {
            $referralCommission = (float) $request->input('referral_commission_percentage');
            if ($profile->referralCodeRecord) {
                $profile->referralCodeRecord->update(['commission_value' => $referralCommission]);
            } else {
                $referralCode = 'NOT-' . strtoupper(Str::random(6));
                while (ReferralCode::where('code', $referralCode)->exists()) {
                    $referralCode = 'NOT-' . strtoupper(Str::random(6));
                }
                $profile->referralCodeRecord()->create([
                    'code'             => $referralCode,
                    'commission_type'  => 'percentage',
                    'commission_value' => $referralCommission,
                    'is_active'        => true,
                ]);
            }
        }

        return back()->with('success', "Pengaturan komisi & data rekanan '{$profile->nama_lengkap}' berhasil diperbarui ke {$profile->fee_share}%.");
    }

    /**
     * Tambah Rekanan Notaris Baru dari Panel Finance
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'                           => 'required|string|max:255',
            'email'                          => 'required|email|unique:users,email',
            'password'                       => 'required|string|min:6',
            'sk_number'                      => 'required|string|max:100|unique:notaris_profiles,nomor_sk',
            'phone'                          => 'required|string|max:20',
            'city'                           => 'required|string|max:100',
            'office_address'                 => 'required|string',
            'commission_rate'                => 'required|numeric|min:0|max:100',
            'referral_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'bank_name'                      => 'nullable|string|max:50',
            'bank_account_number'            => 'nullable|string|max:50',
            'bank_account_holder'            => 'nullable|string|max:255',
            'status'                         => 'required|in:approved,pending,suspended',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name'     => $request->input('name'),
                'email'    => $request->input('email'),
                'password' => Hash::make($request->input('password')),
                'role'     => 'notaris',
                'telephone'=> $request->input('phone'),
            ]);

            $referralCode = 'NOT-' . strtoupper(Str::random(6));
            while (ReferralCode::where('code', $referralCode)->exists()) {
                $referralCode = 'NOT-' . strtoupper(Str::random(6));
            }

            $profile = NotarisProfile::create([
                'nama_lengkap'        => $request->input('name'),
                'nomor_sk'            => $request->input('sk_number'),
                'email'               => $user->email,
                'phone'               => $request->input('phone'),
                'alamat_kantor'       => $request->input('office_address'),
                'wilayah_kerja'       => $request->input('city'),
                'fee_share'           => $request->input('commission_rate', 70.00),
                'bank_name'           => $request->input('bank_name'),
                'bank_account_number' => $request->input('bank_account_number'),
                'bank_account_holder' => $request->input('bank_account_holder'),
                'status'              => $request->input('status', 'approved'),
            ]);

            $referralCommission = (float) $request->input('referral_commission_percentage', 10.00);
            $profile->referralCodeRecord()->create([
                'code'             => $referralCode,
                'commission_type'  => 'percentage',
                'commission_value' => $referralCommission,
                'is_active'        => true,
            ]);

            $user->update(['notaris_profile_id' => $profile->id]);

            DB::commit();

            return back()->with('success', "Rekanan Notaris '{$profile->nama_lengkap}' berhasil ditambahkan.");
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating notaris in Finance: ' . $e->getMessage());
            return back()->with('error', 'Gagal menambahkan rekanan notaris: ' . $e->getMessage());
        }
    }

    /**
     * Finance Menyetujui & Membayar Pencairan Komisi Notaris (Payout)
     */
    public function approvePayout(Request $request, $id)
    {
        $payout = NotarisPayout::findOrFail($id);

        $request->validate([
            'payout_date'        => 'required|date',
            'payment_proof'      => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes'              => 'nullable|string|max:500',
        ]);

        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $proofPath = $request->file('payment_proof')->store('notaris-payout-proofs', 'public');
        }

        $payout->update([
            'status'             => 'paid',
            'payout_date'        => $request->input('payout_date'),
            'payment_proof_path' => $proofPath ?: $payout->payment_proof_path,
            'notes'              => $request->input('notes') ?: $payout->notes,
            'approved_by'        => auth()->id(),
        ]);

        return back()->with('success', "Pencairan dana {$payout->payout_number} sebesar Rp " . number_format($payout->amount, 0, ',', '.') . " berhasil disetujui & ditandai Lunas.");
    }

    /**
     * Finance Menolak Pencairan Komisi Notaris
     */
    public function rejectPayout(Request $request, $id)
    {
        $payout = NotarisPayout::findOrFail($id);

        $request->validate([
            'rejection_notes' => 'required|string|max:500',
        ]);

        $payout->update([
            'status'      => 'rejected',
            'notes'       => 'Ditolak Finance: ' . $request->input('rejection_notes'),
            'approved_by' => auth()->id(),
        ]);

        return back()->with('success', "Pencairan dana {$payout->payout_number} telah ditolak.");
    }
}
