<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Traits\RoomAvailabilityTrait;
use App\Models\Room;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class RoomStatusController extends Controller
{
    use ScopesByLocation, RoomAvailabilityTrait;

    /**
     * Get ALL rooms dari tabel rooms (bukan transactions)
     */
    public function getUniqueRooms()
    {
        try {
            Log::info('🔄 Fetching ALL rooms from rooms table');

            $roomsQuery = DB::table('rooms')
                ->leftJoin('locations', 'rooms.location_id', '=', 'locations.id')
                ->select(
                    'rooms.id',
                    'rooms.room_number as number',
                    'rooms.room_type_id',
                    'rooms.floor',
                    'rooms.capacity',
                    'rooms.size_m2',
                    'rooms.status as base_status',
                    'rooms.location_id',
                    'locations.name as location_name'
                );

            // ✅ Scope ke lokasi admin yang login (user bypass superadmin / finance = semua lokasi)
            $this->applyLocationScope($roomsQuery, 'rooms.location_id');

            $allRooms = $roomsQuery->orderBy('rooms.room_number')->get();

            Log::info("✅ Found {$allRooms->count()} rooms in database");

            // Debug: Log semua room_type_id yang ditemukan
            $roomTypeCounts = $allRooms->groupBy('room_type_id')->map->count();
            Log::info("📊 Room type distribution: " . json_encode($roomTypeCounts));

            // Map room_type_id ke service type - SUPPORT DUAL / FLEKSIBEL (NULL = Meeting Room & Private Office)
            $mappedRooms = $allRooms->map(function ($room) {
                $service = $this->mapRoomTypeToService($room->room_type_id);
                $roomType = $this->getRoomTypeName($room->room_type_id);
                $supportedServices = $this->getSupportedServices($room->room_type_id);
                $isDual = ($room->room_type_id === null);

                // Debug setiap room
                Log::info("🔍 Room {$room->number}: type_id={$room->room_type_id} → service={$service}, is_dual=" . ($isDual ? 'yes' : 'no') . ", loc=" . ($room->location_name ?? $room->location_id));

                return [
                    'id' => $room->id,
                    'number' => $room->number,
                    'room_type_id' => $room->room_type_id,
                    'service' => $service,
                    'supported_services' => $supportedServices,
                    'is_dual' => $isDual,
                    'room_type' => $roomType,
                    'floor' => $room->floor,
                    'capacity' => $room->capacity,
                    'size_m2' => $room->size_m2,
                    'base_status' => $room->base_status,
                    'location_id' => $room->location_id,
                    'location_name' => $room->location_name ?? ('Cabang #' . $room->location_id),
                ];
            });

            // Debug final service distribution (termasuk dual di meeting-room dan private-office)
            $serviceCounts = [
                'meeting-room' => $mappedRooms->filter(fn($r) => in_array('meeting-room', $r['supported_services']))->count(),
                'private-office' => $mappedRooms->filter(fn($r) => in_array('private-office', $r['supported_services']))->count(),
                'sharing-room' => $mappedRooms->filter(fn($r) => in_array('sharing-room', $r['supported_services']))->count(),
                'dual' => $mappedRooms->filter(fn($r) => $r['is_dual'])->count(),
            ];
            Log::info("🎯 Final service distribution: " . json_encode($serviceCounts));

            return response()->json([
                'success' => true,
                'data' => $mappedRooms,
                'can_bypass' => $this->canBypassLocation(),
                'count' => $mappedRooms->count(),
                'debug' => [
                    'room_type_distribution' => $roomTypeCounts,
                    'service_distribution' => $serviceCounts
                ],
                'message' => "Loaded {$mappedRooms->count()} rooms from database"
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error in getUniqueRooms: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data' => [],
                'message' => 'Error fetching rooms from database: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Map room_type_id ke service type utama
     */
    private function mapRoomTypeToService($roomTypeId)
    {
        $mapping = [
            '1' => 'private-office',   // 1 = Private Office
            '2' => 'meeting-room',     // 2 = Meeting Room
            '6' => 'sharing-room',     // 6 = Sharing Room
        ];

        // NULL = Ruangan fleksibel / dual (Meeting Room & Private Office)
        if ($roomTypeId === null) {
            return 'dual';
        }

        return $mapping[(string)$roomTypeId] ?? 'meeting-room';
    }

    /**
     * Get room type name untuk display
     */
    private function getRoomTypeName($roomTypeId)
    {
        $mapping = [
            '1' => 'Private Office',
            '2' => 'Meeting Room',
            '6' => 'Sharing Room',
        ];

        if ($roomTypeId === null) {
            return 'Private Office & Meeting Room';
        }

        return $mapping[(string)$roomTypeId] ?? 'Meeting Room';
    }

    /**
     * Daftar service yang didukung oleh ruangan (Meeting Room, Private Office, dll.)
     */
    private function getSupportedServices($roomTypeId): array
    {
        if ($roomTypeId === null) {
            return ['meeting-room', 'private-office'];
        }

        $mapping = [
            1 => ['private-office'],
            2 => ['meeting-room'],
            6 => ['sharing-room'],
        ];

        return $mapping[(int)$roomTypeId] ?? ['meeting-room'];
    }

    /**
     * Helper menghitung jendela waktu sewa (start, end, duration_text, period_text)
     */
    private function calculateBookingWindow($t): array
    {
        $tz = 'Asia/Jakarta';
        try {
            $bookingDate = Carbon::parse($t->booking_date, $tz)->toDateString();
        } catch (\Exception $e) {
            $bookingDate = Carbon::now($tz)->toDateString();
        }

        $startTime = !empty($t->start_time) ? $t->start_time : '08:00:00';

        try {
            $start = Carbon::parse($bookingDate . ' ' . $startTime, $tz);
        } catch (\Exception $e) {
            $start = Carbon::now($tz);
        }

        // Tentukan paket durasi
        $paket = !empty($t->paket) ? strtolower(trim($t->paket)) : null;
        $jam = (int) ($t->jam ?? 0);
        $hari = (int) ($t->hari ?? 0);
        $minggu = (int) ($t->minggu ?? 0);
        $bulan = (int) ($t->bulan ?? 0);
        $tahun = (int) ($t->tahun ?? 0);

        if (!$paket) {
            if ($tahun > 0) $paket = 'yearly';
            elseif ($bulan > 0) $paket = 'monthly';
            elseif ($minggu > 0) $paket = 'weekly';
            elseif ($hari > 0) $paket = 'daily';
            elseif ($jam > 0) $paket = 'hourly';
            else $paket = 'hourly';
        }

        // Hitung waktu selesai via RoomAvailabilityTrait
        $durations = [
            'jam'    => $jam,
            'hari'   => $hari,
            'minggu' => $minggu,
            'bulan'  => $bulan,
            'tahun'  => $tahun,
        ];
        $end = $this->calcBookingEnd($paket, $durations, $start);

        // Format teks durasi manusiawi
        $durationParts = [];
        if ($paket === 'yearly' || $tahun > 0) {
            $durationParts[] = ($tahun > 0 ? $tahun : 1) . ' Tahun';
        } elseif ($paket === 'monthly' || $bulan > 0) {
            $durationParts[] = ($bulan > 0 ? $bulan : 1) . ' Bulan';
        } elseif ($paket === 'weekly' || $minggu > 0) {
            $durationParts[] = ($minggu > 0 ? $minggu : 1) . ' Minggu';
        } elseif ($paket === 'daily' || $hari > 0) {
            $durationParts[] = ($hari > 0 ? $hari : 1) . ' Hari';
        } else {
            $durationParts[] = ($jam > 0 ? $jam : 1) . ' Jam';
        }
        $durationText = implode(', ', $durationParts);

        // Format rentang periode
        if ($paket === 'hourly' && $start->isSameDay($end)) {
            $periodText = $start->format('d M Y') . ', ' . $start->format('H:i') . ' - ' . $end->format('H:i');
        } elseif ($paket === 'hourly') {
            $periodText = $start->format('d M Y H:i') . ' s/d ' . $end->format('d M Y H:i');
        } else {
            $periodText = $start->format('d M Y') . ' s/d ' . $end->format('d M Y');
        }

        $now = Carbon::now($tz);
        $isActive = ($now->gte($start) && $now->lte($end));
        $isFuture = $start->gt($now);
        $isToday = $start->isToday();

        return [
            'start'          => $start,
            'end'            => $end,
            'start_formatted'=> $start->format('d M Y H:i'),
            'end_formatted'  => $end->format('d M Y H:i'),
            'duration_text'  => $durationText,
            'period_text'    => $periodText,
            'paket'          => $paket,
            'is_active'      => $isActive,
            'is_future'      => $isFuture,
            'is_today'       => $isToday,
        ];
    }

    /**
     * Get room status real-time dari transactions (mendukung jam, hari, minggu, bulan, tahun)
     */
    public function getRoomStatus($roomId)
    {
        try {
            if (!is_numeric($roomId)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid room ID'
                ], 400);
            }

            $room = Room::find($roomId);
            if (!$room) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Room not found'
                ], 404);
            }

            $this->authorizeLocationId($room->location_id);

            $now = Carbon::now('Asia/Jakarta');

            // 0. MAINTENANCE (override manual) — prioritas tertinggi
            if ($room->status === 'maintenance') {
                return response()->json([
                    'status'             => 'maintenance',
                    'type'               => 'maintenance',
                    'source'             => 'admin_manual',
                    'booking'            => null,
                    'message'            => 'Room is under maintenance',
                    'maintenance_start'  => $room->maintenance_start,
                    'maintenance_end'    => $room->maintenance_end,
                    'maintenance_reason' => $room->maintenance_reason,
                    'duration_text'      => null,
                    'period_text'        => null,
                ]);
            }

            // Ambil semua transaksi yang relevan untuk ruangan ini
            $transactions = Transaction::where('room_id', $roomId)
                ->blockingAvailability($now)
                ->whereNotNull('booking_date')
                ->orderBy('booking_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();

            $activeTxn = null;
            $activeWindow = null;
            $upcomingTxn = null;
            $upcomingWindow = null;

            foreach ($transactions as $txn) {
                $window = $this->calculateBookingWindow($txn);
                if ($window['is_active']) {
                    $activeTxn = $txn;
                    $activeWindow = $window;
                    break;
                } elseif ($window['is_future'] && !$upcomingTxn) {
                    $upcomingTxn = $txn;
                    $upcomingWindow = $window;
                }
            }

            // 1. Sedang ada sewa aktif (Occupied dari transaksi pelanggan)
            if ($activeTxn && $activeWindow) {
                return response()->json([
                    'status'         => 'occupied',
                    'type'           => 'current',
                    'source'         => 'transaction',
                    'customer_name'  => $activeTxn->nama_lengkap,
                    'customer_phone' => $activeTxn->phone,
                    'order_id'       => $activeTxn->order_id,
                    'paket'          => $activeWindow['paket'],
                    'duration_text'  => $activeWindow['duration_text'],
                    'period_text'    => $activeWindow['period_text'],
                    'payment_status' => trim($activeTxn->status),
                    'until'          => $activeWindow['end']->format('d M Y H:i'),
                    'booking'        => [
                        'id'            => $activeTxn->id,
                        'order_id'      => $activeTxn->order_id,
                        'nama_lengkap'  => $activeTxn->nama_lengkap,
                        'phone'         => $activeTxn->phone,
                        'booking_date'  => $activeTxn->booking_date,
                        'start_time'    => $activeTxn->start_time,
                        'status'        => trim($activeTxn->status),
                    ],
                    'message'        => 'Room is currently occupied by active booking',
                ]);
            }

            // 2. Jika tidak ada transaksi aktif, cek status manual di DB
            $baseStatus = $room->status ?: 'available';

            // Jika status manual admin adalah 'occupied', tandai sebagai source manual
            if ($baseStatus === 'occupied') {
                return response()->json([
                    'status'         => 'occupied',
                    'type'           => 'manual',
                    'source'         => 'admin_manual',
                    'customer_name'  => null,
                    'duration_text'  => null,
                    'period_text'    => null,
                    'payment_status' => null,
                    'until'          => null,
                    'booking'        => null,
                    'message'        => 'Diset manual oleh Admin',
                    'upcoming_booking' => $upcomingTxn ? [
                        'customer_name' => $upcomingTxn->nama_lengkap,
                        'starts'        => $upcomingWindow['start_formatted'],
                        'duration_text' => $upcomingWindow['duration_text'],
                        'period_text'   => $upcomingWindow['period_text'],
                    ] : null,
                ]);
            }

            // 3. Jika ruangan belum occupied dan ada booking hari ini atau mendatang
            if ($upcomingTxn && $upcomingWindow) {
                $isToday = $upcomingWindow['is_today'];
                return response()->json([
                    'status'         => 'booked',
                    'type'           => $isToday ? 'today' : 'future',
                    'source'         => 'transaction',
                    'customer_name'  => $upcomingTxn->nama_lengkap,
                    'customer_phone' => $upcomingTxn->phone,
                    'order_id'       => $upcomingTxn->order_id,
                    'paket'          => $upcomingWindow['paket'],
                    'duration_text'  => $upcomingWindow['duration_text'],
                    'period_text'    => $upcomingWindow['period_text'],
                    'payment_status' => trim($upcomingTxn->status),
                    'starts'         => $upcomingWindow['start_formatted'],
                    'on_date'        => $upcomingWindow['start']->format('d M Y'),
                    'booking'        => [
                        'id'           => $upcomingTxn->id,
                        'order_id'     => $upcomingTxn->order_id,
                        'nama_lengkap' => $upcomingTxn->nama_lengkap,
                        'phone'        => $upcomingTxn->phone,
                        'booking_date' => $upcomingTxn->booking_date,
                        'start_time'   => $upcomingTxn->start_time,
                        'status'       => trim($upcomingTxn->status),
                    ],
                    'message'        => $isToday ? 'Room is booked for today' : 'Room has future booking',
                ]);
            }

            // 4. Ruangan Available
            return response()->json([
                'status'        => 'available',
                'type'          => 'free',
                'source'        => 'admin_manual',
                'customer_name' => null,
                'duration_text' => null,
                'period_text'   => null,
                'booking'       => null,
                'message'       => 'Room status: available'
            ]);

        } catch (\Exception $e) {
            Log::error("❌ Error in getRoomStatus for room {$roomId}: " . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching room status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update room data (SIMPLIFIED VERSION)
     */
    public function updateRoom(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            Log::info("🔄 Updating room ID: {$id}", $request->all());

            $room = Room::find($id);
            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room not found'
                ], 404);
            }

            $this->authorizeLocationId($room->location_id);

            $validated = $request->validate([
                'room_number' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('rooms', 'room_number')
                        ->where(function ($q) use ($room) {
                            return $q->where('location_id', $room->location_id);
                        })
                        ->ignore($id)
                ],
                'status' => 'sometimes|required|in:available,occupied,maintenance,booked',
                'service' => 'nullable|string',
                'room_type_id' => 'nullable|integer',
                'floor' => 'nullable|integer',
                'capacity' => 'nullable|integer',
                'size_m2' => 'nullable|numeric',
                'location_id' => 'nullable|integer|exists:locations,id',
                'notes' => 'nullable|string'
            ]);

            Log::info("✅ Validated data:", $validated);

            // Update room data
            $updateData = [];

            if (isset($validated['room_number'])) {
                $updateData['room_number'] = $validated['room_number'];
            }

            if (isset($validated['status'])) {
                $updateData['status'] = $validated['status'];
            }

            // Peruntukan layanan / tipe ruangan
            if ($request->has('service')) {
                $updateData['room_type_id'] = $this->mapServiceToRoomTypeId($request->input('service'));
            } elseif ($request->has('room_type_id')) {
                $updateData['room_type_id'] = $request->input('room_type_id');
            }

            if (array_key_exists('floor', $validated)) {
                $updateData['floor'] = $validated['floor'];
            }

            if (array_key_exists('capacity', $validated)) {
                $updateData['capacity'] = $validated['capacity'];
            }

            if (array_key_exists('size_m2', $validated)) {
                $updateData['size_m2'] = $validated['size_m2'];
            }

            // Hanya superadmin / finance yang boleh memindahkan ruangan ke lokasi lain
            if ($this->canBypassLocation() && !empty($validated['location_id'])) {
                $updateData['location_id'] = (int) $validated['location_id'];
            }

            Log::info("📝 Update data to save:", $updateData);

            // Update the room
            $room->update($updateData);

            DB::commit();

            Log::info("✅ Room {$room->room_number} updated successfully");

            $room->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Room updated successfully',
                'data' => [
                    'id'                 => $room->id,
                    'number'             => $room->room_number,
                    'room_type_id'       => $room->room_type_id,
                    'service'            => $this->mapRoomTypeToService($room->room_type_id),
                    'supported_services' => $this->getSupportedServices($room->room_type_id),
                    'is_dual'            => ($room->room_type_id === null),
                    'room_type'          => $this->getRoomTypeName($room->room_type_id),
                    'floor'              => $room->floor,
                    'capacity'           => $room->capacity,
                    'size_m2'            => $room->size_m2,
                    'base_status'        => $room->status,
                    'location_id'        => $room->location_id,
                    'location_name'      => DB::table('locations')->where('id', $room->location_id)->value('name') ?? ('Cabang #' . $room->location_id)
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("❌ Error updating room {$id}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error updating room: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Set maintenance status for room
     */
    public function setMaintenance(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            Log::info("🔄 Setting maintenance for room ID: {$id}", $request->all());

            $room = Room::find($id);
            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room not found'
                ], 404);
            }

            $this->authorizeLocationId($room->location_id);

            // Validasi yang lebih fleksibel
            $validated = $request->validate([
                'status' => 'required|in:maintenance,available',
                'maintenance_start' => 'required_if:status,maintenance|date',
                'maintenance_end' => 'nullable|date|after_or_equal:maintenance_start', // ✅ UBAH: after_or_equal
                'maintenance_reason' => 'required_if:status,maintenance|string|max:500'
            ]);

            Log::info("✅ Validated data for maintenance:", $validated);

            // Prepare update data
            $updateData = ['status' => $validated['status']];

            if ($validated['status'] === 'maintenance') {
                $updateData['maintenance_start'] = $validated['maintenance_start'];
                $updateData['maintenance_end'] = $validated['maintenance_end'] ?? null;
                $updateData['maintenance_reason'] = $validated['maintenance_reason'];
            } else {
                $updateData['maintenance_start'] = null;
                $updateData['maintenance_end'] = null;
                $updateData['maintenance_reason'] = null;
            }

            Log::info("📝 Maintenance update data:", $updateData);

            // Update the room
            $room->update($updateData);

            DB::commit();

            $action = $validated['status'] === 'maintenance' ? 'set to maintenance' : 'released from maintenance';
            Log::info("✅ Room {$room->room_number} {$action}");

            return response()->json([
                'success' => true,
                'message' => "Room {$action} successfully",
                'data' => $room
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Log::error("❌ Validation error in maintenance for room {$id}: " . json_encode($e->errors()));

            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("❌ Error setting maintenance for room {$id}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error setting maintenance: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete room
     */
    public function deleteRoom($id)
    {
        try {
            Log::info("🔄 Deleting room ID: {$id}");

            $room = Room::find($id);
            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room not found'
                ], 404);
            }

            $this->authorizeLocationId($room->location_id);

            // Check if room has active or future bookings
            $now = Carbon::now('Asia/Jakarta');
            $transactions = Transaction::where('room_id', $id)
                ->blockingAvailability($now)
                ->whereNotNull('booking_date')
                ->get();

            $hasActiveOrFuture = false;
            foreach ($transactions as $txn) {
                $window = $this->calculateBookingWindow($txn);
                if ($window['is_active'] || $window['is_future']) {
                    $hasActiveOrFuture = true;
                    break;
                }
            }

            if ($hasActiveOrFuture) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete room with active or future bookings'
                ], 400);
            }

            $roomNumber = $room->room_number;
            $room->delete();

            Log::info("✅ Room {$roomNumber} deleted successfully");

            return response()->json([
                'success' => true,
                'message' => 'Room deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error("❌ Error deleting room {$id}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error deleting room: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create new room
     */
    public function createRoom(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info("🔄 Creating new room", $request->all());

            // ✅ Tentukan lokasi room:
            // - Admin biasa : dipaksa ke lokasi miliknya (abaikan input request).
            // - Superadmin / Finance: wajib memilih location_id via request.
            if ($this->canBypassLocation()) {
                if (empty($request->location_id)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'location_id wajib dipilih.'
                    ], 422);
                }
                $locationId = (int) $request->location_id;
            } else {
                $locationId = optional(auth()->user())->location_id;
                if (empty($locationId)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun Anda belum terhubung ke lokasi mana pun.'
                    ], 403);
                }
            }

            $validated = $request->validate([
                'room_number' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('rooms', 'room_number')->where(function ($q) use ($locationId) {
                        return $q->where('location_id', $locationId);
                    })
                ],
                'status' => 'required|in:available,occupied,maintenance,booked',
                'service' => 'required|string',
                'room_type_id' => 'nullable|integer',
                'floor' => 'nullable|integer',
                'capacity' => 'nullable|integer',
                'size_m2' => 'nullable|numeric',
                'location_id' => 'nullable|integer|exists:locations,id',
                'notes' => 'nullable|string'
            ]);

            Log::info("✅ Validated data for create:", $validated + ['resolved_location_id' => $locationId]);

            // Map service to room_type_id
            $roomTypeId = $this->mapServiceToRoomTypeId($validated['service']);

            $roomData = [
                'room_number' => $validated['room_number'],
                'status' => $validated['status'],
                'room_type_id' => $roomTypeId,
                'floor' => $validated['floor'] ?? null,
                'capacity' => $validated['capacity'] ?? null,
                'size_m2' => $validated['size_m2'] ?? null,
                'location_id' => $locationId,
            ];

            $room = Room::create($roomData);

            DB::commit();

            Log::info("✅ Room {$room->room_number} created successfully");

            return response()->json([
                'success' => true,
                'message' => 'Room created successfully',
                'data' => [
                    'id'                 => $room->id,
                    'number'             => $room->room_number,
                    'room_type_id'       => $room->room_type_id,
                    'service'            => $this->mapRoomTypeToService($room->room_type_id),
                    'supported_services' => $this->getSupportedServices($room->room_type_id),
                    'is_dual'            => ($room->room_type_id === null),
                    'room_type'          => $this->getRoomTypeName($room->room_type_id),
                    'floor'              => $room->floor,
                    'capacity'           => $room->capacity,
                    'size_m2'            => $room->size_m2,
                    'base_status'        => $room->status,
                    'location_id'        => $room->location_id,
                    'location_name'      => DB::table('locations')->where('id', $room->location_id)->value('name') ?? ('Cabang #' . $room->location_id)
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Log::error("❌ Validation error creating room: " . json_encode($e->errors()));

            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("❌ Error creating room: " . $e->getMessage());
            Log::error("❌ Stack trace: " . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Error creating room: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get service statuses (Coworking Space, Event Space, Meeting Room, Private Office, Sharing Room)
     * returning real-time metrics, scheduled orders queue, and location operational states.
     */
    public function getServiceStatuses(Request $request)
    {
        try {
            $user = auth()->user();
            $locationId = $request->query('location_id');

            if ($locationId && $this->canBypassLocation()) {
                // super admin or bypass allowed
            } elseif ($user && $user->location_id) {
                $locationId = $user->location_id;
            }

            if (!$locationId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan pilih lokasi cabang terlebih dahulu.',
                    'data' => []
                ], 422);
            }

            $location = DB::table('locations')->where('id', $locationId)->first();
            if (!$location) {
                return response()->json(['success' => false, 'message' => 'Location not found'], 404);
            }

            $rtIds = $this->resolveServiceRoomTypeIds();

            $allServices = [
                [
                    'id'           => 'meeting-room',
                    'room_type_id' => $rtIds['meeting-room'],
                    'name'         => 'Meeting Room',
                    'slug'         => 'meeting-room',
                    'icon'         => '🏢',
                    'is_communal'  => false,
                    'type_names'   => ['Meeting Room'],
                ],
                [
                    'id'           => 'private-office',
                    'room_type_id' => $rtIds['private-office'],
                    'name'         => 'Private Office',
                    'slug'         => 'private-office',
                    'icon'         => '🚪',
                    'is_communal'  => false,
                    'type_names'   => ['Private Office'],
                ],
                [
                    'id'           => 'sharing-room',
                    'room_type_id' => $rtIds['sharing-room'],
                    'name'         => 'Sharing Room',
                    'slug'         => 'sharing-room',
                    'icon'         => '👥',
                    'is_communal'  => false,
                    'type_names'   => ['Sharing Room'],
                ],
                [
                    'id'           => 'coworking-space',
                    'room_type_id' => $rtIds['coworking-space'],
                    'name'         => 'Coworking Space',
                    'slug'         => 'coworking-space',
                    'icon'         => '💻',
                    'is_communal'  => true,
                    'type_names'   => ['Coworking Space'],
                ],
                [
                    'id'           => 'event-space',
                    'room_type_id' => $rtIds['event-space'],
                    'name'         => 'Event Space',
                    'slug'         => 'event-space',
                    'icon'         => '🎉',
                    'is_communal'  => true,
                    'type_names'   => ['Event Space'],
                ],
            ];

            $now = Carbon::now('Asia/Jakarta');
            $statuses = [];

            foreach ($allServices as $svc) {
                $pivot = DB::table('location_room_type')
                    ->where('location_id', $locationId)
                    ->where('room_type_id', $svc['room_type_id'])
                    ->first();

                if (!$pivot) {
                    DB::table('location_room_type')->insert([
                        'location_id'  => $locationId,
                        'room_type_id' => $svc['room_type_id'],
                        'is_active'    => true,
                        'reason'       => null,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                    $isActive = true;
                    $reason = null;
                    $updatedAt = now()->format('d M Y H:i');
                } else {
                    $isActive = (bool) $pivot->is_active;
                    $reason = $pivot->reason;
                    $updatedAt = $pivot->updated_at ? \Carbon\Carbon::parse($pivot->updated_at)->format('d M Y H:i') : '-';
                }

                // Hitung paket harga jika layanan komunal
                $activePackagesCount = 0;
                $packageNames = [];

                if ($svc['is_communal']) {
                    $servicePriceRoomTypeId = $svc['room_type_id'];

                    $packages = DB::table('service_prices')
                        ->where('room_type_id', $servicePriceRoomTypeId)
                        ->where(function($q) use ($locationId) {
                            $q->where('location_id', $locationId)
                              ->orWhereNull('location_id');
                        })
                        ->where('request_status', 'active')
                        ->whereNull('deleted_at')
                        ->get(['id', 'duration_type', 'duration', 'base_price', 'service_category_id']);

                    $activePackagesCount = $packages->count();

                    $packageNames = $packages->map(function($pkg) use ($svc) {
                        if ($svc['slug'] === 'coworking-space') {
                            if ($pkg->duration_type === 'hour') {
                                if ($pkg->duration == 1) return 'Per Jam';
                                $prefix = ($pkg->service_category_id == 8) ? 'Student Pass' : 'Daily Pass';
                                return "{$prefix} {$pkg->duration} Jam";
                            } elseif ($pkg->duration_type === 'month') {
                                return 'Membership Bulanan';
                            }
                        } elseif ($svc['slug'] === 'event-space') {
                            if ($pkg->duration_type === 'hour') {
                                return "Sewa {$pkg->duration} Jam";
                            } elseif ($pkg->duration_type === 'day') {
                                return 'Sewa Harian';
                            } elseif ($pkg->duration_type === 'week') {
                                return 'Sewa Mingguan';
                            } elseif ($pkg->duration_type === 'month') {
                                return 'Sewa Bulanan';
                            }
                        }
                        return "{$pkg->duration} {$pkg->duration_type}";
                    })->unique()->values()->all();
                }

                // Ambil transaksi aktif & mendatang untuk layanan ini di lokasi cabang terkait
                $transactions = Transaction::with('room')
                    ->where('location_id', $locationId)
                    ->where(function($q) use ($svc) {
                        // Prioritas 1: Jika transaksi memiliki room_type eksplisit, harus cocok dengan nama layanan
                        $q->whereIn('room_type', $svc['type_names'])
                          // Prioritas 2 (Fallback legacy): Hanya jika room_type kosong/null atau angka ruangan legacy
                          ->orWhere(function($sub) use ($svc) {
                              $sub->where(function($legacy) {
                                  $legacy->whereNull('room_type')
                                         ->orWhere('room_type', '')
                                         ->orWhereRaw('room_type REGEXP "^[0-9]+$"');
                              })
                              ->whereHas('room', function($rq) use ($svc) {
                                  if ($svc['room_type_id'] == 2) {
                                      $rq->where('room_type_id', 2)->orWhereNull('room_type_id');
                                  } else {
                                      $rq->where('room_type_id', $svc['room_type_id']);
                                  }
                              });
                          });
                    })
                    ->blockingAvailability($now)
                    ->whereNotNull('booking_date')
                    ->orderBy('booking_date', 'asc')
                    ->orderBy('start_time', 'asc')
                    ->get();

                $orders = [];
                $activeNowCount = 0;
                $todayBookingsCount = 0;
                $upcomingBookingsCount = 0;

                foreach ($transactions as $txn) {
                    $window = $this->calculateBookingWindow($txn);

                    // Hanya ambil yang sedang aktif sekarang atau di masa mendatang
                    if (!$window['is_active'] && !$window['is_future']) {
                        continue;
                    }

                    if ($window['is_active']) {
                        $activeNowCount++;
                    }

                    if ($window['is_today']) {
                        $todayBookingsCount++;
                    } elseif ($window['is_future']) {
                        $upcomingBookingsCount++;
                    }

                    $roomNumber = optional($txn->room)->room_number;
                    if (!$roomNumber && !empty($txn->room_id)) {
                        $roomNumber = (string) $txn->room_id;
                    }

                    $orders[] = [
                        'id'             => $txn->id,
                        'order_id'       => $txn->order_id,
                        'customer_name'  => $txn->nama_lengkap ?? 'Pelanggan',
                        'phone'          => $txn->phone,
                        'room_id'        => $txn->room_id,
                        'room_number'    => $roomNumber,
                        'booking_date'   => $window['start']->format('d M Y'),
                        'start_time'     => $window['start']->format('H:i'),
                        'end_time'       => $window['end']->format('H:i'),
                        'paket'          => $window['paket'],
                        'duration_text'  => $window['duration_text'],
                        'period_text'    => $window['period_text'],
                        'pax'            => $txn->jumlah_orang ?? 1,
                        'status'         => trim($txn->status),
                        'is_active_now'  => $window['is_active'],
                        'is_today'       => $window['is_today'],
                    ];
                }

                $statuses[] = [
                    'id'                      => $svc['id'],
                    'room_type_id'            => $svc['room_type_id'],
                    'name'                    => $svc['name'],
                    'slug'                    => $svc['slug'],
                    'icon'                    => $svc['icon'],
                    'is_communal'             => $svc['is_communal'],
                    'is_active'               => $isActive,
                    'reason'                  => $reason,
                    'last_updated'            => $updatedAt,
                    'active_packages_count'   => $activePackagesCount,
                    'packages_list'           => $packageNames,
                    'active_now_count'        => $activeNowCount,
                    'today_bookings_count'    => $todayBookingsCount,
                    'upcoming_bookings_count' => $upcomingBookingsCount,
                    'orders'                  => array_slice($orders, 0, 30),
                    'total_orders_count'      => count($orders),
                ];
            }

            return response()->json([
                'success'   => true,
                'location'  => [
                    'id'   => $location->id,
                    'name' => $location->name,
                ],
                'data'      => $statuses,
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getServiceStatuses: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch service statuses: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle communal service status (ON/OFF)
     */
    public function toggleServiceStatus(Request $request)
    {
        $validated = $request->validate([
            'room_type_id' => 'required|exists:room_types,id',
            'is_active'    => 'required|boolean',
            'reason'       => 'nullable|string|max:255',
            'location_id'  => 'nullable|exists:locations,id',
        ]);

        try {
            $user = auth()->user();
            $locationId = $validated['location_id'] ?? null;

            if ($locationId && $this->canBypassLocation()) {
                // super admin or bypass allowed with explicit location_id
            } elseif ($user && $user->location_id) {
                $locationId = $user->location_id;
            }

            if (!$locationId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan pilih lokasi cabang terlebih dahulu.'
                ], 422);
            }

            if ($user) {
                $this->authorizeLocationId($locationId);
            }

            DB::table('location_room_type')->updateOrInsert(
                [
                    'location_id'  => $locationId,
                    'room_type_id' => $validated['room_type_id'],
                ],
                [
                    'is_active'    => $validated['is_active'],
                    'reason'       => $validated['is_active'] ? null : ($validated['reason'] ?? 'Dinonaktifkan oleh admin'),
                    'updated_at'   => now(),
                ]
            );

            // Invalidate caches
            \Illuminate\Support\Facades\Cache::forget("locations_city_*");
            \Illuminate\Support\Facades\Cache::forget('room_types_list');

            $roomType = DB::table('room_types')->where('id', $validated['room_type_id'])->first();
            $statusText = $validated['is_active'] ? 'diaktifkan' : 'dinonaktifkan';

            $adminId = $user ? $user->id : 'CLI';
            Log::info("Admin #{$adminId} {$statusText} layanan {$roomType->name} untuk lokasi #{$locationId}");

            return response()->json([
                'success' => true,
                'message' => "Layanan {$roomType->name} berhasil {$statusText}.",
                'data'    => [
                    'room_type_id' => $validated['room_type_id'],
                    'is_active'    => (bool) $validated['is_active'],
                    'reason'       => $validated['is_active'] ? null : $validated['reason'],
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in toggleServiceStatus: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah status layanan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve room_type_id secara dinamis dari tabel room_types berdasarkan nama layanan
     * agar tidak pernah tertukar antar environment (Local / Staging / Production).
     */
    private function resolveServiceRoomTypeIds(): array
    {
        $resolved = [
            'private-office'  => 1,
            'meeting-room'    => 2,
            'coworking-space' => 3,
            'event-space'     => 4,
            'sharing-room'    => 6,
        ];

        $rows = DB::table('room_types')->get(['id', 'name']);
        foreach ($rows as $row) {
            $name = strtolower(trim((string) $row->name));
            if (str_contains($name, 'private office')) {
                $resolved['private-office'] = (int) $row->id;
            } elseif (str_contains($name, 'meeting room')) {
                $resolved['meeting-room'] = (int) $row->id;
            } elseif (str_contains($name, 'coworking')) {
                $resolved['coworking-space'] = (int) $row->id;
            } elseif (str_contains($name, 'event space')) {
                $resolved['event-space'] = (int) $row->id;
            } elseif (str_contains($name, 'sharing room')) {
                $resolved['sharing-room'] = (int) $row->id;
            }
        }

        return $resolved;
    }

    private function mapServiceToRoomTypeId($service)
    {
        if ($service === 'dual') {
            return null;
        }

        $mapping = $this->resolveServiceRoomTypeIds();

        return array_key_exists($service, $mapping) ? $mapping[$service] : null;
    }
}
