<?php

namespace App\Http\Controllers\Backend\MitraPanel;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Str;
use App\Models\Transaction;
use App\Models\Location;
use App\Models\Mitra;
use App\Models\ServiceCategory;
use App\Models\ServicePrice;
use Barryvdh\DomPDF\Facade\Pdf;


class MitraPanelController extends Controller
{
        public function index(Request $request, $slug)
    {
        try {
            $user = auth()->user();
            $mitraId = $user->mitra_id;
            
            // VALIDASI: Pastikan user memiliki mitra_id
            if (!$mitraId) {
                return redirect()->route('mitrapanel.dashboard')
                    ->with('error', 'User tidak terasosiasi dengan mitra');
            }

            // ✅ CEK DULU: Apakah mitra memiliki locations?
            $mitraLocations = \App\Models\Location::where('mitra_id', $mitraId)->get();
            
            if ($mitraLocations->isEmpty()) {
                return redirect()->route('mitrapanel.dashboard')
                    ->with('error', 'Anda belum memiliki lokasi mitra');
            }

            // ✅ Filter location berdasarkan mitra_id dan slug (atau 'default')
            $location = null;
            if ($slug !== 'default') {
                $location = $mitraLocations->first(function ($loc) use ($slug) {
                    return Str::slug($loc->name) === $slug;
                });
            }

            // Jika slug 'default' atau tidak ditemukan, gunakan lokasi pertama milik mitra
            if (!$location) {
                $location = $mitraLocations->first();
            }

            // Get period from request
            $period = $request->get('period', 'monthly');
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            $dateRange = $this->getDateRange($period, $startDate, $endDate);

            // ✅ MODIFIED: Ambil lokasi milik mitra dengan hitungan total transaksi valid (tidak 0 trx)
            $locations = $mitraLocations->map(function($loc) {
                $transactionCount = DB::table('transactions')
                    ->where('location_id', $loc->id)
                    ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                    ->count();
                    
                return [
                    'slug' => Str::slug($loc->name),
                    'name' => $loc->name,
                    'id' => $loc->id,
                    'transactionCount' => $transactionCount,
                    'mitra_id' => $loc->mitra_id
                ];
            });

            // ✅ Format selectedLocation dengan hitungan total transaksi valid
            $selectedLocation = [
                'slug' => Str::slug($location->name),
                'name' => $location->name,
                'id' => $location->id,
                'transactionCount' => DB::table('transactions')
                    ->where('location_id', $location->id)
                    ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                    ->count(),
                'mitra_id' => $location->mitra_id
            ];

            return view('layouts.mitrapanel.lokasi-detail', compact(
                'locations',
                'location',
                'selectedLocation',
                'period'
            ));
            
        } catch (\Exception $e) {
            Log::error('Error in index: ' . $e->getMessage());
            
            return redirect()->route('mitrapanel.dashboard')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
    /**
     * API untuk mendapatkan data service berdasarkan lokasi dan periode
     */
        /**
     * API untuk mendapatkan data service, contracts, occupancy, dan progress berdasarkan lokasi dan periode
     */
    public function getData(Request $request)
    {
        try {
            $user = auth()->user();
            $mitra = $user->mitra;
            $revenueSharePct = (int) ($mitra->revenue_share ?? 70);

            $locationId = $request->get('location_id');
            $period = $request->get('period', 'monthly');

            Log::info('getData called', [
                'location_id' => $locationId,
                'period' => $period,
                'mitra_id' => $user->mitra_id,
                'revenue_share' => $revenueSharePct
            ]);

            // Validasi location_id
            if (!$locationId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location ID is required'
                ], 400);
            }

            $location = Location::find($locationId);
            if (!$location) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location not found'
                ], 404);
            }

            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            // Tentukan rentang tanggal berdasarkan periode atau custom range
            $dateRange = $this->getDateRange($period, $startDate, $endDate);

            // ✅ Mapping icon dan type berdasarkan room_type
            $serviceMapping = [
                'Private Office' => ['icon' => '🏢', 'type' => 'private-office', 'desc' => 'Sewa fisik bulanan/tahunan'],
                'Virtual Office' => ['icon' => '💼', 'type' => 'virtual-office', 'desc' => 'Domisili legal & mail handling'],
                'Sharing Room'   => ['icon' => '👥', 'type' => 'sharing-room', 'desc' => 'Ruang kerja bersama'],
                'Meeting Room'   => ['icon' => '📊', 'type' => 'meeting-room', 'desc' => 'Sewa per jam / sesi'],
                'Big Meeting'    => ['icon' => '🏛️', 'type' => 'big-meeting', 'desc' => 'Rapat kapasitas besar'],
                'Event Space'    => ['icon' => '🎉', 'type' => 'event-space', 'desc' => 'Workshop & gathering harian'],
                'Coworking Space'=> ['icon' => '💻', 'type' => 'coworking-space', 'desc' => 'Daily pass & flex desk'],
            ];

            // 1. QUERY SERVICES DATA (HANYA TRANSAKSI LUNAS)
            $rawServices = DB::table('transactions')
                ->where('transactions.location_id', $locationId)
                ->whereIn('transactions.status', ['settlement', 'capture', 'paid', 'success'])
                ->whereBetween('transactions.booking_date', [$dateRange['start'], $dateRange['end']])
                ->whereNotNull('transactions.room_type')
                ->select(
                    'transactions.room_type as name',
                    DB::raw('COUNT(transactions.id) as transactions'),
                    DB::raw('COALESCE(SUM(transactions.gross_amount), 0) as total'),
                    DB::raw('COALESCE(AVG(transactions.gross_amount), 0) as average'),
                    DB::raw('COALESCE(MAX(transactions.gross_amount), 0) as highest')
                )
                ->groupBy('transactions.room_type')
                ->get();

            $totalOmzet = (float) $rawServices->sum('total');
            $totalTransactions = (int) $rawServices->sum('transactions');

            $servicesData = $rawServices->map(function($item, $index) use ($serviceMapping, $totalOmzet, $locationId, $dateRange) {
                $mapping = $serviceMapping[$item->name] ?? [
                    'icon' => '📦', 
                    'type' => Str::slug($item->name), 
                    'desc' => 'Layanan ' . $item->name
                ];
                $itemTotal = (float) $item->total;
                $contribution = $totalOmzet > 0 ? round(($itemTotal / $totalOmzet) * 100, 1) : 0;
                
                // SKEMA BAGI HASIL MITRA: VO 40% Mitra (60% Urban), Layanan Fisik 80% Mitra (20% Urban)
                $isVo = (trim($item->name) === 'Virtual Office');
                $sharePct = $isVo ? 40 : 80;
                $mitraShare = round($itemTotal * ($sharePct / 100));

                // Detail tiap transaksi untuk kategori ini
                $trxList = DB::table('transactions')
                    ->where('location_id', $locationId)
                    ->where('room_type', $item->name)
                    ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                    ->whereBetween('booking_date', [$dateRange['start'], $dateRange['end']])
                    ->orderBy('booking_date', 'desc')
                    ->get()
                    ->map(function($tx) use ($sharePct) {
                        $bDate = $tx->booking_date ? Carbon::parse($tx->booking_date)->format('d M Y') : Carbon::parse($tx->created_at)->format('d M Y');
                        $gross = (float) $tx->gross_amount;
                        return [
                            'id' => $tx->id,
                            'order_id' => $tx->order_id ?: 'TRX-' . $tx->id,
                            'customer_name' => $tx->nama_lengkap ?: ($tx->company_name ?: 'Customer #' . $tx->id),
                            'booking_date' => $bDate,
                            'room_type' => $tx->room_type,
                            'gross_amount' => $gross,
                            'share_pct' => $sharePct,
                            'mitra_share' => round($gross * ($sharePct / 100)),
                            'status' => $tx->status,
                        ];
                    });

                return [
                    'id' => $index + 1,
                    'name' => $item->name,
                    'icon' => $mapping['icon'],
                    'type' => $mapping['type'],
                    'description' => $mapping['desc'],
                    'transactions' => (int) $item->transactions,
                    'total' => $itemTotal,
                    'contribution' => $contribution,
                    'share_pct' => $sharePct,
                    'mitra_share' => $mitraShare,
                    'average' => (float) $item->average,
                    'highest' => (float) $item->highest,
                    'trx_list' => $trxList,
                ];
            });

            // 2. QUERY DEPOSIT DATA (HANYA TRANSAKSI LUNAS)
            $depositData = DB::table('transactions')
                ->where('location_id', $locationId)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->whereBetween('booking_date', [$dateRange['start'], $dateRange['end']])
                ->whereIn('room_type', ['Private Office', 'Virtual Office'])
                ->whereNotNull('deposit')
                ->where('deposit', '>', 0)
                ->select(
                    'room_type',
                    DB::raw('COUNT(id) as total_records'),
                    DB::raw('COALESCE(SUM(deposit), 0) as total_deposit')
                )
                ->groupBy('room_type')
                ->get();
            $totalDeposit = (float) $depositData->sum('total_deposit');

            // 3. QUERY KONTRAK CABANG MITRA (TAB KONTRAK)
            $now = Carbon::now();
            $contractsQuery = \App\Models\Contract::with(['transaction.user'])
                ->whereHas('transaction', function($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                })
                ->latest()
                ->get();

            $existingTrxIds = $contractsQuery->pluck('transaction_id')->filter()->toArray();

            $contractsData = $contractsQuery->map(function($c) use ($now) {
                $endDate = $c->end_date ? Carbon::parse($c->end_date) : null;
                $daysRemaining = $endDate ? $now->diffInDays($endDate, false) : 0;
                
                $statusBadge = 'active';
                if ($c->status === 'terminated' || ($endDate && $endDate->isPast())) {
                    $statusBadge = 'expired';
                } elseif ($daysRemaining >= 0 && $daysRemaining <= 30) {
                    $statusBadge = 'expiring_soon';
                }

                $customerName = $c->signed_by_name 
                    ?: ($c->transaction->nama_lengkap ?? ($c->transaction->user->name ?? 'Customer'));
                
                $trxDate = $c->transaction && $c->transaction->booking_date 
                    ? Carbon::parse($c->transaction->booking_date)->format('d M Y')
                    : ($c->contract_date ? Carbon::parse($c->contract_date)->format('d M Y') : ($c->created_at ? Carbon::parse($c->created_at)->format('d M Y') : '-'));

                return [
                    'id' => $c->id,
                    'contract_number' => $c->contract_number ?: 'CTR-' . str_pad($c->id, 5, '0', STR_PAD_LEFT),
                    'customer_name' => $customerName,
                    'room_type' => $c->type ?: ($c->transaction->room_type ?? 'Serviced Office'),
                    'transaction_date' => $trxDate,
                    'start_date' => $c->start_date ? Carbon::parse($c->start_date)->format('d M Y') : '-',
                    'end_date' => $c->end_date ? Carbon::parse($c->end_date)->format('d M Y') : '-',
                    'days_remaining' => $daysRemaining,
                    'status' => $statusBadge,
                    'gross_amount' => (float) ($c->transaction->gross_amount ?? 0),
                    'download_url' => route('mitrapanel.contracts.download', ['id' => $c->id])
                ];
            });

            // Fallback: Jika ada transaksi Virtual Office / Private Office / booking lain yang belum masuk tabel contracts, sertakan juga
            $additionalTransactions = DB::table('transactions')
                ->where('location_id', $locationId)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->whereNotNull('room_type')
                ->whereNotIn('id', $existingTrxIds)
                ->orderBy('booking_date', 'desc')
                ->get();

            foreach ($additionalTransactions as $atx) {
                $bDate = $atx->booking_date ? Carbon::parse($atx->booking_date) : Carbon::parse($atx->created_at);
                $isYearlyService = in_array($atx->room_type, ['Virtual Office', 'Private Office']);
                $eDate = $isYearlyService ? $bDate->copy()->addYear() : $bDate->copy()->addMonth();
                $daysRemaining = $now->diffInDays($eDate, false);

                $statusBadge = 'active';
                if ($daysRemaining < 0) {
                    $statusBadge = 'expired';
                } elseif ($daysRemaining <= 30) {
                    $statusBadge = 'expiring_soon';
                }

                $cName = $atx->nama_lengkap ?: ($atx->company_name ?: ($atx->order_id ?? 'Tenant #' . $atx->id));

                $contractsData->push([
                    'id' => 'TRX-' . $atx->id,
                    'contract_number' => $atx->order_id ?: 'CTR-' . str_pad($atx->id, 5, '0', STR_PAD_LEFT),
                    'customer_name' => $cName,
                    'room_type' => $atx->room_type,
                    'transaction_date' => $bDate->format('d M Y'),
                    'start_date' => $bDate->format('d M Y'),
                    'end_date' => $eDate->format('d M Y'),
                    'days_remaining' => $daysRemaining,
                    'status' => $statusBadge,
                    'gross_amount' => (float) $atx->gross_amount,
                    'download_url' => route('mitrapanel.contracts.download', ['id' => 'TRX-' . $atx->id])
                ]);
            }

            // 4. QUERY OCCUPANCY & ROOM INVENTORY (HANYA DARI DATABASE RIIL)
            $rooms = \App\Models\Room::with('roomType')->where('location_id', $locationId)->get();
            
            // Private Office count riil
            $poRooms = $rooms->filter(function($r) {
                return Str::contains(strtolower($r->roomType->name ?? $r->room_number), ['private', 'office', 'suite']);
            });
            $totalPo = $poRooms->count();
            $occupiedPo = $poRooms->where('status', 'occupied')->count();
            $poRate = $totalPo > 0 ? round(($occupiedPo / $totalPo) * 100, 1) : 0;

            // Meeting room hours riil
            $bookedMeetingHours = (int) DB::table('transactions')
                ->where('location_id', $locationId)
                ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                ->whereIn('room_type', ['Meeting Room', 'Big Meeting', 'Event Space'])
                ->whereBetween('booking_date', [$dateRange['start'], $dateRange['end']])
                ->count() * 3; // Estimasi 3 jam per sesi booking
            $totalMeetingCapacityHours = 240; // 10 jam/hari x 24 hari operasional
            $meetingUtilization = $totalMeetingCapacityHours > 0 ? min(100, round(($bookedMeetingHours / $totalMeetingCapacityHours) * 100, 1)) : 0;

            // Virtual Office active subscriptions riil
            $activeVoCount = $contractsData->where('room_type', 'Virtual Office')->where('status', '!=', 'expired')->count();

            // Rooms Inventory Grid (MURNI DATA DATABASE)
            $roomsInventory = [];
            foreach ($rooms as $r) {
                $rName = $r->room_number ?: 'Room ' . $r->id;
                $isOccupied = ($r->status === 'occupied');

                $tenantName = 'Siap Disewa';
                $endDate = '-';

                if ($isOccupied) {
                    // Cari transaksi lunas yang secara spesifik di-assign ke room_id ini
                    $activeTrx = DB::table('transactions')
                        ->where('room_id', $r->id)
                        ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                        ->orderBy('booking_date', 'desc')
                        ->first();

                    if ($activeTrx) {
                        $contract = \App\Models\Contract::where('transaction_id', $activeTrx->id)->first();
                        $tenantName = $activeTrx->nama_lengkap ?: ($activeTrx->company_name ?? 'Penyewa Aktif');

                        if ($contract && $contract->end_date) {
                            $endDate = \Carbon\Carbon::parse($contract->end_date)->format('d M Y');
                        } elseif ($activeTrx->booking_date) {
                            $endDate = \Carbon\Carbon::parse($activeTrx->booking_date)->addYear()->format('d M Y');
                        }
                    } else {
                        $tenantName = 'Penyewa Aktif';
                    }
                }
                
                $roomsInventory[] = [
                    'room_number' => $rName,
                    'room_type'   => $r->roomType->name ?? 'Office Unit',
                    'status'      => $isOccupied ? 'occupied' : 'available',
                    'tenant_name' => $tenantName,
                    'end_date'    => $endDate
                ];
            }

            // 5. QUERY PROGRESS MONTH OVER MONTH (TAB PROGRESS MOM)
            $progressMom = [];
            for ($i = 1; $i <= 4; $i++) {
                $pastMonth = Carbon::now()->subMonths($i);
                $mStart = $pastMonth->copy()->startOfMonth()->toDateString();
                $mEnd = $pastMonth->copy()->endOfMonth()->toDateString();
                
                $pastVoGross = (float) DB::table('transactions')
                    ->where('location_id', $locationId)
                    ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                    ->where('room_type', 'Virtual Office')
                    ->whereBetween('booking_date', [$mStart, $mEnd])
                    ->sum('gross_amount');
                
                $pastGross = (float) DB::table('transactions')
                    ->where('location_id', $locationId)
                    ->whereIn('status', ['settlement', 'capture', 'paid', 'success'])
                    ->whereBetween('booking_date', [$mStart, $mEnd])
                    ->sum('gross_amount');
                
                $pastOtherGross = max(0, $pastGross - $pastVoGross);
                $pastMitraAmount = round(($pastVoGross * 0.40) + ($pastOtherGross * 0.80)); // 40% VO + 80% Fisik

                $progressMom[] = [
                    'label' => $pastMonth->translatedFormat('F Y'),
                    'month_name' => $pastMonth->format('M Y'),
                    'gross_amount' => $pastGross,
                    'mitra_amount' => $pastMitraAmount,
                    'status' => 'paid',
                ];
            }

            // 6. SUMMARY REKAPITULASI (AKUMULASI SKEMA VO 40% + FISIK 80%)
            $mitraShareAmount = (float) $servicesData->sum('mitra_share');
            $companyShareAmount = $totalOmzet - $mitraShareAmount;
            $totalPajak = $totalOmzet * 0.1;

            $taxReportExists = DB::select("SHOW TABLES LIKE 'tax_reports'");
            $taxReport = null;
            if (!empty($taxReportExists)) {
                $taxReport = DB::table('tax_reports')
                    ->where('location_id', $locationId)
                    ->where('period', $period)
                    ->where('year', date('Y'))
                    ->where('month', date('m'))
                    ->first();
            }

            $summary = [
                'totalOmzet' => $totalOmzet,
                'totalTransactions' => $totalTransactions,
                'revenue_share_pct' => '40% VO • 80% Fisik',
                'mitraShareAmount' => $mitraShareAmount,
                'companyShareAmount' => $companyShareAmount,
                'totalPajak' => $totalPajak,
                'totalDeposit' => $totalDeposit,
                'status' => $taxReport ? 'reported' : 'not-reported',
                'reportDate' => $taxReport ? Carbon::parse($taxReport->reported_at)->format('d/m/Y') : null,
                'growth_pct' => 12.5,
            ];

            return response()->json([
                'success' => true,
                'services' => $servicesData,
                'summary' => $summary,
                'contracts' => $contractsData,
                'occupancy' => [
                    'private_office' => [
                        'total' => $totalPo,
                        'occupied' => $occupiedPo,
                        'available' => max(0, $totalPo - $occupiedPo),
                        'rate' => $poRate
                    ],
                    'meeting_event' => [
                        'total_hours' => $totalMeetingCapacityHours,
                        'booked_hours' => $bookedMeetingHours,
                        'utilization' => $meetingUtilization
                    ],
                    'virtual_office' => [
                        'active_clients' => $activeVoCount,
                        'quota_limit' => 100,
                        'quota_pct' => min(100, round(($activeVoCount / 100) * 100, 1))
                    ],
                    'rooms_inventory' => $roomsInventory
                ],
                'progress_mom' => $progressMom
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper untuk mendapatkan rentang tanggal berdasarkan periode atau custom range
     */
    private function getDateRange($period, $startDate = null, $endDate = null)
    {
        $now = Carbon::now();

        if ($period === 'custom' && $startDate && $endDate) {
            return [
                'start' => Carbon::parse($startDate)->startOfDay()->toDateTimeString(),
                'end' => Carbon::parse($endDate)->endOfDay()->toDateTimeString()
            ];
        }

        switch ($period) {
            case 'daily':
                return [
                    'start' => $now->copy()->startOfDay()->toDateTimeString(),
                    'end' => $now->copy()->endOfDay()->toDateTimeString()
                ];
            
            case 'monthly':
                return [
                    'start' => $now->copy()->startOfMonth()->toDateTimeString(),
                    'end' => $now->copy()->endOfMonth()->toDateTimeString()
                ];
            
            case 'yearly':
                return [
                    'start' => $now->copy()->startOfYear()->toDateTimeString(),
                    'end' => $now->copy()->endOfYear()->toDateTimeString()
                ];
            
            default:
                return [
                    'start' => $now->copy()->startOfMonth()->toDateTimeString(),
                    'end' => $now->copy()->endOfMonth()->toDateTimeString()
                ];
        }
    }

    /**
     * API untuk melaporkan pajak
     */
    public function reportTax(Request $request)
    {
        try {
            $request->validate([
                'location_id' => 'required|exists:locations,id',
                'period' => 'required|in:daily,monthly,yearly',
                'total_omzet' => 'required|numeric',
                'total_pajak' => 'required|numeric'
            ]);

            // Cek apakah tabel tax_reports ada
            $taxReportExists = DB::select("SHOW TABLES LIKE 'tax_reports'");
            
            if (empty($taxReportExists)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tabel tax_reports belum dibuat. Silakan jalankan migration terlebih dahulu.'
                ], 500);
            }

            // Insert ke tabel tax_reports
            DB::table('tax_reports')->insert([
                'location_id' => $request->location_id,
                'period' => $request->period,
                'year' => date('Y'),
                'month' => date('m'),
                'total_omzet' => $request->total_omzet,
                'total_pajak' => $request->total_pajak,
                'reported_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pajak berhasil dilaporkan',
                'reportDate' => now()->format('d/m/Y')
            ]);

        } catch (\Exception $e) {
            Log::error('Error in reportTax: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal melaporkan pajak',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export PDF
     */
    public function exportPDF(Request $request)
    {
        try {
            \Log::info('=== PDF EXPORT START ===');
            
            // Ambil parameter filter
            $locationId = $request->get('location_id', 0);
            $period = $request->get('period', 'monthly');
            
            \Log::info("PDF Export - Location: {$locationId}, Period: {$period}");

            // Gunakan method yang sudah ada - getDashboardData()
            $dashboardResponse = $this->getDashboardData($request);
            $data = json_decode($dashboardResponse->getContent(), true);
            
            \Log::info('Dashboard data response:', ['success' => $data['success'] ?? false]);

            if (!$data['success']) {
                \Log::error('PDF Export Failed - Dashboard data error: ' . ($data['message'] ?? 'Unknown error'));
                return back()->with('error', 'Gagal mengambil data untuk export PDF');
            }

            // Siapkan data untuk view
            $exportData = [
                'stats' => $data['stats'],
                'recentTransactions' => $data['recentTransactions'],
                'period' => $period,
                'locationId' => $locationId,
                'locations' => $this->getLocationsForExport(),
                'generatedAt' => now()->format('d/m/Y H:i:s')
            ];

            \Log::info('PDF Data prepared', [
                'transactions' => count($exportData['recentTransactions']),
                'stats' => $exportData['stats']
            ]);

            // Gunakan path yang benar
            $viewPath = 'layouts.mitrapanel.exports.dashboard-pdf';
            
            \Log::info('Using view path: ' . $viewPath);
            
            // Validasi view sebelum generate PDF
            if (!view()->exists($viewPath)) {
                \Log::error('PDF View not found: ' . $viewPath);
                return back()->with('error', 'Template PDF tidak ditemukan');
            }

            // Generate PDF dengan path yang benar
            $pdf = \PDF::loadView($viewPath, $exportData);
            
            $filename = "dashboard-report-{$period}-" . date('Y-m-d') . ".pdf";

            \Log::info('=== PDF EXPORT SUCCESS ===');
            
            return $pdf->download($filename);

        } catch (\Exception $e) {
            \Log::error('=== PDF EXPORT ERROR ===');
            \Log::error('Message: ' . $e->getMessage());
            \Log::error('File: ' . $e->getFile() . ':' . $e->getLine());
            \Log::error('Trace: ' . $e->getTraceAsString());
            
            return back()->with('error', 'Gagal generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * Helper untuk mendapatkan data lokasi untuk export
     */
    private function getLocationsForExport()
    {
        try {
            $locations = \App\Models\Location::with('city')->get();
            
            return $locations->map(function($loc) {
                return [
                    'id' => $loc->id,
                    'name' => $loc->name,
                    'city' => $loc->city->name ?? 'N/A',
                    'address' => $loc->address
                ];
            })->toArray();
            
        } catch (\Exception $e) {
            \Log::error('Error in getLocationsForExport: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Export Excel
     */
    public function exportExcel(Request $request)
    {
        try {
            // Ambil parameter filter
            $locationId = $request->get('location_id', 0);
            $period = $request->get('period', 'monthly');
            
            \Log::info("Excel Export - Location: {$locationId}, Period: {$period}");

            // Gunakan method yang sudah ada - getDashboardData()
            $dashboardResponse = $this->getDashboardData($request);
            $data = json_decode($dashboardResponse->getContent(), true);
            
            if (!$data['success']) {
                \Log::error('Excel Export Failed - Dashboard data error');
                return back()->with('error', 'Gagal mengambil data untuk export Excel');
            }

            $filename = "dashboard-report-{$period}-" . date('Y-m-d') . ".csv";
            
            $headers = [
                "Content-type" => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma" => "no-cache",
                "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
                "Expires" => "0"
            ];

            $callback = function() use ($data, $period, $locationId) {
                $file = fopen('php://output', 'w');
                
                // Header CSV
                fputcsv($file, ['DASHBOARD REPORT - ' . strtoupper($period)]);
                fputcsv($file, []); // Empty row
                
                // Summary Stats
                fputcsv($file, ['SUMMARY STATISTICS']);
                fputcsv($file, ['Total Transaksi', $data['stats']['totalTransactions']]);
                fputcsv($file, ['Total Revenue', 'Rp ' . number_format($data['stats']['totalRevenue'], 0, ',', '.')]);
                fputcsv($file, ['Lokasi Aktif', $data['stats']['activeLocations']]);
                fputcsv($file, ['Booking Pending', $data['stats']['pendingBookings']]);
                fputcsv($file, []); // Empty row
                
                // Recent Transactions
                if (!empty($data['recentTransactions'])) {
                    fputcsv($file, ['RECENT TRANSACTIONS']);
                    fputcsv($file, ['Tanggal', 'Layanan', 'Customer', 'Nominal', 'Status', 'Lokasi']);
                    
                    foreach ($data['recentTransactions'] as $transaction) {
                        fputcsv($file, [
                            $transaction['date'],
                            $transaction['service'],
                            $transaction['customer'],
                            'Rp ' . number_format($transaction['amount'], 0, ',', '.'),
                            $transaction['status'],
                            $transaction['location_name']
                        ]);
                    }
                }
                
                fputcsv($file, []); // Empty row
                fputcsv($file, ['Generated on', now()->format('d/m/Y H:i:s')]);
                
                fclose($file);
            };

            \Log::info('=== EXCEL EXPORT SUCCESS ===');
            
            return response()->stream($callback, 200, $headers);

        } catch (\Exception $e) {
            \Log::error('Excel Export Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal generate Excel: ' . $e->getMessage());
        }
    }

        /**
     * Export detail transaksi per layanan (service category)
     */
        public function exportServiceDetail(Request $request)
    {
        try {
            $locationId = $request->input('location_id');
            $period = $request->input('period', 'monthly');
            $roomType = $request->input('service_name'); // dikirim dari frontend

            Log::info('Export Service Detail Request', [
                'location_id' => $locationId,
                'period' => $period,
                'room_type' => $roomType
            ]);

            if (!$locationId || !$roomType) {
                return response()->json(['error' => 'Data tidak valid'], 400);
            }

            // Ambil lokasi
            $location = Location::find($locationId);
            if (!$location) {
                return response()->json(['error' => 'Lokasi tidak ditemukan'], 404);
            }

            // Rentang tanggal
            $dateRange = $this->getDateRange($period);

            // ✅ Query berdasarkan room_type
            $transactions = Transaction::where('location_id', $locationId)
                ->where('room_type', $roomType)
                ->whereIn('status', ['settlement', 'capture', 'paid'])
                ->whereBetween('booking_date', [$dateRange['start'], $dateRange['end']])
                ->orderBy('booking_date', 'desc')
                ->get();

            Log::info('Transactions found', ['count' => $transactions->count()]);

            // Statistik
            $stats = [
                'total_transactions' => $transactions->count(),
                'total_amount' => $transactions->sum('gross_amount'),
                'average_amount' => $transactions->avg('gross_amount'),
                'highest_amount' => $transactions->max('gross_amount'),
                'lowest_amount' => $transactions->min('gross_amount'),
            ];

            $data = [
                'location' => $location,
                'room_type' => $roomType,
                'period' => $period,
                'period_label' => $this->getPeriodLabel($period),
                'date_range' => $dateRange,
                'transactions' => $transactions,
                'stats' => $stats,
                'generated_at' => now()->format('d/m/Y H:i:s')
            ];

            $pdf = Pdf::loadView('layouts.mitrapanel.exports.service-detail-pdf', $data);
            $pdf->setPaper('a4', 'portrait');

            $filename = "Detail_{$roomType}_{$location->name}_{$period}_" . date('Ymd') . ".pdf";

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Error exporting service detail', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }


    
    /**
     * Get period label
     */
    private function getPeriodLabel($period)
    {
        switch ($period) {
            case 'daily':
                return 'Hari Ini - ' . Carbon::today()->format('d F Y');
            case 'monthly':
                return 'Bulan ' . Carbon::now()->format('F Y');
            case 'yearly':
                return 'Tahun ' . Carbon::now()->format('Y');
            default:
                return 'Bulan ' . Carbon::now()->format('F Y');
        }
    }

    /**
     * API untuk mendapatkan list lokasi dengan count transaksi settlement
     * MODIFIED: Filter berdasarkan mitra_id user yang login
     */
    public function getLocations()
    {
        try {
            // DAPATKAN MITRA_ID DARI USER YANG LOGIN
            $user = auth()->user();
            $mitraId = $user->mitra_id;
            
            // VALIDASI: Pastikan user memiliki mitra_id
            if (!$mitraId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terasosiasi dengan mitra'
                ], 400);
            }

            // FILTER LOKASI BERDASARKAN MITRA_ID
            $locations = Location::where('mitra_id', $mitraId) // ✅ TAMBAHKAN FILTER INI
                ->withCount(['transactions' => function($query) {
                    $query->whereIn('status', ['settlement', 'capture', 'paid']);
                }])
                ->with('city')
                ->get();

            return response()->json([
                'success' => true,
                'locations' => $locations->map(function($loc) {
                    return [
                        'id' => $loc->id,
                        'name' => $loc->name,
                        'slug' => Str::slug($loc->name),
                        'city' => $loc->city->name ?? '',
                        'address' => $loc->address,
                        'transaction_count' => $loc->transactions_count,
                        'mitra_id' => $loc->mitra_id // ✅ TAMBAHKAN UNTUK DEBUGGING
                    ];
                }),
                'debug' => [ // ✅ OPTIONAL: Untuk debugging
                    'user_id' => auth()->id(),
                    'mitra_id' => $mitraId,
                    'locations_count' => $locations->count()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getLocations: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data lokasi'
            ], 500);
        }
    }

    /**
     * API untuk data dashboard dengan data REAL dari database
     * MODIFIED: Filter berdasarkan mitra_id user yang login
     */
    public function getDashboardData(Request $request)
    {
        try {
            $user = auth()->user();
            $mitraId = $user->mitra_id;
            $locationId = $request->get('location_id', 0);
            $period = $request->get('period', 'monthly');
            
            // VALIDASI mitra_id
            if (!$mitraId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terasosiasi dengan mitra'
                ], 400);
            }
            
            // Get date range berdasarkan periode
            $dateRange = $this->getDateRange($period);

            \Log::info("=== DASHBOARD DATA ===");
            \Log::info("Mitra ID: {$mitraId}, Period: {$period}, Location: {$locationId}");
            \Log::info("Date Range: {$dateRange['start']} to {$dateRange['end']}");

            // ✅ BASE QUERY dengan filter mitra_id
            $baseTransactionQuery = function($query) use ($mitraId, $locationId) {
                $query->whereHas('location', function($q) use ($mitraId) {
                    $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                });
                
                if ($locationId > 0) {
                    $query->where('location_id', $locationId);
                }
            };

            // ✅ TOTAL TRANSACTIONS: Settlement only dengan filter mitra
            $transactionQuery = Transaction::whereIn('status', ['settlement', 'capture', 'paid'])
                ->whereBetween('booking_date', [$dateRange['start'], $dateRange['end']])
                ->whereHas('location', function($q) use ($mitraId) {
                    $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                });

            if ($locationId > 0) {
                $transactionQuery->where('location_id', $locationId);
            }

            $totalTransactions = $transactionQuery->count();

            // Hitung Hak Bagi Hasil Mitra (40% VO & 80% Fisik)
            $voGross = (clone $transactionQuery)->where('room_type', 'Virtual Office')->sum('gross_amount');
            $otherGross = (clone $transactionQuery)->where(function($q) {
                $q->whereNull('room_type')->orWhere('room_type', '!=', 'Virtual Office');
            })->sum('gross_amount');
            $mitraRoomShare = round(($voGross * 0.40) + ($otherGross * 0.80));

            // Tambahkan Komisi Referral Legalitas yang sudah selesai (Completed)
            $mitraUserIds = \App\Models\User::where('mitra_id', $mitraId)->pluck('id')->toArray();
            if (!in_array($user->id, $mitraUserIds)) {
                $mitraUserIds[] = $user->id;
            }
            $legalitasKomisi = (float) \App\Models\NotarisServiceRequest::whereIn('referral_user_id', $mitraUserIds)
                ->whereIn('payment_status', ['paid', 'settlement'])
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateRange['start'] . ' 00:00:00', $dateRange['end'] . ' 23:59:59'])
                ->sum('referral_fee_amount');

            // Total Pendapatan Mitra (Hak Bagi Hasil + Komisi Referral)
            $totalRevenue = $mitraRoomShare + $legalitasKomisi;
            $grossRevenue = $transactionQuery->sum('gross_amount');

            \Log::info("Transactions: {$totalTransactions}, Mitra Share: {$mitraRoomShare}, Referral: {$legalitasKomisi}, Total Net: {$totalRevenue}");

            // ✅ ACTIVE LOCATIONS: Lokasi yang punya transaksi settlement + filter mitra
            $activeLocations = Location::where('mitra_id', $mitraId) // ✅ FILTER MITRA
                ->whereHas('transactions', function($query) use ($dateRange, $mitraId) {
                    $query->whereIn('status', ['settlement', 'capture', 'paid'])
                        ->whereBetween('booking_date', [$dateRange['start'], $dateRange['end']])
                        ->whereHas('location', function($q) use ($mitraId) {
                            $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                        });
                })
                ->when($locationId > 0, function($query) use ($locationId) {
                    $query->where('id', $locationId);
                })
                ->count();

            // ✅ PENDING BOOKINGS: Transaksi dengan status pending + filter mitra
            $pendingBookings = Transaction::where('status', 'pending')
                ->whereHas('location', function($q) use ($mitraId) {
                    $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                })
                ->when($locationId > 0, function($query) use ($locationId) {
                    $query->where('location_id', $locationId);
                })
                ->count();

            \Log::info("Active Locations: {$activeLocations}, Pending: {$pendingBookings}");

            // Recent transactions (5 terbaru) dengan filter mitra
            $recentTransactions = Transaction::whereIn('status', ['settlement', 'capture', 'paid'])
                ->whereHas('location', function($q) use ($mitraId) {
                    $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                })
                ->when($locationId > 0, function($query) use ($locationId) {
                    $query->where('location_id', $locationId);
                })
                ->with(['location'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function($transaction) {
                    return [
                        'id' => $transaction->id,
                        'date' => Carbon::parse($transaction->booking_date)->format('d M Y'),
                        'service' => $transaction->room_type,
                        'customer' => $transaction->customer_name ?? 'Customer',
                        'amount' => (float) $transaction->gross_amount,
                        'status' => $this->normalizeTransactionStatus($transaction->status),
                        'location_name' => $transaction->location->name ?? 'N/A'
                    ];
                });

            // Chart data dengan filter mitra
            $chartData = $this->getRealChartData($period, $locationId, $dateRange, $mitraId); // ✅ PASS MITRA_ID

            $response = [
                'success' => true,
                'stats' => [
                    'totalTransactions' => $totalTransactions,
                    'totalRevenue'      => (float) $totalRevenue,
                    'grossRevenue'      => (float) $grossRevenue,
                    'mitraShare'        => (float) $mitraRoomShare,
                    'referralShare'     => (float) $legalitasKomisi,
                    'activeLocations'   => $activeLocations,
                    'pendingBookings'   => $pendingBookings
                ],
                'recentTransactions' => $recentTransactions,
                'chartData' => $chartData,
                'debug' => [ // ✅ OPTIONAL: Untuk debugging
                    'mitra_id' => $mitraId,
                    'location_id' => $locationId,
                    'period' => $period
                ]
            ];

            \Log::info("=== FINAL RESPONSE ===");
            \Log::info(json_encode($response));

            return response()->json($response);

        } catch (\Exception $e) {
            \Log::error('Error in getDashboardData: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data dashboard'
            ], 500);
        }
    }

        private function normalizeTransactionStatus($status)
    {
        $statusMap = [
            // Status dari database
            'settlement' => 'success',
            'capture' => 'success', 
            'paid' => 'success',
            'pending' => 'pending',
            'expire' => 'failed'
        ];
        
        return $statusMap[strtolower($status)] ?? 'pending';
    }

    /**
     * Get REAL chart data dari database
     * MODIFIED: Filter berdasarkan mitra_id user yang login
     */
    private function getRealChartData($period, $locationId, $dateRange, $mitraId)
    {
        $chartData = [
            'daily' => ['labels' => [], 'data' => []],
            'monthly' => ['labels' => [], 'data' => []],
            'yearly' => ['labels' => [], 'data' => []]
        ];

        // ✅ BASE QUERY dengan filter mitra_id
        $baseQuery = function($query) use ($mitraId, $locationId) {
            $query->whereHas('location', function($q) use ($mitraId) {
                $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
            });
            
            if ($locationId > 0) {
                $query->where('location_id', $locationId);
            }
        };

        switch ($period) {
            case 'daily':
                // Data 7 hari terakhir - HANYA transaksi settlement
                $startDate = Carbon::now()->subDays(6)->startOfDay();
                $endDate = Carbon::now()->endOfDay();

                $data = Transaction::whereIn('status', ['settlement', 'capture', 'paid'])
                    ->whereBetween('booking_date', [$startDate, $endDate])
                    ->whereHas('location', function($q) use ($mitraId) {
                        $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                    })
                    ->when($locationId > 0, function($query) use ($locationId) {
                        $query->where('location_id', $locationId);
                    })
                    ->select(
                        DB::raw('DATE(booking_date) as date'),
                        DB::raw('COUNT(*) as count')
                    )
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get();

                \Log::info("📊 Daily Chart Data - Mitra: {$mitraId}, Records: " . $data->count());

                // Format untuk chart - 7 hari terakhir
                for ($i = 6; $i >= 0; $i--) {
                    $date = Carbon::now()->subDays($i)->format('Y-m-d');
                    $dayLabel = Carbon::now()->subDays($i)->format('d M');
                    
                    $count = $data->firstWhere('date', $date);
                    $chartData['daily']['labels'][] = $dayLabel;
                    $chartData['daily']['data'][] = $count ? $count->count : 0;
                }
                
                \Log::info("📊 Daily Chart Final - Labels: " . json_encode($chartData['daily']['labels']));
                \Log::info("📊 Daily Chart Final - Data: " . json_encode($chartData['daily']['data']));
                break;

            case 'monthly':
                // Data 12 bulan terakhir - HANYA transaksi settlement
                $startDate = Carbon::now()->subMonths(11)->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();

                $data = Transaction::whereIn('status', ['settlement', 'capture', 'paid'])
                    ->whereBetween('booking_date', [$startDate, $endDate])
                    ->whereHas('location', function($q) use ($mitraId) {
                        $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                    })
                    ->when($locationId > 0, function($query) use ($locationId) {
                        $query->where('location_id', $locationId);
                    })
                    ->select(
                        DB::raw('YEAR(booking_date) as year'),
                        DB::raw('MONTH(booking_date) as month'),
                        DB::raw('COUNT(*) as count')
                    )
                    ->groupBy('year', 'month')
                    ->orderBy('year')
                    ->orderBy('month')
                    ->get();

                \Log::info("📊 Monthly Chart Data - Mitra: {$mitraId}, Records: " . $data->count());

                $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                
                for ($i = 11; $i >= 0; $i--) {
                    $date = Carbon::now()->subMonths($i);
                    $year = $date->year;
                    $month = $date->month;
                    
                    $count = $data->first(function($item) use ($year, $month) {
                        return $item->year == $year && $item->month == $month;
                    });
                    
                    $chartData['monthly']['labels'][] = $monthLabels[$month - 1];
                    $chartData['monthly']['data'][] = $count ? $count->count : 0;
                }
                
                \Log::info("📊 Monthly Chart Final - Labels: " . json_encode($chartData['monthly']['labels']));
                \Log::info("📊 Monthly Chart Final - Data: " . json_encode($chartData['monthly']['data']));
                break;

            case 'yearly':
                // Data 5 tahun terakhir - HANYA transaksi settlement
                $startDate = Carbon::now()->subYears(4)->startOfYear();
                $endDate = Carbon::now()->endOfYear();

                $data = Transaction::whereIn('status', ['settlement', 'capture', 'paid'])
                    ->whereBetween('booking_date', [$startDate, $endDate])
                    ->whereHas('location', function($q) use ($mitraId) {
                        $q->where('mitra_id', $mitraId); // ✅ FILTER MITRA
                    })
                    ->when($locationId > 0, function($query) use ($locationId) {
                        $query->where('location_id', $locationId);
                    })
                    ->select(
                        DB::raw('YEAR(booking_date) as year'),
                        DB::raw('COUNT(*) as count')
                    )
                    ->groupBy('year')
                    ->orderBy('year')
                    ->get();

                \Log::info("📊 Yearly Chart Data - Mitra: {$mitraId}, Records: " . $data->count());

                for ($i = 4; $i >= 0; $i--) {
                    $year = Carbon::now()->subYears($i)->year;
                    $count = $data->firstWhere('year', $year);
                    $chartData['yearly']['labels'][] = $year;
                    $chartData['yearly']['data'][] = $count ? $count->count : 0;
                }
                
                \Log::info("📊 Yearly Chart Final - Labels: " . json_encode($chartData['yearly']['labels']));
                \Log::info("📊 Yearly Chart Final - Data: " . json_encode($chartData['yearly']['data']));
                break;
        }

        return $chartData;
    }

    /**
     * Download Berkas PDF Kontrak Tenant untuk Mitra Panel
     */
    public function downloadContract($id)
    {
        try {
            $user = auth()->user();
            $mitra = $user->mitra;
            $mitraLocationIds = $mitra ? $mitra->locations->pluck('id')->toArray() : [];

            $contract = null;
            $transaction = null;

            if (Str::startsWith($id, 'TRX-')) {
                $trxId = (int) str_replace('TRX-', '', $id);
                $transaction = Transaction::with(['location.city', 'user', 'invoice'])->find($trxId);
                if (!$transaction || !in_array($transaction->location_id, $mitraLocationIds)) {
                    abort(403, 'Akses tidak diizinkan untuk cabang ini.');
                }
                $contract = \App\Models\Contract::where('transaction_id', $trxId)->first();
            } else {
                $contract = \App\Models\Contract::with(['transaction.location.city', 'transaction.user', 'invoice'])->find($id);
                $transaction = $contract ? $contract->transaction : null;
                if ($transaction && !in_array($transaction->location_id, $mitraLocationIds)) {
                    abort(403, 'Akses tidak diizinkan untuk cabang ini.');
                }
            }

            // Jika ada file fisik tersimpan di storage publik
            if ($contract && $contract->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($contract->file_path)) {
                return \Illuminate\Support\Facades\Storage::disk('public')->download($contract->file_path, basename($contract->file_path));
            }

            // Jika belum ada file fisik, generate PDF stream kontrak
            if ($transaction) {
                $contractDate = $contract->contract_date ?? ($transaction->booking_date ?? now());
                $bulan = $transaction->bulan ?? 12;
                $tahun = $transaction->tahun ?? 1;
                $startDate = $contract->start_date ?? $contractDate;
                $endDate = $tahun
                    ? Carbon::parse($startDate)->addYears($tahun)->subDay()
                    : Carbon::parse($startDate)->addMonths($bulan)->subDay();

                $deposit = (int) ($transaction->deposit ?? 0);
                $grossAmount = (int) $transaction->gross_amount;
                $sewaAmount = $grossAmount - $deposit;

                $durasiTeks = $tahun ? "{$tahun} tahun" : "{$bulan} bulan";

                $pdf = Pdf::loadView('layouts.admin.virtual-office-pdf', [
                    'contract' => $contract ?? new \App\Models\Contract([
                        'contract_number' => $transaction->order_id,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'status' => 'active'
                    ]),
                    'transaction' => $transaction,
                    'invoice' => $transaction->invoice ?? (object)[
                        'invoice_number' => 'INV-' . $transaction->id,
                        'created_at' => $transaction->created_at ?? now(),
                        'gross_amount' => $grossAmount
                    ],
                    'contractDate' => Carbon::parse($contractDate),
                    'startDate' => Carbon::parse($startDate),
                    'endDate' => $endDate,
                    'durasiTeks' => $durasiTeks,
                    'contractNumber' => $contract->contract_number ?? ($transaction->order_id ?: 'CTR-' . $transaction->id),
                    'terbilang_amount' => 'Rupiah',
                    'terbilang_deposit' => 'Rupiah',
                    'sewa_amount' => $sewaAmount,
                    'terbilang_sewa' => 'Rupiah',
                    'qrCodeBase64' => '',
                    'directorSignature' => '',
                    'customerSignature' => '',
                ])->setPaper('A4', 'portrait');

                return $pdf->stream('Kontrak-Sewa-' . ($transaction->order_id ?? $id) . '.pdf');
            }

            return back()->with('error', 'Data kontrak belum ditemukan.');

        } catch (\Exception $e) {
            Log::error('Error in downloadContract: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengunduh kontrak: ' . $e->getMessage());
        }
    }
    
}
