# Implementation Plan (PRD): Layanan Domisili & NPWP + Unified Add-on Bundling Invoice

**Status:** Disetujui pada 23 November 2026 (Fase 2)  
**Acuan Spesifikasi:** [product.md](product.md)

---

## 1. Prinsip Arsitektur (Ponytail, Bug Hunter, Security Audit)

- **Reuse Tanpa Tabel Baru:**
  - Katalog layanan memakai tabel `notaris_services` (`show_in_manual_invoice = true`).
  - Invoice Add-on Terpisah memakai tabel `transactions` (kolom `parent_id`, `bundling_notaris_service_id`, `bundling_amount`, `bundling_use_notaris_partner`, `expired_at` yang **sudah ada**) + `invoices` + `notaris_service_requests`. **Tidak ada tabel atau kolom transaksi baru.**
- **Data & Financial Integrity:**
  - Seluruh aksi mutasi (`updateBundling`, `createStandaloneAddonInvoice`) dibungkus `DB::transaction()` + `Invoice::lockForUpdate()`.
  - Nilai `gross_amount` invoice `settlement` maupun transaksi online dengan `snap_token` terkunci dari mutasi langsung.
  - Otorisasi cabang `ScopesByLocation` ditegakkan pada kedua endpoint baru (`admin` terkunci `location_id`, `finance`/`superadmin` bypass).
- **UI & Compiled CSS Safety:**
  - Panel terpadu berada di `modal-invoice-detail.blade.php` menggunakan komponen utility Tailwind standar yang sudah tersedia di manifest Vite aktif.

---

## 2. Task Decomposition & File Pinning

### Task 1: Migrasi Katalog Layanan Legalitas Baru (`Pengurusan Domisili` & `Perubahan NPWP`)
- **Files to create:**
  - `database/migrations/2026_11_23_120000_add_domisili_and_npwp_to_notaris_services_table.php`:
    - Idempoten (`updateOrInsert` berdasarkan `code`) menambahkan:
      - `pengurusan_domisili` (`Pengurusan Domisili`, `category = 'perizinan'`, `base_price = 500000`, `is_active = true`, `show_in_manual_invoice = true`)
      - `perubahan_npwp` (`Perubahan NPWP`, `category = 'perizinan'`, `base_price = 1000000`, `is_active = true`, `show_in_manual_invoice = true`)
- **Note:** Juga memastikan fallback test di `ManualInvoiceTestCase` / test baru tetap teruji.

### Task 2: Layanan Domain & Endpoint Backend Unified Add-on Bundling
- **Files to modify:**
  - `app/Services/NotarisService.php`:
    - Tambah helper idempoten untuk menyinkronkan / menghapus draft `NotarisServiceRequest` ketika bundling invoice `pending` ditambah, diubah, atau dihapus sebelum settlement (`syncManualBundlingRequest()` & `removeUnpaidManualBundlingRequest()` — hanya menghapus bila masih `PAYMENT_UNPAID` & belum dibayar!).
  - `app/Models/Invoice.php`:
    - Dukung kode tipe `'Layanan Legalitas' => 'LEG'` pada `getRoomTypeCode()`.
  - `app/Http/Controllers/Backend/Admin/InvoiceController.php`:
    - Di `show()`: sertakan metadata add-on bundling pada payload JSON (`can_update_pending_bundling`, `can_create_addon_invoice`, `bundling_update_url`, `addon_invoice_url`, `current_bundling` detail layanan + notaris profile terpilih, serta info bila merupakan `Layanan Legalitas` add-on).
    - Tambah method `updatePendingBundling(Request $request, Invoice $invoice)`:
      - Validasi role (`admin` scoped `location_id` / `finance` / `superadmin`), `lockForUpdate()`, status invoice & transaksi `pending`, `isManual()`, bukan `Layanan Legalitas` standalone, bukan renewal (`!is_renewal`), dan bila PO harus Termin 1 yang belum dibayar.
      - Mendukung aksi `action = save | remove`.
      - Hitung ulang `gross_amount = baseGrossWithoutOldBundling + newBundlingAmount`, sinkronkan PO Termin 1 (`po_lease_installments` & `contracts.po_snapshot`) bila PO, serta sinkronkan draft `NotarisServiceRequest` bila Rekanan Notaris.
    - Tambah method `storeAddonInvoice(Request $request, Invoice $invoice)`:
      - Validasi role (`admin` scoped `location_id` / `finance`), `lockForUpdate()`, status invoice sumber `pending` atau `settlement` (bukan `expired`/`cancel`, dan lokasi terotorisasi).
      - Buat transaksi manual baru (`room_type = 'Layanan Legalitas'`, `parent_id = $invoice->transaction_id`, `gross_amount = bundlingAmount`, `deposit = 0`, `payment_type = 'manual'`, `status = 'pending'`, `expired_at = +168 jam`) + `Invoice` baru (`.../LEG/...`) + draft `NotarisServiceRequest` tertaut ke `contract_id` induk jika memilih Rekanan Notaris.
  - `routes/admin.php`:
    - Tambah route `PATCH /invoices/{invoice}/bundling` (`admin.invoices.bundling.update`) dan `POST /invoices/{invoice}/addon-invoice` (`admin.invoices.addon.store`).

### Task 3: Penyesuaian PDF Invoice & Panel Frontend Modal Detail Invoice
- **Files to modify:**
  - `resources/views/layouts/invoices/pdf.blade.php`:
    - Tangani tampilan `room_type === 'Layanan Legalitas'`: judul layanan menampilkan nama layanan add-on (mis. `Layanan Legalitas — Pengurusan Domisili`), sembunyikan baris `Total Biaya Sewa Rp. 0`, tampilkan nomor referensi kontrak/invoice induk jika ada, dan rincikan `Biaya Layanan Legalitas`.
  - `resources/views/layouts/admin/components/modal-invoice-detail.blade.php` & `resources/views/layouts/admin/management-invoice.blade.php`:
    - Tambah section **Bundling / Add-on Legalitas** pada `modal-invoice-detail.blade.php` yang memanfaatkan kembali daftar `$bundlingNotarisServices` & `$approvedNotarisProfiles` yang sudah tersedia di Alpine state `management-invoice.blade.php` (tanpa query tambahan!).
    - Otomatis menampilkan form **Simpan / Ubah / Hapus Bundling ke Invoice Ini** (saat Mode 1 tersedia) dan/atau **Buat Tagihan Add-on Terpisah** (saat Mode 2 atau tambahan item baru), lengkap dengan feedback toast `window.showToast(...)`, disable guard saat submit (`finally { this.savingAddon = false; }`), dan refresh detail modal otomatis.

### Task 4: Automated Tests, Migrasi Lokal, & Build Verification
- **Files to create:**
  - `tests/Feature/ManualInvoiceAddonFlowTest.php`:
    - Uji 2 layanan baru (`Pengurusan Domisili` Rp 500.000 & `Perubahan NPWP` Rp 1.000.000) muncul pada data modal & validasi `storeManual()`.
    - Uji **Mode 1 (`pending`)** untuk VO & PO Termin 1: tambah bundling → `gross_amount` & `po_lease_installments` & `NotarisServiceRequest` ter-update; ubah nominal; hapus bundling; ditolak `422` pada invoice online `snap_token` dan pada PO Termin 2; ditolak `403` untuk admin cabang lain.
    - Uji **Mode 2 (`Buat Tagihan Add-on Terpisah`)** dari invoice `settlement` maupun invoice `pending`: membuat invoice baru `.../LEG/...` masa berlaku 7 hari, menjaga nominal invoice induk tetap utuh, render PDF add-on tanpa `Rp. 0` sewa, dan saat di-`approveSettlement` Finance otomatis mengaktifkan `NotarisServiceRequest` tertaut tanpa membuat kontrak VO baru.
- **Verification:**
  - `php artisan migrate --force` di lokal MySQL
  - `php artisan test tests/Feature/ManualInvoiceAddonFlowTest.php ...`
  - `npm.cmd run build` & `php artisan view:cache`
