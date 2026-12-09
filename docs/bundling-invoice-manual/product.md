# Product Specification: Bundling Pendirian Badan Usaha (PT/CV/PMA/Perorangan) pada Invoice Manual Admin

## 1. Ringkasan Eksekutif & Problem Statement

Di sisi Customer (`/legalitas`), Urban Office sudah menyediakan paket **Bundling Pendirian Badan Usaha + Virtual Office** (`notaris_services` kategori `bundling`). Namun, di sisi internal (**Admin Panel → Invoice → Input Invoice Manual**), Admin Cabang dan Finance belum memiliki opsi untuk menambahkan **Bundling Pendirian PT / Badan Usaha** saat membuat Invoice Manual untuk **Virtual Office** maupun **Private Office**.

Akibatnya, ketika pelanggan melakukan transaksi offline/walk-in atau negosiasi khusus (WhatsApp/Sales) untuk sewa **Virtual Office** atau **Private Office** yang dibundling dengan **Pendirian PT / CV / PT Perorangan / PT PMA**:
- Admin terpaksa menggabungkan harga secara manual ke kolom `Total Sewa` (mengacaukan nilai sewa kontrak & perhitungan termin Private Office), atau membuat 2 penagihan terpisah di luar sistem.
- Tidak ada pemisahan jelas antara pengerjaan legalitas yang masuk ke **Rekanan Notaris di sistem** (beserta pemilihan akun notarisnya) vs pengerjaan **Internal / Non-Rekanan Notaris**.

Fitur ini menambahkan opsi **Bundling Pendirian Badan Usaha** langsung di dalam **Modal Invoice Manual** untuk **Virtual Office** dan **Private Office (Kontrak Awal)** dengan komponen harga terpisah yang tetap dapat diedit, aturan pembayaran penuh di awal (Termin 1), serta opsi integrasi ke akun Rekanan Notaris.

---

## 2. Persona Pengguna & Matriks Hak Akses

| Persona | Hak Akses & Kebutuhan |
| :--- | :--- |
| **Admin Cabang (`admin`)** | Dapat membuat Invoice Manual Virtual Office atau Private Office (kontrak awal) dengan opsi Bundling Pendirian Badan Usaha **khusus untuk cabang (`location_id`) miliknya**. Dapat mengedit harga sewa, biaya bundling, dan memilih apakah masuk Rekanan Notaris (beserta akun notarisnya) atau Non-Rekanan. Status invoice otomatis `pending` (wajib approval Finance). |
| **Finance (`finance`)** | Dapat membuat Invoice Manual Bundling untuk **seluruh cabang** (`canBypassLocation()`). Menjadi **satu-satunya role** yang berwenang menyetujui settlement (`approveSettlement`), yang secara otomatis mengaktifkan Kontrak VO/PO serta (bila memilih Rekanan Notaris) menandai `NotarisServiceRequest` sebagai `paid` dan meneruskannya ke Portal Notaris. |
| **Superadmin (`superadmin`)** | Dapat membuat & memantau Invoice Manual Bundling lintas semua cabang serta mengelola master layanan `notaris_services` dan akun `notaris_profiles`. |
| **Rekanan Notaris (`notaris`)** | Hanya menerima order legalitas pada Portal Rekanan Notaris (`notarispanel`) apabila Invoice Manual Bundling memilih **"Melalui Rekanan Notaris"** dan telah disetujui settlement oleh Finance. |
| **Customer (`customer`)** | Menerima 1 PDF Invoice dengan rincian terpisah (Sewa VO/PO, Biaya Bundling Pendirian, Deposit) serta melihat status legalitasnya di portal customer apabila ditautkan ke Rekanan Notaris. |

---

## 3. Alur Pengguna (*User Journey*)

### Alur A: Input Invoice Manual Bundling (Virtual Office / Private Office Kontrak Awal)
1. Admin/Finance membuka **Manajemen Invoice** (`/admin/invoices`) → klik **Input Invoice Manual**.
2. Admin mengisi Data Customer & Detail Sewa, lalu memilih layanan **Virtual Office** atau **Private Office** (format **Bulanan** atau **Tahunan**, tipe **Kontrak Baru / Awal** — bukan Addendum Renewal/Transfer).
3. Di bagian Detail Sewa / Informasi Pembayaran, tampil toggle/checkbox:
   **`Tambahkan Bundling Pendirian Badan Usaha (PT / CV / PT Perorangan / PT PMA)`**.
4. Ketika toggle diaktifkan, muncul blok **Detail Bundling Legalitas**:
   - **Pilih Paket Legalitas (*required*):** Dropdown dinamis dari `notaris_services` (kategori `bundling`, `is_active = true`), mis. *Pendirian PT + Virtual Office*, *Pendirian CV + Virtual Office*, *Perusahaan Perorangan + Virtual Office*, *Pendirian PT PMA + Virtual Office*.
   - **Biaya Bundling Pendirian (Rp) (*required, editable*):** Terisi otomatis dengan estimasi komponen biaya legalitas dari paket terpilih, tetapi **bebas diedit manual** oleh Admin/Finance bila ada harga negosiasi/promo.
   - **Pengerjaan melalui Rekanan Notaris? (*required*):**
     - **Tidak (Internal / Non-Rekanan Notaris):** Tidak membuat order di Portal Notaris; pencatatan hanya pada Invoice Manual & PDF Invoice.
     - **Ya, melalui Rekanan Notaris (Sistem):** Muncul dropdown **Pilih Akun Rekanan Notaris** (menampilkan seluruh `notaris_profiles` berstatus `approved` dengan nama, wilayah kerja, dan fee share; tersedia opsi *Assign Nanti di Finance Notaris* bila belum ditentukan).
   - **Badge Informasi Pembayaran Bundling (Selalu Tampil Jelas):**
     > *"Skema termin cicilan hanya berlaku untuk harga sewa Private Office. Biaya Bundling Pendirian Badan Usaha (dan Deposit) wajib dibayarkan penuh 100% di awal (Termin 1)."*
5. Admin mengisi/menyesuaikan **Total Sewa (Rp)**, **Biaya Bundling Pendirian (Rp)**, dan **Deposit (Rp)** (semua input terpisah & editable).
6. Kotak **Ringkasan Total & Rincian Termin (Preview)** otomatis menghitung real-time:
   - **Virtual Office / PO Full Payment (1x):** `Grand Total = Total Sewa + Biaya Bundling + Deposit`.
   - **Private Office Tahunan dengan Termin `N`x (`N > 1`):**
     - **Tagihan Termin 1 (Aktivasi Awal):** `Sewa Termin 1 + Deposit + Biaya Bundling Pendirian (100%)` *(dilengkapi badge penjelas)*.
     - **Tagihan Termin 2 s/d N:** `Murni Cicilan Sewa Private Office saja` (Biaya Bundling = Rp 0, Deposit = Rp 0).
7. Admin klik **Simpan Invoice Manual**:
   - Invoice dibuat dengan status `pending` (menunggu approval Finance).
   - Bila memilih **Rekanan Notaris**, draft `NotarisServiceRequest` dibuat tertaut ke transaksi/kontrak dengan `payment_status = unpaid`, `status = pending_payment` (belum aktif di antrian pengerjaan notaris sebelum lunas!).

### Alur B: Approval Finance (`approveSettlement`) & Aktivasi Dokumen
1. Finance memeriksa pengajuan settlement di halaman Approval / Manajemen Invoice lalu klik **Approve Settlement**.
2. Sistem menjalankan aktivasi secara atomik & idempoten:
   - Status Invoice & Transaksi (Termin 1) menjadi **`settlement`**.
   - Kontrak Virtual Office / Private Office diterbitkan/diaktifkan (nilai sewa kontrak PO tetap mencerminkan **harga sewa ruangan murni**, tidak tercampur biaya notaris).
   - **Jika memilih Rekanan Notaris:** `NotarisServiceRequest` terkait otomatis berubah ke `payment_status = paid`, `paid_at = now()`, dan status menjadi **`in_progress`** (bila akun Rekanan Notaris sudah dipilih saat input) atau **`waiting_assignment`** (bila dibiarkan assign nanti), serta tertaut ke `contract_id` yang baru terbit.
   - **Jika memilih Non-Rekanan (Internal):** Tidak ada record `NotarisServiceRequest` yang dibuat/diaktifkan.
3. PDF Invoice yang diunduh (dan dikirim via WhatsApp) menampilkan rincian item terpisah:
   - `Total Biaya Sewa`
   - `Biaya Bundling Pendirian ({Nama Paket})` *(dengan keterangan dibayar penuh di awal bila kontrak bertermin)*
   - `Uang Jaminan (Deposit)` *(bila > 0)*
   - `Subtotal` & `Grand Total` sesuai `gross_amount`.

---

## 4. Batasan Ruang Lingkup

### In-Scope (Dikerjakan Sekarang)
- Opsi **Bundling Pendirian Badan Usaha** pada Modal Invoice Manual Admin untuk layanan **Virtual Office** dan **Private Office (Kontrak Awal Bulanan/Tahunan)**.
- Input harga terpisah & editable: `Total Sewa`, `Biaya Bundling Pendirian`, `Deposit`, dengan kalkulasi `Grand Total` otomatis.
- Aturan termin Private Office: cicilan hanya menghitung `Total Sewa PO`; `Biaya Bundling` + `Deposit` ditagihkan penuh 100% di Termin 1, dilengkapi **Badge Informasi** yang jelas di modal & preview termin.
- Opsi pilihan **Masuk Rekanan Notaris (pilih akun `notaris_profiles` approved)** vs **Tidak (Internal / Non-Rekanan)**.
- Aktivasi `NotarisServiceRequest` saat Finance menyetujui settlement (baik jalur VO maupun jalur PO `confirmPayment`).
- Pembaruan template PDF Invoice (`layouts/invoices/pdf.blade.php`) untuk merinci baris Biaya Bundling secara terpisah.
- Feature test PHPUnit lengkap (VO + Bundling, PO Termin + Bundling, Rekanan vs Non-Rekanan, approval Finance, isolasi multi-cabang `403`, dan PDF Invoice).

### Out-of-Scope (Ditunda)
- Penambahan opsi bundling di halaman Booking Form Customer (`/dashboard/bookingform`) — customer tetap menggunakan katalog `/legalitas` yang sudah ada.
- Bundling pada layanan non-kontrak (Meeting Room, Coworking Space, Sharing Room, Event Space, Private Office Per Jam/Harian/Mingguan) dan pada Addendum Renewal/Transfer.
- Pembayaran biaya bundling secara dicicil (seluruh biaya bundling selalu 100% di awal).
- Upload dokumen persyaratan pendirian PT (KTP/NPWP pengurus) langsung di Modal Invoice Manual Admin (dokumen persyaratan tetap diunggah di Portal Customer / Notaris setelah order aktif).
