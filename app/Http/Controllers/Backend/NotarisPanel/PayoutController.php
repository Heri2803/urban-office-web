<?php

namespace App\Http\Controllers\Backend\NotarisPanel;

use App\Http\Controllers\Controller;
use App\Models\NotarisPayout;
use App\Services\NotarisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PayoutController extends Controller
{
    protected NotarisService $notarisService;

    public function __construct(NotarisService $notarisService)
    {
        $this->notarisService = $notarisService;
    }

    /**
     * Display payout history and withdrawal request interface.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        if (!$profile) {
            return redirect()->route('dashboard.home')
                ->with('error', 'Profil rekanan Notaris tidak ditemukan.');
        }

        $payouts = NotarisPayout::where('notaris_profile_id', $profile->id)
            ->latest()
            ->paginate(10);

        $availableBalance = $profile->available_balance;
        $totalEarned = $profile->total_earned;
        $pendingPayouts = $profile->pending_payouts;
        $paidPayouts = $profile->paid_payouts;

        return view('layouts.notarispanel.payouts.index', compact(
            'profile',
            'payouts',
            'availableBalance',
            'totalEarned',
            'pendingPayouts',
            'paidPayouts'
        ));
    }

    /**
     * Submit a new withdrawal request.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        if (!$profile) {
            return back()->with('error', 'Profil Notaris tidak ditemukan.');
        }

        $availableBalance = $profile->available_balance;

        $request->validate([
            'amount' => "required|numeric|min:100000|max:{$availableBalance}",
            'notes'  => 'nullable|string|max:500',
        ], [
            'amount.min' => 'Batas minimum penarikan dana adalah Rp 100.000.',
            'amount.max' => 'Nominal penarikan melebihi sisa saldo yang dapat dicairkan (Rp ' . number_format($availableBalance, 0, ',', '.') . ').',
        ]);

        if (empty($profile->bank_account_number) || empty($profile->bank_name)) {
            return back()->with('error', 'Harap lengkapi rekening bank tujuan pencairan di menu Pengaturan Akun terlebih dahulu.');
        }

        try {
            $payout = $this->notarisService->requestPayout(
                $profile->id,
                (float) $request->input('amount'),
                $request->input('notes')
            );

            return back()->with('success', "Pengajuan pencairan dana sebesar Rp " . number_format($payout->amount, 0, ',', '.') . " (" . $payout->payout_number . ") berhasil diajukan ke tim Finance.");
        } catch (\Exception $e) {
            Log::error('Error requesting notaris payout: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengajukan penarikan: ' . $e->getMessage());
        }
    }
}
