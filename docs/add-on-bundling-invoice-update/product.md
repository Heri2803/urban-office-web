# Product Specification: Penambahan Layanan Domisili & Perubahan NPWP serta Flow Add-on Bundling Invoice

**Tanggal:** 2026-11-23  
**Status:** Disetujui pada 23 November 2026 (*Spec Before Code* — Fase 1)  
**Cakupan:** Penambahan layanan **Pengurusan Domisili (Rp 500.000)** & **Perubahan NPWP (Rp 1.000.000)** ke katalog bundling, serta penyatuan flow **Tambah / Ubah Bundling saat `pending`** dan **Buat Tagihan Add-on Terpisah setelah `settlement` (atau tambahan item kedua)** di Modal Detail Invoice.

---

## 1. Latar Belakang & Masalah

1. Katalog pilihan bundling pada **Input Invoice Manual** (`notaris_services.show_in_manual_invoice = true`) belum menyediakan layanan **Pengurusan Domisili (Rp 500.000)** dan **Perubahan NPWP (Rp 1.000.000)**.
2. Saat ini opsi bundling hanya bisa dipilih pada saat awal membuat Invoice Manual (`Modal Input Invoice Manual`). Di operasional lapangan:
   - Dalam periode tunggu **7 hari (`pending`)**, customer sering berubah pikiran ingin menambah paket legalitas (misal tambah *Pengurusan Domisili* atau *Pendirian PT*) sebelum membayar.
   - Setelah invoice utama lunas (**`settlement`**) atau saat customer ingin menambah layanan legalitas tambahan di luar item bundling pertama, admin juga butuh cara cepat membuat tagihan add-on tanpa menginput ulang data customer/perusahaan dari awal dan tanpa merusak nominal pembukuan invoice yang sudah lunas.

---

## 2. Persona Pengguna & Hak Akses

| Persona | Hak Akses & Kebutuhan |
|---|---|
| **Admin Cabang (`admin`)** | Dapat memilih 2 opsi baru (*Pengurusan Domisili* & *Perubahan NPWP*) saat membuat Invoice Manual maupun dari Modal Detail Invoice untuk cabang miliknya (`ScopesByLocation`). Saat `pending`, dapat langsung menambah/mengubah bundling pada invoice yang sama; saat `settlement` (atau butuh tagihan add-on tambahan), dapat membuat **Tagihan Add-on Legalitas Terpisah** dalam 1 klik. |
| **Finance (`finance`)** | Memiliki akses lintas cabang (`canBypassLocation()`). Dapat menambahkan/mengubah bundling di detail invoice `pending`, membuat tagihan add-on terpisah, serta tetap menjadi satu-satunya role yang menyetujui settlement (baik invoice sewa maupun invoice add-on legalitas terpisah). |
| **Superadmin (`superadmin`)** | Mengelola master tarif `notaris_services` (termasuk harga Pengurusan Domisili & Perubahan NPWP) dan memantau invoice lintas cabang. |
| **Rekanan Notaris (`notaris`)** | Menerima order legalitas hanya apabila opsi **"Melalui Rekanan Notaris"** dipilih dan invoice terkait telah di-**Approve Settlement** oleh Finance. |

---

## 3. Alur Bisnis Gabungan (*Unified Add-on Bundling Flow*)

### Bagian A — Penambahan Katalog Layanan Bundling
Menambahkan 2 item aktif di `notaris_services` (`is_active = true`, `show_in_manual_invoice = true`, `category = 'perizinan'`):
1. **Pengurusan Domisili** (`pengurusan_domisili`) — tarif default **Rp 500.000** *(tetap dapat di-edit nominalnya saat input/update invoice).*
2. **Perubahan NPWP** (`perubahan_npwp`) — tarif default **Rp 1.000.000** *(tetap dapat di-edit nominalnya saat input/update invoice).*

---

### Bagian B — Satu Panel **"Bundling / Add-on Legalitas"** di Modal Detail Invoice
Saat Admin/Finance membuka **Detail Invoice (`Lihat`)** untuk layanan Virtual Office / Private Office, tersedia panel **Bundling / Add-on Legalitas** yang menampilkan dua mode secara otomatis sesuai kondisi invoice:

#### Mode 1: Update Langsung ke Invoice Ini (Saat Status `pending` — Dalam Periode 7 Hari)
Berlaku untuk **Invoice Manual** yang masih `pending` (Virtual Office baru, Private Office kontrak awal **Termin 1**, serta invoice manual non-renewal lainnya yang belum settlement):
1. **Jika invoice belum memiliki bundling:**
   - Admin/Finance memilih paket bundling (termasuk *Pengurusan Domisili* / *Perubahan NPWP*), menyesuaikan nominal (Rp), serta memilih **Internal (Non-Rekanan)** atau **Melalui Rekanan Notaris** (+ pilih akun notaris).
   - Klik **"Tambahkan ke Invoice Ini"**:
     - `transactions.gross_amount` otomatis bertambah sebesar `bundling_amount` (sementara nilai sewa murni kontrak `pureRentAmount` & `deposit` tetap utuh).
     - `bundling_notaris_service_id`, `bundling_amount`, dan `bundling_use_notaris_partner` tersimpan pada transaksi.
     - Khusus **PO Termin 1**: nominal Termin 1 pada `po_lease_installments` dan `po_snapshot` (`schedule[0]` & `bundling`) ikut diperbarui agar konsisten.
     - Jika memilih **Rekanan Notaris**, draft `NotarisServiceRequest` (`unpaid`, `pending`) otomatis dibuat/disinkronkan.
2. **Jika invoice `pending` sudah memiliki 1 bundling:**
   - Panel menampilkan detail bundling saat ini beserta tombol:
     - **Ubah / Ganti** atau **Hapus Bundling** dari invoice ini (mengembalikan `gross_amount` & membersihkan/memperbarui draft `NotarisServiceRequest`), **atau**
     - **Buat Tagihan Add-on Terpisah** jika customer ingin menambah item legalitas ke-2 tanpa mengubah paket bundling pertama.

> **Guard Keamanan Mode 1:**
> - **Ditolak (`422`)** untuk transaksi online Midtrans yang memiliki `snap_token` (mencegah selisih nominal DB vs payment gateway).
> - **Ditolak (`422`)** untuk tagihan **PO Termin 2 dst.** (karena biaya bundling 100% harus di awal/Termin 1 — harus lewat *Tagihan Add-on Terpisah*).
> - **Ditolak (`422`)** jika invoice berstatus `settlement`, `expired`, atau `cancel`.

#### Mode 2: Buat Tagihan Add-on Terpisah (Saat Status `settlement` atau Tambahan Item ke-2)
Berlaku ketika invoice utama sudah **lunas (`settlement`)** — atau saat invoice `pending` sudah memiliki bundling pertama dan customer minta item tambahan lagi:
1. Invoice utama yang sudah `settlement` **tidak diubah nominalnya** demi menjaga integritas pembukuan dan bukti bayar yang telah diverifikasi.
2. Dari panel yang sama di Detail Invoice, Admin/Finance memilih paket layanan (mis. *Pengurusan Domisili Rp 500.000* atau *Perubahan NPWP Rp 1.000.000*), menyesuaikan harga, dan memilih Rekanan Notaris / Internal, lalu klik **"Buat Tagihan Add-on Terpisah"**.
3. Sistem otomatis membuat:
   - `Transaction` manual baru (`payment_type = 'manual'`, `status = 'pending'`, **`expired_at = +7 hari`**, `room_type = 'Layanan Legalitas'`, `parent_id = transaksi induk`, `gross_amount = bundling_amount`, `deposit = 0`) dengan seluruh data customer, perusahaan, NPWP/NIK, dan lokasi otomatis disalin dari invoice induk.
   - `Invoice` baru (`MANUAL-ORDER-.../LEG/...`, `status = 'pending'`, `settlement_request_status = 'pending'`), lengkap dengan badge pengingat masa berlaku 7 hari dan PDF Invoice khusus item add-on legalitas (tanpa baris sewa ruangan Rp 0).
   - Jika memilih **Rekanan Notaris**, draft `NotarisServiceRequest` (`unpaid`, `pending`) dibuat dan ditautkan ke `contract_id` kontrak induk (bila sudah ada) serta `transaction_id` tagihan add-on.
4. Ketika Finance melakukan **Approve Settlement** pada invoice add-on tersebut:
   - Status invoice add-on berubah menjadi `settlement`.
   - Tidak menerbitkan kontrak VO/PO baru ganda (dilewati oleh `CreateContractOnSettlement`).
   - Draft `NotarisServiceRequest` otomatis diaktifkan menjadi `paid` & masuk ke portal Notaris.

---

## 4. Di Luar Cakupan (*Out-of-Scope*)

- Mengubah nilai `gross_amount` invoice yang sudah berstatus `settlement` (digantikan dengan Tagihan Add-on Terpisah).
- Menambahkan opsi multi-item bundling dalam 1 field transaksi (penambahan item ke-2 dst. menggunakan *Tagihan Add-on Terpisah* agar struktur DB tetap ramping tanpa tabel junction baru).
- Pembayaran cicilan untuk biaya add-on legalitas (selalu dibayar penuh 1x).
