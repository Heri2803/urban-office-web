<?php

namespace App\Services;

use App\Models\CafeIngredient;
use App\Models\CafeIngredientStock;
use App\Models\CafeStockMovement;
use App\Models\LunchOption;
use App\Models\Transaction;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CafeInventoryService
{
    public const LOW_PORTION_THRESHOLD = 5;

    /**
     * Guard agar legacy test / environment sebelum migrasi tetap aman.
     */
    public function tablesReady(): bool
    {
        return Schema::hasTable('cafe_ingredients')
            && Schema::hasTable('cafe_ingredient_stocks')
            && Schema::hasTable('cafe_stock_movements')
            && Schema::hasTable('cafe_menu_recipes');
    }

    /**
     * Enrich koleksi LunchOption dengan atribut sisa porsi & status sold-out/low-stock
     * untuk 1 cabang tertentu (tanpa N+1 query).
     */
    public function enrichMenusForLocation(
        Collection $menus,
        ?int $locationId,
        ?array $unitCostsMap = null,
        bool $allowCrossBranchCostFallback = true
    ): Collection
    {
        if ($menus->isEmpty()) {
            return $menus;
        }

        if (!$this->tablesReady()) {
            foreach ($menus as $menu) {
                $menu->setAttribute('has_recipe', false);
                $menu->setAttribute('remaining_portions', null);
                $menu->setAttribute('is_sold_out', false);
                $menu->setAttribute('is_low_stock', false);
                $menu->setAttribute('limiting_ingredient', null);
                $menu->setAttribute('effective_available', (bool) $menu->is_available);
                $menu->setAttribute('estimated_hpp', null);
                $menu->setAttribute('hpp_missing_count', 0);
            }
            return $menus;
        }

        $menus->loadMissing('recipes.ingredient');

        $stocksMap = collect();
        if ($locationId) {
            $stocksMap = CafeIngredientStock::where('location_id', $locationId)
                ->with('ingredient')
                ->get()
                ->keyBy('cafe_ingredient_id');
        }

        if ($unitCostsMap === null) {
            $unitCostsMap = $this->getIngredientUnitCosts($locationId, $allowCrossBranchCostFallback);
        }

        foreach ($menus as $menu) {
            $metrics = $this->calculateMenuPortions($menu, $locationId, $stocksMap, $unitCostsMap);
            foreach ($metrics as $key => $value) {
                $menu->setAttribute($key, $value);
            }
        }

        return $menus;
    }

    /**
     * Ambil harga beli terakhir per satuan dasar (total_cost / quantity) untuk tiap bahan.
     *
     * @return array<int, float>
     */
    public function getIngredientUnitCosts(?int $locationId, bool $allowCrossBranchFallback = true): array
    {
        if (!$this->tablesReady()) {
            return [];
        }

        $query = CafeStockMovement::where('type', CafeStockMovement::TYPE_PURCHASE)
            ->whereNotNull('total_cost')
            ->where('total_cost', '>', 0)
            ->where('quantity', '>', 0)
            ->orderByDesc('moved_at')
            ->orderByDesc('id');

        if ($locationId && !$allowCrossBranchFallback) {
            $query->where('location_id', $locationId);
        }

        $rows = $query->get(['location_id', 'cafe_ingredient_id', 'quantity', 'total_cost']);

        $branchCosts = [];
        $fallbackCosts = [];

        foreach ($rows as $row) {
            $ingId = (int) $row->cafe_ingredient_id;
            $unitCost = (float) $row->total_cost / (float) $row->quantity;

            if ($locationId && (int) $row->location_id === (int) $locationId) {
                if (!isset($branchCosts[$ingId])) {
                    $branchCosts[$ingId] = $unitCost;
                }
            } elseif ($allowCrossBranchFallback && !isset($fallbackCosts[$ingId])) {
                $fallbackCosts[$ingId] = $unitCost;
            }
        }

        return $branchCosts + $fallbackCosts;
    }

    /**
     * Hitung sisa porsi, HPP estimasi, dan flag stok untuk 1 menu pada 1 cabang.
     */
    public function calculateMenuPortions(
        LunchOption $menu,
        ?int $locationId,
        ?Collection $stocksMap = null,
        ?array $unitCostsMap = null
    ): array
    {
        $manualAvailable = (bool) $menu->is_available;

        if (!$this->tablesReady()) {
            return [
                'has_recipe' => false,
                'remaining_portions' => null,
                'is_sold_out' => false,
                'is_low_stock' => false,
                'limiting_ingredient' => null,
                'effective_available' => $manualAvailable,
                'estimated_hpp' => null,
                'hpp_missing_count' => 0,
            ];
        }

        $recipes = $menu->relationLoaded('recipes')
            ? $menu->recipes
            : $menu->recipes()->with('ingredient')->get();

        if ($recipes->isEmpty()) {
            return [
                'has_recipe' => false,
                'remaining_portions' => null,
                'is_sold_out' => false,
                'is_low_stock' => false,
                'limiting_ingredient' => null,
                'effective_available' => $manualAvailable,
                'estimated_hpp' => null,
                'hpp_missing_count' => 0,
            ];
        }

        if ($unitCostsMap === null) {
            $unitCostsMap = $this->getIngredientUnitCosts($locationId);
        }

        $baseHpp = 0.0;
        $hppMissingCount = 0;
        foreach ($recipes as $recipe) {
            $req = (float) $recipe->quantity_required;
            if ($req <= 0) {
                continue;
            }
            $ingId = (int) $recipe->cafe_ingredient_id;
            if (isset($unitCostsMap[$ingId])) {
                $baseHpp += $req * (float) $unitCostsMap[$ingId];
            } else {
                $hppMissingCount++;
            }
        }
        $baseHpp = round($baseHpp, 2);
        $factorPct = max(0.0, (float) ($menu->hpp_factor_percent ?? 0));
        $estimatedHpp = round($baseHpp * (1 + ($factorPct / 100)), 2);

        // Jika tidak ada locationId konteks (misal Finance melihat "Semua Cabang"),
        // tandai punya resep tanpa menghitung sisa porsi cabang tertentu.
        if (!$locationId) {
            return [
                'has_recipe' => true,
                'remaining_portions' => null,
                'is_sold_out' => false,
                'is_low_stock' => false,
                'limiting_ingredient' => null,
                'effective_available' => $manualAvailable,
                'base_hpp' => $baseHpp,
                'hpp_factor_percent' => $factorPct,
                'estimated_hpp' => $estimatedHpp,
                'hpp_missing_count' => $hppMissingCount,
            ];
        }

        if ($stocksMap === null) {
            $stocksMap = CafeIngredientStock::where('location_id', $locationId)
                ->whereIn('cafe_ingredient_id', $recipes->pluck('cafe_ingredient_id'))
                ->with('ingredient')
                ->get()
                ->keyBy('cafe_ingredient_id');
        }

        $minPortions = PHP_INT_MAX;
        $limitingIngredient = null;
        $anyIngredientLow = false;

        foreach ($recipes as $recipe) {
            $required = (float) $recipe->quantity_required;
            if ($required <= 0) {
                continue;
            }

            /** @var CafeIngredientStock|null $stockRow */
            $stockRow = $stocksMap->get($recipe->cafe_ingredient_id);
            $availableStock = $stockRow ? (float) $stockRow->current_stock : 0.0;
            $threshold = $stockRow
                ? $stockRow->effective_threshold
                : (float) ($recipe->ingredient?->low_stock_threshold ?? 0);

            $portions = (int) floor(max(0.0, $availableStock) / $required);

            if ($portions < $minPortions) {
                $minPortions = $portions;
                $limitingIngredient = $recipe->ingredient?->name;
            }

            if ($availableStock <= 0 || ($threshold > 0 && $availableStock <= $threshold)) {
                $anyIngredientLow = true;
            }
        }

        if ($minPortions === PHP_INT_MAX) {
            $minPortions = null;
        }

        $isSoldOut = $minPortions !== null && $minPortions <= 0;
        $isLowStock = !$isSoldOut && (
            ($minPortions !== null && $minPortions <= self::LOW_PORTION_THRESHOLD)
            || $anyIngredientLow
        );

        return [
            'has_recipe' => true,
            'remaining_portions' => $minPortions,
            'is_sold_out' => $isSoldOut,
            'is_low_stock' => $isLowStock,
            'limiting_ingredient' => $limitingIngredient,
            'effective_available' => $manualAvailable && !$isSoldOut,
            'base_hpp' => $baseHpp,
            'hpp_factor_percent' => $factorPct,
            'estimated_hpp' => $estimatedHpp,
            'hpp_missing_count' => $hppMissingCount,
        ];
    }

    /**
     * Validasi agregat seluruh kebutuhan bahan baku keranjang customer terhadap stok cabang.
     *
     * @param array<int, array{menu: LunchOption, qty: int}> $cartEntries
     * @throws Exception
     */
    public function validateCartStock(array $cartEntries, int $locationId, bool $forUpdate = false): void
    {
        if (!$this->tablesReady() || empty($cartEntries)) {
            return;
        }

        $requiredByIngredient = [];
        $ingredientNames = [];
        $ingredientUnits = [];

        foreach ($cartEntries as $entry) {
            /** @var LunchOption $menu */
            $menu = $entry['menu'];
            $qty = (int) $entry['qty'];

            $recipes = $menu->relationLoaded('recipes')
                ? $menu->recipes
                : $menu->recipes()->with('ingredient')->get();

            foreach ($recipes as $recipe) {
                $ingId = (int) $recipe->cafe_ingredient_id;
                $need = (float) $recipe->quantity_required * $qty;
                if ($need <= 0) {
                    continue;
                }

                $requiredByIngredient[$ingId] = ($requiredByIngredient[$ingId] ?? 0.0) + $need;
                $ingredientNames[$ingId] = $recipe->ingredient?->name ?? ('Bahan #' . $ingId);
                $ingredientUnits[$ingId] = $recipe->ingredient?->unit ?? '';
            }
        }

        if (empty($requiredByIngredient)) {
            return;
        }

        ksort($requiredByIngredient);

        $stockQuery = CafeIngredientStock::where('location_id', $locationId)
            ->whereIn('cafe_ingredient_id', array_keys($requiredByIngredient))
            ->orderBy('cafe_ingredient_id');

        if ($forUpdate) {
            $stockQuery->lockForUpdate();
        }

        $stocksMap = $stockQuery->get()->keyBy('cafe_ingredient_id');

        foreach ($requiredByIngredient as $ingId => $neededQty) {
            $stockRow = $stocksMap->get($ingId);
            $available = $stockRow ? (float) $stockRow->current_stock : 0.0;

            if ($available + 0.0001 < $neededQty) {
                $name = $ingredientNames[$ingId] ?? 'Bahan Baku';
                $unit = $ingredientUnits[$ingId] ?? '';
                if ($available <= 0) {
                    throw new Exception("Maaf, stok bahan ({$name}) sedang habis di cabang ini sehingga pesanan tidak dapat diproses.");
                }
                throw new Exception("Maaf, stok bahan ({$name}) di cabang ini tidak mencukupi untuk jumlah pesanan Anda (tersedia " . rtrim(rtrim(number_format($available, 2, '.', ''), '0'), '.') . " {$unit}).");
            }
        }
    }

    /**
     * Catat pembelian bahan baku (Purchasing / Stok Masuk) secara atomik.
     */
    public function recordPurchase(
        int $locationId,
        int $ingredientId,
        float $quantity,
        ?float $totalCost,
        ?string $supplierName,
        ?string $notes,
        ?int $createdBy,
        $movedAt = null,
        ?float $thresholdOverride = null
    ): CafeStockMovement {
        return DB::transaction(function () use (
            $locationId,
            $ingredientId,
            $quantity,
            $totalCost,
            $supplierName,
            $notes,
            $createdBy,
            $movedAt,
            $thresholdOverride
        ) {
            $stock = CafeIngredientStock::where('location_id', $locationId)
                ->where('cafe_ingredient_id', $ingredientId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = CafeIngredientStock::create([
                    'location_id' => $locationId,
                    'cafe_ingredient_id' => $ingredientId,
                    'current_stock' => 0,
                    'low_stock_threshold' => $thresholdOverride,
                ]);
            } elseif ($thresholdOverride !== null) {
                $stock->low_stock_threshold = $thresholdOverride;
            }

            $stock->current_stock = round((float) $stock->current_stock + $quantity, 2);
            $stock->save();

            return CafeStockMovement::create([
                'location_id' => $locationId,
                'cafe_ingredient_id' => $ingredientId,
                'type' => CafeStockMovement::TYPE_PURCHASE,
                'quantity' => round($quantity, 2),
                'stock_after' => $stock->current_stock,
                'total_cost' => $totalCost,
                'supplier_name' => $supplierName,
                'notes' => $notes,
                'moved_at' => $movedAt ? Carbon::parse($movedAt) : now(),
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Koreksi nota Purchasing (jumlah masuk, total biaya, supplier, & catatan) secara atomik.
     * Menyesuaikan saldo stok cabang & saldo akhir mutasi terkait.
     *
     * @throws Exception
     */
    public function updatePurchase(
        CafeStockMovement $movement,
        ?float $newBaseQuantity,
        ?float $totalCost,
        ?string $supplierName,
        ?string $notes
    ): CafeStockMovement {
        return DB::transaction(function () use ($movement, $newBaseQuantity, $totalCost, $supplierName, $notes) {
            $lockedMovement = CafeStockMovement::lockForUpdate()->findOrFail($movement->id);

            $oldQty = (float) $lockedMovement->quantity;
            $targetQty = $newBaseQuantity !== null ? round($newBaseQuantity, 2) : $oldQty;
            $delta = round($targetQty - $oldQty, 2);

            if ($delta !== 0.0) {
                $stock = CafeIngredientStock::where('location_id', $lockedMovement->location_id)
                    ->where('cafe_ingredient_id', $lockedMovement->cafe_ingredient_id)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = CafeIngredientStock::create([
                        'location_id' => $lockedMovement->location_id,
                        'cafe_ingredient_id' => $lockedMovement->cafe_ingredient_id,
                        'current_stock' => 0,
                    ]);
                }

                $newStock = round((float) $stock->current_stock + $delta, 2);
                if ($newStock < 0) {
                    throw new Exception('Koreksi jumlah gagal karena stok tersebut sebagian sudah terpakai (saldo saat ini tidak mencukupi).');
                }

                $stock->current_stock = $newStock;
                $stock->save();

                // Sinkronkan stock_after pada nota ini dan seluruh mutasi sesudahnya untuk bahan & cabang yang sama
                $subsequent = CafeStockMovement::where('location_id', $lockedMovement->location_id)
                    ->where('cafe_ingredient_id', $lockedMovement->cafe_ingredient_id)
                    ->where(function ($q) use ($lockedMovement) {
                        $q->where('moved_at', '>', $lockedMovement->moved_at)
                          ->orWhere(function ($sub) use ($lockedMovement) {
                              $sub->where('moved_at', '=', $lockedMovement->moved_at)
                                  ->where('id', '>=', $lockedMovement->id);
                          });
                    })
                    ->orderBy('moved_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($subsequent as $row) {
                    $row->stock_after = max(0.0, round((float) $row->stock_after + $delta, 2));
                    if ((int) $row->id === (int) $lockedMovement->id) {
                        $row->quantity = $targetQty;
                        $row->total_cost = $totalCost;
                        $row->supplier_name = $supplierName;
                        $row->notes = $notes;
                    }
                    $row->save();
                }

                return $lockedMovement->fresh();
            }

            $lockedMovement->update([
                'total_cost' => $totalCost,
                'supplier_name' => $supplierName,
                'notes' => $notes,
            ]);

            return $lockedMovement->fresh();
        });
    }

    /**
     * Penyesuaian / opname stok manual (+ atau -) secara atomik.
     */
    public function adjustStock(
        int $locationId,
        int $ingredientId,
        string $direction,
        float $quantity,
        ?string $notes,
        ?int $createdBy,
        ?float $thresholdOverride = null
    ): CafeStockMovement {
        return DB::transaction(function () use (
            $locationId,
            $ingredientId,
            $direction,
            $quantity,
            $notes,
            $createdBy,
            $thresholdOverride
        ) {
            $stock = CafeIngredientStock::where('location_id', $locationId)
                ->where('cafe_ingredient_id', $ingredientId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = CafeIngredientStock::create([
                    'location_id' => $locationId,
                    'cafe_ingredient_id' => $ingredientId,
                    'current_stock' => 0,
                    'low_stock_threshold' => $thresholdOverride,
                ]);
            } elseif ($thresholdOverride !== null) {
                $stock->low_stock_threshold = $thresholdOverride;
            }

            $isOut = $direction === 'out';
            $newStock = $isOut
                ? max(0.0, round((float) $stock->current_stock - $quantity, 2))
                : round((float) $stock->current_stock + $quantity, 2);

            $stock->current_stock = $newStock;
            $stock->save();

            return CafeStockMovement::create([
                'location_id' => $locationId,
                'cafe_ingredient_id' => $ingredientId,
                'type' => $isOut ? CafeStockMovement::TYPE_ADJUSTMENT_OUT : CafeStockMovement::TYPE_ADJUSTMENT_IN,
                'quantity' => round($quantity, 2),
                'stock_after' => $stock->current_stock,
                'notes' => $notes,
                'moved_at' => now(),
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Hitung ringkasan pendapatan kotor, estimasi HPP, & pendapatan bersih untuk koleksi pesanan Lunas (settlement).
     * Sekaligus menambahkan atribut estimated_hpp & estimated_net ke setiap model Transaction.
     */
    public function summarizeSettledOrdersFinance(Collection $settledOrders, bool $allowCrossBranchCostFallback = true): array
    {
        $grossRevenue = 0.0;
        $totalHpp = 0.0;
        $unconfiguredOrders = 0;

        if ($settledOrders->isEmpty()) {
            return [
                'gross_revenue' => 0.0,
                'estimated_hpp' => 0.0,
                'estimated_net' => 0.0,
                'margin_pct'    => null,
                'unconfigured_orders' => 0,
            ];
        }

        $eloquentOrders = $settledOrders instanceof \Illuminate\Database\Eloquent\Collection
            ? $settledOrders
            : new \Illuminate\Database\Eloquent\Collection($settledOrders->all());

        $inventoryReady = $this->tablesReady();
        if ($inventoryReady) {
            $eloquentOrders->loadMissing('lunches.lunchOption.recipes');
        } else {
            $eloquentOrders->loadMissing('lunches.lunchOption');
        }

        $costsByLocation = [];

        foreach ($settledOrders as $order) {
            $orderGross = (float) $order->gross_amount;
            $grossRevenue += $orderGross;

            $orderHpp = 0.0;
            $orderMissingInfo = false;

            if ($inventoryReady) {
                $locId = $order->location_id ? (int) $order->location_id : null;
                $locKey = $locId ?? 0;
                if (!array_key_exists($locKey, $costsByLocation)) {
                    $costsByLocation[$locKey] = $this->getIngredientUnitCosts($locId, $allowCrossBranchCostFallback);
                }
                $unitCosts = $costsByLocation[$locKey];

                foreach ($order->lunches as $line) {
                    $menu = $line->lunchOption;
                    $recipes = $menu?->recipes ?? collect();
                    if ($recipes->isEmpty()) {
                        $orderMissingInfo = true;
                        continue;
                    }

                    $basePerPortion = 0.0;
                    foreach ($recipes as $recipe) {
                        $req = (float) $recipe->quantity_required;
                        if ($req <= 0) {
                            continue;
                        }
                        $ingId = (int) $recipe->cafe_ingredient_id;
                        if (isset($unitCosts[$ingId])) {
                            $basePerPortion += $req * (float) $unitCosts[$ingId];
                        } else {
                            $orderMissingInfo = true;
                        }
                    }

                    $factorPct = max(0.0, (float) ($menu->hpp_factor_percent ?? 0));
                    $hppPerPortion = round($basePerPortion * (1 + ($factorPct / 100)), 2);
                    $orderHpp += $hppPerPortion * max(1, (int) $line->quantity);
                }
            } else {
                $orderMissingInfo = true;
            }

            if ($orderMissingInfo) {
                $unconfiguredOrders++;
            }

            $orderHpp = round($orderHpp, 2);
            $orderNet = round($orderGross - $orderHpp, 2);
            $totalHpp += $orderHpp;

            $order->setAttribute('estimated_hpp', $orderHpp);
            $order->setAttribute('estimated_net', $orderNet);
            $order->setAttribute('has_incomplete_hpp', $orderMissingInfo);
        }

        $grossRevenue = round($grossRevenue, 2);
        $totalHpp = round($totalHpp, 2);
        $estimatedNet = round($grossRevenue - $totalHpp, 2);
        $marginPct = $grossRevenue > 0 ? round(($estimatedNet / $grossRevenue) * 100, 1) : null;

        return [
            'gross_revenue' => $grossRevenue,
            'estimated_hpp' => $totalHpp,
            'estimated_net' => $estimatedNet,
            'margin_pct'    => $marginPct,
            'unconfigured_orders' => $unconfiguredOrders,
        ];
    }

    /**
     * Potong stok bahan baku secara otomatis & idempoten saat pesanan Cafe mencapai settlement.
     * Sekaligus inisialisasi cafe_kitchen_status = 'processing' (langsung masuk Sedang Diproses).
     */
    public function deductForSettledOrder(Transaction $transaction): void
    {
        if ($transaction->room_type !== 'Cafe Order' || $transaction->status !== 'settlement') {
            return;
        }

        DB::transaction(function () use ($transaction) {
            // 1. Set status antrean dapur langsung ke 'processing' bila masih kosong (tanpa re-trigger observer)
            if (Schema::hasColumn('transactions', 'cafe_kitchen_status') && empty($transaction->cafe_kitchen_status)) {
                Transaction::withoutGlobalScopes()
                    ->where('id', $transaction->id)
                    ->whereNull('cafe_kitchen_status')
                    ->update(['cafe_kitchen_status' => 'processing']);
            }

            if (!$this->tablesReady() || empty($transaction->location_id)) {
                return;
            }

            $lunches = $transaction->lunches()->with('lunchOption.recipes')->get();
            if ($lunches->isEmpty()) {
                return;
            }

            $requiredByIngredient = [];
            foreach ($lunches as $line) {
                $recipes = $line->lunchOption?->recipes ?? collect();
                foreach ($recipes as $recipe) {
                    $ingId = (int) $recipe->cafe_ingredient_id;
                    $need = round((float) $recipe->quantity_required * (int) $line->quantity, 2);
                    if ($need <= 0) {
                        continue;
                    }
                    $requiredByIngredient[$ingId] = round(($requiredByIngredient[$ingId] ?? 0.0) + $need, 2);
                }
            }

            if (empty($requiredByIngredient)) {
                return;
            }

            // Urutkan ID bahan untuk menghindari deadlock lockForUpdate
            ksort($requiredByIngredient);

            foreach ($requiredByIngredient as $ingId => $neededQty) {
                // Guard idempotensi: jangan potong 2x untuk transaksi yang sama
                $alreadyDeducted = CafeStockMovement::where('transaction_id', $transaction->id)
                    ->where('cafe_ingredient_id', $ingId)
                    ->where('type', CafeStockMovement::TYPE_ORDER_DEDUCTION)
                    ->exists();

                if ($alreadyDeducted) {
                    continue;
                }

                $stock = CafeIngredientStock::where('location_id', $transaction->location_id)
                    ->where('cafe_ingredient_id', $ingId)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = CafeIngredientStock::create([
                        'location_id' => $transaction->location_id,
                        'cafe_ingredient_id' => $ingId,
                        'current_stock' => 0,
                    ]);
                }

                $stock->current_stock = max(0.0, round((float) $stock->current_stock - $neededQty, 2));
                $stock->save();

                CafeStockMovement::create([
                    'location_id' => $transaction->location_id,
                    'cafe_ingredient_id' => $ingId,
                    'type' => CafeStockMovement::TYPE_ORDER_DEDUCTION,
                    'quantity' => $neededQty,
                    'stock_after' => $stock->current_stock,
                    'transaction_id' => $transaction->id,
                    'notes' => 'Pemotongan otomatis pesanan ' . $transaction->order_id,
                    'moved_at' => now(),
                ]);
            }
        });
    }

    /**
     * Kembalikan stok bahan baku jika pesanan/klaim cafe yang sudah terpotong dibatalkan sebelum selesai.
     * Idempoten: memeriksa apakah mutasi pemulihan untuk transaksi ini sudah pernah dicatat.
     */
    public function restoreForCanceledOrder(Transaction $transaction, ?int $actorId = null): void
    {
        if (!$this->tablesReady() || empty($transaction->location_id)) {
            return;
        }

        DB::transaction(function () use ($transaction, $actorId) {
            $deductions = CafeStockMovement::where('transaction_id', $transaction->id)
                ->where('type', CafeStockMovement::TYPE_ORDER_DEDUCTION)
                ->orderBy('cafe_ingredient_id')
                ->get();

            if ($deductions->isEmpty()) {
                return;
            }

            $restoreNote = 'Pengembalian stok pembatalan klaim ' . $transaction->order_id;
            $alreadyRestored = CafeStockMovement::where('location_id', $transaction->location_id)
                ->where('type', CafeStockMovement::TYPE_ADJUSTMENT_IN)
                ->where('notes', $restoreNote)
                ->exists();

            if ($alreadyRestored) {
                return;
            }

            foreach ($deductions as $deduction) {
                $qty = round((float) $deduction->quantity, 2);
                if ($qty <= 0) {
                    continue;
                }

                $stock = CafeIngredientStock::where('location_id', $transaction->location_id)
                    ->where('cafe_ingredient_id', $deduction->cafe_ingredient_id)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = CafeIngredientStock::create([
                        'location_id' => $transaction->location_id,
                        'cafe_ingredient_id' => $deduction->cafe_ingredient_id,
                        'current_stock' => 0,
                    ]);
                }

                $stock->current_stock = round((float) $stock->current_stock + $qty, 2);
                $stock->save();

                CafeStockMovement::create([
                    'location_id' => $transaction->location_id,
                    'cafe_ingredient_id' => $deduction->cafe_ingredient_id,
                    'type' => CafeStockMovement::TYPE_ADJUSTMENT_IN,
                    'quantity' => $qty,
                    'stock_after' => $stock->current_stock,
                    'notes' => $restoreNote,
                    'moved_at' => now(),
                    'created_by' => $actorId,
                ]);
            }
        });
    }
}
