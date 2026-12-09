# Review workflow kontrak Virtual Office dan addendum

Tanggal: 27 Oktober 2026. Target: checkout `web-app-urbanoffice` dan database lokal `urban_db`.

Review melalui penelusuran source, routes, views, model, observer, listener, migration, scheduler, dan pemeriksaan database baca-saja. Tidak menjalankan pembayaran, pengiriman notifikasi, perubahan status, migration, atau perubahan workflow dalam review ini. Temuan perilaku berasal dari source; jumlah dan ketidaksesuaian schema di bawah diperiksa langsung. Browser end-to-end dan render PDF belum diuji pada review ini.

## 1. Peta entitas

- Transaction menyimpan order, customer/perusahaan, lokasi, kategori paket, durasi, nominal, deposit, serta status pembayaran.
- Invoice terhubung ke transaction. Target desain: satu invoice per transaksi.
- Contract menyimpan kontrak awal, periode, status, nomor dokumen, TTD, E-Materai, dan token verifikasi.
- Addendum tetap menunjuk Contract awal melalui contract_id, mempunyai transaksi/invoice sendiri, dan menunjuk addendum sebelumnya melalui parent_addendum_id.
- Selain rantai addendum, tersedia rantai Contract melalui parent_contract_id untuk kontrak renewal manual/rujukan kontrak fisik. Kedua bentuk renewal ini belum menjadi satu workflow.

## 2. Kontrak awal dari customer

1. Customer memilih Virtual Office, lokasi, kategori, durasi, tanggal, data perusahaan dan identitas.
2. TransactionController memvalidasi input dan ketersediaan layanan. Harga VO dihitung ulang di server dari ServicePrice; VirtualOfficePricingService membatasi durasi 12–60 bulan. Deposit berasal dari harga paket.
3. Transaksi dibuat pending. TransactionObserver membuat Invoice. Checkout memperoleh Snap token Midtrans; ada reuse transaksi pending berdasarkan sebagian identitas booking dan durasinya.
4. Webhook memverifikasi signature, memperbarui transaksi menjadi settlement, memastikan invoice, dan menghasilkan invoice PDF/notifikasi.
5. TransactionObserver menyinkronkan invoice, menjalankan bonus/promo/komisi, lalu menerbitkan TransactionSettled.
6. CreateContractOnSettlement melewati transaksi yang sudah diwakili Addendum. Untuk kontrak awal, draft diaktifkan atau Contract baru dibuat active. Tanggal mulai menggunakan contract_date, fallback waktu pemrosesan; akhir periode = mulai + durasi - satu hari.
7. Nomor kontrak mengikuti order/VO/ID kontrak/Urban Office/bulan romawi/tahun. Token QR dibuat; PDF dapat dibuat saat dibutuhkan.

Active berarti sudah diaktifkan setelah pembayaran, belum tentu sudah ditandatangani atau siap diunduh sebagai dokumen final. Bahkan periode yang belum mulai dapat berstatus active.

Sumber: app/Http/Controllers/Booking/TransactionController.php; app/Observers/TransactionObserver.php; app/Http/Controllers/Booking/MidtransWebHookController.php; app/Listeners/CreateContractOnSettlement.php.

## 3. Kontrak manual oleh admin dan approval Finance

1. Admin membuat invoice manual dan data transaksi/legalitas. Untuk VO, input settlement dipaksa menjadi pending.
2. Transaksi disimpan tanpa observer agar invoice tidak ganda. Invoice serta Contract draft dibuat eksplisit.
3. Form manual dapat menandai is_renewal dan referensi kontrak induk di sistem atau nomor kontrak fisik.
4. Finance menyetujui settlement: invoice approved/settlement, transaksi settlement, lalu observer mengaktifkan Contract draft.
5. Admin dapat menerbitkan PDF melalui generateVirtualOfficeContract. Endpoint memeriksa lokasi, jenis VO, status settlement transaksi/invoice, serta approval Finance untuk invoice manual.
6. Finance memiliki endpoint khusus untuk mengubah tanggal akhir dan catatan durasi.

Sumber: app/Http/Controllers/backend/Admin/InvoiceController.php:356–610, 828–969; app/Http/Controllers/backend/Admin/ContractController.php:229–441, 637–723.

## 4. Perpanjangan customer

1. Dari kontrak active/expired, customer membuka form renewal; kepemilikan diperiksa menggunakan user_id atau email jika user_id kosong.
2. Customer memilih paket, durasi 12–60 bulan, tanggal mulai addendum, dan voucher opsional. Tanggal baru wajib setelah tanggal akhir parent, tetapi tidak wajib tepat hari berikutnya; jeda periode diperbolehkan.
3. Backend menghitung harga ulang, memvalidasi promo, dan membuka DB transaction serta lock parent.
4. Draft identik dengan pembayaran pending dan Snap token yang masih berlaku digunakan kembali.
5. Untuk pengajuan berbeda, backend mereplikasi transaksi asal, mengganti order/nominal/durasi/tanggal booking, mengosongkan start_time serta data Snap utama, dan mengatur deposit nol. Invoice dibuat atau digunakan dari observer.
6. Draft renewal lama untuk kontrak yang sama dibuat expired; transaksi pending lama menjadi cancel di database lokal.
7. Addendum draft baru dibuat. Perpanjangan pertama bernomor urutan II (kontrak dianggap I), berikutnya III dan seterusnya. Periode = tanggal input + durasi - satu hari.
8. Snap token diperoleh sebelum DB commit; kegagalan API menyebabkan rollback lokal.
9. Settlement memicu ActivateAddendumOnSettlement: mengisi nomor, token, status active, lalu parent active/expired menjadi renewed. Tidak membuat Contract baru untuk transaksi tersebut.
10. Renewal berikutnya melalui renewAddendumProcess membuat Addendum baru pada Contract awal, dengan parent_addendum_id menunjuk addendum sebelumnya.
11. Pembayaran expire/cancel/deny/failed menyinkronkan draft dan invoice melalui observer. Draft gagal disembunyikan dari histori resmi customer jika transaksinya tidak settlement.

Sumber: app/Http/Controllers/Booking/ContractController.php:708–1220, 1267–1440; app/Listeners/ActivateAddendumOnSettlement.php; resources/views/layouts/dashboard/contract-renew.blade.php; resources/views/layouts/dashboard/addendum-renew.blade.php.

## 5. Tanda tangan, E-Materai, dan PDF

- Customer dapat melakukan TTD kontrak/addendum; hanya status terminated yang diblokir pada endpoint TTD. TTD dapat diperbarui.
- Data yang dicatat: signature_path, signed_at, nama penanda tangan, dan IP.
- TTD dan E-Materai dapat masuk dalam urutan berbeda. Dokumen final siap jika signed_at terisi dan E-Materai tersedia.
- E-Materai didukung sebagai gambar yang ditanam ke PDF atau PDF utuh dari layanan eksternal.
- PDF eksternal diperiksa kecocokan identifier teks; parser gagal atau hasil ekstraksi terlalu pendek membuat pemeriksaan identifier dilewati.
- Setelah TTD berubah, PDF hasil generate dibuang dan PDF eksternal ditandai needs_refresh. Upload PDF baru menghapus flag tersebut.
- Customer download memeriksa kesiapan final; preview terpisah tersedia. PDF eksternal yang masih valid diprioritaskan. PDF sistem dibuat ulang bila cache tidak tersedia.
- QR membuka halaman verifikasi publik menggunakan token yang secara default tidak kedaluwarsa. Verifikasi menunjukkan data/status dari database, bukan pemeriksaan kriptografis isi PDF.

Sumber: app/Models/Contract.php; app/Models/Addendum.php; app/Traits/DocumentHelperTrait.php; kedua ContractController; app/Http/Controllers/backend/Admin/PublicContractController.php.

## 6. Masa berlaku dan operasi admin

- contracts:update-expired dijadwalkan tiap jam; Contract dan Addendum active dengan end_date sebelum hari ini menjadi expired.
- Eksekusi nyata tetap bergantung pada scheduler server yang berjalan; konfigurasi source tidak membuktikan scheduler aktif.
- Parent berubah renewed ketika renewal dibayar, meskipun periode penggantinya masih di masa depan. UI mempunyai label active_renewed untuk parent yang masih memiliki sisa hari.
- Admin dapat mengubah status Contract dengan aturan transisi. Mengubah active menjadi expired dapat memotong end_date ke hari ini.
- Terminate addendum hanya menerima status active; alasan dicatat ke log, tidak menjadi field riwayat terminasi addendum.
- addendums:activate-paid tersedia untuk replay settlement draft yang sudah dibayar. Command ini tidak terdaftar sebagai job berkala dalam Kernel.

## 7. Temuan dan risiko

### P1 — Schema lokal belum sesuai source (terkonfirmasi)

- contracts belum mempunyai parent_contract_id, is_renewal, ematerai_pdf_path, dan ematerai_pdf_needs_refresh.
- addendums belum mempunyai ematerai_pdf_path dan ematerai_pdf_needs_refresh.
- Enum addendums.status belum menerima renewed, padahal listener renewal menulis nilai tersebut.
- Migration 2026_10_06, 2026_10_08, 2026_10_23_120000, dan 2026_10_23_130000 masih pending pada pemeriksaan status migration.
- Ada 14 kelompok transaction_id yang mempunyai invoice lebih dari satu. Migration hardening yang belum dijalankan berisi pemindahan referensi/penghapusan invoice duplikat dan constraint unique.

Dampak: TTD/upload/link parent bisa gagal karena kolom tidak ada; renewal lanjutan dapat gagal menandai parent renewed; invoice yang diambil relasi berpotensi ambigu. Migration tersebut perlu direview sebagai perubahan data tersendiri sebelum implementasi improvement, terutama penggabungan invoice.

### P1 — PDF eksternal dapat tertinggal setelah perubahan isi kontrak

updateDuration mengubah end_date dan menghapus file_path, tetapi tidak menandai ematerai_pdf_needs_refresh. generateVirtualOfficeContract dan linkParentContract juga mengubah isi/referensi tanpa invalidasi setara pada PDF eksternal. Download memprioritaskan PDF eksternal, sehingga customer bisa menerima dokumen lama sementara database sudah berubah.

Sumber: Admin/ContractController.php:637–690, 229–410, 1503–1587; Booking/ContractController.php:136–164.

### P1 — Addendum terakhir yang expired dapat kehilangan jalur tombol renewal

is_latest di customer index dihitung hanya dari active/renewed, padahal endpoint renewal menerima expired. Jika Addendum II renewed dan Addendum III expired, UI menandai II sebagai latest, lalu canRenew membaca status renewed dan menyembunyikan tombol. Jika semuanya expired, fallback ke Contract yang dapat sudah renewed juga bisa memblokir tombol.

Perhitungan urutan baru juga count(active/renewed)+2, sehingga addendum sah yang sudah expired tidak dihitung dan nomor urutan dapat dipakai ulang.

Sumber: Booking/ContractController.php:92–95, 904–911, 1142–1151; dashboard/contract.blade.php:370–385; Addendum.php creating hook.

### P1 — Aktivasi addendum dan pembaruan parent tidak atomik

Listener menyimpan addendum active sebelum mengubah parent; exception ditangkap dan hanya dicatat. Jika update parent gagal, addendum tetap active sementara parent tidak renewed. Listener dan command fallback berikutnya hanya memilih draft, sehingga tidak otomatis memperbaiki keadaan setengah selesai. Risiko ini relevan langsung pada enum renewed yang belum tersedia di database lokal.

Sumber: ActivateAddendumOnSettlement.php:47–91; ActivatePaidAddendums.php.

### P2 — Status expired draft pembayaran juga lolos sebagai sumber renewal

Endpoint renewAddendumProcess menerima active/expired tanpa memeriksa bahwa addendum asal pernah settlement. Draft yang expired akibat pembayaran gagal bisa dipanggil langsung lewat ID walaupun disembunyikan UI. Validasi juga belum mengharuskan parent merupakan ujung rantai sah terbaru dan Contract induk tidak terminated.

Sumber: Booking/ContractController.php:1006–1067; TransactionObserver.php:136–145.

### P2 — Replikasi transaksi renewal membawa atribut lama

replicate() menyalin semua atribut yang tidak direset. paket dan contract_date tidak diselaraskan secara eksplisit dengan pilihan durasi/tanggal renewal. booking_date dan start_time sudah diperbaiki, dan invoiceRentalPeriod memprioritaskan periode Addendum, tetapi konsumen lain yang membaca atribut transaksi lama bisa mendapat konteks yang berbeda.

Sumber: Booking/ContractController.php:855–879, 1096–1120; Transaction.php invoiceRentalPeriod; migration 2026_10_23_130000.

### P2 — Lock dan nomor global belum melindungi seluruh rantai

Renewal Contract mengunci Contract; renewal Addendum mengunci Addendum. Keduanya dapat menyentuh draft satu contract_id melalui lock yang berbeda. sequence_number=count()+1 tidak aman untuk dua kontrak berbeda yang renew bersamaan; urutan per kontrak memakai jumlah status tertentu, bukan urutan sah maksimum. Listener create Contract juga check-then-create tanpa lock eksplisit. Ini risiko konkurensi dari source, belum diuji dengan request paralel.

### P2 — Pembatalan pembayaran lokal dan late settlement perlu rekonsiliasi

Membuat draft baru membatalkan transaksi lama secara lokal; tidak terlihat pemanggilan cancel/expire ke Midtrans pada langkah tersebut. Webhook masih bisa mengubah order yang bukan settlement menjadi settlement. Addendum lama yang sudah expired tidak dipilih listener aktivasi (draft saja), sedangkan listener Contract melewatinya karena sudah memiliki Addendum. Late payment berpotensi tercatat lunas tanpa addendum aktif.

Sumber: Booking/ContractController.php staleDrafts; MidtransWebHookController.php:79–100; kedua settlement listener.

### P2 — Validasi parent manual belum cukup kuat

linkParentContract mengotorisasi kontrak target dan menolak self-link, tetapi tidak memverifikasi lokasi parent, perusahaan/customer yang sama, tipe VO, urutan tanggal, atau siklus antar-kontrak. generateVirtualOfficeContract juga menerima parent melalui pencarian ID langsung.

Sumber: Admin/ContractController.php:304–318, 1503–1550.

### P2 — Pemeriksaan PDF addendum dapat cocok ke kontrak induk saja

Daftar expectedIdentifiers mencakup nomor Contract induk dan cukup salah satu yang cocok. Dua addendum berbeda pada kontrak yang sama dapat lolos berdasarkan identifier induk yang sama; scan/parser gagal juga melewati cek. Pemeriksaan ini belum memastikan file tepat untuk addendum yang diupload.

Sumber: Admin/ContractController.php:954–1018, 1279–1293.

### P2 — Berkas menggunakan disk public

PDF, TTD, dan E-Materai disimpan di disk public; model juga menyediakan URL asset storage. Guard endpoint download saja tidak melindungi akses URL berkas langsung jika storage dipublikasikan web server. Konfigurasi akses HTTP server belum diaudit dalam review ini.

### P2 — Pemulihan aktivasi belum menyeluruh

Exception aktivasi ditangkap agar pembayaran tetap berhasil. Replay webhook yang melihat transaksi sudah settlement langsung berhenti; fallback yang tersedia berfokus addendum draft, bukan Contract yang gagal dibuat atau status parent yang tertinggal. Transaksi yang dibuat langsung settlement melalui created observer juga tidak menerbitkan TransactionSettled.

## 8. Snapshot database lokal

- Contract: active 18, renewed 5, terminated 3, draft 11.
- Addendum: active 8, draft 5.
- Draft Addendum dengan transaksi settlement: 0.
- Kelompok invoice duplikat per transaction_id: 14.

Ini snapshot lokal pada saat review, bukan bukti keadaan production. Tidak ada data customer pribadi dicantumkan.

## 9. Dasar pembahasan improvement

Keputusan bisnis yang mempengaruhi implementasi berikutnya:

1. Apakah semua perpanjangan harus berupa Addendum, termasuk input manual dan kontrak fisik lama?
2. Apakah renewal wajib berkesinambungan H+1 atau boleh memiliki jeda?
3. Apakah status active berarti pembayaran lunas, masa layanan sedang berjalan, atau dokumen final lengkap?
4. Apakah perubahan TTD/periode/identitas diperbolehkan setelah dokumen final diterbitkan, dan bagaimana revisi diarsipkan?
5. Apakah terminasi parent harus mempengaruhi seluruh addendum dan pembayaran yang masih pending?

Tidak ada keputusan tersebut diterapkan dalam review ini. Test yang sudah tersedia mencakup pricing VO, kesiapan dokumen, serta periode invoice; belum ada bukti suite end-to-end lengkap untuk renewal/webhook/concurrency/late settlement. Review ini tidak menjalankan transaksi pembayaran atau suite yang dapat menulis ke database lokal.
