<?php

namespace Database\Seeders;

use App\Models\CafeIngredient;
use App\Models\CafeIngredientStock;
use App\Models\CafeMenuRecipe;
use App\Models\CafeStockMovement;
use App\Models\Location;
use App\Models\LunchOption;
use App\Models\User;
use App\Services\CafeInventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder data operasional Cafe & Kitchen dari workbook Audit Penjualan Urban 20261202.xlsx:
 * - 67 bahan baku aktif (95 baris merah / non-cafe di sheet '01 Bahan' dikecualikan)
 * - Saldo stok awal dari kolom 'Stock Awal (1 nov)' diterapkan ke seluruh cabang cafe aktif
 * - 58 menu Cafe aktif (BEVERAGES, SNACK, FOOD, ADD ONs) beserta resep aktif (Opsi A)
 */
class CafeAuditExcelSeeder extends Seeder
{
    private const SEEDER_NOTE = '[Seeder: CafeAuditExcelSeeder] Stok awal (1 Nov) dari Audit Penjualan Urban';
    private const SEEDER_MASUK_NOTE = '[Seeder: CafeAuditExcelSeeder] Stock Masuk dari Audit Penjualan Urban';
    private const SEEDER_ADJUST_IN_NOTE = '[Seeder: CafeAuditExcelSeeder] Adjust (+) dari Audit Penjualan Urban';
    private const SEEDER_KELUAR_NOTE = '[Seeder: CafeAuditExcelSeeder] Stock Keluar (Terjual & Adjust) dari Audit Penjualan Urban';
    private const SEEDER_FISIK_NOTE = '[Seeder: CafeAuditExcelSeeder] Penyesuaian Stock Fisik (1 Des) dari Audit Penjualan Urban';

    public function run(): void
    {
        if (!Schema::hasTable('lunch_options') || !Schema::hasTable('cafe_ingredients')) {
            $this->command?->warn('Tabel cafe belum tersedia. Jalankan migrasi terlebih dahulu.');
            return;
        }

        $inventory = app(CafeInventoryService::class);
        $actorId = User::whereIn('role', ['finance', 'superadmin', 'admin'])->orderBy('id')->value('id');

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

        $ingredientsSpec = array (
  'Air Mineral Cleo' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'galon',
    'conversion_factor' => 19000.0,
    'low_stock_threshold' => 19000.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 1000.0,
    'masuk_cost' => 1026.32,
    'adjust_in' => 0.0,
    'stock_keluar' => 15000.0,
    'stock_fisik' => NULL,
  ),
  'Air Mineral Isi Ulang' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'galon',
    'conversion_factor' => 19000.0,
    'low_stock_threshold' => 38000.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 20000.0,
    'masuk_cost' => 8421.05,
    'adjust_in' => 0.0,
    'stock_keluar' => 300000.0,
    'stock_fisik' => 1000.0,
  ),
  'Air Mineral Klampis' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'galon',
    'conversion_factor' => 19000.0,
    'low_stock_threshold' => 38000.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 1.0,
    'masuk_cost' => 0.42,
    'adjust_in' => 0.0,
    'stock_keluar' => 38000.0,
    'stock_fisik' => NULL,
  ),
  'Air Mineral VIT' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'galon',
    'conversion_factor' => 19000.0,
    'low_stock_threshold' => 38000.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 31.0,
    'masuk_cost' => 22.84,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Ayam Asam Manis' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => NULL,
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Ayam Black Pepper' => 
  array (
    'unit' => 'porsi',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 5.0,
    'initial_stock' => 6.0,
    'initial_cost' => 72000.0,
    'stock_masuk' => 15.0,
    'masuk_cost' => 180000.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 21.0,
    'stock_fisik' => 8.0,
  ),
  'Ayam Kalio' => 
  array (
    'unit' => 'porsi',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 5.0,
    'initial_stock' => 2.0,
    'initial_cost' => 24000.0,
    'stock_masuk' => 15.0,
    'masuk_cost' => 180000.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 1.0,
    'stock_fisik' => NULL,
  ),
  'Ayam Teriyaki' => 
  array (
    'unit' => 'porsi',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 5.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 15.0,
    'masuk_cost' => 180000.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 10.0,
    'stock_fisik' => 12.0,
  ),
  'Daging Rendang' => 
  array (
    'unit' => 'porsi',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 5.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 6.0,
    'stock_fisik' => 1.0,
  ),
  'Baking Powder' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 45.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 67.0,
    'initial_cost' => 14888.89,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Bawang Bombay' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 500.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Beras' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'kg',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 1000.0,
    'initial_stock' => 3600.0,
    'initial_cost' => 57600.0,
    'stock_masuk' => 10000.0,
    'masuk_cost' => 160000.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 3700.0,
    'stock_fisik' => 3500.0,
  ),
  'Biang teh' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'l',
    'conversion_factor' => 3000.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 7500.0,
    'stock_fisik' => NULL,
  ),
  'Botol CU' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'botol',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Botol Lemon' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'botol',
    'conversion_factor' => 30.0,
    'low_stock_threshold' => 30.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Cable ties pengikat kantong' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 100.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 2.0,
  ),
  'Coffee Bean Lama' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 2707.0,
    'initial_cost' => 216560.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 2700.0,
  ),
  'Coffee Bean Awi coffe (fealess)' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 240.0,
    'low_stock_threshold' => 200.0,
    'initial_stock' => 890.0,
    'initial_cost' => 244750.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 371.0,
  ),
  'Cup Plastik' => 
  array (
    'unit' => 'cup',
    'purchase_unit' => 'pcs',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 2.0,
    'stock_fisik' => NULL,
  ),
  'Fiesta Chicken cheese lover' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 10.0,
    'low_stock_threshold' => 3.0,
    'initial_stock' => 7.0,
    'initial_cost' => 37100.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 7.0,
  ),
  'French Fries shoestring' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 2000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 1800.0,
    'initial_cost' => 52200.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 1000.0,
    'stock_fisik' => 1500.0,
  ),
  'Fresh Milk Pasteurisasi' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'carton',
    'conversion_factor' => 12000.0,
    'low_stock_threshold' => 3000.0,
    'initial_stock' => 510.0,
    'initial_cost' => 743.75,
    'stock_masuk' => 1920.0,
    'masuk_cost' => 2800.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Garam' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 250.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 200.0,
    'initial_cost' => 1600.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Gula bar/cair' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 980.0,
    'initial_cost' => 17150.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 400.0,
  ),
  'Gula Halus' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 500.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 370.0,
    'initial_cost' => 11100.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 370.0,
  ),
  'Gula meeting' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 464.0,
    'initial_cost' => 8120.0,
    'stock_masuk' => 3000.0,
    'masuk_cost' => 52500.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 1560.0,
    'stock_fisik' => 1385.0,
  ),
  'Gula office' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Ice Tube' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 5000.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 150.0,
    'stock_fisik' => NULL,
  ),
  'Liquid Creamer' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'pack',
    'conversion_factor' => 490.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 130.0,
    'initial_cost' => 3714.29,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Margarine FILMA/Forvita' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 200.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 240.0,
  ),
  'Minyak Goreng' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'pack',
    'conversion_factor' => 2000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 1000.0,
    'initial_cost' => 29000.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 483.0,
    'stock_fisik' => NULL,
  ),
  'Nasi' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 190.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 760.0,
    'initial_cost' => 4529.6,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 9200.0,
    'stock_fisik' => 1330.0,
  ),
  'Nasi goreng hongkong' => 
  array (
    'unit' => 'porsi',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 4.0,
    'initial_cost' => 50000.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 12.0,
    'stock_fisik' => 2.0,
  ),
  'Nescafe 2gr' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 10.0,
    'low_stock_threshold' => 100.0,
    'initial_stock' => 16.0,
    'initial_cost' => 9120.0,
    'stock_masuk' => 180.0,
    'masuk_cost' => 102600.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 27.0,
  ),
  'Nutella' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 250.0,
    'initial_stock' => 600.0,
    'initial_cost' => 85695.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 500.0,
  ),
  'Pack Takeaway' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pcs',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Paket lunch' => 
  array (
    'unit' => 'porsi',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Plastik Kresek PE Bening 20x40' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pcs',
    'conversion_factor' => 30.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Powder Creamer' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 4500.0,
    'initial_cost' => 135000.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 4500.0,
  ),
  'Powder Dark Choco' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 300.0,
    'initial_cost' => 18000.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 260.0,
  ),
  'Powder Matcha' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 280.0,
    'initial_cost' => 18480.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 227.0,
  ),
  'Powder Taro' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 500.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Saus sambal' => 
  array (
    'unit' => 'sachet',
    'purchase_unit' => 'pack',
    'conversion_factor' => 24.0,
    'low_stock_threshold' => 24.0,
    'initial_stock' => 20.0,
    'initial_cost' => 5666.67,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 4.0,
  ),
  'Saus Tomat' => 
  array (
    'unit' => 'sachet',
    'purchase_unit' => 'pack',
    'conversion_factor' => 24.0,
    'low_stock_threshold' => 24.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Selada' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pcs',
    'conversion_factor' => 250.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 185.0,
    'stock_fisik' => 100.0,
  ),
  'Simple Syrup' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'porsi',
    'conversion_factor' => 1750.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 10.0,
    'stock_fisik' => NULL,
  ),
  'Soda Charger' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 30.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 21.0,
    'initial_cost' => 46200.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 21.0,
  ),
  'Straw' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 300.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 2.0,
    'stock_fisik' => 186.0,
  ),
  'Syrup Gula Aren Delifru' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'botol',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 250.0,
    'initial_stock' => 577.0,
    'initial_cost' => 43275.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 534.0,
  ),
  'Syrup Lemon GKC' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'botol',
    'conversion_factor' => 640.0,
    'low_stock_threshold' => 250.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Syrup Lychee GKC/Marjan' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'botol',
    'conversion_factor' => 640.0,
    'low_stock_threshold' => 250.0,
    'initial_stock' => 200.0,
    'initial_cost' => 15625.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 35.0,
  ),
  'Syrup Strawberry GKC' => 
  array (
    'unit' => 'ml',
    'purchase_unit' => 'botol',
    'conversion_factor' => 640.0,
    'low_stock_threshold' => 250.0,
    'initial_stock' => 76.0,
    'initial_cost' => 5937.5,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 57.0,
  ),
  'Syrup Butterscotch' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => NULL,
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 722.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 576.0,
  ),
  'Syrup Caramel' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => NULL,
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 32.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 19.0,
  ),
  'Cramble' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => NULL,
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 190.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 178.0,
  ),
  'Teh Dandang' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 10.0,
    'low_stock_threshold' => 80.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 2.0,
    'masuk_cost' => 7200.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 3.0,
    'stock_fisik' => 1.0,
  ),
  'Teh Sariwangi Meeting' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => 'pack',
    'conversion_factor' => 100.0,
    'low_stock_threshold' => 50.0,
    'initial_stock' => 22.0,
    'initial_cost' => 5060.0,
    'stock_masuk' => 120.0,
    'masuk_cost' => 27600.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 115.0,
  ),
  'Telor' => 
  array (
    'unit' => 'butir',
    'purchase_unit' => 'butir',
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 3.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 25.0,
    'masuk_cost' => 62500.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 10.0,
    'stock_fisik' => 16.0,
  ),
  'Tepung bumbu serbaguna' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 500.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => NULL,
  ),
  'Tepung terigu' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 1000.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 189.0,
    'initial_cost' => 3024.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 189.0,
  ),
  'Tissue Hand Towel' => 
  array (
    'unit' => 'pack',
    'purchase_unit' => 'carton',
    'conversion_factor' => 20.0,
    'low_stock_threshold' => 53.0,
    'initial_stock' => 16.0,
    'initial_cost' => 91119.2,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 4.0,
  ),
  'Tissue Napkin Cocktail' => 
  array (
    'unit' => 'lembar',
    'purchase_unit' => 'pack',
    'conversion_factor' => 500.0,
    'low_stock_threshold' => 0.5,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 2.0,
    'stock_fisik' => NULL,
  ),
  'Tissue Roll' => 
  array (
    'unit' => 'roll',
    'purchase_unit' => 'carton',
    'conversion_factor' => 100.0,
    'low_stock_threshold' => 20.0,
    'initial_stock' => 96.0,
    'initial_cost' => 98880.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 15.0,
    'stock_fisik' => 70.0,
  ),
  'VIT 330 ml' => 
  array (
    'unit' => 'botol',
    'purchase_unit' => 'carton',
    'conversion_factor' => 24.0,
    'low_stock_threshold' => 48.0,
    'initial_stock' => 111.0,
    'initial_cost' => 138750.0,
    'stock_masuk' => 120.0,
    'masuk_cost' => 150000.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 107.0,
  ),
  'Wijen (topping tabur) hitam' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => 'pack',
    'conversion_factor' => 50.0,
    'low_stock_threshold' => 5.0,
    'initial_stock' => 40.0,
    'initial_cost' => 4800.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 18.0,
    'stock_fisik' => 33.0,
  ),
  'Wijen (topping tabur) putih' => 
  array (
    'unit' => 'pcs',
    'purchase_unit' => NULL,
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 227.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 0.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 216.0,
  ),
  'Whipping Cream' => 
  array (
    'unit' => 'gram',
    'purchase_unit' => NULL,
    'conversion_factor' => 1.0,
    'low_stock_threshold' => 0.0,
    'initial_stock' => 0.0,
    'initial_cost' => 0.0,
    'stock_masuk' => 500.0,
    'masuk_cost' => 0.0,
    'adjust_in' => 0.0,
    'stock_keluar' => 0.0,
    'stock_fisik' => 480.0,
  ),
);

        $ingredientModels = [];

        foreach ($ingredientsSpec as $name => $spec) {
            $existing = CafeIngredient::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
            $attrs = [
                'name' => $name,
                'unit' => $spec['unit'],
                'purchase_unit' => $spec['purchase_unit'],
                'conversion_factor' => $spec['conversion_factor'],
                'low_stock_threshold' => $spec['low_stock_threshold'],
                'is_active' => true,
            ];

            if ($existing) {
                $existing->update($attrs);
                $ingredient = $existing;
            } else {
                $ingredient = CafeIngredient::create($attrs);
            }

            $ingredientModels[$name] = $ingredient;

            foreach ($targetLocations as $loc) {
                $alreadySeeded = CafeStockMovement::where('location_id', $loc->id)
                    ->where('cafe_ingredient_id', $ingredient->id)
                    ->where('type', CafeStockMovement::TYPE_PURCHASE)
                    ->where('notes', self::SEEDER_NOTE)
                    ->exists();

                if (!$alreadySeeded) {
                    if ((float) $spec['initial_stock'] > 0) {
                        $inventory->recordPurchase(
                            (int) $loc->id,
                            (int) $ingredient->id,
                            (float) $spec['initial_stock'],
                            (float) $spec['initial_cost'],
                            'Stok Awal (1 Nov)',
                            self::SEEDER_NOTE,
                            $actorId ? (int) $actorId : null,
                            now(),
                            (float) $spec['low_stock_threshold']
                        );
                    } else {
                        CafeIngredientStock::firstOrCreate(
                            [
                                'location_id' => (int) $loc->id,
                                'cafe_ingredient_id' => (int) $ingredient->id,
                            ],
                            [
                                'current_stock' => 0,
                                'low_stock_threshold' => (float) $spec['low_stock_threshold'],
                            ]
                        );
                    }
                }

                // Stock Masuk (kolom J)
                if ((float) ($spec['stock_masuk'] ?? 0) > 0) {
                    $masukExists = CafeStockMovement::where('location_id', $loc->id)
                        ->where('cafe_ingredient_id', $ingredient->id)
                        ->where('type', CafeStockMovement::TYPE_PURCHASE)
                        ->where('notes', self::SEEDER_MASUK_NOTE)
                        ->exists();
                    if (!$masukExists) {
                        $inventory->recordPurchase(
                            (int) $loc->id,
                            (int) $ingredient->id,
                            (float) $spec['stock_masuk'],
                            (float) ($spec['masuk_cost'] ?? 0),
                            'Stock Masuk (Excel)',
                            self::SEEDER_MASUK_NOTE,
                            $actorId ? (int) $actorId : null,
                            now(),
                            (float) $spec['low_stock_threshold']
                        );
                    }
                }

                // Adjust (+) jika ada
                if ((float) ($spec['adjust_in'] ?? 0) > 0) {
                    $adjInExists = CafeStockMovement::where('location_id', $loc->id)
                        ->where('cafe_ingredient_id', $ingredient->id)
                        ->where('type', CafeStockMovement::TYPE_ADJUSTMENT_IN)
                        ->where('notes', self::SEEDER_ADJUST_IN_NOTE)
                        ->exists();
                    if (!$adjInExists) {
                        $inventory->adjustStock(
                            (int) $loc->id,
                            (int) $ingredient->id,
                            'in',
                            (float) $spec['adjust_in'],
                            self::SEEDER_ADJUST_IN_NOTE,
                            $actorId ? (int) $actorId : null,
                            (float) $spec['low_stock_threshold']
                        );
                    }
                }

                // Stock Keluar: Stock Terjual (kolom K) + Adjust (-) (kolom L)
                if ((float) ($spec['stock_keluar'] ?? 0) > 0) {
                    $keluarExists = CafeStockMovement::where('location_id', $loc->id)
                        ->where('cafe_ingredient_id', $ingredient->id)
                        ->where('type', CafeStockMovement::TYPE_ADJUSTMENT_OUT)
                        ->where('notes', self::SEEDER_KELUAR_NOTE)
                        ->exists();
                    if (!$keluarExists) {
                        $inventory->adjustStock(
                            (int) $loc->id,
                            (int) $ingredient->id,
                            'out',
                            (float) $spec['stock_keluar'],
                            self::SEEDER_KELUAR_NOTE,
                            $actorId ? (int) $actorId : null,
                            (float) $spec['low_stock_threshold']
                        );
                    }
                }

                // Penyamaan akhir ke Stock Fisik (1 des) (kolom Q) jika terisi di Excel
                if (array_key_exists('stock_fisik', $spec) && $spec['stock_fisik'] !== null) {
                    $fisikExists = CafeStockMovement::where('location_id', $loc->id)
                        ->where('cafe_ingredient_id', $ingredient->id)
                        ->where('notes', self::SEEDER_FISIK_NOTE)
                        ->exists();
                    if (!$fisikExists) {
                        $stockRow = CafeIngredientStock::where('location_id', $loc->id)
                            ->where('cafe_ingredient_id', $ingredient->id)
                            ->first();
                        $current = $stockRow ? (float) $stockRow->current_stock : 0.0;
                        $target = (float) $spec['stock_fisik'];
                        $diff = round($target - $current, 2);
                        if ($diff > 0) {
                            $inventory->adjustStock(
                                (int) $loc->id,
                                (int) $ingredient->id,
                                'in',
                                $diff,
                                self::SEEDER_FISIK_NOTE,
                                $actorId ? (int) $actorId : null,
                                (float) $spec['low_stock_threshold']
                            );
                        } elseif ($diff < 0) {
                            $inventory->adjustStock(
                                (int) $loc->id,
                                (int) $ingredient->id,
                                'out',
                                abs($diff),
                                self::SEEDER_FISIK_NOTE,
                                $actorId ? (int) $actorId : null,
                                (float) $spec['low_stock_threshold']
                            );
                        }
                    }
                }
            }
        }

        $menusSpec = array (
  0 => 
  array (
    'name' => 'Americano',
    'category' => 'minuman',
    'price' => 17000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 210.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  1 => 
  array (
    'name' => 'Banana Milkshake',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fresh Milk Pasteurisasi' => 150.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Powder Creamer' => 10.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  2 => 
  array (
    'name' => 'Cappucino',
    'category' => 'minuman',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 60.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Simple Syrup' => 20.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  3 => 
  array (
    'name' => 'Chicken Cheese Lover',
    'category' => 'snack',
    'price' => 36000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fiesta Chicken cheese lover' => 3.0,
      'French Fries shoestring' => 100.0,
      'Minyak Goreng' => 3.0,
      'Saus sambal' => 1.0,
      'Saus Tomat' => 1.0,
      'Pack Takeaway' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  4 => 
  array (
    'name' => 'Chicken Pok - Pok',
    'category' => 'snack',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Minyak Goreng' => 3.0,
      'Saus sambal' => 1.0,
      'Saus Tomat' => 1.0,
      'Pack Takeaway' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  5 => 
  array (
    'name' => 'Choco Banana',
    'category' => 'minuman',
    'price' => 16000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fresh Milk Pasteurisasi' => 150.0,
      'Powder Dark Choco' => 30.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  6 => 
  array (
    'name' => 'Choco Mint',
    'category' => 'minuman',
    'price' => 16000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fresh Milk Pasteurisasi' => 150.0,
      'Powder Dark Choco' => 15.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  7 => 
  array (
    'name' => 'Choco Regal',
    'category' => 'minuman',
    'price' => 16000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fresh Milk Pasteurisasi' => 150.0,
      'Powder Dark Choco' => 30.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  8 => 
  array (
    'name' => 'Chocolate Milkshake',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fresh Milk Pasteurisasi' => 150.0,
      'Powder Dark Choco' => 30.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Powder Creamer' => 10.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  9 => 
  array (
    'name' => 'Cocoffee',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral VIT' => 30.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  10 => 
  array (
    'name' => 'Coffee Latte',
    'category' => 'minuman',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 30.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Simple Syrup' => 20.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  11 => 
  array (
    'name' => 'Coffee Vietnam Drip',
    'category' => 'minuman',
    'price' => 22000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 170.0,
      'Liquid Creamer' => 30.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  12 => 
  array (
    'name' => 'French Fries (small)',
    'category' => 'snack',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'French Fries shoestring' => 150.0,
      'Minyak Goreng' => 3.0,
      'Saus sambal' => 1.0,
      'Saus Tomat' => 1.0,
      'Pack Takeaway' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Garam' => 2.0,
    ),
  ),
  13 => 
  array (
    'name' => 'French Fries (big)',
    'category' => 'snack',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'French Fries shoestring' => 200.0,
      'Minyak Goreng' => 3.0,
      'Saus sambal' => 1.0,
      'Saus Tomat' => 1.0,
      'Pack Takeaway' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Garam' => 2.0,
    ),
  ),
  14 => 
  array (
    'name' => 'FrezMie Smoked Beef',
    'category' => 'makanan',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Selada' => 5.0,
      'Cable ties pengikat kantong' => 1.0,
      'Pack Takeaway' => 1.0,
    ),
  ),
  15 => 
  array (
    'name' => 'FrezMie Telur',
    'category' => 'makanan',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Telor' => 1.0,
      'Selada' => 5.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  16 => 
  array (
    'name' => 'Gula Aren Coffee',
    'category' => 'minuman',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Syrup Gula Aren Delifru' => 30.0,
      'Air Mineral Cleo' => 60.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Ice Tube' => 75.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  17 => 
  array (
    'name' => 'Hot Milk Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Powder Creamer' => 10.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  18 => 
  array (
    'name' => 'Hot Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Simple Syrup' => 30.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  19 => 
  array (
    'name' => 'Ice Lemon Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Ice Tube' => 150.0,
      'Biang teh' => 150.0,
      'Straw' => 1.0,
      'Syrup Lemon GKC' => 10.0,
      'Simple Syrup' => 20.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  20 => 
  array (
    'name' => 'Ice Lychee Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Ice Tube' => 150.0,
      'Biang teh' => 150.0,
      'Straw' => 1.0,
      'Simple Syrup' => 10.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  21 => 
  array (
    'name' => 'Ice Milk Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Ice Tube' => 150.0,
      'Powder Creamer' => 20.0,
      'Simple Syrup' => 30.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  22 => 
  array (
    'name' => 'Ice Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Ice Tube' => 100.0,
      'Straw' => 1.0,
      'Simple Syrup' => 30.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  23 => 
  array (
    'name' => 'Katsu Asam Manis',
    'category' => 'makanan',
    'price' => 22000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi' => 190.0,
      'Minyak Goreng' => 10.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  24 => 
  array (
    'name' => 'Katsu Barbeque',
    'category' => 'makanan',
    'price' => 22000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi' => 190.0,
      'Minyak Goreng' => 10.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  25 => 
  array (
    'name' => 'Katsu Bulgogi',
    'category' => 'makanan',
    'price' => 22000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi' => 190.0,
      'Minyak Goreng' => 10.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  26 => 
  array (
    'name' => 'Katsu Teriyaki',
    'category' => 'makanan',
    'price' => 22000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi' => 190.0,
      'Minyak Goreng' => 10.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  27 => 
  array (
    'name' => 'Kopi Susu Pandan',
    'category' => 'minuman',
    'price' => 16000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Simple Syrup' => 10.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  28 => 
  array (
    'name' => 'Lemon Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Syrup Lemon GKC' => 10.0,
      'Simple Syrup' => 20.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  29 => 
  array (
    'name' => 'Long Black',
    'category' => 'minuman',
    'price' => 17000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 60.0,
      'Air Mineral VIT' => 150.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  30 => 
  array (
    'name' => 'Lychee Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Straw' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  31 => 
  array (
    'name' => 'Matcha Latte',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Powder Matcha' => 30.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  32 => 
  array (
    'name' => 'Mineral Water',
    'category' => 'makanan',
    'price' => 8000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'VIT 330 ml' => 1.0,
    ),
  ),
  33 => 
  array (
    'name' => 'Mint Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Ice Tube' => 100.0,
      'Straw' => 1.0,
      'Simple Syrup' => 10.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  34 => 
  array (
    'name' => 'Nasi Goreng Hongkong',
    'category' => 'makanan',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi goreng hongkong' => 1.0,
      'Telor' => 1.0,
      'Pack Takeaway' => 1.0,
    ),
  ),
  35 => 
  array (
    'name' => 'Nutella Latte',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nutella' => 30.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Simple Syrup' => 20.0,
      'Ice Tube' => 150.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  36 => 
  array (
    'name' => 'Omurice (nasi goreng urban)',
    'category' => 'makanan',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi goreng hongkong' => 1.0,
      'Telor' => 1.0,
      'Pack Takeaway' => 1.0,
    ),
  ),
  37 => 
  array (
    'name' => 'Onion Ring',
    'category' => 'snack',
    'price' => 18000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Bawang Bombay' => 80.0,
      'Tepung bumbu serbaguna' => 60.0,
      'Minyak Goreng' => 3.0,
      'Saus sambal' => 1.0,
      'Saus Tomat' => 1.0,
      'Pack Takeaway' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Garam' => 1.0,
    ),
  ),
  38 => 
  array (
    'name' => 'Pandanus',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 180.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  39 => 
  array (
    'name' => 'Popcorn Chicken',
    'category' => 'snack',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Minyak Goreng' => 10.0,
      'Saus sambal' => 1.0,
      'Saus Tomat' => 1.0,
      'Pack Takeaway' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Garam' => 2.0,
    ),
  ),
  40 => 
  array (
    'name' => 'Single Origin - Aeropress',
    'category' => 'minuman',
    'price' => 24000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 225.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Straw' => 1.0,
    ),
  ),
  41 => 
  array (
    'name' => 'Single Origin - French Press',
    'category' => 'minuman',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 150.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Straw' => 1.0,
    ),
  ),
  42 => 
  array (
    'name' => 'Sparkling Lemon',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Soda Charger' => 1.0,
      'Syrup Lemon GKC' => 25.0,
      'Simple Syrup' => 15.0,
      'Air Mineral VIT' => 100.0,
      'Ice Tube' => 150.0,
      'Straw' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  43 => 
  array (
    'name' => 'Strawberry Milkshake',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Fresh Milk Pasteurisasi' => 150.0,
      'Syrup Strawberry GKC' => 20.0,
      'Ice Tube' => 150.0,
      'Simple Syrup' => 20.0,
      'Powder Creamer' => 10.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  44 => 
  array (
    'name' => 'Strawberry Tea',
    'category' => 'minuman',
    'price' => 13000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Biang teh' => 150.0,
      'Syrup Strawberry GKC' => 20.0,
      'Simple Syrup' => 10.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Straw' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  45 => 
  array (
    'name' => 'Sweet Berry',
    'category' => 'minuman',
    'price' => 17000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Soda Charger' => 100.0,
      'Simple Syrup' => 15.0,
      'Air Mineral VIT' => 100.0,
      'Straw' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  46 => 
  array (
    'name' => 'Taro Latte',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Powder Taro' => 30.0,
      'Air Mineral VIT' => 60.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Ice Tube' => 100.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  47 => 
  array (
    'name' => 'Tropical Breze',
    'category' => 'minuman',
    'price' => 14000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Syrup Lemon GKC' => 10.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  48 => 
  array (
    'name' => 'V60',
    'category' => 'minuman',
    'price' => 22000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 225.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Straw' => 1.0,
    ),
  ),
  49 => 
  array (
    'name' => 'Chicken Black Pepper',
    'category' => 'makanan',
    'price' => 25000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Ayam Black Pepper' => 1.0,
      'Nasi' => 190.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  50 => 
  array (
    'name' => 'Chicken Teriyaki',
    'category' => 'makanan',
    'price' => 25000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Ayam Teriyaki' => 1.0,
      'Nasi' => 190.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  51 => 
  array (
    'name' => 'Ayam Kalio',
    'category' => 'makanan',
    'price' => 25000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Ayam Kalio' => 1.0,
      'Nasi' => 190.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  52 => 
  array (
    'name' => 'Ayam Rendang',
    'category' => 'makanan',
    'price' => 25000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Nasi' => 190.0,
      'Pack Takeaway' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
    ),
  ),
  53 => 
  array (
    'name' => 'Choco Mug Cake',
    'category' => 'snack',
    'price' => 7000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Tepung terigu' => 30.0,
      'Gula Halus' => 20.0,
      'Powder Dark Choco' => 10.0,
      'Baking Powder' => 1.0,
      'Fresh Milk Pasteurisasi' => 45.0,
    ),
  ),
  54 => 
  array (
    'name' => 'Single Espresso',
    'category' => 'minuman',
    'price' => 16000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 60.0,
      'Tissue Napkin Cocktail' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  55 => 
  array (
    'name' => 'Sparkling Strawberry',
    'category' => 'minuman',
    'price' => 15000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Soda Charger' => 1.0,
      'Syrup Lemon GKC' => 10.0,
      'Syrup Strawberry GKC' => 20.0,
      'Air Mineral VIT' => 150.0,
      'Ice Tube' => 150.0,
      'Straw' => 1.0,
      'Cable ties pengikat kantong' => 1.0,
      'Cup Plastik' => 1.0,
    ),
  ),
  56 => 
  array (
    'name' => 'Americano Lemon',
    'category' => 'minuman',
    'price' => 17000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Air Mineral Cleo' => 210.0,
      'Syrup Lemon GKC' => 10.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
  57 => 
  array (
    'name' => 'Strawberry Latte',
    'category' => 'minuman',
    'price' => 20000.0,
    'hpp_factor_percent' => 5.0,
    'recipe' => 
    array (
      'Syrup Strawberry GKC' => 10.0,
      'Air Mineral Cleo' => 60.0,
      'Fresh Milk Pasteurisasi' => 150.0,
      'Ice Tube' => 75.0,
      'Straw' => 1.0,
      'Tissue Napkin Cocktail' => 1.0,
    ),
  ),
);

        $hasFactorCol = Schema::hasColumn('lunch_options', 'hpp_factor_percent');

        DB::transaction(function () use ($menusSpec, $ingredientModels, $hasFactorCol) {
            foreach ($menusSpec as $menuData) {
                $existingMenu = LunchOption::withoutGlobalScopes()
                    ->whereRaw('LOWER(name) = ?', [strtolower($menuData['name'])])
                    ->first();

                $attrs = [
                    'name' => $menuData['name'],
                    'category' => $menuData['category'],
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
                    if (!isset($ingredientModels[$ingName])) {
                        continue;
                    }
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

                CafeMenuRecipe::where('lunch_option_id', $menu->id)
                    ->whereNotIn('cafe_ingredient_id', $validIngredientIds)
                    ->delete();
            }
        });

        $this->command?->info(sprintf(
            'CafeAuditExcelSeeder selesai: %d bahan baku aktif & %d menu cafe di-seed ke %d cabang aktif.',
            count($ingredientsSpec),
            count($menusSpec),
            $targetLocations->count()
        ));
    }
}