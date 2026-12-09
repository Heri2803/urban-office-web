# Keputusan implementasi Private Office

28 Oktober 2026. User mengotorisasi pelaksanaan langkah 1–28, tanpa deployment.

## Dikonfirmasi

- Customer booking langsung dan admin melalui invoice manual.
- Unit dialokasikan hanya saat settlement; pending tidak menahan unit.
- Settlement termin pertama mengaktifkan seluruh periode kontrak. Termin lanjutan adalah pembayaran pada dokumen yang sama.
- Renewal tidak menagih deposit.
- Pindah unit dari halaman kontrak, menghasilkan addendum perubahan unit, bukan kontrak baru.
- Nomor menggunakan order_id di depan dan SO di tengah sesuai pola VO.

## Default implementasi yang dapat ditinjau

- Durasi bulanan/tahunan, minimum satu bulan, maksimum 60 bulan; akhir bulan memakai no-overflow.
- Customer memakai harga aktif unit; admin bebas nominal positif sesuai permission existing. Termin admin berupa daftar jumlah/tanggal yang totalnya harus sama dengan sewa + deposit; customer dapat membagi nominal menjadi termin bulanan yang ditampilkan sebelum checkout.
- Renewal mulai setelah akhir periode sah sebelumnya; default H+1. Gap diperbolehkan jika tersedia.
- TTD hanya pada dokumen berbayar/aktif atau arsip sah, tidak pada draft pembayaran gagal.
- Pindah unit oleh admin, dalam cabang yang sama, tanggal efektif di dalam periode berjalan. Unit lama tetap dialokasikan sampai H-1; unit baru sampai akhir periode lama. Selisih biaya diisi eksplisit admin, tanpa deposit ulang. Nilai nol memerlukan konfirmasi Finance, bukan settlement palsu.
- Perubahan data final tidak menimpa arsip: versi dokumen dipertahankan dan PDF final baru harus cocok dengan versi saat ini.
- Tidak mengotomatisasi denda, pajak, refund, hak opsi, atau onboarding arsip fisik. Klausul mengacu contoh dengan nilai dinamis; penerbitan resmi tetap membutuhkan review bisnis.
- Invoice ganda historis hanya diaudit. Tidak menghapus atau menggabungkan data tanpa review konkret. Workflow baru memakai lock transaksi dan invoice kanonikal; constraint global ditunda jika data lama belum bersih.
- Tidak menjalankan blanket migrate karena migration pending existing mencakup penghapusan data. Migration PO dibuat additive dan diuji terisolasi.

Default ini bukan klaim bahwa seluruh klausul dan proses operasional telah disetujui user. Fitur berisiko tetap dapat dinonaktifkan melalui konfigurasi sampai pilot.
