# PRD & Technical Implementation Plan — Cafe Purchasing, Resep, & Antrean Dapur

**Status:** Draft (Menunggu Persetujuan User)  
**Tanggal:** 24 November 2026  
**Mengacu pada:** [product.md](docs/cafe-inventory-recipe-and-kitchen-flow/product.md)

---

## 1. Arsitektur Database (1 Migrasi Terpadu)

File migrasi baru: `database/migrations/2026_11_24_170000_create_cafe_inventory_and_kitchen_tables.php`

### 1.1 `cafe_ingredients` (Master Bahan Baku)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `name` | `string(120)` | Unique, nama bahan baku (misal `Fresh Milk`, `Espresso Beans`) |
| `unit` | `string(20)` | Satuan dasar: `gram`, `ml`, `pcs` |
| `low_stock_threshold` | `decimal(12,2)` default `0` | Batas default peringatan stok menipis |
| `is_active` | `boolean` default `true` | Status aktif bahan |
| `timestamps` | `timestamps` | |

### 1.2 `cafe_ingredient_stocks` (Saldo Stok per Cabang)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `location_id` | `unsignedBigInteger` | FK → `locations.id` (cascadeOnDelete) |
| `cafe_ingredient_id` | `unsignedBigInteger` | FK → `cafe_ingredients.id` (cascadeOnDelete) |
| `current_stock` | `decimal(12,2)` default `0` | Saldo stok aktual cabang |
| `low_stock_threshold` | `decimal(12,2)` nullable | Override batas menipis per cabang (null → pakai master) |
| `timestamps` | `timestamps` | |
| **Unique** | `(location_id, cafe_ingredient_id)` | 1 saldo per bahan per cabang |

### 1.3 `cafe_stock_movements` (Ledger Purchasing, Opname, & Pemotongan Pesanan)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `location_id` | `unsignedBigInteger` | FK → `locations.id` |
| `cafe_ingredient_id` | `unsignedBigInteger` | FK → `cafe_ingredients.id` |
| `type` | `string(30)` | `purchase`, `adjustment_in`, `adjustment_out`, `order_deduction` |
| `quantity` | `decimal(12,2)` | Jumlah absolut positif (`> 0`) |
| `stock_after` | `decimal(12,2)` | Snapshot saldo setelah transaksi |
| `total_cost` | `decimal(14,2)` nullable | Total biaya beli (khusus `purchase`) |
| `supplier_name` | `string(150)` nullable | Nama supplier/toko (opsional) |
| `transaction_id` | `unsignedBigInteger` nullable | FK → `transactions.id` (khusus `order_deduction`) |
| `notes` | `text` nullable | Catatan pembelian/opname |
| `moved_at` | `timestamp` | Tanggal pembelian / mutasi |
| `created_by` | `unsignedBigInteger` nullable | FK → `users.id` |
| `timestamps` | `timestamps` | |
| **Unique** | `(transaction_id, cafe_ingredient_id, type)` | Guard idempotensi: webhook ganda tidak mungkin memotong stok 2x |

### 1.4 `cafe_menu_recipes` (Resep / BOM per Menu)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `lunch_option_id` | `unsignedBigInteger` | FK → `lunch_options.id` (cascadeOnDelete) |
| `cafe_ingredient_id` | `unsignedBigInteger` | FK → `cafe_ingredients.id` (cascadeOnDelete) |
| `quantity_required` | `decimal(12,2)` | Takaran bahan per 1 porsi (`> 0`) |
| `timestamps` | `timestamps` | |
| **Unique** | `(lunch_option_id, cafe_ingredient_id)` | 1 baris per bahan per menu |

### 1.5 Kolom Baru pada `transactions`
- `cafe_kitchen_status`: `string(20) nullable index` (`unprocessed`, `processing`, `completed`).

---

## 2. State Machine & Aturan Bisnis

### 2.1 Kalkulasi Sisa Porsi (`CafeInventoryService`)
Untuk sebuah `LunchOption` pada `location_id`:
- Jika menu **tidak memiliki baris resep** di `cafe_menu_recipes`:
  - `has_recipe = false`, `remaining_portions = null`, `is_sold_out = false`, `is_low_stock = false`.
  - Ketersediaan di customer hanya mengikuti `$menu->is_available`.
- Jika menu **memiliki resep** (1 atau lebih bahan):
  - Untuk setiap item resep: `stock = current_stock` di `cafe_ingredient_stocks` (default `0` jika belum ada record).
  - `portions_for_ingredient = (int) floor($stock / $recipe->quantity_required)` (minimal `0`).
  - `remaining_portions = min(portions_for_ingredient)`.
  - `is_sold_out = ($remaining_portions <= 0)`.
  - `is_low_stock = (!$is_sold_out) && ($remaining_portions <= 5 || ada bahan resep dengan $stock <= effective_threshold)`.
  - Ketersediaan efektif di customer: `$menu->is_available && !$is_sold_out`.

### 2.2 Validasi Keranjang Checkout & Pemotongan Stok Atomik
1. **Saat `POST /dashboard/cafe/checkout`:**
   - Agregasi total kebutuhan tiap `cafe_ingredient_id` dari seluruh item keranjang (`sum(qty * quantity_required)`).
   - Bandingkan dengan `current_stock` cabang terpilih; jika ada bahan yang kurang → return `422` dengan pesan jelas (*"Stok bahan untuk menu ... tidak mencukupi (tersisa X porsi)."*).
2. **Saat `TransactionSettled` (Listener `DeductCafeStockOnSettlement`):**
   - Guard: hanya proses jika `$transaction->room_type === 'Cafe Order'`.
   - Di dalam `DB::transaction()`:
     - Set `cafe_kitchen_status = 'unprocessed'` jika masih `null`.
     - Load `$transaction->lunches` beserta resepnya, agregasi kebutuhan per `cafe_ingredient_id`.
     - Lock baris `cafe_ingredient_stocks` (`lockForUpdate()`); cek apakah sudah ada `cafe_stock_movements` dengan `(transaction_id, cafe_ingredient_id, type = 'order_deduction')` → jika sudah ada, *skip* (idempoten!).
     - Kurangi `current_stock = max(0, current_stock - needed)` dan catat 1 baris `cafe_stock_movements` bertipe `order_deduction`.

### 2.3 State Machine Antrean Dapur (`cafe_kitchen_status`)
- `null` / `unprocessed` → `processing` (tombol **Proses Pesanan**)
- `processing` → `completed` (tombol **Tandai Selesai**)
- Guard backend: hanya pesanan dengan `room_type = 'Cafe Order'` dan `status = 'settlement'` yang boleh diubah status dapurnya (`422` bila masih `pending`/`expire`).

---

## 3. Matriks Keamanan & Isolasi Multi-Cabang (`ScopesByLocation`)

| Endpoint | Role `admin` | Role `finance` / `superadmin` |
|---|---|---|
| `POST /admin/cafe-menu/ingredients` | Boleh tambah master bahan | Boleh |
| `POST /admin/cafe-menu/purchases` | Wajib `location_id === user.location_id` (403 bila cabang lain) | Boleh pilih cabang manapun |
| `POST /admin/cafe-menu/stocks/adjust` | Wajib `location_id === user.location_id` (403 bila cabang lain) | Boleh pilih cabang manapun |
| `POST /admin/cafe-menu/{menu}/recipes` | Hanya menu cabangnya sendiri (**403 pada Menu Global & cabang lain**) | Boleh semua menu termasuk Global |
| `POST /admin/cafe-menu/orders/{transaction}/kitchen-status` | Hanya pesanan cabangnya sendiri (**403 pada cabang lain**) | Boleh semua cabang |

---

## 4. Rencana Eksekusi Bertahap (Task Decomposition)

### Task 1 — Migrasi, Model, & `CafeInventoryService` + Settlement Listener
- **File baru:**
  - `database/migrations/2026_11_24_170000_create_cafe_inventory_and_kitchen_tables.php`
  - `app/Models/CafeIngredient.php`
  - `app/Models/CafeIngredientStock.php`
  - `app/Models/CafeStockMovement.php`
  - `app/Models/CafeMenuRecipe.php`
  - `app/Services/CafeInventoryService.php`
  - `app/Listeners/DeductCafeStockOnSettlement.php`
- **File diubah:**
  - `app/Models/LunchOption.php` (relasi `recipes()`)
  - `app/Models/Transaction.php` (tambah `cafe_kitchen_status` ke `$fillable`)
  - `app/Providers/EventServiceProvider.php` (daftarkan `DeductCafeStockOnSettlement` pada `TransactionSettled`)

### Task 2 — Integrasi Checkout Customer & Endpoints Admin (Purchasing, Resep, Kitchen Queue)
- **File diubah:**
  - `routes/admin.php` (tambah route `ingredients.store`, `purchases.store`, `stocks.adjust`, `recipes.sync`, `orders.kitchen-status`)
  - `app/Http/Controllers/Booking/CafeOrderController.php` (enrich `$menus` dengan `remaining_portions`, `effective_available`, `is_sold_out` + validasi total bahan keranjang di `checkout()`)
  - `app/Http/Controllers/Backend/Admin/AdminCafeMenuController.php` (tambah tab `purchasing`, data stok & low-stock count, data resep, section antrean dapur di tab `orders`, serta handler endpoint baru dengan guard `ScopesByLocation`)

### Task 3 — Pembaruan UI Admin & Customer
- **File diubah:**
  - `resources/views/layouts/admin/cafe-menu.blade.php`:
    - Tambah tab ke-3: **Purchasing & Stok Bahan** (dengan badge jumlah bahan menipis/habis, form tambah bahan, form input purchasing, modal opname stok, tabel stok per cabang + riwayat mutasi).
    - Di tab **Katalog Menu & Sakelar**: tampilkan badge **`Sisa X porsi`** / **`Hampir Habis`** / **`Stok Habis (0 porsi)`** dan tombol + modal **Atur Resep** (read-only bagi Admin Cabang untuk Menu Global).
    - Di tab **Pesanan Cafe Masuk**: tambah sub-filter/section **Belum Diproses**, **Sedang Diproses**, **Selesai**, dan **Menunggu Bayar**, lengkap dengan tombol aksi 1-klik (`Proses Pesanan` / `Tandai Selesai`).
  - `resources/views/layouts/dashboard/cafe.blade.php` (gunakan `effective_available` / tampilkan badge `Habis / Sold Out` jika `remaining_portions === 0`).
  - `resources/views/layouts/dashboard/history.blade.php` (sembunyikan tombol `Ubah Jadwal` & `Perpanjang Sewa` untuk `room_type === 'Cafe Order'`).

### Task 4 — Automated Tests, Build, Verification, & Update `AGENTS.md`
- **File baru / diubah:**
  - `tests/Feature/CafeInventoryRecipeAndKitchenTest.php` (uji resep global lintas cabang, kalkulasi sisa porsi & low-stock, auto sold-out customer + validasi keranjang lintas menu berbagi bahan, auto-deduct idempoten saat `TransactionSettled`, isolasi 403 Admin Cabang pada purchasing/resep global/status dapur cabang lain, dan penyembunyian tombol sewa di history).
  - Jalankan `php -l`, `php artisan test --fail-on-warning --fail-on-risky`, `npm.cmd run build`, `php artisan view:cache`.
  - Perbarui `AGENTS.md` Seksi 5 dengan guardrail baru.
  - Commit & push seluruh rangkaian perubahan Cafe ke repository.
