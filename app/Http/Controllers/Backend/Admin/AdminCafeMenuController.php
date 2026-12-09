<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\CafeIngredient;
use App\Models\CafeIngredientStock;
use App\Models\CafeMenuRecipe;
use App\Models\CafeStockMovement;
use App\Models\LunchOption;
use App\Models\Location;
use App\Models\Room;
use App\Models\Transaction;
use App\Services\CafeInventoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class AdminCafeMenuController extends Controller
{
    use ScopesByLocation;

    /**
     * Tampilkan Halaman Manajemen Menu Cafe, Kontrol Cabang & Pesanan Masuk
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        // 1. Ambil data cabang untuk panel sakelar on/off
        if ($isFinanceOrSuper) {
            // Finance/Superadmin melihat semua cabang
            $locations = Location::withoutGlobalScopes()->where('is_active', true)->orderBy('name')->get();
        } else {
            // Admin cabang hanya melihat cabangnya sendiri (fail-closed bila location_id kosong)
            $locations = $user->location_id
                ? Location::withoutGlobalScopes()
                    ->where('id', $user->location_id)
                    ->where('is_active', true)
                    ->get()
                : collect();
        }

        // 2. Query Menu Cafe / Lunch Options
        $menuQuery = LunchOption::withoutGlobalScopes()->with('location');

        // Filter Cabang untuk Admin Cabang (menu cabang sendiri + menu global sebagai read-only)
        if (!$isFinanceOrSuper) {
            if ($user->location_id) {
                $menuQuery->where(function ($q) use ($user) {
                    $q->where('location_id', $user->location_id)
                      ->orWhereNull('location_id');
                });
            } else {
                $menuQuery->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch')) {
            $branchFilter = $request->input('branch');
            if ($branchFilter === 'global') {
                $menuQuery->whereNull('location_id');
            } elseif (is_numeric($branchFilter)) {
                $menuQuery->where('location_id', $branchFilter);
            }
        }

        // Filter Kategori
        if ($request->filled('category') && $request->input('category') !== 'all') {
            $menuQuery->where('category', $request->input('category'));
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = $request->input('search');
            $menuQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $menus = $menuQuery->orderBy('created_at', 'desc')
            ->paginate(8, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'menu']);

        // 2.5 Konteks cabang untuk kalkulasi sisa porsi & data Purchasing/Bahan Baku
        $inventory = app(CafeInventoryService::class);
        $inventoryReady = $inventory->tablesReady();

        $defaultStockLocation = $locations->first(fn ($loc) => stripos((string) $loc->name, 'merr') !== false)
            ?? $locations->first();

        if (!$isFinanceOrSuper) {
            $stockLocationId = $user->location_id ? (int) $user->location_id : null;
        } elseif ($request->filled('stock_branch') && is_numeric($request->input('stock_branch'))) {
            $stockLocationId = (int) $request->input('stock_branch');
        } elseif ($request->filled('branch') && is_numeric($request->input('branch'))) {
            $stockLocationId = (int) $request->input('branch');
        } else {
            $stockLocationId = $defaultStockLocation ? (int) $defaultStockLocation->id : null;
        }

        $stockLocation = $stockLocationId ? $locations->firstWhere('id', $stockLocationId) : null;
        $ingredientUnitCosts = $inventoryReady
            ? $inventory->getIngredientUnitCosts($stockLocationId, $isFinanceOrSuper)
            : [];
        $inventory->enrichMenusForLocation(
            $menus->getCollection(),
            $stockLocationId,
            $ingredientUnitCosts,
            $isFinanceOrSuper
        );

        $ingredients = collect();
        $branchStocks = collect();
        $lowStockCount = 0;
        $stockMovements = collect();
        $monthlyStockSummary = [];

        if ($inventoryReady) {
            $ingredients = CafeIngredient::where('is_active', true)->orderBy('name')->get();
            if ($stockLocationId) {
                $branchStocks = CafeIngredientStock::where('location_id', $stockLocationId)
                    ->with('ingredient')
                    ->get()
                    ->keyBy('cafe_ingredient_id');

                foreach ($ingredients as $ing) {
                    $st = $branchStocks->get($ing->id);
                    $qty = $st ? (float) $st->current_stock : 0.0;
                    $threshold = $st ? $st->effective_threshold : (float) $ing->low_stock_threshold;
                    if ($qty <= 0 || ($threshold > 0 && $qty <= $threshold)) {
                        $lowStockCount++;
                    }
                }

                $monthStart = now()->startOfMonth();
                $monthEnd = now()->endOfMonth();

                // 1. Saldo akhir sebelum bulan ini (Stok Awal alami dari bulan sebelumnya)
                $priorMovements = CafeStockMovement::where('location_id', $stockLocationId)
                    ->where('moved_at', '<', $monthStart)
                    ->orderByDesc('moved_at')
                    ->orderByDesc('id')
                    ->get(['cafe_ingredient_id', 'stock_after'])
                    ->unique('cafe_ingredient_id')
                    ->keyBy('cafe_ingredient_id');

                // 2. Mutasi bulan berjalan
                $monthMovements = CafeStockMovement::where('location_id', $stockLocationId)
                    ->whereBetween('moved_at', [$monthStart, $monthEnd])
                    ->get(['cafe_ingredient_id', 'type', 'quantity', 'notes']);

                $groupedMonth = $monthMovements->groupBy('cafe_ingredient_id');

                foreach ($ingredients as $ing) {
                    $ingId = (int) $ing->id;
                    $hasPrior = $priorMovements->has($ingId);
                    $opening = $hasPrior ? (float) $priorMovements->get($ingId)->stock_after : 0.0;
                    $inQty = 0.0;
                    $outQty = 0.0;

                    foreach ($groupedMonth->get($ingId, collect()) as $mv) {
                        $qtyVal = (float) $mv->quantity;
                        $noteStr = (string) ($mv->notes ?? '');
                        $isSeederOpening = !$hasPrior
                            && $mv->type === CafeStockMovement::TYPE_PURCHASE
                            && stripos($noteStr, 'Stok awal (1 Nov)') !== false;

                        if ($isSeederOpening) {
                            $opening += $qtyVal;
                        } elseif (in_array($mv->type, [CafeStockMovement::TYPE_PURCHASE, CafeStockMovement::TYPE_ADJUSTMENT_IN], true)) {
                            $inQty += $qtyVal;
                        } elseif (in_array($mv->type, [CafeStockMovement::TYPE_ORDER_DEDUCTION, CafeStockMovement::TYPE_ADJUSTMENT_OUT], true)) {
                            $outQty += $qtyVal;
                        }
                    }

                    $monthlyStockSummary[$ingId] = [
                        'opening'   => round($opening, 2),
                        'in'        => round($inQty, 2),
                        'available' => round($opening + $inQty, 2),
                        'out'       => round($outQty, 2),
                    ];
                }

                $stockMovements = CafeStockMovement::with(['ingredient', 'location', 'creator'])
                    ->where('location_id', $stockLocationId)
                    ->orderByDesc('moved_at')
                    ->orderByDesc('id')
                    ->paginate(10, ['*'], 'movements_page')
                    ->withQueryString()
                    ->appends(['tab' => 'purchasing', 'stock_branch' => $stockLocationId]);
            }
        }

        // 3. Query Pesanan Cafe Masuk (ter-scope per cabang untuk Admin Cabang)
        $ordersBase = Transaction::withoutGlobalScopes()
            ->where('room_type', 'Cafe Order');

        if (!$isFinanceOrSuper) {
            if ($user->location_id) {
                $ordersBase->where('location_id', $user->location_id);
            } else {
                $ordersBase->whereRaw('1 = 0');
            }
        } elseif ($request->filled('order_branch') && is_numeric($request->input('order_branch'))) {
            $ordersBase->where('location_id', (int) $request->input('order_branch'));
        }

        $hasKitchenCol = Schema::hasColumn('transactions', 'cafe_kitchen_status');

        $ordersStats = [
            'today'      => (clone $ordersBase)->whereDate('created_at', now()->toDateString())->count(),
            'settlement' => (clone $ordersBase)->where('status', 'settlement')->count(),
            'pending'    => (clone $ordersBase)->where('status', 'pending')->count(),
            'processing' => $hasKitchenCol
                ? (clone $ordersBase)->where('status', 'settlement')->where(function ($q) {
                    $q->whereNull('cafe_kitchen_status')
                      ->orWhereIn('cafe_kitchen_status', ['unprocessed', 'processing']);
                })->count()
                : (clone $ordersBase)->where('status', 'settlement')->count(),
            'completed'  => $hasKitchenCol
                ? (clone $ordersBase)->where('status', 'settlement')->where('cafe_kitchen_status', 'completed')->count()
                : 0,
        ];

        // Ringkasan Pendapatan Kotor, Estimasi HPP & Pendapatan Bersih (khusus pesanan settlement)
        $settledForSummary = (clone $ordersBase)->where('status', 'settlement')->with('lunches.lunchOption')->get();
        $ordersFinanceStats = $inventory->summarizeSettledOrdersFinance($settledForSummary, $isFinanceOrSuper);

        // Rekap Menu Terjual (Stock Terjual per Menu dari pesanan settlement)
        $soldMenusMap = [];
        foreach ($settledForSummary as $settledOrder) {
            foreach ($settledOrder->lunches as $lunchItem) {
                $menuName = $lunchItem->lunchOption?->name ?? ('Menu #' . $lunchItem->lunch_option_id);
                $key = strtolower($menuName);
                if (!isset($soldMenusMap[$key])) {
                    $soldMenusMap[$key] = [
                        'name'    => $menuName,
                        'qty'     => 0,
                        'revenue' => 0.0,
                    ];
                }
                $soldMenusMap[$key]['qty'] += (int) ($lunchItem->quantity ?? 0);
                $soldMenusMap[$key]['revenue'] += (float) ($lunchItem->subtotal ?? 0);
            }
        }
        $soldMenusSummary = collect(array_values($soldMenusMap))
            ->sortByDesc('qty')
            ->values();

        $ordersRelations = $inventoryReady
            ? ['lunches.lunchOption.recipes', 'location', 'room', 'user']
            : ['lunches.lunchOption', 'location', 'room', 'user'];
        $ordersQuery = (clone $ordersBase)->with($ordersRelations);

        $kitchenFilter = $request->input('kitchen_filter', 'all');
        if ($hasKitchenCol && in_array($kitchenFilter, ['processing', 'completed', 'pending'], true)) {
            if ($kitchenFilter === 'pending') {
                $ordersQuery->where('status', 'pending');
            } elseif ($kitchenFilter === 'processing') {
                $ordersQuery->where('status', 'settlement')->where(function ($q) {
                    $q->whereNull('cafe_kitchen_status')
                      ->orWhereIn('cafe_kitchen_status', ['unprocessed', 'processing']);
                });
            } else {
                $ordersQuery->where('status', 'settlement')->where('cafe_kitchen_status', 'completed');
            }
        } elseif ($request->filled('order_status') && $request->input('order_status') !== 'all') {
            $ordersQuery->where('status', $request->input('order_status'));
        }

        if ($request->filled('order_search')) {
            $orderSearch = trim((string) $request->input('order_search'));
            $ordersQuery->where(function ($q) use ($orderSearch) {
                $q->where('order_id', 'like', "%{$orderSearch}%")
                  ->orWhere('nama_lengkap', 'like', "%{$orderSearch}%")
                  ->orWhere('email', 'like', "%{$orderSearch}%")
                  ->orWhere('phone', 'like', "%{$orderSearch}%")
                  ->orWhereHas('room', function ($rq) use ($orderSearch) {
                      $rq->where('room_number', 'like', "%{$orderSearch}%");
                  });
            });
        }

        $cafeOrders = $ordersQuery->orderByDesc('created_at')
            ->paginate(10, ['*'], 'orders_page')
            ->withQueryString()
            ->appends(['tab' => 'orders']);

        $settledInPage = $cafeOrders->getCollection()->where('status', 'settlement');
        if ($settledInPage->isNotEmpty()) {
            $inventory->summarizeSettledOrdersFinance($settledInPage, $isFinanceOrSuper);
        }

        $manualOrderMenus = LunchOption::withoutGlobalScopes()
            ->where('is_available', true)
            ->when(!$isFinanceOrSuper, function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->whereNull('location_id');
                    if ($user->location_id) {
                        $sub->orWhere('location_id', $user->location_id);
                    }
                });
            })
            ->orderBy('name')
            ->get();

        if ($inventoryReady && $manualOrderMenus->isNotEmpty()) {
            $inventory->enrichMenusForLocation(
                $manualOrderMenus,
                $stockLocationId,
                $ingredientUnitCosts,
                $isFinanceOrSuper
            );
        }

        $branchRooms = Schema::hasTable('rooms') && $locations->isNotEmpty()
            ? Room::whereIn('location_id', $locations->pluck('id'))
                ->orderBy('room_number')
                ->get(['id', 'location_id', 'room_number'])
            : collect();

        $activeTab = $request->input('tab', $request->has('orders_page') ? 'orders' : ($request->has('movements_page') ? 'purchasing' : 'menu'));
        if (!in_array($activeTab, ['menu', 'orders', 'purchasing'], true)) {
            $activeTab = 'menu';
        }

        return view('layouts.admin.cafe-menu', compact(
            'menus',
            'locations',
            'isFinanceOrSuper',
            'user',
            'cafeOrders',
            'ordersStats',
            'ordersFinanceStats',
            'activeTab',
            'stockLocationId',
            'stockLocation',
            'ingredients',
            'branchStocks',
            'lowStockCount',
            'stockMovements',
            'kitchenFilter',
            'inventoryReady',
            'ingredientUnitCosts',
            'monthlyStockSummary',
            'soldMenusSummary',
            'manualOrderMenus',
            'branchRooms'
        ));
    }

    /**
     * Simpan Menu Cafe Baru
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        if (!$isFinanceOrSuper && !$user->location_id) {
            abort(403, 'Akun admin cabang tidak terikat ke cabang manapun.');
        }

        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'category'     => 'required|in:makanan,minuman,snack,paket',
            'price'        => 'required|numeric|min:0',
            'description'  => 'nullable|string|max:1000',
            'is_available' => 'boolean',
            'location_id'  => 'nullable|string', // 'global' atau ID lokasi
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Role restriction pada location_id
        $locationId = null;
        if (!$isFinanceOrSuper) {
            // Admin cabang dipaksa ke cabangnya sendiri
            $locationId = $user->location_id;
        } else {
            // Finance/Superadmin bisa memilih cabang spesifik atau 'global' (null)
            if (!empty($validated['location_id']) && $validated['location_id'] !== 'global') {
                $locationId = (int) $validated['location_id'];
            }
        }

        // Handle upload image
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('cafe_menus', 'public');
        }

        $menu = LunchOption::create([
            'name'         => $validated['name'],
            'category'     => $validated['category'],
            'price'        => $validated['price'],
            'description'  => $validated['description'] ?? null,
            'is_available' => $request->boolean('is_available'),
            'location_id'  => $locationId,
            'image'        => $imagePath,
        ]);

        Log::info('Cafe menu created', [
            'id'          => $menu->id,
            'name'        => $menu->name,
            'location_id' => $locationId,
            'created_by'  => $user->id,
        ]);

        return redirect()->back()->with('success', "Menu '{$menu->name}' berhasil ditambahkan.");
    }

    /**
     * Update Menu Cafe
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $menu = LunchOption::withoutGlobalScopes()->findOrFail($id);

        // Otorisasi Admin Cabang (fail-closed: tolak 403 untuk menu cabang lain maupun menu global)
        if (!$isFinanceOrSuper) {
            abort_if(!$user->location_id, 403, 'Akun admin cabang tidak terikat ke cabang manapun.');
            abort_if($menu->location_id === null, 403, 'Menu global hanya dapat diedit oleh Finance / Superadmin.');
            abort_if((int) $menu->location_id !== (int) $user->location_id, 403, 'Anda tidak memiliki wewenang untuk mengubah menu cabang lain.');
        }

        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'category'     => 'required|in:makanan,minuman,snack,paket',
            'price'        => 'required|numeric|min:0',
            'description'  => 'nullable|string|max:1000',
            'is_available' => 'nullable',
            'location_id'  => 'nullable|string',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Role restriction pada location_id
        if (!$isFinanceOrSuper) {
            $locationId = $user->location_id;
        } else {
            $locationId = (!empty($validated['location_id']) && $validated['location_id'] !== 'global') 
                ? (int) $validated['location_id'] 
                : null;
        }

        // Handle image update
        if ($request->hasFile('image')) {
            // Hapus gambar lama jika ada
            if ($menu->image && Storage::disk('public')->exists($menu->image)) {
                Storage::disk('public')->delete($menu->image);
            }
            $menu->image = $request->file('image')->store('cafe_menus', 'public');
        }

        $menu->update([
            'name'         => $validated['name'],
            'category'     => $validated['category'],
            'price'        => $validated['price'],
            'description'  => $validated['description'] ?? null,
            'is_available' => $request->boolean('is_available'),
            'location_id'  => $locationId,
            'image'        => $menu->image,
        ]);

        return redirect()->back()->with('success', "Menu '{$menu->name}' berhasil diperbarui.");
    }

    /**
     * Hapus Menu Cafe
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $menu = LunchOption::withoutGlobalScopes()->findOrFail($id);

        if (!$isFinanceOrSuper) {
            abort_if(!$user->location_id, 403, 'Akun admin cabang tidak terikat ke cabang manapun.');
            abort_if($menu->location_id === null, 403, 'Menu global hanya dapat dihapus oleh Finance / Superadmin.');
            abort_if((int) $menu->location_id !== (int) $user->location_id, 403, 'Anda tidak memiliki wewenang untuk menghapus menu cabang lain.');
        }

        $menuName = $menu->name;
        if ($menu->image && Storage::disk('public')->exists($menu->image)) {
            Storage::disk('public')->delete($menu->image);
        }

        $menu->delete();

        return redirect()->back()->with('success', "Menu '{$menuName}' berhasil dihapus.");
    }

    /**
     * Toggle Ketersediaan Menu Cepat (AJAX)
     */
    public function toggleAvailability($id)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $menu = LunchOption::withoutGlobalScopes()->findOrFail($id);

        if (!$isFinanceOrSuper) {
            if (!$user->location_id || $menu->location_id === null || (int) $menu->location_id !== (int) $user->location_id) {
                return response()->json([
                    'success' => false,
                    'message' => $menu->location_id === null
                        ? 'Menu global hanya dapat diubah statusnya oleh Finance / Superadmin.'
                        : 'Anda tidak memiliki izin mengubah menu cabang lain.',
                ], 403);
            }
        }

        $menu->is_available = !$menu->is_available;
        $menu->save();

        return response()->json([
            'success'      => true,
            'is_available' => $menu->is_available,
            'message'      => "Status '{$menu->name}' diubah menjadi " . ($menu->is_available ? 'Tersedia' : 'Habis / Nonaktif') . ".",
        ]);
    }

    /**
     * Toggle Sakelar Operasional Cafe Cabang (AJAX)
     */
    public function toggleBranchCafe(Request $request, $locationId)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $location = Location::withoutGlobalScopes()->findOrFail($locationId);

        // Otorisasi: Admin Cabang hanya boleh toggle cabangnya sendiri
        if (!$isFinanceOrSuper && (!$user->location_id || (int) $location->id !== (int) $user->location_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya memiliki wewenang mengaktifkan/menonaktifkan cafe untuk cabang Anda sendiri.',
            ], 403);
        }

        $location->is_cafe_enabled = !$location->is_cafe_enabled;
        $location->save();

        Log::info('Branch cafe toggled', [
            'location_id'     => $location->id,
            'location_name'   => $location->name,
            'is_cafe_enabled' => $location->is_cafe_enabled,
            'user_id'         => $user->id,
            'role'            => $user->role,
        ]);

        return response()->json([
            'success'         => true,
            'is_cafe_enabled' => $location->is_cafe_enabled,
            'message'         => "Operasional cafe di '{$location->name}' berhasil di-" . ($location->is_cafe_enabled ? 'AKTIFKAN' : 'NONAKTIFKAN') . ".",
        ]);
    }

    /**
     * Tambah Master Bahan Baku Cafe
     */
    public function storeIngredient(Request $request)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        if (!$isFinanceOrSuper && !$user->location_id) {
            abort(403, 'Akun admin cabang tidak terikat ke cabang manapun.');
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:120|unique:cafe_ingredients,name',
            'unit'                => 'required|in:gram,ml,pcs,porsi,lembar,sachet,cup,slice,pax,butir,pack,roll,botol',
            'purchase_unit'       => 'nullable|string|max:30',
            'conversion_factor'   => 'nullable|numeric|gt:0',
            'low_stock_threshold' => 'nullable|numeric|min:0',
            'threshold_unit_mode' => 'nullable|in:base,purchase',
            'purchase_url'        => 'nullable|url|max:500',
        ]);

        $purchaseUnit = isset($validated['purchase_unit']) && trim((string) $validated['purchase_unit']) !== ''
            ? trim((string) $validated['purchase_unit'])
            : null;
        $conversionFactor = $purchaseUnit !== null
            ? (float) ($validated['conversion_factor'] ?? 1)
            : 1.0;
        $conversionFactor = $conversionFactor > 0 ? $conversionFactor : 1.0;

        $rawThreshold = (float) ($validated['low_stock_threshold'] ?? 0);
        $thresholdBase = (($validated['threshold_unit_mode'] ?? 'base') === 'purchase' && $purchaseUnit !== null)
            ? round($rawThreshold * $conversionFactor, 2)
            : round($rawThreshold, 2);

        $ingredientData = [
            'name'                => trim($validated['name']),
            'unit'                => $validated['unit'],
            'purchase_unit'       => $purchaseUnit,
            'conversion_factor'   => $conversionFactor,
            'low_stock_threshold' => $thresholdBase,
            'is_active'           => true,
        ];
        if (Schema::hasColumn('cafe_ingredients', 'purchase_url')) {
            $ingredientData['purchase_url'] = !empty($validated['purchase_url'])
                ? trim((string) $validated['purchase_url'])
                : null;
        }
        $ingredient = CafeIngredient::create($ingredientData);

        if ($request->expectsJson()) {
            return response()->json([
                'success'    => true,
                'ingredient' => $ingredient,
                'message'    => "Bahan baku '{$ingredient->name}' berhasil ditambahkan.",
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'purchasing', 'stock_branch' => $request->input('stock_branch')])
            ->with('success', "Bahan baku '{$ingredient->name}' berhasil ditambahkan.");
    }

    /**
     * Perbarui Master Bahan Baku (termasuk Satuan Beli & Konversi Kemasan)
     */
    public function updateIngredient(Request $request, $id)
    {
        if (!$this->canBypassLocation()) {
            abort(403, 'Hanya Finance atau Superadmin yang berwenang mengubah master bahan baku global.');
        }

        $ingredient = CafeIngredient::findOrFail($id);

        $validated = $request->validate([
            'name'                => 'required|string|max:120|unique:cafe_ingredients,name,' . $ingredient->id,
            'unit'                => 'required|in:gram,ml,pcs,porsi,lembar,sachet,cup,slice,pax,butir,pack,roll,botol',
            'purchase_unit'       => 'nullable|string|max:30',
            'conversion_factor'   => 'nullable|numeric|gt:0',
            'low_stock_threshold' => 'nullable|numeric|min:0',
            'threshold_unit_mode' => 'nullable|in:base,purchase',
            'purchase_url'        => 'nullable|url|max:500',
        ]);

        $purchaseUnit = isset($validated['purchase_unit']) && trim((string) $validated['purchase_unit']) !== ''
            ? trim((string) $validated['purchase_unit'])
            : null;
        $conversionFactor = $purchaseUnit !== null
            ? (float) ($validated['conversion_factor'] ?? 1)
            : 1.0;
        $conversionFactor = $conversionFactor > 0 ? $conversionFactor : 1.0;

        $rawThreshold = (float) ($validated['low_stock_threshold'] ?? 0);
        $thresholdBase = (($validated['threshold_unit_mode'] ?? 'base') === 'purchase' && $purchaseUnit !== null)
            ? round($rawThreshold * $conversionFactor, 2)
            : round($rawThreshold, 2);

        $updateData = [
            'name'                => trim($validated['name']),
            'unit'                => $validated['unit'],
            'purchase_unit'       => $purchaseUnit,
            'conversion_factor'   => $conversionFactor,
            'low_stock_threshold' => $thresholdBase,
        ];
        if (Schema::hasColumn('cafe_ingredients', 'purchase_url')) {
            $updateData['purchase_url'] = !empty($validated['purchase_url'])
                ? trim((string) $validated['purchase_url'])
                : null;
        }
        $ingredient->update($updateData);

        if ($request->expectsJson()) {
            return response()->json([
                'success'    => true,
                'ingredient' => $ingredient->fresh(),
                'message'    => "Master bahan baku '{$ingredient->name}' berhasil diperbarui.",
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'purchasing', 'stock_branch' => $request->input('stock_branch')])
            ->with('success', "Master bahan baku '{$ingredient->name}' berhasil diperbarui.");
    }

    /**
     * Catat Purchasing (Stok Masuk Bahan Baku per Cabang, dukung konversi kemasan)
     */
    public function storePurchase(Request $request, CafeInventoryService $inventory)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $validated = $request->validate([
            'location_id'         => 'required|exists:locations,id',
            'cafe_ingredient_id'  => 'required|exists:cafe_ingredients,id',
            'quantity'            => 'required|numeric|gt:0',
            'unit_mode'           => 'nullable|in:base,purchase',
            'total_cost'          => 'nullable|numeric|min:0',
            'supplier_name'       => 'nullable|string|max:150',
            'receipt_number'      => 'nullable|string|max:80',
            'notes'               => 'nullable|string|max:500',
            'moved_at'            => 'nullable|date',
            'low_stock_threshold' => 'nullable|numeric|min:0',
        ]);

        $targetLocationId = (int) $validated['location_id'];
        if (!$isFinanceOrSuper && (!$user->location_id || $targetLocationId !== (int) $user->location_id)) {
            abort(403, 'Anda hanya dapat mencatat purchasing untuk cabang Anda sendiri.');
        }

        $ingredient = CafeIngredient::findOrFail($validated['cafe_ingredient_id']);
        $inputQty = (float) $validated['quantity'];
        $unitMode = $validated['unit_mode'] ?? 'base';
        $receiptNumber = trim((string) ($validated['receipt_number'] ?? ''));
        $notes = trim((string) ($validated['notes'] ?? ''));

        if ($receiptNumber !== '') {
            $notes = trim("[Nota: {$receiptNumber}]" . ($notes !== '' ? ' ' . $notes : ''));
        }

        if ($unitMode === 'purchase' && !empty($ingredient->purchase_unit) && (float) $ingredient->conversion_factor > 0) {
            $factor = (float) $ingredient->conversion_factor;
            $baseQuantity = round($inputQty * $factor, 2);
            $fmtQty = rtrim(rtrim(number_format($inputQty, 2, '.', ''), '0'), '.');
            $fmtFactor = rtrim(rtrim(number_format($factor, 2, '.', ''), '0'), '.');
            $convPrefix = "[Beli {$fmtQty} {$ingredient->purchase_unit} x {$fmtFactor} {$ingredient->unit}]";
            $notes = trim($convPrefix . ($notes !== '' ? ' ' . $notes : ''));
        } else {
            $baseQuantity = round($inputQty, 2);
        }

        $movement = $inventory->recordPurchase(
            $targetLocationId,
            (int) $ingredient->id,
            $baseQuantity,
            isset($validated['total_cost']) ? (float) $validated['total_cost'] : null,
            $validated['supplier_name'] ?? null,
            $notes !== '' ? $notes : null,
            $user->id,
            $validated['moved_at'] ?? null,
            isset($validated['low_stock_threshold']) && $validated['low_stock_threshold'] !== ''
                ? (float) $validated['low_stock_threshold']
                : null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'movement' => $movement,
                'message'  => 'Purchasing bahan baku berhasil dicatat dan stok cabang telah bertambah.',
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'purchasing', 'stock_branch' => $targetLocationId])
            ->with('success', 'Purchasing bahan baku berhasil dicatat dan stok cabang telah diperbarui.');
    }

    /**
     * Perbarui Jumlah Masuk, Total Biaya, Supplier, & Catatan pada Riwayat Purchasing
     */
    public function updatePurchaseCost(Request $request, $id, CafeInventoryService $inventory)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $movement = CafeStockMovement::with('ingredient')->findOrFail($id);

        if ($movement->type !== CafeStockMovement::TYPE_PURCHASE) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya mutasi bertipe Purchasing yang dapat diubah.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Hanya mutasi bertipe Purchasing yang dapat diubah.');
        }

        if (!$isFinanceOrSuper && (!$user->location_id || (int) $movement->location_id !== (int) $user->location_id)) {
            abort(403, 'Anda hanya dapat memperbarui purchasing untuk cabang Anda sendiri.');
        }

        $validated = $request->validate([
            'quantity'      => 'nullable|numeric|gt:0',
            'unit_mode'     => 'nullable|in:base,purchase',
            'total_cost'    => 'nullable|numeric|min:0',
            'supplier_name' => 'nullable|string|max:150',
            'notes'         => 'nullable|string|max:500',
        ]);

        $newBaseQuantity = null;
        $notes = $validated['notes'] ?? null;

        if (isset($validated['quantity']) && $validated['quantity'] !== '') {
            $inputQty = (float) $validated['quantity'];
            $unitMode = $validated['unit_mode'] ?? 'base';
            $ingredient = $movement->ingredient;

            if ($unitMode === 'purchase' && $ingredient && !empty($ingredient->purchase_unit) && (float) $ingredient->conversion_factor > 0) {
                $factor = (float) $ingredient->conversion_factor;
                $newBaseQuantity = round($inputQty * $factor, 2);
            } else {
                $newBaseQuantity = round($inputQty, 2);
            }
        }

        try {
            $updated = $inventory->updatePurchase(
                $movement,
                $newBaseQuantity,
                isset($validated['total_cost']) && $validated['total_cost'] !== '' ? (float) $validated['total_cost'] : null,
                $validated['supplier_name'] ?? null,
                $notes
            );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'movement' => $updated,
                'message'  => 'Data & biaya purchasing berhasil diperbarui.',
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'purchasing', 'stock_branch' => $movement->location_id])
            ->with('success', 'Data & biaya purchasing berhasil diperbarui.');
    }

    /**
     * Opname / Penyesuaian Stok Bahan Baku Cabang (+ atau -)
     */
    public function adjustStock(Request $request, CafeInventoryService $inventory)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $validated = $request->validate([
            'location_id'         => 'required|exists:locations,id',
            'cafe_ingredient_id'  => 'required|exists:cafe_ingredients,id',
            'direction'           => 'required|in:in,out',
            'quantity'            => 'required|numeric|gt:0',
            'notes'               => 'nullable|string|max:500',
            'low_stock_threshold' => 'nullable|numeric|min:0',
            'threshold_unit_mode' => 'nullable|in:base,purchase',
            'purchase_url'        => 'nullable|url|max:500',
        ]);

        $targetLocationId = (int) $validated['location_id'];
        if (!$isFinanceOrSuper && (!$user->location_id || $targetLocationId !== (int) $user->location_id)) {
            abort(403, 'Anda hanya dapat menyesuaikan stok untuk cabang Anda sendiri.');
        }

        $thresholdOverride = null;
        if (isset($validated['low_stock_threshold']) && $validated['low_stock_threshold'] !== '') {
            $rawThreshold = (float) $validated['low_stock_threshold'];
            $ingredient = CafeIngredient::findOrFail($validated['cafe_ingredient_id']);
            if (($validated['threshold_unit_mode'] ?? 'base') === 'purchase'
                && !empty($ingredient->purchase_unit)
                && (float) $ingredient->conversion_factor > 0) {
                $thresholdOverride = round($rawThreshold * (float) $ingredient->conversion_factor, 2);
            } else {
                $thresholdOverride = round($rawThreshold, 2);
            }
        }

        $movement = $inventory->adjustStock(
            $targetLocationId,
            (int) $validated['cafe_ingredient_id'],
            $validated['direction'],
            (float) $validated['quantity'],
            $validated['notes'] ?? null,
            $user->id,
            $thresholdOverride
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'movement' => $movement,
                'message'  => 'Penyesuaian stok berhasil disimpan.',
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'purchasing', 'stock_branch' => $targetLocationId])
            ->with('success', 'Penyesuaian stok bahan baku berhasil disimpan.');
    }

    /**
     * Simpan / Sinkronkan Resep (BOM) untuk sebuah Menu Cafe
     */
    public function syncRecipes(Request $request, $id)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $menu = LunchOption::withoutGlobalScopes()->findOrFail($id);

        // Admin Cabang dilarang mengubah resep Menu Global maupun menu cabang lain
        if (!$isFinanceOrSuper && (!$user->location_id || (int) $menu->location_id !== (int) $user->location_id)) {
            abort(403, 'Anda tidak memiliki izin mengubah resep untuk menu Global atau menu cabang lain.');
        }

        $validated = $request->validate([
            'recipes'                      => 'nullable|array',
            'recipes.*.cafe_ingredient_id' => 'required|exists:cafe_ingredients,id',
            'recipes.*.quantity_required'  => 'required|numeric|gt:0',
            'hpp_factor_enabled'           => 'nullable|boolean',
            'hpp_factor_percent'           => 'nullable|numeric|min:0|max:100',
        ]);

        $items = $validated['recipes'] ?? [];
        $hasFactorEnabledInput = array_key_exists('hpp_factor_enabled', $validated);
        $hasFactorPercentInput = array_key_exists('hpp_factor_percent', $validated);
        $targetFactorPercent = null;

        if ($hasFactorEnabledInput) {
            $targetFactorPercent = !empty($validated['hpp_factor_enabled'])
                ? round((float) ($validated['hpp_factor_percent'] ?? 5), 2)
                : 0.0;
        } elseif ($hasFactorPercentInput) {
            $targetFactorPercent = round((float) $validated['hpp_factor_percent'], 2);
        }

        DB::transaction(function () use ($menu, $items, $targetFactorPercent) {
            CafeMenuRecipe::where('lunch_option_id', $menu->id)->delete();

            $merged = [];
            foreach ($items as $row) {
                $ingId = (int) $row['cafe_ingredient_id'];
                $merged[$ingId] = round(($merged[$ingId] ?? 0.0) + (float) $row['quantity_required'], 2);
            }

            foreach ($merged as $ingId => $qtyReq) {
                if ($qtyReq > 0) {
                    CafeMenuRecipe::create([
                        'lunch_option_id'    => $menu->id,
                        'cafe_ingredient_id' => $ingId,
                        'quantity_required'  => $qtyReq,
                    ]);
                }
            }

            if ($targetFactorPercent !== null && Schema::hasColumn('lunch_options', 'hpp_factor_percent')) {
                $menu->hpp_factor_percent = $targetFactorPercent;
                $menu->save();
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Resep untuk menu '{$menu->name}' berhasil diperbarui.",
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'menu', 'stock_branch' => $request->input('stock_branch')])
            ->with('success', "Resep untuk menu '{$menu->name}' berhasil diperbarui.");
    }

    /**
     * Ubah Status Antrean Dapur Pesanan Cafe (unprocessed -> processing -> completed)
     */
    public function updateKitchenStatus(Request $request, $id)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $order = Transaction::withoutGlobalScopes()->findOrFail($id);

        if ($order->room_type !== 'Cafe Order') {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi ini bukan pesanan Cafe.',
            ], 422);
        }

        if (!$isFinanceOrSuper && (!$user->location_id || (int) $order->location_id !== (int) $user->location_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat memproses pesanan cafe untuk cabang Anda sendiri.',
            ], 403);
        }

        if ($order->status !== 'settlement') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pesanan yang sudah Lunas (settlement) yang dapat diproses oleh dapur.',
            ], 422);
        }

        $validated = $request->validate([
            'kitchen_status' => 'required|in:unprocessed,processing,completed',
        ]);

        Transaction::withoutGlobalScopes()
            ->where('id', $order->id)
            ->update(['cafe_kitchen_status' => $validated['kitchen_status']]);

        $label = match ($validated['kitchen_status']) {
            'processing' => 'Sedang Diproses',
            'completed'  => 'Selesai / Diantar',
            default      => 'Belum Diproses',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'success'        => true,
                'kitchen_status' => $validated['kitchen_status'],
                'message'        => "Status pesanan {$order->order_id} diperbarui menjadi '{$label}'.",
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'orders', 'kitchen_filter' => $request->input('kitchen_filter', 'all')])
            ->with('success', "Status pesanan {$order->order_id} diperbarui menjadi '{$label}'.");
    }

    /**
     * Input Pesanan Cafe Manual (Kasir / Walk-in) dari Halaman Pesanan Cafe Masuk
     */
    public function storeManualOrder(Request $request, CafeInventoryService $inventory)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $validated = $request->validate([
            'location_id'             => 'required|exists:locations,id',
            'customer_name'           => 'nullable|string|max:120',
            'customer_phone'          => 'nullable|string|max:30',
            'room_id'                 => 'nullable|integer|exists:rooms,id',
            'payment_status'          => 'required|in:settlement,pending',
            'payment_method'          => 'nullable|in:cash,qris,transfer',
            'notes'                   => 'nullable|string|max:500',
            'items'                   => 'required|array|min:1',
            'items.*.lunch_option_id' => 'required|integer|exists:lunch_options,id',
            'items.*.quantity'        => 'required|integer|min:1|max:100',
        ]);

        $targetLocationId = (int) $validated['location_id'];
        if (!$isFinanceOrSuper && (!$user->location_id || $targetLocationId !== (int) $user->location_id)) {
            abort(403, 'Anda hanya dapat mencatat pesanan manual untuk cabang Anda sendiri.');
        }

        $location = Location::withoutGlobalScopes()->with('city')->findOrFail($targetLocationId);

        $room = null;
        if (!empty($validated['room_id'])) {
            $room = Room::find($validated['room_id']);
            if (!$room || (int) $room->location_id !== $location->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ruangan yang dipilih tidak sesuai dengan cabang pesanan.',
                ], 422);
            }
        }

        // Gabungkan item duplikat jika ada
        $qtyByMenuId = [];
        foreach ($validated['items'] as $row) {
            $mId = (int) $row['lunch_option_id'];
            $qty = (int) $row['quantity'];
            $qtyByMenuId[$mId] = ($qtyByMenuId[$mId] ?? 0) + $qty;
        }

        $menusById = LunchOption::withoutGlobalScopes()
            ->whereIn('id', array_keys($qtyByMenuId))
            ->get()
            ->keyBy('id');

        $preparedLunchItems = [];
        $totalAmount = 0.0;

        foreach ($qtyByMenuId as $menuId => $qty) {
            $menu = $menusById->get($menuId);
            if (!$menu || !$menu->is_available) {
                return response()->json([
                    'success' => false,
                    'message' => 'Salah satu menu yang dipilih sedang tidak tersedia.',
                ], 422);
            }
            if (!empty($menu->location_id) && (int) $menu->location_id !== $location->id) {
                return response()->json([
                    'success' => false,
                    'message' => "Menu '{$menu->name}' tidak tersedia untuk cabang {$location->name}.",
                ], 422);
            }

            $unitPrice = (float) $menu->price;
            $subtotal = round($unitPrice * $qty, 2);
            $totalAmount += $subtotal;

            $preparedLunchItems[] = [
                'lunch_option_id' => $menu->id,
                'quantity'        => $qty,
                'unit_price'      => $unitPrice,
                'subtotal'        => $subtotal,
            ];
        }

        $totalAmount = round($totalAmount, 2);
        $customerName = trim((string) ($validated['customer_name'] ?? '')) ?: 'Tamu / Walk-in';
        $customerPhone = trim((string) ($validated['customer_phone'] ?? '')) ?: '-';
        $paymentStatus = $validated['payment_status'];
        $paymentMethod = $validated['payment_method'] ?? 'cash';

        $deliveryPrefix = $room
            ? "[Pesanan Manual - Antar ke Ruang {$room->room_number}] "
            : "[Pesanan Manual - Kasir / Takeaway] ";
        $finalNotes = trim($deliveryPrefix . trim((string) ($validated['notes'] ?? '')));

        $orderId = 'CAFE-POS-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));

        $transaction = DB::transaction(function () use (
            $user,
            $location,
            $room,
            $customerName,
            $customerPhone,
            $orderId,
            $totalAmount,
            $finalNotes,
            $paymentStatus,
            $paymentMethod,
            $preparedLunchItems,
            $inventory
        ) {
            $txAttributes = [
                'user_id'           => $user->id,
                'city_id'           => $location->city_id,
                'location_id'       => $location->id,
                'room_id'           => $room?->id,
                'city'              => $location->city?->name ?? 'Surabaya',
                'room_type'         => 'Cafe Order',
                'paket'             => 'cafe',
                'nama_lengkap'      => $customerName,
                'email'             => $user->email,
                'phone'             => $customerPhone,
                'order_id'          => $orderId,
                'gross_amount'      => $totalAmount,
                'lunch_total'       => $totalAmount,
                'additional_notes'  => $finalNotes,
                'notes'             => $finalNotes,
                'payment_type'      => 'manual_' . $paymentMethod,
                'status'            => 'pending',
                'transaction_time'  => now(),
                'expired_at'        => $paymentStatus === 'settlement' ? null : now()->addHours(24),
                'is_read'           => true,
            ];

            if (Schema::hasColumn('transactions', 'cafe_kitchen_status')) {
                $txAttributes['cafe_kitchen_status'] = $paymentStatus === 'settlement' ? 'processing' : 'unprocessed';
            }

            $tx = Transaction::create($txAttributes);

            foreach ($preparedLunchItems as $lunchData) {
                $tx->lunches()->create($lunchData);
            }

            if ($paymentStatus === 'settlement') {
                $tx->update(['status' => 'settlement']);
                if ($inventory->tablesReady()) {
                    $inventory->deductForSettledOrder($tx->fresh('lunches'));
                }
            }

            return $tx;
        });

        $receiptUrl = route('admin.cafe-menu.orders.receipt', $transaction->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success'     => true,
                'order'       => $transaction,
                'receipt_url' => $receiptUrl,
                'message'     => "Pesanan manual {$transaction->order_id} berhasil disimpan.",
            ]);
        }

        return redirect()
            ->route('admin.cafe-menu.index', ['tab' => 'orders'])
            ->with('success', "Pesanan manual {$transaction->order_id} berhasil disimpan.")
            ->with('open_receipt_url', $request->boolean('auto_print_receipt') ? $receiptUrl : null);
    }

    /**
     * Cetak Struk PDF Thermal 76mm (Epson TM-U220D) untuk Pesanan Cafe
     */
    public function receiptPdf($id)
    {
        $user = Auth::user();
        $isFinanceOrSuper = $this->canBypassLocation();

        $order = Transaction::withoutGlobalScopes()
            ->with(['lunches.lunchOption', 'location', 'room', 'user'])
            ->findOrFail($id);

        if ($order->room_type !== 'Cafe Order') {
            abort(404, 'Transaksi bukan pesanan Cafe.');
        }

        if (!$isFinanceOrSuper && (!$user->location_id || (int) $order->location_id !== (int) $user->location_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak struk cabang lain.');
        }

        $itemCount = max(1, $order->lunches->count());
        $extraHeight = (!empty($order->notes) ? 45 : 0)
            + ((float) ($order->bonus_discount ?? 0) > 0 ? 35 : 0)
            + (!empty($order->location?->address) ? 40 : 0);
        // Gunakan tinggi standar Roll Paper 76x297mm (841.89pt) agar Chrome PDF tidak menengahkan struk ke tengah kertas (mencegah gap atas 8cm)
        $paperHeight = max(841.89, 270 + ($itemCount * 38) + $extraHeight);

        $pdf = Pdf::loadView('pdf.cafe-receipt-76mm', compact('order'))
            ->setPaper([0, 0, 215.43, $paperHeight]);

        return $pdf->stream("struk-{$order->order_id}.pdf");
    }
}
