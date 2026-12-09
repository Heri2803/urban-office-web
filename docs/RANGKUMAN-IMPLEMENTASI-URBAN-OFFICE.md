# Rangkuman Implementasi Urban Office

- **Pembaruan dokumen** 23 November 2026
- **Cakupan** Invoice manual, bundling legalitas, pratinjau kontrak, dan deployment Virtual Office (VO) serta Private Office (PO).
- **Rilis yang diverifikasi** Commit `9d432c9` dari PR #22, dideploy ke staging dan production pada 21 November 2026. [PR #22](https://github.com/Urban-Office/urban-office-booking/pull/22) · [Deploy Staging #20](https://github.com/Urban-Office/urban-office-booking/actions/runs/44901440497) · [Deploy Production #15](https://github.com/Urban-Office/urban-office-booking/actions/runs/44904854173)

## Fitur yang diimplementasikan

| Fitur | Hasil |
| --- | --- |
| Bundling legalitas pada invoice manual | Berlaku untuk VO dan kontrak awal PO bulanan atau tahunan. Invoice dan PDF merinci biaya sewa, jasa legalitas, dan deposit. Jika PO memakai termin, cicilan dihitung dari sewa. Biaya legalitas dan deposit ditagihkan penuh pada Termin 1. |
| Rekanan notaris | Admin dapat memilih pengerjaan melalui rekanan yang disetujui atau secara internal. Order yang memilih rekanan diteruskan ke portal rekanan setelah settlement. |
| Katalog tarif legalitas | Finance dan Superadmin dapat menambah atau mengubah layanan, mengatur tarif dan status aktif, serta menentukan layanan yang tersedia pada invoice manual. Admin Cabang dapat memilih layanan yang tersedia saat membuat invoice di cabangnya. |
| Jabatan penanggung jawab VO | Form invoice manual memakai field nama yang sudah ada dan menambahkan jabatan opsional. Jabatan yang diisi tersimpan di transaksi dan muncul pada bagian Pihak Kedua di PDF pratinjau serta kontrak resmi. Jika kosong, template memakai sebutan bawaan sesuai jenis badan usaha. |
| Pratinjau kontrak invoice pending | Admin Cabang mengajukan pratinjau setelah invoice dibuat. Finance meninjau dan menyetujui atau menolak. Draf yang disetujui muncul di tab VO atau PO pada **Manajemen Kontrak** dan pada **Kontrak Saya** untuk pemilik invoice. |
| Penyajian PDF draf | Panel Finance dan Admin Cabang menampilkan PDF tanpa watermark. Portal customer menampilkan watermark **DRAF · Menunggu Pembayaran**, termasuk ketika pemilik invoice menggunakan akun internal. PDF draf memakai referensi invoice, mempertahankan blok tanda tangan kosong, dan tidak memuat nomor kontrak resmi, QR verifikasi, atau e-meterai. |

## Alur dari invoice hingga kontrak resmi

1. **Buat invoice manual.** Admin Cabang atau Finance mengisi invoice VO atau PO. Admin Cabang dapat mengajukan pratinjau untuk invoice berstatus `pending` di cabangnya, termasuk invoice yang dibuat oleh Finance.
2. **Setujui pratinjau.** Finance membuka **Pengajuan Pratinjau** dan memilih **Setujui Pratinjau** atau **Tolak Pratinjau**. Persetujuan membuka akses baca bagi pemilik invoice. Invoice dan transaksi tetap `pending`. Jika isi dokumen berubah, Admin Cabang mengajukan revisi untuk ditinjau kembali.
3. **Ajukan settlement setelah pembayaran.** Admin Cabang memilih **Ajukan Settlement** pada detail invoice. Untuk invoice yang memakai pratinjau, antrean settlement sebelumnya tidak dapat diproses dan pengajuan baru harus terkait dengan revisi yang disetujui.
4. **Setujui settlement.** Finance membuka **Persetujuan Settlement → Detail → Setujui Settlement**. Status berubah menjadi `settlement`, draf pratinjau keluar dari daftar, dan kontrak resmi diproses melalui alur penerbitan yang berlaku. Pada PO bertahap, settlement Termin 1 mengaktifkan kontrak dan mengalokasikan unit.

Akses pratinjau customer mengikuti kepemilikan transaksi. Akses Admin Cabang dibatasi ke cabangnya. Selama invoice masih `pending`, aksi tanda tangan, unduh resmi, dan e-meterai untuk draf diblokir di server. Kontrak yang sudah settlement tetap mengikuti alur penandatanganan dan e-meterai yang berlaku.

## Perbaikan yang menyertai rilis

| PR | Perubahan |
| --- | --- |
| [#18](https://github.com/Urban-Office/urban-office-booking/pull/18) | Bundling invoice manual VO/PO dan manajemen katalog tarif legalitas. |
| [#19](https://github.com/Urban-Office/urban-office-booking/pull/19) | Workflow staging mencari hasil CI berdasarkan SHA yang tepat sebelum deploy. |
| [#20](https://github.com/Urban-Office/urban-office-booking/pull/20) | Approval invoice VO tetap berjalan saat konfigurasi notifikasi WhatsApp belum lengkap. |
| [#21](https://github.com/Urban-Office/urban-office-booking/pull/21) | Badge jadwal terisi PO mengikuti periode pilihan. Setelah tanggal mulai dipilih, peringatan mengikuti hasil pemeriksaan bentrok. |
| [#22](https://github.com/Urban-Office/urban-office-booking/pull/22) | Pratinjau kontrak pending, dua persetujuan terpisah, daftar draf admin dan customer, serta jabatan penanggung jawab VO. |

Alur pratinjau memakai ulang tabel invoice, transaksi, snapshot PO, template PDF, dan penampil PDF. Rilis pratinjau menambah dua kolom opsional, yaitu `invoices.contract_preview` untuk status dan riwayat pengajuan serta `transactions.representative_position` untuk jabatan VO.

## Pengujian dan deployment

| Pemeriksaan | Hasil yang tercatat |
| --- | --- |
| Verifikasi lokal | Tes fitur invoice dan kontrak, akses pemilik dan cabang, penolakan settlement prematur, PDF VO/PO, bundling, booking, perpanjangan, termin PO, tiga tes konkurensi MySQL, dan build Vite lulus. |
| Uji manual staging yang dilaporkan | VO dengan bundling berhasil diproses. PO dua termin berhasil sampai pelunasan kedua, dengan status **Semua Termin Lunas (2/2)** dan PDF Termin 2 berstatus **Settlement**. |
| Staging rilis pratinjau | CI, Staging Preflight, migrasi, dan smoke test workflow lulus untuk `9d432c9`. [Deploy Staging #20](https://github.com/Urban-Office/urban-office-booking/actions/runs/44901440497) |
| Production rilis pratinjau | Preflight, dry run, backup dan uji restore terisolasi, checkpoint backup final, serta migrasi lulus. Smoke test HTTP memastikan beranda dan login merespons HTTP 200, serta halaman kontrak meminta login. [Deploy Production #15](https://github.com/Urban-Office/urban-office-booking/actions/runs/44904854173) |

Pengujian manual lewat browser terhadap alur pratinjau lengkap setelah deploy staging belum tercatat di sesi ini. Verifikasi production yang dilakukan sebatas smoke test HTTP. Belum ada transaksi live yang dipakai untuk menguji rangkaian pengajuan, persetujuan pratinjau, dan settlement di production.

## Dokumen rujukan

- [Spesifikasi bundling invoice manual](bundling-invoice-manual/product.md)
- [Spesifikasi katalog tarif layanan legalitas](tarif-layanan-legalitas-finance/product.md)
- [Spesifikasi pratinjau kontrak](pratinjau-kontrak-invoice-manual/product.md)
- [PRD pratinjau kontrak dan settlement](pratinjau-kontrak-invoice-manual/PRD.md)
- [Prosedur pemulihan production](PRODUCTION-ROLLBACK.md)
