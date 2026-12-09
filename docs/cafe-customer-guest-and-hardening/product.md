# Product Specification: Aktivasi Menu Cafe Customer (Guest-First), Isolasi Cabang & Monitoring Pesanan

**Tanggal:** 2026-11-24  
**Status:** Disetujui pada 24 November 2026 (*Spec Before Code* — Fase 1)  
**Cakupan:** Menampilkan menu **Urban Cafe** di navigasi & beranda Customer (bisa dijelajahi Guest), perbaikan seluruh bug hasil audit pada `CafeOrderController` & `AdminCafeMenuController`, penegakan isolasi cabang ketat untuk Admin Cabang vs bypass penuh Finance, serta tab ringkas **Pesanan Cafe Masuk** di `/admin/cafe-menu`.

---

## 1. Latar Belakang & Tujuan

Halaman katalog pemesanan Cafe Customer (`/dashboard/cafe`) dan manajemen menu Admin/Finance (`/admin/cafe-menu`) sudah ada di codebase, namun:
1. Menu **Cafe** belum ditampilkan di **Sidebar** maupun **Beranda Customer**, dan masih dikunci `middleware('auth')` sehingga pengunjung (*Guest*) belum bisa melihat katalog sebelum login.
2. Audit keamanan dan fungsional menemukan beberapa bug nyata:
   - Admin Cabang masih bisa men-toggle stok menu **Global** (`location_id = null`) pada `toggleAvailability()`.
   - Mode **Antar Ruangan** mencetak nama ruangan kosong karena memanggil `$room->name` alih-alih `$room->room_number`.
   - `CafeOrderController::checkout()` belum memvalidasi kepemilikan cabang menu (`location_id`), belum aman terhadap null menu, dan meloloskan `room_delivery` tanpa `booking_id` valid.
   - Belum ada tab monitoring khusus untuk melihat daftar **Pesanan Cafe Masuk** (`room_type = 'Cafe Order'`) di halaman `/admin/cafe-menu`.

---

## 2. Persona Pengguna & Matriks Hak Akses

| Persona | Hak Akses & Aturan |
|---|---|
| **Guest (Belum Login)** | Dapat membuka `/dashboard/cafe` dari Sidebar & Beranda, memilih outlet/cabang, melihat status buka/tutup cafe, mencari/memfilter menu, serta menambahkan item ke keranjang (`sessionStorage`). Saat klik **Bayar / Checkout**, modal login JIT (`open-google-modal`) muncul dan mengarahkan kembali ke `/dashboard/cafe?location_id=...&open_checkout=1` setelah login. Endpoint `POST /dashboard/cafe/checkout` tetap wajib `auth`. |
| **Customer (`customer`)** | Dapat memesan menu cafe dari cabang yang aktif (`is_cafe_enabled = true`) dengan opsi **Pick Up (Ambil)** atau **Antar Ruangan** (khusus booking aktif `settlement` hari ini di cabang yang sama) dan membayar via Midtrans Snap. |
| **Admin Cabang (`admin`)** | **Terkunci ketat pada `users.location_id` miliknya:** hanya dapat menambah, mengedit, menghapus, dan men-toggle ketersediaan stok (`is_available`) untuk menu milik cabangnya sendiri, serta men-toggle sakelar buka/tutup cafe (`is_cafe_enabled`) cabangnya sendiri. **Ditolak (`403`)** menyentuh menu cabang lain maupun menu **Global** (`location_id = null`). Hanya melihat **Pesanan Cafe Masuk** cabangnya sendiri. |
| **Finance (`finance`) & Superadmin (`superadmin`)** | **Bypass penuh seluruh cabang:** dapat mengelola menu semua cabang dan menu **Global**, mengendalikan sakelar buka/tutup seluruh cabang, serta memantau **Pesanan Cafe Masuk** lintas cabang (dengan filter cabang). |

---

## 3. Aturan Bisnis & Alur Pengguna

### A. Navigasi & Guest-First di Portal Customer
1. **Sidebar Customer (`layouts/app.blade.php`) & Beranda (`layouts/dashboard/home.blade.php`):**
   - Menambahkan item menu **Cafe** (`/dashboard/cafe`) pada sidebar desktop (untuk *Auth* dan *Guest*) serta kartu akses cepat **Urban Cafe** di Beranda Customer.
2. **Halaman Katalog `/dashboard/cafe`:**
   - Route `GET /dashboard/cafe` dipindahkan keluar dari grup `middleware('auth')` agar bisa diakses Guest maupun Customer login.
   - Saat Guest membuka `/dashboard/cafe`, query `activeBookings` dilewati (`collect()`, tanpa query `where('user_id', null)` sesuai guard `AGENTS.md`).
   - Saat Guest klik tombol checkout di modal keranjang, sistem memicu event `open-google-modal` dengan `redirectTo` ke `/dashboard/cafe?location_id={id}&open_checkout=1` sehingga setelah login keranjang tetap pulih dari `sessionStorage` dan modal checkout terbuka otomatis.

### B. Perbaikan Bug Checkout & Pengelolaan Menu
1. **Isolasi Cabang Ketat (`AdminCafeMenuController`):**
   - `toggleAvailability()` wajib menolak `403` apabila Admin Cabang mencoba mengubah menu cabang lain **atau** menu Global (`$menu->location_id === null`).
   - Di UI `cafe-menu.blade.php`, tombol toggle/edit/hapus pada menu Global disembunyikan atau dinonaktifkan bagi Admin Cabang dengan label *"Menu Global (Read-Only)"*.
2. **Validasi Checkout Ketat (`CafeOrderController::checkout`):**
   - Setiap item menu wajib ada di database, `is_available = true`, dan dimiliki oleh cabang terpilih (`$menu->location_id === null || (int) $menu->location_id === (int) $location->id`).
   - Jika `delivery_type === 'room_delivery'`, `booking_id` wajib diisi dan terverifikasi milik `$user->id`, berada di `$location->id`, berstatus `settlement`, dan bertanggal hari ini (`422` bila tidak valid).
   - Label ruangan memakai `$room->room_number` (bukan `$room->name`).
   - Di environment `testing`, token Snap disintesis lokal tanpa menembak HTTP Midtrans eksternal (sesuai standar CI repo).
3. **Aset Gambar & Toast Modern:**
   - `LunchOption::getImageUrlAttribute()` mengembalikan URL root-relative `/storage/...` agar konsisten di semua proxy/domain.
   - Mengganti dialog `alert(...)` di `cafe.blade.php` dan `cafe-menu.blade.php` dengan notifikasi toast non-blocking.

### C. Tab Ringkas "Pesanan Cafe Masuk" di `/admin/cafe-menu`
- Menambahkan tab **`Pesanan Masuk`** berdampingan dengan tab **`Katalog Menu`** di halaman `/admin/cafe-menu`:
  - Menampilkan daftar transaksi `room_type = 'Cafe Order'` (terbaru di atas) lengkap dengan Order ID, Nama Customer, Cabang, Mode (*Pick Up* / *Antar Ruangan* + nomor ruangan), rincian item & qty (`transaction_lunches`), total nominal, dan status pembayaran (`pending`, `settlement`, `expire`).
  - Admin Cabang otomatis terkunci pada `location_id` miliknya; Finance/Superadmin melihat semua cabang dengan filter cabang & status.

---

## 4. Di Luar Cakupan (*Out-of-Scope*)

- Tidak menambah tabel atau kolom database baru (seluruh data memanfaatkan `locations.is_cafe_enabled`, `lunch_options`, `transactions`, dan `transaction_lunches` yang sudah ada).
- Tidak membangun sistem kitchen display / status dapur multi-tahap (`menunggu barista` → `dimasak` → `diantar`) di fase ini; cukup monitoring pesanan masuk dan status pembayarannya.
- Tidak mengubah perhitungan invoice/kontrak Virtual Office maupun Private Office.
