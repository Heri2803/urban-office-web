<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\ServicePrice;
use App\Models\ServicePhoto;
use App\Models\Transaction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Traits\RoomAvailabilityTrait;


class BookingApiController extends Controller
{
    use RoomAvailabilityTrait;

    /**
     * Get all active cities
     *
     * @return JsonResponse
     *
     * Route: GET /api/cities
     * Example: /api/cities
     */
    public function getCities(): JsonResponse
    {
        try {
            $cities = City::select('id', 'name', 'created_at')
                ->orderBy('name', 'asc')
                ->get();

            Log::info('Cities fetched successfully', ['count' => $cities->count()]);

            return response()->json([
                'success' => true,
                'data' => $cities,
                'count' => $cities->count()
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching cities: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch cities',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get locations by city_id
     *
     * @param Request $request
     * @return JsonResponse
     *
     * Route: GET /api/locations?city_id={city_id}
     * Example: /api/locations?city_id=1
     */
        public function getLocations(Request $request): JsonResponse
    {
        try {
            $cityId = $request->query('city_id');

            // Validation
            if (!$cityId) {
                return response()->json([
                    'success' => false,
                    'message' => 'City ID is required',
                    'errors' => ['city_id' => ['The city_id field is required']]
                ], 400);
            }

            // Validate city exists
            $cityExists = City::where('id', $cityId)->exists();
            if (!$cityExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'City not found',
                    'errors' => ['city_id' => ['The selected city is invalid']]
                ], 404);
            }

            $locations = Location::withoutGlobalScopes()
                ->select('id', 'city_id', 'name', 'address', 'created_at', 'is_active')
                ->where('city_id', $cityId)
                ->where('is_active', true)
                ->with('city:id,name')
                ->orderBy('name', 'asc')
                ->get();

            Log::info('Locations fetched successfully', [
                'city_id' => $cityId,
                'count' => $locations->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => $locations,
                'count' => $locations->count()
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching locations: ' . $e->getMessage(), [
                'city_id' => $request->query('city_id'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch locations',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }


    /**
     * ✅ FIXED VERSION: Pisahkan logic "current status" vs "user selected time status"
     */
        private function computeRoomStatus(
        $roomId,
        $selectedDate = null,
        $selectedTime = null,
        $durationHours = 1
    )
    {
        $logId = uniqid('status_');

        try {
            $now = Carbon::now('Asia/Jakarta');

            if (config('private_office.enabled')) {
                $date = $selectedDate ? Carbon::parse($selectedDate)->toDateString() : $now->toDateString();
                $allocation = \Illuminate\Support\Facades\DB::table('po_room_allocations')->where('room_id', $roomId)->whereNull('released_at')
                    ->where('start_date', '<=', $date)->where('end_date', '>=', $date)->exists();
                if ($allocation) { return 'occupied'; }
            }

            // ✅ PRIORITAS TERTINGGI: cek MAINTENANCE dari tabel rooms
            $room = Room::find($roomId);
            if ($room && $room->status === 'maintenance') {
                $inWindow = true;
                if ($room->maintenance_start && $room->maintenance_end) {
                    $refDate = $selectedDate
                        ? Carbon::parse($selectedDate, 'Asia/Jakarta')->startOfDay()
                        : $now->copy()->startOfDay();
                    $mStart = Carbon::parse($room->maintenance_start, 'Asia/Jakarta')->startOfDay();
                    $mEnd   = Carbon::parse($room->maintenance_end, 'Asia/Jakarta')->endOfDay();
                    $inWindow = $refDate->gte($mStart) && $refDate->lte($mEnd);
                }
                if ($inWindow) {
                    \Log::info("🔧 [$logId] Room MAINTENANCE", ['room_id' => $roomId]);
                    return 'maintenance';
                }
            }

            // ✅ OVERRIDE MANUAL ADMIN: kolom rooms.status hanya bernilai occupied/booked
            //    bila di-set manual dari Room Management (status occupied/booked dari
            //    booking asli dihitung live dari transaksi di bawah). Hormati override ini
            //    agar ruangan yang ditandai admin tidak tampil "available" di booking form.
            if ($room && in_array($room->status, ['occupied', 'booked'], true)) {
                \Log::info("🔒 [$logId] Room manual override status", [
                    'room_id' => $roomId,
                    'status'  => $room->status,
                ]);
                return $room->status;
            }

            // ✅ Ambil transaksi yang MEMBLOKIR ruangan: settlement (lunas) + pending
            // yang masih aktif (sesi pembayaran belum kedaluwarsa). Disamakan dengan cek
            // konflik saat submit (findRoomBookingConflict) agar dropdown & submit konsisten.
            $blockingTransactions = Transaction::where('room_id', $roomId)
                ->blockingAvailability($now)
                ->orderBy('booking_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();

            // ✅ SCENARIO 1: User BELUM pilih waktu
            if (!$selectedDate || !$selectedTime) {
                \Log::info("🔍 [$logId] Checking CURRENT room status");

                foreach ($blockingTransactions as $transaction) {
                    if (empty($transaction->start_time) || empty($transaction->booking_date)) {
                        \Log::warning("⚠️ [$logId] Skip transaksi rusak", ['txn_id' => $transaction->id]);
                        continue;
                    }

                    $bookingDate = $this->ensureDateFormat($transaction->booking_date);
                    $bookingStart = Carbon::createFromFormat(
                        'Y-m-d H:i:s',
                        $bookingDate . ' ' . $transaction->start_time,
                        'Asia/Jakarta'
                    );

                    $bookingEnd = $this->calculateEndTime($transaction, 'Asia/Jakarta', $logId);

                    // Sedang berlangsung sekarang?
                    if ($now->between($bookingStart, $bookingEnd)) {
                        // 'occupied' HANYA untuk booking LUNAS yang sedang berjalan.
                        // Pending = hold pembayaran → tampil 'booked'.
                        if ($transaction->status === 'settlement') {
                            \Log::info("🚨 [$logId] CURRENT OCCUPIED - Room in use NOW (settled)");
                            return 'occupied';
                        }
                        \Log::info("📅 [$logId] HELD (pending) - Room booked (unpaid hold)");
                        return 'booked';
                    }

                    // Masih akan datang?
                    if ($now->lessThan($bookingStart)) {
                        \Log::info("📅 [$logId] FUTURE BOOKED - Room booked for future");
                        return 'booked';
                    }
                }

                return 'available';
            }

            // ✅ SCENARIO 2: User SUDAH pilih waktu
            $userTime = Carbon::createFromFormat(
                'Y-m-d H:i',
                $selectedDate . ' ' . $selectedTime,
                'Asia/Jakarta'
            );
            $userEndTime = $userTime->copy()->addHours($durationHours);

            \Log::info("🔍 [$logId] Checking user time: {$userTime->format('Y-m-d H:i:s')}");

            foreach ($blockingTransactions as $transaction) {
                if (empty($transaction->start_time) || empty($transaction->booking_date)) {
                    \Log::warning("⚠️ [$logId] Skip transaksi rusak", ['txn_id' => $transaction->id]);
                    continue;
                }

                $bookingDate = $this->ensureDateFormat($transaction->booking_date);

                $bookingStart = Carbon::createFromFormat(
                    'Y-m-d H:i:s',
                    $bookingDate . ' ' . $transaction->start_time,
                    'Asia/Jakarta'
                );

                $bookingEnd = $this->calculateEndTime($transaction, 'Asia/Jakarta', $logId);

                $hasOverlap = $this->hasTimeOverlap(
                    $userTime,
                    $userEndTime,
                    $bookingStart,
                    $bookingEnd,
                    $logId
                );

                if ($hasOverlap) {
                    // 'occupied' HANYA untuk booking LUNAS yang sedang berjalan sekarang.
                    // Pending (hold) & booking masa depan → 'booked'.
                    if ($transaction->status === 'settlement' && $now->between($bookingStart, $bookingEnd)) {
                        \Log::info("🚨 [$logId] OCCUPIED - Overlap with CURRENT settled booking");
                        return 'occupied';
                    }
                    \Log::info("📅 [$logId] BOOKED - Overlap (pending hold / future)");
                    return 'booked';
                }
            }

            \Log::info("✅ [$logId] AVAILABLE - No overlaps");
            return 'available';

        } catch (\Exception $e) {
            \Log::error("❌ [$logId] Exception", ['error' => $e->getMessage()]);
            return 'available';
        }
    }

    /**
     * ✅ HELPER: Ensure date is in correct format
     */
    private function ensureDateFormat($date)
    {
        if ($date instanceof Carbon) {
            return $date->format('Y-m-d');
        }

        if (is_string($date)) {
            // Coba parse berbagai format
            try {
                return Carbon::parse($date)->format('Y-m-d');
            } catch (\Exception $e) {
                return $date; // Return as-is
            }
        }

        return $date;
    }

    // Function lainnya tetap sama
    private function calculateEndTime($transaction, $timezone = 'Asia/Jakarta', $logId = null)
    {
        try {
            // ✅ LOG AWAL
            \Log::info("🕐 [$logId] CALCULATE END TIME START", [
                'transaction_id'         => $transaction->id,
                'raw_booking_date'       => $transaction->booking_date,
                'raw_start_time'         => $transaction->start_time,
                'is_booking_date_carbon' => $transaction->booking_date instanceof Carbon ? 'YES' : 'NO',
                'paket'                  => $transaction->paket,
                'jam'                    => $transaction->jam,
                'hari'                   => $transaction->hari,
                'minggu'                 => $transaction->minggu,
                'bulan'                  => $transaction->bulan,
                'tahun'                  => $transaction->tahun,
            ]);

            $bookingDate = $transaction->booking_date instanceof Carbon
                ? $transaction->booking_date->format('Y-m-d')
                : $transaction->booking_date;

            // ✅ DEBUG PARSING
            $datetimeString = $bookingDate . ' ' . $transaction->start_time;
            \Log::info("   [$logId] Parsing datetime", [
                'datetime_string'        => $datetimeString,
                'timezone'               => $timezone,
                'booking_date_formatted' => $bookingDate,
            ]);

            $start = Carbon::createFromFormat(
                'Y-m-d H:i:s',
                $datetimeString,
                $timezone
            );

            \Log::info("   [$logId] Start parsed", [
                'start_carbon' => $start->format('Y-m-d H:i:s'),
                'timezone'     => $start->timezoneName,
            ]);

            // ✅ HITUNG END via Trait (satu sumber logika dengan guard di TransactionController)
            $end = $this->calcBookingEnd($transaction->paket, [
                'jam'    => $transaction->jam,
                'hari'   => $transaction->hari,
                'minggu' => $transaction->minggu,
                'bulan'  => $transaction->bulan,
                'tahun'  => $transaction->tahun,
            ], $start);

            // ✅ FINAL RESULT
            \Log::info("✅ [$logId] CALCULATE END TIME RESULT", [
                'transaction_id'  => $transaction->id,
                'paket'           => $transaction->paket,
                'start'           => $start->format('Y-m-d H:i:s'),
                'end'             => $end->format('Y-m-d H:i:s'),
                'duration_hours'  => $start->diffInHours($end),
                'duration_days'   => $start->diffInDays($end),
                'timezone_used'   => $timezone,
            ]);

            return $end;

        } catch (\Exception $e) {
            \Log::error("❌ [$logId] Error in calculateEndTime", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e; // Re-throw untuk debugging
        }
    }

        private function hasTimeOverlap($start1, $end1, $start2, $end2, $logId = null)
    {
        // ✅ DEBUG DETAILED
        if ($logId) {
            \Log::info("🔄 [$logId] OVERLAP CHECK DETAILED", [
                'range1_user' => [
                    'start' => $start1->format('Y-m-d H:i:s'),
                    'end' => $end1->format('Y-m-d H:i:s'),
                    'duration' => $start1->diffInMinutes($end1) . ' minutes',
                ],
                'range2_existing' => [
                    'start' => $start2->format('Y-m-d H:i:s'),
                    'end' => $end2->format('Y-m-d H:i:s'),
                    'duration' => $start2->diffInMinutes($end2) . ' minutes',
                ],
                'comparisons' => [
                    'start1_vs_end2' => [
                        'values' => $start1->format('H:i:s') . ' < ' . $end2->format('H:i:s'),
                        'result' => $start1->lessThan($end2),
                        'message' => $start1->lessThan($end2)
                            ? "User start is BEFORE existing end"
                            : "User start is AFTER existing end",
                    ],
                    'end1_vs_start2' => [
                        'values' => $end1->format('H:i:s') . ' > ' . $start2->format('H:i:s'),
                        'result' => $end1->greaterThan($start2),
                        'message' => $end1->greaterThan($start2)
                            ? "User end is AFTER existing start"
                            : "User end is BEFORE existing start",
                    ],
                ],
            ]);
        }

        // ✅ OVERLAP LOGIC via Trait (satu sumber logika)
        $overlap = $this->bookingsOverlap($start1, $end1, $start2, $end2);

        if ($logId) {
            \Log::info("🎯 [$logId] OVERLAP RESULT", [
                'has_overlap' => $overlap ? '❌ YES' : '✅ NO',
                'explanation' => $overlap
                    ? "CONFLICT: User booking overlaps with existing booking"
                    : "SAFE: User booking does not overlap",
                'boundary_note' => "Note: If user starts exactly at existing end time, NO overlap.",
            ]);
        }

        return $overlap;
    }

        /**
         * Get available rooms by location_id and room_type
         *
         * @param Request $request
         * @return JsonResponse
         *
         * Route: GET /api/rooms?location_id={location_id}&room_type={room_type}
         * Example: /api/rooms?location_id=1&room_type=Private Office
         */
           public function getRooms(Request $request): JsonResponse
    {
        try {
            // ✅ Extract all parameters
            $locationId = $request->query('location_id');
            $roomTypeName = $request->query('room_type');
            $bookingDate = $request->query('booking_date');
            $startTime = $request->query('start_time');
            $durationHours = $request->query('duration_hours', 1); // ✅ NEW: Default 1 jam

            // ✅ Enhanced logging with all parameters
            \Log::info('🔍 [GET ROOMS API] Request received', [
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'parameters' => [
                    'location_id' => $locationId,
                    'room_type' => $roomTypeName,
                    'booking_date' => $bookingDate,
                    'start_time' => $startTime,
                    'duration_hours' => $durationHours, // ✅ LOG duration
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // ✅ Validate required parameters
            if (!$locationId || !$roomTypeName) {
                \Log::warning('⚠️ [GET ROOMS API] Missing required parameters', [
                    'location_id' => $locationId,
                    'room_type' => $roomTypeName,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Location ID and Room Type are required',
                    'errors' => [
                        'location_id' => !$locationId ? ['The location_id field is required'] : [],
                        'room_type' => !$roomTypeName ? ['The room_type field is required'] : []
                    ]
                ], 400);
            }

            // ✅ Validate location exists & is active
            $locationExists = Location::withoutGlobalScopes()
                ->where('id', $locationId)
                ->where('is_active', true)
                ->exists();
            if (!$locationExists) {
                \Log::warning('⚠️ [GET ROOMS API] Location not found', [
                    'location_id' => $locationId,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Location not found',
                    'errors' => ['location_id' => ['The selected location is invalid']]
                ], 404);
            }

            // ✅ Get room_type_id from room_types table
            $roomType = RoomType::where('name', $roomTypeName)->first();
            if (!$roomType) {
                \Log::warning('⚠️ [GET ROOMS API] Room type not found', [
                    'room_type' => $roomTypeName,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Room type not found',
                    'errors' => ['room_type' => ['The selected room type is invalid']]
                ], 404);
            }

            \Log::info('✅ [GET ROOMS API] Validation passed', [
                'location_id' => $locationId,
                'room_type_id' => $roomType->id,
                'room_type_name' => $roomType->name,
            ]);

            // ✅ Query rooms with optimized eager loading
            $rooms = Room::select(
                    'id',
                    'location_id',
                    'room_type_id',
                    'room_number',
                    'capacity',
                    'size_m2',
                    'status',
                    'floor',
                    'created_at',
                    'updated_at'
                )
                ->where('location_id', $locationId)
                ->where(function($query) use ($roomType) {
                    // Rooms with explicit room_type_id
                    $query->where('room_type_id', $roomType->id);

                    // OR multi-purpose rooms that have service prices for this room type
                    $query->orWhere(function($q) use ($roomType) {
                        $q->whereNull('room_type_id')
                          ->whereHas('servicePrices', function($subQuery) use ($roomType) {
                              $subQuery->where('room_type_id', $roomType->id);
                          });
                    });
                })
                ->with([
                    'location:id,name,city_id,address',
                    'location.city:id,name',
                    'roomType:id,name',
                    'servicePrices' => function($query) use ($roomType) {
                        $query->where('room_type_id', $roomType->id)
                              ->select('id', 'room_id', 'room_type_id', 'service_category_id', 'base_price', 'duration_type');
                    }
                ])
                ->orderBy('floor', 'asc')
                ->orderBy('room_number', 'asc')
                ->get();

            \Log::info('📊 [GET ROOMS API] Rooms query completed', [
                'total_rooms_found' => $rooms->count(),
            ]);

            // ✅ Map rooms with accurate status computation
            $processedRooms = $rooms->map(function ($room, $index) use ($roomType, $bookingDate, $startTime, $durationHours) {
                \Log::info("🔄 [GET ROOMS API] Processing room #{$index}", [
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                ]);

                // Determine display room type
                $displayRoomType = $room->room_type_id
                    ? ($room->roomType->name ?? null)
                    : $roomType->name;

                // ✅ CRITICAL FIX: Pass duration_hours to computeRoomStatus
                $status = $this->computeRoomStatus(
                    $room->id,
                    $bookingDate,
                    $startTime,
                    $durationHours // ← ADDED: Duration parameter
                );

                \Log::info("   ✓ Room status computed", [
                    'room_id' => $room->id,
                    'computed_status' => $status,
                    'original_status' => $room->status,
                    'booking_date' => $bookingDate,
                    'start_time' => $startTime,
                    'duration_hours' => $durationHours,
                ]);

                // Check if room has service prices
                $hasServicePrice = $room->servicePrices->isNotEmpty();

                // ✅ Return standardized room data
                return [
                    'id' => $room->id,
                    'room_number' => $room->room_number,
                    'capacity' => $room->capacity,
                    'size_m2' => $room->size_m2,
                    'floor' => $room->floor,
                    'status' => $status, // ✅ Computed status (not from DB)
                    'room_type' => $displayRoomType,
                    'is_multi_purpose' => is_null($room->room_type_id),
                    'is_selectable' => $status === 'available', // ✅ Only available rooms are selectable
                    'location' => [
                        'id' => $room->location->id ?? null,
                        'name' => $room->location->name ?? null,
                        'address' => $room->location->address ?? null,
                    ],
                    'city' => $room->location->city->name ?? null,
                    'display_name' => "Ruang {$room->room_number} - Lantai {$room->floor} ({$room->capacity} orang, {$room->size_m2}m²)",
                    'has_service_price' => $hasServicePrice,
                    'service_prices_count' => $room->servicePrices->count(),
                    'created_at' => $room->created_at ? $room->created_at->format('Y-m-d H:i:s') : null,
                    'updated_at' => $room->updated_at ? $room->updated_at->format('Y-m-d H:i:s') : null,
                ];
            });

            // ✅ Count rooms by status for analytics
            $statusCounts = $processedRooms->countBy('status');

            \Log::info('✅ [GET ROOMS API] Rooms processed successfully', [
                'total_rooms' => $processedRooms->count(),
                'available_rooms' => $statusCounts['available'] ?? 0,
                'booked_rooms' => $statusCounts['booked'] ?? 0,
                'occupied_rooms' => $statusCounts['occupied'] ?? 0,
                'filters_applied' => [
                    'location_id' => $locationId,
                    'room_type' => $roomTypeName,
                    'booking_date' => $bookingDate,
                    'start_time' => $startTime,
                    'duration_hours' => $durationHours,
                ]
            ]);

            // ✅ Return successful response
            return response()->json([
                'success' => true,
                'data' => $processedRooms,
                'count' => $processedRooms->count(),
                'status_breakdown' => [
                    'available' => $statusCounts['available'] ?? 0,
                    'booked' => $statusCounts['booked'] ?? 0,
                    'occupied' => $statusCounts['occupied'] ?? 0,
                ],
                'filters_applied' => [
                    'location_id' => (int) $locationId,
                    'room_type_id' => $roomType->id,
                    'room_type_name' => $roomTypeName,
                    'booking_date' => $bookingDate,
                    'start_time' => $startTime,
                    'duration_hours' => (int) $durationHours,
                ],
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ], 200);

        } catch (\Exception $e) {
            \Log::error('❌ [GET ROOMS API] Exception occurred', [
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'location_id' => $request->query('location_id'),
                'room_type' => $request->query('room_type'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch rooms',
                'error' => config('app.debug') ? [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ] : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get room details by ID (for pricing calculation)
     *
     * @param int $id
     * @return JsonResponse
     *
     * Route: GET /api/rooms/{id}
     * Example: /api/rooms/1
     */
        public function getRoomDetails(int $id, Request $request): JsonResponse
    {
        try {
            // ✅ TAMBAH: Ambil room_type dari query parameter
            $roomTypeName = $request->query('room_type');

            $room = Room::with([
                    'location:id,name,address,city_id',
                    'location.city:id,name',
                    'roomType:id,name',
                    // ✅ TAMBAH: Load servicePrices dengan filter room_type
                    'servicePrices' => function($query) use ($roomTypeName) {
                        if ($roomTypeName) {
                            $roomType = RoomType::where('name', $roomTypeName)->first();
                            if ($roomType) {
                                $query->where('room_type_id', $roomType->id);
                            }
                        }
                    }
                ])
                ->select(
                    'id',
                    'location_id',
                    'room_type_id',
                    'room_number',
                    'capacity',
                    'size_m2',
                    'floor',
                    'created_at'
                )
                ->where('id', $id)
                ->first();

            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room not found',
                    'errors' => ['room_id' => ['The selected room is invalid']]
                ], 404);
            }

            // ✅ VALIDASI: Cek apakah ruangan valid untuk room_type yang dipilih
            $isValidForRoomType = true;
            $validationMessage = null;

            if ($roomTypeName) {
                $roomType = RoomType::where('name', $roomTypeName)->first();

                if ($roomType) {
                    // Case 1: Ruangan punya room_type_id spesifik - harus match
                    if ($room->room_type_id && $room->room_type_id !== $roomType->id) {
                        $isValidForRoomType = false;
                        $validationMessage = "Ruangan ini khusus untuk {$room->roomType->name}, tidak untuk {$roomTypeName}";
                    }
                    // Case 2: Ruangan multi-purpose - harus punya service_prices untuk room_type ini
                    elseif (is_null($room->room_type_id)) {
                        $hasServicePrice = $room->servicePrices->isNotEmpty();
                        if (!$hasServicePrice) {
                            $isValidForRoomType = false;
                            $validationMessage = "Ruangan multi-purpose ini tidak mendukung layanan {$roomTypeName}";
                        }
                    }
                }
            }

            // Build detailed room info
            $roomDetails = [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'capacity' => $room->capacity,
                'size_m2' => $room->size_m2,
                'floor' => $room->floor,
                'room_type' => $room->roomType->name ?? $roomTypeName,
                'room_type_id' => $room->room_type_id,
                'is_multi_purpose' => is_null($room->room_type_id),
                'is_valid_for_selected_type' => $isValidForRoomType,
                'validation_message' => $validationMessage,
                'has_service_price' => $room->servicePrices->isNotEmpty(),
                'location' => [
                    'id' => $room->location->id,
                    'name' => $room->location->name,
                    'address' => $room->location->address,
                    'city_id' => $room->location->city_id,
                    'city_name' => $room->location->city->name ?? null
                ],
                'display_name' => "Ruang {$room->room_number} - Lantai {$room->floor}",
                'full_description' => "Ruang {$room->room_number}, Lantai {$room->floor} - Kapasitas {$room->capacity} orang - Ukuran {$room->size_m2}m²"
            ];

            Log::info('Room details fetched successfully', [
                'room_id' => $id,
                'room_type' => $roomTypeName,
                'is_valid' => $isValidForRoomType
            ]);

            // ✅ RETURN: Beri error jika ruangan tidak valid untuk tipe yang dipilih
            if (!$isValidForRoomType) {
                return response()->json([
                    'success' => false,
                    'message' => $validationMessage ?? 'Ruangan tidak tersedia untuk tipe yang dipilih',
                    'errors' => ['room_type' => [$validationMessage ?? 'Invalid room type']]
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data' => $roomDetails
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching room details: ' . $e->getMessage(), [
                'room_id' => $id,
                'room_type' => $request->query('room_type'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch room details',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    /**
     * Get all room types
     *
     * @return JsonResponse
     *
     * Route: GET /api/room-types
     * Example: /api/room-types
     */
    public function getRoomTypes(Request $request): JsonResponse
    {
        try {
            $locationId = $request->query('location_id');

            $allRoomTypes = RoomType::select('id', 'name', 'created_at')
                ->orderBy('name', 'asc')
                ->get();

            if ($locationId) {
                $locationPivot = DB::table('location_room_type')
                    ->where('location_id', $locationId)
                    ->get()
                    ->keyBy('room_type_id');

                $data = $allRoomTypes->map(function ($rt) use ($locationPivot) {
                    $pivot = $locationPivot->get($rt->id);
                    $isAvailable = $pivot ? (bool) $pivot->is_active : true;
                    $reason = $pivot ? $pivot->reason : null;

                    return [
                        'id'           => $rt->id,
                        'name'         => $rt->name,
                        'is_available' => $isAvailable,
                        'reason'       => $reason,
                        'created_at'   => $rt->created_at,
                    ];
                });
            } else {
                $data = $allRoomTypes->map(function ($rt) {
                    return [
                        'id'           => $rt->id,
                        'name'         => $rt->name,
                        'is_available' => true,
                        'reason'       => null,
                        'created_at'   => $rt->created_at,
                    ];
                });
            }

            Log::info('Room types fetched successfully', [
                'count' => $data->count(),
                'location_id' => $locationId
            ]);

            return response()->json([
                'success' => true,
                'data' => $data,
                'count' => $data->count()
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching room types: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch room types',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Clear cache for specific resources
     * (Admin only - add auth middleware)
     *
     * @param Request $request
     * @return JsonResponse
     *
     * Route: POST /api/cache/clear
     */
    public function clearCache(Request $request): JsonResponse
    {
        try {
            $type = $request->input('type', 'all');

            switch ($type) {
                case 'cities':
                    Cache::forget('cities_list');
                    break;

                case 'locations':
                    // Clear all location caches
                    $cities = City::pluck('id');
                    foreach ($cities as $cityId) {
                        Cache::forget("locations_city_{$cityId}");
                    }
                    break;

                case 'rooms':
                    // Clear all room caches
                    Cache::flush(); // Or implement more specific cache keys
                    break;

                case 'room_types':
                    Cache::forget('room_types_list');
                    break;

                case 'all':
                default:
                    Cache::flush();
                    break;
            }

            Log::info('Cache cleared successfully', ['type' => $type]);

            return response()->json([
                'success' => true,
                'message' => 'Cache cleared successfully',
                'type' => $type
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error clearing cache: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to clear cache',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

     // ✅ Ambil data service_prices berdasarkan room_id
    public function getServicePriceByRoom($roomId)
    {
        $servicePrice = ServicePrice::with(['room', 'roomType'])
            ->where('room_id', $roomId)
            ->first();

        if (!$servicePrice) {
            return response()->json(['message' => 'Data not found'], 404);
        }

        return response()->json([
            'id' => $servicePrice->id,
            'room_id' => $servicePrice->room_id,
            'room_type_id' => $servicePrice->room_type_id,
            'room_type' => $servicePrice->roomType->name ?? null,
            'duration_type' => $servicePrice->duration_type,
            'base_price' => $servicePrice->base_price,
            'coffee_break_option' => $servicePrice->coffee_break_option,
            'coffee_break_price' => $servicePrice->coffee_break_price,
            'deposit' => $servicePrice->deposit,
            'created_at' => $servicePrice->created_at,
            'updated_at' => $servicePrice->updated_at,
        ]);
    }

        public function checkPromo(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'promo_code'  => 'required|string',
                'location_id' => 'required|integer',
                'room_type'   => 'required|string',
                'subtotal'    => 'required|numeric'
            ]);

            $promoCode  = $request->promo_code;
            $locationId = (string) $request->location_id;
            $roomType   = $request->room_type;
            $subtotal   = (float) $request->subtotal;

            $user   = auth()->user();
            $userId = $user?->id;

            $promoService = app(\App\Services\PromoService::class);

            $result = $promoService->validate($promoCode, $userId, $subtotal, $locationId, $roomType);

            if (!$result['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 400);
            }

            $promo          = $result['promo'];
            $discountAmount = $result['discount_amount'];

            return response()->json([
                'success' => true,
                'message' => 'Promo berhasil digunakan!',
                'data'    => [
                    'promo_code'     => $promo->code,
                    'promo_name'     => $promo->name,
                    'discount_type'  => $promo->discount_type,
                    'discount_value' => $promo->discount_amount,
                    'discount_amount'=> $discountAmount,
                    'min_transaction'=> $promo->min_transaction,
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid.',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error checking promo: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengecek promo.',
                'error'   => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Ambil foto Room Card (customer) dari tabel service_photos.
     *
     * Dipanggil oleh bookingform (loadRoomCardPhotos) saat user memilih
     * lokasi cabang + tipe ruangan (+ ruangan spesifik bila ada).
     *
     * Query string:
     *  - location_id (required) : id cabang
     *  - room_type   (required) : NAMA tipe ruangan, mis. "Private Office"
     *  - room_id     (optional) : id ruangan spesifik
     *
     * Response: { success: true, data: ["<url>", ...] }
     * Bila tidak ada foto, data = [] agar frontend memakai gambar default.
     *
     * Route: GET /room-photos
     */
    public function getServicePhotos(Request $request): JsonResponse
    {
        try {
            $locationId   = $request->query('location_id');
            $roomTypeName = $request->query('room_type');
            $roomId       = $request->query('room_id');

            // Lokasi & tipe wajib. Bila kurang → kembalikan kosong (bukan error)
            // supaya roomcard cukup menampilkan gambar default.
            if (!$locationId || !$roomTypeName) {
                return response()->json(['success' => true, 'data' => []], 200);
            }

            // Konversi nama tipe ruangan → id (frontend mengirim nama).
            $roomTypeId = RoomType::where('name', $roomTypeName)->value('id');

            if (!$roomTypeId) {
                return response()->json(['success' => true, 'data' => []], 200);
            }

            $baseQuery = function () use ($locationId, $roomTypeId) {
                return ServicePhoto::where('location_id', $locationId)
                    ->where('room_type_id', $roomTypeId)
                    ->orderBy('is_primary', 'desc')
                    ->orderBy('created_at', 'asc');
            };

            $photos = collect();

            // 1) Ruangan spesifik dipilih → utamakan fotonya.
            if ($roomId) {
                $photos = $baseQuery()->where('room_id', $roomId)->get();
            }

            // 2) Fallback: foto level tipe+lokasi (tanpa room spesifik).
            if ($photos->isEmpty()) {
                $photos = $baseQuery()->whereNull('room_id')->get();
            }

            // 3) Fallback terakhir: foto apa pun untuk tipe+lokasi ini.
            if ($photos->isEmpty()) {
                $photos = $baseQuery()->get();
            }

            // Susun daftar URL sebagai path ROOT-RELATIVE (mis. "/storage/...").
            // Kita sengaja membuang host: Storage::url()/file_url ikut APP_URL yang
            // bisa berbeda dari domain yang sedang dibuka (localhost vs ngrok vs
            // production) sehingga gambar gagal dimuat lintas-origin. Dengan path
            // relatif, browser memuat dari domain aktif — benar di semua environment.
            $urls = $photos->map(function ($photo) {
                $source = null;

                if (!empty($photo->file_path)) {
                    $source = Storage::disk('public')->url($photo->file_path);
                } elseif (!empty($photo->file_url)) {
                    $source = $photo->file_url;
                }

                if (empty($source)) {
                    return null;
                }

                // Ambil hanya bagian path (+ query bila ada), buang skema & host.
                $path = parse_url($source, PHP_URL_PATH);
                if (!$path) {
                    return $source; // fallback: pakai apa adanya
                }

                $query = parse_url($source, PHP_URL_QUERY);
                return $query ? $path . '?' . $query : $path;
            })->filter()->values()->all();

            return response()->json(['success' => true, 'data' => $urls], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching service photos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            // Jangan menjatuhkan halaman: kembalikan kosong agar pakai default.
            return response()->json([
                'success' => false,
                'data'    => [],
                'error'   => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 200);
        }
    }

}
