# Walkthrough: Multi-Branch Data Scoping & Company-Wide Bypass Implementation

Implementasi pembatasan data multi-cabang (*branch data isolation*) untuk role `admin`, bypass company-wide untuk role `superadmin` dan `finance`, serta penambahan dokumentasi teknis ke repositori.

---

## Ringkasan Perubahan

### 1. Inti Otorisasi & User Model
- **[`app/Http/Controllers/Concerns/ScopesByLocation.php`](app/Http/Controllers/Concerns/ScopesByLocation.php):**
  - Menambahkan pengecekan eksplisit role `superadmin` dan `finance` pada method `canBypassLocation()`.
  - Menambahkan helper method `scopeCustomersByBranch($query)`.
  - Menjaga fail-closed untuk admin cabang tanpa `location_id`.
- **[`app/Models/User.php`](app/Models/User.php):**
  - Menambahkan method `isSuperAdmin()`.
  - Memperbarui scope `scopeCustomersByAdminLocation($query, $adminId)` dengan dukungan bypass untuk `superadmin` dan `finance`.

### 2. Database Migration & Model Surat
- **Migration [`2026_09_16_000001_add_location_id_to_surats_table.php`](database/migrations/2026_09_16_000001_add_location_id_to_surats_table.php):**
  - Menambahkan kolom `location_id` nullable (foreign key ke `locations.id` dengan `nullOnDelete`).
  - Menjalankan backfill otomatis data lama dari `users.location_id` berdasarkan `created_by`.
- **[`app/Models/Surat.php`](app/Models/Surat.php):**
  - Menambahkan `location_id` ke `$fillable`.
  - Menambahkan relasi `location()`.

### 3. Controller Admin yang Diperbarui
- **[`SuratController.php`](app/Http/Controllers/backend/Admin/SuratController.php):**
  - Menerapkan trait `ScopesByLocation`.
  - Scoping listing `index()` via `$this->applyLocationScope($query)`.
  - Scoping customer dropdown via `getCustomersForAdmin()` hanya untuk customer yang memiliki transaksi di cabang admin (bypass untuk superadmin/finance).
  - Menyimpan `location_id` pada `store()`.
  - Menambahkan proteksi IDOR via `$this->authorizeLocationId($surat->location_id)` pada `show`, `edit`, `update`, `destroy`, `download`, `recipients`, `resendNotification`.
  - Mengizinkan `superadmin` dan `finance` pada middleware constructor.
- **[`ExistingCustomerBookingController.php`](app/Http/Controllers/backend/Admin/ExistingCustomerBookingController.php):**
  - Menerapkan trait `ScopesByLocation`.
  - Menyaring `searchCustomers()` ke transaksi cabang admin (kecuali bypass).
  - Scoping riwayat dan statistik customer (`getCustomerHistory`, `calculateLoyaltyDiscount`, `getCustomerStats`).
  - Scoping ketersediaan kamar `getAvailableRooms()` dan harga `getPackages`, `getServicePrice`.
  - Mengisi `location_id` pada pembuatan transaksi di `store()` dan memverifikasi lokasi ruangan.
- **[`PromoUsageController.php`](app/Http/Controllers/backend/Admin/PromoUsageController.php):**
  - Menerapkan trait `ScopesByLocation`.
  - Pada `buildCombinedQuery()`, admin cabang disaring hanya untuk `promo_usages` di cabangnya.
  - Kartu statistik (`getSummaryStats`) dan dropdown filter lokasi di-scope per cabang untuk admin biasa, dan company-wide untuk superadmin & finance.
- **[`MessageController.php`](app/Http/Controllers/backend/Admin/MessageController.php):**
  - Menerapkan trait `ScopesByLocation`.
  - Menyaring daftar kontak chat `getAllMessageUsers()` dan verifikasi `sendToUser()` ke transaksi cabang admin.
  - Mengaktifkan kembali pengecekan otorisasi cabang di `getConversation($customerId)` untuk mencegah admin membuka percakapan customer cabang lain.
  - Mengizinkan `superadmin` dan `finance` pada middleware constructor.
- **[`RoomStatusController.php`](app/Http/Controllers/backend/Admin/RoomStatusController.php):**
  - Menambahkan proteksi IDOR `$this->authorizeLocationId($room->location_id)` pada aksi tunggal `getRoomStatus()`, `updateRoom()`, `setMaintenance()`, dan `deleteRoom()`.
- **[`InvoiceController.php`](app/Http/Controllers/backend/Admin/InvoiceController.php):**
  - Scoping kamar `$rooms` dan customer `$users` pada form modal invoice manual.
  - Memvalidasi otorisasi lokasi transaksi di `store()` dan `storeManual()`.
- **[`VirtualOfficeImport.php`](app/Imports/VirtualOfficeImport.php):**
  - Validasi otorisasi baris per baris: admin biasa ditolak jika mengimpor baris Excel dengan nama lokasi cabang lain.
  - Role `superadmin` dan `finance` diizinkan mengimpor multi-cabang.
- **[`BonusManagementController.php`](app/Http/Controllers/backend/Admin/BonusManagementController.php):**
  - Validasi kepemilikan cabang customer pada `manualAddBonus()`.
- **[`BannerController.php`](app/Http/Controllers/backend/Admin/BannerController.php):**
  - Menerapkan `ScopesByLocation`.
  - Menyaring `apiIndex()` berdasarkan array JSON `locations` terhadap `location_id` admin.
  - Scoping dropdown `getLocations()` dan `getCustomers()`.
- **[`routes/admin.php`](routes/admin.php):**
  - Endpoint `/api/rooms` disaring berdasarkan `location_id` admin login kecuali bypass.

### 4. Sidebar Badge Counters
- **[`sidebar.blade.php`](resources/views/layouts/admin/components/sidebar.blade.php):**
  - Counter **Virtual Office pending** di-scope ke cabang admin login.
  - Counter **Invoice pending** di-scope ke cabang admin login (untuk role `finance`, menampilkan jumlah pending approval settlement).
  - Counter **Active Addendum** di-scope ke cabang admin login.
  - Begitu pula pada counter badge di popup modal dan navigasi mobile.

### 5. Dokumentasi Arsitektur
- **[`MULTI_BRANCH_ACCESS_CONTROL.md`](MULTI_BRANCH_ACCESS_CONTROL.md):**
  - Panduan komprehensif arsitektur isolasi cabang, matriks role, fungsi trait, rincian tiap modul, dan checklist developer.
- **[`README.md`](README.md):**
  - Menambahkan ringkasan *Hak Akses Multi-Cabang & Bypass Rule* dan link ke dokumen teknis.

---

## Verifikasi Pengujian

| Pengujian | Perintah / Uji | Hasil |
|---|---|---|
| Database Migration | `php artisan migrate` | `2026_09_16_000001_add_location_id_to_surats_table` berhasil dieksekusi (DONE). |
| PHP Syntax Lint | `php -l <all modified files>` | Semua file bebas dari error sintaks (No syntax errors detected). |
| View Cache Clear | `php artisan view:clear` | Berhasil dibersihkan tanpa error Blade parsing. |
| Route Integrity | `php artisan route:list --path=admin` | Semua 241 route terdaftar dan terkompilasi dengan sempurna. |
