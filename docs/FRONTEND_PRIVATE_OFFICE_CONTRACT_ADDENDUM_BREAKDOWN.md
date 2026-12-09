# Breakdown Implementasi Frontend Private Office — Kontrak dan Addendum

Versi: 1.0  
Tanggal: 29 Oktober 2026  
Project: `web-app-urbanoffice`  
Status: Implementasi selesai; lolos automated test dan menunggu testing manual

## Status implementasi (29 Oktober 2026)

- [x] Tab dan statistik PO pada Manajemen Kontrak.
- [x] Daftar responsif, pencarian, filter, pagination, dan legacy read-only kontrak PO.
- [x] Form admin untuk invoice kontrak baru, renewal, pindah unit, dan termin manual.
- [x] Detail admin untuk termin, settlement Finance, rantai addendum, versi dokumen, final PDF, audit, dan terminasi.
- [x] Tab dan statistik PO pada Manajemen Addendum.
- [x] Daftar responsif, pencarian, filter, pagination, klasifikasi renewal/pindah unit, dan deep-link ke rantai dokumen.
- [x] Pembatasan aksi berdasarkan kesiapan schema dan feature flag.
- [x] Pengujian integrasi render halaman admin serta regresi workflow PO pada SQLite terisolasi.
- [ ] Testing manual browser pada database lokal setelah migration PO dan feature flag diaktifkan.

## 1. Tujuan

Mengintegrasikan workflow Private Office (PO) yang sudah tersedia di backend ke dua halaman Admin/Finance existing:

1. **Kontrak Pelanggan** — `/admin/contracts`
2. **Addendum** — `/admin/addendums`

Frontend harus mengikuti pola halaman existing: satu parent page, tab Virtual Office dan Private Office, lalu component list terpisah per layanan. Backend PO tetap dipisahkan pada service agar aturan multi-termin, alokasi unit, renewal, pindah unit, versi dokumen, dan settlement tidak bercampur dengan workflow VO.

## 2. Keputusan desain yang menjadi baseline

| ID | Keputusan |
| --- | --- |
| F-01 | Halaman Kontrak Pelanggan tetap menjadi parent page bersama VO dan PO. |
| F-02 | Halaman Addendum tetap menjadi parent page bersama VO dan PO. |
| F-03 | Masing-masing tab memakai Blade component terpisah. |
| F-04 | Tab aktif disimpan melalui query parameter agar bertahan setelah reload dan kembali dari detail. |
| F-05 | Detail kontrak dan detail addendum PO menggunakan full page, bukan modal. |
| F-06 | Renewal dan Pindah Unit dimulai dari detail kontrak PO. |
| F-07 | Pindah Unit menghasilkan addendum perubahan unit, bukan kontrak baru. |
| F-08 | Settlement manual hanya dapat dilakukan Finance. |
| F-09 | Admin hanya melihat cabangnya; Finance dan Superadmin dapat melihat seluruh cabang. |
| F-10 | UI legacy read-only boleh menampilkan transaksi/kontrak PO lama tanpa schema PO baru. Aksi workflow lengkap hanya muncul saat schema tersedia dan feature flag aktif. |

## 3. Scope

### 3.1 Termasuk

- Tab PO pada halaman Kontrak Pelanggan.
- Statistik PO pada halaman Kontrak Pelanggan.
- Filter, pencarian, pagination, desktop table, dan mobile cards kontrak PO.
- Detail kontrak PO dalam layout Admin Panel.
- Timeline termin pembayaran.
- Rantai kontrak dan addendum.
- Aksi renewal, pindah unit, konfirmasi settlement manual, dokumen, dan terminasi sesuai role.
- Tab PO pada halaman Addendum.
- Statistik PO pada halaman Addendum.
- Filter, pencarian, pagination, desktop table, dan mobile cards addendum PO.
- Detail addendum renewal dan perubahan unit.
- Status tanda tangan, versi PDF, dan finalisasi dokumen.
- Empty, disabled, conflict, loading, dan error states.
- Feature test dan browser-oriented test untuk integrasi kedua halaman.

### 3.2 Tidak termasuk

- Redesign halaman booking customer.
- Redesign portal kontrak customer.
- Perubahan aturan bisnis backend PO.
- Perubahan workflow VO selain ekstraksi markup VO ke component agar parent page dapat memakai tab.
- Serah terima unit dan pengembalian deposit.
- Mekanisme refund otomatis untuk paid-but-conflicted.
- Perubahan format template legal/PDF.

## 4. Kondisi saat ini

### 4.1 Halaman Kontrak Pelanggan

- Parent page sudah memiliki tab `Virtual Office` dan `Private Office`.
- Tab PO memanggil `layouts.admin.components.contract-po-list`.
- Component PO masih mempunyai dua kondisi:
  - feature aktif: hanya menampilkan tombol menuju halaman teknis `/private-office`;
  - feature nonaktif: menampilkan `Coming Soon`.
- Daftar kontrak PO belum ditampilkan inline.
- Statistik header masih memakai dataset VO.

### 4.2 Halaman Addendum

- Halaman saat ini berisi tabel, filter, statistik, modal E-Materai, dan aksi VO dalam satu file besar.
- Belum ada tab VO/PO.
- Belum ada component `addendum-po-list`.
- Query `addendumIndex()` belum memisahkan dataset dan statistik VO/PO.

### 4.3 Halaman teknis PO

- Route `/private-office` dan `/private-office/contracts/{contract}` sudah tersedia.
- Halaman tersebut membuktikan workflow backend, tetapi belum mengikuti layout dan pola interaksi Admin Panel existing.
- Route teknis tetap dapat dipakai sebagai endpoint aksi selama fase integrasi, tetapi navigasi utama harus berasal dari halaman Admin existing.

## 5. Arsitektur frontend

```text
Kontrak Pelanggan
└── management-contract.blade.php
    ├── component: contract-vo-list.blade.php
    └── component: contract-po-list.blade.php
        └── detail page: private-office-contract-detail.blade.php

Addendum
└── management-addendum.blade.php
    ├── component: addendum-vo-list.blade.php
    └── component: addendum-po-list.blade.php
        └── detail page: private-office-addendum-detail.blade.php
```

Prinsip:

- Parent page mengatur judul, tab aktif, flash message, dan statistik aktif.
- Component list mengatur filter, tabel/card, pagination, dan empty state layanan masing-masing.
- Detail page mengatur informasi lengkap dan aksi mutasi.
- Business rule tetap berasal dari backend; Blade tidak menghitung ulang availability, nominal settlement, atau status aktivasi.

## 6. Navigasi dan URL

### 6.1 Kontrak

| Tujuan | URL yang disarankan |
| --- | --- |
| Tab VO | `/admin/contracts?service=vo` |
| Tab PO | `/admin/contracts?service=po` |
| Detail kontrak PO | `/admin/contracts/private-office/{contract}` |
| Form kontrak awal/invoice PO | `/private-office/create` atau route admin wrapper yang memakai form PO yang sama |
| Renewal | `/private-office/contracts/{contract}/renew?kind=renewal` |
| Pindah Unit | `/private-office/contracts/{contract}/renew?kind=transfer` |

### 6.2 Addendum

| Tujuan | URL yang disarankan |
| --- | --- |
| Tab VO | `/admin/addendums?service=vo` |
| Tab PO | `/admin/addendums?service=po` |
| Detail addendum PO | `/admin/addendums/private-office/{addendum}` |
| Preview addendum | Endpoint dokumen PO existing |
| Upload PDF final | Endpoint stamp/final PO existing |

### 6.3 Ketentuan URL

- Query `service` wajib dipertahankan oleh filter dan pagination.
- Setelah aksi berhasil, redirect kembali ke detail dokumen atau tab asal.
- Route spesifik `private-office/{id}` harus didefinisikan sebelum wildcard `/{addendum}` agar tidak terjadi route collision.
- Tidak ada mutasi melalui method GET.

## 7. Halaman Kontrak Pelanggan — tab Private Office

### 7.1 Header dan statistik

Ketika `service=po`, header menampilkan statistik PO:

| Statistik | Definisi |
| --- | --- |
| Draft | Kontrak sudah dibuat tetapi termin pertama belum settlement. |
| Menunggu Pembayaran | Termin pertama atau termin lanjutan masih pending. |
| Aktif | Kontrak aktif dan unit sudah dialokasikan. |
| Akan Berakhir | Kontrak aktif yang mendekati akhir periode sesuai window konfigurasi. |
| Conflict | Pembayaran diterima tetapi allocation/chain membutuhkan rekonsiliasi. |
| Terminated | Kontrak dihentikan. |

Statistik VO tidak boleh tetap tampil ketika tab PO aktif.

### 7.2 Filter

- Pencarian nomor kontrak.
- Pencarian order ID.
- Customer atau nama perusahaan.
- Nomor unit.
- Cabang.
- Status kontrak.
- Status pembayaran.
- Periode mulai/berakhir.
- Hanya termin jatuh tempo.
- Hanya conflict.

Filter harus menggunakan query string dan mempertahankan `service=po`.

### 7.3 Kolom desktop

| Kolom | Isi |
| --- | --- |
| Kontrak | Nomor kontrak; jika belum aktif tampilkan `Draft — {order_id}`. |
| Customer | Nama penandatangan dan nama perusahaan. |
| Unit | Cabang, nomor ruangan, lantai. |
| Periode | Tanggal mulai dan berakhir. |
| Nilai | Total kontrak dan deposit awal. |
| Termin | Progress `lunas/total`, termin berikutnya, dan jatuh tempo. |
| Status | Status kontrak dan processing status. |
| Dokumen | TTD, versi, dan kesiapan PDF final. |
| Aksi | Buka detail dan menu aksi yang diizinkan. |

### 7.4 Mobile card

Setiap card minimal menampilkan:

- Nomor kontrak/draft.
- Customer dan perusahaan.
- Cabang dan unit.
- Periode.
- Status utama.
- Progress termin.
- Tombol `Buka Detail`.

Aksi berisiko tidak ditampilkan langsung pada card; pengguna harus masuk ke detail.

### 7.5 Status presentation

| Status | Label UI | Warna |
| --- | --- | --- |
| `draft` / processing `pending` | Menunggu Termin Pertama | Kuning |
| `active` | Aktif | Hijau |
| `conflict` | Perlu Rekonsiliasi | Merah |
| `expired` | Berakhir | Abu-abu |
| `terminated` | Dihentikan | Merah tua |
| processing `renewed` | Memiliki Penerus | Ungu |

Payment status dan contract status harus ditampilkan sebagai dua informasi berbeda.

### 7.6 Empty dan disabled state

| Kondisi | Tampilan |
| --- | --- |
| Tidak ada data PO | Empty state dan tombol `Buat Invoice PO`. |
| Ada transaksi PO legacy tetapi schema PO belum tersedia | Tabel read-only dengan badge `Legacy`; aksi workflow baru disembunyikan. |
| Schema tersedia tetapi feature flag nonaktif | Data read-only tetap boleh tampil; tampilkan banner `Workflow PO belum diaktifkan`. |
| Feature aktif | Semua aksi sesuai role dan status tersedia. |

Placeholder `Coming Soon` dihapus setelah component list tersedia.

## 8. Detail Kontrak Private Office

### 8.1 Struktur halaman

1. Breadcrumb: Kontrak Pelanggan → Private Office → Nomor kontrak.
2. Header kontrak dan status.
3. Ringkasan customer.
4. Ringkasan unit dan cabang.
5. Periode dan nilai kesepakatan.
6. Timeline termin pembayaran.
7. Rantai dokumen.
8. Alokasi unit.
9. Versi dokumen dan file final.
10. Audit activity.
11. Action bar sesuai role.

### 8.2 Ringkasan kontrak

- Nomor kontrak atau order ID draft.
- Status kontrak.
- Processing status dan alasan conflict bila ada.
- Customer terhubung.
- Nama perusahaan dan penandatangan.
- Cabang, unit, lantai, kapasitas.
- Tanggal kontrak.
- Periode sewa.
- Nilai sewa, diskon, deposit, dan total.
- Fasilitas dan catatan kesepakatan.

Data berasal dari snapshot dokumen, bukan membaca master terkini untuk mengubah histori.

### 8.3 Timeline termin

Setiap termin menampilkan:

- Posisi termin.
- Nominal.
- Jatuh tempo.
- Order ID/invoice.
- Metode pembayaran.
- Status pending/settlement/expired.
- Waktu pembayaran.
- Outcome: applied, duplicate, allocation conflict, chain conflict, atau contract terminated.

Aksi:

- Finance: konfirmasi pembayaran manual yang masih valid.
- Admin: lihat invoice, tanpa tombol settlement.
- Semua role pengelola: lihat histori payment attempt.

### 8.4 Rantai dokumen

Visual minimum:

```text
Kontrak Awal
  └── Addendum I — Renewal
       └── Addendum II — Pindah Unit
            └── Addendum III — Renewal
```

Setiap node menampilkan nomor, tipe, periode, unit, status, dan link detail.

### 8.5 Alokasi unit

- Unit awal dan periodenya.
- Unit lama yang sudah dilepas/dipotong.
- Unit aktif saat ini.
- Unit pada periode renewal mendatang.
- `released_at` jika alokasi dihentikan.

### 8.6 Action bar

| Aksi | Admin | Finance | Superadmin | Syarat |
| --- | --- | --- | --- | --- |
| Buka/preview dokumen | Ya | Ya | Ya | Memiliki akses cabang/role. |
| Buat renewal | Ya | Ya | Ya | Parent sah dan tidak terminated. |
| Pindah unit | Ya | Ya | Ya | Periode berjalan dan unit tujuan valid. |
| Konfirmasi settlement manual | Tidak | Ya | Mengikuti kebijakan Finance | Invoice manual pending. |
| Upload PDF final | Ya | Ya | Ya | Versi sudah ditandatangani. |
| Terminasi kontrak | Ya | Ya | Ya | Alasan wajib dan confirmation dialog. |

## 9. Halaman Addendum — parent page bertab

### 9.1 Perubahan parent page

`management-addendum.blade.php` diubah menjadi shell:

- Header umum `Manajemen Addendum`.
- Tab `Virtual Office` dan `Private Office`.
- Statistik sesuai tab aktif.
- Flash/error messages.
- Slot component list.
- Modal bersama hanya jika benar-benar dipakai kedua layanan.

Markup tabel VO existing diekstrak ke `addendum-vo-list.blade.php` tanpa mengubah perilaku bisnisnya.

### 9.2 Statistik tab PO

- Total addendum PO.
- Renewal.
- Pindah Unit.
- Menunggu settlement.
- Aktif.
- Menunggu tanda tangan/PDF final.
- Conflict.
- Terminated.

### 9.3 Filter tab PO

- Search nomor addendum.
- Search nomor kontrak induk.
- Search customer/perusahaan.
- Jenis: Renewal atau Pindah Unit.
- Status dokumen.
- Status pembayaran.
- Cabang.
- Unit asal/tujuan.
- Periode.
- Hanya conflict.

### 9.4 Kolom desktop

| Kolom | Isi |
| --- | --- |
| Addendum | Nomor addendum atau draft/order ID. |
| Kontrak Induk | Nomor kontrak dan link detail. |
| Jenis | Badge Renewal atau Pindah Unit. |
| Customer | Penandatangan dan perusahaan. |
| Perubahan | Periode lama → baru atau unit lama → baru. |
| Nilai | Nilai addendum; deposit renewal/pindah unit harus `Rp0`. |
| Termin | Progress dan termin berikutnya. |
| Status | Payment status dan document status. |
| Finalisasi | TTD dan PDF final. |
| Aksi | Buka detail, preview, download. |

### 9.5 Mobile card

- Nomor addendum.
- Nomor kontrak induk.
- Badge jenis addendum.
- Customer.
- Ringkasan perubahan.
- Status.
- Progress termin.
- Tombol detail.

## 10. Detail Addendum Private Office

### 10.1 Informasi umum

- Nomor addendum.
- Nomor kontrak induk.
- Parent document sebelumnya.
- Jenis addendum.
- Status pembayaran dan status dokumen.
- Customer dan perusahaan.
- Tanggal addendum.
- Nilai dan skema termin.

### 10.2 Detail Renewal

```text
Periode sebelumnya: 1 Januari 2027 – 31 Maret 2027
Periode baru:        1 April 2027 – 30 Juni 2027
Unit:                306 → 306
Deposit baru:        Rp0
```

### 10.3 Detail Pindah Unit

```text
Unit sebelumnya:     306
Unit baru:            307
Tanggal efektif:      1 Februari 2027
Akhir periode:        tetap mengikuti periode berjalan
Deposit baru:         Rp0
```

### 10.4 Bagian detail

- Perbandingan sebelum/sesudah.
- Timeline termin addendum.
- Snapshot kesepakatan.
- Preview dokumen.
- Versi tanda tangan.
- PDF final dan checksum state.
- QR verification link.
- Audit trail.
- Link kembali ke kontrak induk.

### 10.5 Action bar addendum

- Preview/download draft.
- Konfirmasi settlement manual oleh Finance.
- Upload PDF final setelah tanda tangan.
- Buka kontrak induk.
- Lihat invoice.
- Terminasi sesuai policy.
- Rekonsiliasi conflict melalui proses Finance; tidak menyediakan tombol yang diam-diam mengubah settlement sah.

## 11. View-model/data contract

Controller harus mengirim data yang sudah siap tampil agar Blade tidak menjalankan query per baris.

### 11.1 Contract list item

```php
[
    'id' => 123,
    'number' => 'ORDER-.../SO/...',
    'order_id' => 'ORDER-...',
    'company_name' => 'PT Contoh',
    'signer_name' => 'Nama Customer',
    'location_name' => 'Merr',
    'room_number' => '306',
    'start_date' => '2027-01-01',
    'end_date' => '2027-03-31',
    'total_amount' => 18400000,
    'deposit' => 1000000,
    'installment_paid' => 1,
    'installment_total' => 3,
    'next_due_date' => '2027-02-01',
    'contract_status' => 'active',
    'processing_status' => 'active',
    'document_ready' => false,
    'legacy' => false,
]
```

### 11.2 Addendum list item

```php
[
    'id' => 45,
    'number' => 'ORDER-.../ADD-I/SO/...',
    'contract_id' => 123,
    'contract_number' => 'ORDER-.../SO/...',
    'kind' => 'renewal',
    'company_name' => 'PT Contoh',
    'signer_name' => 'Nama Customer',
    'previous_period' => ['start' => '2027-01-01', 'end' => '2027-03-31'],
    'current_period' => ['start' => '2027-04-01', 'end' => '2027-06-30'],
    'previous_room' => '306',
    'current_room' => '306',
    'total_amount' => 17400000,
    'deposit' => 0,
    'installment_paid' => 1,
    'installment_total' => 3,
    'status' => 'active',
    'processing_status' => 'active',
    'document_ready' => false,
]
```

### 11.3 Query requirements

- Eager load transaction, invoice, user, location, room, contract, parent addendum, dan payment summary.
- Gunakan aggregate/subquery untuk progress termin; jangan query setiap row dari Blade.
- Terapkan location scope sebelum pagination dan statistik.
- Statistik menggunakan filter scope layanan yang sama dengan list.
- PO modern dikenali dari `contracts.type = Private Office` dan snapshot PO.
- Legacy read-only dapat dikenali dari transaksi `room_type = Private Office` yang belum mempunyai snapshot PO.

## 12. Component registry

### 12.1 File existing yang diubah

| File | Perubahan |
| --- | --- |
| `resources/views/layouts/admin/management-contract.blade.php` | Tab aktif dari query parameter, statistik per layanan, integrasi list PO. |
| `resources/views/layouts/admin/components/contract-po-list.blade.php` | Ganti placeholder/tombol dengan filter, table, cards, pagination, dan state PO. |
| `resources/views/layouts/admin/management-addendum.blade.php` | Ubah menjadi parent page bertab dan pindahkan markup VO ke component. |
| `app/Http/Controllers/backend/Admin/ContractController.php` | Menyusun dataset/view-model VO dan PO untuk index kontrak dan addendum; location scope dan statistik. |
| `routes/admin.php` | Tambahkan route detail PO yang spesifik sebelum wildcard addendum. |

### 12.2 File baru yang direncanakan

| File | Fungsi |
| --- | --- |
| `resources/views/layouts/admin/components/addendum-vo-list.blade.php` | Hasil ekstraksi tabel VO existing tanpa perubahan perilaku. |
| `resources/views/layouts/admin/components/addendum-po-list.blade.php` | Daftar/filter/card addendum PO. |
| `resources/views/layouts/admin/private-office-contract-detail.blade.php` | Detail kontrak PO dalam Admin Panel. |
| `resources/views/layouts/admin/private-office-addendum-detail.blade.php` | Detail addendum PO dalam Admin Panel. |
| `resources/views/layouts/admin/components/po-status-badge.blade.php` | Mapping status PO yang konsisten. |
| `resources/views/layouts/admin/components/po-installment-timeline.blade.php` | Timeline termin reusable pada detail kontrak dan addendum. |
| `resources/views/layouts/admin/components/po-document-versions.blade.php` | Daftar versi dokumen dan finalisasi. |
| `resources/views/layouts/admin/components/po-chain.blade.php` | Rantai kontrak/addendum. |
| `tests/Feature/Admin/PrivateOfficeContractFrontendTest.php` | Feature test tab, scope, filter, action visibility, dan detail kontrak. |
| `tests/Feature/Admin/PrivateOfficeAddendumFrontendTest.php` | Feature test tab, jenis addendum, scope, filter, dan detail addendum. |

File component dapat digabung bila setelah implementasi terbukti terlalu kecil, tetapi pemisahan VO dan PO tidak boleh dihilangkan.

## 13. Role dan authorization presentation

| Kemampuan | Admin | Finance | Superadmin |
| --- | --- | --- | --- |
| Lihat kontrak/addendum cabang sendiri | Ya | Ya | Ya |
| Lihat seluruh cabang | Tidak | Ya | Ya |
| Buat invoice PO | Ya, cabang sendiri | Ya | Ya |
| Buat renewal/pindah unit | Ya, cabang sendiri | Ya | Ya |
| Konfirmasi settlement manual | Tidak | Ya | Sesuai policy backend |
| Upload PDF final | Ya, cabang sendiri | Ya | Ya |
| Terminasi | Sesuai policy dan cabang | Ya | Ya |
| Lihat audit internal | Terbatas | Ya | Ya |

Frontend hanya menyembunyikan aksi untuk UX. Backend authorization tetap wajib dan menjadi sumber kebenaran.

## 14. UI state dan pesan

### 14.1 State wajib

- Loading/skeleton untuk perpindahan tab atau aksi async.
- Empty state tanpa data.
- Empty state karena filter.
- Feature disabled.
- Legacy read-only.
- Pending termin pertama.
- Pending termin lanjutan.
- Payment expired.
- Contract/addendum active.
- Allocation conflict.
- Chain conflict.
- Duplicate/late payment.
- Terminated.
- Menunggu tanda tangan.
- Menunggu PDF final.
- PDF final siap.
- Snapshot/file integrity error.

### 14.2 Prinsip pesan

- Jangan menampilkan SQL error, stack trace, path storage, atau exception mentah.
- Error conflict menjelaskan bahwa pembayaran tetap tercatat dan membutuhkan rekonsiliasi Finance.
- Status payment dan status legal document tidak digabung menjadi satu badge ambigu.
- Aksi destruktif memakai confirmation dialog dan alasan wajib.

## 15. Responsive dan accessibility

- Desktop memakai table dengan horizontal scroll terkontrol.
- Mobile memakai card; tidak sekadar table yang dipaksa mengecil.
- Tab dapat diakses keyboard dan memiliki state aktif yang jelas.
- Status tidak hanya dibedakan melalui warna; selalu ada label/icon.
- Dropdown action mempunyai focus state dan dapat ditutup dengan Escape.
- Dialog terminasi mempunyai focus trap dan tombol batal yang jelas.
- Nominal dan tanggal memakai format Indonesia, tetapi value backend tetap kanonikal.
- Tombol aksi minimal mempunyai label aksesibel, bukan icon saja.

## 16. Breakdown implementasi berurutan

Setiap langkah harus dapat diuji terpisah.

1. Tambahkan parsing query `service=vo|po` pada index kontrak dan addendum.
2. Buat query/view-model read-only daftar kontrak PO modern dan legacy dengan location scope.
3. Buat statistik kontrak PO dari scope yang sama.
4. Ganti placeholder `contract-po-list` dengan empty state dan table/card dasar.
5. Tambahkan filter, search, pagination, dan preservation query tab kontrak PO.
6. Tambahkan component status badge PO.
7. Tambahkan action visibility berdasarkan role dan status tanpa mengubah backend mutation.
8. Buat route dan page detail kontrak PO dalam layout Admin Panel.
9. Tambahkan ringkasan snapshot, customer, unit, periode, dan nilai pada detail kontrak.
10. Buat component timeline termin dan tampilkan pada detail kontrak.
11. Buat component rantai kontrak/addendum.
12. Tampilkan alokasi unit dan released allocation.
13. Integrasikan tombol renewal dan pindah unit ke form PO existing.
14. Integrasikan settlement manual Finance dan invoice link.
15. Integrasikan preview, versi, tanda tangan status, dan PDF final.
16. Ekstrak markup VO dari `management-addendum.blade.php` ke `addendum-vo-list` tanpa perubahan perilaku.
17. Tambahkan parent tabs dan statistik dinamis pada halaman Addendum.
18. Buat query/view-model dan statistik addendum PO dengan location scope.
19. Buat `addendum-po-list` dengan filter, desktop table, mobile cards, dan pagination.
20. Buat route dan page detail addendum PO.
21. Implementasikan comparison block untuk renewal.
22. Implementasikan comparison block untuk pindah unit.
23. Reuse timeline termin, document versions, audit, dan chain component pada detail addendum.
24. Tambahkan disabled, legacy, conflict, loading, dan error states pada kedua halaman.
25. Tambahkan confirmation dialog terminasi yang menggantikan browser `prompt()` pada PO.
26. Tambahkan feature tests kontrak PO.
27. Tambahkan feature tests addendum PO.
28. Jalankan regression test VO untuk memastikan ekstraksi component tidak mengubah perilaku existing.
29. Jalankan browser QA desktop/mobile untuk Admin, Finance, dan Superadmin.
30. Dokumentasikan bukti QA dan checklist aktivasi feature flag.

## 17. Langkah berisiko tinggi atau kurang jelas

| Langkah | Risiko | Alasan dan mitigasi |
| --- | --- | --- |
| Query legacy + modern PO | **Tinggi** | Data PO lama mungkin tidak mempunyai snapshot/relasi lengkap. Gunakan adapter read-only dan badge Legacy; jangan membuat asumsi aktivasi atau alokasi. |
| Ekstraksi halaman Addendum VO | **Tinggi** | File existing memuat tabel, mobile cards, modal, dan JavaScript dalam satu page. Ekstrak secara mekanis dan jalankan snapshot/regression test VO. |
| Action settlement Finance | **Tinggi** | Salah visibility atau endpoint dapat mengaktifkan pembayaran online secara manual. Backend tetap memblokir; UI hanya menampilkan tombol untuk invoice manual. |
| Chain/addendum view-model | **Sedang** | Parent Contract dan parent Addendum mempunyai tipe berbeda. Bentuk DTO/view-model eksplisit agar Blade tidak menebak tipe. |
| Statistik tab | **Sedang** | Statistik dapat berbeda dari list jika scope/filter tidak sama. Reuse base query dan location scope. |
| Detail dokumen final | **Sedang** | Snapshot dienkripsi dan file privat. Seluruh akses melalui controller terotorisasi; jangan expose storage path. |
| Route detail addendum | **Sedang** | Berpotensi tertangkap wildcard route existing. Daftarkan route spesifik sebelum `/{addendum}`. |
| Feature disabled/read-only | **Rendah** | UI perlu tetap berguna tanpa memberi aksi yang akan 503. Tampilkan data legacy/read-only dan banner status. |

## 18. Acceptance criteria — Kontrak PO

- [ ] Tab Private Office tidak lagi menampilkan `Coming Soon`.
- [ ] Tab aktif bertahan setelah filter, pagination, detail, dan kembali.
- [ ] Finance/Superadmin melihat seluruh cabang; Admin hanya cabangnya.
- [ ] Kontrak PO modern dan legacy tidak tercampur dengan VO.
- [ ] Empty state membedakan tidak ada data dengan feature disabled.
- [ ] Tabel desktop dan mobile cards menampilkan data inti yang sama.
- [ ] Progress termin sesuai data backend.
- [ ] Settlement manual hanya terlihat dan dapat dijalankan Finance.
- [ ] Renewal dan Pindah Unit hanya tersedia pada status yang diizinkan.
- [ ] Detail kontrak menampilkan snapshot, timeline termin, chain, allocation, versions, dan audit.
- [ ] Tidak ada N+1 query dari Blade.
- [ ] Tidak ada storage path, API key, signature callback, atau exception mentah pada client.

## 19. Acceptance criteria — Addendum PO

- [ ] Halaman Addendum memiliki tab VO dan PO berbasis component.
- [ ] Perilaku tab VO tidak berubah setelah ekstraksi component.
- [ ] Statistik berubah mengikuti tab aktif.
- [ ] Addendum PO memisahkan Renewal dan Pindah Unit.
- [ ] Renewal menampilkan perubahan periode dan deposit `Rp0`.
- [ ] Pindah Unit menampilkan unit lama, unit baru, dan tanggal efektif.
- [ ] Kontrak induk dan parent document dapat dibuka dari detail addendum.
- [ ] Progress termin dan status settlement ditampilkan terpisah dari status dokumen.
- [ ] Preview/download hanya melalui route terotorisasi.
- [ ] Detail addendum menampilkan versions, final PDF readiness, QR verification, dan audit.
- [ ] Conflict tidak dapat diselesaikan melalui perubahan status UI sederhana; diarahkan ke Finance/reconciliation.
- [ ] Desktop dan mobile lulus QA.

## 20. Test matrix

### 20.1 Feature test

- Finance membuka tab PO kontrak.
- Admin hanya melihat kontrak cabangnya.
- Customer tidak dapat membuka halaman admin.
- Filter status/cabang/unit mempertahankan `service=po`.
- Pagination mempertahankan seluruh filter.
- Legacy contract tampil read-only.
- Modern pending contract menampilkan termin pertama pending.
- Active contract menampilkan allocation.
- Conflict contract menampilkan warning tanpa tombol aktivasi paksa.
- Finance melihat confirm manual; Admin tidak.
- Halaman addendum memisahkan VO/PO.
- Renewal dan transfer mempunyai badge/comparison berbeda.
- Nested addendum yang bukan milik contract menghasilkan 404/403.
- File final tidak dapat diakses tanpa authorization.

### 20.2 Browser/manual QA

- Chrome desktop 1920×1080.
- Laptop 1366×768.
- Mobile width 390 px.
- Keyboard-only navigation untuk tab, filter, dropdown, dan dialog.
- Back/forward browser mempertahankan tab dan filter.
- Empty, loading, error, disabled, conflict, dan success state.
- Finance, Admin cabang, Superadmin.

### 20.3 Regression

- Tab VO kontrak tetap berfungsi.
- Halaman Addendum VO tetap mempunyai filter, download, E-Materai, dan terminasi yang sama.
- Invoice VO tidak diarahkan ke controller PO.
- Route wildcard Addendum VO tidak menangkap route detail PO.

## 21. Definition of done

Frontend Kontrak dan Addendum PO dinyatakan selesai apabila:

1. Seluruh acceptance criteria bagian 18 dan 19 terpenuhi.
2. Feature tests dan regression VO lulus.
3. Browser QA tiga viewport dan tiga role selesai.
4. Tidak ada query N+1 yang terdeteksi pada list/detail.
5. Tidak ada aksi yang hanya dilindungi oleh hiding frontend; backend tetap mengembalikan 403 pada role salah.
6. Legacy PO dapat dilihat tanpa memaksa migrasi data otomatis.
7. Workflow penuh hanya aktif setelah schema check dan feature flag siap.
8. Bukti QA dan langkah aktivasi dicatat pada release checklist.

## 22. Output akhir yang diharapkan

- Halaman Kontrak Pelanggan mempunyai tab PO yang benar-benar operasional.
- Halaman Addendum mempunyai tab PO dengan konsep component yang sama.
- Admin/Finance tidak perlu berpindah ke UI teknis yang terlihat seperti aplikasi terpisah.
- Route/service PO existing tetap menjadi backend workflow yang teruji.
- Kontrak awal, renewal, dan pindah unit membentuk satu pengalaman administrasi yang konsisten.
