# Product Specification (`product.md`) — Setup Harga Layanan Khusus Finance

**Tanggal:** 2026-12-04  
**Status:** Menunggu Persetujuan User (Fase 1 &rarr; Fase 2)  
**Modul:** Finance Panel &rarr; Layanan & Keuangan &rarr; Setup Harga Layanan (`service_prices`)

---

## 1. Latar Belakang & Tujuan Bisnis
Saat ini perubahan tarif layanan (`service_prices`: Private Office, Meeting Room, Virtual Office, Coworking Space, Event Space, dll.) masih dilakukan manual lewat database atau melalui route lama `/admin/pricing` yang belum terkunci khusus untuk role Finance. Karena harga berdampak langsung pada pendapatan dan kalkulasi checkout, dibutuhkan halaman **Setup Harga Layanan** di web dengan guard akses ketat dan jejak audit permanen.

## 2. Persona & Matriks Hak Akses
| Role | Akses Halaman & Endpoint | Keterangan |
| :--- | :--- | :--- |
| **`finance`** | **Akses Penuh (CRUD + Soft Delete + Restore + Audit Log)** | Satu-satunya role yang diizinkan mengakses halaman & API Setup Harga Layanan. |
| **`admin` (Admin Cabang)** | **Ditolak (`403 Forbidden`)** | Menu tidak tampil di sidebar; akses URL langsung maupun route legacy `/admin/pricing` diblokir. |
| **`superadmin`** | **Ditolak (`403 Forbidden`)** | Sesuai kebijakan bisnis: manajemen harga `service_prices` dikunci murni untuk role `finance`. |
| **`customer`** | **Ditolak (`403 Forbidden` / Redirect)** | Tidak memiliki akses panel admin/finance. |

## 3. User Journey Utama (Finance)
1. **Melihat & Mencari Tarif Aktif:** Finance membuka menu **Setup Harga Layanan** di sidebar Finance Panel, menyaring berdasarkan **Cabang**, **Layanan / Tipe Ruang**, **Durasi**, atau **Cari Ruangan** (dengan pagination).
2. **Menambah Tarif Baru:** Klik **`+ Tambah Tarif Baru`**, pilih Cabang, Tipe Ruang/Kategori, Ruangan (opsional), Durasi, Harga Dasar, Deposit, & Coffee Break &rarr; simpan (sistem menolak kombinasi tarif aktif yang duplikat).
3. **Mengubah Harga (Dengan Guard Anti-Typo):** Klik **`Edit Harga`** &rarr; modal menampilkan **Pratinjau Harga Lama &rarr; Harga Baru + Selisih (Rp & %)** &rarr; wajib mengisi **Alasan Perubahan** & mencentang **Konfirmasi** &rarr; simpan &rarr; otomatis tercatat di **Riwayat Perubahan Harga**.
4. **Menonaktifkan Tarif (Soft Delete) & Mengaktifkan Kembali (Restore):** Klik **`Nonaktifkan`** &rarr; wajib isi alasan &rarr; tarif berpindah ke tab **Tarif Nonaktif (Soft Delete)** dan tidak lagi dipakai booking baru. Finance dapat mengaktifkannya kembali lewat tombol **`Aktifkan Kembali (Restore)`**.
5. **Audit Riwayat:** Membuka tab **Riwayat Perubahan Harga** untuk melihat seluruh histori perubahan (siapa, kapan, aksi, nominal lama &rarr; baru, dan alasan).

## 4. Batasan Scope
### In-Scope (Dikerjakan Sekarang)
* CRUD penuh tabel `service_prices` (`Create`, `Read`, `Update`, `Soft Delete`, `Restore`) khusus role `finance`.
* Tabel audit permanen `service_price_histories`.
* Guard role ketat (`role === 'finance'`) + penguncian route legacy `/admin/pricing` dari `admin` cabang.
* Perubahan harga **hanya berlaku untuk booking/checkout baru** (tidak mengubah transaksi/invoice/kontrak yang sudah terbit).
* Halaman & menu sidebar baru khusus Finance, ramah *old user* (label tegas, pratinjau selisih harga, pagination).

### Out-of-Scope (Ditunda ke Iterasi Berikutnya)
* Hard Delete / penghapusan permanen data `service_prices` dari database.
* Import/export massal harga via Excel.
* Alur pengajuan harga 2-tahap (approval oleh superadmin).
