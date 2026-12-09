# 📊 Progress — Reports & Analytics + Booking (Superadmin)

> Rangkuman pekerjaan sesi ini pada Panel Superadmin **Urban Office**.
> Fokus: mengganti data dummy dengan **data nyata** + memperbaiki bug backend/UI.
> **Tanggal:** 2026-08-04 · **Basis:** Laravel 10, konvensi revenue = `status LIKE 'settlement%'`.

---

## ✅ Ringkasan cepat

| Area | Status | Inti |
|------|:---:|------|
| Reports & Analytics — Revenue | ✅ | Data nyata (settlement-based) + growth nyata + export Excel/PDF |
| Reports & Analytics — Occupancy | ✅ | Okupansi per-room server-side + export Excel/PDF |
| Booking — All Bookings | ✅ | Bug filter "Expired" diperbaiki |
| Booking — Statistics | ✅ | Modal dihapus → drill-down tabel; bug atribusi & modal-stuck diperbaiki |
| Booking — Export Reports | ✅ | Dummy → 155 booking nyata + download Excel/PDF/CSV berfungsi |
| Dashboard | ✅ | Kartu "Booking (All Time)" jadi konsisten all-time |

Data live tervalidasi: **155 transaksi** = 79 settlement · 75 pending · 1 gagal/expired.

---

## 1. Reports & Analytics

### 1a. Revenue Report (`/superadmin/reports/revenue`)
- `ReportController@revenue` + `exportRevenue`. View: `report-revenue` (dummy generator → data nyata via `@json`).
- Metrik **berbasis settlement**: Total Revenue, Paid Transactions, Avg/transaksi, **Growth nyata** vs periode sebelumnya (panjang setara).
- Chart perbandingan periode + breakdown per-service & per-branch dari data nyata; dropdown mitra/cabang/layanan dinamis.
- **Ditunda ke fase Mitra**: kartu Tax / Mitra Share / Net Revenue & breakdown bagi hasil 70/30 disembunyikan (butuh kolom `revenue_share`). Tidak ada angka simulasi tersisa.
- **Export nyata** Excel (`RevenueReportExport`) + PDF (`exports/revenue-pdf`).

### 1b. Occupancy Report (`/superadmin/reports/occupancy`)
- `ReportController@occupancy` + `exportOccupancy`. View: `report-occupancy`.
- Okupansi **per-room** dihitung server-side. Model jam didokumentasikan di controller:
  `availableHours = jam operasional cabang × hari`; `bookedHours = durasi booking lunas` (di-cap ≤ available); `occupancy = booked/available`.
- `date`-filter memicu reload (recompute); `branch/service` difilter client-side.
- Cross-check: Σ revenue per-room **cocok persis** dengan Σ settlement gross ber-`room_id`.
- **Export nyata** Excel (`OccupancyReportExport`) + PDF (`exports/occupancy-pdf`).

**File:** `ReportController.php`, `RevenueReportExport.php`, `OccupancyReportExport.php`, `exports/revenue-pdf.blade.php`, `exports/occupancy-pdf.blade.php`, route `reports.revenue(.export)` & `reports.occupancy(.export)`.

---

## 2. Review pembaruan Booking (buatan sebelumnya) + perbaikan bug

Halaman Dashboard, All Bookings, Booking Statistics, dan controller sudah dibuat sebelumnya. Hasil review + **bug yang diperbaiki**:

1. **Filter "Expired" tak berfungsi** — `booking-all`. Kartu menghitung expired via grup `[expired, cancelled, failed, …]` (hasil 1), tapi filter mencocokkan persis string `'expired'` yang tak ada di data (status riil `failed`). → Filter `'expired'` kini mencakup grup yang sama (trim/case-safe).

2. **Dropdown Period mati** — `booking-statistics`. Terpasang `@change` tapi `recalculateStats()` tak memakai `selectedPeriod`. → Ditambah filter periode nyata (Bulan Ini / 30 Hari / Tahun Ini).

3. **Atribusi cabang menyesatkan** — `booking-statistics`. 39/155 booking (25%) `location_id` NULL; diekslusi di breakdown cabang tapi **dipaksa jadi "Urban Office - Merr"** di breakdown layanan & customer. → Diganti label jujur **"Belum Ditetapkan"**.

4. **Kartu "Booking (All Time)" mismatch** — `dashboard`. Angka utama 155 (all-time) tapi sub settlement/pending ikut terfilter periode. → Ditambah `totalPendingAllTime`; sub kini konsisten all-time (79 / 75).

5. **Modal detail pelanggan "stuck"** — `booking-statistics`. `x-if` pada `<div>` (hanya sah pada `<template>`) melempar error Alpine → binding kosong & tombol tutup mati. → Diperbaiki (bagian dari redesign #3 di bawah).

**Catatan (sengaja tidak diubah):** default service "Private Office" untuk booking tanpa cabang/room adalah asumsi; kartu performa cabang mengecualikan unassigned sehingga `shareOfTotal` menjumlah <100% (jujur).

---

## 3. Booking Statistics — Top Customer Leaderboard (redesign)

Ganti konsep **popup** → **drill-down dalam satu section**:
- Kolom Aksi cukup **satu tombol Detail** ("Filter All Bookings" per baris dihapus).
- Klik Detail → leaderboard diganti **tabel transaksi pelanggan** (kolom: **Order ID · Tipe Layanan · Lokasi Cabang · Nominal · Status**) + tombol **← Kembali**. Modal lama dihapus total.
- **Data diperbaiki**: dulu popup hanya 5 transaksi dengan Order ID acak → kini **seluruh transaksi** dengan **Order ID asli** (`b.id`).
- **Pagination** tabel detail (10/halaman) — muncul otomatis jika >1 halaman.
- **Tombol 🔍 Lihat per baris** → redirect `/superadmin/booking/all?search=<order_id>` (search terisi otomatis & langsung terfilter via `b.id`).
- Ganti filter Cabang/Periode saat membuka detail → otomatis kembali ke leaderboard.

**File:** `booking-statistics.blade.php`.

---

## 4. Export Reports (`/superadmin/booking/reports`)

Dari **vanilla-JS + `sampleData` 15 baris palsu** → **data nyata**:
- `BookingController@reports` (embed 155 booking) + `exportReport` (Excel/PDF/CSV) + `filteredBookingRows`.
- **Dropdown dinamis**: Mitra (3), Branch (3), Service (7) dari data nyata.
- **Filter nyata**: tanggal, mitra, cabang, layanan, status (Settlement/Pending/Expired-grup). Konsisten dengan preview & export (dihitung ulang di server).
- **Kartu ringkasan**: Total Bookings · Settlement · Revenue (Settlement) · Pending (dulu "Occupancy 68%" palsu).
- **Download Excel/PDF/CSV berfungsi** mengikuti filter aktif (dulu tombol mati). Tombol **Share** (non-fungsional) dihapus.
- **Report Type**: Booking nyata; **Revenue/Occupancy → redirect** ke halaman report khusus. Customer/Voucher dihapus (belum dibangun).

**File:** `BookingController.php`, `BookingReportExport.php`, `exports/booking-pdf.blade.php`, `booking-reports.blade.php`, route `booking.reports(.export)`.

---

## 🧾 Daftar file utama disentuh sesi ini

**Controller:** `Backend/Superadmin/ReportController.php` *(baru)*, `Backend/Superadmin/BookingController.php`, `Backend/Superadmin/DashboardController.php`
**Exports:** `RevenueReportExport.php`, `OccupancyReportExport.php`, `BookingReportExport.php` *(semua baru)*
**View report:** `report-revenue.blade.php`, `report-occupancy.blade.php`, `booking-reports.blade.php`
**View export PDF:** `exports/revenue-pdf.blade.php`, `exports/occupancy-pdf.blade.php`, `exports/booking-pdf.blade.php` *(semua baru)*
**View booking:** `booking-all.blade.php`, `booking-statistics.blade.php`, `dashboard.blade.php`
**Route:** `routes/superadmin.php` (reports revenue/occupancy + booking reports, masing-masing + export)

Semua diuji end-to-end (render superadmin HTTP-OK; setiap jalur export mengembalikan response file; hitungan filter cocok dengan DB).

---

## ▶️ Berikutnya

**Mitra Management + Revenue Share** — tambah kolom `revenue_share` di tabel `mitra`, wire `mitra-all` & `revenue-share-mitra` (`MitraController` sudah discaffold), lalu buka kembali kartu bagi hasil (Tax/Mitra Share/Net) di Revenue Report.
