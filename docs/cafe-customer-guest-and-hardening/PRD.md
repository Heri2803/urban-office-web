# Implementation Plan (PRD): Aktivasi Menu Cafe Customer (Guest-First), Isolasi Cabang & Monitoring Pesanan

**Status:** Disetujui pada 24 November 2026 (Fase 2)  
**Acuan Spesifikasi:** [product.md](product.md)

---

## 1. Prinsip Arsitektur (Ponytail, Bug Hunter, Security Audit)

- **Zero DB Migration (Reuse):** Memanfaatkan tabel `lunch_options`, `locations.is_cafe_enabled`, `transactions` (`room_type = 'Cafe Order'`), dan `transaction_lunches` yang sudah ada.
- **Strict Multi-Branch Isolation:**
  - `AdminCafeMenuController` menerapkan trait `ScopesByLocation` (`canBypassLocation()`, `authorizeLocationId()`) sehingga Admin Cabang tidak dapat menyentuh menu cabang lain maupun menu Global (`location_id = null`), termasuk pada endpoint AJAX `toggleAvailability()` dan `toggleBranchCafe()`.
- **Guest-First Safety:**
  - `GET /dashboard/cafe` dibuka untuk Guest, tetapi `activeBookings` hanya di-query bila `Auth::check()` (mencegah bug query `user_id IS NULL`).
  - `POST /dashboard/cafe/checkout` tetap berada di dalam grup `middleware('auth')`.

---

## 2. Task Decomposition & File Pinning

### Task 1: Route Guest-First, Hardening `CafeOrderController`, & Model `LunchOption`
- **Files to modify:**
  - `routes/web.php`: Pindahkan `GET /dashboard/cafe` (`dashboard.cafe`) ke luar grup `middleware('auth')` (sejajar dengan `dashboard.booking`), sementara `POST /dashboard/cafe/checkout` (`dashboard.cafe.checkout`) tetap di dalam `middleware('auth')`.
  - `app/Models/LunchOption.php`: Ubah `getImageUrlAttribute()` agar mengembalikan path root-relative `/storage/...` untuk gambar lokal.
  - `app/Http/Controllers/Booking/CafeOrderController.php`:
    - Di `index()`: dukung `$user = Auth::user()` nullable; hanya query `$activeBookings` saat `$user !== null`.
    - Di `checkout()`:
      - Validasi `$menu !== null`, `$menu->is_available`, dan `$menu->location_id === null || (int) $menu->location_id === (int) $location->id`.
      - Jika `delivery_type === 'room_delivery'`, wajibkan `booking_id` valid milik `$user->id`, cabang `$location->id`, status `settlement`, dan `booking_date = today` (`422` bila tidak cocok).
      - Gunakan `$parentBooking->room->room_number` (bukan `->name`).
      - Tambahkan sintesis token Snap aman saat `app()->environment('testing')`.

### Task 2: Hardening Otorisasi Cabang & Tab Pesanan Masuk di `AdminCafeMenuController`
- **Files to modify:**
  - `app/Http/Controllers/Backend/Admin/AdminCafeMenuController.php`:
    - Terapkan `ScopesByLocation` untuk konsistensi aturan bypass Finance/Superadmin vs Admin Cabang.
    - Di `toggleAvailability()`: tolak `403` jika `!$isFinanceOrSuper && ($menu->location_id === null || (int) $menu->location_id !== (int) $user->location_id)`.
    - Di `store()` / `update()` / `destroy()`: pastikan validasi `location_id` fail-closed jika Admin Cabang tidak memiliki `location_id` (`403`).
    - Di `index()`: tambahkan query `$cafeOrders` (`Transaction::withoutGlobalScopes()->where('room_type', 'Cafe Order')->with(['lunches.lunchOption', 'location', 'room', 'user'])`) ter-scope ke cabang untuk Admin Cabang dan lintas cabang untuk Finance/Superadmin, dengan pagination `orders_page` yang mempertahankan tab `orders`.

### Task 3: UI Customer (Sidebar, Beranda, Halaman Cafe) & UI Admin (`/admin/cafe-menu`)
- **Files to modify:**
  - `resources/views/layouts/app.blade.php`: Tambah item menu **Cafe** (`/dashboard/cafe`) di `menuItems` (baik `@auth` maupun `@else`/guest).
  - `resources/views/layouts/dashboard/home.blade.php`: Tambah kartu akses cepat **Urban Cafe** mengarah ke `route('dashboard.cafe')` (bisa langsung diklik Guest tanpa modal login).
  - `resources/views/layouts/dashboard/cafe.blade.php`:
    - Perbaiki `$b->room->name` → `'Ruang ' . $b->room->room_number`.
    - Tambahkan alur Guest JIT Auth saat klik tombol checkout (`window.dispatchEvent(new CustomEvent('open-google-modal', ...))`) dan auto-buka modal checkout jika `?open_checkout=1` + keranjang tidak kosong.
    - Ganti `alert(...)` dengan notifikasi toast (`@include('components.toast')` / `window.showToast`).
  - `resources/views/layouts/admin/cafe-menu.blade.php`:
    - Tambah navigasi 2 tab: **Katalog Menu** (`menu`) & **Pesanan Cafe Masuk** (`orders`) dengan badge jumlah pesanan hari ini/pending.
    - Pada kartu menu Global yang dilihat Admin Cabang, nonaktifkan tombol toggle stok & tampilkan indikator *Read-Only (Menu Global)*.
    - Ganti `alert(...)` dengan toast modern.

### Task 4: Automated Feature Tests & Build Verification
- **Files to create:**
  - `tests/Feature/CafeOrderingAndBranchAccessTest.php`:
    - Uji Guest dapat membuka `GET /dashboard/cafe` (`200 OK`, tanpa kebocoran `activeBookings`), tetapi `POST /dashboard/cafe/checkout` mengarah ke login (`302`/`401`).
    - Uji Customer dapat checkout menu cabang valid (`200 OK`, `room_number` tercatat rapi di catatan `room_delivery`), dan ditolak `422` jika menyisipkan menu cabang lain, menu tidak tersedia, cabang cafe OFF, atau `room_delivery` tanpa booking valid.
    - Uji Admin Cabang hanya bisa CRUD & toggle menu cabangnya sendiri, ditolak `403` saat toggle/edit/hapus menu cabang lain maupun menu Global (`location_id = null`), serta hanya melihat `cafeOrders` cabangnya sendiri.
    - Uji Finance dapat mengelola menu lintas cabang & Global, men-toggle sakelar semua cabang, dan melihat `cafeOrders` semua cabang.
- **Verification commands:**
  - `php artisan test tests/Feature/CafeOrderingAndBranchAccessTest.php`
  - `php artisan test --fail-on-warning --fail-on-risky`
  - `npm.cmd run build` & `php artisan view:cache`
