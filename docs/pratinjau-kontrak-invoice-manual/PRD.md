# Rencana Implementasi Pratinjau Kontrak Invoice Manual Pending

**Status: Disetujui pada 21 November 2026.**

Spesifikasi produk ada di [product.md](product.md).

## 1. Data dan sumber dokumen

- Gunakan relasi `Invoice → Transaction` yang sudah ada. Tambah satu kolom JSON nullable `invoices.contract_preview` untuk status pengajuan, hash revisi, dan riwayat keputusan. Invoice lama dengan nilai `null` tetap dapat diajukan jika memenuhi syarat. Tabel `documents` saat ini menyimpan unggahan customer dengan path wajib dan dipakai untuk menghitung kelengkapan dokumen. Metadata pengajuan ini mengikuti invoice.
- Simpan riwayat pengajuan dan keputusan berisi aksi, ID aktor, waktu, dan alasan penolakan jika ada. Simpan hash payload kanonik yang dipakai untuk render dan identitas unik setiap pengajuan. Metadata internal disembunyikan dari serialisasi umum invoice. Tampilan internal mengambil field yang dibutuhkan secara eksplisit.
- VO memakai data legal transaksi, periode sewa yang dihitung dengan aturan saat ini, dan nilai sewa murni melalui `Transaction::pureRentAmount()`. PO memakai snapshot awal `po_snapshot` yang sudah terbentuk saat pembuatan invoice atau sewa. Generator gagal dengan pesan validasi jika data legal atau periode yang diperlukan belum lengkap. Kedua tipe memakai template PDF yang sudah ada.

## 2. Status pengajuan dan integritas data

| Kondisi | Aksi dan hasil |
| --- | --- |
| Invoice dan transaksi awal masih `pending`, belum ada pengajuan | Admin Cabang dapat mengajukan satu revisi. |
| Revisi diajukan | Finance dapat menyetujui atau menolak revisi yang sama. |
| Revisi disetujui dan hash masih cocok | Pemilik invoice dapat membuka pratinjau. |
| Isi dokumen berubah | Persetujuan lama kedaluwarsa. Saat pengajuan baru dibuat, revisi lama tercatat di riwayat. |
| Invoice atau transaksi keluar dari `pending`, atau PO sudah dialokasikan lewat settlement | Jalur pratinjau pending ditutup. Portal memakai entri kontrak resmi saat tersedia. |

- Pastikan `Transaction::isManual()` bernilai benar. Untuk PO, pastikan snapshot berjenis `initial` dan transaksi merupakan Termin 1 untuk kontrak bertahap. Untuk VO, periksa relasi addendum dan penanda renewal atau transfer. Jalur online, termin lanjutan, dan perubahan kontrak dikecualikan.
- Mutasi pengajuan memakai `DB::transaction()` dan `lockForUpdate()` pada invoice. Baca ulang status serta revisi setelah lock. Pengajuan paralel untuk revisi yang sama menghasilkan satu pengajuan aktif. Keputusan ulang atas revisi yang sudah diproses tidak menulis keputusan kedua.
- Render menggunakan payload kanonik yang juga diverifikasi terhadap hash approval. Periksa kelayakan pada permintaan halaman dan pada endpoint PDF. Jika Finance sedang meninjau revisi lama, tolak approval dengan pesan untuk memuat ulang atau meminta pengajuan baru.
- Approval pratinjau hanya menulis metadata pengajuan. Terbitnya dokumen resmi, penomoran, token verifikasi, jadwal termin, dan alokasi PO tetap diproses oleh jalur settlement yang ada. Pada PO, snapshot dari record draf yang dibuat alur saat ini dipakai kembali tanpa membuat record kontrak tambahan.

## 3. Hak akses dan penyajian

| Aksi | Pemeriksaan di server |
| --- | --- |
| Ajukan | Role `admin`, `ScopesByLocation`, dan invoice di cabang aktor. Admin tanpa cabang ditolak. |
| Lihat status internal | Admin Cabang dalam scope lokasi. Finance dan Superadmin dapat melihat lintas cabang. |
| Buka PDF draf dari Manajemen Kontrak | Gunakan endpoint PDF internal. Finance dapat melihat pengajuan sebelum dan sesudah keputusan. Admin Cabang dapat melihat PDF setelah disetujui jika invoice berada di cabangnya. |
| Setujui atau tolak | Role `finance` secara eksplisit, termasuk pada akses URL langsung. |
| Buka PDF draf | Sesi terautentikasi di portal customer, kepemilikan invoice berdasarkan aturan pemilik transaksi yang sudah ada, kedua status masih `pending`, approval aktif, dan hash revisi cocok. Akun internal yang merupakan penyewa mengikuti pemeriksaan kepemilikan yang sama. |

Render PDF secara langsung dengan `Content-Disposition: inline` dan `Cache-Control: private, no-store`. Template mempertahankan blok tanda tangan penyewa dalam keadaan kosong dan referensi invoice. Watermark **DRAF · Menunggu Pembayaran** ditampilkan pada PDF dari portal customer. PDF dari panel Finance dan Admin Cabang disajikan tanpa watermark. Draf tidak memiliki penomoran resmi, QR publik, tanda tangan tersemat, atau e-meterai. Jalur preview resmi lama, tanda tangan, unduh resmi, dan perubahan dokumen wajib menolak akses ke kontrak awal manual yang masih `pending`. Pratinjau pending masuk ke modal PDF customer yang sudah ada dengan satu aksi **Pratinjau** dan badge **Draf · Menunggu Pembayaran**.

## 4. Task dan file

1. **Penyimpanan dan aturan pengajuan.** Tambah migrasi `database/migrations/2026_11_21_170000_add_contract_preview_to_invoices_table.php`, cast dan perlindungan serialisasi di `app/Models/Invoice.php`, serta `app/Services/ManualContractPreviewService.php` untuk kelayakan, revisi dokumen, status, dan riwayat. Verifikasi pengajuan ganda, penolakan, pengajuan ulang, dan approval kadaluwarsa di `tests/Feature/ManualContractPreviewTest.php`.
2. **Panel internal.** Tambah aksi di `app/Http/Controllers/Backend/Admin/InvoiceController.php` dan `routes/admin.php`. Pakai ulang detail invoice di `resources/views/layouts/admin/components/modal-invoice-detail.blade.php` dan state/tampilan di `resources/views/layouts/admin/management-invoice.blade.php`. Uji admin lintas cabang, admin tanpa cabang, Finance, Superadmin, customer dan request langsung. Pastikan pengajuan tetap terpisah dari approval pembayaran.
3. **PDF dan portal customer.** Tambah endpoint di `routes/web.php` dan kendali akses serta daftar pratinjau di `app/Http/Controllers/Booking/ContractController.php`. Gunakan modal dan kartu di `resources/views/layouts/dashboard/contract.blade.php`. Adaptasi rendering PO di `app/Services/PrivateOffice/DocumentService.php` dan guard akses di `app/Http/Controllers/PrivateOfficeLeaseController.php`, `app/Http/Controllers/Backend/Admin/ContractController.php`, serta middleware `ProtectPrivateOfficeDocuments`. Gunakan template PDF VO dan PO, termasuk layout PDF PO. Pindahkan perhitungan tanggal akhir dari listener settlement VO ke `DocumentHelperTrait` agar perhitungan periode draf dan kontrak resmi konsisten. Uji PDF sebelum dan sesudah approval, URL milik customer lain, blok tanda tangan kosong, watermark, cache privat, dan ketiadaan aksi selain pratinjau.
4. **Integrasi settlement dan regresi.** Di `tests/Feature/ManualContractPreviewTest.php`, uji VO dan PO Termin 1 dari `pending` sampai settlement dengan fixture bersama `tests/Support/ManualInvoiceTestCase.php`. Verifikasi pratinjau pending hilang, nomor resmi baru muncul setelah settlement, dan tidak ada kontrak atau alokasi PO ganda. Jalankan ulang `tests/Feature/ManualInvoiceBundlingTest.php`, `tests/Feature/CustomerContractRenewalPageTest.php`, dan `tests/PrivateOffice/LeaseWorkflowTest.php`. Uji lock pengajuan dan settlement pada MySQL testing memakai worker `tests/Support/private-office-settle-worker.php`, lalu verifikasi alur browser Admin → Finance → Customer untuk VO dan PO di staging.

Jalankan lint PHP dan build Vite untuk perubahan Blade, serta periksa tampilan desktop dan mobile. Migrasi hanya menambah kolom nullable. Rollback menghapus kolom beserta riwayat pengajuan yang tersimpan di dalamnya.

## 5. Jabatan penanggung jawab Virtual Office

**Status: Disetujui pada 21 November 2026.**

1. Pakai ulang input `manualForm.nama_lengkap` dan `manualForm.representative_position` di `resources/views/layouts/admin/components/modal-invoice-manual.blade.php`. Tampilkan jabatan untuk VO dan PO dengan validasi panjang 100 karakter. Nama tetap wajib dan jabatan opsional.
2. Tambahkan kolom nullable `transactions.representative_position` melalui `database/migrations/2026_11_21_171000_add_representative_position_to_transactions_table.php`. Validasi dan simpan dari jalur invoice manual Virtual Office di `app/Http/Controllers/Backend/Admin/InvoiceController.php` dan tambahkan field ke `app/Models/Transaction.php`. Private Office tetap memakai penyimpanan snapshot yang ada. Terapkan batasan akses cabang dan transaksi database yang sudah digunakan oleh aksi pembuatan invoice manual.
3. Gunakan jabatan yang tersimpan pada bagian Pihak Kedua di `resources/views/layouts/admin/virtual-office-pdf.blade.php`. Render sebagai teks dengan escaping Blade dan gunakan redaksi template yang sudah ada bila nilainya kosong. Sertakan jabatan nonkosong dalam hash isi VO saat `app/Services/ManualContractPreviewService.php` menilai revisi. Pertahankan hash terdahulu untuk VO yang jabatan penanggung jawabnya kosong.
4. Tambahkan regresi pada `tests/Feature/ManualContractPreviewTest.php` dan siapkan migrasi pada fixture `tests/Support/ManualInvoiceTestCase.php`. Uji penyimpanan, validasi panjang, PDF draf setelah persetujuan, keluaran kontrak setelah settlement, dan kompatibilitas dengan invoice sebelumnya yang belum mempunyai jabatan.

## 6. Pengajuan settlement setelah persetujuan pratinjau

**Status: Disetujui pada 21 November 2026.**

1. Di `app/Services/ManualContractPreviewService.php` dan `app/Http/Controllers/Backend/Admin/InvoiceController.php`, gunakan metadata pratinjau dan kolom status settlement yang sudah ada. Saat pengajuan pratinjau dimulai, pengajuan settlement sebelumnya tidak lagi dapat diproses. Setelah Finance menyetujui isi draf yang masih berlaku, Admin Cabang dapat membuat pengajuan settlement eksplisit dan server mencatat revisi pratinjau serta identitas pengajuan baru. Perubahan revisi membutuhkan pengajuan settlement baru. Riwayat invoice yang sudah settlement tidak diubah.
2. Terapkan pembatasan server pada approval settlement, perubahan status langsung, serta konfirmasi pembayaran PO di `app/Http/Controllers/PrivateOfficeLeaseController.php`. Periksa status pembayaran, role Finance, dan identitas pengajuan settlement yang cocok dengan revisi yang telah disetujui. Sinkronkan pengajuan dan keputusan dengan lock invoice serta perhatikan urutan lock transaksi dan alokasi PO. Pertahankan aturan akses cabang pada pengajuan. Batasi konfirmasi booking pada tipe layanan yang dikelola `ServiceConfirmationController`.
3. Di `resources/views/layouts/admin/components/modal-invoice-detail.blade.php` dan `resources/views/layouts/admin/management-invoice.blade.php`, bedakan label **Setujui Pratinjau**, **Ajukan Settlement**, dan **Setujui Settlement**. Hanya tampilkan aksi settlement yang diizinkan server. Setelah approval pratinjau, Admin Cabang melihat aksi pengajuan settlement terpisah. Finance memakai detail pengajuan untuk mengirim keputusan terkait pengajuan yang ditampilkan.
4. Di `tests/Feature/ManualContractPreviewTest.php`, uji VO dan PO hingga settlement, penolakan URL langsung sebelum pengajuan baru, revisi yang berubah, dan akses lintas cabang. Jalankan regresi alur settlement biasa dan termin PO, serta uji konkurensi antara persetujuan settlement dan pengajuan pratinjau.
