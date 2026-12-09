# Implementation Plan (PRD): Sinkronisasi Jabatan Penanggung Jawab, Custom Tanggal Berakhir VO, & Perbaikan Guard Duplikat PT

**Status:** Disetujui pada 23 November 2026 (Fase 2)  
**Acuan Spesifikasi:** [product.md](product.md)

---

## 1. Prinsip Arsitektur (Ponytail & Security)

- **Reuse:**
  - Memanfaatkan kembali `LeasePeriodService::resolveCustomEndDate()`, `decomposeInclusivePeriod()`, dan `formatDurationText()` untuk perhitungan tanggal akhir custom & teks durasi VO.
  - Memanfaatkan kembali kolom `transactions.representative_position`, `po_snapshot['party']['representative_position']`, `contracts.end_date`, modal *Edit Legalitas & Terbitkan* VO, modal *Detail Invoice*, serta `ManualContractPreviewService`.
- **Database Minimal:**
  - Hanya menambah 1 kolom *nullable* `transactions.custom_end_date` (`date`, nullable) melalui migrasi baru agar tanggal akhir custom VO tetap persisten sejak transaksi `pending` hingga settlement & bonus observer.
- **Keamanan & Multi-Cabang:**
  - Seluruh aksi update jabatan (`Admin\InvoiceController::updateRepresentativePosition`, `Admin\ContractController::generateVirtualOfficeContract`, `PrivateOfficeLeaseController::updatePartyPosition`) wajib menegakkan `ScopesByLocation` (`admin` terkunci ke `location_id`, `finance` & `superadmin` bypass) dan `DB::transaction()` + `lockForUpdate()`.
  - Perubahan jabatan pada invoice manual `pending` yang sudah memiliki approval pratinjau otomatis mengubah *fingerprint* `ManualContractPreviewService` menjadi `stale` sehingga tidak bisa dipakai sebelum disetujui ulang.

---

## 2. Task Decomposition & File Pinning

### Task 1: Perbaikan Guard Deteksi Duplikat PT pada Invoice Manual VO
- **Root Cause yang Diperbaiki:**
  1. **Frontend stale state** di `resources/views/layouts/admin/management-invoice.blade.php`: `this.duplicateContract` & `this.allowDuplicateSubmit` tidak pernah di-reset saat `company_name`, `company_core_name`, `entity_type`, `nik`, `booking_date`, `contract_date`, `room_type`, atau `is_renewal` diubah, sehingga guard lokal memblokir submit ulang meski nama PT sudah diganti.
  2. **Backend (`app/Services/ContractPdfParserService.php` & `app/Http/Controllers/Backend/Admin/InvoiceController.php`):**
     - `storeManual()` memeriksa duplikat bahkan saat `is_renewal = true`.
     - Tier 2 (NIK + tanggal) memblokir nama PT yang berbeda jika NIK & tanggal mulai sama, serta tidak mengecualikan kontrak/transaksi yang `terminated`/`expire`/`cancel`/`deny`/`failed`.
     - Tier 3 (nama perusahaan + tanggal) menyertakan kontrak non-VO dan transaksi gagal/batal.
- **Files:**
  - `resources/views/layouts/admin/management-invoice.blade.php`
  - `app/Services/ContractPdfParserService.php`
  - `app/Http/Controllers/Backend/Admin/InvoiceController.php`

### Task 2: Sinkronisasi Jabatan Penanggung Jawab (`representative_position`) & Tanda Tangan PDF
- **Cakupan:**
  1. **Booking Form Online Customer & API:**
     - `resources/views/layouts/dashboard/bookingform.blade.php`: tampilkan field opsional `Jabatan Penanggung Jawab` untuk `Virtual Office` dan `Private Office`; kirim `null` jika kosong (hapus hardcode `'Penyewa'`); pulihkan di `restoreFormData()`.
     - `app/Http/Controllers/Booking/TransactionController.php`: validasi & simpan `representative_position` (`nullable|string|max:100`) pada `store()` dan `storeV2()`.
  2. **Template PDF (Blok Tanda Tangan & Para Pihak):**
     - `resources/views/layouts/admin/virtual-office-pdf.blade.php`: gunakan `$representativePosition ?? 'Direktur / Pengguna Jasa'` di bawah tanda tangan Pihak Kedua.
     - `resources/views/layouts/admin/virtual-office-addendum-pdf.blade.php`: gunakan `$transaction->representative_position` di tabel Pihak Kedua (fallback `Penyewa Urban`) dan di bawah tanda tangan Pihak Kedua (fallback `Penyewa`).
     - `resources/views/private-office/pdf-layout.blade.php` & `addendum-pdf.blade.php`: pastikan fallback tetap `Direktur / Penyewa` ketika kosong.
  3. **Update Jabatan pada Invoice Pending & Kontrak VO/PO:**
     - `routes/admin.php` & `app/Http/Controllers/Backend/Admin/InvoiceController.php`: tambah endpoint `PATCH /admin/invoices/{invoice}/representative-position` untuk invoice `pending` (VO & PO, `ScopesByLocation`, `lockForUpdate()`, sinkron ke `transactions.representative_position` dan `contracts.po_snapshot['party']['representative_position']` jika PO).
     - `resources/views/layouts/admin/components/modal-invoice-detail.blade.php`: form ringkas edit jabatan di detail invoice `pending` untuk Admin Cabang/Finance.
     - `resources/views/layouts/admin/components/modal-contract-generate.blade.php`, `contract-vo-list.blade.php`, `management-contract.blade.php`, & `app/Http/Controllers/Backend/Admin/ContractController.php`: tambah field opsional `representative_position` pada modal *Edit Legalitas & Terbitkan* (VO) serta hapus cache file lama saat disimpan.
     - `routes/private_office.php`, `app/Http/Controllers/PrivateOfficeLeaseController.php`, & `resources/views/private-office/show.blade.php`: tambah aksi update jabatan pihak kedua pada kontrak/addendum PO aktif (membuat versi baru via `LeaseService::createVersion()` bila sudah berversi, menyalin tanda tangan bila ada, dan menandai `ematerai_pdf_needs_refresh` bila ada e-materai eksternal).

### Task 3: *Custom Tanggal Berakhir* Virtual Office pada Invoice Manual (Kontrak Baru & Perpanjangan)
- **Skema DB:**
  - `database/migrations/2026_11_23_100000_add_custom_end_date_to_transactions_table.php`: tambah `transactions.custom_end_date` (`date`, nullable).
  - `app/Models/Transaction.php`: masukkan `custom_end_date` ke `$fillable` & `$casts`.
- **Logika Periode & Konsistensi Siklus Kontrak VO:**
  - `app/Traits/DocumentHelperTrait.php`:
    - `calculateEndDate()`: jika `$transaction->custom_end_date` terisi, kembalikan langsung tanggal tersebut.
    - `formatDurationText()`: delegasikan ke `LeasePeriodService::decomposeInclusivePeriod()` & `formatDurationText()` (dengan `numberToWords`) sehingga `Z hari`, `X bulan`, dan `X bulan Y hari` konsisten di kontrak resmi & draf.
  - `app/Http/Controllers/Backend/Admin/InvoiceController.php`:
    - Di `storeManual()` untuk VO format `monthly`/`yearly` (baik kontrak baru maupun `is_renewal = true`): dukung `period_mode = duration|custom_end_date`, validasi memakai `LeasePeriodService::resolveCustomEndDate()`, simpan `transactions.custom_end_date`, `bulan`/`tahun` yang sesuai, dan `contracts.end_date`.
    - Tolak `custom_end_date` di luar VO/PO manual (`422`/`403`).
  - `app/Services/ManualContractPreviewService.php`: gunakan `endDate` dari `custom_end_date` / `calculateEndDate()` dan ikutkan dalam *fingerprint* pratinjau VO.
  - `app/Listeners/CreateContractOnSettlement.php`: hormati `end_date` custom saat membuat/mengaktifkan kontrak VO.
  - `app/Observers/TransactionObserver.php`: pada `giveBonusForVirtualOffice()`, jika transaksi memakai `custom_end_date` dengan rule `monthly`, hitung bulan bonus dari `LeasePeriodService::decomposeInclusivePeriod()` (`max(1, months)`).
- **Frontend Modal Invoice Manual:**
  - `resources/views/layouts/admin/components/modal-invoice-manual.blade.php` & `resources/views/layouts/admin/management-invoice.blade.php`:
    - Generalisasikan `canUseCustomEndDate` agar aktif untuk **PO awal (`monthly`/`yearly`)** dan **VO (`monthly`/`yearly`, baik kontrak baru maupun perpanjangan)**.
    - Tampilkan radio `Durasi Standar` vs `Custom Tanggal Berakhir` beserta ringkasan `Akumulasi durasi: ...`.

### Task 4: Feature Tests, Lint, & Build Verification
- **Tests:**
  - `tests/Feature/JabatanAndVoCustomEndDateTest.php` (menggunakan fixture `ManualInvoiceTestCase`):
    - Uji duplikat PT popup: PT berbeda dengan NIK & tanggal sama TIDAK diblokir; PT sama tetap memicu peringatan duplikat; renewal tidak memicu duplikat.
    - Uji `representative_position` di `BookingForm`/online VO & PO (`null` saat kosong, tersimpan saat diisi).
    - Uji update jabatan di invoice `pending` (invalidasi pratinjau menjadi `stale`, `403` lintas cabang), di VO *Edit Legalitas*, dan di kontrak PO (`po.show`).
    - Uji render PDF VO (pembuka + blok tanda tangan), VO Addendum PDF, dan PO PDF (termasuk fallback saat kosong).
    - Uji `custom_end_date` VO pada kontrak baru & perpanjangan: validasi max 60 bulan / `< start_date`, pratinjau draf PDF (`X bulan Y hari` / `Z hari`), settlement `CreateContractOnSettlement`, serta bonus meeting bulanan VO.
- **Verifikasi Lanjutan:**
  - Jalankan PHPUnit suite terkait (`ManualContractPreviewTest`, `ManualInvoiceBundlingTest`, `JabatanAndVoCustomEndDateTest`, `LeaseWorkflowTest`).
  - Jalankan `php -l` pada seluruh file PHP/Blade terkompilasi dan `npm run build` (memastikan zero missing CSS classes).
