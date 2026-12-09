<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Http\Controllers\Controller;
use App\Models\AffiliateCommission;
use App\Models\Location;
use Illuminate\Http\Request;

class BranchAffiliateController extends Controller
{
    use ScopesByLocation;

    /**
     * Tampilkan Halaman Monitoring Komisi Affiliate untuk Admin Cabang.
     * Menggunakan ScopesByLocation: Admin cabang hanya melihat data dari cabangnya sendiri.
     */
    public function index(Request $request)
    {
        $query = AffiliateCommission::with([
            'affiliateProfile.user',
            'transaction',
            'invoice',
            'location'
        ])->orderBy('id', 'desc');

        // Terapkan isolasi lokasi (Strict Fail-Closed untuk admin cabang, Bypass untuk Finance & Superadmin)
        $this->applyLocationScope($query, 'location_id');

        // Filter status jika ada
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter pencarian invoice / nama
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('invoice', fn($inv) => $inv->where('invoice_number', 'like', "%{$search}%"))
                  ->orWhereHas('transaction', fn($t) => $t->where('order_id', 'like', "%{$search}%"))
                  ->orWhereHas('affiliateProfile.user', fn($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $commissions = $query->paginate(20);

        // Hitung total ringkasan untuk cabang ini
        $statsQuery = AffiliateCommission::query();
        $this->applyLocationScope($statsQuery, 'location_id');

        $totalEarned = (clone $statsQuery)->where('status', 'earned')->sum('commission_amount');
        $totalPaid   = (clone $statsQuery)->where('status', 'paid')->sum('commission_amount');
        $totalPending= (clone $statsQuery)->where('status', 'pending')->sum('commission_amount');

        $canBypass = $this->canBypassLocation();
        $currentLocationId = $this->currentLocationId();

        return view('layouts.admin.affiliate.branch-monitoring', compact(
            'commissions',
            'totalEarned',
            'totalPaid',
            'totalPending',
            'canBypass',
            'currentLocationId'
        ));
    }
}
