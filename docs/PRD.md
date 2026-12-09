# Implementation Plan (PRD): Private Office Document Management & Admin Panel

## 1. Arsitektur & Prinsip Minimalist Engineering (Ponytail Ladder)

1. **The Ladder Check:**
   * **Anak Tangga 1 — YAGNI:** Tidak membuat tabel baru untuk dokumen PO. Seluruh dokumen legalitas PO disimpan di tabel kanonikal `documents` yang sudah ada dan terelasi ke `transactions.id`.
   * **Anak Tangga 2 — REUSE:**
     - Model: `App\Models\Document` dan `App\Models\Transaction`.
     - Controller Customer: `App\Http\Controllers\Mails\DocumentController` sudah menerima `Transaction $transaction` dan siap melayani dokumen PO tanpa perlu endpoint baru.
     - Trait Keamanan: `App\Http\Controllers\Concerns\ScopesByLocation` wajib digunakan pada controller admin baru untuk isolasi multi-cabang.
   * **Anak Tangga 3 — NATIVE & FRAMEWORK:**
     - Menggunakan Eloquent scopes, FormRequest validation, dan Alpine.js modal dispatching.
   * **Anak Tangga 4 — MINIMAL VIABLE DIFF:**
     - Perubahan minimal pada view customer (`mails.blade.php` dan `document-upload-modal.blade.php`).
     - Pembuatan 1 controller admin (`PrivateOfficeController`) dan 1 view admin (`private-office-management.blade.php`) berbasis layout `VirtualOfficeController` yang terbukti stabil.

---

## 2. Detail Teknis & Matriks Keamanan Data

### 2.1. Skema Database (Zero-Migration)
Tabel `documents` saat ini:
* `id` (bigint, PK)
* `transaction_id` (foreign key ke `transactions.id`)
* `user_id` (foreign key ke `users.id`)
* `document_type` (enum/string: `ktp`, `npwp`, `akta_perusahaan`, `siup_nib`)
* `filename`, `original_filename`, `file_path`, `file_size`, `mime_type`
* `status` (enum: `pending`, `verified`, `rejected`)
* `notes` (alasan penolakan dari admin)
* `verified_by` (ID admin yang memverifikasi)
* `verified_at` (timestamp)

*Kesimpulan Arsitektur: 100% kompatibel langsung dengan transaksi Private Office.*

### 2.2. Matriks Otorisasi & Anti-IDOR
1. **Admin Cabang:**
   - Query transaksi di `PrivateOfficeController::index` dibatasi oleh `$this->applyLocationScope($query)`.
   - Endpoint aksi `verifyDocument` dan `downloadDocument` memvalidasi kepemilikan cabang: `$this->authorizeLocationId(optional($document->transaction)->location_id);`.
   - Percobaan manipulasi tebak ID dari cabang lain otomatis menghasilkan respon `403 Forbidden`.
2. **Customer:**
   - Endpoint `/dashboard/mails/documents/*` memvalidasi kepemilikan: `if ($transaction->user_id !== auth()->id()) abort(403)`.
   - Customer hanya dapat melihat dan mengunggah dokumen pada transaksi miliknya sendiri.

---

## 3. Rencana Dekomposisi Task & File Pinning

### Task 1: Model Transaction Alignment
* **File:** `app/Models/Transaction.php`
* **Perubahan:**
  - Perbarui method `hasCompleteDocuments()` agar mencakup `Private Office` selain `Virtual Office`.
  - Perbarui accessor `getDocumentProgressAttribute()` agar mencakup `Private Office`.

### Task 2: Customer Mails View & Modal Upload Alignment
* **Files:**
  - `resources/views/layouts/dashboard/mails.blade.php`
  - `resources/views/layouts/components/document-upload-modal.blade.php`
* **Perubahan:**
  - Di `mails.blade.php`: ubah kondisi `transaction.room_type === 'Virtual Office'` menjadi `['Virtual Office', 'Private Office'].includes(transaction.room_type)`.
  - Ubah judul teks menjadi dinamis: `Dokumen <span x-text="transaction.room_type"></span>`.
  - Di `document-upload-modal.blade.php`: jadikan judul modal dinamis mengadopsi nama tipe ruangan ("Upload Dokumen Private Office").

### Task 3: Admin Controller & Route Setup
* **Files:**
  - `app/Http/Controllers/backend/Admin/PrivateOfficeController.php` (Baru)
  - `routes/admin.php`
* **Perubahan:**
  - Daftarkan route group `admin.private-office.*` (`/admin/private-office`) mencakup: `index`, `show`, `getDocuments`, `verifyDocument`, `downloadDocument`, `export`.
  - Buat `PrivateOfficeController` menerapkan `ScopesByLocation`, memfilter `Transaction::where('room_type', 'Private Office')`, serta mengelola verifikasi dokumen dengan proteksi anti-IDOR.

### Task 4: Admin Sidebar & Management View
* **Files:**
  - `resources/views/layouts/admin/components/sidebar.blade.php`
  - `resources/views/layouts/admin/private-office-management.blade.php` (Baru)
* **Perubahan:**
  - Tambahkan menu navigasi "Private Office" di sidebar di bawah "Virtual Office" lengkap dengan pending badge count PO.
  - Buat view `private-office-management.blade.php` yang menyajikan statistik PO, filter pencarian, kartu transaksi PO, dan modal "Dokumen Penyewa" persis seperti Gambar 1, 2, dan 3.

### Task 5: Automated Testing & Verification
* **File:** `tests/Feature/Admin/PrivateOfficeDocumentManagementTest.php` (Baru)
* **Pengujian:**
  - Test listing transaksi PO di admin terisolasi per lokasi (`ScopesByLocation`).
  - Test modal getDocuments mengembalikan list dokumen PO.
  - Test verifikasi dokumen PO (approve & reject dengan notes).
  - Test anti-IDOR: admin cabang A tidak bisa memverifikasi/mengunduh dokumen cabang B (respon 403).
  - Test customer hanya bisa mengunggah dan melihat dokumen miliknya sendiri (respon 403 jika IDOR).
