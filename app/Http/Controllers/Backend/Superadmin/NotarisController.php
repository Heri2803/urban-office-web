<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Concerns\ManagesNotarisServices;
use App\Http\Controllers\Controller;
use App\Constants\NotarisConstants;
use App\Models\NotarisPayout;
use App\Models\NotarisProfile;
use App\Models\NotarisService as NotarisServiceModel;
use App\Models\NotarisServiceRequest;
use App\Models\ReferralCode;
use App\Models\ServicePrice;
use App\Models\User;
use App\Services\NotarisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NotarisController extends Controller
{
    use ManagesNotarisServices;

    protected NotarisService $notarisService;

    public function __construct(NotarisService $notarisService)
    {
        $this->notarisService = $notarisService;
    }

    /**
     * Display all Notaris partners with filters and status management.
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = NotarisProfile::with(['user', 'referralCodeRecord']);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_sk', 'like', "%{$search}%")
                  ->orWhere('wilayah_kerja', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $notarisList = $query->latest()->paginate(15);

        // Summary counts
        $counts = [
            'all'       => NotarisProfile::count(),
            'approved'  => NotarisProfile::where('status', 'approved')->count(),
            'pending'   => NotarisProfile::where('status', 'pending')->count(),
            'suspended' => NotarisProfile::where('status', 'suspended')->count(),
        ];

        return view('layouts.superadmin.notaris.index', compact('notarisList', 'counts', 'status', 'search'));
    }

    /**
     * Store a new Notaris partner created by Superadmin.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email',
            'password'        => 'required|string|min:6',
            'office_name'     => 'required|string|max:255',
            'sk_number'       => 'required|string|max:100|unique:notaris_profiles,nomor_sk',
            'phone'           => 'required|string|max:20',
            'city'            => 'required|string|max:100',
            'office_address'  => 'required|string',
            'commission_rate'                => 'required|numeric|min:0|max:100',
            'referral_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'bank_name'                      => 'nullable|string|max:50',
            'bank_account_number'            => 'nullable|string|max:50',
            'bank_account_holder'            => 'nullable|string|max:255',
            'status'                         => 'required|in:approved,pending,suspended',
        ]);

        DB::beginTransaction();
        try {
            // 1. Create User with role 'notaris'
            $user = User::create([
                'name'      => $request->input('name'),
                'email'     => $request->input('email'),
                'password'  => Hash::make($request->input('password')),
                'telephone' => $request->input('phone'),
                'role'      => 'notaris',
            ]);

            // 2. Generate referral code
            $referralCode = 'NOT-' . strtoupper(Str::random(6));
            while (ReferralCode::where('code', $referralCode)->exists()) {
                $referralCode = 'NOT-' . strtoupper(Str::random(6));
            }

            // 3. Create NotarisProfile
            $profile = NotarisProfile::create([
                'nama_lengkap'        => $request->input('office_name'),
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

            // Simpan kode referral ke tabel polimorfik referral_codes
            $referralCommission = (float) $request->input('referral_commission_percentage', 10.00);
            $profile->referralCodeRecord()->create([
                'code'             => $referralCode,
                'commission_type'  => 'percentage',
                'commission_value' => $referralCommission,
                'is_active'        => true,
            ]);

            // 4. Link back to User
            $user->update(['notaris_profile_id' => $profile->id]);

            DB::commit();

            return back()->with('success', "Rekanan Notaris baru '{$profile->nama_lengkap}' berhasil ditambahkan.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating notaris in superadmin: ' . $e->getMessage());
            return back()->with('error', 'Gagal menambahkan rekanan notaris: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing Notaris partner profile.
     */
    public function update(Request $request, $id)
    {
        $profile = NotarisProfile::findOrFail($id);

        $request->validate([
            'office_name'                    => 'required|string|max:255',
            'sk_number'                      => 'required|string|max:100|unique:notaris_profiles,nomor_sk,' . $profile->id,
            'phone'                          => 'required|string|max:20',
            'city'                           => 'required|string|max:100',
            'office_address'                 => 'required|string',
            'commission_rate'                => 'required|numeric|min:0|max:100',
            'referral_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'bank_name'                      => 'nullable|string|max:50',
            'bank_account_number'            => 'nullable|string|max:50',
            'bank_account_holder'            => 'nullable|string|max:255',
            'status'                         => 'required|in:approved,pending,suspended,rejected',
        ]);

        $profile->update([
            'nama_lengkap'        => $request->input('office_name', $profile->nama_lengkap),
            'nomor_sk'            => $request->input('sk_number', $profile->nomor_sk),
            'phone'               => $request->input('phone', $profile->phone),
            'wilayah_kerja'       => $request->input('city', $profile->wilayah_kerja),
            'alamat_kantor'       => $request->input('office_address', $profile->alamat_kantor),
            'fee_share'           => $request->input('commission_rate', $profile->fee_share),
            'bank_name'           => $request->input('bank_name', $profile->bank_name),
            'bank_account_number' => $request->input('bank_account_number', $profile->bank_account_number),
            'bank_account_holder' => $request->input('bank_account_holder', $profile->bank_account_holder),
            'status'                         => $request->input('status', $profile->status),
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

        return back()->with('success', "Data profil rekanan Notaris '{$profile->nama_lengkap}' berhasil diperbarui.");
    }

    /**
     * Toggle or update Notaris status (approve, reject, suspend).
     */
    public function updateStatus(Request $request, $id)
    {
        $profile = NotarisProfile::findOrFail($id);

        $request->validate([
            'status'           => 'required|in:approved,pending,suspended,rejected',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        $status = $request->input('status');
        $profile->status = $status;
        $statusLabel = $status;

        if ($status === 'approved') {
            $profile->verified_at = now();
            $profile->rejection_reason = null;
            $profile->notes = null;
            $statusLabel = 'disetujui (Aktif)';
        } elseif ($status === 'rejected') {
            $reason = $request->input('rejection_reason', 'Dokumen SK belum memenuhi kriteria.');
            $profile->rejection_reason = $reason;
            $profile->notes = $reason;
            $statusLabel = 'ditolak';
        } elseif ($status === 'suspended') {
            $statusLabel = 'ditangguhkan (Suspended)';
        }

        $profile->save();

        return back()->with('success', "Status rekanan Notaris '{$profile->nama_lengkap}' berhasil diubah menjadi {$statusLabel}.");
    }

    /**
     * Display all legal requests across the entire network for Superadmin monitoring & assignment.
     */
    public function requests(Request $request)
    {
        $status = $request->query('status', 'all');
        $notarisId = $request->query('notaris_id');
        $search = $request->query('search');

        $query = NotarisServiceRequest::with(['service', 'user', 'notarisProfile', 'branchLocation', 'documents', 'contract']);

        if ($status && $status !== 'all') {
            if ($status === 'unpaid') {
                $query->where('payment_status', '!=', NotarisConstants::PAYMENT_PAID)
                      ->where('status', '!=', NotarisConstants::STATUS_CANCELLED);
            } elseif ($status === 'ready') {
                $query->where('payment_status', NotarisConstants::PAYMENT_PAID)
                      ->whereNull('notaris_profile_id')
                      ->where('status', '!=', NotarisConstants::STATUS_CANCELLED);
            } elseif ($status === 'assigned') {
                $query->whereNotNull('notaris_profile_id')
                      ->where('status', NotarisConstants::STATUS_ASSIGNED);
            } else {
                $query->where('status', $status);
            }
        }

        if ($notarisId) {
            $query->where('notaris_profile_id', $notarisId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $requests = $query->latest()->paginate(15)->withQueryString();
        $allNotaries = NotarisProfile::where('status', 'approved')->orderBy('nama_lengkap')->get();

        $counts = [
            'all'         => NotarisServiceRequest::count(),
            'unpaid'      => NotarisServiceRequest::where('payment_status', '!=', NotarisConstants::PAYMENT_PAID)->where('status', '!=', NotarisConstants::STATUS_CANCELLED)->count(),
            'ready'       => NotarisServiceRequest::where('payment_status', NotarisConstants::PAYMENT_PAID)->whereNull('notaris_profile_id')->where('status', '!=', NotarisConstants::STATUS_CANCELLED)->count(),
            'assigned'    => NotarisServiceRequest::whereNotNull('notaris_profile_id')->where('status', NotarisConstants::STATUS_ASSIGNED)->count(),
            'in_progress' => NotarisServiceRequest::where('status', NotarisConstants::STATUS_IN_PROGRESS)->count(),
            'completed'   => NotarisServiceRequest::where('status', NotarisConstants::STATUS_COMPLETED)->count(),
            'cancelled'   => NotarisServiceRequest::where('status', NotarisConstants::STATUS_CANCELLED)->count(),
        ];

        return view('layouts.superadmin.notaris.requests', compact('requests', 'allNotaries', 'status', 'notarisId', 'search', 'counts'));
    }

    /**
     * Konfirmasi pembayaran lunas secara manual oleh Superadmin (misal: Transfer Bank Manual / Kas).
     */
    public function confirmPayment(Request $request, $id)
    {
        $order = NotarisServiceRequest::findOrFail($id);
        if ($order->isPaid()) {
            return back()->with('info', "Pesanan {$order->request_number} sudah berstatus lunas.");
        }

        $paymentType = $request->input('payment_type', 'manual_transfer');
        $this->notarisService->handlePaymentSettlement($order->midtrans_order_id ?: $order->request_number, $paymentType);

        return back()->with('success', "Pembayaran pesanan {$order->request_number} berhasil diverifikasi & tercatat lunas. Kini pesanan siap ditugaskan.");
    }

    /**
     * Reassign an order to another approved Notaris partner.
     */
    public function reassign(Request $request, $id)
    {
        $order = NotarisServiceRequest::findOrFail($id);

        $request->validate([
            'notaris_profile_id' => 'required|exists:notaris_profiles,id',
        ]);

        $newNotarisId = $request->input('notaris_profile_id');
        $this->notarisService->assignNotaris($order->id, $newNotarisId);

        return back()->with('success', "Pesanan {$order->request_number} berhasil dialokasikan ke notaris yang dipilih.");
    }

    /**
     * CASE 8: Process cancellation and refund for a legal service request.
     */
    public function cancelAndRefund(Request $request, $id)
    {
        $order = NotarisServiceRequest::findOrFail($id);

        $request->validate([
            'cancelled_by_type'     => 'required|in:customer,notaris,admin',
            'cancellation_reason'   => 'required|string|max:1000',
            'cancellation_fee'      => 'nullable|numeric|min:0',
            'refund_bank_name'      => 'nullable|string|max:50',
            'refund_account_number' => 'nullable|string|max:50',
            'refund_account_holder' => 'nullable|string|max:255',
            'refund_proof_file'     => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        try {
            $this->notarisService->processCancellationAndRefund($order->id, [
                'cancelled_by_type'     => $request->input('cancelled_by_type'),
                'cancellation_reason'   => $request->input('cancellation_reason'),
                'cancellation_fee'      => (float) $request->input('cancellation_fee', 0),
                'refund_bank_name'      => $request->input('refund_bank_name'),
                'refund_account_number' => $request->input('refund_account_number'),
                'refund_account_holder' => $request->input('refund_account_holder'),
                'refund_proof_file'     => $request->file('refund_proof_file'),
                'admin_user'            => auth()->user(),
            ]);

            return back()->with('success', "Pesanan {$order->request_number} berhasil dibatalkan dan diproses pengembalian dananya (Case 8).");
        } catch (\Exception $e) {
            Log::error('Error processing cancellation and refund: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses pembatalan: ' . $e->getMessage());
        }
    }

    /**
     * Display all payouts with status filtering, search, metrics, and pagination.
     */
    public function payouts(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = NotarisPayout::with(['notarisProfile.user', 'serviceRequest.service', 'approvedBy']);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('payout_number', 'like', "%{$search}%")
                  ->orWhere('bank_account_number', 'like', "%{$search}%")
                  ->orWhere('bank_account_holder', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%")
                  ->orWhereHas('notarisProfile', function ($nq) use ($search) {
                      $nq->where('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('wilayah_kerja', 'like', "%{$search}%");
                  })
                  ->orWhereHas('serviceRequest', function ($sq) use ($search) {
                      $sq->where('request_number', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  });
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
            'total_paid'    => (float) NotarisPayout::where('status', 'paid')->sum('amount'),
            'total_pending' => (float) NotarisPayout::where('status', 'pending')->sum('amount'),
            'total_all'     => (float) NotarisPayout::sum('amount'),
        ];

        return view('layouts.superadmin.notaris.payouts', compact('payouts', 'status', 'search', 'counts', 'metrics'));
    }

    /**
     * Mark a payout request as Paid with transfer proof attachment.
     */
    public function markPayoutPaid(Request $request, $id)
    {
        $payout = NotarisPayout::findOrFail($id);

        $request->validate([
            'transfer_date'  => 'required|date',
            'transfer_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes'          => 'nullable|string|max:500',
        ]);

        $proofPath = null;
        if ($request->hasFile('transfer_proof')) {
            $proofPath = $request->file('transfer_proof')->store('notaris-payout-proofs', 'public');
        }

        $payout->update([
            'status'             => 'paid',
            'payout_date'        => $request->input('transfer_date') ?: now(),
            'payment_proof_path' => $proofPath ?: $payout->payment_proof_path,
            'notes'              => $request->input('notes') ?: $payout->notes,
            'approved_by'        => auth()->id(),
        ]);

        return back()->with('success', "Pencairan dana {$payout->payout_number} sebesar Rp " . number_format($payout->amount, 0, ',', '.') . " berhasil ditandai Lunas.");
    }

    // ================================================================
    // KATALOG LAYANAN NOTARIS (CRUD)
    // ================================================================

    /**
     * Display all notaris services with category filter, search, and performant pagination.
     */
    public function services(Request $request)
    {
        $this->authorizeNotarisServiceManager();

        return view('layouts.superadmin.notaris.services', $this->buildNotarisServicesViewData($request));
    }
}
