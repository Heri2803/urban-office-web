<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Exports\OccupancyReportExport;
use App\Exports\RevenueReportExport;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Mitra;
use App\Models\Room;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /**
     * Reports & Analytics — superadmin.
     *
     * Superadmin bypass LocationScope (lihat App\Models\Scopes\LocationScope),
     * jadi seluruh query di sini mencakup SEMUA cabang.
     *
     * Konvensi revenue mengikuti Dashboard: transaksi lunas = status LIKE 'settlement%'
     * (ada baris kotor "settlement\n" di data), lihat memory webappurban-table-names.
     */

    // =====================================================================
    // REVENUE REPORT
    // =====================================================================

    public function revenue()
    {
        return view('layouts.superadmin.report-revenue', [
            'transactions' => $this->revenuePayload(),
            'mitras'       => $this->distinctMitraNames(),
            'branches'     => $this->distinctBranchNames(),
            'services'     => $this->distinctServiceNames(),
        ]);
    }

    /**
     * Seluruh transaksi (embed) — difilter & dipaginasi di sisi client (Alpine).
     * Payload dibatasi 2000 baris agar wajar; data saat ini jauh di bawah itu.
     */
    private function revenuePayload(): Collection
    {
        return Transaction::with([
                'location:id,name,mitra_id',
                'location.mitra:id,nama_lengkap_ktp',
                'serviceCategory:id,name',
            ])
            ->latest()
            ->limit(2000)
            ->get()
            ->map(function (Transaction $t) {
                return [
                    'id'            => $t->booking_id,
                    'date'          => optional($t->booking_date)->format('Y-m-d')
                                        ?? optional($t->created_at)->format('Y-m-d'),
                    'time'          => optional($t->created_at)->format('H:i') ?? '-',
                    'amount'        => (float) $t->gross_amount,
                    'customer'      => $t->nama_lengkap ?: '-',
                    'service'       => optional($t->serviceCategory)->name ?: ($t->room_type ?: 'Lainnya'),
                    'branch'        => optional($t->location)->name ?: '-',
                    'mitra'         => optional(optional($t->location)->mitra)->nama_lengkap_ktp ?: '-',
                    'status'        => $this->normalizeStatus($t->status),
                    'paymentMethod' => $t->payment_type ? Str::lower($t->payment_type) : '-',
                ];
            })
            ->values();
    }

    // =====================================================================
    // OCCUPANCY REPORT
    // =====================================================================

    public function occupancy(Request $request)
    {
        [$start, $end] = $this->resolvePeriod($request);

        $data = $this->buildOccupancy($start, $end, $request->query('branch'), $request->query('service'));

        return view('layouts.superadmin.report-occupancy', array_merge($data, [
            'period'   => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            'mitras'   => $this->distinctMitraNames(),
            'branches' => $this->distinctBranchNames(),
            'services' => $this->distinctRoomServiceNames(),
        ]));
    }

    /**
     * Hitung okupansi per-room untuk periode terpilih.
     *
     * Model jam (didokumentasikan agar dapat dipertanggungjawabkan):
     * - availableHours = jam operasional/hari (dari open_time..close_time cabang, default 10)
     *   × jumlah hari kalender dalam periode.
     * - bookedHours    = akumulasi durasi booking LUNAS pada room tsb (jam langsung; hari/minggu/
     *   bulan/tahun dikonversi ke jam operasional), di-cap ke availableHours agar okupansi ≤ 100%.
     * - occupancy      = bookedHours / availableHours × 100.
     */
    private function buildOccupancy(Carbon $start, Carbon $end, ?string $branch, ?string $service): array
    {
        $days = $start->diffInDays($end) + 1; // inklusif

        $rooms = Room::with(['roomType:id,name', 'location:id,name,open_time,close_time'])->get();

        $roomStats = $rooms->map(function (Room $room) use ($start, $end, $days) {
            $opHours = $this->operatingHoursPerDay($room->location);
            $availableHours = max(1, (int) round($opHours * $days));

            $txns = Transaction::where('room_id', $room->id)
                ->where('status', 'like', 'settlement%')
                ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
                ->get(['jam', 'hari', 'minggu', 'bulan', 'tahun', 'gross_amount']);

            $bookedHours = 0;
            $revenue = 0.0;
            foreach ($txns as $t) {
                $bookedHours += $this->durationInHours($t, $opHours);
                $revenue += (float) $t->gross_amount;
            }
            $bookedHours = (int) min($bookedHours, $availableHours);

            $occupancy = $availableHours > 0 ? (int) round($bookedHours / $availableHours * 100) : 0;

            return [
                'number'          => $room->room_number ?: ('Room-' . $room->id),
                'service'         => optional($room->roomType)->name ?: 'Multi-purpose',
                'branch'          => optional($room->location)->name ?: '-',
                'availableHours'  => $availableHours,
                'bookedHours'     => $bookedHours,
                'unutilizedHours' => $availableHours - $bookedHours,
                'occupancy'       => $occupancy,
                'revenue'         => $revenue,
            ];
        });

        // Filter opsional (server-side, agar export konsisten dengan tampilan).
        if ($branch) {
            $roomStats = $roomStats->where('branch', $branch);
        }
        if ($service) {
            $roomStats = $roomStats->where('service', $service);
        }
        $roomStats = $roomStats->values();

        // ---- Agregasi metrik ----
        $totalAvailable = $roomStats->sum('availableHours');
        $totalBooked    = $roomStats->sum('bookedHours');
        $totalRevenue   = $roomStats->sum('revenue');

        $metrics = [
            'overallOccupancy' => $totalAvailable > 0 ? round($totalBooked / $totalAvailable * 100, 1) : 0,
            'availableHours'   => (int) $totalAvailable,
            'bookedHours'      => (int) $totalBooked,
            'unutilizedHours'  => (int) ($totalAvailable - $totalBooked),
            'revenuePerHour'   => $totalBooked > 0 ? (int) round($totalRevenue / $totalBooked) : 0,
        ];

        // ---- Okupansi per tipe layanan ----
        $serviceOccupancy = $roomStats->groupBy('service')->map(function ($group, $name) {
            $avail = $group->sum('availableHours');
            $booked = $group->sum('bookedHours');
            return [
                'name'         => $name,
                'icon'         => $this->serviceIcon($name),
                'totalRooms'   => $group->count(),
                'avgOccupancy' => $avail > 0 ? (int) round($booked / $avail * 100) : 0,
                'revenue'      => (float) $group->sum('revenue'),
            ];
        })->values();

        // ---- Insight ringkas ----
        $insights = [
            'high'     => $roomStats->where('occupancy', '>=', 80)->count(),
            'moderate' => $roomStats->filter(fn ($r) => $r['occupancy'] >= 50 && $r['occupancy'] < 80)->count(),
            'low'      => $roomStats->where('occupancy', '<', 50)->count(),
        ];

        $sortedDesc = $roomStats->sortByDesc('occupancy')->values();

        return [
            'rooms'            => $roomStats,
            'metrics'          => $metrics,
            'serviceOccupancy' => $serviceOccupancy,
            'insights'         => $insights,
            'topPerformers'    => $sortedDesc->take(5)->values(),
            'lowPerformers'    => $roomStats->sortBy('occupancy')->take(5)->values(),
        ];
    }

    // =====================================================================
    // EXPORT
    // =====================================================================

    public function exportRevenue(Request $request)
    {
        $format = $request->query('format', 'excel');
        $rows = $this->filteredRevenueRows($request);

        $filename = 'revenue-report-' . now()->format('Y-m-d');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('layouts.superadmin.exports.revenue-pdf', [
                'rows'    => $rows,
                'filters' => $request->only(['startDate', 'endDate', 'mitra', 'branch', 'service', 'paymentStatus']),
                'total'   => $rows->where('status', 'settlement')->sum('amount'),
            ])->setPaper('A4', 'landscape');

            return $pdf->download($filename . '.pdf');
        }

        return Excel::download(new RevenueReportExport($rows), $filename . '.xlsx');
    }

    public function exportOccupancy(Request $request)
    {
        [$start, $end] = $this->resolvePeriod($request);
        $data = $this->buildOccupancy($start, $end, $request->query('branch'), $request->query('service'));

        $format = $request->query('format', 'excel');
        $filename = 'occupancy-report-' . now()->format('Y-m-d');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('layouts.superadmin.exports.occupancy-pdf', [
                'rooms'   => $data['rooms'],
                'metrics' => $data['metrics'],
                'period'  => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            ])->setPaper('A4', 'landscape');

            return $pdf->download($filename . '.pdf');
        }

        return Excel::download(new OccupancyReportExport($data['rooms']), $filename . '.xlsx');
    }

    /**
     * Ambil ulang baris revenue dari DB & terapkan filter yang dikirim view.
     * (Export tidak percaya payload client; hitung ulang dari sumber.)
     */
    private function filteredRevenueRows(Request $request): Collection
    {
        $rows = $this->revenuePayload();

        if ($s = $request->query('startDate')) {
            $rows = $rows->where('date', '>=', $s);
        }
        if ($e = $request->query('endDate')) {
            $rows = $rows->where('date', '<=', $e);
        }
        if ($m = $request->query('mitra')) {
            $rows = $rows->where('mitra', $m);
        }
        if ($b = $request->query('branch')) {
            $rows = $rows->where('branch', $b);
        }
        if ($sv = $request->query('service')) {
            $rows = $rows->where('service', $sv);
        }
        if ($ps = $request->query('paymentStatus')) {
            $rows = $rows->where('status', $ps);
        }

        return $rows->values();
    }

    // =====================================================================
    // HELPERS
    // =====================================================================

    private function normalizeStatus($status): string
    {
        $s = strtolower(trim((string) $status));
        return str_starts_with($s, 'settlement') ? 'settlement' : ($s ?: 'unknown');
    }

    private function resolvePeriod(Request $request): array
    {
        $start = $request->query('startDate')
            ? Carbon::parse($request->query('startDate'))->startOfDay()
            : Carbon::now()->startOfMonth();

        $end = $request->query('endDate')
            ? Carbon::parse($request->query('endDate'))->endOfDay()
            : Carbon::now()->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    private function operatingHoursPerDay(?Location $location): float
    {
        $open = $location?->open_time;
        $close = $location?->close_time;

        if ($open && $close) {
            try {
                $o = Carbon::parse($open);
                $c = Carbon::parse($close);
                $hours = $c->floatDiffInHours($o);
                if ($hours > 0 && $hours <= 24) {
                    return $hours;
                }
            } catch (\Throwable $e) {
                // fallback di bawah
            }
        }

        return 10.0; // default operasional 10 jam/hari
    }

    private function durationInHours($t, float $opHours): float
    {
        if (!empty($t->jam) && $t->jam > 0)       return (float) $t->jam;
        if (!empty($t->hari) && $t->hari > 0)     return $t->hari * $opHours;
        if (!empty($t->minggu) && $t->minggu > 0) return $t->minggu * 7 * $opHours;
        if (!empty($t->bulan) && $t->bulan > 0)   return $t->bulan * 30 * $opHours;
        if (!empty($t->tahun) && $t->tahun > 0)   return $t->tahun * 365 * $opHours;

        return $opHours; // booking tanpa durasi eksplisit ≈ 1 hari operasional
    }

    private function serviceIcon(string $name): string
    {
        return match (true) {
            Str::contains($name, 'Meeting')  => '📝',
            Str::contains($name, 'Private')  => '💼',
            Str::contains($name, 'Sharing')  => '👥',
            Str::contains($name, 'Coworking') => '🧑‍💻',
            Str::contains($name, 'Virtual')  => '🌐',
            Str::contains($name, 'Event')    => '🎪',
            default                          => '🏢',
        };
    }

    private function distinctMitraNames(): Collection
    {
        return Mitra::orderBy('nama_lengkap_ktp')
            ->pluck('nama_lengkap_ktp')
            ->filter()
            ->unique()
            ->values();
    }

    private function distinctBranchNames(): Collection
    {
        return Location::orderBy('name')->pluck('name')->filter()->unique()->values();
    }

    private function distinctServiceNames(): Collection
    {
        return \App\Models\ServiceCategory::orderBy('name')->pluck('name')->filter()->unique()->values();
    }

    private function distinctRoomServiceNames(): Collection
    {
        return \App\Models\RoomType::orderBy('name')->pluck('name')->filter()->unique()->values();
    }
}
