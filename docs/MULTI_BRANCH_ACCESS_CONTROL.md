# Multi-Branch Access Control & Bypass Architecture (Dokumentasi Hak Akses Multi-Cabang)

Dokumen ini menjelaskan arsitektur isolasi data multi-cabang (*branch data isolation*), otorisasi lokasi, dan aturan bypass untuk role `superadmin` dan `finance` pada aplikasi **Urban Office**.

---

## 1. Latar Belakang & Prinsip Utama

Urban Office beroperasi di berbagai lokasi/cabang fisik (misal: Surabaya, Jakarta, dll). Setiap entitas bisnis utama—seperti ruangan, transaksi, invoice, addendum, dan surat menyurat—terikat pada cabang tertentu melalui kolom `location_id`.

### Prinsip Keamanan & Desain:
1. **Strict Branch Isolation (Fail-Closed):**
   Admin cabang hanya memiliki izin melihat, membuat, mengubah, atau menghapus data milik cabangnya sendiri (`auth()->user()->location_id`). Jika seorang admin tidak memiliki `location_id`, sistem menerapkan *fail-closed* (tidak menampilkan data apapun / 0 baris).
2. **IDOR & Parameter Tampering Prevention:**
   Setiap endpoint yang memproses operasi berbasis ID (show, edit, update, delete, download PDF) wajib memverifikasi kepemilikan cabang record tersebut via `authorizeLocationId($locationId)`. Menebak atau mengganti ID pada URL/request tidak akan mengizinkan akses ke cabang lain (menghasilkan HTTP 403 Forbidden).
3. **Company-Wide Bypass (Superadmin & Finance):**
   - **Role `superadmin`:** Memiliki wewenang lintas-cabang secara penuh untuk pemantauan, konfigurasi global, approval harga, dan audit.
   - **Role `finance`:** Memiliki alur kerja lintas-cabang (financial monitoring, approval request settlement invoice, kontrak, addendum, dan deposit tracking). Oleh karena itu, role `finance` **wajib bypass** filter `location_id` dan dapat melihat data seluruh cabang perusahaan (*company-wide*).

---

## 2. Matriks Hak Akses Berdasarkan Role

| Role | Scope Akses Data | Filter `location_id` | Alasan / Rationale Bisnis |
|---|---|---|---|
| `admin` | **Cabang Sendiri** | **Wajib Diaktifkan** (`== auth()->user()->location_id`) | Mencegah kebocoran data antar-cabang, kerahasiaan customer, dan pemisahan operasional harian. |
| `finance` | **Semua Cabang (Bypass)** | **Dilewati (Bypass)** | Memproses rekonsiliasi keuangan lintas cabang, persetujuan settlement manual, deposit, dan pelaporan pusat. |
| `superadmin` | **Semua Cabang (Bypass)** | **Dilewati (Bypass)** | Manajemen sistem, monitoring global, persetujuan diskon/override harga, dan audit. |
| `customer` | **Data Pribadi** | Sesuai kepemilikan akun | Booking mandiri, melihat invoice & kontrak miliknya sendiri. |
| `mitra` | **Panel Mitra** | Terikat pada `mitra_id` | Akses terbatas ke laporan revenue-share dan lokasi kemitraan sendiri. |

---

## 3. Komponen Inti: Trait `ScopesByLocation`

Semua controller admin yang memerlukan filter cabang menggunakan trait:
`App\Http\Controllers\Concerns\ScopesByLocation`

### Fungsi-Fungsi Utama:

```php
namespace App\Http\Controllers\Concerns;

trait ScopesByLocation
{
    // Cek apakah user berhak melihat seluruh cabang (Superadmin & Finance)
    protected function canBypassLocation(): bool;

    // Mendapatkan location_id admin saat ini (null jika user bypass)
    protected function currentLocationId(): ?int;

    // Terapkan filter kolom location_id pada Query Builder / Eloquent Builder
    protected function applyLocationScope($query, string $column = 'location_id');

    // Terapkan filter lokasi via relasi Eloquent (misal: Invoice -> transaction)
    protected function applyLocationScopeVia($query, string $relation, string $column = 'location_id');

    // Otorisasi IDOR: validasi apakah record boleh diakses oleh user saat ini
    protected function authorizeLocationId($locationId): void;

    // Filter user/customer yang memiliki transaksi di cabang admin
    protected function scopeCustomersByBranch($query);
}
```

---

## 4. Implementasi Per Modul

### 4.1. Surat Masuk / Keluar (`SuratController`)
- **Tabel `surats`:** Ditambahkan kolom `location_id` (foreign key ke `locations.id`) melalui migration `2026_09_16_000001_add_location_id_to_surats_table.php`.
- **Listing (`index`):** Disaring menggunakan `$this->applyLocationScope($query)`.
- **Dropdown Customer:** Di-scope hanya ke customer yang memiliki transaksi di cabang admin via `getCustomersForAdmin()`.
- **Simpan (`store`):** Otomatis menetapkan `location_id` admin (atau input lokasi jika role bypass).
- **Proteksi IDOR (`show`, `edit`, `update`, `destroy`, `download`, `recipients`, `resendNotification`):** Memanggil `$this->authorizeLocationId($surat->location_id)`.

### 4.2. Walk-in & Existing Customer Booking (`ExistingCustomerBookingController`)
- **Pencarian Customer (`searchCustomers`):** Hanya mencari customer/mitra yang pernah bertransaksi di cabang admin login (kecuali bypass).
- **Riwayat & Statistik (`getCustomerHistory`, `calculateLoyaltyDiscount`, `getCustomerStats`):** Data transaksi disaring dengan `$this->applyLocationScope($query)`.
- **Cek Ketersediaan Kamar (`getAvailableRooms`):** Wajib menyaring `location_id` sesuai cabang admin.
- **Penyimpanan Transaksi (`store`):** Wajib mengisi field `location_id` pada `Transaction::create(...)` dan memvalidasi kecocokan ruangan terhadap cabang.
- **Paket & Harga (`getPackages`, `getServicePrice`):** Mengambil paket dan harga yang sesuai dengan cabang admin dari tabel `service_prices`.

### 4.3. Promo & Voucher Usage Report (`PromoUsageController`)
- **Tabel `promo_usages`:** Menyimpan data lokasi pemakaian promo.
- **Query Gabungan (`buildCombinedQuery`):** Untuk admin cabang, event `claimed` disembunyikan (karena klaim bersifat global belum ada transaksi) dan event `used` difilter berdasarkan `location_id` cabang admin. Superadmin dan finance melihat data nasional.
- **Ringkasan Kartu Statistik (`getSummaryStats`):** Menghitung total klaim, pemakaian, dan diskon spesifik per-cabang untuk admin biasa, dan company-wide untuk superadmin & finance.
- **Dropdown Lokasi (`index`):** Admin cabang hanya melihat opsi cabangnya sendiri.

### 4.4. Pesan & Chat Admin-Customer (`MessageController`)
- **Daftar User Chat (`getAllMessageUsers`):** Admin cabang hanya melihat customer yang memiliki riwayat transaksi di cabangnya (`Transaction::where('location_id', $adminLocationId)`).
- **Kirim Pesan Langsung (`sendToUser`):** Memverifikasi bahwa penerima adalah customer dari cabang admin sebelum pesan terkirim.
- **Buka Percakapan (`getConversation`):** Mengaktifkan kembali validasi otorisasi lokasi. Admin dicegah membuka percakapan customer yang tidak memiliki transaksi di cabangnya (mencegah penyadapan obrolan cabang lain).
- **Constructor Middleware:** Mendukung role `admin`, `superadmin`, dan `finance`.

### 4.5. Manajemen Ruangan & Penugasan Ruangan (`RoomStatusController`, `RoomAssignController`, & Frontend)
- **Listing Ruangan (`getUniqueRooms`):** Menerapkan `$this->applyLocationScope($roomsQuery, 'rooms.location_id')` dengan `leftJoin('locations', 'rooms.location_id', '=', 'locations.id')`.
  - **Admin Cabang:** Hanya melihat daftar kamar di cabangnya sendiri (`where rooms.location_id = auth()->user()->location_id`).
  - **Role Finance & Superadmin:** Mem-bypass filter lokasi sehingga melihat seluruh kamar dari seluruh cabang perusahaan (*company-wide*).
  - **Payload Response:** Mengembalikan `location_id`, `location_name` (nama cabang dari tabel `locations`), serta flag otorisasi `can_bypass` (`true`/`false`).
- **Filter Dropdown Cabang & Kartu Ruangan (`room-management.blade.php`):**
  - Untuk role bypass (`finance` dan `superadmin`), antarmuka menyediakan dropdown pemilih cabang (`-- Pilih Cabang --`) di header.
  - **Tanpa Fallback Otomatis:** Sistem sengaja tidak menggunakan *fallback* ke `location_id` pertama. Finance / Superadmin wajib memilih cabang secara eksplisit. Sebelum cabang dipilih, kartu ruangan dan toggle layanan tidak akan memuat data cabang tertentu secara sembarangan, serta menampilkan callout panduan pemilihan cabang.
  - **Penghapusan Badge Cabang di Kartu:** Badge nama cabang di setiap kartu ruangan (room card) telah dihilangkan karena seluruh daftar kamar, antrean pesanan, dan statistik otomatis difilter sesuai dengan cabang yang dipilih di dropdown header, sehingga antarmuka tetap bersih dan rapi.
- **Aksi Satuan Ruangan (`getRoomStatus`, `updateRoom`, `setMaintenance`, `deleteRoom`):** Memeriksa `$this->authorizeLocationId($room->location_id)`. Role Finance dan Superadmin bebas memantau dan memperbarui ruangan antar-cabang, sementara admin cabang lain yang mencoba mengakses atau memanipulasi kamar cabang lain akan langsung ditolak (HTTP 403 Forbidden).
- **Pembuatan & Modifikasi Ruangan (`createRoom` & `updateRoom`):**
  - Admin cabang otomatis dikunci ke `location_id` miliknya sendiri. Validasi nomor ruangan (`room_number`) bersifat unik per-lokasi (sehingga Cabang A dan Cabang B dapat sama-sama memiliki nomor kamar "101").
  - Role Finance dan Superadmin dapat memilih target cabang secara dinamis via dropdown `$locations`. Response pembuatan/pembaruan ruangan menyertakan `location_name` yang sinkron ke tampilan Alpine.js tanpa perlu reload halaman.
- **Modal Add/Edit Room (`room-management.blade.php`):** Input lokasi bersifat dinamis; Admin cabang melihat nama cabangnya sendiri dalam keadaan terkunci, sedangkan Superadmin dan Finance disajikan dropdown pilihan cabang (`$locations`).
- **Room Assignment (`RoomAssignController::getRoomsWithStatus` & `getAvailableCustomers`):**
  - Query kamar aktif beserta relasi transaksinya disaring dengan `$this->applyLocationScope($roomQuery)`.
  - Daftar customer yang siap di-assign disaring dengan `$this->applyLocationScope($customerQuery)`.
  - Admin cabang hanya dapat melihat kamar dan meng-assign customer yang berada di cabangnya sendiri, sedangkan Finance/Superadmin dapat memonitor ketersediaan nasional.
- **API Rooms Dropdown (`routes/admin.php /api/rooms`):** Menyaring ruangan aktif hanya untuk `location_id` admin yang sedang login.
- **Konfigurasi Bypass (`config/access.php`):** Bypass sementara untuk user ID 5 telah dinonaktifkan (`SUPERADMIN_USER_IDS` default kosong `[]`). Bypass kini sepenuhnya dikendalikan oleh role resmi `superadmin` dan `finance`.
- **Master Service Toggle Cabang (Status Operasional Layanan di Cabang):**
  - Switch ON/OFF ketersediaan layanan di cabang kini tersedia secara seragam di seluruh tab (*Coworking Space*, *Event Space*, *Meeting Room*, *Private Office*, dan *Sharing Room*).
  - Menyimpan status ke tabel `location_room_type` (`location_id`, `room_type_id`, `is_active`, `reason`).
  - **Dampak ke Pelanggan:** Jika layanan dimatikan (OFF) di suatu cabang, form pemesanan customer (`bookingform.blade.php`) otomatis mendisabled opsi layanan tersebut (dengan efek coretan dan penanda alasan penonaktifan), dan backend `TransactionController` memblokir reservasi baru (HTTP 422).
  - **Pop-Up Modal Information (Pengganti Alert Bawaan Browser):** Notifikasi informasi ketersediaan layanan maupun validasi formulir pada halaman pemesanan kini menggunakan modal popup yang rapi, modern, dan selaras dengan tema antarmuka Urban Office (`layouts/dashboard/partials/info-modal.blade.php`), menggantikan popup bawaan browser (`alert(...)`).
  - **Dukungan Multi-Cabang & Bypass Eksplisit:** Admin cabang otomatis mengontrol cabangnya sendiri. Role Finance dan Superadmin wajib memilih cabang (`selectedBranchId`) dari dropdown header. Backend memvalidasi dan menolak (HTTP 422) jika toggle atau pengambilan status dilakukan tanpa parameter `location_id` terpilih (tidak ada *silent fallback*).

### 4.6. Invoice Management (`InvoiceController`)
- **Koleksi Transaksi & Invoice (`getViewData`):**
  - Transaksi yang belum ber-invoice di-scope dengan `$this->applyLocationScope($transactionQuery)`.
  - Invoice di-scope via transaksi dengan `$this->applyLocationScopeVia($invoiceQuery, 'transaction')`.
  - Dropdown kamar modal invoice manual difilter sesuai cabang admin.
  - Dropdown customer difilter ke customer yang pernah bertransaksi di cabang admin.
- **Penyimpanan (`store`, `storeManual`):** Memvalidasi `$this->authorizeLocationId(...)` pada transaksi dan ruangan yang dipilih.
- **Approval Settlement Khusus Finance:** Tab approval settlement (`approvalIndex`, `approveSettlement`, `rejectSettlement`) dikhususkan untuk role `finance` dan melihat pengajuan settlement lintas cabang.

### 4.7. Import Virtual Office via Excel (`VirtualOfficeImport`)
- Pada saat parsing baris Excel, sistem mencocokkan `location_name` dengan database.
- Jika yang mengimpor adalah admin biasa, sistem memvalidasi bahwa baris tersebut memiliki lokasi yang sama persis dengan cabang admin:
  ```php
  if (!$canBypass && (int) $location->id !== (int) $adminUser->location_id) {
      // Tolak baris dan laporkan error baris
  }
  ```
- Superadmin dan Finance diizinkan mengimpor baris dari cabang mana pun dalam satu file Excel.

### 4.8. Manajemen Bonus (`BonusManagementController`)
- **Manual Add Bonus (`manualAddBonus`):** Memvalidasi bahwa customer penerima bonus terdaftar atau pernah bertransaksi di cabang admin login sebelum bonus jam dapat ditambahkan.

### 4.9. Banner Promo (`BannerController` & `banners-promo.blade.php`)
- **API Index (`apiIndex`):** Menyaring promo dengan mencocokkan array JSON `locations` terhadap `location_id` admin cabang (atau promo global tanpa batasan lokasi). Promo cabang lain disembunyikan dari admin biasa.
- **Dropdown Lokasi & Customer (`getLocations`, `getCustomers`):** Disesuaikan dengan cakupan cabang admin.
- **Modal Generate Promo (`banners-promo.blade.php`):** Mengambil data lokasi secara dinamis dari API backend (`/admin/banners/api/locations`) sehingga admin cabang hanya melihat cabangnya sendiri dan otomatis tercentang saat membuat promo.
- **Proteksi Otorisasi Backend (`store`, `show`, `edit`, `update`, `destroy`, `toggleStatus`):** Admin cabang dikunci ke `location_id` miliknya sendiri saat membuat promo. Upaya melihat, mengubah, men-toggle, atau menghapus promo milik cabang lain akan ditolak (403 Forbidden).

### 4.10. Service Highlights (`ServiceHighlightController`)
- **Data Initialization (`getInitialData`):** Memuat tipe ruangan (`RoomType`), highlight fasilitas, dan ruangan fisik (`Room`).
- **Isolasi Ruangan:** Pilihan ruangan spesifik pada modal (*Select Specific Rooms*) difilter menggunakan `$this->applyLocationScope($roomsQuery)`, sehingga admin cabang hanya melihat daftar ruangan di cabangnya sendiri.
- **Sinkronisasi Ruangan Aman:** Pada proses `store` dan `update`, ruangan dari cabang lain tetap terlindungi dan tidak terhapus saat admin cabang memperbarui highlight bersama. Ruangan baru yang dikaitkan divalidasi harus berada pada cabang admin tersebut.
- **Bypass Superadmin & Finance:** Dapat mengaitkan highlight ke seluruh ruangan dari seluruh cabang.

### 4.11. Service Photos / Galeri Fasilitas Cabang (`ServicePhotoController`)
- **Listing Foto (`apiIndex`):** Difilter berdasarkan `location_id` cabang admin.
- **Upload & Hapus:** Admin cabang hanya dapat mengunggah dan menghapus foto untuk fasilitas cabangnya sendiri.

### 4.12. Financial Monitoring (`FinancialMonitoringController`)
- **Monitoring Transaksi & Settlement:** Menggunakan `$this->applyLocationScope(...)` untuk admin cabang.
- **Role Finance & Superadmin:** Memiliki akses bypass penuh ke seluruh data transaksi nasional untuk rekonsiliasi dan laporan bulanan.

### 4.13. Sidebar Navigation Badges (`sidebar.blade.php`)
Badge counter pada navigasi sidebar desktop, modal popup, dan bottom mobile navigation disesuaikan agar tidak menghitung data nasional untuk admin cabang:
- **Pending VO Badge:** Dihitung berdasarkan `location_id` cabang admin.
- **Pending Invoice Badge:** Admin cabang hanya melihat jumlah invoice pending miliknya; Role `finance` melihat jumlah *pending settlement approvals*.
- **Active Addendum Badge:** Dihitung berdasarkan transaksi kontrak di cabang admin.

### 4.14. Surat Keterangan Domisili Virtual Office (`SuratDomisiliController`)
- **Tabel `surat_domisilis`:** Menyimpan `location_id` sebagai foreign key ke tabel `locations`.
- **Listing & API (`index`, `getVoCandidates`):** Menggunakan `$this->applyLocationScope($query)` sehingga admin cabang hanya dapat melihat daftar surat domisili dan kandidat penyewa Virtual Office yang terdaftar di cabangnya sendiri.
- **Penerbitan Surat (`store`):** Memvalidasi `$this->authorizeLocationId($request->location_id)`. Admin cabang otomatis terkunci ke `location_id` miliknya.
- **Proteksi IDOR & Unduh PDF (`download`, `destroy`):** Memverifikasi `$this->authorizeLocationId($suratDomisili->location_id)`. Upaya mengunduh atau menghapus PDF surat domisili milik cabang lain langsung ditolak dengan HTTP 403 Forbidden.
- **Bypass Superadmin & Finance:** Role `finance`, whitelist `SUPERADMIN_USER_IDS` di `config/access.php`, serta calon role `superadmin` dapat melihat dan menerbitkan surat domisili untuk seluruh cabang.
- **Catatan Status Penerapan Superadmin:**
  > **PENTING (Catatan Operasional):** Saat ini role `superadmin` **belum diterapkan / aktif** di lingkungan operasional Urban Office. Oleh karena itu, operasional harian berjalan mandiri di bawah admin tiap-tiap cabang (terisolasi penuh per `location_id`), sedangkan hak akses lintas-cabang (bypass) dikendalikan melalui role `finance` serta whitelist user ID pada konfigurasi `SUPERADMIN_USER_IDS` (`config/access.php`).

---

## 5. Checklist Developer untuk Penambahan Fitur Baru

Setiap kali membuat modul atau controller baru di panel admin, ikuti checklist berikut:

1. [ ] **Gunakan Trait:** Tambahkan `use App\Http\Controllers\Concerns\ScopesByLocation;` pada class controller.
2. [ ] **Scope Query Index:**
   - Jika model memiliki kolom `location_id`: `$this->applyLocationScope($query);`
   - Jika model berelasi (misal via transaction): `$this->applyLocationScopeVia($query, 'transaction');`
3. [ ] **Proteksi Route-Model Binding (IDOR):**
   - Di method `show()`, `edit()`, `update()`, `destroy()`, `download()`, tambahkan:
     ```php
     $this->authorizeLocationId($model->location_id);
     ```
4. [ ] **Isolasi Dropdown / Pilihan:**
   - Dropdown Room, User, atau Service Price harus difilter sesuai cabang admin kecuali `$this->canBypassLocation()`.
5. [ ] **Penyimpanan Data Baru:**
   - Selalu isi `location_id` dengan `$this->canBypassLocation() ? ($request->location_id ?? auth()->user()->location_id) : auth()->user()->location_id`.
6. [ ] **Uji Coba Multi-Role:**
   - Login sebagai **Admin Cabang A**: pastikan tidak dapat melihat/mengakses data Cabang B.
   - Login sebagai **Finance**: pastikan tetap dapat melihat transaksi seluruh cabang untuk persetujuan settlement dan monitoring.
   - Login sebagai **Superadmin**: pastikan akses penuh ke seluruh cabang tanpa batasan.
