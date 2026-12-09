# Product Specification — Cafe Purchasing, Resep (Sisa Porsi Otomatis), & Antrean Dapur

**Status:** Draft (Menunggu Persetujuan User)  
**Tanggal:** 24 November 2026  
**Repositori:** `web-app-urbanoffice`

---

## 1. Latar Belakang & Tujuan Bisnis
Modul Cafe & F&B saat ini sudah mendukung browsing *Guest-First*, checkout Midtrans Snap real-time, isolasi menu per cabang, dan tab daftar pesanan masuk. Agar operasional harian barista/admin cabang dan kontrol stok Finance berjalan akurat tanpa aplikasi POS terpisah, dibutuhkan 3 peningkatan utama:
1. **Purchasing & Stok Bahan Baku per Cabang:** Mencatat belanja bahan baku masuk (dan penyesuaian/opname ringan) sehingga saldo bahan baku per cabang terpantau real-time.
2. **Resep Menu (*Bill of Materials*) & Estimasi Sisa Porsi:** Menghubungkan setiap menu Cafe ke takaran bahan bakunya, menghitung otomatis sisa porsi per cabang, memotong stok otomatis saat pesanan lunas (`settlement`), menampilkan badge peringatan stok menipis, serta mengunci menu menjadi **Habis / Sold Out** di sisi customer jika sisa porsi mencapai `0`.
3. **Antrean Proses Pesanan Dapur (Kitchen Queue):** Memisahkan pesanan lunas menjadi **Belum Diproses**, **Sedang Diproses**, dan **Selesai** agar barista/admin cabang tidak bingung membedakan pesanan baru dengan pesanan yang sudah dibuat/diantar.

*(Bonus perbaikan UX minor: menyembunyikan tombol `Ubah Jadwal` & `Perpanjang Sewa` pada kartu `Cafe Order` di halaman Riwayat Pemesanan customer.)*

---

## 2. Persona & Matriks Hak Akses

| Fitur / Aksi | Customer / Guest | Admin Cabang (`admin`) | Finance & Superadmin |
|---|---|---|---|
| Lihat katalog Cafe (otomatis *Sold Out* jika sisa porsi = 0) | Ya | Ya (via portal) | Ya (via portal) |
| Lihat & kelola Master Bahan Baku | Tidak | Tambah bahan / lihat master | Penuh (semua bahan) |
| Input Purchasing (stok masuk) & Opname Stok | Tidak | Hanya cabangnya sendiri | Semua cabang |
| Kelola Resep Menu Cabang Sendiri | Tidak | Ya (hanya cabangnya) | Ya (semua cabang) |
| Kelola Resep Menu Global (`location_id = null`) | Tidak | Read-Only (403 bila ubah) | Ya (1 resep standar pusat) |
| Proses Antrean Dapur (`Belum Diproses` → `Diproses` → `Selesai`) | Tidak | Hanya pesanan cabangnya | Semua cabang |

---

## 3. Alur Pengguna (*User Journey*)

### A. Finance / Admin — Purchasing & Bahan Baku
1. Buka `/admin/cafe-menu` → klik tab **Purchasing & Stok Bahan**.
2. Pilih/buat **Master Bahan Baku** (nama, satuan dasar `gram`/`ml`/`pcs`, batas peringatan stok menipis).
3. Input **Belanja / Purchasing** (cabang, bahan, jumlah masuk, total biaya beli, supplier/catatan) → saldo stok cabang langsung bertambah.
4. Bahan dengan stok `<= 0` menampilkan badge merah **`Habis`**, dan bahan dengan `0 < stok <= batas menipis` menampilkan badge kuning **`Hampir Habis`**.

### B. Finance / Admin — Resep Menu & Sisa Porsi
1. Buka tab **Katalog Menu & Sakelar** → klik tombol **Atur Resep** pada kartu menu.
2. Tambahkan daftar bahan baku & takaran per 1 porsi (misal `18 gram` Espresso, `150 ml` Susu, `1 pcs` Cup).
   - Menu Global memakai **1 resep standar pusat** (dikelola Finance); sisa porsinya dihitung otomatis terhadap saldo stok bahan di masing-masing cabang.
   - Menu yang belum diatur resepnya tetap beroperasi normal secara manual tanpa batasan porsi.
3. Pada kartu menu Admin tampil badge otomatis:
   - **`Sisa X porsi`** (hijau) jika aman,
   - **`Hampir Habis (Sisa X porsi)`** (kuning/amber) jika `1 <= X <= 5` atau ada bahan resep yang menipis,
   - **`Stok Habis (0 porsi)`** (merah) jika `X = 0`.

### C. Customer — Katalog & Checkout
1. Jika sebuah menu memiliki resep dan sisa porsi di cabang terpilih adalah `0`, kartu menu otomatis tampil **Habis / Sold Out** dan tombol `+ Tambah` terkunci.
2. Saat checkout (`POST /dashboard/cafe/checkout`), server memvalidasi total kebutuhan setiap bahan baku di seluruh item keranjang terhadap stok cabang. Jika tidak mencukupi (termasuk jika 2 menu berbagi bahan yang sama), checkout ditolak dengan pesan ramah (`422`).
3. Begitu pembayaran **Lunas (`settlement`)** via Midtrans, stok bahan baku cabang otomatis terpotong sesuai resep × qty (idempoten, tidak pernah terpotong 2 kali) dan pesanan langsung masuk antrean **Belum Diproses**.

### D. Barista / Admin — Antrean Dapur ("Pesanan Cafe Masuk")
1. Tab **Pesanan Cafe Masuk** memisahkan:
   - **Belum Diproses** (pesanan `settlement` baru) → tombol **Proses Pesanan**,
   - **Sedang Diproses** → tombol **Tandai Selesai**,
   - **Selesai / Diantar** (arsip tuntas),
   - **Menunggu Bayar (Pending)** (terpisah agar barista tidak membuat pesanan yang belum lunas).

---

## 4. Batasan Ruang Lingkup (*Scope*)
### In-Scope (Dikerjakan Sekarang)
- Skema database ramping: `cafe_ingredients`, `cafe_ingredient_stocks`, `cafe_stock_movements` (gabungan Purchasing, Opname, & Auto-Deduction), `cafe_menu_recipes`, serta 1 kolom `cafe_kitchen_status` pada `transactions`.
- Service terpusat `CafeInventoryService` untuk kalkulasi sisa porsi, deteksi low-stock, validasi keranjang checkout, dan pemotongan stok atomik saat settlement.
- Listener `DeductCafeStockOnSettlement` pada event `TransactionSettled`.
- UI Tab **Purchasing & Stok Bahan**, Modal **Atur Resep**, Badge Sisa Porsi & Low-Stock, serta Section Status Dapur di `/admin/cafe-menu`.
- Auto Sold-Out & validasi stok di `/dashboard/cafe`, plus penyembunyian tombol `Ubah Jadwal` & `Perpanjang Sewa` untuk `Cafe Order` di `/dashboard/history`.
- Feature Tests lengkap (isolasi cabang 403, resep global multi-cabang, auto sold-out, idempotensi potong stok saat webhook ganda, dan transisi status dapur).

### Out-of-Scope (Ditunda)
- Konversi multi-satuan otomatis bertingkat (misal 1 karton = 12 botol = 12.000 ml — sementara input langsung dalam satuan dasar bahan `gram`/`ml`/`pcs`).
- Laporan laba rugi HPP bulanan / export Excel akuntansi purchasing.
- Notifikasi suara / WebSocket realtime dapur atau cetak struk thermal.
