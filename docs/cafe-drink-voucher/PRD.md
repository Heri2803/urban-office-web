# PRD & Technical Implementation Plan — Klaim Voucher Minuman Cafe

**Status:** Draft (Menunggu Persetujuan User)  
**Tanggal:** 25 November 2026  
**Mengacu pada:** [product.md](docs/cafe-drink-voucher/product.md)

---

## 1. Arsitektur Database (1 Migrasi Terpadu)

File migrasi baru: `database/migrations/2026_11_25_170000_create_cafe_drink_voucher_tables.php`

### 1.1 `cafe_voucher_rules` (Aturan / Paket Voucher Minuman)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `name` | `string(255)` | Nama paket, mis. *Voucher Minuman VO Starter* |
| `room_type_trigger` | `string(100) nullable` | `Virtual Office`, `Private Office`, `Coworking Space`, `Sharing Room`, atau `null` (manual) |
| `paket_trigger` | `string(50) nullable` | Filter paket/durasi: `null` (semua), `monthly`, `yearly`, `monthly_or_yearly` |
| `service_category_id` | `unsignedBigInteger nullable` | FK → `service_categories.id` (`nullOnDelete`) |
| `min_gross_amount` | `unsignedBigInteger default 0` | Nominal minimum transaksi pemicu |
| `voucher_type` | `string(20)` | `one_time` atau `monthly` |
| `quota_unit` | `string(20)` | `cup` atau `amount` (Rupiah) |
| `quota_value` | `unsignedBigInteger` | Total kuota untuk `one_time` (cup atau Rp) |
| `monthly_quota_value` | `unsignedBigInteger nullable` | Kuota per bulan untuk `monthly` (cup atau Rp) |
| `duration_months` | `unsignedInteger nullable` | Default jumlah bulan untuk `monthly` (mis. `12`) |
| `valid_days` | `unsignedInteger default 30` | Masa aktif hari untuk `one_time` |
| `max_price_per_cup` | `unsignedBigInteger nullable` | Batas harga maksimal per gelas (khusus `cup`, opsional) |
| `allowed_menu_ids` | `json nullable` | Array `lunch_options.id`; `null` = semua menu kategori `minuman` |
| `is_active` | `boolean default true` | Status aktif aturan |
| `created_by` | `unsignedBigInteger nullable` | FK → `users.id` (`nullOnDelete`) |
| `timestamps` | `timestamps` | |
| `softDeletes` | `softDeletes` | |

### 1.2 `user_cafe_vouchers` (Saldo Voucher Customer — Snapshot)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `user_id` | `unsignedBigInteger` | FK → `users.id` (`cascadeOnDelete`) |
| `cafe_voucher_rule_id` | `unsignedBigInteger nullable` | FK → `cafe_voucher_rules.id` (`nullOnDelete`) |
| `transaction_id` | `unsignedBigInteger nullable` | FK → `transactions.id` (`nullOnDelete`) — sumber otomatis |
| `voucher_type` | `string(20)` | Snapshot `one_time` / `monthly` |
| `quota_unit` | `string(20)` | Snapshot `cup` / `amount` |
| `quota_total` | `unsignedBigInteger` | Total kuota (cup atau Rp) |
| `quota_used` | `unsignedBigInteger default 0` | Kuota terpakai (cup atau Rp) |
| `monthly_quota` | `unsignedBigInteger nullable` | Kuota per bulan untuk `monthly` |
| `max_price_per_cup` | `unsignedBigInteger nullable` | Snapshot batas harga per cup |
| `allowed_menu_ids` | `json nullable` | Snapshot daftar menu spesifik |
| `last_claim_month` | `unsignedTinyInteger nullable` | Bulan klaim terakhir |
| `last_claim_year` | `unsignedSmallInteger nullable` | Tahun klaim terakhir |
| `months_activated` | `unsignedInteger default 0` | Jumlah bulan berbeda yang sudah terpakai |
| `valid_until` | `timestamp` | Batas kadaluarsa voucher |
| `status` | `string(20) default 'active'` | `active`, `fully_used`, `expired` |
| `notes` | `text nullable` | Catatan sumber/manual |
| `created_by` | `unsignedBigInteger nullable` | FK → `users.id` (`nullOnDelete`) |
| `timestamps` | `timestamps` | |
| **Unique** | `(transaction_id, cafe_voucher_rule_id)` | Guard idempotensi: settlement/webhook ganda tidak mungkin menerbitkan voucher 2x |

### 1.3 `cafe_voucher_claims` (Log Penukaran Voucher Minuman)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigIncrements` | PK |
| `user_cafe_voucher_id` | `unsignedBigInteger` | FK → `user_cafe_vouchers.id` (`cascadeOnDelete`) |
| `cafe_transaction_id` | `unsignedBigInteger nullable` | FK → `transactions.id` (`nullOnDelete`) — transaksi `Cafe Order` terkait |
| `location_id` | `unsignedBigInteger nullable` | FK → `locations.id` (`nullOnDelete`) |
| `admin_id` | `unsignedBigInteger nullable` | FK → `users.id` (`nullOnDelete`) — diisi bila diklaim via Admin |
| `claim_channel` | `string(20) default 'admin'` | `admin` atau `customer` |
| `quota_unit` | `string(20)` | `cup` atau `amount` |
| `quota_used` | `unsignedBigInteger` | Jumlah cup (jika `cup`) atau nominal Rp terpakai (jika `amount`) |
| `discount_amount` | `unsignedBigInteger default 0` | Total potongan harga Rp pada pesanan cafe |
| `claim_date` | `date` | Tanggal klaim (acuan kuota bulanan) |
| `status` | `string(20) default 'confirmed'` | `pending`, `confirmed`, `canceled` |
| `notes` | `text nullable` | Catatan/ringkasan menu yang diklaim |
| `timestamps` | `timestamps` | |

### 1.4 Kolom Tambahan (`cafe_voucher_rules` & `locations`)
- `cafe_voucher_rules.follow_lease_expiry` (`boolean`, default `true`): pada tipe `one_time` (Pool), `valid_until` mengikuti akhir masa sewa transaksi.
- `locations.cafe_voucher_claim_enabled` (`boolean`, default `false`, `true` di MERR): menandai outlet tujuan klaim voucher.
- `locations.cafe_monthly_voucher_cup_limit` (`unsignedInteger`, nullable): batas maksimal `cup` terbuka seluruh user dalam 1 bulan (`null` = tidak dibatasi).
- `locations.cafe_monthly_voucher_amount_limit` (`unsignedBigInteger`, nullable): batas maksimal nominal Rp terbuka seluruh user dalam 1 bulan (`null` = tidak dibatasi).

---

## 2. State Machine, Matchmaking Rule & Aturan Bisnis

### 2.1 Pencocokan Paket Pemicu Otomatis (`CafeVoucherService::grantForSettledTransaction`)
Dipanggil saat transaksi mencapai `settlement`:
1. **Dari `TransactionObserver`** (`created` ketika langsung `settlement`, dan `updated` menjadi `settlement`) untuk transaksi non-PO-installment.
2. **Dari `LeaseService::settle`** khusus Private Office skema termin ketika `$item->position === 1` dan `!($document instanceof Addendum)` (sewa PO baru aktif pertama kali).
3. **Guard Umum:**
   - Skip jika `!$transaction->user_id` atau `$transaction->room_type === 'Cafe Order'`.
   - Skip jika transaksi adalah perpanjangan (`Addendum::where('transaction_id', $transaction->id)->exists()`).
   - Cek kecocokan terhadap `cafe_voucher_rules` aktif:
     - `room_type_trigger` cocok dengan `$transaction->room_type`.
     - `paket_trigger`:
       - `null` → lolos semua paket pada `room_type_trigger`.
       - `monthly` → `$transaction->paket` dalam `['monthly','month']` atau `((int) $transaction->bulan > 0 && (int) $transaction->bulan < 12)` atau `service_category_id == 9` (Membership Coworking).
       - `yearly` → `$transaction->paket` dalam `['yearly','year']` atau `((int) $transaction->tahun >= 1)` atau `((int) $transaction->bulan >= 12)`.
       - `monthly_or_yearly` → gabungan syarat `monthly` atau `yearly` (cocok untuk rule **Private Office Bulanan & Tahunan**).
     - `service_category_id` (bila diisi pada rule, mis. `Virtual Office Starter`) harus cocok dengan `$transaction->service_category_id`.
     - `$transaction->gross_amount >= $rule->min_gross_amount`.
   - Prioritas pencocokan: rule spesifik (`service_category_id` + `paket_trigger`) > rule `paket_trigger` > rule umum `room_type_trigger`.
   - **Idempotensi:** Jika sudah ada `UserCafeVoucher` dengan `transaction_id = $transaction->id` & `cafe_voucher_rule_id = $rule->id`, *skip*.
   - **Durasi untuk `monthly`:**
     - Menghitung `$months` dari `custom_end_date`, `tahun * 12`, `bulan`, atau fallback `$rule->duration_months ?: 12`.
     - `quota_total = $monthly_quota_value * $months`.

### 2.2 Kalkulasi Sisa Kuota (`remainingQuota`)
Untuk voucher berstatus `active` dan `valid_until >= today()`:
- Total sisa = `max(0, quota_total - quota_used)`.
- Jika `voucher_type === 'monthly'`:
  - Hitung `$usedThisMonth` = `sum(quota_used)` dari `cafe_voucher_claims` dengan `status IN ('pending','confirmed')` pada bulan & tahun berjalan.
  - Sisa bulan ini = `max(0, monthly_quota - $usedThisMonth)`.
  - Kuota tersedia sekarang = `min($totalRemaining, $remainingThisMonth)`.
  - Validasi batas bulan aktif (`months_activated <= duration_months` jika `usedThisMonth == 0`).

### 2.3 Kalkulasi Potongan Voucher per Keranjang (`previewDiscount`)
Diberikan keranjang item (`LunchOption` + `qty`) dan 1 `UserCafeVoucher`:
1. Filter item yang **eligible**:
   - Jika `allowed_menu_ids` terisi → hanya item dengan `id` dalam daftar tersebut.
   - Jika `allowed_menu_ids` `null` → hanya item berkategori `minuman` (`strtolower($menu->category) === 'minuman'`).
   - Untuk `quota_unit === 'cup'` dan `max_price_per_cup !== null` → hanya item dengan `price <= max_price_per_cup`.
2. **Mode `cup`:**
   - Ambil hingga `$availableCups` unit gelas termahal/berurutan dari item minuman eligible.
   - `cups_used` = total unit minuman yang ditanggung; `discount_amount` = jumlah harga unit-unit tersebut (100% gratis → bila seluruh keranjang adalah minuman yang ditanggung, `payable_amount = 0`).
3. **Mode `amount`:**
   - `eligible_subtotal` = total harga semua item minuman eligible.
   - `discount_amount` = `min($availableAmountRp, $eligibleSubtotal)`.
   - `quota_used` = `discount_amount`.
   - `payable_amount` = `max(0, $cartTotal - $discount_amount)`.

### 2.4 Eksekusi Klaim (`claimFromAdmin` & `checkoutWithVoucher`)
Dilakukan di dalam `DB::transaction()` dengan urutan **lock aman (`lockForUpdate()`)**:
1. Lock baris `user_cafe_vouchers` → re-validasi status, expiry, lokasi cabang (`location_id` aktif & cafe enabled), serta sisa kuota.
2. Validasi seluruh item keranjang terhadap stok bahan baku cabang via `CafeInventoryService::validateCartStock($cartEntries, $locationId)`.
3. **Jika Admin Klaim (`claimFromAdmin`):**
   - Wajib memiliki minimal 1 item minuman eligible dan hasil `payable_amount` **harus `0`** (Admin klaim murni penukaran voucher `Rp 0`; bila saldo `amount` kurang dari total, sistem menolak dengan pesan saldo voucher tidak mencukupi).
   - Buat `Transaction` (`room_type = 'Cafe Order'`, `paket = 'cafe'`, `gross_amount = 0`, `lunch_total = $cartTotal`, `bonus_discount = $discountAmount`, `payment_type = 'cafe_voucher'`, `status = 'settlement'`, `cafe_kitchen_status = 'processing'`).
   - Simpan `transaction_lunches` (`unit_price` tetap mencatat harga normal menu, sementara potongan ditampung di `bonus_discount` dan `gross_amount = 0`).
   - Buat `CafeVoucherClaim` (`status = 'confirmed'`, `claim_channel = 'admin'`, `admin_id = auth()->id()`).
   - Tambah `quota_used` voucher (`fully_used` bila habis).
   - Panggil `CafeInventoryService::deductForSettledOrder($transaction)` agar stok bahan baku terpotong seketika secara idempoten.
4. **Jika Customer Checkout (`/cafe/checkout`):**
   - Jika tidak memilih voucher → alur existing Midtrans unchanged.
   - Jika memilih voucher:
     - **Bila `payable_amount === 0`:** Langsung buat `Transaction` `status = 'settlement'`, `payment_type = 'cafe_voucher'`, `cafe_kitchen_status = 'processing'`, buat `CafeVoucherClaim` `confirmed`, potong `quota_used`, potong stok bahan via `CafeInventoryService::deductForSettledOrder()`, tanpa memanggil Midtrans Snap (`zero_payment: true`).
     - **Bila `payable_amount > 0`:** Buat `Transaction` `status = 'pending'`, `gross_amount = $payableAmount`, `lunch_total = $cartTotal`, `bonus_discount = $discountAmount`, buat `CafeVoucherClaim` `status = 'pending'`, dan buat Snap Token untuk `$payableAmount` (menyertakan item diskon negatif `VOUCHER-CAFE` di `item_details` agar total item Midtrans cocok persis dengan `gross_amount`).
     - Saat transaksi tersebut mencapai `settlement`, `TransactionObserver::finalizeCafeVoucherClaims()` memfinalisasi klaim `pending → confirmed` + memotong `quota_used` (sedangkan `DeductCafeStockOnSettlement` memotong stok bahan).
     - Saat transaksi gagal/expired, `TransactionObserver` mengubah klaim `pending → canceled`.

### 2.5 Pembatalan Klaim (`cancelClaim`)
- Admin/Finance dapat membatalkan klaim dari tab **Monitoring** jika `cafe_transaction` belum berstatus `cafe_kitchen_status = 'completed'`:
  - `CafeVoucherClaim.status = 'canceled'`, `quota_used` dikembalikan ke `user_cafe_vouchers` (dan status kembali `'active'` jika belum expired), transaksi ditandai `cancel`, serta stok bahan baku yang sebelumnya terpotong oleh transaksi tersebut dikembalikan via `CafeStockMovement` (`adjustment_in`) secara aman.

### 2.6 Dampak Laporan Keuangan Cafe (`CafeInventoryService::summarizeSettledOrdersFinance`)
- `gross_revenue` menjumlahkan `transactions.gross_amount` → untuk klaim penuh voucher otomatis terhitung **Rp 0**, dan untuk transaksi campuran hanya menghitung porsi rupiah yang benar-benar dibayar customer.
- `estimated_hpp` tetap menghitung HPP dari semua `transaction_lunches` sehingga HPP minuman gratis otomatis mengurangi/tercatat di *Estimasi Pendapatan Bersih*.

---

## 3. Desain UI & Integrasi Menu

### 3.1 Admin Sidebar (`resources/views/layouts/admin/components/sidebar.blade.php`)
Menambahkan item ke-4 di dalam dropdown **Cafe & F&B Menu**:
- **Voucher Minuman** (`route('admin.cafe-vouchers.page')`) + badge jumlah voucher aktif / opsional ringkas.

### 3.2 Halaman Baru Admin (`resources/views/layouts/admin/cafe-vouchers.blade.php`)
Mengikuti gaya visual `bonus-management.blade.php` & `cafe-menu.blade.php` dengan 3 tab:
1. **Tab Klaim Voucher:**
   - Pencarian customer ber-voucher aktif (combobox search) → menampilkan kartu rincian voucher aktif (sisa cup/Rp bulan ini & expired date).
   - Pilihan Cabang (terkunci untuk Admin Cabang; selectable untuk Finance), Metode Penyerahan (`Ambil di Barista` / `Antar ke Ruangan` jika ada booking hari ini), daftar **Menu Minuman Eligible** dengan badge status resep (`Tersedia` / `Habis`), ringkasan **Total Tagihan: Rp 0 (Ditanggung Voucher)**, tombol **Klaim Minuman Sekarang**.
2. **Tab Monitoring & Riwayat:**
   - Filter per Cabang (Finance), Status (`active`/`fully_used`/`expired`), Search customer, + tombol **+ Tambah Voucher Manual** (khusus Finance).
   - Sub-tabel / toggle antara **Daftar Saldo Voucher Customer** (detail pemakaian bulanan) dan **Riwayat Klaim Voucher** (channel Admin/Customer, menu yang diklaim, status dapur, tombol *Batalkan* bila belum selesai).
3. **Tab Paket / Aturan Voucher:**
   - Daftar aturan `cafe_voucher_rules`; Admin Cabang melihat tampilan *read-only* (*"Hanya Finance yang dapat mengelola paket voucher"*), sedangkan **Finance / Superadmin** melihat tombol **+ Tambah Paket**, **Edit**, **Aktif/Nonaktif**, dan **Hapus**.

### 3.3 Customer Portal (`cafe.blade.php`, `my-vouchers.blade.php`, & `home.blade.php`)
- **Checkout (`/dashboard/cafe`):** Di panel **Ringkasan Pesanan / Keranjang** (saat user login & outlet mendukung klaim voucher seperti MERR), menampilkan selector **Gunakan Voucher Minuman** (mendukung auto-select dari `?voucher_id=...`, `Rp 0` bypass Midtrans, maupun bayar selisih via Midtrans). Jika dibuka di cabang non-MERR, menampilkan info pindah cepat ke outlet MERR.
- **Dompet Voucher (`/dashboard/my-vouchers`):** Menampilkan section **Voucher Minuman Cafe Saya** (sisa kuota efektif, status batas bulanan MERR, dan tombol **Pakai di Cafe →**), serta menonaktifkan tampilan *"Wallet is Empty"* bila user sudah memiliki voucher minuman aktif.
- **Beranda (`/dashboard/home`):** Menampilkan badge `Free!` di ikon Cafe dan banner trigger **Anda Punya Voucher Minuman Cafe!** (khusus saat customer login memiliki voucher minuman aktif) yang mengarah ke `/dashboard/cafe` & `/dashboard/my-vouchers`.

---

## 4. Rencana Task Terurut (File & Test Pinning)

### Task 1: Skema DB & Model Inti
- **Buat:**
  - `database/migrations/2026_11_25_170000_create_cafe_drink_voucher_tables.php`
  - `app/Models/CafeVoucherRule.php`
  - `app/Models/UserCafeVoucher.php`
  - `app/Models/CafeVoucherClaim.php`
- **Verifikasi:** `php artisan migrate` sukses & relasi model valid.

### Task 2: `CafeVoucherService` & Hook Settlement (`TransactionObserver` + `LeaseService`)
- **Buat:** `app/Services/CafeVoucherService.php`
- **Modifikasi:**
  - `app/Observers/TransactionObserver.php` (panggil `giveCafeVoucherForTransaction`, `finalizeCafeVoucherClaims`, & release claim pending pada `expire`/`cancel`)
  - `app/Services/PrivateOffice/LeaseService.php` (panggil `CafeVoucherService::grantForSettledTransaction` saat initial settlement PO `$item->position === 1 && !$item->addendum_id`)
  - `app/Services/CafeInventoryService.php` (tambah helper `restoreForCanceledOrder()` bila klaim voucher dibatalkan sebelum `completed`, menjaga audit ledger `cafe_stock_movements`)
- **Tests:** Unit/Feature test pemberian otomatis VO, PO Bulanan/Tahunan, Coworking Bulanan, Sharing Room, idempotensi webhook & termin PO ke-2+, serta pembatalan klaim.

### Task 3: Backend Admin & Customer API + Routes
- **Buat:**
  - `app/Http/Controllers/Backend/Admin/AdminCafeVoucherController.php` (`use ScopesByLocation`, otorisasi ketat `canManageVoucherRules()` = Finance/Superadmin `403` untuk Admin Cabang pada rule CRUD & manual-add, branch scoping pada klaim & monitoring)
  - `app/Http/Controllers/Booking/CafeVoucherController.php` (API customer: `eligible`, `index`, `claims`)
- **Modifikasi:**
  - `app/Http/Controllers/Booking/CafeOrderController.php` (dukung `user_cafe_voucher_id` pada `/cafe/checkout`, `payable_amount = 0` langsung settlement & potong stok, `payable_amount > 0` potong item diskon di Midtrans)
  - `routes/admin.php` & `routes/web.php`
- **Tests:** Otorisasi `403` lintas cabang & non-Finance, klaim Admin `Rp 0` potong stok, checkout Customer `Rp 0` & campuran Midtrans.

### Task 4: Frontend Blade Admin (`/admin/cafe-vouchers`), Sidebar, & Checkout Customer (`/dashboard/cafe`)
- **Buat:** `resources/views/layouts/admin/cafe-vouchers.blade.php`
- **Modifikasi:**
  - `resources/views/layouts/admin/components/sidebar.blade.php` (tambah link *Voucher Minuman* di grup dropdown *Cafe & F&B Menu*)
  - `resources/views/layouts/dashboard/cafe.blade.php` (selector voucher di keranjang & flow checkout Rp 0)
- **Verifikasi:** `npm.cmd run build` + `php artisan view:cache` bersih tanpa uncompiled arbitrary CSS.

### Task 5: Comprehensive Feature Test Suite & Full Regression
- **Buat:** `tests/Feature/CafeDrinkVoucherTest.php`
- **Verifikasi akhir:** `php artisan test --fail-on-warning --fail-on-risky` seluruh suite hijau 100%.
