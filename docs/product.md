# Product Specification: Private Office Document Management & Admin Verification Panel

## 1. Ringkasan Eksekutif & Problem Statement
Saat ini, fitur verifikasi dokumen penyewa (KTP/Paspor, NPWP, Akta Perusahaan, SIUP/NIB) telah berjalan untuk layanan **Virtual Office** di dua sisi:
1. **Sisi Admin (`/admin/virtual-office`):** Panel manajemen transaksi Virtual Office dengan modal pop-up "Dokumen Penyewa" untuk memeriksa preview, download, serta menyetujui (*approve*) atau menolak (*reject*) dokumen.
2. **Sisi Customer (`/dashboard/mails`):** Kartu transaksi penyewa dengan section "Dokumen Virtual Office" yang membuka modal "Upload Dokumen Virtual Office" untuk mengunggah 4 berkas legalitas.

Namun, untuk layanan **Private Office**, fitur upload dan verifikasi dokumen legalitas ini belum tersedia. Penyewa Private Office belum memiliki wadah di portal customer untuk mengunggah berkas legalitas, dan Admin/Finance belum memiliki halaman manajemen Private Office khusus (serupa `/admin/virtual-office`) untuk memantau transaksi, statistik, dan memverifikasi dokumen penyewa Private Office.

Fitur ini bertujuan menduplikasi dan mengadaptasi alur verifikasi dokumen tersebut untuk **Private Office** dengan menerapkan prinsip *Zero-Duplication* (Reuse tabel dan controller dokumen yang ada).

---

## 2. Persona Pengguna & Kebutuhan Bisnis

| Persona | Hak Akses & Kebutuhan |
| :--- | :--- |
| **Customer (Penyewa PO)** | Mengakses `/dashboard/mails`, melihat kartu transaksi Private Office miliknya, membuka modal "Upload Dokumen Private Office", mengunggah 4 dokumen legalitas, dan memantau status verifikasi (Pending / Verified / Rejected). |
| **Admin Cabang** | Mengakses `/admin/private-office` (terkunci pada `location_id` miliknya via `ScopesByLocation`), melihat kartu transaksi PO cabangnya, membuka modal "Dokumen Penyewa", melakukan preview, download, serta menyetujui/menolak dokumen. |
| **Finance & Superadmin** | Mengakses `/admin/private-office` lintas seluruh cabang (`canBypassLocation()`), melihat statistik global PO (Total Transaksi, Settlement, Pending, Expire, Total Deposit, Total Revenue), dan memverifikasi dokumen. |

---

## 3. Alur Pengguna (User Journey)

### Alur A: Customer Role (`/dashboard/mails`)
1. Customer yang telah melakukan booking Private Office membuka menu **Mails / Pesan** (`/dashboard/mails`).
2. Pada kartu transaksi Private Office, sistem menampilkan banner **"Dokumen Private Office"** lengkap dengan progres upload (misal: *0/4 dokumen terupload*) dan chip indikator 4 jenis dokumen (KTP, NPWP, Akta, SIUP/NIB).
3. Customer mengklik tombol **[Kelola Dokumen]**.
4. Muncul modal pop-up **"Upload Dokumen Private Office"** (Gambar 5).
5. Customer mengunggah berkas untuk masing-masing dokumen yang diperlukan.
6. Status dokumen berubah menjadi *Pending* (menunggu verifikasi admin).

### Alur B: Admin / Finance Role (`/admin/private-office`)
1. Admin/Finance membuka menu sidebar **Layanan & Keuangan &rarr; Private Office** (`/admin/private-office`) (Gambar 1).
2. Sistem menyajikan ringkasan statistik PO dan kartu-kartu transaksi Private Office yang dilengkapi indikator status pembayaran dan tombol dokumen.
3. Admin mengklik tombol dokumen pada kartu transaksi.
4. Muncul modal pop-up **"Dokumen Penyewa"** (Gambar 2 & 3):
   - Jika belum ada dokumen: Menampilkan empty state *"Belum ada dokumen - Penyewa belum mengupload dokumen"* (Gambar 2).
   - Jika sudah ada dokumen: Menampilkan daftar dokumen beserta tombol aksi `[Preview]`, `[Download]`, `[Setujui]`, dan `[Tolak]` (Gambar 3).
5. Admin dapat menyetujui atau menolak dokumen (dengan mengisi catatan alasan penolakan).

---

## 4. Batasan Ruang Lingkup (Scope)

### In-Scope (Dikerjakan Sekarang):
1. **Sidebar Admin:** Penambahan menu navigasi "Private Office" di bawah "Layanan & Keuangan" (`/admin/private-office`) dengan badge counter transaksi pending PO.
2. **Controller Admin:** Pembuatan `Admin\PrivateOfficeController` dengan fitur `index`, `show`, `getDocuments`, `verifyDocument`, `downloadDocument`, `export`, dan filter data terisolasi lokasi (`ScopesByLocation`).
3. **View Admin:** Pembuatan `resources/views/layouts/admin/private-office-management.blade.php` yang mengadopsi tampilan dan modal verifikasi dokumen persis seperti Gambar 1, 2, dan 3.
4. **Customer Mails View:** Pembaruan `mails.blade.php` agar kartu transaksi `Private Office` memunculkan section "Dokumen Private Office" persis seperti Gambar 4.
5. **Modal Upload Dokumen:** Penyesuaian `document-upload-modal.blade.php` agar dinamis mendukung judul dan konteks "Private Office" (Gambar 5).
6. **Model Helper:** Penyesuaian `Transaction::hasCompleteDocuments()` dan `Transaction::getDocumentProgressAttribute()` agar mengenali `Private Office`.

### Out-of-Scope (Ditunda):
1. Pengubahan skema tabel `documents` (skema saat ini sudah 100% mendukung relasi ke `transactions.id`).
2. Perubahan alur approval pembayaran finance (tetap menggunakan alur invoice/Midtrans yang ada).
3. Modifikasi alur TTD digital kontrak PO (tetap menggunakan modul kontrak PO yang sudah ada).
