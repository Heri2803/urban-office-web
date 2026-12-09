# Product Specification: Masa Berlaku 7 Hari & Badge Pengingat Invoice Manual

**Tanggal:** 2026-11-23  
**Status:** Disetujui pada 23 November 2026 (*Spec Before Code* — Fase 1)  
**Cakupan:** Perpanjangan masa berlaku (`pending` → `expired`) menjadi **7 hari (168 jam)** untuk seluruh opsi pembuatan **Invoice Manual**, serta penambahan badge pengingat batas waktu pada UI & PDF invoice.

---

## 1. Latar Belakang & Masalah

Saat ini sistem menerapkan batas kedaluwarsa **24 jam** untuk seluruh transaksi `pending` melalui `transactions:expire-stale` (`ExpireStalePendingTransactions`) dan scope `Transaction::scopePendingActive()` / `scopeBlockingAvailability()`:
- Untuk jalur **Private Office manual**, `LeaseService::create()` dan `LeaseService::installment()` secara eksplisit mengisi `expired_at = +24 jam`.
- Untuk jalur **Invoice Manual VO & layanan lain** (`InvoiceController::storeManual()`), `expired_at` dibiarkan `NULL`, sehingga terkena aturan fallback `24 jam` dari `created_at`.

Untuk invoice manual, 24 jam terlalu singkat karena proses di lapangan melibatkan pengiriman invoice PDF/WA ke customer, peninjauan *Pratinjau Kontrak*, persetujuan internal & transfer bank customer, unggah bukti bayar, serta verifikasi approval Finance. Selain itu, admin dan finance belum memiliki indikator visual kecil untuk melihat kapan sebuah invoice `pending` akan kedaluwarsa.

---

## 2. Persona Pengguna & Kebutuhan

| Persona | Kebutuhan & Hak Akses |
|---|---|
| **Admin Cabang (`admin`)** | Membuat invoice manual di cabangnya (`ScopesByLocation`) dengan masa berlaku otomatis **7 hari**. Melihat badge kecil pengingat batas waktu di daftar invoice, riwayat pengajuan, dan modal detail invoice agar dapat mem-follow up customer sebelum kedaluwarsa. |
| **Finance (`finance`)** | Melihat badge kecil sisa waktu / tanggal kedaluwarsa pada daftar invoice, tab *Persetujuan Settlement*, dan modal detail invoice sebelum melakukan approval/penolakan. |
| **Customer (`customer`)** | Melihat batas waktu pembayaran pada dokumen PDF invoice saat status masih `pending`. |

---

## 3. Aturan Bisnis & Cakupan (*In-Scope*)

1. **Perpanjangan Masa Berlaku Khusus Invoice Manual → 7 Hari (168 Jam):**
   - Berlaku seragam untuk **seluruh titik pembuatan Invoice Manual (`payment_type = 'manual'`)**:
     - Modal *Input Invoice Manual* (`InvoiceController::storeManual`): Virtual Office (baru & perpanjangan), Private Office non-installment, Meeting Room, Coworking Space, Sharing Room, Event Space, serta invoice manual dengan bundling Notaris/Legalitas.
     - Private Office kontrak baru & perpanjangan manual (`LeaseService::create(..., manual: true)`).
     - Private Office pembayaran termin manual (`LeaseService::installment(..., manual: true)`).
   - **Nilai `expired_at` ditentukan 100% di server** menggunakan konfigurasi tersentralisasi (default `168` jam / 7 hari).
   - **Data manual lama dengan `expired_at = NULL`:** Kondisi fallback pada `ExpireStalePendingTransactions`, `Transaction::scopePendingActive()`, dan `Transaction::scopeBlockingAvailability()` membedakan `payment_type = 'manual'` (fallback **168 jam / 7 hari** dari `created_at`) dengan transaksi non-manual (fallback tetap **24 jam** dari `created_at`).
   - **Transaksi Online Tetap Tidak Berubah:** Checkout online Midtrans (`snap_expiry_hours` = 24 jam) dan pesanan Kafe (2 jam) tetap mengikuti batas waktu masing-masing.

2. **Badge Kecil Pengingat Batas Waktu (Reminder Badge):**
   - Ditampilkan khusus saat invoice/transaksi berstatus **`pending`** dan memiliki batas kedaluwarsa efektif (`effective_expired_at`):
     - **Daftar Invoice (`invoice-list.blade.php`):** Badge kecil ringkas di bawah pill status `Pending` (contoh: `s.d. 30/11 15:10` / `Sisa 6h 23j`, berganti nada peringatan amber/merah lembut bila sisa waktu `<= 24 jam`).
     - **Tab Persetujuan Finance (`invoice-approval.blade.php`) & Riwayat Admin (`invoice-history.blade.php`):** Badge kecil serupa pada pengajuan `pending` agar prioritas verifikasi terlihat jelas.
     - **Modal Detail Invoice (`modal-invoice-detail.blade.php`):** Badge kecil di area status modal + baris informasi *Berlaku Hingga* di kartu *Detail Layanan* saat status `pending`.
     - **Modal Input Invoice Manual (`modal-invoice-manual.blade.php`):** Pill informasi singkat bahwa invoice manual berlaku **7 hari** sejak dibuat.
     - **PDF Invoice (`layouts/invoices/pdf.blade.php`):** Keterangan kecil batas waktu pembayaran saat invoice berstatus `pending`.

3. **Integritas Ketersediaan Ruangan & Duplikat:**
   - **Meeting Room / Coworking (Non-PO) manual:** Sesuai `scopeBlockingAvailability()`, slot ruangan tertahan sampai `expired_at` (7 hari) atau sampai invoice dibatalkan/ditolak. Admin/Finance disarankan segera menolak/membatalkan invoice manual jika customer batal agar slot cepat terbuka kembali.
   - **Virtual Office & Private Office:** VO tidak mengunci kamar fisik; PO baru mengunci alokasi permanen (`po_room_allocations`) saat settlement.

---

## 4. Di Luar Cakupan (*Out-of-Scope*)

- Tidak mengubah batas waktu checkout online Midtrans (`24 jam`) maupun Kafe (`2 jam`).
- Tidak menambahkan cron pengingat WhatsApp/Email otomatis harian sebelum kedaluwarsa.
- Tidak menambah kolom atau tabel database baru (memanfaatkan kolom `transactions.expired_at` yang sudah tersedia).
