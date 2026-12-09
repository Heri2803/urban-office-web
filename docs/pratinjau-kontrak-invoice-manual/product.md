# Pratinjau Kontrak dari Invoice Manual Pending

**Status: Disetujui pada 21 November 2026.**

## Tujuan

Customer dapat memeriksa isi kontrak sebelum membayar invoice manual setelah Finance menyetujui pengajuan pratinjau. Fitur berlaku untuk kontrak awal Virtual Office dan Private Office, termasuk invoice dengan bundling.

## Alur pengguna

1. Dari detail invoice manual berstatus `pending`, Admin Cabang memilih **Ajukan Pratinjau Kontrak** untuk invoice di cabangnya. Satu invoice memiliki paling banyak satu pengajuan aktif.
2. Finance meninjau pengajuan dan memilih **Setujui** atau **Tolak**. Jika ditolak, Admin Cabang dapat memperbaiki data lalu mengajukan ulang. Keputusan dan aktor dicatat pada riwayat.
3. Setelah disetujui, portal **Kontrak Saya** menampilkan dokumen kepada pemilik invoice dengan label **Draf · Menunggu Pembayaran** dan aksi **Pratinjau**. Dokumen menggunakan template layanan terkait, diberi watermark **DRAF**, dan menampilkan blok tanda tangan penyewa tanpa tanda tangan atau aksi untuk mengisinya. Aksi customer selama invoice masih `pending` terbatas pada pratinjau.
4. Jika data yang tampil di kontrak berubah, persetujuan pratinjau lama berakhir dan Admin Cabang mengajukan ulang. Jika invoice keluar dari status `pending`, akses pratinjau khusus ini ditutup.
5. Setelah transaksi awal mencapai `settlement`, atau Termin 1 untuk Private Office bertahap, kontrak resmi tampil melalui alur yang sudah ada. Entri pratinjau pending selesai sehingga customer melihat satu entri untuk transaksi tersebut.

## Hak akses

| Role | Akses |
| --- | --- |
| Admin Cabang | Mengajukan dan melihat status pengajuan invoice di cabangnya. |
| Finance | Menyetujui atau menolak pengajuan lintas cabang. |
| Superadmin | Melihat status pengajuan lintas cabang. |
| Pemilik invoice di portal customer | Membuka pratinjau yang telah disetujui untuk invoice miliknya, termasuk ketika akun pemilik memiliki role internal. |

Di Manajemen Kontrak, tab VO dan PO menampilkan draf dengan persetujuan yang masih berlaku pada bagian **Pratinjau Disetujui**. Finance dapat membuka PDF lintas cabang. Admin Cabang dapat membuka PDF yang sudah disetujui dari cabangnya. Setelah settlement, dokumen berpindah ke daftar kontrak sesuai statusnya.

PDF pratinjau di panel Finance dan Admin Cabang tampil tanpa watermark. Portal customer tetap menampilkan watermark **DRAF · Menunggu Pembayaran**, termasuk jika pemilik invoice memakai akun internal.

## Kriteria penerimaan

- Pengajuan pratinjau memiliki status sendiri dan approval Finance mempertahankan status invoice dan transaksi sebagai `pending`. Nomor kontrak resmi, aktivasi kontrak, dan alokasi ruangan tetap mengikuti settlement.
- Sebelum persetujuan Finance, dokumen tidak muncul di portal customer. Setelah disetujui, hanya pemilik invoice yang dapat membuka URL pratinjau, termasuk jika URL dibuka langsung. Akses lintas customer atau lintas cabang ditolak oleh server sesuai role.
- Saat masih `pending`, tampilan dan endpoint hanya menyediakan pratinjau. Tanda tangan, unduh dokumen resmi, e-meterai, dan perpanjangan baru mengikuti prasyarat kontrak resmi yang sudah berlaku.
- Pengajuan atau approval berulang untuk invoice yang sama menghasilkan satu pratinjau. Settlement menghasilkan satu kontrak resmi lewat alur yang berlaku.

## Batasan rilis

Rilis ini mencakup kontrak awal dari invoice manual. Checkout online, renewal, addendum, dan transfer ruangan mengikuti alur masing-masing. Notifikasi eksternal tidak termasuk dalam cakupan rilis ini.

## Jabatan penanggung jawab pada invoice manual Virtual Office

Pada pilihan Virtual Office, form menampilkan **Nama Lengkap / Penanggung Jawab** dan field opsional **Jabatan Penanggung Jawab**. Nama memakai field nama lengkap yang sudah ada. Jabatan dapat diisi, misalnya Direktur, Pemilik Usaha, atau Penyewa.

Nama dan jabatan yang diisi dipakai pada bagian Pihak Kedua di pratinjau dan kontrak resmi Virtual Office. Jika jabatan dikosongkan, template menggunakan sebutan yang berlaku untuk jenis badan usaha tersebut. Ketentuan pengajuan dan persetujuan Finance tetap berlaku.

## Pemisahan pengajuan pratinjau dan settlement

Untuk invoice manual yang diajukan melalui alur pratinjau, Finance terlebih dahulu menyetujui pratinjau sehingga customer dapat membaca draf sementara pembayaran tetap `pending`. Setelah pembayaran diterima, Admin Cabang mengirim pengajuan baru melalui **Ajukan Settlement**. Finance menyetujui pengajuan settlement tersebut untuk mengubah status pembayaran menjadi `settlement` dan menjalankan penerbitan kontrak resmi.

Pengajuan settlement yang otomatis muncul saat pembuatan invoice tidak dapat digunakan setelah alur pratinjau dimulai. Invoice manual yang tidak memakai alur pratinjau tetap memakai proses pembayaran yang berlaku.
