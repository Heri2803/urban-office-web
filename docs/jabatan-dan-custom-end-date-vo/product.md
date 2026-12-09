# Product Specification: Sinkronisasi Jabatan Penanggung Jawab & Custom Tanggal Berakhir Virtual Office

**Tanggal:** 2026-11-23  
**Status:** Disetujui pada 23 November 2026 (*Spec Before Code* — Fase 1)  
**Cakupan:** Input/Update Jabatan Penanggung Jawab (VO & PO), Tanda Tangan PDF Dinamis, *Custom Tanggal Berakhir* Virtual Office pada Invoice Manual (Kontrak Baru & Perpanjangan), serta Perbaikan Guard Duplikat PT Invoice Manual

---

## 1. Ringkasan Eksekutif & Problem Statement

Saat ini terdapat dua celah konsistensi pada pengelolaan kontrak Virtual Office (VO) dan Private Office (PO):

1. **Jabatan Penanggung Jawab (`representative_position`) belum konsisten end-to-end:**
   - Pada PDF kontrak Virtual Office (`virtual-office-pdf.blade.php`), jabatan sudah muncul di klausul pembuka Pihak Kedua, **tetapi bagian tanda tangan Pihak Kedua masih statis `Direktur / Pengguna Jasa`**. Hal serupa terjadi pada PDF Addendum Virtual Office (`virtual-office-addendum-pdf.blade.php`) yang masih statis `Penyewa Urban` / `Penyewa`.
   - Pada Booking Form Customer (`/dashboard/bookingform`), field *Jabatan Perwakilan* baru muncul untuk Private Office (dan me-hardcode default `'Penyewa'` jika kosong), sedangkan untuk Virtual Office belum tersedia.
   - Belum ada jalur untuk **memperbarui (`update`) jabatan penanggung jawab** pada invoice `pending` maupun kontrak VO/PO yang sudah terlanjur dibuat (misalnya lewat modal *Edit Legalitas* atau detail invoice/kontrak).
2. **Opsi *Custom Tanggal Berakhir* (`custom_end_date`) baru tersedia untuk Private Office:**
   - Pada Modal Invoice Manual Admin/Finance, opsi memilih tanggal berakhir khusus (*Custom Tanggal Berakhir* dengan perhitungan akumulasi `Z hari`, `X bulan`, `X bulan Y hari`) baru aktif untuk kontrak awal Private Office, belum tersedia untuk Virtual Office (baik kontrak baru maupun perpanjangan).

---

## 2. Persona Pengguna & Hak Akses

| Persona | Hak Akses & Kebutuhan |
|---|---|
| **Customer / Guest (`customer`)** | Dapat mengisi *Jabatan Penanggung Jawab (Opsional)* di Booking Form (`/dashboard/bookingform`) saat memesan Virtual Office maupun Private Office. Melihat jabatan yang sesuai pada PDF pratinjau maupun kontrak resmi. *(Custom Tanggal Berakhir tidak dibuka di form online customer).* |
| **Admin Cabang (`admin`)** | Dapat mengisi *Jabatan Penanggung Jawab* dan memilih *Custom Tanggal Berakhir* pada Modal Invoice Manual VO (kontrak baru & perpanjangan) khusus di cabangnya (`ScopesByLocation`). Dapat mengedit jabatan pada invoice `pending` / kontrak VO & PO di cabangnya. |
| **Finance (`finance`)** | Dapat mengisi & memperbarui jabatan serta membuat invoice manual VO dengan *Custom Tanggal Berakhir* lintas cabang (`canBypassLocation()`). Meninjau perubahan revisi pratinjau jika jabatan pada invoice `pending` berubah sebelum settlement. |
| **Superadmin (`superadmin`)** | Memiliki akses monitoring & pengelolaan lintas cabang sesuai kebijakan panel masing-masing. |

---

## 3. Alur & Aturan Bisnis

### Bagian A — Sinkronisasi Jabatan Penanggung Jawab (`representative_position`)

1. **Booking Form Online Customer (`/dashboard/bookingform`):**
   - Field opsional **Jabatan Penanggung Jawab** (maks. 100 karakter) ditampilkan untuk layanan **Virtual Office** dan **Private Office**.
   - Jika dikosongkan oleh customer, nilai disimpan sebagai `null` (bukan dipaksa string `'Penyewa'`), agar *fallback* legal template PDF bekerja konsisten per jenis badan usaha.
   - Data tetap tersimpan/pulih pada alur *Guest Checkout → Login Google/Email → `resume_checkout=1`*.
2. **Invoice Manual Admin/Finance:**
   - Field opsional `representative_position` (maks. 100 karakter) pada Modal Invoice Manual disimpan untuk **Virtual Office** maupun **Private Office** (baik kontrak baru maupun perpanjangan).
3. **Update Jabatan pada Data yang Sudah Ada:**
   - **Invoice Manual `pending` (VO & PO):** Admin Cabang (terkunci cabang) dan Finance (lintas cabang) dapat memperbarui `representative_position` dari detail invoice sebelum `settlement`.
     - Jika invoice sedang memiliki **Pratinjau Kontrak** yang sudah disetujui (`approved`), perubahan jabatan otomatis mengubah *fingerprint* dokumen sehingga status pratinjau menjadi kadaluwarsa (*stale*) dan wajib diajukan/disetujui ulang oleh Finance (menjaga integritas dokumen yang dilihat customer).
   - **Kontrak VO (`Management Kontrak → Edit Legalitas & Terbitkan`):** Modal edit legalitas VO menyertakan field `Jabatan Penanggung Jawab`; saat disimpan, PDF kontrak VO di-regenerate agar pembuka & blok tanda tangan ikut terbarui.
   - **Kontrak / Addendum PO (`PrivateOfficeLeaseController`):** Admin Cabang / Finance dapat memperbarui `representative_position` pada data pihak (`po_snapshot['party']['representative_position']`), dan jika PDF sudah pernah di-generate / butuh pembaruan, cache versi PDF diperbarui sesuai aturan dokumen berversi PO.
4. **Tampilan Konsisten pada Section Tanda Tangan & Para Pihak PDF:**
   - **VO PDF (`virtual-office-pdf.blade.php`):**
     - Jika `representative_position` terisi → tampil di klausul pembuka Pihak Kedua **dan** tepat di bawah garis tanda tangan Pihak Kedua.
     - Jika kosong → klausul pembuka memakai sebutan default jenis badan usaha, dan bagian tanda tangan memakai fallback `Direktur / Pengguna Jasa`.
   - **VO Addendum PDF (`virtual-office-addendum-pdf.blade.php`):**
     - Jika `representative_position` terisi → tampil di tabel Pihak Kedua **dan** di bawah garis tanda tangan Pihak Kedua.
     - Jika kosong → fallback tetap `Penyewa Urban` (tabel para pihak) dan `Penyewa` (blok tanda tangan).
   - **PO & Addendum PO PDF (`pdf-layout.blade.php`, `contract-pdf.blade.php`, `addendum-pdf.blade.php`):**
     - Jika `representative_position` terisi → tampil di komparisi Pihak Kedua dan blok tanda tangan.
     - Jika kosong → fallback blok tanda tangan tetap `Direktur / Penyewa`.

---

### Bagian B — *Custom Tanggal Berakhir* Virtual Office (Invoice Manual)

1. **Cakupan Fitur:**
   - Berlaku khusus di **Modal Invoice Manual Admin/Finance** untuk layanan **Virtual Office** pada format **Bulanan** maupun **Tahunan**.
   - Berlaku baik untuk **Kontrak Baru (Pertama Kali)** maupun **Kontrak Perpanjangan (`is_renewal = true`)**.
2. **Aturan Validasi & Perhitungan Periode (Menyamakan Konsep PO):**
   - Radio pilihan mode periode: **Durasi Standar** vs **Custom Tanggal Berakhir**.
   - Tanggal mulai dihitung dari **Tanggal Mulai Kontrak** (`contract_date`, fallback `booking_date`).
   - `custom_end_date` wajib `>=` tanggal mulai dan maksimal **60 bulan (5 tahun)** dari tanggal mulai (menggunakan kembali `LeasePeriodService`).
   - Mendukung durasi `< 1 bulan` (`Z hari`), bulan penuh (`X bulan`), dan campuran (`X bulan Y hari`) secara inklusif.
   - Teks ringkasan akumulasi durasi (`Z hari`, `X bulan`, `X bulan Y hari`) langsung tampil real-time di modal saat tanggal dipilih.
   - Nilai **Total Sewa (Rp)** tetap diisi/diedit manual oleh admin/finance (sama seperti konsep PO).
3. **Konsistensi End-to-End (Pending → Pratinjau → Settlement → Kontrak Resmi → Bonus):**
   - Tanggal akhir custom disimpan pada transaksi dan kontrak/draft VO sehingga:
     - **PDF Pratinjau Kontrak Pending (VO):** Menampilkan `start_date – end_date` serta teks durasi akumulasi yang tepat di Pasal 2.1 dan masuk ke *fingerprint* persetujuan pratinjau.
     - **Settlement (`CreateContractOnSettlement` / `approveSettlement`):** Kontrak VO yang terbit mempertahankan `end_date` custom (tidak tertimpa perhitungan ulang standar `bulan`/`tahun`), dan PDF resmi menampilkan durasi akumulasi yang identik dengan pratinjau.
     - **Bonus Meeting VO (`TransactionObserver::giveBonusForVirtualOffice`):** Untuk kontrak VO baru (non-renewal) yang menggunakan rule `monthly` dan memakai `custom_end_date`, jumlah bulan hak bonus dihitung dari jumlah bulan efektif periode (`max(1, months)` dari `LeasePeriodService`).

---

## 4. Batasan Ruang Lingkup

### In-Scope (Dikerjakan pada Rilis Ini)
- Penambahan field opsional `Jabatan Penanggung Jawab` pada Booking Form customer (VO & PO) dan perbaikan `BookingForm` agar tidak memaksa nilai `'Penyewa'` saat kosong.
- Fitur *update* `representative_position` untuk invoice manual `pending` (VO/PO) serta pada modal *Edit Legalitas* kontrak VO & update data pihak kontrak PO, lengkap dengan invalidasi pratinjau (`stale`) bila invoice pending sudah punya approval pratinjau.
- Sinkronisasi tampilan `representative_position` di blok tanda tangan & para pihak pada PDF VO, Addendum VO, serta jalur PO.
- Dukungan **Custom Tanggal Berakhir** pada Modal Invoice Manual VO (Kontrak Baru & Perpanjangan), penyimpanan tanggal akhir custom, penyajian durasi akumulasi (`X bulan Y hari` / `Z hari`) di PDF draf & resmi VO, serta penyesuaian durasi bonus bulanan VO.
- Perbaikan **Guard Deteksi Duplikat PT Invoice Manual VO** agar peringatan duplikat tidak tertahan oleh *stale state* di modal setelah nama PT diubah, mengecualikan transaksi renewal/batal/expired, serta tidak memblokir nama PT yang berbeda meskipun menggunakan NIK yang sama.
- Feature test PHPUnit mencakup otorisasi multi-cabang (`403`), validasi tanggal custom VO (kontrak baru & renewal), fingerprint pratinjau, hasil render teks PDF, update jabatan, dan regresi deteksi duplikat PT.

### Out-of-Scope (Ditunda)
- Penambahan opsi *Custom Tanggal Berakhir* di Booking Form Customer online (`/dashboard/bookingform`) — customer online tetap memakai paket durasi standar.
- Penambahan opsi *Custom Tanggal Berakhir* pada layanan selain VO & PO (Meeting Room, Coworking Space, Sharing Room, Event Space).
- Kalkulasi harga prorata otomatis berbasis hari dari tarif master (harga invoice manual tetap ditentukan/diedit oleh Admin/Finance seperti konsep PO).
- Mengubah teks jabatan pada PDF final yang sudah terlanjur dibubuhi E-Materai eksternal (perubahan data setelah e-materai eksternal tetap tunduk pada kebijakan `ematerai_pdf_needs_refresh` / unggah ulang).
