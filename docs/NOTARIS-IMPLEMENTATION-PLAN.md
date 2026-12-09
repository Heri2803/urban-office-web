# 🏛️ Rancangan Role Notaris — Urban Office

## Konteks Bisnis

Urban Office menyediakan layanan **Virtual Office (VO)** di mana pelanggan menyewa alamat bisnis untuk keperluan legalitas perusahaan. Dalam praktik bisnis VO di Indonesia, pelanggan VO **sangat sering** membutuhkan jasa notaris untuk:

1. **Pembuatan Akta Pendirian** (PT, CV, Firma, Yayasan)
2. **Perubahan Akta** (perubahan direksi, alamat, modal, dll)
3. **Surat Keterangan Domisili Usaha** (SKDU) — *sudah ada di sistem sebagai `SuratDomisili`*
4. **Pengesahan SK Kemenkumham** (AHU Online)
5. **Legalisasi dokumen** dan pengurusan perizinan (NIB/SIUP via OSS)

Saat ini, Urban Office **belum memiliki mekanisme** untuk menghubungkan pelanggan VO dengan notaris rekanan. Proses dilakukan secara manual di luar sistem (via WhatsApp/telepon), tanpa pelacakan status, pembayaran, maupun pencatatan komisi.

## User Review Required

> [!CAUTION]
> **JANGAN EKSEKUSI APAPUN KE KODE ATAU DATABASE**
> Pengguna secara tegas menginstruksikan untuk **tidak mengeksekusi apapun** ke dalam kode program, migrasi database, atau sistem live. Dokumen ini murni berfungsi sebagai perencanaan teknis dan bisnis.

> [!IMPORTANT]
> **Status Model Pembagian Hasil: FINAL & DISETUJUI**
> - Telah disepakati model pembagian hasil berbasis **Dekomposisi Nilai Dinamis** dengan 7 skenario kasus bisnis (Case 1 s.d. Case 7), meliputi:
>   1. Layanan Standalone (Halal/Legalitas tanpa VO) → Murni Notaris & Urban Office.
>   2. Standalone di Cabang Mitra → Menggunakan **Kode Referral Mitra** (Opsi B: Mitra dapat referral fee jika membantu).
>   3. Paket Bundling di Cabang Sendiri → Dekomposisi 2 Pos (VO ke Urban, Legalitas ke Notaris + Margin Urban).
>   4. Paket Bundling di Cabang Mitra → Dekomposisi Terisolasi 3 Pihak (VO dibagi Mitra & Urban; Legalitas dibagi Notaris & Urban).
>   5. Notaris Membawa Klien Bundling → Notaris mendapat fee jasa + **Bonus Referral Sewa VO**.
>   6. Subsidi Diskon/Promo → Mendukung **Tipe A (Ditanggung Urban)** dan **Tipe B (Ditanggung Notaris)**.
>   7. Passthrough Biaya Resmi Pemerintah/PNBP/Halal LPH.
> - Persentase komisi bersifat dinamis per PKS/Profil Notaris (diinput oleh Superadmin/Finance, bukan hardcode 80:20).

---

## 1. Posisi Notaris dalam Ekosistem Urban Office

```mermaid
graph TB
    subgraph "Pengguna Sistem"
        C[👤 Customer]
        A[🏢 Admin Cabang]
        F[💰 Finance]
        SA[👑 Superadmin]
        M[🤝 Mitra]
        N[🏛️ Notaris]
    end
    
    subgraph "Flow Utama"
        C -->|1. Pilih Layanan / Bundling| T[📋 Transaksi / Request]
        T -->|2. Bayar via Midtrans Website| SETT[💳 Settlement Midtrans]
        SETT -->|3. Assign ke Notaris| N[🏛️ Notaris Rekanan]
        N -->|4. Proses & Upload Dokumen| D[📄 Dokumen Jadi]
        D -->|5. Customer Unduh| C
        D -->|6. Verifikasi Selesai| F[💰 Finance]
        F -->|7. Pencairan Komisi %| KOM[💵 NotarisPayout]
    end
```

### Analogi dengan Role Mitra yang Sudah Ada

| Aspek | Mitra (Existing) | Notaris (Baru) |
|---|---|---|
| **Relasi ke Urban** | Partner pemilik properti | Partner penyedia jasa hukum |
| **Data Profil** | KTP, NIK, alamat properti, foto | KTP, NIK, nomor SK Notaris, wilayah kerja |
| **Status Approval** | `pending → approved` | `pending → approved` |
| **Pendapatan** | Revenue share % dari sewa | Fee per-layanan (tarif tetap / negosiasi) |
| **Pencairan** | `MitraPayout` | `NotarisPayout` (pola serupa) |
| **Middleware** | `CheckMitraAccess` | `CheckNotarisAccess` |
| **Panel** | `/mitrapanel/*` | `/notarispanel/*` |

### 1.2 Strategi Kemitraan: Fase 1 (Model Rekanan Terpusat / Centralized Network)

Berdasarkan keputusan strategis *Business Development*, sistem menerapkan **Fase 1 (Model Rekanan Terpusat)**:

1. **Rekanan Terpusat (Dikurasi oleh Urban Office):**
   - Urban Office menyeleksi, meng-hire/onboard, dan mengontrol seluruh Notaris Rekanan secara terpusat untuk meng-cover seluruh cabang.
   - **Tujuan Utama:** Menjaga keseragaman kualitas dokumen hukum, kepatuhan SLA pengerjaan (misal 7–14 hari kerja), dan perlindungan reputasi brand Urban Office.
   - Mengingat perizinan usaha (AHU Kemenkumham, OSS-RBA, dan SIHALAL) saat ini mayoritas telah berbasis online (*borderless*), Notaris rekanan terpusat dapat memproses dokumen customer dari cabang mana pun.

2. **Peran Mitra Cabang di Fase 1 (Referral Partner Tanpa Beban Operasional):**
   - Mitra pemilik gedung cabang **tidak mengelola notaris sendiri**, melainkan berperan sebagai *Referral Partner*.
   - Jika ada tamu/klien walk-in di cabang mitra yang ingin mengurus jasa notaris/halal, Mitra cukup mengarahkan klien menggunakan **Kode Referral Mitra** untuk memperoleh *Referral Fee* bersih (misal 5% atau nominal flat) tanpa menanggung risiko hukum maupun operasional pekerjaan notaris.

3. **Ketentuan Penggunaan Alamat Cabang oleh Notaris Rekanan:**
   - Jika Notaris rekanan ingin menggunakan alamat cabang Urban Office sebagai alamat kantor perwakilan, domisili, atau korespondensinya, **Notaris wajib berlangganan sewa Virtual Office (VO) reguler** seperti halnya tenant pada umumnya (tidak ada skema barter sewa gratis).

4. **Roadmap Fase 2 (Masa Depan — Opsional):**
   - Model "Mitra Membawa Notaris Sendiri" disimpan sebagai opsi masa depan, yang hanya akan dibuka jika Mitra tersebut berbadan hukum kantor hukum/notaris resmi dan bersedia menandatangani pakta integritas SLA ketat dari Urban Office.

---


## 2. Entitas & Jenis Layanan Notaris

### 2.1 Konsep: Paket Bundling VO + Legalitas

Berdasarkan layanan yang **sudah dipasarkan** di website Urban Office (menu *Layanan Bisnis*), layanan notaris bukan berdiri sendiri — melainkan **paket bundling** antara **sewa Virtual Office** dan **pengurusan legalitas perusahaan**. Ini menjadi proposisi nilai utama Urban Office: *"Sewa alamat VO sekaligus urus legalitas, satu atap."*

```mermaid
graph TB
    subgraph "Paket Bundling VO + Legalitas"
        PKG1["📦 Perusahaan Perorangan + VO"]
        PKG2["📦 Pendirian PT + VO"]
        PKG3["📦 Pendirian CV + VO"]
        PKG4["📦 Pendirian PMA + VO"]
    end
    subgraph "Layanan Standalone (Tanpa VO)"
        SVC1["🔄 Perizinan & Perubahan Perusahaan"]
        SVC2["🧮 Pajak & Akunting"]
    end
    subgraph "Komponen Internal"
        VO["🏢 Sewa Virtual Office<br/>(Transaction + Contract)"]
        NOT["🏛️ Jasa Notaris/Legal<br/>(NotarisServiceRequest)"]
        TAX["📊 Jasa Akunting/Pajak<br/>(NotarisServiceRequest)"]
    end
    PKG1 --> VO
    PKG1 --> NOT
    PKG2 --> VO
    PKG2 --> NOT
    PKG3 --> VO
    PKG3 --> NOT
    PKG4 --> VO
    PKG4 --> NOT
    SVC1 --> NOT
    SVC2 --> TAX
```

### 2.2 Katalog Layanan (`notaris_services`)

#### A. Paket Bundling (VO + Legalitas) — Menciptakan Transaksi VO + Request Notaris Sekaligus

| Kode | Nama Layanan | Kategori | Isi Paket | Estimasi Waktu | Kisaran Tarif (VO + Legal) |
|---|---|---|---|---|---|
| `perorangan_vo` | Perusahaan Perorangan + VO | Bundling | Sewa VO + Pendaftaran usaha perorangan + NIB/IUMK | 5–10 hari kerja | Rp 2.500.000 – 4.500.000 |
| `pendirian_pt_vo` | Pendirian PT + VO | Bundling | Sewa VO + Akta Pendirian PT + SK Kemenkumham + NIB OSS + NPWP Badan | 14–30 hari kerja | Rp 7.000.000 – 15.000.000 |
| `pendirian_cv_vo` | Pendirian CV + VO | Bundling | Sewa VO + Akta Pendirian CV + Pendaftaran Pengadilan + NIB | 10–21 hari kerja | Rp 4.000.000 – 8.000.000 |
| `pendirian_pma_vo` | Pendirian PMA + VO | Bundling | Sewa VO + Akta Pendirian PT PMA + SK Kemenkumham + Izin Investasi (BKPM/OSS) + NIB | 21–45 hari kerja | Rp 15.000.000 – 35.000.000 |

#### B. Layanan Standalone (Tanpa VO / Customer VO Existing)

| Kode | Nama Layanan | Kategori | Deskripsi | Estimasi Waktu | Kisaran Tarif |
|---|---|---|---|---|---|
| `sertifikasi_halal` | Sertifikasi Halal (BPJPH / LPH) | Perizinan | Pendaftaran SIHALAL, pendampingan audit LPH, sidang fatwa MUI, terbit sertifikat halal resmi | 14–45 hari kerja | Rp 2.500.000 – 6.000.000 |
| `izin_pirt` | Izin Edar PIRT (Pangan Industri Rumah Tangga) | Perizinan | Sertifikat Penyuluhan Keamanan Pangan (PKP), uji sampel Dinkes, penerbitan SPP-PIRT OSS | 7–21 hari kerja | Rp 1.500.000 – 3.500.000 |
| `izin_bpom` | Izin Edar BPOM (MD / TR / NA) | Perizinan | Pengurusan izin edar e-BPOM untuk pangan olahan, kosmetik, atau obat tradisional | 30–90 hari kerja | Rp 5.000.000 – 20.000.000 |
| `nib_oss` | Pengurusan NIB OSS-RBA | Perizinan | Nomor Induk Berusaha, penetapan KBLI, verifikasi izin usaha dasar hingga komersial | 3–7 hari kerja | Rp 750.000 – 1.500.000 |
| `perizinan_perubahan` | Perizinan & Perubahan Perusahaan | Perizinan | Perubahan akta (direksi, alamat, modal), perpanjangan izin, perubahan NIB/SIUP, SKDU | 7–21 hari kerja | Rp 2.000.000 – 7.000.000 |
| `akta_perubahan` | Perubahan Akta Notaris | Akta | Perubahan anggaran dasar/rumah tangga PT/CV | 7–14 hari kerja | Rp 2.000.000 – 5.000.000 |
| `sk_kemenkumham` | Pengesahan SK Kemenkumham | Perizinan | Pengesahan/penerimaan perubahan di AHU Online | 7–21 hari kerja | Rp 1.000.000 – 2.500.000 |
| `skdu` | Surat Keterangan Domisili Usaha | Surat | SKDU untuk perusahaan penyewa VO *(sudah ada di sistem sebagai `SuratDomisili`)* | 1–3 hari kerja | Rp 500.000 – 1.000.000 |
| `legalisasi` | Legalisasi Dokumen | Dokumen | Legalisir / waarmerking dokumen resmi oleh notaris | 1–3 hari kerja | Rp 200.000 – 500.000 |
| `pajak_akunting` | Pajak & Akunting | Pajak | Laporan pajak bulanan/tahunan (SPT), pembukuan, konsultasi pajak | Bulanan / per-laporan | Rp 500.000 – 3.000.000/bulan |
| `layanan_lain` | Layanan Lainnya | Custom | Konsultasi hukum, pengurusan izin khusus, dll | Variabel | Negosiasi |

> [!NOTE]
> **Paket Bundling vs Standalone:** Saat customer memilih paket bundling (misal "Pendirian PT + VO"), sistem akan membuat **dua entitas sekaligus**: (1) Transaksi VO (booking sewa alamat) dan (2) NotarisServiceRequest (pengurusan legalitas). Keduanya saling terhubung via `contract_id`. Sedangkan layanan standalone hanya membuat NotarisServiceRequest tanpa transaksi VO baru.

### 2.3 Model Pembagian Hasil & Penanganan Kasus Bisnis (Final)

> [!NOTE]
> **Prinsip Dasar Fleksibilitas Komisi:**
> Pembagian hasil **TIDAK di-hardcode (misal 80:20)** di dalam kode program. Besaran persentase komisi bersifat **dinamis** berdasarkan kesepakatan Perjanjian Kerja Sama (PKS) yang disimpan pada profil masing-masing notaris (`notaris_profiles.fee_share`) dan dapat disesuaikan per jenis layanan atau di-override oleh Finance pada order tertentu.

---

#### A. Mekanisme Dekomposisi Komponen Harga (Paket Bundling)

Ketika customer membeli paket bundling seperti **"Pendirian PT + VO"** seharga misal **Rp 9.000.000**, terdapat 2 nilai produk berbeda penyedia jasanya:
1. **Layanan Sewa Virtual Office (Alamat & Fasilitas Cabang)**: Disediakan oleh Urban Office atau Mitra pemilik gedung cabang.
2. **Layanan Legalitas (Akta, SK, NIB, Sertifikasi Halal, dll)**: Dikerjakan oleh Notaris Rekanan.

```mermaid
graph TB
    subgraph "Paket Bundling: Pendirian PT + VO (Contoh: Rp 9.000.000)"
        TOT["Total Pembayaran Customer<br/><b>Rp 9.000.000</b>"]
    end

    subgraph "Dekomposisi Nilai Transaksi"
        TOT --> VO["🏢 <b>Komponen Sewa VO</b><br/>Nilai: Rp 3.500.000<br/><i>(Masuk transaksi & kontrak VO)</i>"]
        TOT --> LEG["⚖️ <b>Komponen Jasa Legalitas</b><br/>Nilai: Rp 5.500.000<br/><i>(Masuk NotarisServiceRequest)</i>"]
    end

    subgraph "Distribusi Komponen VO"
        VO --> VO_SPLIT["Urban Office / Mitra Cabang<br/>Dibagi sesuai PKS Mitra Cabang<br/><i>(Notaris: 0%)</i>"]
    end

    subgraph "Distribusi Komponen Legalitas"
        LEG --> NOT_FEE["🏛️ <b>Fee Notaris (Sesuai PKS Notaris, misal 80%)</b><br/>Rp 4.400.000<br/><i>(Masuk NotarisPayout saat selesai)</i>"]
        LEG --> URB_FEE["🏢 <b>Margin Urban Office (misal 20%)</b><br/>Rp 1.100.000<br/><i>(Brokerage / Platform Fee)</i>"]
    end
```

---

#### B. Pembedahan 8 Skenario Kasus Bisnis (Detail Cases)

##### CASE 1: Layanan Standalone Murni (Tanpa Sewa VO) — Contoh: Sertifikasi Halal
- **Kondisi:** Customer hanya mengurus jasa legalitas/halal murni secara online tanpa sewa Virtual Office baru.
- **Pembagian Hasil:**
  - **Notaris:** Menerima fee jasa profesional sesuai PKS profil notaris (misal: 75% atau 80%).
  - **Urban Office:** Menerima margin platform/broker (misal: 25% atau 20%).
  - **Mitra Cabang:** **Rp 0 (0%)** — Mitra gedung tidak berhak memotong karena tidak ada fasilitas sewa gedung yang digunakan.
- **Simulasi (Total Rp 4.000.000, PKS 75:25):** Notaris = Rp 3.000.000, Urban Office = Rp 1.000.000, Mitra = Rp 0.

---

##### CASE 2: Layanan Standalone di Cabang Milik Mitra (Dukungan Kode Referral Mitra — Opsi B)
- **Kondisi:** Customer datang langsung (*walk-in*) ke kantor cabang milik Mitra, atau Mitra merekomendasikan klien untuk mengurus notaris/halal.
- **Mekanisme Kode Referral:**
  - Mitra cabang memiliki **Kode Referral Mitra** unik (misal: `REF-MITRA-BSD`).
  - **Jika transaksi memakai Kode Referral Mitra:**
    - Notaris tetap menerima fee jasa penuh sesuai PKS (misal 75%).
    - Urban Office **menyisihkan sebagian margin platformnya** (misal 5% atau nominal flat Rp 200.000) sebagai **Referral Fee** ke rekening/payout Mitra tersebut (`mitra_payouts`).
    - Urban Office menerima sisa margin bersih (misal 20%).
  - **Jika transaksi TANPA Kode Referral Mitra:**
    - Mitra menerima **Rp 0**, dan Urban Office menikmati margin platform utuh (25%).

---

##### CASE 3: Paket Bundling (VO + Legalitas) di Cabang Milik Sendiri
- **Kondisi:** Customer membeli paket bundling di cabang internal Urban Office (bukan gedung mitra).
- **Pembagian Hasil:**
  - **Komponen Sewa VO:** 100% hak milik Urban Office.
  - **Komponen Jasa Notaris:** Dibagi antara Notaris (misal 80%) dan Urban Office (20%).

---

##### CASE 4: Paket Bundling di Cabang Milik Mitra (Dekomposisi Terisolasi 3 Pihak)
- **Kondisi:** Customer membeli paket bundling *"Pendirian PT + VO"* seharga Rp 9.000.000 dengan lokasi cabang milik Mitra (di mana Mitra punya bagi hasil sewa gedung 70% Mitra : 30% Urban).
- **Aturan Isolasi Protektif:**
  1. **Komponen Sewa VO (Rp 3.500.000):**
     - Dibagi antara Mitra (70% = Rp 2.450.000) dan Urban Office (30% = Rp 1.050.000).
     - Notaris berhak **Rp 0** dari pos ini.
  2. **Komponen Jasa Notaris (Rp 5.500.000):**
     - Dibagi antara Notaris (80% = Rp 4.400.000) dan Urban Office (20% = Rp 1.100.000).
     - Mitra cabang berhak **Rp 0** dari pos ini.
- **Rekap Penerimaan:** Notaris = Rp 4.400.000 | Mitra = Rp 2.450.000 | Urban Office = Rp 2.150.000 *(Total klop 100%: Rp 9.000.000)*.

---

##### CASE 4.1: Proteksi Anti Double-Dipping (Self-Branch Referral Exclusion)
- **Kondisi:** Customer memesan paket bundling (Legalitas + VO) di cabang milik Mitra tertentu (misal: *Urban Office - Gorebiz*), dan customer memasukkan **Kode Referral milik Mitra Gorebiz itu sendiri**.
- **Aturan Proteksi Sistem:**
  1. **Tolak Klaim Ganda (Anti Double-Dipping):** Mitra pemilik gedung cabang **SUDAH MENDAPATKAN** bagian hak sewa Virtual Office di propertinya (misal 40% - 70%). Oleh karena itu, Mitra **TIDAK DIPERBOLEHKAN** mengklaim tambahan komisi referral marketing (5%) dari transaksi yang bertempat di cabangnya sendiri.
  2. **Margin Urban Office Terlindungi:** Komisi referral otomatis diabaikan (`referral_fee_amount = Rp 0`), sehingga margin platform Urban Office tidak tergerus dua kali.
  3. **Kapan Kode Referral Mitra Tetap Berlaku Normal (Mendapat Komisi 5%)?**
     - **Jasa Legalitas Murni (Standalone):** Customer hanya memesan pendirian PT/CV/Halal tanpa sewa gedung.
     - **Cross-Branch Bundling:** Customer memesan paket bundling di cabang milik mitra lain atau cabang internal pusat Urban Office.

---

##### CASE 5: Notaris Membawa Klien Paket Bundling (Dengan Kode Referral Notaris)
- **Kondisi:** Notaris memiliki klien dari luar yang membutuhkan alamat kantor (Virtual Office) sekaligus jasa legalitas, lalu Notaris mengarahkan klien membeli paket bundling menggunakan **Kode Referral Notaris** miliknya.
- **Pembagian Hasil:**
  - **Porsi Jasa Notaris:** Dikerjakan oleh notaris tersebut dan menerima fee jasa normal (misal 80%).
  - **Porsi Sewa VO:** Karena Notaris telah berjasa membawa tenant VO baru, Urban Office memberikan **Bonus Referral Sewa VO** kepada Notaris (misal **10%** dari nilai sewa VO tahun pertama).
- **Simulasi (Paket Rp 9.000.000: VO Rp 3.5jt, Legal Rp 5.5jt):**
  - Notaris menerima: Fee Jasa (Rp 4.400.000) + Bonus Referral VO 10% (Rp 350.000) = **Rp 4.750.000**.
  - Urban Office / Mitra menerima sisa sewa VO (Rp 3.150.000) + margin legal (Rp 1.100.000) = **Rp 4.250.000**.
- *(Catatan: Skenario klien standalone non-VO yang dibawa notaris tidak dimasukkan ke sistem karena ditangani langsung oleh notaris secara mandiri di luar platform).*

---

##### CASE 6: Subsidi Promo & Diskon (Funded By Source)
Ketika customer menggunakan voucher diskon pada transaksi layanan notaris, sistem mengenali 2 jenis sponsor:
1. **TIPE A: Diskon Disponsori Urban Office (Voucher Platform)**
   - Inisiatif marketing Urban Office (contoh: promo kemerdekaan diskon Rp 400.000).
   - **Prinsip:** Fee Notaris **TETAP UTUH 100%** dihitung dari harga dasar sebelum diskon.
   - Nilai diskon memotong hak margin platform Urban Office.
2. **TIPE B: Diskon Disponsori Notaris Sendiri (Promo Jasa Notaris)**
   - Notaris memberikan potongan harga khusus jasa hukumnya (contoh: potongan Rp 500.000).
   - **Prinsip:** Margin Urban Office **TETAP UTUH 100%**.
   - Nilai diskon murni memotong hak fee notaris yang bersangkutan.

---

##### CASE 7: Komponen Biaya Resmi Pemerintah / PNBP / Uji Halal (Net Passthrough)
- **Kondisi:** Layanan tertentu memiliki biaya wajib non-komisi (misal: pendaftaran BPJPH & audit LPH pada Sertifikasi Halal sebesar Rp 2.000.000, atau PNBP AHU Kemenkumham).
- **Mekanisme:**
  - Biaya passthrough dikeluarkan terlebih dahulu dari perhitungan persentase (diteruskan 100% ke notaris/instansi terkait).
  - Persentase bagi hasil hanya dihitung dari **sisa nilai jasa bersih**.

---

##### CASE 8: Pembatalan / Refund di Tengah Jalan (Cancellation Fee)
- Jika customer membatalkan pesanan saat status pekerjaan sudah `in_progress` (misal berkas sudah diverifikasi/nama PT sudah dipesan):
  - Notaris berhak atas *Cancellation Fee* penggantian biaya riil dokumen (misal 30% atau nominal yang disetujui Finance).
  - Sisa dana dikembalikan ke customer via verifikasi tim Finance.

---

#### C. Matriks Hak Akses & Penginputan Data (Siapa Menginput Apa?)

Untuk menjaga tata kelola keuangan dan mencegah kecurangan (*fraud*), hak input diatur secara ketat:

| Data / Parameter | Penginput Utama | Lokasi Form di Sistem | Keterangan & Hak Akses |
|---|---|---|---|
| **Persentase Komisi Notaris** (`fee_share`) | **Superadmin / Finance** | Panel Superadmin: `/superadmin/notaris` (Form Edit Profil Notaris) | Diinput saat menyetujui (approve) pendaftaran notaris berdasarkan PKS resmi. Tidak dapat diubah oleh Admin Cabang maupun Notaris. |
| **Override Komisi Per-Order** (`notaris_fee_percentage`) | **Finance** | Panel Admin/Finance: Form Review Request Layanan Notaris | Digunakan hanya jika ada kesepakatan komisi khusus/berbeda untuk transaksi tertentu bernilai besar. |
| **Kode Referral Mitra** (`referral_code`) | **Sistem (Auto-generate) / Finance** | Panel Admin/Superadmin: `/superadmin/mitra` | Dibuat otomatis saat akun Mitra disetujui (`approved`). Mitra dapat melihat kode miliknya di `/mitrapanel`. |
| **Kode Referral Notaris** (`referral_code`) | **Sistem (Auto-generate) / Finance** | Panel Superadmin: `/superadmin/notaris` | Dibuat otomatis saat akun Notaris disetujui (`approved`). Notaris dapat melihat kode miliknya di `/notarispanel`. |
| **Input Kode Referral saat Checkout** | **Customer / Admin Cabang** | Form Booking Checkout (Customer) atau Form Booking Manual (Admin Cabang) | Jika customer memesan mandiri via website, customer menginput kode referral. Jika customer datang walk-in, admin resepsionis menginput kode referral milik mitra/cabang tersebut. |
| **Penetapan Sponsor Diskon** (`discount_sponsor`) | **Finance / Superadmin** | Form Pembuatan Promo (`banners-promo.blade.php`) | Menentukan apakah promo berstatus `'urban'` (memotong margin Urban) atau `'notaris'` (memotong fee notaris). |

---

## 3. Alur Kerja (Flow) Lengkap

### Flow A — Customer Order Layanan via Website / Dashboard (Direct Midtrans Checkout)

> [!NOTE]
> **Tanpa Fitur Invoice Manual:** Customer tidak perlu menunggu admin mengirimkan tagihan/invoice manual. Proses pemesanan layanan (baik untuk penyewa VO maupun customer Non-VO) langsung diarahkan ke **Midtrans Snap Checkout** di website, identik dengan flow booking ruangan yang sudah ada.

```
Customer (Penyewa VO ataupun Customer Non-VO)
  │
  ├─► Buka menu "Layanan Legalitas & Notaris" di website / dashboard
  │     → Lihat katalog layanan (PT, CV, Halal, PIRT, BPOM, NIB, dll)
  │     → Pilih jenis layanan yang dibutuhkan
  │     → Upload dokumen persyaratan (KTP, NPWP, foto produk/label, dll)
  │     → Masukkan Kode Referral (opsional: dari Mitra atau Notaris)
  │     → Masukkan Kode Diskon/Voucher (opsional: jika ada promo)
  │     → Klik "Bayar Sekarang"
  │
  ▼
Payment Gateway: Midtrans Snap Pop-up / Redirect
  │  (Customer bayar via QRIS, Virtual Account, atau Kartu Kredit)
  │
  ▼
Webhook Midtrans: Settlement Otomatis
  │  (Status transaksi & NotarisServiceRequest otomatis berubah menjadi: 'paid')
  │
  ▼
NotarisServiceRequest (status: paid)
  │
  ├─► Admin / Finance me-review order yang sudah lunas
  │     → Memilih & menugaskan (assign) order ke salah satu Notaris Rekanan
  │     → Status berubah: in_progress
  │
  ▼
Notaris menerima order di Panel Notaris (/notarispanel)
  │
  ├─► Notaris melihat detail permohonan & mengunduh dokumen persyaratan
  │     → Memulai proses legalitas / koordinasi ke instansi (Kemenkumham / BPJPH / Dinkes)
  │     → Mengunggah dokumen draf atau hasil jadi (Akta, SK, Sertifikat Halal, PIRT, BPOM)
  │     → Menandai pekerjaan selesai (status: completed)
  │
  ▼
Admin / Finance memverifikasi dokumen output
  │
  ├─► Dokumen resmi otomatis tersedia untuk diunduh customer di dashboard / dikirim via email
  │
  ├─► Finance memproses pencairan komisi persentase Notaris
  │     → NotarisPayout (status: pending → paid)
  │
  ▼
Selesai ✅
```

### Flow B — Admin Input Request Manual (Walk-in Customer di Cabang)

```
Admin Cabang / Resepsionis
  │
  ├─► Buka menu "Booking / Service Request" di panel admin
  │     → Input data customer & upload berkas fisik yang dibawa customer
  │     → Masukkan Kode Referral Mitra (jika dibantu oleh cabang mitra)
  │     → Buat tagihan pembayaran Midtrans (generate payment link Midtrans)
  │     → Customer membayar via link Midtrans di tempat (QRIS / EDC)
  │
  ▼
Status: 'paid' (Settlement via Midtrans)
  │
  ▼
(Flow selanjutnya sama dengan Flow A: Admin assign notaris → Notaris proses → Dokumen terbit → Payout)
```

---

## 4. Desain Database (Entitas Baru)

### 4.1 Tabel `notaris_profiles` — Profil Notaris Rekanan

```sql
CREATE TABLE notaris_profiles (
    id              BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    nama_lengkap    VARCHAR(255) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    phone           VARCHAR(20),
    nomor_sk        VARCHAR(100) NOT NULL COMMENT 'No. SK Pengangkatan Notaris',
    wilayah_kerja   VARCHAR(255) COMMENT 'Kota/Kabupaten wilayah jabatan',
    alamat_kantor   TEXT,
    foto_path       VARCHAR(255),
    fee_share       DECIMAL(5,2) DEFAULT 80.00 COMMENT 'Default persen komisi notaris (%) sesuai PKS',
    referral_code   VARCHAR(50) UNIQUE COMMENT 'Kode referral unik notaris untuk membawa tenant VO',
    bank_name       VARCHAR(100),
    bank_account_number VARCHAR(50),
    bank_account_holder VARCHAR(255),
    status          ENUM('pending','approved','suspended') DEFAULT 'pending',
    notes           TEXT,
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);
```

> **Catatan:** `users.notaris_profile_id` (nullable FK) ditambahkan di tabel `users`, pola identik dengan `users.mitra_id`.

### 4.2 Tabel `notaris_services` — Katalog Layanan

```sql
CREATE TABLE notaris_services (
    id              BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code            VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(255) NOT NULL,
    category        VARCHAR(100) COMMENT 'akta, perizinan, surat, dokumen',
    description     TEXT,
    base_price      DECIMAL(15,2) DEFAULT 0 COMMENT 'Harga dasar (bisa di-override per request)',
    estimated_days  INT COMMENT 'Estimasi hari kerja penyelesaian',
    required_docs   JSON COMMENT '["ktp","npwp","akta_lama"] — dokumen wajib diunggah',
    is_active       BOOLEAN DEFAULT TRUE,
    sort_order      INT DEFAULT 0,
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);
```

### 4.3 Tabel `notaris_service_requests` — Permintaan Layanan (Inti)

```sql
CREATE TABLE notaris_service_requests (
    id                  BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    request_number      VARCHAR(50) UNIQUE COMMENT 'NSR-001/IX/26',
    
    -- Relasi utama
    user_id             BIGINT UNSIGNED COMMENT 'Customer yang memesan',
    contract_id         BIGINT UNSIGNED COMMENT 'Kontrak VO terkait (opsional)',
    notaris_profile_id  BIGINT UNSIGNED COMMENT 'Notaris yang ditugaskan',
    notaris_service_id  BIGINT UNSIGNED NOT NULL COMMENT 'Jenis layanan',
    location_id         BIGINT UNSIGNED COMMENT 'Cabang asal request',
    
    -- Data layanan
    company_name        VARCHAR(255) COMMENT 'Nama perusahaan yang diurus',
    service_details     TEXT COMMENT 'Keterangan tambahan dari customer',
    
    -- Keuangan (Dekomposisi Bundling & Fleksibilitas Komisi)
    total_package_price DECIMAL(15,2) COMMENT 'Total harga paket yang dibayar customer (jika bundling)',
    vo_component_price  DECIMAL(15,2) DEFAULT 0 COMMENT 'Nilai komponen sewa VO (masuk transaksi VO)',
    agreed_price        DECIMAL(15,2) COMMENT 'Nilai komponen kotor jasa notaris/legalitas',
    official_fee_passthrough DECIMAL(15,2) DEFAULT 0 COMMENT 'Biaya resmi wajib PNBP / Uji Halal LPH (non-komisi)',
    net_service_price   DECIMAL(15,2) COMMENT 'Nilai jasa bersih yang dibagi hasil (agreed_price - passthrough)',
    notaris_fee_percentage DECIMAL(5,2) DEFAULT 80.00 COMMENT 'Persentase komisi notaris yang diterapkan pada order ini',
    notaris_fee         DECIMAL(15,2) COMMENT 'Hak Notaris (passthrough + porsi fee jasa)',
    urban_fee           DECIMAL(15,2) COMMENT 'Bagian margin Urban Office dari jasa notaris',
    
    -- Referral Tracking
    referral_code       VARCHAR(50) NULL COMMENT 'Kode referral yang digunakan (mitra atau notaris)',
    referral_type       ENUM('none','mitra','notaris') DEFAULT 'none',
    referral_user_id    BIGINT UNSIGNED NULL COMMENT 'User penerima referral fee',
    referral_fee_amount DECIMAL(15,2) DEFAULT 0 COMMENT 'Nominal referral fee yang dibayarkan',
    
    -- Promo & Diskon Tracking
    discount_amount     DECIMAL(15,2) DEFAULT 0 COMMENT 'Nominal potongan diskon/voucher',
    discount_sponsor    ENUM('none','urban','notaris') DEFAULT 'none' COMMENT 'urban=memotong margin Urban, notaris=memotong fee Notaris',
    
    payment_status      ENUM('unpaid','paid','refunded') DEFAULT 'unpaid',
    paid_at             TIMESTAMP NULL,
    payment_proof_path  VARCHAR(255),
    
    -- Status alur kerja
    status              ENUM('pending','assigned','paid','in_progress','review','completed','cancelled') DEFAULT 'pending',
    
    -- Tracking
    assigned_at         TIMESTAMP NULL,
    assigned_by         BIGINT UNSIGNED COMMENT 'Admin/Finance yang assign',
    started_at          TIMESTAMP NULL,
    completed_at        TIMESTAMP NULL,
    verified_at         TIMESTAMP NULL,
    verified_by         BIGINT UNSIGNED COMMENT 'Admin/Finance yang verifikasi',
    
    -- Catatan
    admin_notes         TEXT,
    notaris_notes       TEXT,
    cancellation_reason TEXT,
    cancellation_fee    DECIMAL(15,2) DEFAULT 0 COMMENT 'Kompensasi biaya dokumen jika dibatalkan di tengah jalan',
    
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    
    -- Foreign keys
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE SET NULL,
    FOREIGN KEY (notaris_profile_id) REFERENCES notaris_profiles(id) ON DELETE SET NULL,
    FOREIGN KEY (notaris_service_id) REFERENCES notaris_services(id),
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE SET NULL,
    FOREIGN KEY (referral_user_id) REFERENCES users(id) ON DELETE SET NULL
);
```


### 4.4 Tabel `notaris_service_documents` — Dokumen Input & Output

```sql
CREATE TABLE notaris_service_documents (
    id                          BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    notaris_service_request_id  BIGINT UNSIGNED NOT NULL,
    
    type            ENUM('input','output') NOT NULL COMMENT 'input=dari customer, output=dari notaris',
    document_name   VARCHAR(255) NOT NULL COMMENT 'KTP, NPWP, Akta Pendirian, dll',
    file_path       VARCHAR(500) NOT NULL,
    original_filename VARCHAR(255),
    file_size       INT,
    mime_type       VARCHAR(100),
    notes           TEXT,
    uploaded_by     BIGINT UNSIGNED,
    
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    
    FOREIGN KEY (notaris_service_request_id) REFERENCES notaris_service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);
```

### 4.5 Tabel `notaris_payouts` — Pencairan Fee Notaris

```sql
CREATE TABLE notaris_payouts (
    id                  BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    notaris_profile_id  BIGINT UNSIGNED NOT NULL,
    payout_number       VARCHAR(50) UNIQUE,
    period_month        TINYINT,
    period_year         SMALLINT,
    
    total_services      INT DEFAULT 0 COMMENT 'Jumlah layanan dalam periode',
    total_gross         DECIMAL(15,2) DEFAULT 0 COMMENT 'Total harga layanan',
    notaris_amount      DECIMAL(15,2) DEFAULT 0 COMMENT 'Bagian notaris',
    urban_amount        DECIMAL(15,2) DEFAULT 0 COMMENT 'Bagian Urban Office',
    
    status              ENUM('pending','processing','paid','cancelled') DEFAULT 'pending',
    transfer_date       DATE,
    bank_reference      VARCHAR(255),
    transfer_proof_path VARCHAR(255),
    notes               TEXT,
    
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    
    FOREIGN KEY (notaris_profile_id) REFERENCES notaris_profiles(id)
);
```

### ER Diagram (Entitas Baru)

```mermaid
erDiagram
    NOTARIS_PROFILE ||--o{ NOTARIS_SERVICE_REQUEST : handles
    NOTARIS_SERVICE ||--o{ NOTARIS_SERVICE_REQUEST : type_of
    USER ||--o{ NOTARIS_SERVICE_REQUEST : requests
    CONTRACT ||--o{ NOTARIS_SERVICE_REQUEST : linked_to
    LOCATION ||--o{ NOTARIS_SERVICE_REQUEST : originates_from
    NOTARIS_SERVICE_REQUEST ||--o{ NOTARIS_SERVICE_DOCUMENT : has_files
    NOTARIS_PROFILE ||--o{ NOTARIS_PAYOUT : receives
    USER ||--o| NOTARIS_PROFILE : has_profile
    
    NOTARIS_PROFILE {
        bigint id PK
        string nama_lengkap
        string email
        string nomor_sk
        string wilayah_kerja
        int fee_share
        enum status
    }
    
    NOTARIS_SERVICE {
        bigint id PK
        string code
        string name
        string category
        decimal base_price
        int estimated_days
    }
    
    NOTARIS_SERVICE_REQUEST {
        bigint id PK
        string request_number
        bigint user_id FK
        bigint contract_id FK
        bigint notaris_profile_id FK
        bigint notaris_service_id FK
        decimal agreed_price
        decimal notaris_fee
        decimal urban_fee
        enum status
        enum payment_status
    }
```

---

## 5. Halaman Panel Notaris (`/notarispanel/*`)

### 5.1 Dashboard Notaris

| Kartu Statistik | Sumber Data |
|---|---|
| 📋 **Order Baru** (status `assigned` / `paid`) | `notaris_service_requests` |
| ⚙️ **Sedang Dikerjakan** (status `in_progress`) | `notaris_service_requests` |
| ✅ **Selesai Bulan Ini** | `notaris_service_requests` (completed_at) |
| 💰 **Pendapatan Bulan Ini** | SUM `notaris_fee` WHERE completed |
| 💸 **Menunggu Pencairan** | `notaris_payouts` WHERE pending |
| 📊 **Total Pendapatan (All Time)** | SUM `notaris_fee` |

**Konten tambahan:**
- Tabel order terbaru (5–10 terakhir) dengan tombol aksi cepat
- Grafik pendapatan per bulan (6 bulan terakhir)
- Notifikasi order baru yang perlu di-follow-up

### 5.2 Daftar Order (`/notarispanel/orders`)

Tabel lengkap semua `notaris_service_requests` milik notaris ini:

| Kolom | Keterangan |
|---|---|
| No. Request | `request_number` |
| Tanggal | `created_at` |
| Customer | `user.name` |
| Layanan | `notarisService.name` |
| Cabang | `location.name` |
| Harga | `agreed_price` |
| Status | Badge warna (`pending` → `in_progress` → `completed`) |
| Aksi | Lihat Detail, Update Status, Upload Dokumen |

**Filter:** Status, Rentang Tanggal, Jenis Layanan

### 5.3 Detail Order (`/notarispanel/orders/{id}`)

- Informasi customer & perusahaan
- Jenis layanan & harga yang disepakati
- Daftar dokumen input dari customer (download)
- **Form upload dokumen output** (hasil kerja notaris)
- **Timeline progress** (kapan diterima, mulai, selesai)
- Tombol aksi: **Mulai Proses**, **Upload Hasil**, **Tandai Selesai**
- Area catatan untuk notaris

### 5.4 Riwayat Pencairan (`/notarispanel/payouts`)

Tabel `notaris_payouts` (pola identik `mitrapanel/payouts`):

| Kolom | Keterangan |
|---|---|
| No. Payout | `payout_number` |
| Periode | Bulan/Tahun |
| Jumlah Layanan | `total_services` |
| Total Fee | `notaris_amount` |
| Status | `pending` / `paid` |
| Tanggal Transfer | `transfer_date` |
| Bukti | Download `transfer_proof_path` |

### 5.5 Profil & Settings (`/notarispanel/settings`)

- Edit data profil (nama, telepon, alamat kantor)
- Upload/ganti foto profil
- Edit informasi bank untuk pencairan
- Ubah password
- Lihat nomor SK dan wilayah kerja (read-only, diubah oleh admin)

---

## 6. Halaman di Panel Admin & Finance (Penambahan)

### 6.1 Manajemen Notaris (`/admin/notaris`) — Admin/Finance

- **Daftar Notaris Rekanan**: tabel `notaris_profiles` (nama, SK, wilayah, status, fee %)
- **Approval Notaris Baru**: ubah status `pending → approved`
- **Edit Profil & Fee Share**: atur persentase komisi per notaris

### 6.2 Manajemen Service Request (`/admin/notaris-requests`)

- **Daftar Request** dari semua customer di cabang admin
- **Assign Notaris** ke request yang belum ditangani
- **Set Harga Final** (override `base_price`)
- **Verifikasi Dokumen Output** setelah notaris selesai
- **Lihat Progress & Timeline**

### 6.3 Pencairan Komisi (`/admin/notaris-payouts`) — Finance

- Generate payout bulanan per-notaris
- Approve pencairan
- Upload bukti transfer
- Laporan komisi notaris (export Excel/PDF)

---

## 7. Halaman di Dashboard Customer (Penambahan)

### 7.1 Menu "Layanan Notaris" (`/dashboard/notaris`)

**Syarat akses:** Customer harus memiliki **kontrak VO aktif**.

- **Katalog layanan** dengan estimasi harga & waktu
- **Form pengajuan** layanan baru (pilih layanan, upload dokumen, catatan)
- **Daftar request saya** (status terkini tiap pengajuan)
- **Download dokumen hasil** setelah selesai

---

## 8. Perubahan pada File yang Sudah Ada

### 8.1 Model `User` — Tambah relasi notaris

```php
// app/Models/User.php
protected $fillable = [
    // ... existing
    'notaris_profile_id',  // TAMBAH
];

public function notarisProfile()
{
    return $this->belongsTo(NotarisProfile::class);
}

public function isNotaris(): bool
{
    return $this->role === 'notaris'
        && $this->notaris_profile_id !== null
        && $this->notarisProfile
        && $this->notarisProfile->status === 'approved';
}
```

### 8.2 Middleware `CheckNotarisAccess` (Baru)

```php
// app/Http/Middleware/CheckNotarisAccess.php
// Pola identik CheckMitraAccess:
// 1. Cek auth
// 2. Cek role === 'notaris'  
// 3. Cek notarisProfile exists && status === 'approved'
```

### 8.3 Route File Baru `routes/notarispanel.php`

```php
Route::middleware(['auth', 'notaris.access'])
    ->prefix('notarispanel')
    ->group(function () {
        Route::get('/dashboard', [NotarisDashboardController::class, 'index'])
            ->name('notarispanel.dashboard');
        Route::get('/orders', [NotarisOrderController::class, 'index'])
            ->name('notarispanel.orders');
        Route::get('/orders/{id}', [NotarisOrderController::class, 'show'])
            ->name('notarispanel.orders.show');
        Route::post('/orders/{id}/start', ...);
        Route::post('/orders/{id}/upload-result', ...);
        Route::post('/orders/{id}/complete', ...);
        Route::get('/payouts', [NotarisPayoutController::class, 'index'])
            ->name('notarispanel.payouts');
        Route::get('/settings', ...);
        // ... dst
    });
```

### 8.4 AuthController — Tambah redirect notaris

```php
// Di method login(), setelah cek superadmin:
if ($user->role === 'notaris') {
    return redirect()->route('notarispanel.dashboard');
}
```

### 8.5 Registrasi Middleware di `Kernel.php`

```php
'notaris.access' => \App\Http\Middleware\CheckNotarisAccess::class,
```

---

## 9. Status Lifecycle Request Layanan

```mermaid
stateDiagram-v2
    [*] --> pending: Customer submit request
    pending --> assigned: Admin assign notaris & set harga
    assigned --> paid: Customer bayar invoice layanan
    paid --> in_progress: Notaris mulai mengerjakan
    in_progress --> review: Notaris upload hasil & tandai selesai
    review --> completed: Admin/Finance verifikasi dokumen output
    completed --> [*]: Dokumen tersedia di dashboard customer
    
    pending --> cancelled: Customer/Admin batalkan
    assigned --> cancelled: Dibatalkan sebelum bayar
    paid --> cancelled: Refund (edge case)
```

---

## 10. Ringkasan File yang Perlu Dibuat

### Model (7 file baru)
- `app/Models/NotarisProfile.php`
- `app/Models/NotarisService.php`
- `app/Models/NotarisServiceRequest.php`
- `app/Models/NotarisServiceDocument.php`
- `app/Models/NotarisPayout.php`

### Migration (5 file baru)
- `create_notaris_profiles_table`
- `create_notaris_services_table`
- `create_notaris_service_requests_table`
- `create_notaris_service_documents_table`
- `create_notaris_payouts_table`
- `add_notaris_profile_id_to_users_table`

### Controller (8 file baru)
- `app/Http/Controllers/Backend/NotarisPanel/DashboardController.php`
- `app/Http/Controllers/Backend/NotarisPanel/OrderController.php`
- `app/Http/Controllers/Backend/NotarisPanel/PayoutController.php`
- `app/Http/Controllers/Backend/NotarisPanel/SettingsController.php`
- `app/Http/Controllers/Backend/Admin/NotarisManagementController.php`
- `app/Http/Controllers/Backend/Admin/NotarisServiceRequestController.php`
- `app/Http/Controllers/Backend/Admin/NotarisPayoutController.php`
- `app/Http/Controllers/Booking/NotarisCustomerController.php`

### Middleware (1 file baru)
- `app/Http/Middleware/CheckNotarisAccess.php`

### Route (1 file baru)
- `routes/notarispanel.php`

### Views (±14 file baru)
- `resources/views/layouts/notarispanel/dashboard.blade.php`
- `resources/views/layouts/notarispanel/orders.blade.php`
- `resources/views/layouts/notarispanel/order-detail.blade.php`
- `resources/views/layouts/notarispanel/payouts.blade.php`
- `resources/views/layouts/notarispanel/settings.blade.php`
- `resources/views/layouts/notarispanel/components/sidebar.blade.php`
- `resources/views/layouts/admin/notaris-management.blade.php`
- `resources/views/layouts/admin/notaris-requests.blade.php`
- `resources/views/layouts/admin/notaris-payouts.blade.php`
- `resources/views/layouts/dashboard/notaris.blade.php` (customer)
- `resources/views/layouts/dashboard/notaris-request.blade.php` (customer form)
- ... dan komponen pendukung

### File yang Dimodifikasi
- `app/Models/User.php` — tambah `notaris_profile_id`, relasi, helper `isNotaris()`
- `app/Http/Controllers/AuthController.php` — redirect login notaris
- `app/Http/Kernel.php` — daftarkan middleware
- `app/Providers/RouteServiceProvider.php` — load `notarispanel.php`
- `routes/admin.php` — tambah route manajemen notaris

---

## 6. Keputusan Desain & Spesifikasi Sistem (Resolved Decisions)

> [!NOTE]
> **Seluruh pertanyaan perancangan telah terjawab dan disepakati oleh pengguna:**

1. **Metode Pembayaran Customer (Midtrans di Website):**
   - **Keputusan:** Pembayaran layanan notaris (baik standalone maupun paket bundling) menggunakan **Midtrans Snap di website** (QRIS, Virtual Account, Kartu Kredit).
   - **Ketentuan Khusus:** Fitur pengiriman invoice layanan manual dari admin ke customer **dihapus**. Customer langsung melakukan checkout dan pembayaran secara instan di website, sama seperti pemesanan ruangan dan VO.

2. **Jaringan & Skalabilitas Notaris (Multi-Notaris Lintas Cabang):**
   - **Keputusan:** Sistem mendukung **banyak Notaris rekanan** yang tersebar di berbagai wilayah dan tidak terpusat hanya pada 1 atau 2 cabang.
   - Penugasan order (*assignment*) dilakukan secara fleksibel oleh Admin/Finance melalui panel admin berdasarkan kesesuaian wilayah hukum dan spesialisasi izin.

3. **Scope Layanan Awal (Semua Sekaligus):**
   - **Keputusan:** Diimplementasikan **langsung semua layanan sekaligus**, mencakup:
     - Paket Bundling (PT + VO, CV + VO, PMA + VO, Perusahaan Perorangan + VO).
     - Perizinan & Legalitas (Pendirian PT, CV, Perubahan Akta, SKDU, Legalisasi, Pajak & Akunting).
     - Perizinan Berusaha Khusus: **NIB OSS-RBA**, **Sertifikasi Halal (BPJPH/LPH)**, **Izin Edar PIRT (Dinkes/OSS)**, dan **Izin Edar BPOM (e-BPOM)**.

4. **Hubungan dengan Kontrak VO (Bebas untuk Customer Non-VO):**
   - **Keputusan:** Customer **Non-VO diperbolehkan** menggunakan seluruh layanan notaris/legalitas secara mandiri (standalone).
   - **Ketentuan:** Seluruh alur pendaftaran, upload berkas, dan pembayaran tetap wajib diproses secara terpusat melalui website Urban Office.

5. **Notifikasi Notaris (Fase 1: Tanpa Notifikasi Luar):**
   - **Keputusan:** Notifikasi eksternal (WhatsApp / push notification) **tidak diperlukan dulu** untuk saat ini.
   - Notaris rekanan memantau pesanan masuk, daftar antrean, dan status dokumen secara berkala melalui dashboard mandiri di `/notarispanel`.

6. **Model Hak & Komisi Notaris (Komisi Persentase Transaksi):**
   - **Keputusan:** Notaris menerima **komisi berbasis persentase (%)** dari nominal transaksi jasa legalitas yang diselesaikan (sesuai PKS dinamis di profil masing-masing notaris).
   - Jika Notaris membawa klien dari luar untuk menyewa Virtual Office (Paket Bundling), Notaris berhak mendapatkan **Bonus Referral Sewa VO berbasis persentase (%)** dari nilai transaksi sewa VO tahun pertama.

---

## Verification Plan

### Automated Tests
```bash
php artisan test --filter=Notaris
```
- Unit test model relationships & scopes
- Feature test middleware access control
- Feature test lifecycle request (pending → completed)
- Feature test payout calculation

### Manual Verification
- Login sebagai customer VO → ajukan layanan notaris → verifikasi flow sampai dokumen jadi
- Login sebagai notaris → terima order → upload hasil → tandai selesai
- Login sebagai admin → assign notaris → verifikasi dokumen output
- Login sebagai finance → approve pencairan → cek laporan komisi
