# Implementation Plan (PRD): Masa Berlaku 7 Hari & Badge Pengingat Invoice Manual

**Status:** Disetujui pada 23 November 2026 (Fase 2)  
**Acuan Spesifikasi:** [product.md](product.md)

---

## 1. Prinsip Arsitektur (Ponytail, Bug Hunter, Security Audit)

- **Zero DB Migration (Reuse):** Memanfaatkan kolom `transactions.expired_at` (`datetime`, nullable) yang sudah ada dan sudah digunakan oleh `ExpireStalePendingTransactions`, `Transaction::scopePendingActive()`, `Transaction::scopeBlockingAvailability()`, serta `LeaseService`.
- **Single Source of Truth Config & Helper:**
  - Menambahkan `'manual_expiry_hours' => (int) env('MIDTRANS_MANUAL_EXPIRY_HOURS', 168)` di `config/midtrans.php`.
  - Menambahkan helper kecil di `App\Models\Transaction` (mis. `manualExpiryHours()`, `isManualPayment()`, dan `effectiveExpiredAt()`) agar perhitungan batas waktu efektif (baik saat `expired_at` terisi maupun fallback legacy ketika `NULL`) tidak diduplikasi di banyak file.
- **Security & Trust Boundary:**
  - `expired_at` selalu dihitung di server (`now()->addHours(...)`) dan tidak menerima override dari request client.
  - Tetap mempertahankan pembatasan cabang `ScopesByLocation` di seluruh endpoint admin.
- **UI & Compiled CSS Safety:**
  - Seluruh badge pengingat pada Blade/Alpine menggunakan class Tailwind standar yang sudah ada di bundle `public/build/assets/` serta style inline minimal bila diperlukan untuk ukuran teks kecil yang presisi (tanpa arbitrary Tailwind baru yang belum terkompilasi).

---

## 2. Task Decomposition & File Pinning

### Task 1: Konfigurasi, Helper Model `Transaction`, Scope & Command Expiry
- **Files to modify:**
  - `config/midtrans.php`: Tambah kunci `manual_expiry_hours` dengan default `(int) env('MIDTRANS_MANUAL_EXPIRY_HOURS', 168)`.
  - `app/Models/Transaction.php`:
    - Pastikan `'expired_at'` sudah berada di `$fillable` (sudah ada pada baris 60) dan `$casts`.
    - Tambah method helper `manualExpiryHours(): int`, `isManualPayment(): bool`, dan `effectiveExpiredAt(): ?Carbon`.
    - Perbarui `scopePendingActive()` & `scopeBlockingAvailability()`:
      - Jika `expired_at IS NOT NULL`: tetap cek `expired_at > $now`.
      - Jika `expired_at IS NULL`: bedakan `(payment_type = 'manual' AND created_at > $now->copy()->subHours(manual_expiry_hours))` vs `(non-manual AND created_at > $now->copy()->subHours(24))`.
  - `app/Console/Commands/ExpireStalePendingTransactions.php`:
    - Selaraskan query fallback `whereNull('expired_at')` menggunakan pemisahan yang sama: `payment_type = 'manual'` memakai cutoff `168 jam`, sedangkan non-manual memakai cutoff `24 jam`.

### Task 2: Penyeragaman Penetapan `expired_at = +7 Hari` di Seluruh Pembuatan Invoice Manual
- **Files to modify:**
  - `app/Http/Controllers/Backend/Admin/InvoiceController.php`:
    - Di `storeManual()`: isi `'expired_at' => now()->addHours((int) config('midtrans.manual_expiry_hours', 168))` ketika status awal `pending` (atau saat pembuatan transaksi manual), dan pastikan response JSON `show()` menyertakan `effective_expired_at` / `is_expiring_soon` untuk modal detail.
  - `app/Services/PrivateOffice/LeaseService.php`:
    - Di `create()`: gunakan `$manual ? now()->addHours((int) config('midtrans.manual_expiry_hours', 168)) : now()->addHours((int) config('midtrans.snap_expiry_hours', 24))` untuk `'expired_at'`.
    - Di `installment()`: ganti hardcode `now()->addHours(24)` (baris 717) dengan logika yang sama (`$manual` → `168 jam`, online → `24 jam`).
  - `app/Models/Invoice.php`:
    - Tambah helper/accessor ringan (mis. `expiryReminderMeta(): ?array`) agar view `invoice-list`, `invoice-approval`, `invoice-history`, dan JSON `show()` memakai logika label & warna badge yang seragam (menghindari duplikasi logika Blade/JS).

### Task 3: Badge Pengingat Kecil di UI Admin & PDF Invoice
- **Files to modify:**
  - `resources/views/layouts/admin/components/invoice-list.blade.php`: Tambah badge kecil pengingat batas waktu tepat di bawah status `Pending` pada tabel daftar invoice.
  - `resources/views/layouts/admin/components/invoice-approval.blade.php`: Tambah badge kecil pengingat pada tabel persetujuan Finance untuk invoice yang masih `pending`.
  - `resources/views/layouts/admin/components/invoice-history.blade.php`: Tambah badge kecil pengingat pada tabel riwayat pengajuan admin untuk item yang masih `pending`.
  - `resources/views/layouts/admin/components/modal-invoice-detail.blade.php`:
    - Tambah badge pengingat kecil di bawah/sebelah pill status modal saat `currentInvoice.status === 'pending'`.
    - Tambah baris *"Berlaku Hingga"* di kartu *Detail Layanan* saat `pending`.
  - `resources/views/layouts/admin/components/modal-invoice-manual.blade.php`: Tambah pill pengingat singkat di footer form bahwa invoice manual berlaku 7 hari sebelum otomatis kedaluwarsa.
  - `resources/views/layouts/invoices/pdf.blade.php`: Tampilkan keterangan kecil masa berlaku pembayaran di detail invoice PDF bila status `pending` dan memiliki batas waktu efektif.

### Task 4: Automated Tests & Build Verification
- **Files to create / modify:**
  - `tests/Feature/ManualInvoiceExpiryTest.php` (memanfaatkan fixture `ManualInvoiceTestCase`):
    - Uji `storeManual()` (VO & Meeting Room) mengisi `expired_at` ~7 hari ke depan.
    - Uji `LeaseService::create(..., manual: true)` dan `LeaseService::installment(..., manual: true)` mengisi `expired_at` ~7 hari, sedangkan `manual: false` tetap 24 jam.
    - Uji `php artisan transactions:expire-stale`:
      - Transaksi online `pending` > 24 jam berubah jadi `expire` → invoice `expired`.
      - Transaksi manual `pending` berumur 3 hari tetap `pending` (tidak di-expire), termasuk data fallback `expired_at = null`.
      - Transaksi manual `pending` > 7 hari berubah jadi `expire` → invoice `expired`.
    - Uji `Transaction::scopePendingActive()` & `scopeBlockingAvailability()` konsisten untuk manual 3 hari vs >7 hari.
    - Uji JSON `GET /admin/invoices/{invoice}` dan HTML `/admin/invoices` menampilkan badge/data `effective_expired_at` dengan akses cabang `ScopesByLocation` terjaga.
- **Verification commands:**
  - `php artisan test tests/Feature/ManualInvoiceExpiryTest.php tests/Feature/JabatanAndVoCustomEndDateTest.php tests/Feature/ManualContractPreviewTest.php tests/PrivateOffice/LeaseWorkflowTest.php`
  - `php -l` untuk semua file PHP yang diubah.
  - `npm.cmd run build` & `php artisan view:cache`.
