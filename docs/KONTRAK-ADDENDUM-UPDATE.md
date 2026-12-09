# Update Halaman Kontrak & Addendum

Dokumen ini merangkum kondisi saat ini, temuan masalah, dan rencana update untuk fitur
**Manajemen Kontrak & Addendum** (sisi Admin dan Customer) pada aplikasi Web App Urban Office.

- **Tanggal disusun:** 7 Agustus 2026
- **Modul terkait:** Kontrak (Contract) & Addendum Virtual Office
- **Status:** draft rencana — belum semua diimplementasikan

---

## 1. Ringkasan Arsitektur Saat Ini

Alur end-to-end kontrak Virtual Office:

1. Transaksi VO berstatus `settlement` → `TransactionObserver::updated()` men-*fire* event
   `TransactionSettled` → listener `CreateContractOnSettlement` membuat **Contract berstatus `draft`**.
2. Admin membuka **Manajemen Kontrak**, klik *Generate PDF* → status `draft` → `active`,
   kontrak mendapat `contract_number`, `file_path`, `public_token` (QR verifikasi).
3. Customer membuka **Kontrak Saya**, klik *Perpanjang* → `renewProcess()` membuat
   transaksi baru + invoice baru + **Addendum berstatus `draft`**, lalu bayar via Midtrans.

### File Kunci

| Lapisan | File |
|---|---|
| Controller Admin | `app/Http/Controllers/backend/Admin/ContractController.php` |
| Controller Public (verifikasi QR) | `app/Http/Controllers/backend/Admin/PublicContractController.php` |
| Controller Customer | `app/Http/Controllers/Booking/ContractController.php` |
| Model | `app/Models/Contract.php`, `app/Models/Addendum.php` |
| Listener settlement | `app/Listeners/Createcontractonsettlement.php` |
| Event wiring | `app/Providers/EventServiceProvider.php` |
| Observer transaksi | `app/Observers/TransactionObserver.php` |
| Webhook pembayaran | `app/Http/Controllers/Booking/MidtransWebHookController.php` |
| View Admin Kontrak | `resources/views/layouts/admin/management-contract.blade.php` |
| View Admin Addendum | `resources/views/layouts/admin/management-addendum.blade.php` |
| View Customer | `resources/views/layouts/dashboard/contract.blade.php` |
| Route Admin | `routes/admin.php` (prefix `contracts`, `addendums`) |
| Route Customer/Public | `routes/web.php` (prefix `customer`, route `*.verify`) |

---

## 2. Temuan Masalah

### 🔴 Kritis (mematahkan alur perpanjangan)

**K1 — Addendum draft tidak pernah menjadi `active`.**
Tidak ada kode (observer/listener/webhook/aksi admin) yang mengubah status Addendum
`draft` → `active`. Event `TransactionSettled` hanya terhubung ke `CreateContractOnSettlement`
(`EventServiceProvider.php`), yang hanya menangani Contract. Akibat: **customer sudah bayar,
tapi addendum nyangkut `draft` selamanya**, dan admin tidak punya tombol untuk mengaktifkannya.

**K2 — Perpanjangan membuat Contract draft duplikat.**
Transaksi renewal adalah hasil `replicate()` dengan `room_type = 'Virtual Office'`
(`Booking/ContractController.php`). Saat settle, `CreateContractOnSettlement` mengecek
`$transaction->contract()->exists()` — transaksi baru ini tidak punya contract sendiri
(addendum menempel ke contract lama) → guard lolos → **dibuat Contract draft baru** yang muncul
di Section 1 admin dan memancing pembuatan kontrak ganda.

**K3 — Bonus VO diberikan ulang tiap perpanjangan.**
`giveBonusForVirtualOffice()` (`TransactionObserver.php`) fire pada settlement transaksi renewal.
Karena transaksi baru punya `id` berbeda, guard `UserBonus::where('transaction_id', …)` lolos →
**customer dapat jam bonus lagi setiap perpanjang.**

**K4 — `addendum_number` tidak pernah digenerate.**
Tidak ada assignment `addendum_number` di seluruh `app/` maupun `resources/`. Nilainya selalu
`null` → PDF addendum tampil tanpa nomor, UI admin menampilkan "Belum digenerate".

### 🟠 Penting

**P1 — Status kontrak/addendum lama tidak diubah saat diperpanjang.**
`renewProcess()` / `renewAddendumProcess()` tidak pernah men-set kontrak lama ke `renewed`/`expired`.
Badge "Diperpanjang", stats `renewed`, dan transisi `expired → renewed` di `updateStatus()` jadi
tak pernah terpakai otomatis.

**P2 — Tanggal "Berlaku s/d" addendum salah di halaman customer.**
`contract.blade.php` menampilkan `contract.end_date`, bukan `end_date` addendum. Controller
memang tidak mengirim `end_date` addendum ke view (`Booking/ContractController.php` map addendum).

**P3 — Generate PDF kontrak lewat GET yang mengubah data.**
Route `contracts/virtual-office/{transaction}/pdf` adalah `GET` (`routes/admin.php`) tetapi
menulis file, membuat contract, dan mengubah status ke `active`. GET yang memutasi state tanpa
CSRF rawan ter-*trigger* tak sengaja (prefetch/crawl/riwayat).

**P4 — Harga perpanjangan pakai list price global.**
`getPricePerMonthFromServicePrice()` hardcode `room_type_id = 5` dan mengambil harga publik terbaru,
mengabaikan harga negosiasi/override pelanggan → berpotensi salah nominal.

### 🟡 Minor / Kualitas

- **M1** — Tidak ada scheduler auto-expire kontrak meski `Contract::isPastEndDate()` disiapkan untuk itu.
- **M2** — `remaining_days`: `now()->diffInDays($end_date, false)` bisa mengembalikan float di Carbon 2/3.
- **M3** — Inkonsistensi `hasPdf()`: Contract cek `file_path != null`, Addendum cek `Storage::exists()`.
- **M4** — Potensi race condition `sequence_number`/`addendum_order` dari `Addendum::count() + 1`.
- **M5** — `renewForm` pakai `===` untuk `user_id` (method lain `==`) → pemilik sah bisa tertolak 403 bila tipe berbeda.
- **M6** — Token verifikasi publik permanen (`token_expires_at` selalu `null`) → siapa pun dengan link bisa lihat data kontrak.
- **M7** — Handler bonus ganda: `GiveBonusOnVOSettlement` tidak terdaftar di `EventServiceProvider` selain logika bonus di observer.

---

## 3. Rencana Update

### Fase 1 — Perbaikan Alur Settlement Perpanjangan (Kritis, dikerjakan bersama)

Buat satu titik logika saat transaksi renewal settle. Rekomendasi: **listener baru**
`ActivateAddendumOnSettlement` yang di-*wire* ke `TransactionSettled`, atau perluas
`CreateContractOnSettlement`.

1. **Deteksi transaksi renewal.**
   Tandai transaksi renewal secara eksplisit — mis. tambah kolom `is_renewal` / `parent_transaction_id`
   pada `transactions`, atau cek keberadaan Addendum draft dengan `transaction_id` = transaksi ini.
   (Cek Addendum lebih cepat tanpa migrasi, tapi kolom eksplisit lebih tegas.)

2. **K1 — Aktifkan Addendum.**
   Saat settle & ada Addendum `draft` untuk transaksi ini → set `status = 'active'`,
   generate `addendum_number` (lihat K4), generate `public_token`, generate + simpan PDF.

3. **K2 — Cegah Contract draft duplikat.**
   Di `CreateContractOnSettlement`, lewati (skip) jika transaksi adalah renewal
   (punya Addendum draft / `is_renewal`). Contract baru hanya untuk transaksi VO **baru** murni.

4. **K3 — Cegah bonus ganda.**
   Di `giveBonusForVirtualOffice()`, lewati jika transaksi adalah renewal.

5. **K4 — Generator `addendum_number`.**
   Buat helper serupa `contract_number`. Format usulan (samakan dengan pola contract):
   `{order_id}/ADD-{romawi_order}/VO/{seq}/Urban Office/{bulan_romawi}/{tahun}`.
   Set saat addendum diaktifkan.

6. **P1 — Update status entitas lama.**
   Saat addendum aktif, set kontrak/addendum induk ke `renewed` (atau `expired` sesuai aturan bisnis).

> Idempotensi: semua langkah harus aman dijalankan ulang (webhook Midtrans bisa dikirim > 1×).
> Bungkus dalam `DB::transaction` dan beri guard "sudah diproses".

### Fase 2 — Perbaikan Tampilan & Konsistensi Data (Penting)

- **P2** — Kirim `end_date` (dan `formatted_end_date`) addendum dari controller ke `contract.blade.php`,
  lalu ganti `contract.end_date` → `addendum.end_date` pada baris "Berlaku s/d".
- **P3** — Ubah route generate PDF menjadi `POST`/`PATCH` + CSRF; sesuaikan pemanggilan di
  `management-contract.blade.php` (Alpine `generateContract()`), atau pisahkan aksi "buat kontrak"
  (mutasi, POST) dari "unduh PDF" (baca, GET).
- **P4** — Ambil harga perpanjangan dari harga asli transaksi / override pelanggan, bukan list price global.

### Fase 3 — Peningkatan (Minor)

- **M1** — Tambah command terjadwal auto-expire (`contracts:expire`) memakai `isPastEndDate()`.
- **M2** — Bungkus `remaining_days` dengan `(int)` / `floor()`.
- **M3** — Samakan `Contract::hasPdf()` agar cek `Storage::disk('public')->exists()`.
- **M4** — Ganti penomoran berbasis `count()+1` dengan kolom auto-increment / kunci unik + retry.
- **M5** — Samakan komparasi kepemilikan ke `==` (atau cast tipe konsisten) di `renewForm`.
- **M6** — Pertimbangkan `token_expires_at` berjangka atau kontrol akses tambahan pada halaman verifikasi.
- **M7** — Satukan logika bonus di satu tempat; hapus/registrasi `GiveBonusOnVOSettlement` secara sengaja.

---

## 4. Update yang SUDAH Dikerjakan (di luar temuan di atas)

- **Akses Customer ke halaman Kontrak** — ditambahkan card **"Kontrak"** pada
  `resources/views/layouts/dashboard/home.blade.php` (mengarah ke `route('customer.contracts.index')`;
  halaman ini juga memuat riwayat Addendum). Sebelumnya customer tidak punya jalan masuk ke halaman ini.
- **Grid layanan jadi slider di desktop** — agar penambahan card tidak melebarkan halaman:
  desktop memakai konsep slider (scroll internal) seperti mobile, menampilkan **maksimal 6 card**
  per tampilan, sisanya di-scroll; badge notifikasi di atas card diberi ruang agar tidak terpotong;
  lebar area slider dibatasi (`#slider { max-width: 850px }`) sehingga lebar card tetap ~125px.

---

## 5. Checklist Uji (Manual)

Kontrak (baru):
- [ ] Transaksi VO baru settle → muncul 1 Contract `draft` (tidak ganda).
- [ ] Admin generate PDF → status `active`, ada `contract_number`, PDF & QR verifikasi valid.
- [ ] Customer melihat kontrak, unduh PDF berhasil (termasuk saat file hilang → regenerate).

Perpanjangan (Addendum):
- [ ] Customer perpanjang → Addendum `draft` + transaksi + invoice terbentuk, Snap token muncul.
- [ ] Setelah bayar settle → Addendum jadi `active`, punya `addendum_number` + PDF (K1, K4).
- [ ] TIDAK terbentuk Contract draft baru untuk transaksi renewal (K2).
- [ ] TIDAK ada bonus VO tambahan dari transaksi renewal (K3).
- [ ] Status kontrak/addendum induk berubah sesuai aturan (P1).
- [ ] Halaman customer menampilkan tanggal "Berlaku s/d" milik addendum, bukan kontrak (P2).
- [ ] Webhook dikirim 2× → hasil tetap sama (idempotent).

Admin:
- [ ] Halaman Manajemen Addendum menampilkan status/aksi yang benar (download muncul saat `active`).
- [ ] Terminate addendum `active` berfungsi; draft tidak bisa di-terminate.

---

## 6. Estimasi Prioritas

| Prioritas | Item | Dampak |
|---|---|---|
| P0 | K1, K2, K3, K4 | Alur perpanjangan tidak berfungsi / data & bonus salah |
| P1 | P1, P2 | Info ke pelanggan salah, status tidak konsisten |
| P2 | P3, P4 | Keamanan aksi & akurasi nominal |
| P3 | M1–M7 | Kualitas, konsistensi, keamanan minor |
