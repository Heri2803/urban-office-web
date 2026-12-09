<?php

namespace Database\Seeders;

use App\Models\CafeIngredient;
use App\Models\CafeMenuRecipe;
use App\Models\CafeStockMovement;
use App\Models\Location;
use App\Models\LunchOption;
use App\Models\User;
use App\Services\CafeInventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CafeNewDrinksSeeder extends Seeder
{
    private const SEEDER_NOTE = '[Seeder: CafeNewDrinksSeeder] Pembelian stok awal & acuan HPP';

    public function run(): void
    {
        if (!Schema::hasTable('lunch_options') || !Schema::hasTable('cafe_ingredients')) {
            $this->command?->warn('Tabel cafe belum tersedia. Jalankan migrasi terlebih dahulu.');
            return;
        }

        $inventory = app(CafeInventoryService::class);
        $actorId = User::whereIn('role', ['finance', 'superadmin', 'admin'])->orderBy('id')->value('id');

        // Target cabang cafe aktif (utamakan MERR / semua cabang is_cafe_enabled)
        $targetLocations = Location::withoutGlobalScopes()
            ->where('is_active', true)
            ->where('is_cafe_enabled', true)
            ->get();

        if ($targetLocations->isEmpty()) {
            $merr = Location::withoutGlobalScopes()
                ->where('is_active', true)
                ->whereRaw('LOWER(name) LIKE ?', ['%merr%'])
                ->first();
            if ($merr) {
                $targetLocations = collect([$merr]);
            }
        }

        // 1. Master Bahan Baku & Kemasan (Harga beli total & isi kemasan dari spreadsheet)
        $ingredientsSpec = [
            'Beans Fearless Awi Coffee' => [
                'unit' => 'gram',
                'purchase_unit' => 'pack',
                'conversion_factor' => 1000,
                'low_stock_threshold' => 180,
                'purchase_total_cost' => 160000,
            ],
            'Milk Greenfield' => [
                'unit' => 'ml',
                'purchase_unit' => 'karton',
                'conversion_factor' => 1000,
                'low_stock_threshold' => 500,
                'purchase_total_cost' => 32000,
            ],
            'Es Batu' => [
                'unit' => 'gram',
                'purchase_unit' => 'zak',
                'conversion_factor' => 10000,
                'low_stock_threshold' => 1000,
                'purchase_total_cost' => 7000,
            ],
            'Sirup Gula Aren Essenli' => [
                'unit' => 'ml',
                'purchase_unit' => 'botol',
                'conversion_factor' => 250,
                'low_stock_threshold' => 50,
                'purchase_total_cost' => 35000,
            ],
            'Sirup Butterscout Triesta' => [
                'unit' => 'ml',
                'purchase_unit' => 'botol',
                'conversion_factor' => 650,
                'low_stock_threshold' => 100,
                'purchase_total_cost' => 85000,
            ],
            'Sirup Caramel Trieste' => [
                'unit' => 'ml',
                'purchase_unit' => 'botol',
                'conversion_factor' => 650,
                'low_stock_threshold' => 100,
                'purchase_total_cost' => 85000,
            ],
            'Selai Nutella' => [
                'unit' => 'gram',
                'purchase_unit' => 'jar',
                'conversion_factor' => 1000,
                'low_stock_threshold' => 100,
                'purchase_total_cost' => 190000,
            ],
            'Crumble Topping' => [
                'unit' => 'gram',
                'purchase_unit' => 'pack',
                'conversion_factor' => 100,
                'low_stock_threshold' => 25,
                'purchase_total_cost' => 35000,
            ],
            'Heavy Cream' => [
                'unit' => 'gram',
                'purchase_unit' => 'pack',
                'conversion_factor' => 900,
                'low_stock_threshold' => 150,
                'purchase_total_cost' => 80000,
            ],
            'Sea Salt Himalaya' => [
                'unit' => 'gram',
                'purchase_unit' => 'pack',
                'conversion_factor' => 100,
                'low_stock_threshold' => 10,
                'purchase_total_cost' => 14500,
            ],
            'Gelas Plastic 14oz' => [
                'unit' => 'pcs',
                'purchase_unit' => 'pack',
                'conversion_factor' => 300,
                'low_stock_threshold' => 30,
                'purchase_total_cost' => 335000,
            ],
            'Sedotan' => [
                'unit' => 'pcs',
                'purchase_unit' => 'pack',
                'conversion_factor' => 50,
                'low_stock_threshold' => 10,
                'purchase_total_cost' => 3900,
            ],
        ];

        $ingredientModels = [];
        foreach ($ingredientsSpec as $name => $spec) {
            $existing = CafeIngredient::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
            if ($existing) {
                $existing->update([
                    'unit' => $spec['unit'],
                    'purchase_unit' => $spec['purchase_unit'],
                    'conversion_factor' => $spec['conversion_factor'],
                    'low_stock_threshold' => $spec['low_stock_threshold'],
                    'is_active' => true,
                ]);
                $ingredient = $existing;
            } else {
                $ingredient = CafeIngredient::create([
                    'name' => $name,
                    'unit' => $spec['unit'],
                    'purchase_unit' => $spec['purchase_unit'],
                    'conversion_factor' => $spec['conversion_factor'],
                    'low_stock_threshold' => $spec['low_stock_threshold'],
                    'is_active' => true,
                ]);
            }

            $ingredientModels[$name] = $ingredient;

            // Catat 1x pembelian awal per cabang cafe aktif agar stok & HPP langsung terbentuk (idempotent)
            foreach ($targetLocations as $loc) {
                $alreadySeeded = CafeStockMovement::where('location_id', $loc->id)
                    ->where('cafe_ingredient_id', $ingredient->id)
                    ->where('type', CafeStockMovement::TYPE_PURCHASE)
                    ->where('notes', self::SEEDER_NOTE)
                    ->exists();

                if (!$alreadySeeded) {
                    $inventory->recordPurchase(
                        (int) $loc->id,
                        (int) $ingredient->id,
                        (float) $spec['conversion_factor'],
                        (float) $spec['purchase_total_cost'],
                        'Supplier Awal (Seeder)',
                        self::SEEDER_NOTE,
                        $actorId ? (int) $actorId : null,
                        now(),
                        (float) $spec['low_stock_threshold']
                    );
                }
            }
        }

        // 2. 4 Menu Minuman Baru + Takaran Resep Gabungan (Base + Foam + Packaging)
        $menusSpec = [
            [
                'name' => 'Kopi Susu Gula Aren',
                'description' => 'Espresso Fearless Awi Coffee berpadu susu segar Greenfield, sirup gula aren pilihan, dan sentuhan heavy cream.',
                'price' => 20045,
                'hpp_factor_percent' => 5,
                'recipe' => [
                    'Beans Fearless Awi Coffee' => 18,
                    'Milk Greenfield' => 90,
                    'Es Batu' => 100,
                    'Sirup Gula Aren Essenli' => 15,
                    'Heavy Cream' => 10,
                    'Gelas Plastic 14oz' => 1,
                    'Sedotan' => 1,
                ],
            ],
            [
                'name' => 'Butterscout Sea Salt Latte',
                'description' => 'Latte creamy dengan sirup butterscout, sea salt himalaya foam lembut, dan crumble topping renyah.',
                'price' => 26000,
                'hpp_factor_percent' => 5,
                'recipe' => [
                    'Beans Fearless Awi Coffee' => 18,
                    'Milk Greenfield' => 100, // 90 ml base + 10 ml foam
                    'Es Batu' => 100,
                    'Sirup Butterscout Triesta' => 15,
                    'Crumble Topping' => 5,
                    'Heavy Cream' => 30, // 10 g base + 20 g foam
                    'Sea Salt Himalaya' => 1,
                    'Gelas Plastic 14oz' => 1,
                    'Sedotan' => 1,
                ],
            ],
            [
                'name' => 'Nutella Foam Latte',
                'description' => 'Perpaduan espresso, selai Nutella, caramel foam lembut, dan crumble topping.',
                'price' => 30000,
                'hpp_factor_percent' => 5,
                'recipe' => [
                    'Beans Fearless Awi Coffee' => 18,
                    'Milk Greenfield' => 100, // 90 ml base + 10 ml foam
                    'Es Batu' => 100,
                    'Selai Nutella' => 20,
                    'Crumble Topping' => 5,
                    'Heavy Cream' => 30, // 10 g base + 20 g foam
                    'Sirup Caramel Trieste' => 15,
                    'Gelas Plastic 14oz' => 1,
                    'Sedotan' => 1,
                ],
            ],
            [
                'name' => 'Butterscout Caramel Latte',
                'description' => 'Kopi susu spesial dengan kombinasi sirup butterscout, caramel foam, dan crumble topping.',
                'price' => 29050,
                'hpp_factor_percent' => 5,
                'recipe' => [
                    'Beans Fearless Awi Coffee' => 18,
                    'Milk Greenfield' => 100, // 90 ml base + 10 ml foam
                    'Es Batu' => 100,
                    'Sirup Butterscout Triesta' => 15,
                    'Crumble Topping' => 5,
                    'Heavy Cream' => 30, // 10 g base + 20 g foam
                    'Sirup Caramel Trieste' => 15,
                    'Gelas Plastic 14oz' => 1,
                    'Sedotan' => 1,
                ],
            ],
        ];

        $hasFactorCol = Schema::hasColumn('lunch_options', 'hpp_factor_percent');

        DB::transaction(function () use ($menusSpec, $ingredientModels, $hasFactorCol) {
            foreach ($menusSpec as $menuData) {
                $existingMenu = LunchOption::withoutGlobalScopes()
                    ->whereRaw('LOWER(name) = ?', [strtolower($menuData['name'])])
                    ->first();

                $attrs = [
                    'name' => $menuData['name'],
                    'category' => 'Minuman',
                    'description' => $menuData['description'],
                    'price' => $menuData['price'],
                    'is_available' => true,
                    'location_id' => null,
                ];
                if ($hasFactorCol) {
                    $attrs['hpp_factor_percent'] = $menuData['hpp_factor_percent'];
                }

                if ($existingMenu) {
                    $existingMenu->update($attrs);
                    $menu = $existingMenu;
                } else {
                    $menu = LunchOption::create($attrs);
                }

                $validIngredientIds = [];
                foreach ($menuData['recipe'] as $ingName => $qtyRequired) {
                    $ingredient = $ingredientModels[$ingName];
                    $validIngredientIds[] = $ingredient->id;

                    CafeMenuRecipe::updateOrCreate(
                        [
                            'lunch_option_id' => $menu->id,
                            'cafe_ingredient_id' => $ingredient->id,
                        ],
                        [
                            'quantity_required' => $qtyRequired,
                        ]
                    );
                }

                // Bersihkan bahan resep lama jika menu di-seed ulang
                CafeMenuRecipe::where('lunch_option_id', $menu->id)
                    ->whereNotIn('cafe_ingredient_id', $validIngredientIds)
                    ->delete();
            }
        });

        $this->command?->info('CafeNewDrinksSeeder selesai: 12 bahan baku & 4 menu minuman baru beserta resep + HPP berhasil di-seed.');
    }
}
