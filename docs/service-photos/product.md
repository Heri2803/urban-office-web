# Product Specification: Service Photos WebP Optimization, Storage Cleanup & Fast Gallery Loading

## 1. Ringkasan Eksekutif & Problem Statement

Setelah perbaikan URL `/storage/service-photos/...` berhasil membuat seluruh foto layanan tampil di server production (`my.urbanoffice.co.id/admin/service-photos`), masih ditemukan keluhan **waktu muat gambar yang terasa lama saat halaman di-refresh**.

Berdasarkan pengukuran langsung terhadap server production dan audit kode, terdapat **3 akar masalah utama**:
1. **File mentah berukuran besar (belum di-resize & belum WebP):** Beberapa foto berformat JPG berukuran **1.07 MB** per file (`foto-private-office-303`, `foto-private-office-304`) karena file upload langsung ditulis mentah ke disk tanpa resize maupun kompresi WebP.
2. **Pemborosan bandwidth di halaman Admin:** Seluruh 6 tab tipe ruangan dirender sekaligus menggunakan `x-show` dan `<img>` tanpa `loading="lazy"`, sehingga browser langsung mengunduh seluruh foto dari semua tab tersembunyi secara bersamaan. Selain itu, `init()` menjalankan 3 request API secara berurutan (*waterfall*) sebelum satu pun gambar mulai dimuat.
3. **Risiko penumpukan file lama di storage:** Saat foto lama diganti (`update`) atau akan dikonversi ke WebP secara massal, diperlukan jaminan siklus hidup file yang bersih agar file lama **otomatis terhapus** setelah versi baru tersimpan aman di database, tanpa meninggalkan *orphan file* yang memenuhi disk server.

Fitur ini bertujuan mempercepat waktu muat galeri di **Admin Panel**, **Superadmin Panel**, maupun **Room Card Booking Form Customer (mobile)** dengan konversi otomatis ke **WebP**, pembersihan storage yang aman, dan optimasi loading frontend.

---

## 2. Persona Pengguna & Kebutuhan

| Persona | Hak Akses & Kebutuhan |
| :--- | :--- |
| **Admin Cabang (`admin`)** | Mengelola (lihat, upload, edit, ganti foto, set primary, hapus) foto layanan **hanya untuk cabang (`location_id`) miliknya**. Membutuhkan halaman galeri yang cepat dibuka dan upload foto langsung teroptimasi tanpa harus kompres manual. |
| **Finance (`finance`)** | Mengelola foto layanan lintas seluruh cabang (`canBypassLocation()`). Membutuhkan pratinjau galeri yang cepat saat refresh. |
| **Superadmin (`superadmin`)** | Mengelola foto layanan global di `/superadmin/content-management/photos` dengan standar kompresi WebP dan efisiensi storage yang sama. |
| **Operator / DevOps Server** | Menjalankan perintah Artisan satu kali di Terminal aaPanel untuk mengonversi foto lama (`.jpg`/`.jpeg`/`.png`) di production ke `.webp` secara aman (mendukung simulasi `--dry-run` sebelum eksekusi). |
| **Customer (Downstream)** | Menikmati pemuatan gambar Room Card di halaman Booking Form (`/dashboard/bookingform`) yang jauh lebih ringan dan cepat berkat ukuran file WebP yang ~70–85% lebih kecil. |

---

## 3. Alur Pengguna (*User Journey*) & Kebijakan Storage (*Zero-Orphan Policy*)

### Alur A: Upload Foto Baru (Admin & Superadmin)
1. Admin/Superadmin memilih lokasi, tipe ruangan, (opsional) ruangan spesifik, lalu mengunggah 1 atau beberapa gambar (`JPG`, `PNG`, atau `WebP` maks. `5 MB` per file).
2. Backend mengoptimalkan gambar **di memori** (resize proporsional maksimal lebar `1600px`, encode ke `.webp` quality `82`).
3. **Kebijakan Storage:** Hanya **1 file `.webp`** yang ditulis ke `storage/app/public/service-photos/`. File mentah `.jpg`/`.png` tidak pernah disimpan permanen di storage.
4. Jika transaksi database gagal/rollback, file `.webp` yang baru dibuat otomatis dihapus dari disk.

### Alur B: Update / Ganti Foto Lama (Admin Modal Edit)
1. Admin membuka modal Edit pada sebuah foto, lalu mengunggah file pengganti (`new_photo`).
2. Backend mengoptimalkan gambar baru ke `.webp` dan menyimpannya ke disk terlebih dahulu.
3. Metadata DB (`filename`, `original_name`, `file_path`, `file_url`, `file_size`, `mime_type`) diperbarui dalam transaksi DB.
4. **Kebijakan Storage (Aman Rollback):**
   - Jika DB **berhasil commit** → **file fisik lama langsung dihapus dari disk** agar tidak menumpuk storage.
   - Jika DB **gagal & rollback** → **file baru dihapus**, sedangkan **file lama tetap utuh** (tidak terjadi broken image).

### Alur C: Hapus Foto (Admin & Superadmin)
1. Admin/Superadmin menghapus foto.
2. Setelah record DB terhapus (dan primary photo scope terkait dinormalisasi), file fisik di `storage/app/public/service-photos/` dihapus dari disk.

### Alur D: Konversi Foto Lama ke WebP via Artisan Command
1. Operator dapat menjalankan simulasi terlebih dahulu:
   `php artisan service-photos:convert-webp --dry-run`
   → Menampilkan daftar foto lama non-WebP, ukuran saat ini, dan estimasi ukuran WebP tanpa mengubah file/DB.
2. Operator menjalankan eksekusi:
   `php artisan service-photos:convert-webp`
   → Setiap foto `.jpg`/`.jpeg`/`.png` di tabel `service_photos` dikonversi ke `.webp`, metadata DB (`file_path`, `file_url`, `filename`, `file_size`, `mime_type`) diperbarui, dan **file fisik lama otomatis dihapus** setelah DB commit & file `.webp` terverifikasi valid.
3. **Smart Size Guard:** Jika untuk gambar kecil tertentu (mis. PNG 20 KB) hasil `.webp` ternyata tidak lebih kecil dari file asli, foto dilewati secara aman agar tidak memperbesar ukuran file (kecuali diberi flag `--force`).
4. Tersedia flag opsional `--keep-original` apabila operator ingin mempertahankan file lama sementara sebagai backup manual.

### Alur E: Memuat Halaman Galeri Admin (`/admin/service-photos`)
1. Saat halaman dibuka/di-refresh, 3 API awal (`locations`, `room-types`, `photos`) dipanggil secara paralel (`Promise.all`) disertai tampilan skeleton loading ringan.
2. Hanya galeri pada **tab aktif** yang dirender ke DOM (`x-if`), dan setiap `<img>` menggunakan `loading="lazy" decoding="async"`, sehingga gambar pada tab lain baru diunduh ketika tab tersebut dibuka.

---

## 4. Batasan Ruang Lingkup

### In-Scope (Dikerjakan Sekarang)
- Shared helper/service kompresi & konversi WebP berbasis PHP GD native (maks. lebar `1600px`, quality `82`, transparansi PNG terjaga, fallback aman bila GD WebP tidak tersedia).
- Integrasi WebP optimizer + *safe delete old file after commit* pada `Admin\ServicePhotoController` (`store`, `bulkUpload`, `update`) dan `Superadmin\ServicePhotoController` (`store`).
- Penerapan `ScopesByLocation` & `authorizeLocationId()` pada `Admin\ServicePhotoController` untuk hardening isolasi cabang (sesuai standar `AGENTS.md`).
- Artisan command `service-photos:convert-webp` (`--dry-run`, `--keep-original`, `--force`) untuk konversi foto lama + hapus file lama otomatis.
- Optimasi loading frontend `service-photos.blade.php` (paralel `init()`, skeleton loading, render hanya tab aktif via `x-if`, `loading="lazy" decoding="async"`, dukungan upload `.webp` maks 5MB).
- Feature test PHPUnit yang memvalidasi konversi WebP, penghapusan file lama saat replace/konversi, rollback safety, dan otorisasi multi-cabang (`403 Forbidden`).

### Out-of-Scope (Ditunda)
- Migrasi / penambahan kolom baru di database (mis. `sort_order` atau `thumbnail_path`).
- Penambahan library pihak ketiga (seperti `intervention/image` atau Spatie Media Library).
- Redesign menyeluruh UI halaman Admin/Superadmin Service Photos atau fitur drag-and-drop reorder / lightbox preview.
- Penghapusan file yatim (*orphan files*) historis di disk yang sama sekali tidak terdaftar di tabel `service_photos`.
