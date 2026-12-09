# Dokumentasi Sumber Status ON/OFF Layanan Room Management

## 1. Ringkasan

Tombol **ON/OFF layanan** pada halaman `room-management` menggunakan tabel pivot:

```text
location_room_type
```

Status tombol tidak bersumber dari kolom `rooms.status`. Nilai ON/OFF disimpan pada kolom:

```text
location_room_type.is_active
```

Status tersebut berlaku untuk satu kombinasi **cabang** dan **jenis layanan**:

```text
location_id + room_type_id
```

Interpretasi nilainya:

| Nilai `is_active` | Status UI | Arti |
|---:|---|---|
| `1` | ON | Layanan pada cabang tersebut aktif dan menerima pemesanan. |
| `0` | OFF | Layanan pada cabang tersebut ditutup sementara. |

## 2. File yang Terlibat

| Bagian | File |
|---|---|
| Halaman admin | `resources/views/layouts/admin/room-management.blade.php` |
| Route halaman dan API | `routes/admin.php` |
| Controller status layanan | `app/Http/Controllers/backend/Admin/RoomStatusController.php` |
| Migration tabel status | `database/migrations/2026_09_17_093000_create_location_room_type_table.php` |
| Model cabang | `app/Models/Location.php` |
| Model jenis ruangan/layanan | `app/Models/RoomType.php` |

## 3. Struktur Tabel Utama

Struktur aktual tabel `location_room_type` pada database MySQL:

```sql
CREATE TABLE `location_room_type` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `location_id` bigint unsigned NOT NULL,
    `room_type_id` bigint unsigned NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT '1',
    `reason` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `location_room_type_location_id_room_type_id_unique`
        (`location_id`, `room_type_id`),
    KEY `location_room_type_room_type_id_foreign` (`room_type_id`),
    CONSTRAINT `location_room_type_location_id_foreign`
        FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `location_room_type_room_type_id_foreign`
        FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
        ON DELETE CASCADE
);
```

### Fungsi setiap kolom

| Kolom | Tipe | Fungsi |
|---|---|---|
| `id` | `bigint unsigned` | Primary key record pivot. |
| `location_id` | `bigint unsigned` | Menentukan cabang yang statusnya diatur. |
| `room_type_id` | `bigint unsigned` | Menentukan jenis layanan yang statusnya diatur. |
| `is_active` | `tinyint(1)` | Nilai utama tombol ON/OFF. Default `1`. |
| `reason` | `varchar(255)` | Alasan penutupan ketika layanan dibuat OFF. |
| `created_at` | `timestamp` | Waktu record dibuat. |
| `updated_at` | `timestamp` | Waktu status terakhir diperbarui. |

Unique key pada `location_id` dan `room_type_id` memastikan setiap layanan hanya mempunyai satu status untuk setiap cabang.

## 4. Tabel Referensi

Tabel pivot berelasi dengan dua tabel berikut:

### `locations`

Digunakan untuk menentukan cabang.

```text
location_room_type.location_id -> locations.id
```

### `room_types`

Digunakan untuk menentukan jenis layanan.

```text
location_room_type.room_type_id -> room_types.id
```

Data `room_types` yang ditemukan pada database:

| ID | Nama |
|---:|---|
| 1 | Private Office |
| 2 | Meeting Room |
| 3 | Event Space |
| 4 | Coworking Space |
| 5 | Virtual Office |
| 6 | Sharing Room |

Halaman `room-management` memakai ID `1`, `2`, `3`, `4`, dan `6`. Virtual Office dengan ID `5` tidak dimasukkan dalam daftar sakelar halaman tersebut.

## 5. Mapping Layanan pada Controller

Method `getServiceStatuses()` mendefinisikan daftar layanan sebagai berikut:

```php
$allServices = [
    [
        'id'           => 'meeting-room',
        'room_type_id' => 2,
        'name'         => 'Meeting Room',
        'is_communal'  => false,
    ],
    [
        'id'           => 'private-office',
        'room_type_id' => 1,
        'name'         => 'Private Office',
        'is_communal'  => false,
    ],
    [
        'id'           => 'sharing-room',
        'room_type_id' => 6,
        'name'         => 'Sharing Room',
        'is_communal'  => false,
    ],
    [
        'id'           => 'coworking-space',
        'room_type_id' => 4,
        'name'         => 'Coworking Space',
        'is_communal'  => true,
    ],
    [
        'id'           => 'event-space',
        'room_type_id' => 3,
        'name'         => 'Event Space',
        'is_communal'  => true,
    ],
];
```

Perbedaan `is_communal` hanya memengaruhi penyajian dan data pendukung pada halaman. Semua layanan tetap menggunakan kolom `location_room_type.is_active` sebagai sumber status utama.

## 6. Route Halaman dan API

### Route halaman

```php
Route::get('/room-manegement', function () {
    $locations = \App\Models\Location::select('id', 'name')->get();
    return view('layouts.admin.room-management', compact('locations'));
})->name('room-management');
```

> Catatan: URL route halaman ditulis `/room-manegement`, sedangkan nama view dan endpoint API menggunakan ejaan `room-management`.

### Endpoint membaca status

```php
Route::get(
    'room-management/service-statuses',
    [RoomStatusController::class, 'getServiceStatuses']
);
```

Request dari frontend:

```http
GET /admin/room-management/service-statuses?location_id={location_id}
```

### Endpoint mengubah status

```php
Route::post(
    'room-management/service-statuses/toggle',
    [RoomStatusController::class, 'toggleServiceStatus']
);
```

Request dari frontend:

```http
POST /admin/room-management/service-statuses/toggle
Content-Type: application/json
```

Contoh payload:

```json
{
    "room_type_id": 2,
    "is_active": false,
    "reason": "Tutup sementara oleh admin",
    "location_id": 1
}
```

## 7. Alur Membaca Status

Frontend menjalankan `loadServiceStatuses()` dan mengirim `location_id` cabang yang sedang dipilih:

```javascript
const response = await fetch(
    `/admin/room-management/service-statuses?location_id=${encodeURIComponent(targetLoc)}`
);
```

Controller kemudian mencari record untuk kombinasi cabang dan layanan:

```php
$pivot = DB::table('location_room_type')
    ->where('location_id', $locationId)
    ->where('room_type_id', $svc['room_type_id'])
    ->first();
```

Jika record ditemukan, nilai berikut dikirim kembali ke frontend:

```php
$isActive = (bool) $pivot->is_active;
$reason = $pivot->reason;
```

Response status layanan berisi data utama berikut:

```json
{
    "room_type_id": 2,
    "name": "Meeting Room",
    "is_active": true,
    "reason": null,
    "last_updated": "17 Sep 2026 09:28"
}
```

Frontend menentukan label tombol dengan ekspresi berikut:

```javascript
getServiceStatus(service.roomTypeId)?.is_active
    ? 'Buka / Menerima Booking (ON)'
    : 'Tutup Sementara (OFF)'
```

## 8. Perilaku Jika Record Belum Ada

Jika kombinasi `location_id` dan `room_type_id` belum ada, method GET `getServiceStatuses()` otomatis membuat record baru dengan status aktif:

```php
DB::table('location_room_type')->insert([
    'location_id'  => $locationId,
    'room_type_id' => $svc['room_type_id'],
    'is_active'    => true,
    'reason'       => null,
    'created_at'   => now(),
    'updated_at'   => now(),
]);
```

Dengan demikian, kondisi default layanan adalah **ON**.

Hal yang perlu diperhatikan: endpoint GET ini tidak sepenuhnya read-only karena dapat menambahkan record yang belum tersedia.

## 9. Alur Mengubah Status

Ketika tombol ditekan, frontend mengambil kebalikan dari status saat ini:

```javascript
const current = this.getServiceStatus(service.roomTypeId);
const willBeActive = !current?.is_active;
```

Jika layanan akan dibuat OFF, pengguna diminta mengisi alasan. Jika alasan kosong, frontend menggunakan:

```text
Tutup sementara oleh admin
```

Frontend lalu mengirim:

```javascript
body: JSON.stringify({
    room_type_id: roomTypeId,
    is_active: isActive,
    reason: reason,
    location_id: locationId
})
```

Controller memvalidasi request:

```php
$validated = $request->validate([
    'room_type_id' => 'required|exists:room_types,id',
    'is_active'    => 'required|boolean',
    'reason'       => 'nullable|string|max:255',
    'location_id'  => 'nullable|exists:locations,id',
]);
```

Status disimpan menggunakan `updateOrInsert()`:

```php
DB::table('location_room_type')->updateOrInsert(
    [
        'location_id'  => $locationId,
        'room_type_id' => $validated['room_type_id'],
    ],
    [
        'is_active' => $validated['is_active'],
        'reason' => $validated['is_active']
            ? null
            : ($validated['reason'] ?? 'Dinonaktifkan oleh admin'),
        'updated_at' => now(),
    ]
);
```

Saat diaktifkan kembali, `reason` selalu dibuat `NULL`.

## 10. Penentuan Cabang dan Hak Akses

Controller menentukan `location_id` dengan aturan berikut:

1. Superadmin atau user yang mempunyai hak bypass dapat mengirim `location_id` cabang secara eksplisit.
2. Admin cabang menggunakan `location_id` milik user yang sedang login.
3. Jika cabang tidak dapat ditentukan, request ditolak dengan HTTP `422`.
4. Controller menjalankan pemeriksaan `authorizeLocationId()` sebelum memperbarui status.

Potongan controller:

```php
$user = auth()->user();
$locationId = $validated['location_id'] ?? null;

if ($locationId && $this->canBypassLocation()) {
    // Menggunakan cabang yang dipilih.
} elseif ($user && $user->location_id) {
    $locationId = $user->location_id;
}

if ($user) {
    $this->authorizeLocationId($locationId);
}
```

## 11. Query Pemeriksaan Status

### Melihat semua status layanan yang tampil di Room Management

```sql
SELECT
    l.id AS location_id,
    l.name AS location_name,
    rt.id AS room_type_id,
    rt.name AS service_name,
    lrt.is_active,
    lrt.reason,
    lrt.updated_at
FROM location_room_type AS lrt
JOIN locations AS l
    ON l.id = lrt.location_id
JOIN room_types AS rt
    ON rt.id = lrt.room_type_id
WHERE rt.id IN (1, 2, 3, 4, 6)
ORDER BY l.id, rt.id;
```

### Melihat status satu cabang

```sql
SELECT
    rt.id AS room_type_id,
    rt.name AS service_name,
    lrt.is_active,
    lrt.reason,
    lrt.updated_at
FROM location_room_type AS lrt
JOIN room_types AS rt
    ON rt.id = lrt.room_type_id
WHERE lrt.location_id = 1
  AND rt.id IN (1, 2, 3, 4, 6)
ORDER BY rt.id;
```

### Melihat layanan yang sedang OFF

```sql
SELECT
    l.name AS location_name,
    rt.name AS service_name,
    lrt.reason,
    lrt.updated_at
FROM location_room_type AS lrt
JOIN locations AS l
    ON l.id = lrt.location_id
JOIN room_types AS rt
    ON rt.id = lrt.room_type_id
WHERE lrt.is_active = 0
ORDER BY l.name, rt.name;
```

### Mengubah satu layanan menjadi OFF melalui SQL

```sql
UPDATE location_room_type
SET
    is_active = 0,
    reason = 'Tutup sementara oleh admin',
    updated_at = NOW()
WHERE location_id = 1
  AND room_type_id = 2;
```

### Mengaktifkan kembali satu layanan melalui SQL

```sql
UPDATE location_room_type
SET
    is_active = 1,
    reason = NULL,
    updated_at = NOW()
WHERE location_id = 1
  AND room_type_id = 2;
```

Pengubahan melalui endpoint aplikasi lebih disarankan karena melewati validasi lokasi, otorisasi, logging, response UI, dan invalidasi cache yang sudah disediakan controller.

## 12. Kondisi Database Saat Pemeriksaan

Pemeriksaan dilakukan pada **20 Oktober 2026** menggunakan koneksi database yang dikonfigurasi oleh aplikasi.

Hasilnya:

- Database menggunakan driver MySQL.
- Terdapat 18 record pada `location_room_type`.
- Seluruh 18 record bernilai `is_active = 1`.
- Untuk lima layanan yang ditampilkan pada halaman dan tiga cabang yang tersedia, terdapat 15 kombinasi status.
- Seluruh 15 kombinasi layanan yang tampil di halaman sedang berstatus **ON**.
- Kolom `reason` untuk kombinasi tersebut bernilai `NULL`.

Tiga record lainnya adalah status Virtual Office (`room_type_id = 5`) untuk masing-masing cabang. Record tersebut tidak ditampilkan sebagai sakelar pada halaman `room-management`.

## 13. Relasi Model Eloquent

Model `Location` mendefinisikan relasi:

```php
public function roomTypes()
{
    return $this->belongsToMany(RoomType::class, 'location_room_type')
                ->withPivot('is_active', 'reason')
                ->withTimestamps();
}
```

Helper untuk mengambil layanan aktif:

```php
public function getAvailableRoomTypes()
{
    return $this->roomTypes()
                ->wherePivot('is_active', true)
                ->get();
}
```

Model `RoomType` memiliki relasi kebalikannya:

```php
public function locations()
{
    return $this->belongsToMany(Location::class, 'location_room_type')
                ->withPivot('is_active', 'reason')
                ->withTimestamps();
}
```

## 14. Diagram Alur Singkat

```text
Admin memilih cabang
        |
        v
room-management.blade.php
        |
        | GET service-statuses?location_id=...
        v
RoomStatusController::getServiceStatuses()
        |
        v
location_room_type.is_active
        |
        v
UI menampilkan ON atau OFF

Ketika tombol ditekan:

room-management.blade.php
        |
        | POST service-statuses/toggle
        v
RoomStatusController::toggleServiceStatus()
        |
        | updateOrInsert
        v
location_room_type
```

## 15. Kesimpulan

Sumber utama tombol ON/OFF adalah:

```text
Tabel : location_room_type
Kolom : is_active
Kunci : location_id + room_type_id
```

Kolom `reason` menyimpan alasan ketika layanan dimatikan. Status dibaca oleh `getServiceStatuses()` dan diperbarui oleh `toggleServiceStatus()` pada `RoomStatusController`.

Kolom `rooms.status` berfungsi untuk status unit ruangan individual dan bukan sumber master switch layanan per cabang.
