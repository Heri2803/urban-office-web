<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\ServicePrice;
use App\Models\ServicePhoto;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    /**
     * Room View (read-only) — monitor seluruh room lintas cabang.
     */
    public function index()
    {
        $rooms = $this->roomPayload();
        $types = RoomType::orderBy('name')->pluck('name')->values()->toArray();
        if (!in_array('Private Office & Meeting Room', $types)) {
            array_unshift($types, 'Private Office & Meeting Room');
        }

        return view('layouts.superadmin.room-manage-all', [
            'rooms'              => $rooms,
            'mitraOptions'       => $this->mitraOptions(),
            'serviceTypeOptions' => $types,
            'branchData'         => $this->branchData(),
        ]);
    }

    /**
     * Room Statistics — Analitik performa & okupansi ruangan lintas cabang.
     */
    public function statistics(Request $request)
    {
        $periodData = $this->resolvePeriodDates($request);
        $startDate = $periodData['startDate'];
        $endDate = $periodData['endDate'];
        $period = $periodData['period'];

        $rooms = $this->roomPayloadWithStats($startDate, $endDate);
        $types = RoomType::orderBy('name')->pluck('name')->values()->toArray();
        if (!in_array('Private Office & Meeting Room', $types)) {
            array_unshift($types, 'Private Office & Meeting Room');
        }

        // Aggregate Summary Stats
        $totalRooms = $rooms->count();
        $availableRooms = $rooms->where('status', 'available')->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $maintenanceRooms = $rooms->where('status', 'maintenance')->count();

        $totalBookings = $rooms->sum('totalBookings');
        $totalRevenue = $rooms->sum('totalRevenue');
        $avgRevenuePerRoom = $totalRooms > 0 ? round($totalRevenue / $totalRooms) : 0;
        $occupancyRate = $totalRooms > 0 ? round((($occupiedRooms + ($totalBookings > 0 ? 1 : 0)) / $totalRooms) * 100, 1) : 0;

        // Breakdown per Service Type
        $typeBreakdown = $rooms->groupBy('type')->map(function ($group, $typeName) {
            $rev = $group->sum('totalRevenue');
            $txCount = $group->sum('totalBookings');
            return [
                'type'       => $typeName,
                'room_count' => $group->count(),
                'bookings'   => $txCount,
                'revenue'    => $rev,
            ];
        })->values();

        // Breakdown per Branch
        $branchBreakdown = $rooms->groupBy('branch')->map(function ($group, $branchName) {
            $rev = $group->sum('totalRevenue');
            $txCount = $group->sum('totalBookings');
            return [
                'branch'     => $branchName,
                'room_count' => $group->count(),
                'bookings'   => $txCount,
                'revenue'    => $rev,
            ];
        })->values();

        $summary = [
            'totalRooms'        => $totalRooms,
            'availableRooms'    => $availableRooms,
            'occupiedRooms'     => $occupiedRooms,
            'maintenanceRooms'  => $maintenanceRooms,
            'totalBookings'     => $totalBookings,
            'totalRevenue'      => $totalRevenue,
            'avgRevenuePerRoom' => $avgRevenuePerRoom,
            'occupancyRate'     => min(100, max(0, $occupancyRate)),
        ];

        if ($request->wantsJson() || $request->ajax() || $request->query('json')) {
            return response()->json([
                'rooms'           => $rooms,
                'summary'         => $summary,
                'typeBreakdown'   => $typeBreakdown,
                'branchBreakdown' => $branchBreakdown,
                'period'          => $period,
                'startDate'       => $startDate,
                'endDate'         => $endDate,
            ]);
        }

        return view('layouts.superadmin.room-statistics', [
            'rooms'              => $rooms,
            'mitraOptions'       => $this->mitraOptions(),
            'serviceTypeOptions' => $types,
            'branchData'         => $this->branchData(),
            'summary'            => $summary,
            'typeBreakdown'      => $typeBreakdown,
            'branchBreakdown'    => $branchBreakdown,
            'currentPeriod'      => $period,
            'startDate'          => $startDate,
            'endDate'            => $endDate,
        ]);
    }

    private function resolvePeriodDates(Request $request)
    {
        $period = $request->query('period', 'all');
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');

        if ($period === 'today') {
            $startDate = now()->toDateString();
            $endDate = now()->toDateString();
        } elseif ($period === 'this_month') {
            $startDate = now()->startOfMonth()->toDateString();
            $endDate = now()->endOfMonth()->toDateString();
        } elseif ($period === 'last_30_days') {
            $startDate = now()->subDays(30)->toDateString();
            $endDate = now()->toDateString();
        } elseif ($period === 'this_year') {
            $startDate = now()->startOfYear()->toDateString();
            $endDate = now()->endOfYear()->toDateString();
        }

        return [
            'period'    => $period,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ];
    }

    private function roomPayloadWithStats($startDate = null, $endDate = null)
    {
        return Room::with([
                'location:id,name,mitra_id',
                'location.mitra:id,nama_lengkap_ktp',
                'roomType:id,name',
                'servicePhotos',
            ])
            ->orderBy('room_number')
            ->get()
            ->map(function (Room $r) use ($startDate, $endDate) {
                $typeName = ($r->room_type_id && optional($r->roomType)->name) 
                    ? optional($r->roomType)->name 
                    : 'Private Office & Meeting Room';

                // Lookup transaksi settlement untuk ruangan ini
                $txQuery = Transaction::where('room_id', $r->id)
                    ->where('status', 'like', 'settlement%');

                if ($startDate) {
                    $txQuery->whereDate('created_at', '>=', $startDate);
                }
                if ($endDate) {
                    $txQuery->whereDate('created_at', '<=', $endDate);
                }

                $totalBookings = (int) $txQuery->count();
                $totalRevenue = (float) $txQuery->sum('gross_amount');

                // Lookup harga dari tabel service_prices (3-tier priority)
                $prices = ServicePrice::where('room_id', $r->id)
                    ->where('request_status', 'active')
                    ->get();

                if ($prices->isEmpty() && $r->location_id) {
                    $query = ServicePrice::where('location_id', $r->location_id)
                        ->where('request_status', 'active');
                    if ($r->room_type_id) {
                        $query->where('room_type_id', $r->room_type_id);
                    }
                    $prices = $query->get();
                }

                if ($prices->isEmpty() && $r->location_id) {
                    $prices = ServicePrice::where('location_id', $r->location_id)
                        ->where('request_status', 'active')
                        ->get();
                }

                $priceDisplay = 'Dikelola di Master Pricing';
                $priceVal = 0;
                $allPackages = [];

                if ($prices->isNotEmpty()) {
                    $primaryPrice = $prices->firstWhere('duration_type', 'months')
                        ?? $prices->firstWhere('duration_type', 'days')
                        ?? $prices->firstWhere('duration_type', 'weeks')
                        ?? $prices->firstWhere('duration_type', 'hours')
                        ?? $prices->first();

                    $priceVal = (float) $primaryPrice->base_price;
                    $priceDisplay = 'Rp ' . number_format($priceVal, 0, ',', '.') . ($primaryPrice->duration_display !== 'N/A' ? ' / ' . $primaryPrice->duration_display : '');

                    $allPackages = $prices->map(fn($p) => [
                        'id'               => $p->id,
                        'price_formatted'  => 'Rp ' . number_format($p->base_price, 0, ',', '.'),
                        'duration_display' => $p->duration_display,
                    ])->values()->toArray();
                }

                $defaultImages = [
                    'Meeting Room'                   => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?w=800&h=600&fit=crop&auto=format',
                    'Private Office'                 => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Private Office & Meeting Room'  => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Virtual Office'                 => 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=800&h=600&fit=crop&auto=format',
                    'Coworking Space'                => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Sharing Room'                   => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Event Space'                    => 'https://images.unsplash.com/photo-1505236858219-8359eb29e329?w=800&h=600&fit=crop&auto=format',
                ];

                $photo = ServicePhoto::where('room_id', $r->id)
                    ->whereNotNull('file_path')
                    ->where('file_path', '!=', '')
                    ->first();

                if (!$photo && $r->location_id && $r->room_type_id) {
                    $photo = ServicePhoto::where('location_id', $r->location_id)
                        ->where('room_type_id', $r->room_type_id)
                        ->whereNotNull('file_path')
                        ->where('file_path', '!=', '')
                        ->first();
                }

                if (!$photo && $r->location_id) {
                    $photo = ServicePhoto::where('location_id', $r->location_id)
                        ->whereNotNull('file_path')
                        ->where('file_path', '!=', '')
                        ->first();
                }

                if ($photo && !empty($photo->file_path)) {
                    $imageUrl = asset('storage/' . ltrim($photo->file_path, '/'));
                } else {
                    $imageUrl = $defaultImages[$typeName] 
                        ?? $defaultImages['Private Office'] 
                        ?? 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format';
                }

                return [
                    'id'               => $r->id,
                    'name'             => 'Room ' . $r->room_number . ' (' . $typeName . ')',
                    'number'           => $r->room_number,
                    'type'             => $typeName,
                    'capacity'         => (int) $r->capacity,
                    'price'            => $priceDisplay,
                    'priceValue'       => $priceVal,
                    'pricePackages'    => $allPackages,
                    'status'           => $r->status ?: 'available',
                    'image'            => $imageUrl,
                    'branch'           => optional($r->location)->name ?? '-',
                    'branchId'         => (string) $r->location_id,
                    'mitraId'          => (string) (optional($r->location)->mitra_id ?? ''),
                    'mitraName'        => optional(optional($r->location)->mitra)->nama_lengkap_ktp ?? 'Tanpa Mitra',
                    'floor'            => $r->floor,
                    'size'             => $r->size_m2,
                    'facilities'       => ['AC', 'High-Speed WiFi', 'Whiteboard', 'Desk & Chair'],
                    'totalBookings'    => $totalBookings,
                    'totalRevenue'     => $totalRevenue,
                    'revenueFormatted' => 'Rp ' . number_format($totalRevenue, 0, ',', '.'),
                ];
            })
            ->values();
    }

    private function roomPayload()
    {
        return Room::with([
                'location:id,name,mitra_id',
                'location.mitra:id,nama_lengkap_ktp',
                'roomType:id,name',
                'servicePhotos',
            ])
            ->orderBy('room_number')
            ->get()
            ->map(function (Room $r) {
                // Tipe Ruangan: Jika room_type_id NULL / kosong -> diterapkan untuk Private Office & Meeting Room
                $typeName = ($r->room_type_id && optional($r->roomType)->name) 
                    ? optional($r->roomType)->name 
                    : 'Private Office & Meeting Room';

                // Lookup harga dari tabel service_prices (3-tier priority)
                // Tier 1: Direct match room_id
                $prices = ServicePrice::where('room_id', $r->id)
                    ->where('request_status', 'active')
                    ->get();

                // Tier 2: Fallback location_id + room_type_id
                if ($prices->isEmpty() && $r->location_id) {
                    $query = ServicePrice::where('location_id', $r->location_id)
                        ->where('request_status', 'active');
                    if ($r->room_type_id) {
                        $query->where('room_type_id', $r->room_type_id);
                    }
                    $prices = $query->get();
                }

                // Tier 3: Fallback location_id
                if ($prices->isEmpty() && $r->location_id) {
                    $prices = ServicePrice::where('location_id', $r->location_id)
                        ->where('request_status', 'active')
                        ->get();
                }

                $priceDisplay = 'Dikelola di Master Pricing';
                $priceVal = 0;
                $allPackages = [];

                if ($prices->isNotEmpty()) {
                    // Paket utama (utamakan bulanan -> harian -> mingguan -> jam)
                    $primaryPrice = $prices->firstWhere('duration_type', 'months')
                        ?? $prices->firstWhere('duration_type', 'days')
                        ?? $prices->firstWhere('duration_type', 'weeks')
                        ?? $prices->firstWhere('duration_type', 'hours')
                        ?? $prices->first();

                    $priceVal = (float) $primaryPrice->base_price;
                    $priceDisplay = 'Rp ' . number_format($priceVal, 0, ',', '.') . ($primaryPrice->duration_display !== 'N/A' ? ' / ' . $primaryPrice->duration_display : '');

                    // Daftar opsi paket harga lengkap
                    $allPackages = $prices->map(fn($p) => [
                        'id'               => $p->id,
                        'price_formatted'  => 'Rp ' . number_format($p->base_price, 0, ',', '.'),
                        'duration_display' => $p->duration_display,
                    ])->values()->toArray();
                }

                // Photo resolution (3-tier lookup dari tabel service_photos)
                // Tier 1: Direct match room_id
                $photo = ServicePhoto::where('room_id', $r->id)
                    ->whereNotNull('file_path')
                    ->where('file_path', '!=', '')
                    ->first();

                // Tier 2: Fallback location_id + room_type_id
                if (!$photo && $r->location_id && $r->room_type_id) {
                    $photo = ServicePhoto::where('location_id', $r->location_id)
                        ->where('room_type_id', $r->room_type_id)
                        ->whereNotNull('file_path')
                        ->where('file_path', '!=', '')
                        ->first();
                }

                // Tier 3: Fallback location_id
                if (!$photo && $r->location_id) {
                    $photo = ServicePhoto::where('location_id', $r->location_id)
                        ->whereNotNull('file_path')
                        ->where('file_path', '!=', '')
                        ->first();
                }

                // Default image mapping dari customer roomcard.blade.php
                $defaultImages = [
                    'Meeting Room'                   => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?w=800&h=600&fit=crop&auto=format',
                    'Private Office'                 => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Private Office & Meeting Room'  => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Virtual Office'                 => 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=800&h=600&fit=crop&auto=format',
                    'Coworking Space'                => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Sharing Room'                   => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format',
                    'Event Space'                    => 'https://images.unsplash.com/photo-1505236858219-8359eb29e329?w=800&h=600&fit=crop&auto=format',
                ];

                if ($photo && !empty($photo->file_path)) {
                    $imageUrl = asset('storage/' . ltrim($photo->file_path, '/'));
                } else {
                    $imageUrl = $defaultImages[$typeName] 
                        ?? $defaultImages['Private Office'] 
                        ?? 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=800&h=600&fit=crop&auto=format';
                }

                return [
                    'id'            => $r->id,
                    'name'          => 'Room ' . $r->room_number . ' (' . $typeName . ')',
                    'number'        => $r->room_number,
                    'type'          => $typeName,
                    'capacity'      => (int) $r->capacity,
                    'price'         => $priceDisplay,
                    'priceValue'    => $priceVal,
                    'pricePackages' => $allPackages,
                    'status'        => $r->status ?: 'available',
                    'image'         => $imageUrl,
                    'branch'        => optional($r->location)->name ?? '-',
                    'branchId'      => (string) $r->location_id,
                    'mitraId'       => (string) (optional($r->location)->mitra_id ?? ''),
                    'mitraName'     => optional(optional($r->location)->mitra)->nama_lengkap_ktp ?? 'Tanpa Mitra',
                    'floor'         => $r->floor,
                    'size'          => $r->size_m2,
                    'facilities'    => ['AC', 'High-Speed WiFi', 'Whiteboard', 'Desk & Chair'],
                ];
            })
            ->values();
    }

    private function mitraOptions()
    {
        // Hanya mitra yang punya cabang, agar filter relevan.
        return Location::with('mitra:id,nama_lengkap_ktp')
            ->whereNotNull('mitra_id')
            ->get()
            ->pluck('mitra')
            ->filter()
            ->unique('id')
            ->map(fn ($m) => ['id' => (string) $m->id, 'name' => $m->nama_lengkap_ktp ?? 'Tanpa Nama'])
            ->values();
    }

    /**
     * Peta cabang per mitra: { mitraId: [ {value, text} ] } — dipakai
     * updateBranchOptions() di view saat filter mitra berubah.
     */
    private function branchData()
    {
        return Location::whereNotNull('mitra_id')
            ->orderBy('name')
            ->get(['id', 'name', 'mitra_id'])
            ->groupBy('mitra_id')
            ->map(fn ($group) => $group->map(fn ($l) => [
                'value' => (string) $l->id,
                'text'  => $l->name,
            ])->values())
            ->toArray();
    }
}
