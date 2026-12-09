<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Scopes\LocationScope;
use App\Models\ServiceCategory;
use App\Models\ServicePrice;
use App\Models\ServicePriceHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinanceServicePriceController extends Controller
{
    /**
     * Guard ketat: Murni role 'finance' saja yang diizinkan mengakses Setup Harga Layanan.
     * Admin cabang, Superadmin, dan Customer ditolak dengan 403 Forbidden.
     */
    private function ensurePureFinance(Request $request): void
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'finance') {
            if ($request->expectsJson()) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Forbidden. Akses Setup Harga Layanan khusus untuk role Finance.',
                ], 403));
            }
            abort(403, 'Forbidden. Akses Setup Harga Layanan khusus untuk role Finance.');
        }
    }

    public function index(Request $request)
    {
        $this->ensurePureFinance($request);

        $activeTab = $request->input('tab', 'active');
        if (!in_array($activeTab, ['active', 'deleted', 'history'], true)) {
            $activeTab = 'active';
        }

        $locations = Location::withoutGlobalScopes()->where('is_active', true)->orderBy('name')->get();
        $roomTypes = RoomType::orderBy('name')->get();
        $serviceCategories = ServiceCategory::orderBy('name')->get();
        $rooms = Schema::hasTable('rooms')
            ? Room::withoutGlobalScopes()->orderBy('room_number')->get(['id', 'location_id', 'room_type_id', 'room_number'])
            : collect();

        $activeBase = ServicePrice::withoutGlobalScope(LocationScope::class)
            ->where(function ($q) {
                $q->whereNull('request_status')
                  ->orWhereIn('request_status', ['approved', 'active']);
            });

        $activeCount = (clone $activeBase)->count();
        $deletedCount = ServicePrice::withoutGlobalScope(LocationScope::class)->onlyTrashed()->count();
        $hasHistoryTable = Schema::hasTable('service_price_histories');
        $monthlyChangesCount = $hasHistoryTable
            ? ServicePriceHistory::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count()
            : 0;

        // Tab 1: Daftar Tarif Aktif (Filter Cabang, Tipe Ruang, Kategori, Durasi, Cari Ruangan)
        $activeQuery = (clone $activeBase)->with(['location', 'room.location', 'roomType', 'category']);

        if ($request->filled('location_id') && is_numeric($request->input('location_id'))) {
            $locFilter = (int) $request->input('location_id');
            $activeQuery->where(function ($q) use ($locFilter) {
                $q->where('location_id', $locFilter)
                  ->orWhereHas('room', fn ($rq) => $rq->where('location_id', $locFilter));
            });
        }
        if ($request->filled('room_type_id') && is_numeric($request->input('room_type_id'))) {
            $activeQuery->where('room_type_id', (int) $request->input('room_type_id'));
        }
        if ($request->filled('service_category_id') && is_numeric($request->input('service_category_id'))) {
            $activeQuery->where('service_category_id', (int) $request->input('service_category_id'));
        }
        if ($request->filled('duration_type')) {
            $durFilter = (string) $request->input('duration_type');
            if ($durFilter === 'hour') {
                $activeQuery->whereIn('duration_type', ['hour', 'hours']);
            } else {
                $activeQuery->where('duration_type', $durFilter);
            }
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $activeQuery->where(function ($q) use ($search) {
                $q->whereHas('room', fn ($rq) => $rq->where('room_number', 'like', "%{$search}%"))
                  ->orWhereHas('roomType', fn ($tq) => $tq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$search}%"))
                  ->orWhere('duration_type', 'like', "%{$search}%");
            });
        }

        $activePrices = $activeQuery
            ->orderBy('location_id')
            ->orderBy('room_type_id')
            ->orderBy('service_category_id')
            ->orderBy('room_id')
            ->orderBy('duration_type')
            ->orderBy('duration')
            ->paginate(15, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'active']);

        // Tab 2: Daftar Tarif Nonaktif (Soft Deleted)
        $deletedPrices = ServicePrice::withoutGlobalScope(LocationScope::class)
            ->onlyTrashed()
            ->with(['location', 'room.location', 'roomType', 'category'])
            ->orderByDesc('deleted_at')
            ->paginate(15, ['*'], 'deleted_page')
            ->withQueryString()
            ->appends(['tab' => 'deleted']);

        // Tab 3: Riwayat Perubahan Harga (Audit Log Permanen)
        $priceHistories = $hasHistoryTable
            ? ServicePriceHistory::with(['servicePrice.room.location', 'servicePrice.roomType', 'servicePrice.category', 'location'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'history_page')
                ->withQueryString()
                ->appends(['tab' => 'history'])
            : collect();

        // Ringkasan 7 kunci unik seluruh tarif aktif untuk validasi duplikat real-time di modal
        $activeSignatureIndex = (clone $activeBase)
            ->with('room:id,location_id')
            ->get(['id', 'location_id', 'room_id', 'room_type_id', 'service_category_id', 'duration_type', 'duration', 'coffee_break_option', 'base_price'])
            ->map(function ($row) {
                $locId = $row->location_id ?: ($row->room?->location_id);
                $durType = strtolower((string) $row->duration_type);
                if ($durType === 'hours') {
                    $durType = 'hour';
                }
                $cbRaw = strtolower(trim((string) ($row->coffee_break_option ?? '')));
                $cbNorm = match ($cbRaw) {
                    '1', '1x' => '1',
                    '2', '2x' => '2',
                    default   => '',
                };

                return [
                    'id'                  => (int) $row->id,
                    'location_id'         => $locId !== null ? (int) $locId : null,
                    'room_id'             => $row->room_id !== null ? (int) $row->room_id : null,
                    'room_type_id'        => (int) $row->room_type_id,
                    'service_category_id' => $row->service_category_id !== null ? (int) $row->service_category_id : null,
                    'duration_type'       => $durType,
                    'duration'            => (int) $row->duration,
                    'coffee_break_option' => $cbNorm,
                    'base_price'          => (float) $row->base_price,
                ];
            })
            ->values();

        return view('layouts.admin.finance-service-prices', compact(
            'activeTab',
            'locations',
            'roomTypes',
            'serviceCategories',
            'rooms',
            'activeCount',
            'deletedCount',
            'monthlyChangesCount',
            'activePrices',
            'deletedPrices',
            'priceHistories',
            'activeSignatureIndex'
        ));
    }

    public function store(Request $request)
    {
        $this->ensurePureFinance($request);
        $user = Auth::user();

        $validated = $request->validate([
            'location_id'         => 'required|integer|exists:locations,id',
            'room_type_id'        => 'required|integer|exists:room_types,id',
            'service_category_id' => 'nullable|integer|exists:service_categories,id',
            'room_id'             => 'nullable|integer|exists:rooms,id',
            'duration_type'       => 'required|in:hour,day,week,month,year',
            'duration'            => 'required|integer|min:1|max:120',
            'base_price'          => 'required|numeric|min:0|max:9999999999',
            'deposit'             => 'nullable|numeric|min:0|max:9999999999',
            'coffee_break_option' => 'nullable|in:1,2',
            'coffee_break_price'  => 'nullable|numeric|min:0|max:9999999999',
            'reason'              => 'nullable|string|max:500',
        ]);

        $locationId = (int) $validated['location_id'];
        $roomTypeId = (int) $validated['room_type_id'];
        $roomTypeModel = RoomType::find($roomTypeId);
        $roomId = ($this->roomTypeUsesRoom($roomTypeModel) && !empty($validated['room_id']))
            ? (int) $validated['room_id']
            : null;

        if ($roomId !== null) {
            $room = Room::withoutGlobalScopes()->find($roomId);
            if (!$room || (int) $room->location_id !== $locationId) {
                return $this->errorResponse($request, 'Ruangan yang dipilih tidak sesuai dengan cabang tersebut.', 422);
            }
        }

        $categoryId = !empty($validated['service_category_id']) ? (int) $validated['service_category_id'] : null;
        $durationType = $validated['duration_type'];
        $duration = (int) $validated['duration'];
        $coffeeAllowed = $this->roomTypeUsesCoffeeBreak($roomTypeModel);
        $coffeeOpt = $coffeeAllowed && isset($validated['coffee_break_option']) && trim((string) $validated['coffee_break_option']) !== ''
            ? trim((string) $validated['coffee_break_option'])
            : null;

        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Penambahan tarif layanan baru oleh Finance';

        $result = DB::transaction(function () use (
            $user,
            $locationId,
            $roomId,
            $roomTypeId,
            $categoryId,
            $durationType,
            $duration,
            $coffeeOpt,
            $validated,
            $reason
        ) {
            $duplicateExists = $this->findDuplicateActivePrice(
                $locationId,
                $roomId,
                $roomTypeId,
                $categoryId,
                $durationType,
                $duration,
                $coffeeOpt
            );

            if ($duplicateExists) {
                return ['error' => 'Kombinasi tarif aktif tersebut sudah ada. Silakan edit tarif yang sudah tersedia.'];
            }

            $basePrice = round((float) $validated['base_price'], 2);
            $depositAllowed = in_array($durationType, ['month', 'year'], true);
            $deposit = $depositAllowed && isset($validated['deposit']) && $validated['deposit'] !== ''
                ? round((float) $validated['deposit'], 2)
                : 0.0;
            $coffeePrice = $coffeeOpt !== null && isset($validated['coffee_break_price']) && $validated['coffee_break_price'] !== ''
                ? round((float) $validated['coffee_break_price'], 2)
                : 0.0;

            $attrs = [
                'location_id'         => $locationId,
                'room_id'             => $roomId,
                'room_type_id'        => $roomTypeId,
                'service_category_id' => $categoryId,
                'duration_type'       => $durationType,
                'duration'            => $duration,
                'base_price'          => $basePrice,
                'deposit'             => $deposit,
                'coffee_break_option' => $coffeeOpt,
                'coffee_break_price'  => $coffeePrice,
                'request_status'      => 'active',
                'request_reason'      => $reason,
                'reviewed_by'         => $user->name,
                'reviewed_by_user_id' => $user->id,
                'reviewed_at'         => now(),
            ];

            $created = ServicePrice::create($attrs);

            $this->logHistory($created, 'created', null, $basePrice, null, $deposit, null, $coffeePrice, $reason, $user);

            return ['price' => $created];
        });

        if (!empty($result['error'])) {
            return $this->errorResponse($request, $result['error'], 422);
        }

        $price = $result['price'];

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'price'   => $price,
                'message' => 'Tarif layanan baru berhasil ditambahkan.',
            ]);
        }

        return redirect()
            ->route('admin.finance.service-prices.index', ['tab' => 'active'])
            ->with('success', 'Tarif layanan baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $this->ensurePureFinance($request);
        $user = Auth::user();

        $validated = $request->validate([
            'base_price'          => 'required|numeric|min:0|max:9999999999',
            'deposit'             => 'nullable|numeric|min:0|max:9999999999',
            'coffee_break_option' => 'nullable|in:1,2',
            'coffee_break_price'  => 'nullable|numeric|min:0|max:9999999999',
            'reason'              => 'required|string|min:3|max:500',
        ]);

        $reason = trim((string) $validated['reason']);
        $coffeeOpt = isset($validated['coffee_break_option']) && trim((string) $validated['coffee_break_option']) !== ''
            ? trim((string) $validated['coffee_break_option'])
            : null;

        $result = DB::transaction(function () use ($id, $validated, $reason, $coffeeOpt, $user) {
            $row = ServicePrice::withoutGlobalScope(LocationScope::class)
                ->with(['room:id,location_id', 'roomType:id,name'])
                ->where(function ($q) {
                    $q->whereNull('request_status')
                      ->orWhereIn('request_status', ['approved', 'active']);
                })
                ->lockForUpdate()
                ->findOrFail($id);

            $currentCoffeeOpt = $row->coffee_break_option !== null && trim((string) $row->coffee_break_option) !== ''
                ? trim((string) $row->coffee_break_option)
                : null;

            $coffeeAllowed = $this->roomTypeUsesCoffeeBreak($row->roomType);
            $effectiveCoffeeOpt = $coffeeAllowed ? $coffeeOpt : $currentCoffeeOpt;

            $resolvedLocationId = $row->location_id !== null
                ? (int) $row->location_id
                : ($row->room?->location_id !== null ? (int) $row->room->location_id : null);

            if ($effectiveCoffeeOpt !== $currentCoffeeOpt) {
                $duplicate = $this->findDuplicateActivePrice(
                    $resolvedLocationId,
                    $row->room_id ? (int) $row->room_id : null,
                    (int) $row->room_type_id,
                    $row->service_category_id ? (int) $row->service_category_id : null,
                    (string) $row->duration_type,
                    (int) $row->duration,
                    $effectiveCoffeeOpt,
                    (int) $row->id
                );

                if ($duplicate) {
                    return ['error' => 'Kombinasi opsi coffee break tersebut sudah terdaftar pada tarif aktif lain.'];
                }
            }

            $oldBase = (float) $row->base_price;
            $oldDeposit = (float) ($row->deposit ?? 0);
            $oldCoffee = (float) ($row->coffee_break_price ?? 0);

            $newBase = round((float) $validated['base_price'], 2);
            $depositAllowed = in_array((string) $row->duration_type, ['month', 'year'], true);
            $newDeposit = $depositAllowed
                ? (isset($validated['deposit']) && $validated['deposit'] !== '' ? round((float) $validated['deposit'], 2) : 0.0)
                : $oldDeposit;
            $newCoffee = $coffeeAllowed
                ? ($effectiveCoffeeOpt !== null && isset($validated['coffee_break_price']) && $validated['coffee_break_price'] !== ''
                    ? round((float) $validated['coffee_break_price'], 2)
                    : 0.0)
                : $oldCoffee;

            $row->update([
                'previous_price'      => $oldBase,
                'base_price'          => $newBase,
                'deposit'             => $newDeposit,
                'coffee_break_option' => $effectiveCoffeeOpt,
                'coffee_break_price'  => $newCoffee,
                'request_status'      => 'active',
                'request_reason'      => $reason,
                'reviewed_by'         => $user->name,
                'reviewed_by_user_id' => $user->id,
                'reviewed_at'         => now(),
            ]);

            $this->logHistory($row, 'updated', $oldBase, $newBase, $oldDeposit, $newDeposit, $oldCoffee, $newCoffee, $reason, $user);

            return ['price' => $row->fresh()];
        });

        if (!empty($result['error'])) {
            return $this->errorResponse($request, $result['error'], 422);
        }

        $price = $result['price'];

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'price'   => $price,
                'message' => 'Harga layanan berhasil diperbarui dan dicatat di Riwayat Audit.',
            ]);
        }

        return redirect()
            ->route('admin.finance.service-prices.index', array_merge($request->only(['location_id', 'room_type_id', 'service_category_id', 'duration_type', 'search']), ['tab' => 'active']))
            ->with('success', 'Harga layanan berhasil diperbarui dan dicatat di Riwayat Audit.');
    }

    public function destroy(Request $request, $id)
    {
        $this->ensurePureFinance($request);
        $user = Auth::user();

        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:500',
        ]);

        $reason = trim((string) $validated['reason']);

        DB::transaction(function () use ($id, $reason, $user) {
            $row = ServicePrice::withoutGlobalScope(LocationScope::class)
                ->where(function ($q) {
                    $q->whereNull('request_status')
                      ->orWhereIn('request_status', ['approved', 'active']);
                })
                ->lockForUpdate()
                ->findOrFail($id);

            $oldBase = (float) $row->base_price;
            $oldDeposit = (float) ($row->deposit ?? 0);
            $oldCoffee = (float) ($row->coffee_break_price ?? 0);

            $row->update([
                'deleted_by_user_id' => $user->id,
                'deletion_reason'    => $reason,
            ]);
            $row->delete(); // Soft delete

            $this->logHistory($row, 'soft_deleted', $oldBase, $oldBase, $oldDeposit, $oldDeposit, $oldCoffee, $oldCoffee, $reason, $user);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tarif layanan berhasil dinonaktifkan (Soft Delete).',
            ]);
        }

        return redirect()
            ->route('admin.finance.service-prices.index', ['tab' => 'active'])
            ->with('success', 'Tarif layanan berhasil dinonaktifkan (Soft Delete).');
    }

    public function restore(Request $request, $id)
    {
        $this->ensurePureFinance($request);
        $user = Auth::user();

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);
        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Tarif diaktifkan kembali oleh Finance';

        $result = DB::transaction(function () use ($id, $reason, $user) {
            $row = ServicePrice::withoutGlobalScope(LocationScope::class)
                ->with('room:id,location_id')
                ->onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($id);

            $resolvedLocationId = $row->location_id !== null
                ? (int) $row->location_id
                : ($row->room?->location_id !== null ? (int) $row->room->location_id : null);

            $duplicate = $this->findDuplicateActivePrice(
                $resolvedLocationId,
                $row->room_id ? (int) $row->room_id : null,
                (int) $row->room_type_id,
                $row->service_category_id ? (int) $row->service_category_id : null,
                (string) $row->duration_type,
                (int) $row->duration,
                $row->coffee_break_option ? (string) $row->coffee_break_option : null,
                (int) $row->id
            );

            if ($duplicate) {
                return ['error' => 'Tidak dapat mengaktifkan kembali: sudah ada tarif aktif dengan kombinasi cabang, layanan, ruangan, dan durasi yang sama.'];
            }

            $row->restore();
            $row->update([
                'request_status'      => 'active',
                'restored_by_user_id' => $user->id,
                'restored_at'         => now(),
                'restore_reason'      => $reason,
            ]);

            $base = (float) $row->base_price;
            $dep = (float) ($row->deposit ?? 0);
            $cof = (float) ($row->coffee_break_price ?? 0);
            $this->logHistory($row, 'restored', $base, $base, $dep, $dep, $cof, $cof, $reason, $user);

            return ['price' => $row->fresh()];
        });

        if (!empty($result['error'])) {
            return $this->errorResponse($request, $result['error'], 422);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'price'   => $result['price'],
                'message' => 'Tarif layanan berhasil diaktifkan kembali.',
            ]);
        }

        return redirect()
            ->route('admin.finance.service-prices.index', ['tab' => 'deleted'])
            ->with('success', 'Tarif layanan berhasil diaktifkan kembali.');
    }

    private function roomTypeUsesRoom(?RoomType $roomType): bool
    {
        if (!$roomType) {
            return false;
        }
        $lower = strtolower(trim((string) $roomType->name));
        return str_contains($lower, 'private office')
            || str_contains($lower, 'meeting room')
            || str_contains($lower, 'sharing room');
    }

    private function roomTypeUsesCoffeeBreak(?RoomType $roomType): bool
    {
        if (!$roomType) {
            return false;
        }
        $lower = strtolower(trim((string) $roomType->name));
        return str_contains($lower, 'meeting room')
            || str_contains($lower, 'event space');
    }

    private function findDuplicateActivePrice(
        ?int $locationId,
        ?int $roomId,
        int $roomTypeId,
        ?int $categoryId,
        string $durationType,
        int $duration,
        ?string $coffeeOpt,
        ?int $excludeId = null
    ): bool {
        $q = ServicePrice::withoutGlobalScope(LocationScope::class)
            ->where('room_type_id', $roomTypeId)
            ->where('duration', $duration)
            ->where(function ($sub) {
                $sub->whereNull('request_status')
                    ->orWhereIn('request_status', ['approved', 'active']);
            });

        if ($roomId !== null) {
            // Tangkap juga data legacy yang location_id-nya NULL tetapi terikat pada room_id yang sama
            $q->where('room_id', $roomId);
            if ($locationId !== null) {
                $q->where(function ($locSub) use ($locationId) {
                    $locSub->where('location_id', $locationId)
                           ->orWhereNull('location_id');
                });
            }
        } else {
            $q->whereNull('room_id');
            if ($locationId !== null) {
                $q->where('location_id', $locationId);
            } else {
                $q->whereNull('location_id');
            }
        }

        if (in_array(strtolower($durationType), ['hour', 'hours'], true)) {
            $q->whereIn('duration_type', ['hour', 'hours']);
        } else {
            $q->where('duration_type', $durationType);
        }

        if ($categoryId !== null) {
            $q->where('service_category_id', $categoryId);
        } else {
            $q->whereNull('service_category_id');
        }

        $cbNorm = strtolower(trim((string) ($coffeeOpt ?? '')));
        if (in_array($cbNorm, ['1', '1x'], true)) {
            $q->whereIn('coffee_break_option', ['1', '1x', '1X']);
        } elseif (in_array($cbNorm, ['2', '2x'], true)) {
            $q->whereIn('coffee_break_option', ['2', '2x', '2X']);
        } elseif ($cbNorm === '' || $cbNorm === '0') {
            $q->where(function ($cbSub) {
                $cbSub->whereNull('coffee_break_option')
                      ->orWhereIn('coffee_break_option', ['', '0']);
            });
        } else {
            $q->where('coffee_break_option', $coffeeOpt);
        }

        if ($excludeId !== null) {
            $q->where('id', '!=', $excludeId);
        }

        return $q->lockForUpdate()->exists();
    }

    private function logHistory(
        ServicePrice $price,
        string $action,
        ?float $oldBase,
        ?float $newBase,
        ?float $oldDeposit,
        ?float $newDeposit,
        ?float $oldCoffee,
        ?float $newCoffee,
        ?string $reason,
        $user
    ): void {
        if (!Schema::hasTable('service_price_histories')) {
            return;
        }

        ServicePriceHistory::create([
            'service_price_id'       => $price->id,
            'location_id'            => $price->location_id,
            'action'                 => $action,
            'old_base_price'         => $oldBase,
            'new_base_price'         => $newBase,
            'old_deposit'            => $oldDeposit,
            'new_deposit'            => $newDeposit,
            'old_coffee_break_price' => $oldCoffee,
            'new_coffee_break_price' => $newCoffee,
            'reason'                 => $reason,
            'changed_by_user_id'     => $user?->id,
            'changed_by_name'        => $user?->name,
            'created_at'             => now(),
        ]);
    }

    private function errorResponse(Request $request, string $message, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
