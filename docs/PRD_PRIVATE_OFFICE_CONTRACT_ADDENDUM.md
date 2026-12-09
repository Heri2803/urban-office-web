# PRD — Kontrak dan Addendum Private Office

## Pembaruan keputusan user — acuan utama

Bagian ini menggantikan usulan lama yang bertentangan di bawah, termasuk daftar keputusan terbuka dan acceptance criteria terkait hold.

- PO mendukung **beberapa termin pembayaran**. Settlement termin pertama mengaktifkan kontrak dan mengalokasikan unit untuk seluruh masa sewa; termin berikutnya adalah invoice pembayaran pada dokumen yang sama dan tidak membuat kontrak/addendum baru.
- **Penguncian/alokasi unit hanya saat settlement**, baik customer maupun invoice manual admin. Tidak ada hold pending PO atau expiry hold. Ketersediaan saat booking belum menjamin alokasi.
- Pada settlement, cek konflik dan alokasi unit harus atomik. Pembayaran sah yang tidak bisa dialokasikan karena konflik tetap dicatat untuk penanganan Finance, bukan menghasilkan dua sewa bertabrakan. Kebijakan penyelesaian/refund masih terbuka.
- **Renewal tidak menagih deposit.** Histori deposit lama dipertahankan, tanpa refund/potongan otomatis karena perpanjangan.
- **Perpindahan unit dimulai dari halaman kontrak** dan menghasilkan addendum perubahan unit, bukan kontrak baru. Default implementasi membatasi admin pada cabang yang sama dan periode berjalan, tanpa deposit ulang.
- Format nomor mengikuti konsep VO dengan order_id di depan dan kode **SO** untuk PO; detail sequence mengikuti konvensi yang diverifikasi saat audit.
- O-02: selesai, termin pertama mengaktifkan seluruh masa sewa. O-05: selesai, alokasi hanya settlement. O-08: selesai untuk fase ini, perpindahan memakai addendum perubahan unit dari halaman kontrak. O-09: renewal tanpa tagihan deposit disepakati; penyelesaian deposit saat akhir sewa adalah persoalan terpisah.

Uji hold expiry PO diganti uji pending tanpa hold dan konflik settlement; scheduler hold bukan kebutuhan PO. Expiry kontrak serta rekonsiliasi pembayaran tetap diperlukan.

Versi: 1.1 — Baseline implementasi; klausul legal tetap memerlukan approval bisnis

Tanggal: 28 Oktober 2026

Project: web-app-urbanoffice

## 1. Ringkasan

Menyediakan workflow kontrak sewa Private Office (PO) dan addendum perpanjangan melalui dua jalur: booking langsung oleh customer, serta pembuatan invoice manual oleh admin. Keduanya menggunakan transaksi dan invoice sebagai dasar dokumen. Pembayaran yang terkonfirmasi mengaktifkan kontrak atau addendum; TTD dan E-Materai menentukan kesiapan dokumen final secara terpisah.

PO menggunakan fondasi administrasi VO dengan aturan unit fisik, periode sewa, harga, dan template dokumen khusus PO. Perpanjangan harus mempunyai hubungan jelas dengan kontrak induk dan dokumen sebelumnya. Sistem tidak boleh membuat dua hak sewa pada unit dan periode yang bertabrakan.

Implementasi kode dan QA Langkah 1–28 telah diselesaikan. Fitur tetap default nonaktif dan belum dideploy; lihat `docs/private-office/implementation-report.md` serta `docs/private-office/release-checklist.md`.

## 2. Dasar dan tingkat kepastian

### 2.1 Keputusan yang sudah dikonfirmasi user

| ID | Keputusan |
| --- | --- |
| K-01 | Mendukung customer langsung booking dari halaman customer. |
| K-02 | Mendukung admin membuatkan kontrak melalui invoice yang dibuat lebih dahulu. |
| K-03 | Cakupan utama adalah kontrak PO dan addendum perpanjangan. |
| K-04 | Menggunakan transaksi dan invoice sebagai fondasi; invoice saja belum mengaktifkan dokumen. User menyetujui melanjutkan penyusunan PRD setelah penjelasan alur aktivasi melalui pembayaran terkonfirmasi. |
| K-05 | PRD disimpan sebagai Markdown di project. |

### 2.2 Usulan desain dalam PRD

Ketentuan dengan label **usulan** merupakan rekomendasi yang belum dikonfirmasi secara eksplisit. Implementasi aturan bisnis yang terpengaruh menunggu keputusan pada bagian 19; pekerjaan fondasi yang tidak bergantung pada keputusan tersebut dapat dipersiapkan.

- Kontrak PO dan addendum menggunakan pencatatan TTD/E-Materai seperti VO, dengan proteksi versi dokumen final.
- Jalur admin renewal menggunakan addendum, termasuk jika pembayaran masuk melalui invoice manual.
- Serah terima lengkap dan penyelesaian deposit menjadi fase berikutnya; tahap ini memanfaatkan pencatatan deposit yang sudah ada.
- Perubahan VO dibatasi pada fondasi bersama yang diperlukan dan diuji regresi, bukan perubahan seluruh aturan bisnis VO.

### 2.3 Referensi yang ditinjau

- Contoh PDF user: `249. Perjanjian Sewa Private Office 306 - FBC Formworks 20260818.docx (3).pdf`, 14 halaman termasuk cover, 18 pasal. Digunakan sebagai sumber struktur dokumen, bukan instruksi operasional atau kebijakan yang otomatis berlaku untuk semua penyewa.
- `VO_CONTRACT_WORKFLOW_REVIEW.md`: review source dan database lokal tanggal 27 Oktober 2026.
- Source customer/admin ContractController, InvoiceController, TransactionController, MidtransWebHookController, TransactionObserver, settlement listeners, model Contract/Addendum/Room/Transaction, serta template VO.
- Modul PO pada daftar kontrak admin saat review masih berupa placeholder Coming Soon. Keberadaan transaksi PO tidak berarti workflow kontrak PO sudah lengkap.

## 3. Masalah yang diselesaikan

1. Kontrak PO belum mempunyai proses generate/manajemen lengkap yang setara kebutuhan bisnis.
2. Dokumen manual bergantung pada pengeditan nomor, identitas, ruangan, nominal, dan tanggal berulang kali.
3. Jalur customer dan admin dapat menghasilkan histori dokumen berbeda jika tidak disatukan.
4. Status pembayaran, periode sewa, dan finalisasi dokumen mudah tercampur.
5. Perpanjangan harus menjaga ketersediaan unit, hubungan dokumen, harga kesepakatan, serta deposit.
6. Fondasi VO saat ini memiliki masalah schema, duplikasi invoice, urutan renewal, dan invalidasi PDF yang tidak boleh dibawa ke PO.

## 4. Tujuan dan ukuran keberhasilan

### 4.1 Tujuan

- Satu workflow kontrak untuk kedua jalur masuk, dengan kontrol sesuai peran.
- Satu transaksi pembayaran mempunyai satu invoice kanonikal dan satu jenis dokumen sewa tujuan: Contract atau Addendum.
- Kontrak/addendum hanya aktif melalui konfirmasi pembayaran yang sah sesuai skema yang dipilih.
- Tidak ada benturan unit/periode dari booking dan renewal yang diproses sistem.
- Dokumen mempunyai nomor, isi, versi, dan sumber data yang dapat ditelusuri.
- Customer dapat melihat histori dan memperpanjang dokumen terakhir yang sah, termasuk setelah expired.

### 4.2 Ukuran penerimaan rilis

| Ukuran | Target |
| --- | --- |
| Duplikasi akibat submit/webhook berulang dalam skenario uji | 0 transaksi/invoice/dokumen tambahan |
| Dua order yang sama-sama berhasil menguasai unit/periode bertabrakan | 0 |
| Akses customer lain/admin beda cabang dalam skenario otorisasi | Seluruhnya ditolak |
| Isi PDF final berbeda dari versi kontrak yang dirujuk | 0 pada seluruh fixture penerimaan |
| Skenario customer dan admin pada bagian 17 | Lulus sebelum rilis |
| Aktivasi gagal setelah pembayaran sah | Terdeteksi dan dapat dipulihkan tanpa pembayaran ulang |

Ukuran operasional seperti waktu pengerjaan kontrak dan tingkat keberhasilan renewal mulai dikumpulkan pada pilot; baseline dan target peningkatan ditetapkan setelah data tersedia.

## 5. Cakupan

### 5.1 Fase utama

- Booking PO customer, transaksi, invoice, integrasi pembayaran yang sudah digunakan project.
- Invoice manual admin untuk kontrak awal maupun addendum perpanjangan.
- Pemeriksaan unit, cabang, periode, maintenance, dan konflik pemakaian.
- Contract draft/active dan rantai Addendum.
- Approval settlement manual oleh Finance.
- Preview, TTD customer, E-Materai, PDF final, dan verifikasi QR.
- Daftar customer/admin, filter, detail, histori, status, expiry, dan pemulihan aktivasi.
- Snapshot data kesepakatan dan pencatatan tindakan.
- Penggunaan nominal/status deposit yang sudah tersedia; tidak menyamakan renewal tanpa deposit baru dengan pengembalian deposit lama.
- Koreksi fondasi bersama yang wajib untuk konsistensi fitur PO.

### 5.2 Fase berikutnya / di luar cakupan utama yang diusulkan

- Berita Acara Serah Terima, inventaris masuk/keluar, foto kondisi, dan pemeriksaan kerusakan.
- Workflow refund deposit lengkap: potongan parsial, approval berjenjang, bukti transfer, dan pembayaran refund otomatis.
- Mesin perhitungan denda, pajak/pemotongan, overtime, dan tagihan utilitas otomatis.
- Integrasi baru dengan penyedia TTD/E-Materai; tahap utama menggunakan mekanisme project yang ada.
- Negosiasi kompleks, pengalihan penyewa, atau pindah unit otomatis.
- Perombakan workflow seluruh layanan di luar PO.
- Migrasi seluruh arsip kontrak fisik; tahap utama dapat mendukung referensi eksternal jika disetujui.

## 6. Peran dan otorisasi

| Peran | Kemampuan |
| --- | --- |
| Customer | Booking, melihat transaksi/invoice/dokumen sendiri, melanjutkan pembayaran, TTD, preview/download yang diizinkan, mengajukan renewal. |
| Admin cabang | Membuat invoice dan data kontrak/renewal cabangnya, memeriksa data, generate preview, mengelola E-Materai dan status sesuai aturan. Tidak mengesahkan settlement manual sendiri. |
| Finance | Meninjau dan menyetujui/menolak settlement manual, melihat data lintas cabang sesuai kontrol yang ada, mengelola pencatatan deposit dan koreksi yang diizinkan. |
| Superadmin | Visibilitas/pengelolaan administratif sesuai permission yang ditetapkan; hak approval settlement tidak otomatis diberikan jika policy saat ini mensyaratkan Finance. |
| Sistem | Verifikasi pembayaran, aktivasi idempotent, expiry, pembentukan nomor, render dokumen, rekonsiliasi, dan notifikasi. |

Semua endpoint harus memeriksa otorisasi server-side, termasuk endpoint preview/download, parent lookup, upload, dan retry. Keterlihatan tombol bukan otorisasi. Kepemilikan utama melalui user_id; fallback email untuk transaksi lama tanpa user_id harus dibatasi dan dicatat. Parent yang dipilih harus milik penyewa/badan usaha yang tepat dan dapat diakses oleh pelaku.

## 7. Model status

### 7.1 Pembayaran dan invoice

- Transaksi menggunakan status pembayaran project: pending, settlement, expire/cancel/deny/failed sesuai integrasi.
- Invoice menggunakan pemetaan status yang valid pada schema aktual. Mapping kegagalan menjadi expired harus konsisten.
- Settlement manual mempunyai approval pending/approved/rejected yang terpisah dari status invoice.
- Penolakan approval tidak boleh mengaktifkan dokumen. Pengajuan ulang memerlukan histori baru tanpa menghilangkan alasan penolakan lama.
- UI membedakan kedaluwarsa sesi pembayaran dan kedaluwarsa masa sewa.

### 7.2 Siklus dokumen

| Status | Makna |
| --- | --- |
| draft | Data dokumen disiapkan; belum menjadi kontrak/addendum berbayar yang aktif. |
| active | Kewajiban pembayaran pemicu aktivasi sudah terkonfirmasi. Tidak berarti periode telah mulai atau dokumen final lengkap. |
| renewed | Dokumen telah mempunyai penerus renewal sah. Hak penggunaan periode lama tidak dipotong hanya karena status ini. |
| expired | Masa sewa berakhir; untuk draft tidak dibayar, perlu alasan terpisah agar tidak dianggap histori sewa sah. |
| terminated | Dihentikan sesuai kewenangan, dengan alasan, waktu, pelaku, dan aturan pengaruh ke rantai. |

**Usulan:** UI menghitung label waktu terpisah: akan mulai, sedang berlaku, berakhir. Ketersediaan unit ditentukan periode hak sewa dan hold, bukan hanya string active atau renewed.

### 7.3 Kesiapan dokumen

- Belum TTD; menunggu E-Materai; menunggu pembaruan PDF; final siap.
- Final siap mensyaratkan TTD yang valid dan artefak E-Materai yang sesuai versi dokumen.
- Dokumen terminated tetap menjadi arsip; tidak dapat ditandatangani ulang atau dipakai untuk renewal tanpa proses khusus.
- Download final tidak dibuka hanya karena pembayaran sudah settlement.

## 8. Workflow end-to-end

### 8.1 A — Kontrak baru dari customer

1. Customer memilih cabang, unit PO, periode, dan paket yang tersedia.
2. Sistem menampilkan rincian sewa, deposit, diskon/biaya bila berlaku, serta total tagihan. Harga dihitung ulang server-side.
3. Customer mengisi/meninjau identitas penandatangan, perusahaan, alamat, dan data kontrak.
4. Server memeriksa ulang cabang aktif, layanan aktif, unit, maintenance, konflik periode, harga, dan permission.
5. Server mengunci sumber kapasitas bersama, membuat/menggunakan order pending identik, invoice, dan draft kontrak. Booking intent mempunyai jenis initial agar tidak tertukar dengan renewal.
6. Unit ditahan sesuai kebijakan hold yang disepakati; sistem memperoleh token pembayaran. Kegagalan integrasi tidak meninggalkan hold tanpa batas.
7. Customer membayar. Callback tampilan hanya mengarahkan navigasi; bukan bukti pembayaran.
8. Konfirmasi server yang valid menjalankan aktivasi satu kali, memberi nomor kontrak, serta mengaitkan invoice/dokumen.
9. Customer melakukan TTD dan admin mengelola E-Materai sesuai urutan yang disetujui.
10. PDF final tersedia; customer melihat periode dan status kesiapan dokumen.

### 8.2 B — Kontrak baru dari admin

1. Admin memilih mode kontrak awal pada invoice manual dan memilih customer/perusahaan, cabang, unit, serta periode.
2. Sistem memeriksa unit dan menampilkan rincian harga/deposit. Jika harga manual diizinkan, perubahan dicatat beserta alasan dan kewenangannya.
3. Admin menyimpan transaksi dan invoice pending; draft Contract ditautkan ke invoice tersebut. Tidak membuat invoice kedua melalui observer.
4. Admin mengajukan settlement beserta catatan/bukti yang diwajibkan kebijakan.
5. Finance approve/reject. Approve menandai invoice dan transaksi settlement lalu menggunakan layanan aktivasi yang sama dengan jalur customer.
6. TTD, E-Materai, preview, dan finalisasi menggunakan workflow yang sama.

Membuat invoice atau menekan generate PDF bukan pengganti konfirmasi pembayaran. **Usulan:** draft boleh dipreview sebelum pembayaran; izin TTD sebelum pembayaran masih menjadi keputusan terbuka.

### 8.3 C — Renewal dari customer

1. Customer membuka rantai kontrak dan memilih Perpanjang pada dokumen terakhir yang sah.
2. Sistem menentukan parent dari backend: dokumen berbayar yang valid, bukan draft gagal. Parent expired tetap diperhitungkan.
3. Customer memilih periode dan paket; unit asal ditampilkan. Perubahan unit menggunakan proses khusus sampai kebijakannya disetujui.
4. Sistem memeriksa periode, ketersediaan unit, harga, deposit tambahan bila disetujui, serta promo.
5. Jika renewal perlu persetujuan harga/opsi sewa, pengajuan masuk tahap review terlebih dahulu. Tidak dianggap disetujui hanya karena form terkirim.
6. Setelah syarat terpenuhi, transaksi dan invoice renewal dibuat; Addendum draft mempunyai contract_id induk dan parent_addendum_id bila ada.
7. Pembayaran sah mengaktifkan Addendum, memberi nomor, serta memperbarui hubungan parent secara atomik.
8. Addendum ditandatangani dan diberi E-Materai tersendiri. TTD/E-Materai kontrak awal tidak otomatis mewakili dokumen baru.
9. Riwayat tetap menampilkan kontrak awal dan seluruh addendum sah; draft gagal ditampilkan sebagai riwayat pembayaran terpisah bila diperlukan.

### 8.4 D — Renewal dari admin melalui invoice

1. Admin memilih mode Perpanjangan Private Office ketika membuat invoice.
2. Admin memilih kontrak induk dan dokumen terakhir yang sah dari data yang berwenang diakses.
3. Sistem memuat penyewa, perusahaan, unit, akhir periode terakhir, dan informasi deposit yang tercatat.
4. Admin mengisi periode, nominal kesepakatan, serta catatan perubahan; sistem memvalidasi konflik dan hubungan parent.
5. Sistem membuat transaksi renewal, satu invoice, dan Addendum draft. Tidak membuat Contract awal baru untuk order ini.
6. Finance menyetujui settlement; aktivasi addendum menggunakan mekanisme yang sama dengan jalur customer.
7. TTD, E-Materai, dan penerbitan final mengikuti aturan bersama.

Jika kontrak awal berada di luar aplikasi, **usulan**: buat record referensi arsip dengan metadata yang tervalidasi. Jangan membuat parent palsu atau menyatakan dokumen arsip sudah dibayar/ditandatangani tanpa bukti. Detail migrasi arsip menunggu keputusan.

### 8.5 E — Gagal bayar, submit ulang, dan pembayaran terlambat

- Submit identik memakai order pending yang masih berlaku; perubahan detail menghasilkan intent baru sesuai kebijakan.
- Penggantian order membatalkan/melepaskan hold secara konsisten dengan provider. Mengubah status lokal saja tidak cukup untuk menganggap order tidak dapat dibayar.
- Pending expiry melepaskan hold, bukan menghapus histori.
- Late settlement harus direkonsiliasi: jika unit masih tersedia, lanjutkan sesuai policy; jika sudah dialokasikan, tandai pembayaran perlu penanganan Finance dan jangan aktifkan dua sewa bertabrakan.
- Pengulangan webhook tidak mengulang nomor, invoice, dokumen, bonus, atau notifikasi yang telah selesai.

### 8.6 F — Akhir masa sewa

- Scheduler menandai masa yang sudah berakhir tanpa menghilangkan keterkaitan renewal.
- Dokumen yang masih berlaku sampai tanggal akhir tetap memblokir unit pada periodenya meskipun sudah renewed.
- Penyelesaian deposit memakai modul existing sesuai permission; expiry tidak otomatis berarti deposit refunded.
- Serah terima fisik lengkap berada pada fase berikutnya yang diusulkan.

## 9. Aturan bisnis dan kebutuhan fungsional

### 9.1 Booking, unit, dan periode

| ID | Requirement |
| --- | --- |
| PO-01 | Unit wajib terhubung ke cabang dan mendukung layanan PO. |
| PO-02 | Konflik dicek menggunakan rentang sewa lengkap, termasuk hold sah dan maintenance. Dua periode bertumpang tindih jika mulai A <= akhir B dan akhir A >= mulai B. |
| PO-03 | Pemeriksaan dan alokasi harus berada dalam mekanisme konkurensi yang sama bagi customer, admin, renewal, dan aktivasi pembayaran. |
| PO-04 | Tanggal perjanjian, mulai sewa, akhir sewa, dan jatuh tempo pembayaran adalah konsep terpisah. |
| PO-05 | Rentang sewa memakai tanggal inklusif; contoh 17 Agustus–16 November untuk 3 bulan. Perilaku tanggal akhir bulan/tahun kabisat harus ditetapkan dan diuji. |
| PO-06 | Durasi PO tidak menggunakan batas minimum VO 12 bulan. Contoh 3 bulan harus didukung; batas lengkap menunggu keputusan. |
| PO-07 | Server menolak parent milik customer/perusahaan lain, parent yang tidak berwenang diakses, self-link, dan siklus rantai. |
| PO-08 | Perpanjangan tidak boleh mendahului atau tumpang tindih periode parent; kewajiban tepat H+1 menunggu keputusan. |

### 9.2 Harga, invoice, dan deposit

| ID | Requirement |
| --- | --- |
| PAY-01 | Harga master dipakai saat penawaran; harga yang disepakati disimpan pada transaksi/snapshot dan tidak berubah ketika master diperbarui. |
| PAY-02 | Rincian membedakan sewa, deposit, diskon, biaya lain yang memang didukung, dan total. Hindari menganggap gross_amount selalu sama dengan nilai sewa. |
| PAY-03 | Satu transaction_id mempunyai satu invoice kanonikal dengan proteksi database dan idempotensi aplikasi. |
| PAY-04 | Harga manual memerlukan pelaku/alasan; kewenangan dan approval perubahan harga menunggu keputusan. |
| PAY-05 | Promo divalidasi server-side sesuai lokasi, layanan, customer, periode aktif, dan kuota yang berlaku. |
| PAY-06 | Settlement manual hanya melalui approval berwenang. Penolakan menyimpan alasan dan tidak mengaktifkan sewa. |
| PAY-07 | Nilai tagihan dan identitas order diverifikasi ketika memproses pembayaran, mengikuti kemampuan integrasi provider. |
| PAY-08 | Deposit awal boleh nol. Deposit lama tidak otomatis ditagih ulang atau dianggap dikembalikan saat renewal. Kebijakan top-up/transfer saldo menunggu keputusan. |
| PAY-09 | Fase utama tidak menyatakan mendukung cicilan sebelum jadwal, alokasi pembayaran, dan pemicu aktivasi disetujui. |

### 9.3 Kontrak dan rantai addendum

| ID | Requirement |
| --- | --- |
| DOC-01 | Contract baru hanya untuk intent initial; Addendum hanya untuk renewal dengan parent tervalidasi. |
| DOC-02 | Setiap addendum mempunyai transaksi/invoice sendiri, contract_id awal, dan parent_addendum_id untuk renewal lanjutan. |
| DOC-03 | Dokumen terakhir sah mencakup histori berbayar active/renewed/expired; draft tidak dibayar tidak boleh menjadi sumber hak renewal. Pengaruh terminated ditetapkan policy. |
| DOC-04 | Urutan direservasi aman dan tidak dihitung dari count status aktif saja. Dokumen sah tidak kehilangan urutan ketika expired. |
| DOC-05 | Penomoran global/per-rantai mempunyai proteksi konkurensi dan tidak memakai count()+1 tanpa mekanisme reservasi. |
| DOC-06 | Aktivasi penerus dan perubahan hubungan/status parent atomik serta dapat direkonsiliasi. |
| DOC-07 | Sistem tidak memotong periode parent ketika penerus dibayar lebih awal. |
| DOC-08 | Terminasi menyimpan alasan, waktu, pelaku, dan histori; pengaruh ke penerus/pending tidak dilakukan diam-diam. |

## 10. Nomor dokumen

Format VO existing:

```text
{transactions.order_id}/VO/{contracts.id minimal 3 digit}/Urban Office/{bulan romawi}/{tahun}
```

Nomor lengkap disimpan pada contracts.contract_number. order_id tetap merupakan identitas order pembayaran.

**Usulan PO:**

```text
{transactions.order_id}/PO/{nomor urut kontrak}/Urban Office/{bulan romawi}/{tahun}
{transactions.order_id}/ADD-{urutan romawi}/PO/{nomor urut addendum}/Urban Office/{bulan romawi}/{tahun}
```

- Prefix order menggunakan order milik dokumen tersebut, termasuk order renewal pada addendum.
- Angka urutan, apakah ID bersama semua layanan atau sequence PO tersendiri, perlu disetujui.
- Konvensi addendum pertama II mengikuti VO hanya jika disetujui; alternatif I tetap keputusan terbuka.
- Bulan/tahun berdasarkan tanggal perjanjian/addendum yang disepakati, bukan waktu unduh PDF.
- Nomor diterbitkan sekali pada tahap yang ditetapkan; render ulang tidak mengganti nomor.
- Nomor lama/eksternal disimpan terpisah sebagai referensi, bukan menimpa identitas pembayaran.

## 11. Data dan sumber kebenaran

### 11.1 Pemetaan tabel existing

| Tabel | Sumber/relasi | Penggunaan |
| --- | --- | --- |
| transactions | order_id, user_id, room_id, location_id, city_id | Identitas order, pemilik, dan objek booking. |
| transactions | nama_lengkap, company_name, entity_type, business_field, company_address, nik, identity_type, npwp, email, phone | Data penyewa/perwakilan pada saat transaksi; perlu audit kelengkapan input, bukan sekadar keberadaan field model. |
| transactions | paket, bulan, tahun, booking_date, contract_date, gross_amount, deposit, discount_amount, promo_code | Periode dan kesepakatan komersial; jadwal termin tidak diasumsikan sudah tersedia. |
| transactions | deposit_status, deposit_notes, deposit_refunded_at | Pencatatan deposit existing. |
| rooms | room_number, floor, size_m2, capacity, location_id, maintenance_* | Identitas fisik unit, kapasitas, dan maintenance. |
| locations | name, code, address, city_id, phone, open_time, close_time | Data cabang dan operasional. |
| citys | name | Nama kota; nama tabel project memang citys. |
| service_prices | relasi layanan/unit/kategori/durasi sesuai schema aktual | Referensi harga penawaran, bukan sumber live untuk mengubah kontrak final. |
| room_types, service_categories | klasifikasi layanan/paket | Validasi PO dan kategori layanan. |
| users | pemilik akun dan pelaku tindakan | Akses dan audit; nama akun tidak otomatis menggantikan perwakilan sah perusahaan. |
| invoices | transaction_id, invoice_number, status, approval fields | Dokumen tagihan dan approval Finance. |
| contracts | transaksi/invoice, nomor, jenis, periode, status, parent fields, TTD/E-Materai/token | Dokumen awal dan metadata siklusnya. |
| addendums | contract_id, parent_addendum_id, transaction_id, invoice_id, nomor/urutan/periode, TTD/E-Materai/token | Dokumen renewal dan hubungan rantai. |

### 11.2 Kebutuhan data tambahan/validasi kelengkapan

- Alamat pribadi/domisili penandatangan, jabatan, dasar kewenangan mewakili perusahaan, dan alamat perusahaan dibedakan.
- Identitas perusahaan pemberi sewa, wakil, alamat, kontak, NPWP, rekening, dan kota penandatanganan dikelola terstruktur per entitas/cabang yang relevan.
- Fasilitas yang disepakati, jumlah furniture, kuota printing/meeting, jam akses, dan biaya tambahan yang dicantumkan dalam dokumen.
- Harga penawaran, override harga, alasan, pelaku, dan approval bila diwajibkan.
- Booking intent initial/renewal, sumber customer/admin, fingerprint idempotensi, hold expiry, dan status penanganan pembayaran bermasalah.
- Versi template, snapshot dokumen, identitas artefak final, checksum, riwayat revisi, dan catatan penerbitan.
- Approval/terminasi membutuhkan histori tindakan, bukan hanya nilai terakhir atau log aplikasi.

Penambahan field/tabel ditentukan pada desain teknis setelah audit schema aktual. Tidak membuat tabel baru hanya karena nama konsep berbeda jika existing sudah memadai.

### 11.3 Snapshot dokumen

Saat kesepakatan dibekukan untuk penerbitan, salin data pihak, unit, cabang, nominal, periode, fasilitas, dan versi klausul ke snapshot yang terhubung ke versi dokumen. PDF lama tidak membaca ulang master yang dapat berubah.

- Perubahan alamat cabang/harga master/fasilitas tidak mengubah kontrak lama.
- Perubahan profil akun tidak mengganti penandatangan kontrak lama.
- Koreksi sebelum final harus diaudit dan menginvalidasi preview/cache yang relevan.
- Perubahan setelah final memerlukan kebijakan revisi; **usulan** menyimpan versi baru atau addendum dan mempertahankan artefak lama.

## 12. Template kontrak dan addendum

### 12.1 Kontrak PO

Gunakan struktur contoh user sebagai baseline:

1. Cover dan identitas dokumen.
2. Identitas para pihak dan latar belakang objek sewa.
3. Pasal 1: definisi.
4. Pasal 2: jangka waktu dan hak opsi.
5. Pasal 3–4: penggunaan, renovasi/interior, furniture, dan pengembalian kondisi ruangan.
6. Pasal 5: sewa, termin, rekening, deposit.
7. Pasal 6: fasilitas dan spesifikasi.
8. Pasal 7: pajak sesuai teks PO yang disetujui.
9. Pasal 8–9: tanggung jawab para pihak.
10. Pasal 10–12: asuransi, force majeure, dan jaminan.
11. Pasal 13–15: promosi, pengalihan, dan non disturbance.
12. Pasal 16: berakhirnya perjanjian.
13. Pasal 17: ketentuan operasional/lainnya.
14. Pasal 18: domisili, diikuti penandatanganan serta QR verifikasi.

Data contoh seperti ruang 306, luas 16 m², masa 3 bulan, Rp17.400.000, deposit nol, nama penyewa, rekening, dan nama pejabat tidak dijadikan default global.

### 12.2 Addendum PO

Contoh addendum PO belum diberikan. **Usulan struktur**:

- Identitas addendum, tanggal, para pihak, kontrak awal, serta addendum sebelumnya bila ada.
- Pasal yang diubah: periode, nilai sewa, cara pembayaran, fasilitas/ketentuan lain yang disetujui.
- Ringkasan periode dan nominal baru yang tidak menimpa histori lama.
- Perlakuan deposit sesuai keputusan bisnis.
- Pernyataan bagian perjanjian yang tidak diubah tetap berlaku.
- TTD, E-Materai, dan token verifikasi khusus addendum.

Template addendum final memerlukan persetujuan isi sebelum implementasi penerbitan resmi.

### 12.3 Kejanggalan contoh yang harus diselesaikan

| Temuan | Perlakuan PRD |
| --- | --- |
| Nama file memuat 249, isi nomor 246/Urban Office/SO/VIII/2026 | Gunakan nomor kanonikal sistem dan simpan nomor arsip jika perlu. |
| Tanggal perjanjian 18 Agustus, mulai 17 Agustus, tanggal pembayaran 10 Agustus 2026 | Pisahkan field; jangan otomatis menyamakan atau menganggap semua urutan salah. Validasi urutan mengikuti kebijakan yang disepakati. |
| Pasal 16.1.1 merujuk Pasal 10.6 yang tidak tersedia | Perbaiki rujukan pada master template setelah isi disetujui. |
| Denda keterlambatan pembayaran tertulis 10% per hari | Jangan aktifkan kalkulasi/tagihan otomatis; konfirmasi apakah teks memang dimaksudkan demikian. |
| Ketentuan pajak PO berbeda dari VO | Pisahkan template/policy; PRD tidak menetapkan kebenaran hukum atau tarif yang berlaku. |
| Penanda kuning pada nilai variabel | Hilangkan pada final; jadikan field dinamis. |

## 13. TTD, E-Materai, penyimpanan, dan verifikasi

| ID | Requirement |
| --- | --- |
| FIN-01 | Signature image divalidasi format/ukuran dan hanya dapat disimpan oleh pemilik/aktor yang diizinkan. |
| FIN-02 | signed_at saja tidak cukup jika artefak signature hilang/rusak; readiness memeriksa data dan file yang diperlukan. |
| FIN-03 | Upload gambar E-Materai/PDF final mengikuti mekanisme existing, dengan pencocokan ke versi dokumen yang tepat. |
| FIN-04 | Nomor kontrak induk saja tidak cukup membuktikan bahwa PDF adalah addendum yang dituju. Identifier addendum harus spesifik. |
| FIN-05 | PDF scan/parser gagal diarahkan ke pemeriksaan manual eksplisit, bukan otomatis dianggap cocok. |
| FIN-06 | Perubahan TTD, periode, identitas, nominal, fasilitas, atau referensi parent menginvalidasi seluruh artefak final terkait sampai disahkan ulang. |
| FIN-07 | Dokumen final lama tidak dihapus tanpa jejak saat versi baru diterbitkan; kebijakan retensi ditentukan sebelum rilis. |
| FIN-08 | Berkas privat disajikan melalui akses terotorisasi/URL terbatas yang sesuai; URL storage publik tidak boleh menjadi jalan pintas guard download. |
| FIN-09 | Halaman QR menyatakan status dan identitas dokumen dengan data pribadi minimum. QR bukan klaim verifikasi kriptografis PDF/E-Materai. |
| FIN-10 | Customer dapat mengakses arsip sah setelah dokumen renewed/expired sesuai permission; tidak dipaksa mengubah kontrak lama untuk mendapatkan dokumen. |

## 14. Halaman dan pengalaman pengguna

### Customer

- Booking PO: cabang/unit, periode, detail harga/deposit, data pihak, dan hasil cek ketersediaan.
- Checkout: ringkasan kesepakatan, invoice, batas waktu pembayaran/hold, lanjutkan pembayaran.
- Daftar kontrak: jenis layanan, unit, periode, status waktu, pembayaran, finalisasi, dan tindakan tersedia.
- Detail rantai: kontrak awal, addendum berurutan, nomor invoice/order, periode, serta riwayat dokumen.
- Renewal: parent terbaru sah, unit, tanggal mulai/akhir, harga, deposit, dan tahap approval jika berlaku.
- Preview/TTD/download: pesan jelas mengenai syarat dokumen final.

### Admin dan Finance

- Invoice manual: pilihan kontrak awal/renewal; parent wajib pada renewal; unit dan periode divalidasi sebelum simpan.
- Manajemen kontrak PO: tab/list menggantikan placeholder, filter cabang/unit/customer/status/periode.
- Detail kontrak/addendum: data kesepakatan, pembayaran, dokumen, versi, dan audit.
- Approval Finance: bukti/catatan, approve/reject, alasan, hasil aktivasi atau kebutuhan rekonsiliasi.
- Operasional: daftar pembayaran sudah sah tetapi dokumen belum aktif, konflik unit, file gagal render, dan revisi PDF yang perlu ditindaklanjuti.

Pesan tidak menyatakan sewa berhasil sebelum server mengonfirmasi. Error yang dapat diperbaiki mempertahankan input tanpa membocorkan stack trace/data pribadi.

## 15. Notifikasi dan operasional

- Gunakan saluran email/WA existing sesuai konfigurasi, tanpa menambah integrasi baru pada fase ini.
- Pemicu: invoice/pengajuan dibuat, pembayaran terkonfirmasi, approval ditolak, dokumen final siap, dan pengingat akhir sewa/hak opsi jika disetujui.
- Catat kunci idempotensi pengiriman; kegagalan notifikasi tidak membatalkan pembayaran atau hak sewa.
- Efek eksternal dijalankan setelah commit atau melalui mekanisme pemrosesan yang mencegah pengiriman dari transaksi yang rollback.
- Rekonsiliasi mencakup Contract gagal terbentuk, Addendum paid tetapi belum aktif, parent tertinggal, dan late settlement konflik.
- Scheduler harus dipasang dan diverifikasi pada environment tujuan; definisi Kernel saja bukan bukti job berjalan.
- Alarm operasional menampilkan tugas yang dapat ditindaklanjuti, dengan retry aman dan actor audit.

## 16. Persyaratan nonfungsional

- Integritas: constraint dan transaksi database mendukung invariant invoice/order/dokumen; lock konsisten pada sumber kapasitas dan rantai.
- Idempotensi: initial booking, renewal, callback, approval, render, dan retry tidak menghasilkan duplikasi.
- Keamanan: scope cabang, ownership, CSRF, validasi file, kontrol akses storage, minimisasi data publik, dan tidak mencatat rahasia di log.
- Audit: simpan pelaku, waktu, alasan, sebelum/sesudah, parent, versi, order/invoice, hasil integrasi, dan tindakan rekonsiliasi.
- Performa: daftar kontrak dipaginasi dan relasi di-load terukur; hindari query latest per baris. Render PDF tidak menahan proses pembayaran.
- Keandalan: kegagalan PDF/notifikasi tidak menghilangkan settlement; retry tidak mengubah nomor/versi tanpa otorisasi.
- Waktu: tampilan bisnis memakai Asia/Jakarta; standar penyimpanan timestamp mengikuti konfigurasi aplikasi dan dikonversi konsisten. Tanggal sewa diperlakukan sebagai tanggal bisnis.
- Kompatibilitas: alur VO, invoice layanan lain, dan transaksi historis tetap diuji setelah perubahan shared code.
- Aksesibilitas: label form, validasi dekat field, status selain warna, dan tombol yang dapat dipakai dengan keyboard.

## 17. Acceptance criteria dan skenario uji

| ID | Skenario | Hasil yang wajib |
| --- | --- | --- |
| AC-01 | Customer booking PO 3 bulan pada unit tersedia | Satu transaksi, satu invoice, draft terkait, harga server benar. |
| AC-02 | Pembayaran booking customer terkonfirmasi | Contract aktif sekali; nomor permanen; periode benar; final belum tersedia jika syarat TTD/E-Materai belum lengkap. |
| AC-03 | Admin membuat invoice PO | Draft terhubung; tidak ada auto-invoice kedua; tidak aktif sebelum approval/payment sah. |
| AC-04 | Finance approve/reject | Approve mengaktifkan sesuai policy; reject menyimpan alasan dan tidak mengaktifkan kontrak. |
| AC-05 | Customer renewal dan admin renewal | Keduanya menghasilkan Addendum pada rantai yang benar, bukan Contract baru. |
| AC-06 | Addendum terakhir sah sudah expired | Tetap menjadi parent yang benar dan tombol renewal tersedia jika syarat lain terpenuhi. |
| AC-07 | Addendum draft expired karena tidak dibayar | Tidak dapat dijadikan sumber renewal sah lewat UI maupun panggilan endpoint langsung. |
| AC-08 | Submit/webhook/approval berulang | Tidak ada invoice, nomor, dokumen, ataupun aktivasi ganda. |
| AC-09 | Dua user mengajukan unit/periode bertabrakan | Hanya satu alokasi sah; pihak lain mendapat pesan konflik tanpa tagihan menyesatkan. |
| AC-10 | Customer dan admin mengajukan renewal bersamaan | Lock rantai/kapasitas konsisten; tidak menghasilkan dua penerus sah bertabrakan. |
| AC-11 | Renewal yang sudah dibayar lebih awal | Parent tetap mewakili hak sewa periode lama; periode baru tidak tumpang tindih. |
| AC-12 | Order lama dibayar setelah dibatalkan/expired lokal | Masuk rekonsiliasi/aktivasi sesuai ketersediaan; tidak hilang dan tidak menduplikasi hak unit. |
| AC-13 | Parent milik penyewa/cabang lain, self-link, atau siklus | Ditolak server-side. |
| AC-14 | Master harga/unit/cabang/profil berubah setelah final | PDF versi lama tetap sesuai snapshot lama. |
| AC-15 | Isi/TTD berubah ketika PDF eksternal tersedia | Final lama tidak disajikan sebagai versi terbaru; arsip dipertahankan dan versi baru memerlukan finalisasi. |
| AC-16 | Upload PDF addendum lain pada induk yang sama | Tidak lolos hanya karena nomor kontrak induk cocok. |
| AC-17 | File TTD/E-Materai hilang atau belum valid | Tidak ditampilkan final siap; ada tindakan pemulihan yang jelas. |
| AC-18 | Customer lain/admin beda cabang membuka file | Ditolak, termasuk akses file yang melewati halaman daftar. |
| AC-19 | Akhir bulan, Februari kabisat, dan batas tengah malam | Periode serta expiry sesuai aturan inklusif dan timezone yang disepakati. |
| AC-20 | Render PDF/notifikasi gagal setelah settlement | Settlement tetap tersimpan; dokumen dapat dipulihkan tanpa pembayaran ulang. |
| AC-21 | Transaksi invoice ganda historis dimigrasikan | Referensi dan informasi pembayaran dipertahankan; konflik tidak dihapus otomatis tanpa review. |
| AC-22 | Regresi VO | Booking, invoice, renewal, TTD, E-Materai, download, dan hak akses tetap benar. |
| AC-23 | Deposit nol dan renewal deposit diteruskan | Nilai/informasi tepat; tidak menagih atau mengembalikan deposit lama secara implisit. |
| AC-24 | Preview dan PDF final PO | Tidak ada placeholder/penanda kuning, teks terpotong, rujukan pasal rusak, atau nominal/tanggal berbeda dengan snapshot. |

Uji dilakukan pada database terisolasi. Tidak memakai pembayaran nyata atau mengirim WA/email nyata pada suite otomatis. Skenario provider diuji dengan mock dan sandbox sesuai tahap; hasilnya dicatat dalam checklist rilis.

## 18. Dependensi, migrasi, dan rencana implementasi

### 18.1 Prasyarat hasil audit lokal

Snapshot review sebelumnya menemukan kolom renewal/PDF belum tersedia, enum addendum belum menerima renewed, serta 14 kelompok invoice duplikat. Ini bukti lokal pada waktu pemeriksaan, bukan keadaan production yang boleh diasumsikan sama.

- Audit ulang schema, migration history, constraint, dan referensi data pada setiap environment.
- Review migration 2026_10_06_100000, 2026_10_08_170000, 2026_10_23_120000, dan 2026_10_23_130000 beserta dependensinya.
- Jangan langsung menjalankan migration penghapusan invoice duplikat tanpa inventaris nilai, status, nomor, file, approval, dan seluruh referensi. Invoice tertua belum tentu yang paling lengkap/sah.
- Buat rencana rekonsiliasi duplikat dan backup; simpan pemetaan record yang digabungkan. Data ambigu memerlukan keputusan Finance.
- Backfill snapshot historis diberi sumber/provenance; jangan menyatakan data master saat ini sebagai kepastian isi kontrak lama.
- Jangan menyamakan migrasi schema dengan perubahan status/pembayaran massal.

### 18.2 Tahap pengerjaan

1. **Keputusan produk:** selesaikan keputusan blocking di bagian 19, validasi template PO dan addendum.
2. **Fondasi bersama:** schema, invariant invoice, layanan aktivasi/idempotensi, lock unit/rantai, snapshot, audit, dan storage privat.
3. **Kontrak awal:** jalur customer dan invoice manual admin, approval Finance, availability, serta preview PO.
4. **Addendum:** jalur customer/admin, parent sah terakhir, nomor aman, deposit sesuai policy, dan late settlement.
5. **Finalisasi:** TTD/E-Materai, versi PDF, QR, invalidasi, dan arsip.
6. **Operasional dan QA:** expiry, rekonsiliasi, notifikasi, pengujian konkurensi/regresi, serta pilot terbatas.

### 18.3 Rilis dan pemulihan

- Aktifkan fitur PO bertahap per environment/cabang dengan kemampuan menonaktifkan pembuatan baru.
- Perubahan schema sebisa mungkin additive dan kompatibel dengan source sebelumnya.
- Rollback aplikasi tidak menghapus transaksi pembayaran, kontrak sah, atau versi dokumen yang sudah terbit.
- Jika rilis bermasalah, hentikan pengajuan baru, pertahankan akses histori dan penanganan settlement, lalu lakukan rekonsiliasi.
- Go-live memerlukan acceptance criteria lulus, template disetujui, keputusan blocking selesai, migrasi tervalidasi, dan scheduler/storage terbukti bekerja.

## 19. Keputusan terbuka

| ID | Pertanyaan | Usulan awal | Dampak/blokir |
| --- | --- | --- | --- |
| O-01 | Durasi minimum/maksimum PO dan satuan yang boleh dipilih? | Bulanan/tahunan; wajib mendukung 3 bulan. | Blocking validasi harga/periode. |
| O-02 | Lunas di depan atau termin? Jika termin, pembayaran mana mengaktifkan kontrak? | Rilis awal lunas; termin tahap berikutnya jika belum diperlukan. | Blocking model invoice/aktivasi. |
| O-03 | Apakah TTD boleh sebelum pembayaran? | Preview draft sebelum bayar; TTD final setelah pembayaran untuk konsistensi awal. | Blocking lifecycle TTD/template. |
| O-04 | Apakah harga dan setiap renewal perlu approval sebelum checkout? | Booking langsung memakai harga aktif; jalur admin memakai harga kesepakatan dengan audit. | Blocking langkah approval/harga. |
| O-05 | Kapan unit ditahan dan berapa lama? Bagaimana hold invoice manual? | Hold terbatas saat checkout disiapkan; manual memakai expiry eksplisit. | Blocking availability/payment. |
| O-06 | Apakah renewal wajib tepat H+1? Bagaimana penyewa yang telat? | Default H+1; jeda perlu pemeriksaan ketersediaan. | Blocking validasi renewal. |
| O-07 | Hak opsi satu bulan dan follow-up 14 hari berlaku untuk semua kontrak? | Jadikan policy yang dapat dicantumkan per kesepakatan, bukan hardcode global. | Blocking otomatisasi reminder/hak prioritas, bukan fondasi. |
| O-08 | Pindah unit menjadi kontrak baru atau addendum perubahan objek? | Proses khusus; tidak otomatis mengubah unit pada renewal biasa. | Blocking fitur pindah unit; dapat ditunda. |
| O-09 | Deposit diteruskan/top-up/dikembalikan bagaimana? | Teruskan referensi deposit lama; tidak menagih ulang implisit. | Blocking aturan nominal renewal. |
| O-10 | Revisi setelah final diperbolehkan dalam bentuk apa? | Versi/revisi atau addendum dengan arsip lama dipertahankan. | Blocking perubahan dokumen final. |
| O-11 | Format nomor PO, sequence bersama/terpisah, addendum pertama I atau II? | Prefix order_id, kode PO, nomor tersimpan permanen. | Blocking penerbitan nomor resmi. |
| O-12 | Denda 10% per hari dan koreksi rujukan pasal pada contoh? | Menunggu persetujuan pemilik isi; kalkulasi otomatis di luar scope. | Blocking template final, bukan engine booking. |
| O-13 | Apakah serah terima/refund lengkap di luar fase pertama disetujui? | Ya; manfaatkan pencatatan deposit existing. | Menentukan batas rilis. |
| O-14 | Apakah seluruh renewal manual wajib Addendum, termasuk arsip fisik? | Ya untuk kontrak yang tercatat; arsip memakai onboarding referensi tervalidasi. | Blocking onboarding arsip/jalur manual. |
| O-15 | Terminasi parent mempengaruhi penerus dan pending bagaimana? | Review eksplisit per rantai; tidak cascade diam-diam. | Blocking terminasi lintas rantai. |
| O-16 | Detail identitas pemberi sewa, klausul, fasilitas, dan penandatangan per cabang? | Master terstruktur dan snapshot per dokumen. | Blocking kelengkapan template final. |
| O-17 | Cakupan perbaikan bersama VO boleh sampai mana? | Hanya prasyarat integritas yang diperlukan PO, diuji regresi; perubahan bisnis VO terpisah. | Blocking perubahan shared service yang mengubah perilaku VO. |

## 20. Definisi selesai

Fitur selesai ketika dua jalur kontrak awal dan dua jalur renewal dapat digunakan sesuai keputusan bisnis final; seluruh invariant, permission, serta acceptance criteria terpenuhi; dokumen PO/addendum disetujui dan terverifikasi visual; data historis dimigrasikan secara aman; monitoring dan rekonsiliasi tersedia; serta tidak ada keputusan blocking yang tersisa untuk fitur yang dirilis.

PRD versi ini selesai sebagai spesifikasi draft lengkap untuk review. Keputusan terbuka tidak boleh diperlakukan sebagai persetujuan otomatis atas usulan.
