# Implementation Plan (`PRD.md`) — Setup Harga Layanan Khusus Finance

**Referensi:** [`PRODUCT_FINANCE_SERVICE_PRICES.md`](docs/PRODUCT_FINANCE_SERVICE_PRICES.md)  
**Prinsip Engineering:** Superpowers (Spec Before Code) + Ponytail (Reuse `service_prices`, Minimal Viable Diff) + Security Audit (Strict Role Guard & Anti-Manipulation)

---

## 1. Skema Database & Relasi
### A. Tabel Existing (Reuse)
* **`service_prices`** (sudah ada, `SoftDeletes` aktif):
  * Kolom utama: `location_id`, `room_id`, `room_type_id`, `service_category_id`, `duration_type`, `duration`, `base_price`, `coffee_break_option`, `coffee_break_price`, `deposit`.
  * Kolom audit existing yang tetap disinkronkan saat aksi Finance: `previous_price`, `request_status` (`approved`), `request_reason`, `reviewed_by`, `reviewed_by_user_id`, `reviewed_at`, `deleted_by_user_id`, `deletion_reason`, `restored_by_user_id`, `restored_at`, `restore_reason`.

### B. Tabel Baru (Audit Log Permanen)
* **`service_price_histories`** (`database/migrations/2026_12_04_090000_create_service_price_histories_table.php`):
  * `id` (bigIncrements)
  * `service_price_id` (unsignedBigInteger, indexed)
  * `location_id` (unsignedBigInteger, nullable, indexed)
  * `action` (`string(30)`: `created`, `updated`, `soft_deleted`, `restored`)
  * `old_base_price` (`decimal(14,2)`, nullable)
  * `new_base_price` (`decimal(14,2)`, nullable)
  * `old_deposit` (`decimal(14,2)`, nullable)
  * `new_deposit` (`decimal(14,2)`, nullable)
  * `old_coffee_break_price` (`decimal(14,2)`, nullable)
  * `new_coffee_break_price` (`decimal(14,2)`, nullable)
  * `reason` (`text`, nullable)
  * `changed_by_user_id` (`unsignedBigInteger`, nullable)
  * `changed_by_name` (`string(150)`, nullable)
  * `created_at` (`timestamp`, nullable)

---

## 2. Arsitektur Keamanan & Guard Ketat
1. **Strict Finance-Only Guard:**
   * Route grup `/admin/finance/service-prices` dilindungi `middleware(['auth', 'finance'])`.
   * Di dalam `FinanceServicePriceController::ensurePureFinance()`, verifikasi eksplisit:
     ```php
     abort_if(Auth::user()?->role !== 'finance', 403, 'Forbidden. Akses Setup Harga Layanan khusus untuk role Finance.');
     ```
   * Hasil: `admin` cabang (`403`), `superadmin` (`403`), `customer` (`403`), `finance` (`200`).
2. **Penutupan Celah Legacy `/admin/pricing`:**
   * Menambahkan `->middleware('finance')` pada route `/admin/pricing` dan `Route::prefix('pricing')` di [`routes/admin.php`](routes/admin.php#L238-L340) agar `admin` cabang tidak bisa memodifikasi harga lewat route lama.
3. **Integritas Data & Race Condition Safety:**
   * Seluruh operasi `store`, `update`, `destroy` (soft delete), dan `restore` dibungkus `DB::transaction(...)` dengan `lockForUpdate()` pada row `service_prices`.
   * Validasi server-side: `base_price >= 0`, `deposit >= 0`, `coffee_break_price >= 0`, `duration >= 1`, `reason` wajib diisi (min 3 karakter) pada `update`, `destroy`, dan `restore`.
   * Anti-duplikasi kombinasi tarif aktif `(location_id, room_id, room_type_id, service_category_id, duration_type, duration, deleted_at IS NULL)`.
   * Tidak pernah menyentuh tabel `transactions`, `invoices`, atau `contracts` (perubahan harga hanya berdampak pada checkout/booking baru).

---

## 3. Task Decomposition (File & Test Pinning)
1. **Task 1 — Migration & Model Audit Log:**
   * Buat `database/migrations/2026_12_04_090000_create_service_price_histories_table.php`
   * Buat `app/Models/ServicePriceHistory.php`
2. **Task 2 — Controller & Routes:**
   * Buat `app/Http/Controllers/Backend/Admin/FinanceServicePriceController.php` (`index`, `store`, `update`, `destroy`, `restore`)
   * Edit `routes/admin.php`: tambah grup `admin.finance.service-prices.*` + kunci grup `pricing` lama dengan `middleware('finance')`
3. **Task 3 — Sidebar & Halaman UI Finance (`Setup Harga Layanan`):**
   * Edit sidebar layout admin/finance: tambah menu **Setup Harga Layanan** (tampil hanya jika `Auth::user()?->role === 'finance'`)
   * Buat `resources/views/layouts/admin/finance-service-prices.blade.php` (3 kartu rekap, 3 tab: Tarif Aktif / Tarif Nonaktif / Riwayat Perubahan, filter & pagination, modal Edit dengan pratinjau selisih Rp/% & centang konfirmasi, zero uncompiled arbitrary Tailwind CSS)
4. **Task 4 — Verifikasi & Automated Feature Tests:**
   * Buat `tests/Feature/FinanceServicePriceTest.php`:
     * Uji `403 Forbidden` untuk `admin`, `superadmin`, `customer` pada semua endpoint baru & legacy `/admin/pricing`.
     * Uji `finance` melakukan `store`, `update` (wajib alasan + tercatat di `service_price_histories` & `previous_price`), `destroy` (soft delete), dan `restore`.
     * Uji validasi harga negatif (`422`), duplikasi tarif aktif (`422`), dan isolasi bahwa `transactions.gross_amount` eksisting tidak berubah.
   * Jalankan `php artisan migrate --force` di lokal dan `php artisan test tests/Feature/FinanceServicePriceTest.php`.
