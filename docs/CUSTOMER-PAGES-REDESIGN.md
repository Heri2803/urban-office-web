# Daftar Halaman Role Customer — Untuk Redesign (Konsep Baru, Tanpa Sidebar ala Traveloka)

> Inventaris lengkap semua halaman (view Blade) + route yang termasuk role **Customer**
> (bukan admin, bukan mitra/partner panel, bukan superadmin/internal staff).
> Tujuan: memastikan tidak ada halaman customer yang terlewat saat redesign.

---

## 🔑 Temuan Arsitektur Paling Penting

Semua halaman dashboard customer meng-`@extends('layouts.app')`, dan file
`resources/views/layouts/app.blade.php` **secara global meng-include sidebar di setiap halaman**:

```
layouts/app.blade.php  (MASTER LAYOUT)
 ├── @include notification-manager   (global)
 ├── @include sidebar                ← SIDEBAR ADA DI SINI (semua halaman)
 ├── @include navbar-back            (global, tombol back)
 ├── @yield('content')               ← isi tiap halaman
 └── @include maintanance-modal, commingsoon-modal, promo-modal (global)
```

➡️ Untuk konsep baru **tanpa sidebar ala Traveloka**, titik utama yang harus diubah adalah
`layouts/app.blade.php` + `layouts/components/sidebar.blade.php`.
Namun tiap halaman `content`-nya dibuat dengan asumsi ada `margin-left` untuk sidebar,
jadi **setiap halaman di bawah tetap perlu disesuaikan layout-nya**.

Catatan tambahan:
- `layouts/dashboard/home.blade.php` bahkan meng-`@include` sidebar **lagi** di baris 6 (ada 2x include di beranda).
- Halaman **Auth = standalone** (full HTML sendiri, `<!DOCTYPE>`, TANPA `@extends layouts.app`) → sudah bebas sidebar.

---

## 📄 Daftar Halaman Customer per Fitur

### 1. Auth / Onboarding (publik, pra-login)

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Landing pra-login | `layouts/auth/beforelogin.blade.php` | `/beforelogin` (`beforelogin`) | — | Standalone (HTML sendiri) |
| Login | `layouts/auth/login.blade.php` | `/login` (`login`) | — | Standalone |
| Register | `layouts/auth/register.blade.php` | `/register` (`register`) | — | Standalone |
| Lupa Password | `layouts/auth/forgotpassword.blade.php` | `/forgotpassword` (`password.request`) | — | Standalone |
| Reset Password | `layouts/auth/reset-password.blade.php` | `/reset-password/{token}` (`password.reset`) | — | Standalone |

### 2. Dashboard / Beranda

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Beranda | `layouts/dashboard/home.blade.php` | `/dashboard/home` (`dashboard.home`) | `sidebar`, `userstatus`, `promo-modal` | `layouts.app` |
| Panggilan/Calls | `layouts/dashboard/calls.blade.php` | `/dashboard/calls` (`dashboard.calls`) | `callsbar` | `layouts.app` |

### 3. Sewa / Booking

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Form Sewa/Booking | `layouts/dashboard/bookingform.blade.php` | `/dashboard/bookingform` (`dashboard.booking`) | `userstatus`, `roomcard` | `layouts.app` |
| Invoice Booking | `layouts/dashboard/bookinginvoice.blade.php` | `/dashboard/bookinginvoice` (`dashboard.bookinginvoice`) | — | `layouts.app` |
| Riwayat / Reward Transaksi | `layouts/dashboard/reward.blade.php` | `/dashboard/reward` (`dashboard.reward`) **dan** `/transactions` (`transactions.index`) | — | `layouts.app` |

### 4. Surat Masuk / Pesan (Virtual Office)

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Mails / Pesan Transaksi | `layouts/dashboard/mails.blade.php` | `/dashboard/mails` (`dashboard.mails`) **dan** `/transaction/{id}` (`dashboard.transaction.show`) | `mailsbar`, `document-upload-modal` | `layouts.app` |
| Surat Saya (list) | `customer/surats/index.blade.php` | `/dashboard/my-surats` (`dashboard.surats.index`) | — | `layouts.app` |
| Detail Surat | `customer/surats/show.blade.php` | `/dashboard/my-surats/{surat}` (`dashboard.surats.show`) | — | `layouts.app` |

### 5. Invoice

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Daftar Invoice | `layouts/dashboard/invoice.blade.php` | `/dashboard/invoice` (`dashboard.invoice`) + `/invoice/{order_id}` (`invoice.generate`) | `invoice` (component) | `layouts.app` |

> Download PDF invoice memakai `layouts/invoices/pdf.blade.php` (template PDF, bukan halaman layar — tidak perlu redesign UI).

### 6. Kontrak / Contract (Virtual Office)

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Kontrak Saya | `layouts/dashboard/contract.blade.php` | `/customer/contracts` (`customer.contracts.index`) | `invoice` (component) | `layouts.app` |
| Perpanjang Kontrak | `layouts/dashboard/contract-renew.blade.php` | `/customer/contracts/{contract}/renew` (`customer.contracts.renew.form`) | `midtrans-payment-modal` | `layouts.app` |
| Perpanjang Addendum | `layouts/dashboard/addendum-renew.blade.php` | `/customer/addendums/{addendum}/renew` (`customer.addendums.renew.form`) | `midtrans-payment-modal` | `layouts.app` |

### 7. Mitra (customer mendaftar jadi mitra)

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Info Mitra | `layouts/dashboard/mitra.blade.php` | `/dashboard/mitra` (`dashboard.mitra`) | — | `layouts.app` |
| Proses Mitra | `layouts/dashboard/prosesmitra.blade.php` | `/dashboard/prosesmitra` (`dashboard.prosesmitra`) | — | `layouts.app` |
| Form Pendaftaran Mitra | `layouts/dashboard/mitraform.blade.php` | `/dashboard/mitraform` (`dashboard.mitraform`) | `userstatus` | `layouts.app` |

> ⚠️ Ini beda dengan **panel mitra** (`routes/mitrapanel.php`, `layouts/mitrapanel/*`) yang untuk role mitra yang sudah aktif — **bukan** scope customer.

### 8. Akun / Profil

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Profil | `layouts/dashboard/profile.blade.php` | `/dashboard/profile` (`dashboard.profile`) | — | `layouts.app` |
| Edit Profil | `layouts/components/editprofile.blade.php` | `/profile/{id}/edit` (`profile.edit`) | — | (dikembalikan sebagai view/partial) |

### 9. Promo / Voucher

| Halaman | File Blade | Route/URL | Include/Partial | Layout |
|---|---|---|---|---|
| Deals (publik) | `layouts/dashboard/deals.blade.php` | `/deals` (`deals`) | — | `layouts.app` |
| Voucher Saya | `layouts/dashboard/my-vouchers.blade.php` | `/dashboard/my-vouchers` (`dashboard.my-vouchers`) | — | `layouts.app` |

---

## 🧩 Komponen/Partial Reusable (dipakai lintas halaman customer)

| Komponen | File | Dipakai di |
|---|---|---|
| **Master Layout** | `layouts/app.blade.php` | SEMUA halaman dashboard customer |
| **Sidebar** ⭐ | `layouts/components/sidebar.blade.php` | Global via `app.blade.php` (semua halaman) + include ganda di `home` |
| Navbar Back | `layouts/components/navbar-back.blade.php` | Global via `app.blade.php` |
| Notification Manager | `layouts/components/notification-manager.blade.php` | Global via `app.blade.php` |
| Promo Modal | `layouts/components/promo-modal.blade.php` | Global (app) + `home` |
| Maintenance / Coming Soon Modal | `layouts/components/maintanance-modal.blade.php`, `commingsoon-modal.blade.php` | Global via `app.blade.php` |
| User Status | `layouts/components/userstatus.blade.php` | `home`, `bookingform`, `mitraform` |
| Invoice (component) | `layouts/components/invoice.blade.php` | `invoice`, `contract` |
| Midtrans Payment Modal | `layouts/components/midtrans-payment-modal.blade.php` | `contract-renew`, `addendum-renew` |
| Room Card | `layouts/components/roomcard.blade.php` | `bookingform` |
| Calls Bar | `layouts/components/callsbar.blade.php` | `calls` |
| Mails Bar | `layouts/components/mailsbar.blade.php` | `mails` |
| Document Upload Modal | `layouts/components/document-upload-modal.blade.php` | `mails` |
| Edit Profile | `layouts/components/editprofile.blade.php` | route `profile.edit` |

Komponen kebijakan lain yang tersedia (dipanggil via modal/route, jaga konsistensinya):
`privacy-policy`, `terms-of-service`, `return-refund-policy`, `delivery-policy`.

---

## ✅ Checklist Redesign (agar tidak terlewat)

Centang saat selesai. Kolom **Status**: `⬜ Belum` / `🟨 Proses` / `✅ Selesai`.

### Struktur / Layout global (prioritas utama — mengendalikan sidebar)

| Status | Item | File |
|:---:|---|---|
| ⬜ | Master layout (hapus/ubah sidebar → topnav) | `layouts/app.blade.php` |
| ⬜ | Sidebar | `layouts/components/sidebar.blade.php` |
| ⬜ | Navbar back | `layouts/components/navbar-back.blade.php` |

### Halaman Auth

| Status | Halaman | File |
|:---:|---|---|
| ⬜ | Landing pra-login | `layouts/auth/beforelogin.blade.php` |
| ⬜ | Login | `layouts/auth/login.blade.php` |
| ⬜ | Register | `layouts/auth/register.blade.php` |
| ⬜ | Lupa Password | `layouts/auth/forgotpassword.blade.php` |
| ⬜ | Reset Password | `layouts/auth/reset-password.blade.php` |

### Halaman Dashboard Customer

| Status | Halaman | File |
|:---:|---|---|
| ⬜ | Beranda | `layouts/dashboard/home.blade.php` |
| ⬜ | Calls | `layouts/dashboard/calls.blade.php` |
| ⬜ | Form Sewa/Booking | `layouts/dashboard/bookingform.blade.php` |
| ⬜ | Invoice Booking | `layouts/dashboard/bookinginvoice.blade.php` |
| ⬜ | Riwayat/Reward | `layouts/dashboard/reward.blade.php` |
| ⬜ | Mails / Pesan | `layouts/dashboard/mails.blade.php` |
| ⬜ | Surat Saya (list) | `customer/surats/index.blade.php` |
| ⬜ | Detail Surat | `customer/surats/show.blade.php` |
| ⬜ | Daftar Invoice | `layouts/dashboard/invoice.blade.php` |
| ⬜ | Kontrak Saya | `layouts/dashboard/contract.blade.php` |
| ⬜ | Perpanjang Kontrak | `layouts/dashboard/contract-renew.blade.php` |
| ⬜ | Perpanjang Addendum | `layouts/dashboard/addendum-renew.blade.php` |
| ⬜ | Info Mitra | `layouts/dashboard/mitra.blade.php` |
| ⬜ | Proses Mitra | `layouts/dashboard/prosesmitra.blade.php` |
| ⬜ | Form Mitra | `layouts/dashboard/mitraform.blade.php` |
| ⬜ | Profil | `layouts/dashboard/profile.blade.php` |
| ⬜ | Edit Profil | `layouts/components/editprofile.blade.php` |
| ⬜ | Deals | `layouts/dashboard/deals.blade.php` |
| ⬜ | Voucher Saya | `layouts/dashboard/my-vouchers.blade.php` |

---

## 📝 Catatan Penting

- **`reward` dan `mails` masing-masing dipakai 2 route** (reward juga di `/transactions`; mails juga di `/transaction/{id}`) — cukup redesign 1 file, otomatis kena keduanya.
- **`layouts/invoices/pdf.blade.php` & `layouts/invoices/index.blade.php`** = template PDF/cetak, bukan halaman UI layar → **di luar scope** redesign visual.
- Controller `CustomerMessageController` mereferensikan `customer/messages/index` & `customer/messages/conversation`, tapi **file blade-nya tidak ada** dan tidak ter-route di web customer → kemungkinan dead code, tidak dimasukkan.
- Sumber route customer: `routes/web.php`. Route admin/mitra/superadmin ada di file terpisah (`admin.php`, `mitrapanel.php`, `superadmin.php`) — **bukan** scope customer.
