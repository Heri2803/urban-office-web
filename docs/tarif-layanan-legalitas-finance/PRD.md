# Implementation Plan (PRD): Tarif Layanan Legalitas Finance/Superadmin & Sinkronisasi Invoice Manual

**Mengacu pada:** [`product.md`](docs/tarif-layanan-legalitas-finance/product.md)
**Prinsip Arsitektur (Ponytail):** Reuse tabel [`notaris_services`](app/Models/NotarisService.php) & logika CRUD [`Superadmin\NotarisController`](app/Http/Controllers/Backend/Superadmin/NotarisController.php), serta proteksi [`EnsureFinance`](app/Http/Middleware/EnsureFinance.php).

---

## 1. Skema Database & Sinkronisasi Data
- **Migrasi:** `database/migrations/2026_11_20_150000_add_show_in_manual_invoice_and_sync_tariffs_in_notaris_services.php`
  1. Menambah kolom `show_in_manual_invoice` (`boolean`, `default(false)`, indexed bersama `is_active`) pada `notaris_services` (pengecekan `Schema::hasColumn` agar aman/idempoten).
  2. Menyisipkan / memperbarui 11 item tarif resmi (`updateOrInsert` berbasis `code` agar tidak merusak `id`/FK historis) dengan `is_active = true` dan `show_in_manual_invoice = true`.
  3. Menandai `Jalan + VO` (`code = 'Perbaikan Jalan'`), `nib_oss`, dan `perizinan_perubahan` sebagai `is_active = false`, `show_in_manual_invoice = false`.
  4. Menyelaraskan `notaris_fee` dan `base_price` pada paket `*_vo` eksisting (`perorangan_vo`, `pendirian_pt_vo`, `pendirian_cv_vo`, `pendirian_pma_vo`) serta `show_in_manual_invoice = false`.
- **Model [`NotarisService`](app/Models/NotarisService.php):**
  - Tambahkan `'show_in_manual_invoice'` pada `$fillable` & `$casts` (`boolean`).
  - Tambahkan scope `scopeManualInvoiceAddons(Builder $query): Builder` (`where('is_active', true)->where('show_in_manual_invoice', true)`).

---

## 2. Otorisasi, Routes & Shared Service CRUD
- **Hak Akses:** Grup route `admin.notaris.*` pada [`routes/admin.php`](routes/admin.php#L505-L515) memakai middleware `'finance'` ([`EnsureFinance`](app/Http/Middleware/EnsureFinance.php)), yang hanya mengizinkan `finance` dan `superadmin`, dan otomatis merespon **`403 Forbidden`** bagi `admin` cabang serta `customer`.
- **Routes Baru pada `routes/admin.php` (prefix `/admin/notaris`, name `admin.notaris.`):**
  - `GET /services` → `FinanceNotarisController@services` (`admin.notaris.services`)
  - `POST /services` → `FinanceNotarisController@storeService` (`admin.notaris.services.store`)
  - `PUT /services/{id}` → `FinanceNotarisController@updateService` (`admin.notaris.services.update`)
  - `DELETE /services/{id}` → `FinanceNotarisController@destroyService` (`admin.notaris.services.destroy`)
  - `POST /services/{id}/toggle` → `FinanceNotarisController@toggleService` (`admin.notaris.services.toggle`)
- **Deduplikasi Logic (Ponytail):**
  - Ekstrak query list, master prices helper, validasi input layanan (`storeService`/`updateService` termasuk `show_in_manual_invoice`), toggle, dan delete-guard ke helper method di [`App\Services\NotarisService`](app/Services/NotarisService.php) (atau trait controller) agar [`FinanceNotarisController`](app/Http/Controllers/Backend/Admin/FinanceNotarisController.php) dan [`Superadmin\NotarisController`](app/Http/Controllers/Backend/Superadmin/NotarisController.php) berbagi 1 logika tanpa duplikasi.

---

## 3. Frontend UI Finance & Modal Invoice Manual
1. **Navigasi Finance Notaris:** Tambahkan tab ke-4 **Tarif Layanan Legalitas** di [`layouts/admin/notaris/header.blade.php`](resources/views/layouts/admin/notaris/header.blade.php) menuju `route('admin.notaris.services')`.
2. **Halaman Kelola Tarif Finance:** Buat [`layouts/admin/notaris/services.blade.php`](resources/views/layouts/admin/notaris/services.blade.php) mengikuti gaya desain kartu & tabel `layouts.admin` + modal Tambah/Edit (mendukung edit `base_price`, `official_fee`, `is_active`, dan checkbox `show_in_manual_invoice`).
3. **Update Halaman Superadmin:** Tambahkan checkbox & badge `Invoice Manual` pada [`layouts/superadmin/notaris/services.blade.php`](resources/views/layouts/superadmin/notaris/services.blade.php).
4. **Update Modal Invoice Manual & Validasi Backend:**
   - [`InvoiceController::getViewData()`](app/Http/Controllers/Backend/Admin/InvoiceController.php): ubah query `$bundlingNotarisServices` menggunakan `manualInvoiceAddons()` (`is_active = true && show_in_manual_invoice = true`). Penentuan `default_bundling_price`: jika `category === 'bundling' && notaris_fee > 0` gunakan `notaris_fee`, selain itu gunakan `base_price`.
   - [`InvoiceController::storeManual()`](app/Http/Controllers/Backend/Admin/InvoiceController.php) & [`LeaseService::create()`](app/Services/PrivateOffice/LeaseService.php): validasi `NotarisService` dengan `->where('is_active', true)->where('show_in_manual_invoice', true)` (tidak lagi dikunci hanya `category = 'bundling'`).
   - Pastikan label checkbox/judul di [`modal-invoice-manual.blade.php`](resources/views/layouts/admin/components/modal-invoice-manual.blade.php) mencerminkan layanan pendirian, perubahan akta, & NIB (`Tambahkan Bundling Pendirian / Layanan Legalitas`).

---

## 4. Rencana Task & Verifikasi Test
- **Task 1:** Migrasi `show_in_manual_invoice` + sinkronisasi 11 layanan resmi + update model [`NotarisService`](app/Models/NotarisService.php).
- **Task 2:** Deduplikasi logika CRUD di [`App\Services\NotarisService`](app/Services/NotarisService.php), integrasikan ke [`FinanceNotarisController`](app/Http/Controllers/Backend/Admin/FinanceNotarisController.php) & [`Superadmin\NotarisController`](app/Http/Controllers/Backend/Superadmin/NotarisController.php), tambah routes `admin.notaris.services.*`.
- **Task 3:** Buat view `layouts/admin/notaris/services.blade.php`, update `header.blade.php`, update `superadmin/notaris/services.blade.php`.
- **Task 4:** Update query & validasi di [`InvoiceController`](app/Http/Controllers/Backend/Admin/InvoiceController.php), [`LeaseService`](app/Services/PrivateOffice/LeaseService.php), dan label dropdown di [`modal-invoice-manual.blade.php`](resources/views/layouts/admin/components/modal-invoice-manual.blade.php).
- **Task 5 (Tests):** Tambah feature tests di [`ManualInvoiceBundlingTest.php`](tests/Feature/ManualInvoiceBundlingTest.php) dan test baru [`FinanceNotarisServiceCatalogTest.php`](tests/Feature/FinanceNotarisServiceCatalogTest.php) untuk memverifikasi:
  - `finance` dan `superadmin` bisa membuka `/admin/notaris/services`, mengubah harga PT PMA / PT Badan, toggle status, dan perubahan langsung tercermin di `/admin/invoices` serta `/legalitas`.
  - `admin` cabang & `customer` ditolak `403 Forbidden` pada route `/admin/notaris/services*`.
  - Layanan `akta` & `perizinan` (Perubahan PT, NIB, dll.) yang bertanda `show_in_manual_invoice = true` lolos validasi `storeManual()` VO maupun PO dan terhitung akurasinya di PDF & NotarisServiceRequest.
