<?php

namespace App\Http\Controllers\Mails;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Transaction;

class MailController extends Controller
{
    public function mailContent()
{
    $userId = auth()->id();

    \Log::info('=== Mails Page Accessed ===');
    \Log::info('User ID: ' . $userId);

    // Hitung berapa yang belum dibaca sebelum di-update
    $unreadCount = \App\Models\Transaction::where('user_id', $userId)
        ->where('is_read', false)
        ->count();

    \Log::info('Unread count before update: ' . $unreadCount);

    // ✅ MARK SEMUA TRANSAKSI USER SEBAGAI READ
    if ($unreadCount > 0) {
        $updated = \App\Models\Transaction::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        \Log::info('Transactions marked as read', [
            'updated_count' => $updated
        ]);
    }

    // Ambil semua transaksi (sekarang sudah semua read)
    $transactions = \App\Models\Transaction::where('user_id', $userId)
        ->orderBy('created_at', 'desc')
        ->get();

    \Log::info('Total transactions fetched: ' . $transactions->count());

    return view('layouts.dashboard.mails', compact('transactions'));
}

}
