<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Dashboard Super Admin — overview seluruh cabang.
     *
     * Catatan: superadmin bypass LocationScope (lihat App\Models\Scopes\LocationScope),
     * jadi seluruh query di sini otomatis mencakup SEMUA cabang.
     */
    public function index()
    {
        $periodType    = request('period', 'all_time');
        $selectedMonth = (int) request('month', Carbon::now()->month);
        $selectedYear  = (int) request('year', Carbon::now()->year);

        // Helper untuk menerapkan filter tanggal
        $applyDateFilter = function ($query) use ($periodType, $selectedMonth, $selectedYear) {
            if ($periodType === 'this_month') {
                $query->whereYear('created_at', Carbon::now()->year)
                      ->whereMonth('created_at', Carbon::now()->month);
            } elseif ($periodType === 'last_month') {
                $lastMonth = Carbon::now()->subMonth();
                $query->whereYear('created_at', $lastMonth->year)
                      ->whereMonth('created_at', $lastMonth->month);
            } elseif ($periodType === 'this_year') {
                $query->whereYear('created_at', Carbon::now()->year);
            } elseif ($periodType === 'custom') {
                $query->whereYear('created_at', $selectedYear)
                      ->whereMonth('created_at', $selectedMonth);
            }
            return $query;
        };

        // Label teks periode teraktif
        $periodLabel = 'Semua Periode (All-Time)';
        if ($periodType === 'this_month') {
            $periodLabel = Carbon::now()->translatedFormat('F Y');
        } elseif ($periodType === 'last_month') {
            $periodLabel = Carbon::now()->subMonth()->translatedFormat('F Y');
        } elseif ($periodType === 'this_year') {
            $periodLabel = 'Tahun ' . Carbon::now()->year;
        } elseif ($periodType === 'custom') {
            $dt = Carbon::createFromDate($selectedYear, $selectedMonth, 1);
            $periodLabel = $dt ? $dt->translatedFormat('F Y') : "Bulan $selectedMonth - $selectedYear";
        }

        // ================= STAT CARDS =================
        $startOfMonth = Carbon::now()->startOfMonth();

        // All-Time Totals
        $totalRevenueAllTime = (clone Transaction::query())->where('status', 'like', 'settlement%')->sum('gross_amount');
        $totalBookingsAllTime = (clone Transaction::query())->where('status', 'like', 'settlement%')->count();
        $totalPendingAllTime = (clone Transaction::query())->where('status', 'pending')->count();

        // Filtered Totals
        $revQuery = Transaction::query()->where('status', 'like', 'settlement%');
        $applyDateFilter($revQuery);
        $filteredRevenue = $revQuery->sum('gross_amount');

        $bookQuery = Transaction::query()->where('status', 'like', 'settlement%');
        $applyDateFilter($bookQuery);
        $filteredBookings = $bookQuery->count();

        $pendQuery = Transaction::query()->where('status', 'pending');
        $applyDateFilter($pendQuery);
        $pendingCount = $pendQuery->count();

        // Admins
        $activeAdmins = User::where('role', 'admin')->where('is_active', true)->count();
        $totalAdmins  = User::where('role', 'admin')->count();

        // ================= PER-BRANCH STATS =================
        $locations = Location::with('city')->withCount('rooms')->get();

        $branchStats = $locations->map(function (Location $loc) use ($applyDateFilter) {
            $base = Transaction::where('location_id', $loc->id);

            $bRevQuery = (clone $base)->where('status', 'like', 'settlement%');
            $applyDateFilter($bRevQuery);
            $revenue = $bRevQuery->sum('gross_amount');

            $bBookQuery = (clone $base)->where('status', 'like', 'settlement%');
            $applyDateFilter($bBookQuery);
            $bookings = $bBookQuery->count();

            $bRoomsQuery = (clone $base)->whereNotNull('room_id');
            $applyDateFilter($bRoomsQuery);
            $roomsUsed = $bRoomsQuery->distinct('room_id')->count('room_id');

            $occupancy = $loc->rooms_count > 0
                ? round(($roomsUsed / $loc->rooms_count) * 100)
                : 0;

            return [
                'id'        => $loc->id,
                'name'      => $loc->name,
                'city'      => optional($loc->city)->name,
                'rooms'     => $loc->rooms_count,
                'bookings'  => $bookings,
                'revenue'   => (float) $revenue,
                'occupancy' => $occupancy,
                'active'    => $loc->rooms_count > 0,
            ];
        })->values();

        // ================= CHART: Revenue per Branch =================
        $revenuePerBranch = [
            'labels' => $branchStats->pluck('name'),
            'data'   => $branchStats->pluck('revenue'),
        ];

        // ================= CHART: Booking Trends (6 bulan terakhir) =================
        $trendLabels = collect();
        $trendData   = collect();
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $count = Transaction::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();
            $trendLabels->push($month->translatedFormat('M Y'));
            $trendData->push($count);
        }
        $bookingTrends = ['labels' => $trendLabels, 'data' => $trendData];

        // ================= Top Performing Branches =================
        $topBranches = $branchStats->sortByDesc('revenue')->take(5)->values();

        return view('layouts.superadmin.dashboard', [
            'periodType'     => $periodType,
            'selectedMonth'  => $selectedMonth,
            'selectedYear'   => $selectedYear,
            'periodLabel'    => $periodLabel,
            'stats' => [
                'totalRevenueAllTime'  => (float) $totalRevenueAllTime,
                'totalBookingsAllTime' => $totalBookingsAllTime,
                'totalPendingAllTime'  => $totalPendingAllTime,
                'totalAllBookingsCount'=> Transaction::count(),
                'filteredRevenue'      => (float) $filteredRevenue,
                'filteredBookings'     => $filteredBookings,
                'pendingCount'         => $pendingCount,
                'activeAdmins'         => $activeAdmins,
                'totalAdmins'          => $totalAdmins,
                'totalBranches'        => $locations->count(),
                'activeBranches'       => $locations->filter(fn($l) => $l->rooms_count > 0)->count(),
            ],
            'branchStats'      => $branchStats,
            'revenuePerBranch' => $revenuePerBranch,
            'bookingTrends'    => $bookingTrends,
            'topBranches'      => $topBranches,
        ]);
    }
}
