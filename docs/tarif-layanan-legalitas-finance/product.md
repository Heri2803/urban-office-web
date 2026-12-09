# Product Specification: Katalog Tarif Layanan Legalitas & Halaman Manajemen Khusus Finance/Superadmin

**Tanggal:** 2026-11-20
**Status:** Menunggu Persetujuan User (*Spec Before Code*)
**Feature Scope:** Sinkronisasi 11 Tarif Layanan Legalitas + Halaman Kelola Tarif Khusus Role `finance` & `superadmin` + Integrasi Dropdown Invoice Manual & `/legalitas`

---

## 1. Latar Belakang & Tujuan Bisnis
1. Saat ini pilihan add-on legalitas pada **Modal Invoice Manual Admin** hanya mengambil layanan berkategori `bundling` dari tabel `notaris_services` (termasuk data dummy lokal `Jalan + VO`), belum mencakup layanan perubahan akta maupun penerbitan NIB yang sering dibeli bersamaan dengan sewa Virtual Office / Private Office.
2. Harga standar layanan pendirian badan usaha, perubahan akta, dan NIB perlu diperbarui sesuai daftar tarif resmi terbaru perusahaan, baik pada **Modal Invoice Manual Admin** maupun **Katalog Publik Customer (`/legalitas`)**.
3. Pembaruan harga master tidak boleh dilakukan oleh Admin Cabang maupun Customer; hanya **Finance** dan **Superadmin** yang berwenang mengubah tarif layanan legalitas melalui panel khusus.

---

## 2. Daftar Tarif Resmi Layanan Legalitas (11 Item Aktif Invoice Manual & `/legalitas`)

| No | Nama Layanan | Kategori | Tarif Jasa Legalitas | Tampil di `/legalitas` | Tampil di Invoice Manual |
|---:|---|---|---:|:---:|:---:|
| 1 | Pendirian PT Badan (Modal Dasar < Rp 1 Miliar) | `akta` | Rp 3.800.000 | Ya | Ya |
| 2 | Pendirian PT Badan (Modal Dasar > Rp 1 Miliar) | `akta` | Rp 5.300.000 | Ya | Ya |
| 3 | Pendirian PT Perorangan & Akta Pernyataan | `akta` | Rp 2.300.000 | Ya | Ya |
| 4 | Pendirian PT Perorangan tanpa Akta | `akta` | Rp 1.000.000 | Ya | Ya |
| 5 | Perubahan PT Perorangan | `akta` | Rp 950.000 | Ya | Ya |
| 6 | Pendirian CV | `akta` | Rp 2.800.000 | Ya | Ya |
| 7 | Perubahan CV | `akta` | Rp 2.300.000 | Ya | Ya |
| 8 | PT PMA (Min. Modal Rp 10 Miliar) | `akta` | Rp 8.000.000 | Ya | Ya |
| 9 | Penerbitan NIB | `perizinan` | Rp 850.000 | Ya | Ya |
| 10 | Perubahan PT (KBLI, Kedudukan) | `akta` | Rp 4.500.000 | Ya | Ya |
| 11 | Perubahan PT (Pengangkatan, Pengurus, Jual Beli Saham, Alamat Lengkap) | `akta` | Rp 3.500.000 | Ya | Ya |

**Kebijakan Item Lama:**
- Data dummy lokal `Jalan + VO` dinonaktifkan (`is_active = false`, `show_in_manual_invoice = false`).
- Item generik lama yang tergantikan secara spesifik (`nib_oss`, `perizinan_perubahan`) dinonaktifkan agar tidak menduplikasi pilihan pada `/legalitas` dan Invoice Manual.
- Paket bundling VO+Pendirian (`perorangan_vo`, `pendirian_pt_vo`, `pendirian_cv_vo`, `pendirian_pma_vo`) di `/legalitas` diselaraskan tarif komponen notarisnya (`notaris_fee`: 1 jt, 3.8 jt, 2.8 jt, 8 jt) dan diset `show_in_manual_invoice = false` agar dropdown Invoice Manual tetap bersih menampilkan 11 item jasa murni di atas.

---

## 3. Persona & Hak Akses
- **Finance (`role = finance`):** Mengelola seluruh katalog tarif layanan legalitas melalui tab baru **Tarif Layanan Legalitas** di panel Manajemen Notaris (`/admin/notaris/services`), termasuk tambah layanan, ubah harga, toggle aktif/nonaktif, dan toggle tampil di Invoice Manual.
- **Superadmin (`role = superadmin`):** Memiliki hak yang sama pada halaman Finance (`/admin/notaris/services`) maupun halaman Superadmin eksisting (`/superadmin/notaris/services`).
- **Admin Cabang (`role = admin`):** Ditolak (`403 Forbidden`) bila mengakses halaman/endpoint kelola tarif. Hanya dapat membaca daftar layanan aktif saat membuat Invoice Manual dan menyesuaikan nominal per transaksi jika ada kesepakatan khusus.
- **Customer (`role = customer` / Guest):** Melihat daftar & harga terbaru pada halaman publik `/legalitas` dan dapat memesan langsung. Ditolak (`403 Forbidden`) pada endpoint admin/finance.

---

## 4. Batasan In-Scope & Out-of-Scope
### In-Scope
- Penambahan flag `show_in_manual_invoice` pada tabel `notaris_services` (memanfaatkan ulang tabel yang ada).
- Migrasi/seeder idempoten untuk 11 layanan & tarif resmi serta penonaktifan data dummy `Jalan + VO` / item duplikat.
- Halaman CRUD Tarif Layanan Legalitas pada panel Finance (`/admin/notaris/services`) yang berbagi logika dengan panel Superadmin (`/superadmin/notaris/services`).
- Pembaruan dropdown & validasi add-on pada Modal Invoice Manual VO & PO Kontrak Awal untuk menampilkan layanan dengan `show_in_manual_invoice = true`.

### Out-of-Scope
- Pembuatan tabel database harga terpisah di luar `notaris_services`.
- Perubahan skema komisi notaris/mitra atau alur pembayaran Midtrans `/legalitas` yang sudah berjalan.
- Pengaktifan add-on legalitas pada transaksi Addendum/Renewal/Transfer PO atau sewa harian/per jam.
