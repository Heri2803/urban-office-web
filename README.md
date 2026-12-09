# Urban Office — Web App

Aplikasi booking & manajemen coworking space, virtual office, private office, cafe, legalitas/notaris, dan program affiliate Urban Office. Dipakai oleh 5 tipe user: **Customer** (booking, pembayaran, kontrak/addendum, cafe, notaris, affiliate), **Admin Cabang & Finance** (kelola booking, kamar, harga layanan, invoice, kontrak, surat, cafe, payout), **Superadmin** (manajemen cabang, user, mitra, notaris, pricing approval, laporan lintas cabang), **Mitra** (partner/vendor properti), dan **Notaris** (panel pengerjaan layanan legalitas).

## Tech Stack

- **Backend:** Laravel 10 (PHP), MySQL, DomPDF (kontrak, addendum, invoice, struk 76mm)
- **Frontend:** Blade + Alpine.js + Tailwind CSS, build via Vite
- **Payment Gateway:** Midtrans (utama — Snap & webhook/pull-sync), Xendit
- **Integrasi lain:** Google OAuth (login), BalesOtomatis (notifikasi WhatsApp), Web Push & Mobile Push API hook (`user_device_tokens`)

## User Roles & Panel

Role disimpan di kolom `users.role`. Middleware yang menjaga tiap panel:

| Role | Middleware | Route group | Keterangan |
|---|---|---|---|
| `customer` (default) | `auth` (guest-first di home & cafe) | `routes/web.php` | Booking, pembayaran, klaim voucher, invoice, kontrak/addendum, cafe, legalitas, affiliate |
| `admin`, `finance` | `EnsureAdmin` (+ `EnsureFinance` untuk fitur khusus finance) | `routes/admin.php`, `routes/private_office.php` | Kelola booking, room, promo, invoice manual & bundling, setup harga layanan, kontrak/addendum, surat & domisili, cafe POS/inventory, payout |
| `superadmin` | `EnsureSuperadmin` | `routes/superadmin.php` | Manajemen cabang, user, kamar, mitra, notaris, approval pricing override, foto layanan, laporan global |
| `mitra` (harus `mitra.status = approved`) | `CheckMitraAccess` | `routes/mitrapanel.php` | Dashboard mitra — riwayat promo, faktur pajak, payout, dokumen legal, settings |
| `notaris` | `CheckNotarisAccess` | `routes/notarispanel.php` | Dashboard notaris — daftar order legalitas, dokumen, payout, settings |

Session expired → redirect ke halaman `beforelogin`, diatur di [`app/Http/Middleware/Authenticate.php`](app/Http/Middleware/Authenticate.php).

### Hak Akses Multi-Cabang & Bypass Rule
Aplikasi menerapkan isolasi data multi-cabang berbasis lokasi (`location_id`):
- **Admin Cabang:** Hanya dapat melihat, mengelola, dan mengakses data cabangnya sendiri (`auth()->user()->location_id`). Seluruh aksi satuan ID dilindungi dari IDOR via trait `ScopesByLocation` (`authorizeLocationId()`).
- **Superadmin & Finance:** Secara otomatis melewati (*bypass*) filter lokasi untuk monitoring keuangan, persetujuan settlement, setup harga layanan, deposit, dan administrasi global.
- Dokumentasi lengkap: [`docs/MULTI_BRANCH_ACCESS_CONTROL.md`](docs/MULTI_BRANCH_ACCESS_CONTROL.md).

## Struktur Folder & Modul

Controller/Model/View dikelompokkan per domain berikut:

| Modul | Model | Controller | Service pendukung | View utama |
|---|---|---|---|---|
| **Booking & Transaksi (core)** | `Transaction`, `Room`, `RoomType`, `ServicePrice`, `ServicePriceHistory`, `LunchOption` | `Booking/BookingApiController`, `Booking/TransactionController`, `Booking/BookingHistoryController`, `Booking/PaymentController`, `XenditController`, `Backend/Admin/BookingController`, `RoomAssignController`, `RoomStatusController` | `RoomStatusService`, `ServicePhotoOptimizer` | `dashboard/bookingform.blade.php`, `admin/booking-all.blade.php`, `admin/room-*.blade.php` |
| **Promo & Voucher** | `Promo`, `PromoUsage`, `PromoType`, `PromoCategory`, `PromoMetric` | `Promo/CustomerPromoController`, `Backend/Admin/BannerController`, `Backend/Admin/PromoUsageController` | `PromoService` | `admin/banners-promo.blade.php`, `admin/promo-usage.blade.php`, `dashboard/deals.blade.php`, `dashboard/my-vouchers.blade.php` |
| **Invoice, Harga & Finance** | `Invoice`, `ServicePrice`, `ServicePriceHistory` | `Booking/InvoiceController`, `Backend/Admin/InvoiceController`, `Backend/Admin/FinanceServicePriceController`, `Backend/Admin/FinancialMonitoringController` | `InvoicePdfService`, `VirtualOfficePricingService`, `BalesOtomatisService` | `dashboard/invoice.blade.php`, `admin/management-invoice.blade.php`, `admin/finance-service-prices.blade.php`, `invoices/pdf.blade.php` |
| **Kontrak, Addendum & Private Office** | `Contract`, `Addendum` | `Booking/ContractController`, `Backend/Admin/ContractController`, `Backend/Admin/PublicContractController`, `PrivateOfficeLeaseController` | `PrivateOffice/LeaseService`, `PrivateOffice/LeasePeriodService`, `PrivateOffice/DocumentService`, `PrivateOffice/PaymentGateway`, `ManualContractPreviewService`, `ContractPdfParserService` | `admin/management-contract.blade.php`, `admin/management-addendum.blade.php`, `dashboard/contract*.blade.php`, `private-office/` |
| **Surat Masuk/Keluar & Domisili** | `Surat`, `SuratDomisili` | `Booking/SuratController`, `Backend/Admin/SuratController`, `Backend/Admin/SuratDomisiliController` | `BrowserNotificationService` (web + mobile push hook) | `admin/surats/`, `customer/surats/` |
| **Notaris & Legalitas** | `NotarisProfile`, `NotarisService`, `NotarisServiceRequest`, `NotarisServiceDocument`, `NotarisPayout` | `Booking/NotarisCustomerController`, `Backend/NotarisPanel/*`, `Backend/Admin/FinanceNotarisController`, `Backend/Superadmin/NotarisController` | `NotarisService`, `Repositories/Eloquent/NotarisRepository` | `customer/notaris/`, `notarispanel/`, `admin/notaris/`, `superadmin/notaris/` |
| **Cafe POS, Inventory & Voucher** | `CafeIngredient`, `CafeIngredientStock`, `CafeMenuRecipe`, `CafeStockMovement`, `CafeVoucherRule`, `CafeVoucherClaim`, `UserCafeVoucher` | `Booking/CafeOrderController`, `Booking/CafeVoucherController`, `Backend/Admin/AdminCafeMenuController`, `Backend/Admin/AdminCafeVoucherController` | `CafeInventoryService`, `CafeVoucherService`, `Listeners/DeductCafeStockOnSettlement` | `customer/cafe/`, `admin/cafe/` |
| **Affiliate & Referral** | `AffiliateProfile`, `AffiliateCommission`, `AffiliateCommissionRule`, `ReferralCode` | `Booking/AffiliateCustomerController`, `Booking/AffiliateReferralController`, `Backend/Admin/BranchAffiliateController`, `Backend/Admin/FinanceAffiliateController` | `AffiliateCommissionCalculator` | `customer/affiliate/`, `admin/affiliate/` |
| **Bonus/Reward** | `UserBonus`, `BonusRule`, `BonusClaim` | `Booking/BonusController`, `Backend/Admin/BonusClaimController`, `BonusManagementController` | `BonusClaimService` | `dashboard/reward.blade.php` |
| **Virtual Office** | — | `Backend/Admin/VirtualOfficeController` | `VirtualOfficePricingService`, `Exports/VirtualOfficeImportTemplate`, `Imports/VirtualOfficeImport` | `admin/virtual-office-*.blade.php` |
| **Notifikasi Browser & Mobile** | — | `Notification/*` | `BrowserNotificationService` | `components/notification-manager.blade.php`, `public/service-worker.js` |
| **Mitra Panel** | `Mitra`, `MitraPayout`, `MitraDocument` | `Mitra/MitraController`, `Backend/MitraPanel/*` | — | `layouts/mitrapanel/` |
| **Superadmin Panel** | — | `Backend/Superadmin/*` (Branch, Room, User, Booking, Mitra, Notaris, Pricing Approval/Override, Service Photos, Reports) | `Exports/BookingReportExport`, `OccupancyReportExport`, `RevenueReportExport` | `layouts/superadmin/` |
| **Auth, Session & Maintenance** | `User` | `AuthController`, `Auth/GoogleController`, `Auth/ForgotPasswordController` | `FeatureMaintenanceService`, `Hashing/CompatibleBcryptHasher` | `layouts/auth/` |

## Alur Kerja Utama

### 1. Booking → Pembayaran → Invoice → Kontrak / Addendum
1. Customer (atau guest yang melanjutkan checkout setelah login) mengisi form booking (`bookingform.blade.php`) → `BookingApiController` mengambil data ruangan & tarif multi-cabang.
2. Submit → `TransactionController::store`/`storeV2` membuat record `Transaction`. Jika ada `promo_code`, divalidasi via `PromoService::validate()`.
3. Saat `Transaction` dibuat, `TransactionObserver::created()` otomatis membuat 1 `Invoice` kanonikal (`firstOrCreate`, idempotent).
4. Pembayaran melalui Midtrans Snap (`PaymentController`), Xendit (`XenditController`), atau jalur Invoice Manual Admin + approval Finance (termasuk dukungan add-on bundling legalitas & pratinjau kontrak sebelum settlement).
5. Settlement (via webhook maupun fail-safe pull-sync) memicu event `TransactionSettled`:
   - `PromoService::recordUsage()` mencatat pemakaian promo secara atomik (`lockForUpdate()`).
   - `CreateContractOnSettlement` menerbitkan `Contract` baru (untuk transaksi initial).
   - `ActivateAddendumOnSettlement` mengaktifkan `Addendum` perpanjangan tanpa membuat `Contract` ganda.
   - `DeductCafeStockOnSettlement` memotong stok bahan baku cafe berdasarkan resep menu.
6. Customer dapat menandatangani kontrak/addendum secara digital, mengunduh dokumen final setelah TTD + E-Materai lengkap, serta memantau termin pembayaran Private Office.

### 2. Promo & Voucher (Banner / Discount / Voucher / Cafe Voucher)
1. Admin membuat promo di halaman **Generate Promo** (`BannerController`): **Banner** (display), **Discount** (publik di `/deals`), **Voucher** (targeted di `/my-vouchers`).
2. Klaim Discount/Voucher dicatat di `promo_user`; pemakaian tercatat di `promo_usages` setelah transaksi settlement.
3. Voucher minuman Cafe dikelola melalui `AdminCafeVoucherController` & `CafeVoucherService` untuk klaim dan penukaran pada alur pesanan cafe.

### 3. Login, Email Verification & Role Routing
- Mendukung login manual dengan verifikasi email (`AuthController`) atau Google OAuth (`Auth/GoogleController`), dengan kompatibilitas hash bcrypt (`CompatibleBcryptHasher`).
- Setelah login, user diarahkan berdasarkan `users.role` ke panel masing-masing.
- Fitur dapat dikunci sementara secara modular via `config/maintenance.php` dan middleware `CheckFeatureMaintenance`.

## Validasi Penting (Business Rules)

- **Validasi Promo (`PromoService::validate()` & `recordUsage()`):** Rentang tanggal menggunakan `startOfDay()` s.d. `endOfDay()`, Discount/Voucher wajib diklaim terlebih dahulu, dan pencatatan usage dibungkus `DB::transaction()` + `Promo::lockForUpdate()` untuk mencegah race condition kuota.
- **Siklus Kontrak & Addendum:** Nomor urut kontrak resmi tidak pernah dialokasikan saat status masih `pending`. Transaksi renewal wajib diwakili oleh `Addendum` agar tidak menciptakan duplikasi `Contract`.
- **Validasi Role:**
  - `EnsureAdmin` mengizinkan `admin` atau `finance`.
  - `EnsureFinance` membatasi fitur khusus finance (seperti Setup Harga Layanan & approval settlement manual).
  - `EnsureSuperadmin` ketat untuk `superadmin`.
  - `CheckMitraAccess` mewajibkan `role === 'mitra'` **dan** `mitra.status === 'approved'`.
  - `CheckNotarisAccess` menjaga akses panel notaris.

## Environment Variables Penting

Seluruh variabel konfigurasi yang dibutuhkan sudah tercantum di [`.env.example`](.env.example), meliputi:
- Standar Laravel (`APP_*`, `DB_*`, `MAIL_*`, `QUEUE_*`, `SESSION_*`, `REDIS_*`)
- Koneksi website pendamping (`DB_WEBSITE_DATABASE`, `WEBSITE_URL`)
- Payment Gateway (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, `XENDIT_SECRET_KEY`, `XENDIT_PUBLIC_KEY`, `XENDIT_MODE`)
- Google OAuth (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`)
- Notifikasi WhatsApp & Mobile Push (`BALESOTOMATIS_API_KEY`, `BALESOTOMATIS_NUMBER_ID`, `MOBILE_API_URL`, `INTERNAL_PUSH_SECRET`)
- Feature Flags & Maintenance (`PRIVATE_OFFICE_CONTRACTS_ENABLED`, `PRIVATE_OFFICE_NOTIFICATIONS_ENABLED`, `MAINTENANCE_BYPASS_*`, `MAINTENANCE_CONTACT_WA`)
- Default Password Seeder/Import (`FINANCE_USER_DEFAULT_PASSWORD`, `SUPERADMIN_DEFAULT_PASSWORD`, `VO_IMPORT_DEFAULT_PASSWORD`)

## Setup Lokal

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# Lengkapi nilai DB_* dan kredensial layanan di .env
php artisan migrate
php artisan db:seed --class=FinanceUserSeeder
php artisan db:seed --class=SuperadminUserSeeder
```

> Jangan jalankan `php artisan db:seed --class=PromoMetricsSeeder` di database production karena seeder ini membuat data dummy untuk kebutuhan pengujian lokal.
