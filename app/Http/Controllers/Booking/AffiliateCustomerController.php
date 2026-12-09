<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\AffiliateCommission;
use App\Models\AffiliateProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AffiliateCustomerController extends Controller
{
    /**
     * Halaman Utama Affiliate di Portal Customer.
     * Jika belum terdaftar -> Tampilkan form join instan.
     * Jika sudah terdaftar -> Tampilkan dashboard performa & link referral unik.
     */
    public function index()
    {
        $user = auth()->user();
        $affiliate = $user->affiliateProfile;

        if (!$affiliate) {
            return view('layouts.customer.affiliate.join');
        }

        // Ambil data statistik dan komisi
        $commissions = AffiliateCommission::where('affiliate_profile_id', $affiliate->id)
            ->with(['transaction', 'invoice', 'location'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        $totalEarned  = $affiliate->totalEarnedCommission();
        $totalPaid    = $affiliate->totalPaidCommission();
        $totalPending = $affiliate->totalPendingCommission();
        $available    = $affiliate->availableCommission();

        return view('layouts.customer.affiliate.dashboard', compact(
            'affiliate',
            'commissions',
            'totalEarned',
            'totalPaid',
            'totalPending',
            'available'
        ));
    }

    /**
     * Proses Pendaftaran Instan Affiliate Customer (Tanpa Sistem Approve).
     */
    public function register(Request $request)
    {
        $user = auth()->user();

        if ($user->affiliateProfile) {
            return redirect()->route('customer.affiliate.index')
                ->with('info', 'Anda sudah terdaftar sebagai affiliate.');
        }

        $validated = $request->validate([
            'bank_name'           => 'required|string|max:100',
            'bank_account_number' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:5', 'max:30'],
            'bank_account_holder' => 'required|string|max:255',
        ], [
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka (tanpa huruf, spasi, atau simbol).',
            'bank_account_number.min'   => 'Nomor rekening minimal 5 digit angka.',
            'bank_account_number.max'   => 'Nomor rekening maksimal 30 digit angka.',
        ]);

        // Generate token acak tersamar (anti-tebak), misal: uo-8k2mx9q4
        do {
            $token = 'uo-' . Str::lower(Str::random(8));
        } while (AffiliateProfile::where('referral_token', $token)->exists());

        $affiliate = AffiliateProfile::create([
            'user_id'             => $user->id,
            'referral_token'      => $token,
            'bank_name'           => $validated['bank_name'],
            'bank_account_number' => $validated['bank_account_number'],
            'bank_account_holder' => $validated['bank_account_holder'],
            'total_clicks'        => 0,
            'is_active'           => true, // Instan langsung aktif
        ]);

        return redirect()->route('customer.affiliate.index')
            ->with('success', 'Selamat! Anda resmi bergabung menjadi Affiliate Urban Office. Bagikan link referral Anda untuk mulai menghasilkan komisi.');
    }

    /**
     * Update Informasi Rekening Bank Affiliate.
     */
    public function updateBank(Request $request)
    {
        $user = auth()->user();
        $affiliate = $user->affiliateProfile;

        if (!$affiliate) {
            return redirect()->route('customer.affiliate.index');
        }

        $validated = $request->validate([
            'bank_name'           => 'required|string|max:100',
            'bank_account_number' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:5', 'max:30'],
            'bank_account_holder' => 'required|string|max:255',
        ], [
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka (tanpa huruf, spasi, atau simbol).',
            'bank_account_number.min'   => 'Nomor rekening minimal 5 digit angka.',
            'bank_account_number.max'   => 'Nomor rekening maksimal 30 digit angka.',
        ]);

        $affiliate->update($validated);

        return redirect()->route('customer.affiliate.index')
            ->with('success', 'Informasi rekening bank berhasil diperbarui.');
    }

    /**
     * Download / Lihat Bukti Transfer Komisi (Keamanan: Hanya Pemilik Komisi).
     */
    public function viewProof($id)
    {
        $user = auth()->user();
        $affiliate = $user->affiliateProfile;

        if (!$affiliate) {
            abort(403, 'Akses ditolak.');
        }

        $commission = AffiliateCommission::where('id', $id)
            ->where('affiliate_profile_id', $affiliate->id)
            ->firstOrFail();

        if (!$commission->payout_proof_file || !Storage::disk('public')->exists($commission->payout_proof_file)) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        return Storage::disk('public')->response($commission->payout_proof_file);
    }
}
