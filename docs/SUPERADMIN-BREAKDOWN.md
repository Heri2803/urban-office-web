# 🛡️ Super Admin — Breakdown & Rencana Implementasi

> Dokumen ini menggabungkan **rencana fitur Super Admin** dengan **kondisi aktual codebase** (Laravel 10).
> Tujuannya: jadi acuan kerja yang realistis — mana yang tinggal diisi logic, mana yang harus dibangun dari nol.
>
> **Terakhir direview:** 2026-08-03

---

## 0. Konsep Peran (Role)

| Peran | Cakupan | Role string di kode | Catatan |
|-------|---------|--------------------|---------|
| **Admin Receptionist** | Cabang sendiri | `admin` | Dipakai 17 tempat. **Jangan di-rename**, cukup ganti label di UI. |
| **Finance** | Keuangan | `finance` | Sudah ada di kode, belum masuk breakdown → perlu diputuskan posisinya. |
| **Super Admin** | Pusat, semua cabang | `superadmin` | Middleware `EnsureSuperadmin` sudah cek `role==='superadmin'`. |
| **Customer** | Pelanggan | `customer` | — |

**Tanggung jawab Super Admin:**
- Akses SEMUA cabang
- Manage users & permissions
- Content management global
- Analytics & reports global
- System settings

---

## 1. Pemetaan Istilah (PENTING)

Istilah di breakdown ≠ nama entitas di kode. Selalu pakai kolom kanan saat ngoding:

| Istilah breakdown | Entitas di codebase |
|-------------------|---------------------|
| Branch / Cabang | Model **`Location`** (`location_id`) |
| Mitra | Model **`Mitra`** |
| Admin Receptionist | `User` dengan `role = 'admin'` |
| Voucher | Sistem **`Promo`** yang sudah ada (jangan bikin entitas baru) |

**Relasi yang SUDAH ADA di model (tidak perlu diubah):**
- `Mitra hasMany Location` — 1 Mitra → banyak Cabang ✅
- `Location hasMany User (role=admin)` — 1 Cabang → banyak Admin ✅
- `User.location_id` — 1 Admin → 1 Cabang ✅
- `Location hasMany Room` — 1 Cabang → banyak Room ✅

---

## 2. Status Scaffolding (kondisi saat ini)

Kerangka Super Admin **sudah dibangun sebagian**:
- ✅ `routes/superadmin.php` (prefix `superadmin`, middleware `auth` + `superadmin`)
- ✅ `app/Http/Middleware/EnsureSuperadmin.php`
- ✅ ~24 view Blade di `resources/views/layouts/superadmin/`
- ⚠️ Mayoritas route masih **closure** `return view(...)` — belum ada controller/data
- ✅ Controller dengan logic nyata baru: **Dashboard**, **PricingApproval**, **PricingOverride**

Legend status:
- 🟢 **Ada logic** — controller + data sudah jalan
- 🟡 **Scaffold** — view + route ada, tapi masih closure (belum ada data)
- 🔴 **Belum ada** — tabel/model/fondasi belum ada, bangun dari nol

---

## 3. Halaman Super Admin

### 🟢 1. Dashboard Super Admin
Overview semua cabang: total revenue, total bookings, active admins, system health.
Charts: revenue per branch, booking trends, occupancy rate, top branches.
Branch quick stats per cabang.
> **Status:** `DashboardController` sudah ada. Perlu dilengkapi query agregasi lintas `Location`.

### 🟡 2. Branch Management
CRUD cabang. Tabel: Branch, Location, Rooms, Active, Revenue, Action (View/Edit/Deactivate/Settings).
> **Status:** view `branches-all`, `branches-settings` ada (closure). Butuh `BranchController` + query dari `Location`.

### 🟡 3. User Management
Kelola Admin Receptionist. Tabel: Name, Branch, Email, Status, Action (Edit/Reset Password/Deactivate/Activity Log).
> **Status:** view `user-manage-all` ada (closure). Butuh `UserManagementController`. **Activity Log per user** tergantung fitur #9 (belum ada).

### 🟡 4. Content Management (Global)
Tabs: Service Photos, Banner Promo, Service Highlights. Upload konten global, push ke selected branches.
> **Status:** view `content-photos/banner/highlight` ada. Model `ServicePhoto`, `ServiceHighlight`, `Promo` sudah ada → tinggal wiring. Fitur "push ke cabang tertentu" butuh kolom relasi konten↔location.

### 🟢 5. Pricing Management (Global)
Master pricing semua cabang + branch override + approval price change.
> **Status:** paling matang. `ServicePrice` punya `request_status`, kolom request, relasi `parent` (override). `PricingApprovalController` + `PricingOverrideController` sudah jalan.

### 🟡 6. Voucher & Promo Management
Generate & manage voucher: usage limit, expiration, branch-specific/global, auto-generate code.
> **Status:** ⚠️ **JANGAN bikin sistem voucher baru.** Sudah ada `Promo`, `PromoType`, `PromoUsage`, `promo_user`, `PromoMetric`. "Voucher" = promo berkode. Reuse sistem ini.

### 🟢 7. Reports & Analytics
Revenue / Booking / Occupancy / Customer / Admin Performance report. Filter by Mitra. Export Excel/PDF/CSV.
> **Status:** ✅ **Revenue & Occupancy SELESAI** (`ReportController` + export Excel/PDF nyata). Agregasi dari `Transaction` per `Location` (revenue settlement-based; occupancy per-room). Filter mitra/cabang/layanan/periode jalan. Lihat "Progres Fase 2". Report Customer & Admin Performance belum digarap.

### 🔴 8. System Settings
Tabs: General, Payment, Notification, Integration.
> **Status:** **belum ada tabel `settings`.** Config sekarang di `.env`. Butuh tabel + model settings kalau mau editable via UI.

### 🔴 9. Activity Log (Audit Trail)
Tracking system-wide: Time, User, Branch, Action. Filter by branch/user/action/date.
> **Status:** **tidak ada tabel/model/mekanisme.** Rekomendasi: pakai `spatie/laravel-activitylog`, jangan bikin manual.

### 🔴/🟡 10. Approval Center
Review & approve: price change, discount >30%, new admin request.
> **Status:** approval **price change** sudah jalan (via `ServicePrice`). Approval **diskon** & **admin baru** belum ada. Rekomendasi: bikin satu tabel `approvals` **polymorphic**, lalu migrasikan price-approval ke sana.

---

## 4. Struktur Sidebar Super Admin

```
📊 Dashboard              → Overview All Branches, Key Metrics, Quick Actions
🤝 Mitra Management       → All Mitra, Add Mitra, Revenue Share Report
🏢 Branch Management      → All Branches, Add Branch, Branch Settings
👥 User Management        → All Admins, Add Admin, Roles & Permissions, Activity Log
📅 Booking (View Only)    → All Bookings, Statistics, Export
🏨 Room Management (View) → All Rooms, Room Statistics
🎨 Content Management     → Photos, Banner Promo, Service Highlights (global)
💰 Pricing Management     → Master Pricing, Branch Override, Approval Requests
🎟️ Voucher & Promo        → Create, Active, Usage Reports  (pakai sistem Promo)
📊 Reports & Analytics    → Revenue, Occupancy, Customer, Admin Performance
✅ Approval Center        → Pending (badge), History
⚙️ System Settings        → General, Payment, Notifications, Integrations
📜 Activity Log           → Audit Trail, System Logs
⚙️ My Profile             → Update Profile, Change Password, Logout
```

---

## 5. Risiko Teknis (WAJIB diperhatikan)

### 🚨 a) LocationScope — Super Admin bisa "buta" data cabang lain
`app/Models/Scopes/LocationScope.php` memfilter query otomatis by `location_id`.
Saat ini hanya aktif untuk `role==='admin'`, jadi superadmin aman.
**Pastikan** setiap controller superadmin baru benar-benar bisa lihat semua cabang. Kalau logika scope diubah, fitur "Access SEMUA cabang" bisa diam-diam ikut terfilter.

### 🚨 b) Voucher vs Promo — jangan sistem paralel
Reuse `Promo` dkk. Bikin entitas "Voucher" terpisah = duplikasi & pusing sinkronisasi.

### 🚨 c) RBAC granular belum ada
Sekarang RBAC = satu kolom string `role`. **Tidak ada** `spatie/permission`.
**Rekomendasi:** JANGAN dulu bikin permission granular. Pertahankan role-string. Halaman "Roles & Permissions" jadikan read-only / nice-to-have.

---

## 6. Prioritas Implementasi (revisi berdasar fondasi yang ada)

**Fase 1 — Wiring (data sudah ada, tinggal query):**
1. Dashboard (agregasi lintas Location)
2. Branch Management
3. User Management
4. Booking View (read-only) & Room View (read-only)

**Fase 2 — Perlu sedikit fondasi:**
5. Approval Center generik (tabel `approvals` polymorphic — sekalian rapikan price-approval)
6. Reports & Analytics (agregasi `Transaction` per Location/Mitra)
7. Content & Pricing global (sebagian sudah ada)
8. Mitra Management + Revenue Share (tambah kolom % bagi hasil di `Mitra`)

**Fase 3 — Bangun dari nol:**
9. Activity Log (pakai `spatie/laravel-activitylog`)
10. System Settings (tabel `settings` baru)

**Nice to Have (tunda):**
- Voucher Management (kalau Promo sudah cukup)
- Roles & Permissions granular (RBAC)

---

## 7. Strategi Implementasi

### Pendekatan: **Vertical Slice (per-halaman full-stack)** — BUKAN full backend dulu

Alasan dipilih untuk project ini:
- View sudah di-scaffold → tiap halaman **hampir jadi** begitu controller di-wire. Sekali garap langsung bisa dites end-to-end.
- Menghindari menumpuk banyak controller yang tak pernah diuji sampai akhir (bug integrasi menumpuk di ujung).
- Progres kelihatan & bisa divalidasi per halaman.

### Alur kerja tiap page-group:
```
wire controller → hubungkan ke view → tes jalan (login superadmin) → lanjut grup berikutnya
```

### Fase 0 — Fondasi Bersama (dikerjakan SEKALI di depan) — ✅ SELESAI
- [x] **LocationScope bypass** untuk superadmin — tervalidasi (superadmin lihat 3 cabang, admin lihat 1)
- [x] **Seed user superadmin** — `SuperadminUserSeeder` (email `superadmin@urbanoffice.com`)
- [x] **Base layout + sidebar** — `layouts/superadmin.blade.php` + `components/sidebar.blade.php` sudah ada
- [x] **Middleware + route** — `EnsureSuperadmin` terdaftar, 38 route superadmin aktif

### Urutan Vertical Slice (ikut prioritas fase):
```
Fase 1: Dashboard ✅ → Branch Mgmt ✅ → User Mgmt ✅ → Booking View ✅ → Room View ✅  (SELESAI)
Fase 2: Reports ✅ → Mitra + Revenue Share (▶ berikutnya) → Content/Pricing global → Approval Center
Fase 3: Activity Log → System Settings
```

### Progres Fase 1
- [x] **Dashboard** — `DashboardController@index` + view. Agregasi lintas cabang: total revenue (transaksi lunas), total booking, admin aktif, total cabang; chart Revenue per Cabang (bar) & Tren Booking 6 bulan (line); tabel statistik per cabang + top cabang. Diuji end-to-end (login superadmin → HTTP 200, data ter-render). **Metrik okupansi** = room unik dibooking bulan ini ÷ total room.
- [x] **Branch Management** — `BranchController` (index/store/update/toggle/destroy) + view `branches-all` (data mock → nyata, select mitra/kota dinamis, fetch nyata, tombol Aktif/Nonaktif). Migrasi kolom `locations`: `is_active`, `phone`, `open_time`, `close_time`. Model `Location` + relasi `mitra()`. CRUD diuji end-to-end (create/update/toggle/delete HTTP 200, data kembali bersih). Delete diblok bila cabang punya transaksi/room/admin.
- [x] **User Management** — `UserController` (index/store/update/reset-password/toggle) + view `user-manage-all` (dummy → nyata, fetch nyata). Migrasi kolom `users.is_active`. Kelola Admin Receptionist (role=admin): tambah admin (password sementara di-generate & ditampilkan), reset password, aktif/nonaktif, edit (mitra otomatis mengikuti cabang). Guard: hanya user role `admin` yang bisa dikelola (403 untuk lainnya). Diuji end-to-end termasuk login admin baru dengan password sementara.
- [x] **Booking View (read-only)** — `BookingController@index` + view `booking-all` (mock → nyata: `mitras` bersarang + 155 booking dari `transactions`). Filter mitra/cabang/status/tanggal & stats jalan. Aksi tulis (Assign Room, Cancel, Check-in, Manual Booking) dinetralkan jadi notice read-only. `bookingStatus` diturunkan dari status pembayaran (tabel tak punya lifecycle booking terpisah). Diuji end-to-end (HTTP 200, JSON parse OK n=155).
- [x] **Room View (read-only)** — `RoomController@index` + view `room-manage-all` (mock → nyata: 13 room dari `rooms`). Dropdown mitra/cabang/tipe layanan didinamiskan dari data nyata; filter/group/sort & stats jalan. Aksi tulis (set maintenance) dinetralkan jadi notice read-only. Harga room ditandai `-` (dikelola di Pricing Management). Diuji end-to-end (HTTP 200, 13 room ter-embed).

> **Fase 1 SELESAI** ✅ — kelima slice (Dashboard, Branch, User, Booking-view, Room-view) sudah wired ke data nyata & diuji.
> Catatan: view Booking & Room menyimpan data mock lama sebagai blok komentar `/* nonaktif */` (bukan dihapus) demi keandalan edit — aman, tidak dieksekusi.

> **Bug diperbaiki saat Fase 1** (root cause sama):
> 1. Model `User` punya cast `'password' => 'hashed'` → seeder **tidak boleh** `Hash::make()` lagi (double-hash bikin login gagal). Diperbaiki di `SuperadminUserSeeder` & `FinanceUserSeeder`.
> 2. Nilai `.env` dengan karakter `#` harus **diberi tanda kutip** (`"SuperAdmin#2026"`), kalau tidak `#` dianggap komentar.
>
> **Catatan nama tabel (mudah keliru):** Mitra = tabel `mitra` (singular), Kota = tabel `citys`, Cabang = tabel `locations`. Nama mitra ada di kolom `nama_lengkap_ktp`.
>
> **Temuan Fase 3:** model `User` sudah punya relasi `logs()` ke `App\Models\ActivityLog`, tapi model/tabel `ActivityLog` belum ada — relevan saat mengerjakan Activity Log.

### Progres Fase 2
- [x] **Reports & Analytics** — `ReportController` (`revenue`, `occupancy`, `exportRevenue`, `exportOccupancy`) + view `report-revenue` & `report-occupancy` (dummy generator → data nyata).
  - **Revenue:** 155 transaksi di-embed (`@json`), difilter/dipaginasi di client. Metrik **berbasis settlement** (`status LIKE 'settlement%'`): Total Revenue, Paid Transactions, Avg/transaksi, **Growth nyata** vs periode sebelumnya (panjang setara). Chart perbandingan periode + breakdown per-service & per-branch dari data nyata. Dropdown mitra/cabang/layanan dinamis.
  - **Occupancy:** okupansi **per-room** dihitung server-side; `date`-filter memicu reload (recompute), `branch/service` difilter client-side. Model jam didokumentasikan di controller (availableHours = jam operasional cabang × hari; bookedHours = durasi booking lunas, di-cap ≤ available). Cross-check: Σ revenue per-room == Σ settlement gross ber-`room_id` (cocok persis).
  - **Export nyata** Excel (`RevenueReportExport`, `OccupancyReportExport`) + PDF (`exports/revenue-pdf`, `exports/occupancy-pdf`) via `maatwebsite/excel` & `dompdf`. Tombol export lama (alert simulasi) diganti redirect ke route export dengan query filter.
  - **Ditunda ke fase Mitra:** kartu Tax / Mitra Share / Net Revenue & "Revenue Breakdown for Selected Mitra" (bagi hasil 70/30) disembunyikan — butuh kolom `revenue_share` nyata. Tidak ada angka simulasi tersisa di UI.
  - Diuji end-to-end (render superadmin HTTP-OK; revenue len≈94KB/155 tx; occupancy 13 room; keempat jalur export mengembalikan response file).
  - Catatan: `report-occupancy` masih menyimpan fungsi dummy (`generateRoomData`/`generateTrendData`) yang **tak lagi dipanggil** (fallback, tidak dieksekusi).

> **▶ Berikutnya: Mitra Management + Revenue Share.** Tambah kolom `revenue_share` di tabel `mitra`, wire `mitra-all` & `revenue-share-mitra`. Setelah itu, buka kembali kartu bagi hasil di Revenue Report. (`MitraController` sudah discaffold.)

### Pengecualian penting:
Untuk 3 fitur tanpa fondasi (**Activity Log, System Settings, Approval Center**), **migrasi tabel dibuat saat masuk grup itu** — bukan di Fase 0 — agar skema dirancang sesuai kebutuhan nyata halaman, bukan menebak di awal.

---

## 8. Tabel Baru yang Diperlukan

| Tabel | Untuk fitur | Prioritas |
|-------|-------------|-----------|
| `approvals` (polymorphic) | Approval Center (#10) | Fase 2 |
| `activity_log` (via spatie) | Activity Log (#9) | Fase 3 |
| `settings` | System Settings (#8) | Fase 3 |
| kolom `revenue_share` di `mitra` | Revenue Share | Fase 2 |
| kolom relasi konten↔location | Push content to branch (#4) | Fase 2 |

---

## 9. Fitur Khusus Super Admin (target)

- Multi-branch selector (switch view antar cabang)
- Push content ke selected branches
- Bulk actions (apply ke banyak cabang)
- Approval workflow (price change, discount, dll)
- Advanced filtering & sorting
- Data export (Excel, PDF, CSV) — package sudah tersedia ✅
- Email blast ke semua cabang
- System backup & restore
- Revenue share calculation per Mitra
- Filter by Mitra di semua reports
- Dashboard group by Mitra
