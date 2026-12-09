<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\Transaction;
use App\Models\Location;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class FinancialMonitoringController extends Controller
{
    use ScopesByLocation;

    /**
     * Display Financial & Deposit Monitoring Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();
        $currentLocationId = $this->currentLocationId();

        // 1. Determine Selected Location
        $selectedLocationId = null;
        if ($isFinanceOrSuper) {
            if ($request->filled('location_id') && $request->location_id !== 'all') {
                $selectedLocationId = (int) $request->location_id;
            }
        } else {
            $selectedLocationId = $currentLocationId;
        }

        // 2. Date Range Filter
        $period = $request->get('period', 'this_month');
        $dateFrom = null;
        $dateTo = null;

        switch ($period) {
            case 'last_month':
                $dateFrom = now()->subMonth()->startOfMonth()->toDateString();
                $dateTo = now()->subMonth()->endOfMonth()->toDateString();
                $periodLabel = 'Bulan Lalu (' . now()->subMonth()->translatedFormat('F Y') . ')';
                break;
            case 'this_year':
                $dateFrom = now()->startOfYear()->toDateString();
                $dateTo = now()->endOfYear()->toDateString();
                $periodLabel = 'Tahun ' . now()->year;
                break;
            case 'custom':
                $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
                $dateTo = $request->get('date_to', now()->toDateString());
                $periodLabel = Carbon::parse($dateFrom)->translatedFormat('d M Y') . ' - ' . Carbon::parse($dateTo)->translatedFormat('d M Y');
                break;
            case 'this_month':
            default:
                $dateFrom = now()->startOfMonth()->toDateString();
                $dateTo = now()->endOfMonth()->toDateString();
                $periodLabel = 'Bulan Ini (' . now()->translatedFormat('F Y') . ')';
                $period = 'this_month';
                break;
        }

        // Base Query scoped to location & period
        $baseQuery = fn() => Transaction::query()
            ->when($selectedLocationId, fn($q) => $q->where('location_id', $selectedLocationId))
            ->when($dateFrom && $dateTo, function($q) use ($dateFrom, $dateTo) {
                $q->where(function($sub) use ($dateFrom, $dateTo) {
                    $sub->whereBetween('booking_date', [$dateFrom, $dateTo])
                        ->orWhere(function($orSub) use ($dateFrom, $dateTo) {
                            $orSub->whereNull('booking_date')
                                  ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
                        });
                });
            });

        // 3. Helper to filter by Product Type
        $filterByProduct = function($query, $productType) {
            switch ($productType) {
                case 'VO':
                    return $query->where(function($q) {
                        $q->where('room_type', 'Virtual Office')
                          ->orWhereHas('room.roomType', fn($rt) => $rt->where('name', 'Virtual Office'));
                    });
                case 'PO':
                    return $query->where(function($q) {
                        $q->where('room_type', 'Private Office')
                          ->orWhereHas('room.roomType', fn($rt) => $rt->where('name', 'Private Office'));
                    });
                case 'MR':
                    return $query->where(function($q) {
                        $q->where('room_type', 'Meeting Room')
                          ->orWhereHas('room.roomType', fn($rt) => $rt->where('name', 'Meeting Room'));
                    });
                case 'ES':
                    return $query->where(function($q) {
                        $q->where('room_type', 'Event Space')
                          ->orWhereHas('room.roomType', fn($rt) => $rt->where('name', 'Event Space'));
                    });
                case 'CW':
                    return $query->where(function($q) {
                        $q->where('room_type', 'Coworking Space')
                          ->orWhereHas('room.roomType', fn($rt) => $rt->where('name', 'Coworking Space'));
                    });
                case 'SR':
                    return $query->where(function($q) {
                        $q->where(function($sub) {
                            $sub->where('room_type', 'Sharing Room')
                                ->orWhere('room_type', 'LIKE', '%Sharing%')
                                ->orWhere('room_type', 'LIKE', '%Dedicated Desk%')
                                ->orWhereHas('room.roomType', fn($rt) => $rt->where('name', 'Sharing Room'));
                        });
                    });
                default:
                    return $query;
            }
        };

        // 4. Calculate Executive Omzet & KPI Stats
        $settledBase = fn() => $baseQuery()->where('status', 'settlement');

        $grandTotal = (float) $settledBase()->sum('gross_amount');
        $totalCount = $settledBase()->count();

        // 1. Virtual Office
        $voRevenue = (float) $filterByProduct($settledBase(), 'VO')->sum('gross_amount');
        $voCount   = $filterByProduct($settledBase(), 'VO')->count();

        // 2. Private Office
        $poRevenue = (float) $filterByProduct($settledBase(), 'PO')->sum('gross_amount');
        $poCount   = $filterByProduct($settledBase(), 'PO')->count();

        // 3. Meeting Room
        $mrRevenue = (float) $filterByProduct($settledBase(), 'MR')->sum('gross_amount');
        $mrCount   = $filterByProduct($settledBase(), 'MR')->count();

        // 4. Event Space
        $esRevenue = (float) $filterByProduct($settledBase(), 'ES')->sum('gross_amount');
        $esCount   = $filterByProduct($settledBase(), 'ES')->count();

        // 5. Coworking Space
        $cwRevenue = (float) $filterByProduct($settledBase(), 'CW')->sum('gross_amount');
        $cwCount   = $filterByProduct($settledBase(), 'CW')->count();

        // 6. Sharing Room
        $srRevenue = (float) $filterByProduct($settledBase(), 'SR')->sum('gross_amount');
        $srCount   = $filterByProduct($settledBase(), 'SR')->count();

        // 7. Add-on & Lunch Total
        $totalAddonsLunch = (float) $settledBase()->sum('lunch_total');

        // 8. Security Deposit (Holding)
        $depHoldingAmount = (float) $baseQuery()
            ->where('status', 'settlement')
            ->where('deposit', '>', 0)
            ->where(function($q) {
                $q->where('deposit_status', 'holding')
                  ->orWhereNull('deposit_status');
            })
            ->sum('deposit');
        $depHoldingCount = $baseQuery()
            ->where('status', 'settlement')
            ->where('deposit', '>', 0)
            ->where(function($q) {
                $q->where('deposit_status', 'holding')
                  ->orWhereNull('deposit_status');
            })
            ->count();

        // Extra deposit stats
        $depRefundPendingAmount = (float) $baseQuery()
            ->where('deposit', '>', 0)
            ->where('deposit_status', 'refund_pending')
            ->sum('deposit');
        $depRefundPendingCount = $baseQuery()
            ->where('deposit', '>', 0)
            ->where('deposit_status', 'refund_pending')
            ->count();

        $depRefundedAmount = (float) $baseQuery()
            ->where('deposit', '>', 0)
            ->where('deposit_status', 'refunded')
            ->sum('deposit');
        $depRefundedCount = $baseQuery()
            ->where('deposit', '>', 0)
            ->where('deposit_status', 'refunded')
            ->count();

        // Percentage calculations for Interactive Breakdown Bar
        $safeDiv = fn($amount, $total) => $total > 0 ? round(($amount / $total) * 100, 1) : 0;

        $stats = [
            'grand_total'        => $grandTotal,
            'total_count'        => $totalCount,
            'total_addons_lunch' => $totalAddonsLunch,
            'net_revenue'        => max(0, $grandTotal - $depHoldingAmount),
            
            // 1. Virtual Office
            'vo_revenue'  => $voRevenue,
            'vo_count'    => $voCount,
            'vo_percent'  => $safeDiv($voRevenue, $grandTotal),

            // 2. Private Office
            'po_revenue'  => $poRevenue,
            'po_count'    => $poCount,
            'po_percent'  => $safeDiv($poRevenue, $grandTotal),

            // 3. Meeting Room
            'mr_revenue'  => $mrRevenue,
            'mr_count'    => $mrCount,
            'mr_percent'  => $safeDiv($mrRevenue, $grandTotal),

            // 4. Event Space
            'es_revenue'  => $esRevenue,
            'es_count'    => $esCount,
            'es_percent'  => $safeDiv($esRevenue, $grandTotal),

            // 5. Coworking Space
            'cw_revenue'  => $cwRevenue,
            'cw_count'    => $cwCount,
            'cw_percent'  => $safeDiv($cwRevenue, $grandTotal),

            // 6. Sharing Room
            'sr_revenue'  => $srRevenue,
            'sr_count'    => $srCount,
            'sr_percent'  => $safeDiv($srRevenue, $grandTotal),

            // 7. Security Deposit (Holding)
            'dep_holding_amount' => $depHoldingAmount,
            'dep_holding_count'  => $depHoldingCount,

            // Extra deposit stats
            'dep_refund_pending_amount' => $depRefundPendingAmount,
            'dep_refund_pending_count'  => $depRefundPendingCount,
            'dep_refunded_amount'       => $depRefundedAmount,
            'dep_refunded_count'        => $depRefundedCount,
        ];

        // 5. TAB 1: Revenue Transactions List
        $perPage = (int) $request->get('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50])) {
            $perPage = 10;
        }

        $selectedProduct = $request->get('product', 'ALL');
        $revenueQuery = $baseQuery()->with(['user', 'location', 'room.roomType', 'invoice']);

        if ($selectedProduct !== 'ALL') {
            $filterByProduct($revenueQuery, $selectedProduct);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $revenueQuery->where(function($q) use ($search) {
                $q->where('order_id', 'LIKE', "%{$search}%")
                  ->orWhere('nama_lengkap', 'LIKE', "%{$search}%")
                  ->orWhere('company_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $revenueQuery->where('status', $request->status);
        }

        $revenueTransactions = $revenueQuery
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'revenue_page')
            ->withQueryString();

        // 6. TAB 2: Deposit Ledger List
        $selectedDepositStatus = $request->get('deposit_status', 'ALL');
        $depositQuery = $baseQuery()
            ->with(['user', 'location', 'room.roomType'])
            ->where('deposit', '>', 0)
            ->whereIn('status', ['settlement', 'pending']);

        if ($selectedProduct !== 'ALL') {
            $filterByProduct($depositQuery, $selectedProduct);
        }

        if ($selectedDepositStatus !== 'ALL') {
            if ($selectedDepositStatus === 'holding') {
                $depositQuery->where(function($q) {
                    $q->where('deposit_status', 'holding')
                      ->orWhereNull('deposit_status');
                });
            } else {
                $depositQuery->where('deposit_status', $selectedDepositStatus);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $depositQuery->where(function($q) use ($search) {
                $q->where('order_id', 'LIKE', "%{$search}%")
                  ->orWhere('nama_lengkap', 'LIKE', "%{$search}%")
                  ->orWhere('company_name', 'LIKE', "%{$search}%");
            });
        }

        $depositTransactions = $depositQuery
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'deposit_page')
            ->withQueryString();

        // 7. TAB 3: Global Recap per Branch (Only for Finance / Superadmin)
        $branchRecap = [];
        $globalRecapSummary = [
            'total_omset'            => 0,
            'total_deposit_holding'  => 0,
            'total_vo'               => 0,
            'total_po'               => 0,
            'total_mr'               => 0,
            'total_es'               => 0,
            'total_cw_sr'            => 0,
            'top_branch'             => '-',
            'top_branch_omset'       => 0,
            'top_branch_percent'     => 0,
            'lowest_branch'          => '-',
            'lowest_branch_omset'    => 0,
            'lowest_branch_percent'  => 0,
        ];
        $locations = Location::with('city')->where('is_active', true)->orderBy('name')->get();

        if ($isFinanceOrSuper) {
            $totalCompanyOmset = 0;
            $rawRecap = [];

            foreach ($locations as $loc) {
                $locQuery = fn() => Transaction::where('location_id', $loc->id)
                    ->when($dateFrom && $dateTo, function($q) use ($dateFrom, $dateTo) {
                        $q->where(function($sub) use ($dateFrom, $dateTo) {
                            $sub->whereBetween('booking_date', [$dateFrom, $dateTo])
                                ->orWhere(function($orSub) use ($dateFrom, $dateTo) {
                                    $orSub->whereNull('booking_date')
                                          ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
                                });
                        });
                    });

                $locSettled = fn() => $locQuery()->where('status', 'settlement');

                $bTotalOmset = (float) $locSettled()->sum('gross_amount');
                $bVo = (float) $filterByProduct($locSettled(), 'VO')->sum('gross_amount');
                $bPo = (float) $filterByProduct($locSettled(), 'PO')->sum('gross_amount');
                $bMr = (float) $filterByProduct($locSettled(), 'MR')->sum('gross_amount');
                $bEs = (float) $filterByProduct($locSettled(), 'ES')->sum('gross_amount');
                $bCwSr = (float) $filterByProduct($locSettled(), 'CW')->sum('gross_amount') + (float) $filterByProduct($locSettled(), 'SR')->sum('gross_amount');
                $bDepHolding = (float) $locQuery()
                    ->where('status', 'settlement')
                    ->where('deposit', '>', 0)
                    ->where(function($q) {
                        $q->where('deposit_status', 'holding')->orWhereNull('deposit_status');
                    })
                    ->sum('deposit');

                $totalCompanyOmset += $bTotalOmset;
                $globalRecapSummary['total_deposit_holding'] += $bDepHolding;
                $globalRecapSummary['total_vo'] += $bVo;
                $globalRecapSummary['total_po'] += $bPo;
                $globalRecapSummary['total_mr'] += $bMr;
                $globalRecapSummary['total_es'] += $bEs;
                $globalRecapSummary['total_cw_sr'] += $bCwSr;

                $cityName = is_object($loc->city) ? ($loc->city->name ?? '') : (is_string($loc->city) ? $loc->city : '');

                $rawRecap[] = [
                    'id'              => $loc->id,
                    'name'            => $loc->name,
                    'city'            => $cityName,
                    'total_omset'     => $bTotalOmset,
                    'vo_revenue'      => $bVo,
                    'po_revenue'      => $bPo,
                    'mr_revenue'      => $bMr,
                    'es_revenue'      => $bEs,
                    'cw_sr_revenue'   => $bCwSr,
                    'deposit_holding' => $bDepHolding,
                ];
            }

            $globalRecapSummary['total_omset'] = $totalCompanyOmset;

            // Compute contribution percentages
            foreach ($rawRecap as $item) {
                $percent = $totalCompanyOmset > 0 ? round(($item['total_omset'] / $totalCompanyOmset) * 100, 1) : 0;
                $item['contribution_percent'] = $percent;
                $branchRecap[] = $item;
            }

            // Identify top and lowest performing branches
            if (count($rawRecap) > 0) {
                $sorted = collect($rawRecap)->sortByDesc('total_omset')->values();
                $topItem = $sorted->first();
                $lowestItem = $sorted->last();

                $globalRecapSummary['top_branch'] = $topItem['name'] ?? '-';
                $globalRecapSummary['top_branch_omset'] = $topItem['total_omset'] ?? 0;
                $globalRecapSummary['top_branch_percent'] = $totalCompanyOmset > 0 && isset($topItem['total_omset'])
                    ? round(($topItem['total_omset'] / $totalCompanyOmset) * 100, 1)
                    : 0;

                $globalRecapSummary['lowest_branch'] = $lowestItem['name'] ?? '-';
                $globalRecapSummary['lowest_branch_omset'] = $lowestItem['total_omset'] ?? 0;
                $globalRecapSummary['lowest_branch_percent'] = $totalCompanyOmset > 0 && isset($lowestItem['total_omset'])
                    ? round(($lowestItem['total_omset'] / $totalCompanyOmset) * 100, 1)
                    : 0;
            }
        }

        $activeTab = $request->get('tab', 'revenue');

        return view('layouts.admin.financial-monitoring', compact(
            'stats',
            'revenueTransactions',
            'depositTransactions',
            'branchRecap',
            'globalRecapSummary',
            'locations',
            'isFinanceOrSuper',
            'selectedLocationId',
            'period',
            'periodLabel',
            'dateFrom',
            'dateTo',
            'selectedProduct',
            'selectedDepositStatus',
            'activeTab',
            'perPage'
        ));
    }

    /**
     * Update Deposit Status (Holding, Refund Pending, Refunded, Deducted)
     */
    public function updateDepositStatus(Request $request, Transaction $transaction)
    {
        // Authorize location access
        $this->authorizeLocationId($transaction->location_id);

        $request->validate([
            'deposit_status' => 'required|in:holding,refund_pending,refunded,deducted',
            'deposit_notes'  => 'nullable|string|max:1000',
        ]);

        $data = [
            'deposit_status' => $request->deposit_status,
            'deposit_notes'  => $request->deposit_notes,
        ];

        if ($request->deposit_status === 'refunded' && empty($transaction->deposit_refunded_at)) {
            $data['deposit_refunded_at'] = now();
        } elseif ($request->deposit_status !== 'refunded') {
            $data['deposit_refunded_at'] = null;
        }

        $transaction->update($data);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Status uang jaminan berhasil diperbarui.',
                'data' => [
                    'id' => $transaction->id,
                    'deposit_status' => $transaction->deposit_status,
                    'deposit_notes' => $transaction->deposit_notes,
                ]
            ]);
        }

        return back()->with('success', 'Status uang jaminan ' . $transaction->order_id . ' berhasil diperbarui.');
    }

    /**
     * Export Financial Report to PDF
     */
    public function exportPdf(Request $request)
    {
        $isFinanceOrSuper = $this->canBypassLocation();
        $selectedLocationId = $isFinanceOrSuper 
            ? ($request->filled('location_id') && $request->location_id !== 'all' ? (int) $request->location_id : null)
            : $this->currentLocationId();

        $period = $request->get('period', 'this_month');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        if ($period === 'this_month') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->endOfMonth()->toDateString();
        } elseif ($period === 'last_month') {
            $dateFrom = now()->subMonth()->startOfMonth()->toDateString();
            $dateTo = now()->subMonth()->endOfMonth()->toDateString();
        } elseif ($period === 'this_year') {
            $dateFrom = now()->startOfYear()->toDateString();
            $dateTo = now()->endOfYear()->toDateString();
        }

        $query = Transaction::with(['user', 'location', 'room.roomType'])
            ->when($selectedLocationId, fn($q) => $q->where('location_id', $selectedLocationId))
            ->when($dateFrom && $dateTo, function($q) use ($dateFrom, $dateTo) {
                $q->where(function($sub) use ($dateFrom, $dateTo) {
                    $sub->whereBetween('booking_date', [$dateFrom, $dateTo])
                        ->orWhere(function($orSub) use ($dateFrom, $dateTo) {
                            $orSub->whereNull('booking_date')
                                  ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
                        });
                });
            })
            ->where('status', 'settlement')
            ->orderBy('created_at', 'desc');

        $transactions = $query->get();
        $totalGross = $transactions->sum('gross_amount');
        $totalDeposit = $transactions->sum('deposit');
        $locationName = $selectedLocationId ? optional(Location::find($selectedLocationId))->name : 'Semua Cabang (Global)';

        $data = [
            'transactions' => $transactions,
            'totalGross' => $totalGross,
            'totalDeposit' => $totalDeposit,
            'locationName' => $locationName,
            'periodLabel' => $period,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'printedAt' => now()->translatedFormat('d F Y, H:i'),
            'printedBy' => Auth::user()->name ?? 'Admin',
        ];

        // Format and generate PDF
        $pdf = Pdf::loadView('layouts.admin.exports.financial-pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Finansial_UrbanOffice_' . date('Ymd_His') . '.pdf');
    }
}
