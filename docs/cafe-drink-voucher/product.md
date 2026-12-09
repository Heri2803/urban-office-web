# Product Specification — Klaim Voucher Minuman Cafe

**Status:** Draft (Menunggu Persetujuan User)  
**Tanggal:** 25 November 2026  
**Repositori:** `web-app-urbanoffice`

---

## 1. Latar Belakang & Tujuan Bisnis
Untuk meningkatkan *retention* dan *benefit* tenant layanan kantor (Virtual Office, Private Office, Coworking Space, dan Sharing Room) sekaligus menguji alur pemesanan Cafe secara end-to-end, Urban Office membutuhkan fitur **Klaim Voucher Minuman Cafe** yang mengadopsi pola **Bonus Meeting VO**:
1. **Pemberian Voucher Otomatis & Manual:** Customer otomatis mendapatkan saldo voucher minuman saat transaksi paket layanan tertentu berstatus `settlement`, atau dapat diberikan secara manual oleh Finance/Admin.
2. **Fleksibilitas Kuota (`Cup` atau `Nominal Rp`):** Paket voucher dapat dikonfigurasi berbasis **jumlah gelas (`cup`)** (mis. 2 cup/bulan) maupun berbasis **nominal saldo harga (`amount` Rp)** (mis. Rp 50.000/bulan), baik sekali pakai (`one_time`) maupun berulang bulanan (`monthly`).
3. **Dual-Channel Claim (Admin & Customer):** Klaim voucher dapat dilakukan oleh **Admin Cabang/Barista/Finance** melalui halaman manajemen khusus di panel admin, **maupun langsung oleh Customer** saat checkout di katalog `/dashboard/cafe`.
4. **Integrasi Stok & Keuangan Akurat:** Setiap klaim minuman tetap membentuk pesanan `Cafe Order` yang masuk ke antrean dapur *Pesanan Cafe Masuk* (`sedang diproses`), **memotong stok bahan baku resep cabang secara otomatis**, dan mencatat **nominal tagihan/omset Rp 0** untuk porsi yang ditanggung voucher (HPP bahan tetap terhitung sebagai biaya promo).

---

## 2. Persona & Matriks Hak Akses

| Fitur / Aksi | Customer | Admin Cabang (`admin`) | Finance / Superadmin |
|---|---|---|---|
| Pakai/klaim voucher saat checkout di `/dashboard/cafe` | Ya (miliknya sendiri) | Ya (bila checkout sbg penyewa) | Ya |
| Lihat daftar & riwayat klaim voucher milik sendiri | Ya | - | - |
| Halaman Admin **Voucher Minuman** (Tab Klaim & Monitoring) | Tidak (403) | Ya (hanya cabang sendiri) | Ya (semua cabang) |
| Klaimkan voucher untuk customer di Admin | Tidak (403) | Ya (cabang sendiri) | Ya (cabang terpilih) |
| Tambah voucher manual ke customer | Tidak (403) | Tidak (403) | Ya |
| Kelola (Tambah/Edit/Hapus) **Paket/Aturan Voucher** | Tidak (403) | Read-Only (403 bila ubah) | Ya |

> **Catatan Otorisasi (`AGENTS.md` §2):**  
> Sesuai arahan bisnis, **hanya Finance (dan Superadmin)** yang berhak membuat, mengubah, menghapus paket aturan voucher minuman, serta menambah voucher manual. **Admin Cabang** dibatasi hanya untuk melihat aturan (*read-only*), melakukan **Klaim Voucher**, dan **Monitoring** customer/cabangnya sendiri (`ScopesByLocation`).

---

## 3. Aturan Bisnis Utama

### A. Paket Pemicu Otomatis Saat Settlement
Saat transaksi layanan mencapai status **`settlement`**, sistem mencocokkan aturan aktif (`cafe_voucher_rules`) dengan layanan berikut:
1. **Virtual Office** (berdasarkan paket `service_category_id`, mis. Starter, Business, Priority, Luxury, Empire — atau semua VO jika kategori tidak dibatasi).
2. **Private Office** khusus sewa **Bulanan & Tahunan** (`paket` `monthly`/`yearly`, atau kontrak sewa bulanan/tahunan `bulan >= 1` / `tahun >= 1`; paket `hourly`/`daily` dikecualikan).
   - Catatan idempotensi: Untuk PO skema termin/angsuran (`LeaseService`), voucher hanya diberikan **1x saat pembayaran awal (`position = 1`)** pada sewa baru, tidak berulang pada pembayaran termin ke-2/3/4 maupun transaksi perpanjangan (Addendum).
3. **Coworking Space** khusus **Bulanan** (`paket` `monthly` / `bulan >= 1` / kategori `Membership Coworking Space`; pass harian/pelajar tidak memicu kecuali diatur khusus).
4. **Sharing Room** (transaksi `Sharing Room` yang `settlement`).

### B. Tipe Periode & Satuan Kuota Fleksibel
Setiap aturan/voucher mendukung kombinasi berikut:
1. **Periode:**
   - `one_time`: Kuota total berlaku hingga `valid_days` hari sejak terbit.
   - `monthly`: Kuota diperbarui setiap bulan kalender (dengan batas maksimal per bulan + total durasi bulan mengikuti kontrak/durasi sewa atau aturan).
2. **Satuan Kuota (`quota_unit`):**
   - **`cup` (Jumlah Gelas):**
     - Contoh: 2 cup/bulan (total 24 cup untuk kontrak 12 bulan).
     - Opsional `max_price_per_cup` (jika diisi, mis. Rp 30.000, voucher hanya berlaku untuk minuman seharga `<= Rp 30.000`; jika kosong, berlaku untuk harga minuman apa pun).
     - Saat diklaim untuk minuman, harga yang ditanggung voucher = `100%` (nominal transaksi porsi voucher = **Rp 0**).
   - **`amount` (Nominal Harga / Rupiah):**
     - Contoh: Rp 50.000/bulan (atau Rp 100.000 sekali pakai).
     - Saat diklaim di Admin: total harga minuman yang dipilih tidak boleh melebihi sisa saldo voucher bulan ini/total sehingga nominal bayar tetap **Rp 0**.
     - Saat diklaim di `/dashboard/cafe` (Customer): nominal voucher mengurangi total harga minuman sampai **Rp 0** (jika saldo voucher >= total minuman), atau mengurangi sebesar sisa saldo voucher jika customer memesan lebih dari sisa voucher / campur menu makanan (selisih dibayar via Midtrans).
3. **Cakupan Menu Minuman:**
   - Default berlaku untuk **semua menu kategori `minuman`**, atau dapat dibatasi ke **menu minuman tertentu saja** (`allowed_menu_ids`) pada pengaturan aturan oleh Finance.

### C. Cakupan Cabang (Terbit di Semua Cabang → Klaim Khusus Outlet MERR) & Kuota Terbuka Bulanan
1. **Terbit Lintas Cabang, Klaim di MERR:**
   - Transaksi VO / PO / Coworking / Sharing Room dari **cabang mana pun** tetap menerbitkan saldo voucher ke akun customer.
   - Penukaran / klaim voucher sementara diarahkan khusus ke **outlet Cafe MERR** (`cafe_voucher_claim_enabled = true` pada `locations`), baik saat klaim via Admin MERR maupun saat Customer memilih outlet MERR di `/dashboard/cafe`.
2. **Kuota Terbuka Bulanan (*Monthly Promo Budget* — Kontrol Finance):**
   - Finance dapat mengatur batas promo cafe terbuka per bulan untuk outlet klaim (MERR), dengan opsi mengisi **Batas Maks Cup/Bulan**, **Batas Maks Nominal Rp/Bulan**, **keduanya**, atau **mengosongkannya** (*Tanpa Batas*, ditandai badge info jelas).
   - **Hanya Finance** yang berhak mengatur batas kuota bulanan ini; **Admin Cabang** hanya bersifat *monitoring* (lihat sisa kuota).
   - **Aturan Bottleneck Saat Klaim:** Jumlah maksimal yang dapat diklaim = `min(Sisa Voucher User, Sisa Kuota Terbuka Bulan Ini)`. Contoh: user punya `5 cup` tetapi sisa kuota terbuka bulan ini tinggal `1 cup` → hanya bisa klaim `1 cup`, sementara sisa `4 cup` (untuk voucher bulanan yang reset) maupun sisa pool tahunan VO tetap utuh menunggu reset kuota terbuka pada bulan berikutnya.

---

## 4. Alur Pengguna (*User Journey*)

### Alur 1 — Finance Mengatur Paket Voucher Minuman
1. Finance membuka sidebar **Cafe & F&B Menu → Voucher Minuman** (`/admin/cafe-vouchers`).
2. Masuk ke tab **Paket / Aturan Voucher** → klik **+ Tambah Paket Voucher**.
3. Pilih layanan pemicu (`Virtual Office`, `Private Office Bulanan/Tahunan`, `Coworking Space Bulanan`, `Sharing Room`, atau `Manual Saja`), paket/durasi, tipe periode (`Monthly`/`One-Time`), satuan kuota (`Cup` atau `Nominal Rp`), batasan menu minuman, dan simpan.

### Alur 2 — Pemberian Otomatis Saat Settlement
1. Customer membeli layanan (mis. Virtual Office atau Private Office Bulanan/Tahunan) hingga `settlement`.
2. Sistem otomatis membuat record `user_cafe_vouchers` berstatus `active` (idempoten per transaksi).

### Alur 3A — Klaim oleh Admin / Barista di Halaman Admin (`/admin/cafe-vouchers`)
1. Customer datang ke bar/cafe dan meminta klaim voucher minuman.
2. Admin Cabang/Finance membuka tab **Klaim Voucher**:
   - Cari & pilih customer yang memiliki voucher minuman aktif (di-scope ke cabang admin).
   - Pilih voucher aktif customer (tampil sisa kuota bulan ini & masa berlaku, mis. `Sisa 2 Cup bulan ini` atau `Sisa Rp 50.000`).
   - Pilih outlet (terkunci di cabang Admin; Finance bisa pilih cabang) dan metode penyerahan (`Ambil di Barista` / `Antar ke Ruangan`).
   - Pilih menu minuman yang eligible & jumlahnya (menu beresep dengan stok `0 porsi` otomatis terkunci/Habis).
3. Klik **Proses Klaim Voucher**:
   - Server memvalidasi kuota voucher + stok bahan resep (`CafeInventoryService`), membuat transaksi `Cafe Order` dengan **`gross_amount = 0`** (`status = settlement`, `cafe_kitchen_status = 'processing'`), memotong kuota voucher, dan memotong stok bahan baku cabang.
   - Pesanan otomatis tampil di tab **Pesanan Cafe Masuk** agar barista tinggal klik **Tandai Selesai** setelah minuman dibuat.

### Alur 3B — Klaim Langsung oleh Customer di `/dashboard/cafe`
1. Customer login membuka `/dashboard/cafe`, memilih outlet cabang yang aktif, lalu memasukkan minuman ke keranjang.
2. Jika customer memiliki voucher minuman aktif yang cocok dengan item minuman di keranjang, pada panel keranjang muncul opsi **Gunakan Voucher Minuman** (menampilkan sisa cup / sisa saldo Rp).
3. Customer mencentang/memilih voucher lalu klik **Checkout**:
   - **Jika total tagihan menjadi `Rp 0`:** Pesanan langsung `settlement` tanpa membuka popup Midtrans, kuota voucher & stok bahan langsung terpotong, dan pesanan langsung masuk antrean dapur (`Sedang Diproses`).
   - **Jika masih ada sisa tagihan (`> Rp 0`, mis. pesan makanan tambahan atau melebihi nominal voucher):** Popup Midtrans muncul hanya untuk selisih tagihannya; klaim voucher berstatus `pending` hingga pembayaran Midtrans `settlement` (dan otomatis dilepas bila transaksi `expire`/`cancel`).

---

## 5. Batasan Ruang Lingkup (*Scope*)
### In-Scope (Dikerjakan Sekarang)
- 3 tabel database baru: `cafe_voucher_rules`, `user_cafe_vouchers`, `cafe_voucher_claims`.
- Service terpusat `CafeVoucherService` untuk pencocokan aturan settlement, kalkulasi sisa kuota (`cup`/`amount`, `one_time`/`monthly`), pemakaian voucher oleh Admin maupun Customer, validasi stok via `CafeInventoryService`, serta pembatalan klaim aman.
- Integrasi otomatis saat settlement di `TransactionObserver` (VO, Coworking, Sharing Room) dan `LeaseService::settle` (PO Bulanan/Tahunan initial settlement & Addendum perpanjangan), plus tombol **Sinkronkan Tenant Aktif** khusus Finance untuk backfill transaksi aktif yang sudah settlement sebelum rule dibuat.
- Tampilan dompet **Voucher Minuman Cafe Saya** di `/dashboard/my-vouchers` dan kartu trigger **Voucher Minuman Cafe Aktif** di Beranda `/dashboard/home` lengkap dengan tombol langsung ke `/dashboard/cafe`.
- Halaman Admin khusus **Voucher Minuman** (`/admin/cafe-vouchers`) dengan 3 tab (`Klaim Voucher`, `Monitoring & Riwayat`, `Paket Voucher` + fitur Tambah Manual oleh Finance), masuk ke dropdown sidebar **Cafe & F&B Menu**.
- Integrasi pemilihan & checkout **Voucher Minuman** di `/dashboard/cafe` (mendukung pembayaran penuh `Rp 0` bypass Midtrans maupun kombinasi bayar selisih via Midtrans).
- Feature Tests komprehensif (otorisasi `403` untuk Admin Cabang pada rule/manual-add & cross-branch isolation, trigger settlement VO/PO/Coworking/Sharing, kuota `cup` & `amount`, pemotongan stok bahan & omset Rp 0, idempotensi, serta checkout customer).

### Out-of-Scope (Ditunda)
- Kode voucher publik / kupon teks manual untuk guest tanpa akun (sistem voucher ini melekat pada akun customer Urban Office).
- Penggabungan (*stacking*) beberapa voucher minuman dalam 1 transaksi checkout yang sama (1 transaksi = maks 1 voucher minuman aktif).
- Transfer kuota voucher antar akun customer.
