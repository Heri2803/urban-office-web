<?php

namespace App\Http\Controllers\Backend\NotarisPanel;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\NotarisRepositoryInterface;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected NotarisRepositoryInterface $notarisRepo;

    public function __construct(NotarisRepositoryInterface $notarisRepo)
    {
        $this->notarisRepo = $notarisRepo;
    }

    /**
     * Display the Notaris partner dashboard.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        if (!$profile) {
            return redirect()->route('dashboard.home')
                ->with('error', 'Profil rekanan Notaris tidak ditemukan.');
        }

        // Metrics from Repository
        $metrics = $this->notarisRepo->getDashboardMetrics($profile->id);

        // Recent Assigned Orders (limit 5) with eager loading to prevent N+1
        $recentOrders = $this->notarisRepo->getRequestsForNotaris($profile->id, [
            'per_page' => 5
        ]);

        return view('layouts.notarispanel.dashboard', compact('profile', 'metrics', 'recentOrders'));
    }

    /**
     * API endpoint to get monthly earnings / chart data.
     */
    public function chartData(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        if (!$profile) {
            return response()->json(['error' => 'Profil tidak ditemukan'], 404);
        }

        $year = (int) $request->get('year', date('Y'));

        // Query monthly completed earnings
        $monthlyEarnings = \App\Models\NotarisServiceRequest::where('notaris_profile_id', $profile->id)
            ->where('status', 'completed')
            ->whereYear('completed_at', $year)
            ->selectRaw('MONTH(completed_at) as month, SUM(notaris_fee) as total_fee, COUNT(id) as total_orders')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total_fee', 'month')
            ->toArray();

        // Query monthly referral earnings (Case 5)
        $userId = $user->id;
        $refCode = $profile->referral_code;
        $monthlyReferrals = \App\Models\NotarisServiceRequest::where('payment_status', 'paid')
            ->where(function ($q) use ($userId, $refCode) {
                if ($userId) {
                    $q->where('referral_user_id', $userId);
                }
                if ($refCode) {
                    $q->orWhere('referral_code', $refCode);
                }
            })
            ->whereYear('paid_at', $year)
            ->selectRaw('MONTH(paid_at) as month, SUM(referral_fee_amount) as total_ref')
            ->groupBy('month')
            ->pluck('total_ref', 'month')
            ->toArray();

        $data = [];
        for ($m = 1; $m <= 12; $m++) {
            $data[] = (float) (($monthlyEarnings[$m] ?? 0) + ($monthlyReferrals[$m] ?? 0));
        }

        return response()->json([
            'year' => $year,
            'earnings' => $data,
            'months' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
        ]);
    }
}
