# Release checklist — Private Office contracts & addendums

Status saat ini: **NO-GO untuk production sampai seluruh checklist pra-rilis disetujui.** Kode/QA selesai, feature flag default nonaktif, migration belum diterapkan ke database kerja.

## 1. Approval sebelum rilis

- [ ] Product/operasional menyetujui flow customer, admin, termin, settlement pertama, renewal, dan addendum pindah unit.
- [ ] Legal menyetujui seluruh 18 pasal, template addendum renewal/transfer, identitas Pihak Pertama, pajak, denda, domisili, serta tanda tangan pejabat.
- [ ] Finance menyetujui prosedur paid-but-conflicted, zero-value transfer, bukti settlement manual, dan tidak adanya refund otomatis.
- [ ] Security/owner aplikasi menyetujui URL callback Midtrans dan akses storage privat.

## 2. Data dan backup

- [ ] Ambil backup database dan verifikasi restore pada environment terpisah.
- [ ] Salin storage kontrak/invoice dan verifikasi checksum sampel.
- [ ] Review 14 kelompok invoice duplikat pada laporan audit; jangan menjalankan migration hardening VO yang menghapus/menggabungkan data tanpa mapping Finance.
- [ ] Jalankan `php artisan po:audit` dan simpan output sebelum migration.

## 3. Migration terarah

- [ ] Pastikan aplikasi menggunakan commit/revision yang telah diuji.
- [ ] Jalankan hanya migration PO: `php artisan migrate --path=database/migrations/2026_10_28_100000_add_private_office_lease_workflow.php --force`.
- [ ] Jalankan `php artisan po:audit`; seluruh tabel PO harus `present`.
- [ ] Verifikasi FK/index dan insert/rollback transaksi sintetis pada staging.
- [ ] Jangan menjalankan `migrate:fresh`, rollback massal, atau migration destruktif VO sebagai bagian rilis PO.

## 4. Konfigurasi dan infrastruktur

- [ ] `PRIVATE_OFFICE_CONTRACTS_ENABLED=false` selama smoke test awal.
- [ ] `PRIVATE_OFFICE_NOTIFICATIONS_ENABLED=false` sampai konfigurasi mail/queue dan penerima pilot diverifikasi.
- [ ] Midtrans server/client key serta mode sandbox/production benar dan callback menunjuk `/midtrans/callback`.
- [ ] Disk `local` private dapat ditulis worker dan dibaca aplikasi; directory `private-office/` tidak dipublikasikan langsung.
- [ ] Queue worker dan scheduler `schedule:run` aktif; command `contracts:update-expired` terjadwal.
- [ ] Logging/alert untuk `po_processing_status=conflict`, delivery `unknown`, exception render, dan callback 403/422 tersedia.

## 5. Staging rehearsal

- [ ] Customer initial booking: pending tidak menahan unit; settlement pertama mengaktifkan seluruh periode.
- [ ] Admin initial invoice: admin cabang membuat, Finance mengonfirmasi, admin tidak dapat self-approve.
- [ ] Termin kedua: invoice baru, tidak membuat Contract/allocation baru.
- [ ] Renewal customer dan admin: Addendum, deposit nol, nomor berurutan, parent benar.
- [ ] Pindah unit: Addendum transfer, unit lama sampai H-1, unit baru sejak tanggal efektif.
- [ ] Dua settlement bersamaan: satu active, satu conflict, kedua pembayaran tercatat.
- [ ] TTD, re-sign, PDF final, salah versi/addendum, archive download, dan QR minimal.
- [ ] Cross-customer/cross-branch/direct legacy URL ditolak.
- [ ] VO regression smoke test pada booking, invoice, renewal, TTD, E-Materai, dan download.
- [ ] Render fixture dan satu dokumen pilot disetujui visual serta legal.

## 6. Pilot dan aktivasi

- [ ] Aktifkan `PRIVATE_OFFICE_CONTRACTS_ENABLED=true` hanya di staging/pilot yang disepakati, lalu clear config cache.
- [ ] Batasi pilot ke cabang/unit/customer yang ditentukan secara operasional.
- [ ] Pantau callback, conflict, invoice, allocation, versi dokumen, storage, queue, dan scheduler minimal satu siklus booking–renewal.
- [ ] Aktifkan notifikasi hanya setelah penerima/template diuji; job email mempunyai dedupe, WA otomatis tidak termasuk implementasi ini.

## 7. Rollback / recovery

1. Set `PRIVATE_OFFICE_CONTRACTS_ENABLED=false` dan clear config cache untuk menghentikan order baru.
2. Jangan menjalankan migration `down` jika sudah ada pembayaran/dokumen PO; tabel adalah histori bisnis.
3. Pertahankan callback agar pembayaran yang sudah terbit tetap tercatat, atau siapkan prosedur rekonsiliasi manual sebelum rollback aplikasi.
4. Pulihkan revision aplikasi sebelumnya tanpa menghapus tabel/file PO.
5. Jalankan `php artisan po:audit`; tangani dokumen berbayar tanpa allocation melalui review Finance dan opsi `--retry` bila unit masih tersedia.
6. Restore backup hanya sebagai keputusan incident recovery, bukan cara normal membatalkan rilis.

## Go / no-go

Go hanya jika bagian 1–5 lengkap, tidak ada konflik tanpa owner, template legal disetujui, dan rollback rehearsal berhasil. Aktivasi feature flag dan deployment memerlukan persetujuan terpisah dari implementasi ini.
