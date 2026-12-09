# Implementation Plan (PRD): Service Photos WebP Optimization, Storage Cleanup & Fast Gallery Loading

## 1. Prinsip Minimalist Engineering (Ponytail Ladder)

1. **Anak Tangga 1 — YAGNI:**
   - **Zero Database Migration:** Tidak membuat tabel atau kolom baru (`thumbnail_path`, `original_file_path`, `sort_order`). Cukup memanfaatkan kolom eksisting pada `service_photos` (`filename`, `original_name`, `file_path`, `file_url`, `file_size`, `mime_type`).
   - **Zero Composer/NPM Dependency:** Tidak memasang package baru.
2. **Anak Tangga 2 — REUSE:**
   - Mengadopsi pola konversi WebP berbasis PHP GD native yang sudah terbukti stabil di [`BannerController::storeOptimizedBannerImage()`](app/Http/Controllers/Backend/Admin/BannerController.php#L618-L672) dan memusatkannya ke 1 service ramping agar bisa dipakai ulang oleh `Admin\ServicePhotoController`, `Superadmin\ServicePhotoController`, dan command Artisan.
   - Memakai ulang trait [`ScopesByLocation`](app/Http/Controllers/Concerns/ScopesByLocation.php) pada `Admin\ServicePhotoController`.
3. **Anak Tangga 3 — NATIVE & FRAMEWORK:**
   - Memakai `Storage::disk('public')`, `DB::transaction()`, `imagecreatefromstring()`, `imagewebp()`, Laravel Artisan Command, serta directive native Alpine (`x-if`) dan atribut HTML native (`loading="lazy" decoding="async"`).
4. **Anak Tangga 4 — MINIMAL VIABLE DIFF:**
   - Hanya menyentuh file yang langsung relevan dengan optimasi WebP, pembersihan file lama, hardening otorisasi cabang, dan performa loading galeri.

---

## 2. Arsitektur & Detail Teknis

### 2.1. Skema Database (Zero-Migration)
Menggunakan tabel `service_photos` eksisting:
- `file_path`: `'service-photos/{slug}_{timestamp}_{rand}.webp'`
- `file_url`: `'/storage/service-photos/{slug}_{timestamp}_{rand}.webp'`
- `filename`: `'{slug}_{timestamp}_{rand}.webp'` (disinkronkan penuh saat upload, replace, dan konversi WebP)
- `file_size`: ukuran byte file final di disk
- `mime_type`: `'image/webp'` (atau mime asli bila fallback)

### 2.2. Shared Optimizer Service (`App\Services\ServicePhotoOptimizer`)
Tanggung jawab tunggal untuk menyimpan/mengonversi gambar ke disk `public` (`storage/app/public/service-photos`):

1. **`storeUploaded(UploadedFile $file, string $baseSlug): array`**
   - Membaca binary dari `$file->getRealPath()`.
   - Jika `imagewebp()` dan `imagecreatefromstring()` tersedia:
     - Decode gambar; konversi palette PNG ke truecolor dan pertahankan alpha channel (`imagealphablending`, `imagesavealpha`).
     - Jika lebar `> 1600px`, resize proporsional ke lebar `1600px`.
     - Encode ke WebP di memory buffer (`imagewebp($canvas, null, 82)`).
     - Jika format input sudah `.webp` dan ukuran baru `>=` ukuran asli (dan tidak di-resize), gunakan binary asli agar kualitas tidak turun sia-sia.
     - Tulis ke `Storage::disk('public')->put('service-photos/' . $filename, $binary)` (nama unik: `{slug}_{time}_{rand6}.webp`).
   - **Fallback aman:** Jika GD WebP tidak tersedia atau gambar gagal di-decode GD, simpan file asli ke `service-photos/` tanpa error.
   - Return array metadata: `['filename', 'file_path', 'file_url', 'file_size', 'mime_type', 'converted']`.

2. **`convertStoredFile(string $existingFilePath, bool $force = false, bool $dryRun = false): array`**
   - Memvalidasi keberadaan file di `Storage::disk('public')`.
   - Melewati file yang sudah `.webp` atau format di luar `jpg/jpeg/png`.
   - Menghasilkan binary WebP (maks lebar `1600px`, quality `82`).
   - **Smart Size Guard:** Jika `!$force` dan `strlen($webpBinary) >= $originalSize`, kembalikan status `skipped_not_smaller` (tidak menulis file baru dan tidak menyentuh DB).
   - Pada mode `--dry-run`, hanya mengembalikan statistik estimasi ukuran tanpa menulis file.
   - Pada mode eksekusi, menulis file `.webp` baru ke `Storage::disk('public')` dan mengembalikan metadata baru (penghapusan file lama dilakukan oleh caller **setelah DB update sukses**).

### 2.3. Siklus Hidup File & Jaminan *Zero-Orphan Storage*

| Operasi | Urutan Eksekusi | Perilaku Saat Sukses | Perilaku Saat Gagal / Rollback |
| :--- | :--- | :--- | :--- |
| **Upload Baru (`store`, `bulkUpload`)** | Optimasi in-memory → tulis `.webp` → insert DB → commit | Hanya 1 file `.webp` di storage; file mentah tidak pernah disimpan permanen. | `DB::rollBack()` → hapus semua `.webp` yang sempat ditulis di loop ini. |
| **Update / Ganti Foto (`update` + `new_photo`)** | Simpan path lama → optimasi & tulis `.webp` baru → update DB → commit → **hapus file lama** | File baru `.webp` aktif, `filename` & `file_path` sinkron, **file lama terhapus dari disk**. | `DB::rollBack()` → hapus file `.webp` baru; **file lama tetap aman di disk**. |
| **Hapus Foto (`destroy`)** | Simpan `file_path` → delete DB + normalisasi primary → commit → **hapus file fisik** | Record & file fisik bersih. | `DB::rollBack()` → file fisik tidak ikut terhapus. |
| **Konversi Foto Lama (`service-photos:convert-webp`)** | Buat `.webp` baru → verifikasi file ada & `size > 0` → update DB dalam transaksi → commit → **hapus file lama** (kecuali `--keep-original`) | DB menunjuk `.webp`, ukuran DB akurat, **file lama terhapus** dan storage langsung hemat. | Rollback DB → hapus `.webp` baru yang gagal; file lama tetap utuh. |

### 2.4. Matriks Hak Akses & Multi-Cabang (`Admin\ServicePhotoController`)
Menerapkan trait [`ScopesByLocation`](app/Http/Controllers/Concerns/ScopesByLocation.php):
- **Role `admin` (dengan `location_id`):** Hanya dapat melihat, mengupload, mengubah, set primary, dan menghapus foto di `location_id` miliknya (`applyLocationScope()` & `authorizeLocationId()`). Akses ke ID foto cabang lain mengembalikan **`403 Forbidden`**.
- **Role `admin` tanpa `location_id` (`null`):** *Fail-closed* (tidak dapat melihat/mengubah data cabang mana pun).
- **Role `finance` & `superadmin`:** `canBypassLocation() === true`, dapat mengelola foto lintas semua cabang meskipun memiliki `location_id` pada profil user-nya.

### 2.5. Validasi File & Penyelarasan Admin + Superadmin
- **Admin (`store`, `bulkUpload`, `update`):**
  - `mimes:jpeg,png,jpg,webp|max:5120` (5 MB input mentah; setelah konversi WebP ukurannya turun ke ~100–250 KB). Menghapus kontradiksi validasi lama (`max:5120` di rule vs `2MB` hardcheck di loop `bulkUpload`).
  - Menambahkan validasi konsistensi `room_id` pada `bulkUpload()` menggunakan `Room::supportsRoomType()` agar tidak bisa menautkan foto ke ruangan cabang lain.
- **Superadmin (`Superadmin\ServicePhotoController::store`):**
  - Menggunakan `ServicePhotoOptimizer::storeUploaded()` yang sama sehingga foto yang diupload Superadmin juga otomatis terkompres ke WebP & menyimpan `file_url` root-relative `/storage/service-photos/...`.

### 2.6. Optimasi Frontend (`resources/views/layouts/admin/service-photos.blade.php`)
1. **Paralelisasi `init()`:**
   - Jalankan `loadLocations()` dan `loadAllRoomTypesForModal()` secara paralel (`Promise.all`), lalu set `selectedLocationId` (bila 1 cabang), lalu `loadPhotos()` — menghemat 1 round-trip penuh saat initial load. *(Untuk admin multi-lokasi/finance yang awalnya tanpa filter lokasi, ketiga request dapat dijalankan bersamaan dalam satu `Promise.all`!)*
2. **Skeleton Loading State:**
   - Tambahkan state `loadingPhotos: true` pada `servicePhotos()` dan tampilkan 4–8 kartu skeleton selama fetch awal berlangsung agar UI tidak tampak kosong/stuck.
3. **Render Hanya Tab Aktif + Lazy Decoding:**
   - Ganti `<div x-show="activeTab === roomType.id">` menjadi `<template x-if="activeTab === roomType.id">` sehingga browser **hanya membuat elemen `<img>` dan mengunduh foto untuk tab yang sedang aktif** (tab lain baru dimuat saat diklik).
   - Tambahkan `loading="lazy" decoding="async"` pada `<img>` di galeri.
4. **Update File Input Validation di Modal Upload & Edit:**
   - Terima `image/jpeg,image/png,image/jpg,image/webp` hingga `5 MB` per file (selaras dengan backend).
   - Gunakan `POST` + `_method=DELETE` pada `confirmDelete()` agar aman di server production (sama seperti `setPrimaryPhoto()`).

### 2.7. Edge Cases & Mitigasi
- **Server tanpa dukungan `imagewebp()`:** Optimizer melakukan fallback aman ke format asli pada upload, sedangkan Artisan command `service-photos:convert-webp` menampilkan pesan error jelas dan keluar dengan exit code `1` tanpa mengubah data apa pun.
- **Foto lama dengan `file_path` hilang di disk:** Command mencatat status `MISSING`, melewati record tersebut tanpa crash, dan tetap melanjutkan record lainnya.
- **PNG transparan (mis. logo/floorplan):** Menjaga alpha channel (`imagesavealpha($canvas, true)`) agar background transparan tidak berubah menjadi hitam.
- **Nama file lama = nama file baru (bila sudah `.webp`):** Cek `$oldPath !== $newPath` sebelum `Storage::disk('public')->delete($oldPath)` agar tidak menghapus file yang sama.

---

## 3. Task Decomposition (File & Test Pinning)

| Task | Deskripsi | File Target | Validasi / Test |
| :--- | :--- | :--- | :--- |
| **Task 1** | Buat `ServicePhotoOptimizer` (GD resize maks 1600px + WebP quality 82 + fallback aman + smart size guard). | **Create:** `app/Services/ServicePhotoOptimizer.php` | Unit/Feature test: JPG/PNG dikonversi ke `.webp`, lebar >1600px di-resize proporsional, alpha PNG terjaga. |
| **Task 2** | Integrasikan `ServicePhotoOptimizer`, *safe delete old file after commit*, sinkronisasi `filename`, validasi 5MB + WebP, dan `ScopesByLocation` (`authorizeLocationId`) di Admin & Superadmin controller. | **Edit:** `app/Http/Controllers/Backend/Admin/ServicePhotoController.php`<br>**Edit:** `app/Http/Controllers/Backend/Superadmin/ServicePhotoController.php` | Feature test: upload menghasilkan 1 file `.webp`, replace menghapus file lama dari disk & menyinkronkan `filename`, admin cabang lain mendapat `403`, admin tanpa `location_id` fail-closed. |
| **Task 3** | Buat Artisan command `service-photos:convert-webp` dengan opsi `--dry-run`, `--keep-original`, dan `--force`. | **Create:** `app/Console/Commands/ConvertServicePhotosToWebp.php` | Feature test: `--dry-run` tidak mengubah DB/disk; eksekusi normal mengonversi ke `.webp`, update DB (`file_path`, `file_url`, `filename`, `file_size`, `mime_type`), dan **menghapus file lama**; `--keep-original` menyimpan file lama; record sudah `.webp` di-skip (idempotent). |
| **Task 4** | Optimasi frontend galeri Admin: paralel `init()`, skeleton loading, `<template x-if>` tab aktif, `loading="lazy" decoding="async"`, dukungan `.webp` 5MB, dan `_method=DELETE` spoofing. | **Edit:** `resources/views/layouts/admin/service-photos.blade.php` | `php artisan view:cache` + PHP syntax lint kompilasi Blade lulus tanpa error. |
| **Task 5** | Tulis & jalankan suite Feature Test lengkap + update `AGENTS.md` Section 5. | **Create/Edit:** `tests/Feature/ServicePhotoOptimizationTest.php`<br>**Edit:** `tests/Feature/AdminServicePhotoServeTest.php`<br>**Edit:** `AGENTS.md` | `php artisan test tests/Feature/ServicePhotoOptimizationTest.php tests/Feature/AdminServicePhotoServeTest.php --fail-on-warning --fail-on-risky` lulus 100%. |

---

## 4. Rencana Eksekusi Production (Setelah Deploy)
1. Deploy via GitHub Actions **Deploy Production** (CI hijau → `workflow_dispatch`).
2. Di Terminal aaPanel (`<APP_ROOT>`):
   - Cek dukungan GD WebP: `php -r "var_dump(function_exists('imagewebp'));"`
   - Simulasi konversi foto lama: `php artisan service-photos:convert-webp --dry-run`
   - Jalankan konversi & pembersihan file lama: `php artisan service-photos:convert-webp`
3. Verifikasi `https://my.urbanoffice.co.id/admin/service-photos` dan halaman Booking Form customer — seluruh foto tampil sebagai `.webp` dengan ukuran ratusan KB dan muat instan.
