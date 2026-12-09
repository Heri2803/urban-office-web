<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Exports\BookingReportExport;
use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\RoomType;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class BookingController extends Controller
{
    /**
     * Booking View (read-only) — monitor seluruh booking lintas cabang.
     * Superadmin bypass LocationScope, jadi semua transaksi tampil.
     */
    public function index()
    {
        return view('layouts.superadmin.booking-all', [
            'mitras'       => $this->mitraTree(),
            'bookings'     => $this->bookingPayload(),
            'serviceTypes' => RoomType::orderBy('name')->pluck('name')->filter()->unique()->values(),
        ]);
    }

    /**
     * Halaman Booking Statistics & Analytics
     */
    public function statistics()
    {
        return view('layouts.superadmin.booking-statistics', [
            'mitras'       => $this->mitraTree(),
            'bookings'     => $this->bookingPayload(),
            'serviceTypes' => RoomType::orderBy('name')->pluck('name')->filter()->unique()->values(),
        ]);
    }

    /**
     * Export Reports — preview + unduh (Booking Report berbasis data nyata).
     * Revenue & Occupancy dialihkan ke halaman report khusus di sisi view.
     */
    public function reports()
    {
        $bookings = $this->bookingPayload();

        return view('layouts.superadmin.booking-reports', [
            'bookings' => $bookings,
            'mitras'   => $bookings->pluck('mitraName')->filter(fn ($m) => $m && $m !== '-')->unique()->sort()->values(),
            'branches' => $bookings->pluck('branchName')->filter(fn ($b) => $b && $b !== '-')->unique()->sort()->values(),
            'services' => $bookings->pluck('serviceType')->filter()->unique()->sort()->values(),
        ]);
    }

    /**
     * Unduh Booking Report (Excel / PDF / CSV) sesuai filter yang dikirim view.
     * Export menghitung ulang dari sumber (tidak percaya payload client).
     */
    public function exportReport(Request $request)
    {
        $rows = $this->filteredBookingRows($request);
        $format = $request->query('format', 'excel');
        $filename = 'booking-report-' . now()->format('Y-m-d');
        $filters = $request->only(['dateFrom', 'dateTo', 'mitra', 'branch', 'service', 'status']);

        if ($format === 'pdf') {
            return Pdf::loadView('layouts.superadmin.exports.booking-pdf', [
                'rows'    => $rows,
                'filters' => $filters,
            ])->setPaper('A4', 'landscape')->download($filename . '.pdf');
        }

        if ($format === 'csv') {
            return Excel::download(new BookingReportExport($rows), $filename . '.csv', ExcelWriter::CSV);
        }

        return Excel::download(new BookingReportExport($rows), $filename . '.xlsx');
    }

    /**
     * Terapkan filter (mirror logika filter di view) pada payload booking.
     */
    private function filteredBookingRows(Request $request): Collection
    {
        $rows = $this->bookingPayload();
        $expiredSet = ['expired', 'expire', 'cancelled', 'cancel', 'failed', 'deny'];

        if ($v = $request->query('dateFrom')) {
            $rows = $rows->where('date', '>=', $v);
        }
        if ($v = $request->query('dateTo')) {
            $rows = $rows->where('date', '<=', $v);
        }
        if ($v = $request->query('mitra')) {
            $rows = $rows->where('mitraName', $v);
        }
        if ($v = $request->query('branch')) {
            $rows = $rows->where('branchName', $v);
        }
        if ($v = $request->query('service')) {
            $rows = $rows->where('serviceType', $v);
        }
        if ($v = $request->query('status')) {
            $status = strtolower($v);
            $rows = $rows->filter(function ($r) use ($status, $expiredSet) {
                $s = strtolower($r['paymentStatus']);
                return $status === 'expired' ? in_array($s, $expiredSet) : $s === $status;
            });
        }

        return $rows->values();
    }

    /**
     * Mitra + cabang bersarang (dipakai dropdown filter di view).
     */
    private function mitraTree()
    {
        return Mitra::with('locations:id,name,mitra_id')
            ->orderBy('nama_lengkap_ktp')
            ->get()
            ->map(fn ($m) => [
                'id'       => $m->id,
                'name'     => $m->nama_lengkap_ktp ?? 'Tanpa Nama',
                'branches' => $m->locations->map(fn ($l) => ['id' => $l->id, 'name' => $l->name])->values(),
            ])
            ->values();
    }

    private function bookingPayload()
    {
        return Transaction::with([
                'location:id,name,mitra_id',
                'location.mitra:id,nama_lengkap_ktp',
                'room:id,room_number,room_type_id',
                'room.roomType:id,name',
                'serviceCategory:id,name',
                'creator:id,name',
            ])
            ->latest()
            ->limit(500) // batasi agar payload wajar
            ->get()
            ->map(function (Transaction $t) {
                $status = trim((string) $t->status);

                // Resolusi nama Service Type dari tabel room_types
                $serviceName = optional(optional($t->room)->roomType)->name;
                if (!$serviceName || $serviceName === 'Tanpa Kategori') {
                    if (!empty($t->room_type) && $t->room_type !== 'Tanpa Kategori') {
                        $serviceName = ucwords(str_replace(['-', '_'], ' ', $t->room_type));
                    } elseif (optional($t->serviceCategory)->name && optional($t->serviceCategory)->name !== 'Tanpa Kategori') {
                        $serviceName = optional($t->serviceCategory)->name;
                    } else {
                        $serviceName = 'Private Office';
                    }
                }

                return [
                    'id'            => $t->booking_id,
                    'customerName'  => $t->nama_lengkap ?: '-',
                    'customerEmail' => $t->email ?: '-',
                    'customerPhone' => $t->phone ?: '-',
                    'serviceType'   => $serviceName,
                    'categoryName'  => optional($t->serviceCategory)->name && optional($t->serviceCategory)->name !== 'Tanpa Kategori' ? optional($t->serviceCategory)->name : null,
                    'branchId'      => $t->location_id,
                    'branchName'    => optional($t->location)->name ?: '-',
                    'mitraName'     => optional(optional($t->location)->mitra)->nama_lengkap_ktp ?: '-',
                    'revenue'       => (float) $t->gross_amount,
                    'discount'      => (float) $t->discount_amount,
                    'paymentStatus' => $status,
                    'bookingStatus' => $this->bookingStatus($status),
                    'duration'      => $t->paket ?: '-',
                    'date'          => optional($t->booking_date)->format('Y-m-d') ?? optional($t->created_at)->format('Y-m-d'),
                    'roomNumber'    => optional($t->room)->room_number,
                    'adminPic'      => optional($t->creator)->name,
                    'bookingSource' => $t->created_by ? 'manual' : 'online',
                    'paymentMethod' => $t->payment_type ? Str::lower($t->payment_type) : '-',
                    'transactionId' => $t->order_id,
                ];
            })
            ->values();
    }

    /**
     * Turunkan status booking dari status pembayaran (tabel tidak punya
     * lifecycle booking terpisah).
     */
    private function bookingStatus(string $paymentStatus): string
    {
        $s = strtolower($paymentStatus);

        if (str_starts_with($s, 'settlement')) {
            return 'occupied';
        }
        if (in_array($s, ['failed', 'expire', 'expired', 'deny', 'cancel', 'cancelled'])) {
            return 'cancelled';
        }
        return 'confirmed'; // pending, dll.
    }
}
