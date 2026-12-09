<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Perjanjian Layanan Jasa Virtual Office - {{ $invoice->invoice_number ?? $contract->contract_number ?? '' }}</title>
    <style>
        @page {
            margin-top: 2.3cm;
            margin-bottom: 2.8cm;
            margin-left: 3cm;
            margin-right: 2.5cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            text-align: justify;
        }
        p {
            margin: 0 0 7pt 0;
            text-align: justify;
        }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        .mb-4 { margin-bottom: 12pt; }
        .title {
            font-size: 12pt;
            margin-top: 4pt;
            margin-bottom: 12pt;
            text-align: center;
        }
        h3 {
            font-size: 11pt;
            text-align: center;
            margin-top: 16pt;
            margin-bottom: 6pt;
            font-weight: bold;
        }
        ol.parties { margin: 6pt 0; padding-left: 18pt; }
        ol.parties > li { margin-bottom: 8pt; text-align: justify; }
        ul.recitals { margin: 4pt 0 6pt 0; padding-left: 18pt; }
        ul.recitals > li { margin-bottom: 4pt; text-align: justify; }

        /* ===== Hanging indent per level (nomor menggantung, teks masuk ke dalam) ===== */
        /* Level 1: X.Y  → nomor di margin, teks membungkus masuk ~36pt */
        .p1 {
            padding-left: 36pt;
            text-indent: -36pt;
            margin: 0 0 7pt 0;
        }
        /* Level 2: X.Y.Z → blok masuk 36pt, teks membungkus masuk 36pt lagi */
        .p2 {
            padding-left: 36pt;
            text-indent: -36pt;
            margin: 0 0 6pt 36pt;
        }
        /* Level 3: a. / b. / 1. / bullet → lebih dalam, gantung lebih kecil */
        .p3 {
            padding-left: 20pt;
            text-indent: -20pt;
            margin: 0 0 4pt 54pt;
        }
        /* Blok teratur tanpa penomoran (mis. alamat Para Pihak) */
        .indent { margin: 0 0 6pt 36pt; }
    </style>
</head>
<body>

    @php
        $coverPath = public_path('assets/cover perjanjian sewa.jpeg');
        $coverBase64 = file_exists($coverPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($coverPath)) : null;

        $bgPath = public_path('assets/template bg page perjanjian.jpeg');
        $bgBase64 = file_exists($bgPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($bgPath)) : null;
    @endphp

    {{-- Cover Page Layer (Absolute) - offset negatif harus = margin agar menutup tepi kertas --}}
    @if($coverBase64)
        <img src="{{ $coverBase64 }}" style="position: absolute; top: -2.3cm; left: -3cm; width: 21cm; height: 29.7cm; z-index: 50;" />
    @endif

    {{-- Memaksa ganti halaman setelah cover --}}
    <div style="page-break-after: always; height: 1px;"></div>

    {{-- Watermark Layer (Fixed - Repeated on all subsequent pages) --}}
    @if($bgBase64)
        <div style="position: fixed; top: -2.3cm; left: -3cm; width: 21cm; height: 29.7cm; z-index: -10;">
            <img src="{{ $bgBase64 }}" style="width: 100%; height: 100%;" />
        </div>
    @endif

    @if(!empty($isPreview))
    {{-- Watermark DRAFT / PREVIEW untuk dokumen yang belum bermaterai --}}
    <div style="position: fixed; top: 38%; left: -2cm; width: 22cm; text-align: center; z-index: 999; transform: rotate(-35deg); opacity: 0.16;">
        <p style="font-family: Arial, Helvetica, sans-serif; font-size: 38pt; font-weight: bold; color: #dc2626; border: 4pt solid #dc2626; padding: 10pt 18pt; display: inline-block; letter-spacing: 4px; text-transform: uppercase;">
            {{ !empty($isPendingInvoicePreview) ? 'DRAF' : 'PREVIEW / DRAFT' }}<br><span style="font-size: 22pt; font-weight: normal; letter-spacing: 2px;">{{ !empty($isPendingInvoicePreview) ? 'MENUNGGU PEMBAYARAN' : 'BELUM BERMATERAI' }}</span>
        </p>
    </div>
    @endif

    @php
        // Gunakan tanggal kontrak yang dikirim controller (bukan dari transaksi)
        $tglKontrak = isset($contractDate) ? \Carbon\Carbon::parse($contractDate) : now();

        $hariArr  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanArr = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $hari    = $hariArr[$tglKontrak->dayOfWeek];
        $tanggal = $tglKontrak->day;
        $bulan   = $bulanArr[$tglKontrak->month];
        $tahun   = $tglKontrak->year;

        // Nama & perusahaan Pihak Kedua
        $rawCompany = $transaction->company_name ? trim($transaction->company_name) : trim($transaction->nama_lengkap);
        $company_name = strtoupper($rawCompany);
        $nama_lengkap = strtoupper($transaction->nama_lengkap);
        $representativePosition = filled($transaction->representative_position ?? null) ? $transaction->representative_position : null;
        $nik = $transaction->nik ?? '................';
        $bidang_usaha = $transaction->business_field ?? '................';

        // Deteksi tipe badan usaha dari field entity_type transaksi atau secara cerdas dari nama perusahaan
        $entityTypeKey = strtolower(trim($transaction->entity_type ?? ''));
        if (!in_array($entityTypeKey, ['pt', 'cv', 'pt_perorangan', 'perorangan', 'koperasi', 'persekutuan_perdata', 'firma'])) {
            $upperRaw = strtoupper($rawCompany);
            if (
                str_contains($upperRaw, 'PT PERORANGAN') || 
                str_contains($upperRaw, 'PT. PERORANGAN') || 
                str_contains($upperRaw, 'PERSEROAN PERORANGAN') ||
                str_contains($upperRaw, 'PERUSAHAAN PERSEORANGAN') ||
                str_contains($upperRaw, 'PT PERSEORANGAN')
            ) {
                $entityTypeKey = 'pt_perorangan';
            } elseif (
                str_starts_with($upperRaw, 'PT ') || 
                str_starts_with($upperRaw, 'PT. ') || 
                str_starts_with($upperRaw, 'PT.') ||
                str_contains($upperRaw, ' PT ') ||
                str_contains($upperRaw, '(PT)')
            ) {
                $entityTypeKey = 'pt';
            } elseif (
                str_starts_with($upperRaw, 'CV ') || 
                str_starts_with($upperRaw, 'CV. ') || 
                str_starts_with($upperRaw, 'CV.') ||
                str_contains($upperRaw, ' CV ') ||
                str_contains($upperRaw, '(CV)')
            ) {
                $entityTypeKey = 'cv';
            } elseif (str_contains($upperRaw, 'KOPERASI') || str_starts_with($upperRaw, 'KOP.')) {
                $entityTypeKey = 'koperasi';
            } elseif (str_contains($upperRaw, 'PERSEKUTUAN PERDATA')) {
                $entityTypeKey = 'persekutuan_perdata';
            } elseif (
                str_starts_with($upperRaw, 'FIRMA ') || 
                str_starts_with($upperRaw, 'FA. ') || 
                str_starts_with($upperRaw, 'FA ') ||
                str_contains($upperRaw, 'FIRMA')
            ) {
                $entityTypeKey = 'firma';
            } elseif (
                $upperRaw === strtoupper(trim($transaction->nama_lengkap ?? '')) ||
                str_contains($upperRaw, 'PERORANGAN')
            ) {
                $entityTypeKey = 'perorangan';
            } else {
                $entityTypeKey = 'default';
            }
        }

        // Teks identitas (dinamis: KTP / SIM / Paspor).
        // Catatan: NPWP sengaja TIDAK ditampilkan pada klausul pembuka Pihak Kedua
        // (NPWP tetap tercantum pada rincian alamat Pihak Kedua di Pasal 16).
        $identityType = $transaction->identity_type ?? 'ktp';
        $safeNik = e($nik);
        $identitasTeks = match ($identityType) {
            'sim'      => "pemegang Nomor Surat Izin Mengemudi (SIM) <strong>{$safeNik}</strong>",
            'passport' => "pemegang Nomor Paspor <strong>{$safeNik}</strong>",
            default    => "pemegang Nomor Induk Kependudukan (NIK) <strong>{$safeNik}</strong> (KTP)",
        };

        // Paket layanan (kategori) — office / Executive / Premiere
        $paket = $transaction->serviceCategory?->name ?? 'office';

        // Alamat gedung Urban Office
        $gedungAlamat = $transaction->location->address
            ?? 'Jl. Dr. Ir. H. Soekarno No. 470 RT 002 RW 009 Kel. Kedung Baruk Kec. Rungkut, Surabaya Jawa Timur 60298';
        $kota = $transaction->location->city->name ?? 'Surabaya';

        // Nominal
        $uangLayanan = number_format($sewa_amount, 0, ',', '.');
        $uangJaminan = number_format($transaction->deposit ?? 0, 0, ',', '.');
    @endphp

    <div class="text-center mb-4">
        <div class="title font-bold underline">PERJANJIAN LAYANAN JASA KANTOR VIRTUAL (VIRTUAL OFFICE)</div>
        <div>Nomor : {{ $contractNumber }}</div>
    </div>

    <p>
        Perjanjian Layanan Jasa ini (untuk selanjutnya disebut sebagai "Perjanjian") dibuat dan ditandatangani di {{ $kota }} pada hari <strong>{{ $hari }}</strong> Tanggal <strong>{{ $tanggal }}</strong> Bulan <strong>{{ $bulan }}</strong> Tahun <strong>{{ $tahun }}</strong> ({{ $tglKontrak->format('d - m - Y') }}) oleh dan antara :
    </p>

    <ol class="parties">
        <li>
            <strong>PT. URBAN KREASI BERSAMA</strong> suatu perseroan terbatas yang didirikan berdasarkan ketentuan Undang-undang Republik Indonesia, berkedudukan di Surabaya untuk selanjutnya disebut sebagai "Pemilik Gedung" yang dalam hal ini diwakili oleh {{ config('company.director') }} yang beralamat kantor di Jl. Dr. Ir. H. Soekarno Nomor 470, Kelurahan Kedung Baruk, Kec. Rungkut Kota Surabaya dengan NIK 3275031706020019 (KTP) yang dalam hal ini bertindak dalam kedudukannya selaku Direktur, oleh dan karenanya bertindak untuk dan atas nama Pemilik Gedung (untuk selanjutnya disebut sebagai <strong>"Pihak Pertama"</strong>);
        </li>
        <li>
            @if($entityTypeKey === 'pt')
                <strong>{{ $company_name }}</strong>, suatu perseroan terbatas yang didirikan dan tunduk berdasarkan ketentuan peraturan perundang-undangan Negara Republik Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak dalam kedudukannya selaku {{ $representativePosition ?? 'Direktur' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @elseif($entityTypeKey === 'cv')
                <strong>{{ $company_name }}</strong>, suatu persekutuan komanditer (Commanditaire Vennootschap) yang didirikan dan tunduk berdasarkan ketentuan hukum Negara Republik Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak dalam kedudukannya selaku {{ $representativePosition ?? 'Persero Pengurus/Direktur' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @elseif($entityTypeKey === 'pt_perorangan')
                <strong>{{ $company_name }}</strong>, suatu Perseroan Perorangan Usaha Mikro dan Kecil yang didirikan dan terdaftar secara sah berdasarkan peraturan perundang-undangan Negara Republik Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak selaku {{ $representativePosition ?? 'Pendiri dan Direktur' }}, dan oleh karenanya sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @elseif($entityTypeKey === 'perorangan')
                @if(!empty($transaction->company_name) && strtoupper(trim($transaction->company_name)) !== $nama_lengkap)
                    <strong>{{ $company_name }}</strong>, suatu usaha perorangan yang berkedudukan di Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak selaku {{ $representativePosition ?? 'Pemilik Usaha' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
                @else
                    <strong>{{ $nama_lengkap }}</strong>, perorangan Warga Negara Indonesia yang bergerak di bidang {{ $bidang_usaha }}, {!! $identitasTeks !!}, dalam hal ini bertindak @if($representativePosition !== null)selaku {{ $representativePosition }} @endif untuk dan atas nama diri sendiri (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
                @endif
            @elseif($entityTypeKey === 'koperasi')
                <strong>{{ $company_name }}</strong>, suatu badan hukum koperasi yang didirikan dan tunduk berdasarkan ketentuan Undang-Undang Perkoperasian Republik Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak dalam kedudukannya selaku {{ $representativePosition ?? 'Pengurus/Ketua' }}, dan oleh karenanya sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @elseif($entityTypeKey === 'persekutuan_perdata')
                <strong>{{ $company_name }}</strong>, suatu persekutuan perdata yang didirikan berdasarkan ketentuan Kitab Undang-Undang Hukum Perdata Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak selaku {{ $representativePosition ?? 'Sekutu Pengurus' }}, dan oleh karenanya sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @elseif($entityTypeKey === 'firma')
                <strong>{{ $company_name }}</strong>, suatu persekutuan firma yang didirikan dan tunduk berdasarkan ketentuan peraturan perundang-undangan Negara Republik Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong>, {!! $identitasTeks !!}, bertindak dalam kedudukannya selaku {{ $representativePosition ?? 'Sekutu Pengurus/Pimpinan Firma' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @else
                <strong>{{ $company_name }}</strong>, suatu badan usaha/perorangan yang berkedudukan di Indonesia, yang bergerak di bidang {{ $bidang_usaha }}, dalam hal ini diwakili secara sah oleh <strong>{{ $nama_lengkap }}</strong> dengan {!! $identitasTeks !!}, @if($representativePosition !== null)bertindak selaku {{ $representativePosition }}, @endif dan oleh karenanya sah bertindak untuk dan atas nama <strong>{{ $company_name }}</strong> (untuk selanjutnya disebut sebagai <strong>"Pihak Kedua"</strong>);
            @endif
        </li>
    </ol>

    <p>Pihak Pertama dan Pihak Kedua untuk selanjutnya secara bersama-sama disebut sebagai <strong>"Para Pihak"</strong>.</p>
    <p>Para Pihak terlebih dahulu menerangkan hal-hal sebagai berikut :</p>
    <ul class="recitals">
        <li>Bahwa, Pihak Pertama adalah pemilik/pengelola dan/atau yang berhak atas Gedung Urban Office di {{ $gedungAlamat }} (untuk selanjutnya disebut sebagai "Kantor Virtual (Virtual Office)");</li>
        <li>Bahwa, Pihak Kedua bermaksud untuk menggunakan jasa Virtual Office milik Pihak Pertama tersebut yang akan digunakan sebagai Kantor Virtual Pihak Kedua.</li>
        <li>Bahwa, Diatas Kantor Virtual (Virtual Office) tersebut akan dipergunakan antara lain untuk Kantor Virtual (Virtual Office) oleh Pihak kedua.</li>
    </ul>

    <p>Berdasarkan hal-hal tersebut di atas, Para Pihak setuju untuk membuat Perjanjian ini dengan syarat dan ketentuan sebagai berikut :</p>

    <h3>PASAL 1<br>D E F I N I S I</h3>
    <p>Dalam perjanjian ini istilah-istilah berikut ini kecuali dikehendaki lain oleh hubungan kalimat, mempunyai arti sebagai berikut :</p>
    <p class="p1">1.1 &nbsp;"Gedung" adalah bangunan yang berdiri di atas bidang tanah tersebut di atas, berikut dengan segala fasilitasnya;</p>
    <p class="p1">1.2 &nbsp;"Kantor Virtual (Virtual Office)" adalah Sebuah "ruang kerja" yang memiliki sejumlah karyawan namun tidak memiliki ruangan secara fisik dan secara fisik tidak bekerja di alamat tersebut, hanya menggunakan fasilitas alamat dan nomor telepon;</p>
    <p class="p1">1.3 &nbsp;"Jangka Waktu Berlangganan" adalah jangka waktu sebagaimana ditentukan dalam Pasal 2 Perjanjian ini, jangka waktu mana dapat diperpanjang berdasarkan ketentuan-ketentuan dalam Perjanjian ini;</p>
    <p class="p1">1.4 &nbsp;"Uang Layanan" adalah jumlah uang yang dibayarkan oleh Pihak kedua kepada Pihak Pertama sesuai dengan Pasal 4 Perjanjian ini;</p>
    <p class="p1">1.5 &nbsp;"Uang Jaminan" adalah jumlah uang yang harus dibayarkan oleh Pihak Kedua kepada Pihak Pertama sebagai jaminan sebagaimana dimaksud pada Pasal 4.4 Perjanjian ini;</p>
    <p class="p1">1.6 &nbsp;"Fasilitas Umum" adalah bagian-bagian dari Gedung yang disediakan oleh Pihak Pertama dipergunakan secara umum bersama Pihak Pertama, Pihak Kedua, pelanggan lainnya dan orang-orang lain yang diperkenankan untuk menggunakannya berdasarkan Perjanjian ini, termasuk ruang masuk, tangga, selasar, lorong-lorong, toilet dan sarana parkir;</p>
    <p class="p1">1.7 &nbsp;"Tanggal Mulai" adalah tanggal dimana Pihak Kedua mulai menyewa.</p>
    <p class="p1">1.8 &nbsp;"Perjanjian" adalah perjanjian penyediaan layanan Virtual Office beserta seluruh lampiran, perubahan, penambahan, dan pembaharuan terhadapnya (bila ada).</p>

    <h3>PASAL 2<br>JANGKA WAKTU BERLANGGANAN</h3>
    <p class="p1">2.1 &nbsp;Jangka Waktu Berlangganan</p>
    <p class="indent">Perjanjian ini dilangsungkan untuk jangka waktu {{ $durasiTeks }} kecuali diakhiri lebih awal oleh salah satu pihak berdasarkan ketentuan dalam Perjanjian ini, terhitung sejak tanggal {{ $startDate->format('d/m/Y') }} &ndash; {{ $endDate->format('d/m/Y') }}.</p>
    <p class="p2">2.1.1 &nbsp;Syarat-syarat dan ketentuan untuk perpanjangan layanan jasa virtual office akan disetujui bersama oleh Para Pihak dimana uang layanan untuk perpanjangan tersebut akan ditentukan dalam Rupiah berdasarkan kesepakatan Para Pihak yang mana dilakukan dengan prinsip musyawarah untuk mufakat, dengan memperhatikan status Pihak Kedua sebagai pengguna utama.</p>

    <h3>PASAL 3<br>PENGGUNAAN KANTOR VIRTUAL (VIRTUAL OFFICE)</h3>
    <p class="p1">3.1 &nbsp;Pihak Kedua diperkenankan untuk memakai/menggunakan alamat Kantor Virtual (Virtual Office) hanya untuk kegiatan surat menyurat saja. Surat menyurat hanya boleh untuk 1 bisnis saja dan tidak untuk beberapa bisnis dalam satu nama Kantor Virtual.</p>
    <p class="p1">3.2 &nbsp;Pihak Kedua dapat mempergunakan telepon Kantor Virtual (Virtual Office) hanya menerima telepon saja.</p>
    <p class="p1">3.3 &nbsp;Pihak Kedua tidak akan menggunakan Kantor Virtual (Virtual Office) untuk menjalankan kegiatan dan/atau Tindakan melanggar hukum yang dapat merugikan Para Pihak.</p>
    <p class="p1">3.4 &nbsp;Pihak Kedua hanya boleh menggunakan Kantor Virtual (Virtual Office) hanya untuk satu bisnis per Kantor Virtual (Virtual Office) yang diizinkan.</p>

    <h3>PASAL 4<br>UANG LAYANAN DAN CARA PEMBAYARAN</h3>
    <p class="p1">4.1 &nbsp;Uang Layanan</p>
    <p class="indent">Besarnya Uang Layanan Kantor Virtual (Virtual Office) selama {{ $durasiTeks }} ditetapkan sebesar Rp {{ $uangLayanan }},- ({{ $terbilang_sewa }} rupiah) selama masa perjanjian layanan kantor virtual.</p>

    <p class="p1">4.2 &nbsp;Cara Pembayaran Uang Layanan</p>
    <p class="indent">Uang Layanan untuk {{ $durasiTeks }} total sejumlah Rp {{ $uangLayanan }},- ({{ $terbilang_sewa }} rupiah) akan dibayarkan dalam 1 termin yaitu :</p>
    <p class="p3">1. &nbsp;Rp {{ $uangLayanan }},- ({{ $terbilang_sewa }} rupiah) pada saat kontrak ditandatangani atau tanggal {{ $tglKontrak->format('d/m/Y') }}.</p>
    <p class="indent">Dengan ketentuan bilamana Pihak Kedua tidak memenuhi kewajibannya tepat pada waktunya atau setelah tenggang waktu 7 (tujuh) hari kerja, maka Pihak Kedua diwajibkan untuk membayar denda sebesar 10% untuk tiap-tiap hari terlambat membayar angsuran Uang Layanan tersebut, yang harus dibayar tiap-tiap hari dengan seketika dan sekali lunas dengan cara ditransfer ke rekening Pihak Pertama. Jumlah Uang Layanan tersebut adalah untuk Kantor Virtual (Virtual Office) paket {{ $paket }}.</p>

    <p class="p1">4.3 &nbsp;Pembayaran Uang Layanan dapat dilakukan dengan cara transfer melalui rekening Bank Mandiri Cabang Surabaya Merr dengan nomor rekening <strong>140-00-8785555-8</strong> atas nama <strong>PT. Urban Kreasi Bersama</strong> dan untuk setiap pembayaran Pihak Kedua akan diberi Invoice/Tagihan tersendiri oleh Pihak Pertama dan selambat-lambatnya Pihak Kedua harus telah menerima tagihan untuk setiap pembayaran dari Pihak Pertama 7 (tujuh) hari sebelum jatuh tempo pembayaran sebagaimana yang diatur dalam butir 4.1 Pasal ini.</p>

    <p class="p1">4.4 &nbsp;Wanprestasi Pembayaran Layanan</p>
    <p class="p2">4.4.1 &nbsp;Jika pihak kedua tidak melakukan pembayaran biaya layanan virtual office sebagaimana dimaksud dalam Pasal 4.2 dalam waktu lebih dari 7 (tujuh) hari setelah invoice diterbitkan dan diterima pihak kedua, maka Pihak Pertama berhak untuk :</p>
    <p class="p3">a. &nbsp;Mengeluarkan dan atau memutus kontrak atau perjanjian layanan jasa ini tanpa perlu konfirmasi dan persetujuan dari Pihak Kedua;</p>
    <p class="p3">b. &nbsp;Menghentikan perjanjian layanan jasa ini tanpa perlu pemberitahuan lebih lanjut kepada Pihak Kedua.</p>
    <p class="p2">4.4.2 &nbsp;Dengan berakhirnya Perjanjian layanan jasa ini, Pihak Kedua wajib meninggalkan dan melepas penggunaan alamat Urban Office di semua platform yang terdaftar oleh Pihak Kedua dan Pihak Kedua tidak berhak atas pengembalian biaya yang telah dibayarkan sebelumnya.</p>

    <p class="p1">4.5 &nbsp;Uang Jaminan</p>
    @if(!empty($isRenewal) || (isset($contract) && $contract->isRenewal()))
        @php
            $parentContractObj = isset($parentContract) ? $parentContract : ($contract->parentContract ?? null);
            $nomorIndukRef = $parentContractObj?->contract_number ?? $contract->parent_contract_number_ref ?? '-';
            $tglIndukRef = $parentContractObj?->contract_date ? $parentContractObj->contract_date->translatedFormat('j F Y') : ($contract->parent_contract_date_ref ? \Carbon\Carbon::parse($contract->parent_contract_date_ref)->translatedFormat('j F Y') : ($contract->contract_date ? $contract->contract_date->translatedFormat('j F Y') : '-'));
            $depositAwalNominal = (int) ($parentContractObj?->transaction?->deposit ?? $transaction->deposit ?? 0);
            $depositAwalTeks = $depositAwalNominal > 0 ? 'sebesar Rp. ' . number_format($depositAwalNominal, 0, ',', '.') . ',- ' : '';
        @endphp
        <p class="p2">4.5.1 &nbsp;Untuk menjamin pembayaran kewajiban Pihak Kedua kepada Pihak Pertama berdasarkan Perjanjian ini, maka Pihak Kedua wajib membayar kepada Pihak Pertama Uang Jaminan sebesar Rp. 0,- (nol rupiah), dikarenakan Uang Jaminan {!! $depositAwalTeks !!}telah dibayarkan sebelumnya pada tanggal {{ $tglIndukRef }} sebagaimana tercantum dalam Perjanjian Layanan Jasa Virtual Office Nomor: {{ $nomorIndukRef }}.</p>
    @else
        <p class="p2">4.5.1 &nbsp;Untuk menjamin pembayaran kewajiban Pihak Kedua kepada Pihak Pertama berdasarkan Perjanjian ini, maka Pihak Kedua wajib membayar kepada Pihak Pertama Uang Jaminan sebesar Rp. {{ $uangJaminan }},- ({{ $terbilang_deposit }} rupiah) akan dibayar bersama pembayaran langganan {{ $durasiTeks }} / pada saat kontrak ditandatangani.</p>
    @endif
    <p class="p2">4.5.2 &nbsp;Uang Jaminan atau deposit merupakan dana untuk menjamin bilamana terjadi kelalaian atau menyalahgunakan Kantor Virtual (Virtual Office) yang melanggar hukum.</p>
    <p class="p2">4.5.3 &nbsp;Uang Jaminan tersebut akan dikembalikan oleh Pihak Pertama kepada Pihak Kedua paling lambat 30 (tiga puluh) hari setelah Pihak Kedua sesuai ketentuan Pasal 14 ayat (14.2) Perjanjian ini, dengan ketentuan Pihak Kedua telah melunasi/memenuhi seluruh kewajibannya berdasarkan Perjanjian ini.</p>
    <p class="p2">4.5.4 &nbsp;Bilamana Pihak Kedua lalai membayar kewajibannya kepada Pihak Pertama berdasarkan Perjanjian ini, maka Pihak Kedua dengan ini memberikan kuasa kepada Pihak Pertama untuk menggunakan Uang Jaminan untuk membayar kewajibannya. Dalam hal Uang Jaminan digunakan untuk membayar kewajiban Pihak Kedua tersebut, tanpa mengurangi aturan-aturan mengenai denda tersebut dalam Pasal 4 ayat (4.2), Pasal 4 ayat (4.4) di atas, Pihak Kedua tetap berkewajiban untuk membayar jumlah yang telah digunakan paling lambat 10 (sepuluh) hari setelah menerima tagihan dari Pihak Pertama.</p>
    <p class="p2">4.5.5 &nbsp;Uang Jaminan akan hangus/tidak dikembalikan ketika kontrak diputus karena kesalahan Pihak Kedua.</p>
    <p class="p2">4.5.6 &nbsp;Perpanjangan atas layanan hanya perlu membayar biaya layanan tanpa membayar uang jaminan kembali.</p>

    <h3>PASAL 5<br>FASILITAS-FASILITAS</h3>
    <p class="p1">5.1 &nbsp;Fasilitas-fasilitas Kantor Virtual (Virtual Office)</p>
    <p class="indent">Atas biaya Pihak Pertama Kantor Virtual (Virtual Office) akan dilengkapi dengan fasilitas-fasilitas yang dipakai oleh Pihak Kedua sebagai berikut :</p>
    <p class="p3">a. &nbsp;Alamat resmi untuk Kantor Virtual (Virtual Office)</p>
    <p class="p3">b. &nbsp;Call handling/pemberitahuan telepon masuk</p>
    <p class="p3">c. &nbsp;Mail handling/pemberitahuan surat/dokumen masuk</p>
    <p class="p3">d. &nbsp;Surat keterangan domisili dari gedung Urban office</p>
    <p class="p3">e. &nbsp;Peluang akses konektivitas ke komunitas bisnis yang ada di Urban office</p>
    <p class="p3">f. &nbsp;Resepsionis Profesional</p>
    <p class="p1">5.2 &nbsp;Fasilitas-fasilitas dalam Pasal 5 ayat (5.1) tersebut diatas tersedia dan berfungsi bagi Pihak Kedua setiap hari, mulai dari hari Senin sampai dengan hari Sabtu, tidak termasuk hari libur atau hari besar lainnya; 8 (delapan) jam sehari; Kecuali dalam keadaan darurat yang diluar kemampuan Pihak Pertama.</p>
    <p class="p1">5.3 &nbsp;Fasilitas-fasilitas dalam Pasal 5 ayat (5.1) tersebut di atas tersedia dan berfungsi bagi Pihak Kedua selama jam operasional Gedung sebagaimana yang ditetapkan pada Pasal 15 ayat (15.4).</p>
    <p class="p1">5.4 &nbsp;Seluruh biaya-biaya untuk fasilitas yang disediakan oleh Pihak Pertama sebagaimana disebutkan pada Pasal 5 ayat (5.1) di atas telah termasuk dalam Uang Layanan yang harus dibayar berdasarkan Perjanjian ini.</p>
    <p class="p1">5.5 &nbsp;Bilamana di kemudian hari Pihak Kedua menghendaki perubahan atau penambahan atas fasilitas yang menyimpang dari yang harus disediakan oleh Pihak Pertama seperti tersebut diatas, maka biaya perubahan atau penambahan tersebut menjadi tanggungan Pihak Kedua.</p>

    <h3>PASAL 6<br>PAJAK-PAJAK</h3>
    <p class="p1">6.1 &nbsp;Pajak-pajak yang menurut ketentuan perundang-undangan menjadi kewajiban Pihak Pertama, akan ditanggung oleh Pihak Pertama sepenuhnya; demikian pula yang menjadi kewajiban Pihak Kedua akan ditanggung oleh Pihak Kedua sepenuhnya.</p>
    <p class="p1">6.2 &nbsp;Pajak Bumi dan Bangunan (PBB) atas gedung, serta pajak-pajak lain yang berhubungan dengan kepemilikan atau pengelolaan atas Gedung, adalah tanggungan oleh Pihak Pertama.</p>
    <p class="p1">6.3 &nbsp;Pajak Jasa Layanan Virtual Office (PPh pasal 23) sebesar 2% akan dipotong oleh pihak kedua, mengenai bukti potong akan dikirimkan oleh pihak kedua kepada pihak pertama di bulan berikutnya.</p>

    <h3>PASAL 7<br>KEWAJIBAN-KEWAJIBAN DAN TANGGUNG JAWAB PIHAK PERTAMA</h3>
    <p class="p1">7.1 &nbsp;Sehubungan dengan Layanan Kantor Virtual (Virtual Office) oleh Pihak Pertama untuk dipergunakan Pihak Kedua, maka Pihak Pertama berkewajiban dan bertanggung jawab:</p>
    <p class="p2">7.1.1 &nbsp;Memberikan pelayanan/service secara teratur pada Fasilitas yang telah diberikan.</p>

    <h3>PASAL 8<br>KEWAJIBAN-KEWAJIBAN DAN TANGGUNG JAWAB PIHAK KEDUA</h3>
    <p>Sehubungan dengan Jasa Layanan Kantor Virtual (Virtual Office) oleh Pihak Kedua, maka Pihak Kedua berkewajiban dan bertanggung jawab :</p>
    <p class="p1">8.1 &nbsp;Membayar Uang Layanan dan biaya lainnya kepada Pihak Pertama, seperti yang telah ditetapkan pada Perjanjian ini.</p>

    <h3>PASAL 9<br>ANTI PENYALAHGUNAAN ALAMAT &amp; KEGIATAN USAHA MELANGGAR HUKUM</h3>
    <p>Pihak Kedua dengan ini menyatakan bahwa alamat Virtual Office tidak akan digunakan untuk kegiatan yang bertentangan dengan hukum, termasuk namun tidak terbatas pada:</p>
    <p class="p3">a) &nbsp;Penipuan, money laundering, atau tindak pidana ekonomi lainnya.</p>
    <p class="p3">b) &nbsp;Pendaftaran entitas fiktif atau penggunaan alamat tanpa legalitas dokumen usaha.</p>
    <p class="p3">c) &nbsp;Kegiatan ilegal berbasis online, termasuk pinjaman ilegal atau platform yang dilarang OJK.</p>
    <p>Jika terbukti, Pihak Pertama berhak secara sepihak mengakhiri perjanjian tanpa kewajiban pengembalian dana dan Pihak Kedua wajib segera mencabut semua penggunaan alamat dari media apa pun.</p>

    <h3>PASAL 10<br>FORCE MAJEURE</h3>
    <p>Bilamana Gedung mengalami kerusakan yang diakibatkan Force Majeure misalnya kebakaran, banjir, gempa bumi, angin ribut atau bencana alam lainnya atau huru-hara massa dan sebagainya; maka Para Pihak dibebaskan dari tuntutan satu kepada yang lain, kecuali untuk yang sudah ada sebelum terjadinya kejadian Force Majeure.</p>

    <h3>PASAL 11<br>JAMINAN PIHAK PERTAMA</h3>
    <p class="p1">11.1 &nbsp;Pihak Pertama menjamin kepada Pihak Kedua, bahwa :</p>
    <p class="p2">11.1.1 &nbsp;Pajak-pajak yang harus dibayar sehubungan dengan Gedung telah dibayar lunas.</p>
    <p class="p2">11.1.2 &nbsp;Selama Jangka Waktu Langganan Pihak Pertama harus memelihara semua izin-izin dan persetujuan dan harus melaksanakan semua pembayaran dan harus memenuhi semua syarat-syarat dan ketentuan yang diharuskan dalam setiap Perjanjian penggunaan tanah, persewaan, pinjaman atau perjanjian pembiayaan lainnya yang berhubungan dengan Gedung atau bagian manapun dari padanya.</p>
    <p class="p2">11.1.3 &nbsp;Gedung dan semua fasilitas dan sistem didalamnya yang dibangun atau dipasang oleh atau atas nama Pihak Pertama adalah sesuai dengan ijin-ijin yang ada dan undang-undang yang berlaku dan/atau untuk masa selama Jangka Waktu Langganan harus dipatuhi oleh Gedung.</p>
    <p class="p1">11.2 &nbsp;Apabila ternyata dikemudian hari jaminan-jaminan yang diberikan oleh Pihak Pertama tersebut diatas tidak benar, maka Pihak Pertama wajib mengembalikan uang Layanan yang belum terpakai kepada Pihak Kedua dan Pihak Kedua berhak untuk menunda pembayaran Uang Layanan atau pembayaran lainnya sampai dengan kerugian tersebut diganti sepenuhnya serta menghentikan/memutuskan Perjanjian ini secara sepihak.</p>

    <h3>PASAL 12<br>P R O M O S I</h3>
    <p class="p1">12.1 &nbsp;Pihak Pertama bertanggung jawab atas pelaksanaan dan pengorganisasian promosi sehubungan dengan Gedung.</p>
    <p class="p1">12.2 &nbsp;Pihak Kedua dapat melakukan promosi keberadaannya dalam Gedung, dengan terlebih dahulu memberitahukan bentuk dan isi promosi tersebut kepada Pihak Pertama.</p>

    <h3>PASAL 13<br>PENGALIHAN DAN PENGGUNAAN KANTOR VIRTUAL (VIRTUAL OFFICE) SECARA BERSAMA-SAMA</h3>
    <p class="p1">13.1 &nbsp;Pihak Kedua tidak boleh meminjamkan kepada pihak-pihak lain menggunakan sebagian atau keseluruhan dari pada Kantor Virtual (Virtual Office).</p>

    <h3>PASAL 14<br>BERAKHIRNYA PERJANJIAN</h3>
    <p class="p1">14.1 &nbsp;Perjanjian ini akan/dapat berakhir atau diakhiri bilamana terjadi hal-hal tersebut di bawah ini :</p>
    <p class="p2">14.1.1 &nbsp;Pihak Kedua tidak membayar Uang Layanan, dan pembayaran lainnya sebagaimana ditentukan dalam Perjanjian ini dan Pihak Kedua telah diberikan 3 (tiga) kali peringatan tertulis oleh Pihak Pertama dengan tenggang waktu untuk tiap teguran 10 (sepuluh) hari dengan tetap dikenakan denda sebagaimana tersebut dalam Pasal 8 ayat (8.1), Pasal 4 ayat (4.2).</p>
    <p class="p2">14.1.2 &nbsp;Pihak Kedua melakukan praktik usaha atau tindakan melanggar hukum.</p>
    <p class="p2">14.1.3 &nbsp;Pihak Kedua dengan sengaja merusak, membakar Gedung.</p>
    <p class="p2">14.1.4 &nbsp;Pihak Pertama tidak memenuhi kewajibannya sebagaimana yang ditentukan pada Pasal 7 diatas.</p>
    <p class="p1">14.2 &nbsp;Tindakan Setelah Perjanjian Berakhir</p>
    <p class="p2">14.2.1 &nbsp;Kewajiban Menghentikan Penggunaan Alamat &amp; Nomor Telepon. Jika masa langganan berakhir atau perjanjian diakhiri dan tidak diperpanjang, maka pada hari terakhir layanan:</p>
    <p class="p3">&bull; &nbsp;Pihak Kedua wajib berhenti menggunakan alamat dan nomor telepon sebagai Kantor Virtual.</p>
    <p class="p3">&bull; &nbsp;Larangan ini berlaku untuk kegiatan usaha baik online maupun offline.</p>
    <p class="p2">14.2.2 &nbsp;Sanksi atas Kelalaian. Jika dalam 1 minggu setelah berakhirnya perjanjian Pihak Kedua masih menggunakan alamat/nomor telepon:</p>
    <p class="p3">&bull; &nbsp;Dikenakan denda Rp100.000 per hari keterlambatan.</p>
    <p class="p3">&bull; &nbsp;Tidak diperlukan surat teguran atau pemberitahuan resmi untuk menetapkan kelalaian.</p>
    <p class="p3">&bull; &nbsp;Denda harus dibayar langsung setiap hari, secara lunas melalui transfer ke rekening Pihak Pertama.</p>
    <p class="p2">14.2.3 &nbsp;Pemberian Kuasa Otomatis kepada Pihak Pertama. Jika Pihak Kedua lalai:</p>
    <p class="p3">&bull; &nbsp;Maka Pihak Kedua secara otomatis memberi kuasa kepada Pihak Pertama untuk menghentikan penggunaan alamat/nomor telepon tersebut.</p>
    <p class="p3">&bull; &nbsp;Kuasa ini tidak dapat dicabut dan tetap berlaku meskipun ada alasan dalam Pasal 1813 KUHPerdata (yang biasanya membatalkan kuasa karena alasan tertentu).</p>
    <p class="p3">&bull; &nbsp;Pelaksanaan dilakukan atas nama, biaya, dan risiko Pihak Kedua.</p>

    <h3>PASAL 15<br>KETENTUAN-KETENTUAN LAIN</h3>
    <p class="p1">15.1 &nbsp;Semua surat-menyurat yang perlu dikirim untuk melaksanakan Perjanjian, harus dikirim dengan pos tercatat atau disampaikan secara pribadi yang di alamatkan pada alamat dibawah ini :</p>
    <p class="indent"><strong>Pihak Pertama :</strong><br>
    Nama : PT. URBAN KREASI BERSAMA<br>
    Alamat : Jl. Dr. Ir. H. Soekarno No. 470 RT 002 RW 009 Kel. Kedung Baruk Kec. Rungkut, Surabaya Jawa Timur 60298.<br>
    Telepon/Fax : 031-87855578/-<br>
    NPWP : 92.347.130.4.615.000<br>
    Rekening : 140-00-8785555-8 Bank Mandiri Cab. Merr Surabaya</p>
    <p class="indent"><strong>Pihak Kedua :</strong><br>
    Nama : {{ $company_name }}<br>
    Alamat : {{ $transaction->company_address ?? 'Sesuai Domisili KTP/Perusahaan Tersimpan' }}<br>
    Telepon/Fax : {{ $transaction->phone ?? '-' }}<br>
    NPWP : {{ $transaction->npwp ?? '-' }}</p>
    <p class="indent">Perubahan-perubahan pada alamat-alamat tersebut diatas, wajib diberitahukan oleh pihak yang satu kepada pihak lainnya.</p>
    <p class="p1">15.2 &nbsp;Apabila Pihak Kedua dibubarkan dan/atau dilikuidasi atau berpindah kepemilikannya; maka dalam hal kejadian demikian pengganti hak dari Pihak Kedua wajib untuk melakukan Perjanjian ini dengan ketentuan-ketentuan yang ditetapkan dalam Perjanjian ini.</p>
    <p class="p1">15.3 &nbsp;Dengan ditandatanganinya Perjanjian oleh kedua belah pihak, sekali-kali tidak mengurangi hak dari Pihak Pertama untuk mengatur mengenai penggunaan atas tempat-tempat lain di dalam Gedung; dengan ketentuan bahwa pengaturan tersebut tidak akan menghalangi dan tidak akan merugikan usaha Pihak Kedua.</p>
    <p class="p1">15.4 &nbsp;Jam Operasional Office adalah setiap hari dari hari Senin sampai dengan hari Sabtu dari jam 08.00 WIB (delapan Waktu Indonesia Bagian Barat) sampai dengan jam 16.00 WIB (enam belas Waktu Indonesia Bagian Barat).</p>
    <p class="p1">15.5 &nbsp;Pihak Kedua membebaskan Pihak Pertama dari biaya kerugian sebagai akibat dari kelalaian Pihak Kedua dalam memenuhi kewajiban dalam Perjanjian ini. Demikian pula Pihak Pertama membebaskan Pihak Kedua dari biaya dan kerugian sebagai akibat dari kelalaian Pihak Pertama dalam memenuhi kewajiban dalam Perjanjian ini.</p>
    <p class="p1">15.6 &nbsp;Hal-hal yang tidak atau belum cukup diatur dalam Perjanjian ini akan diatur kemudian oleh para pihak dalam ketentuan tertulis yang ditandatangani oleh para pihak; dan bila terjadi perselisihan paham diantara para pihak, akan diselesaikan secara musyawarah dalam jangka waktu 30 (tiga puluh) hari. Tetapi apabila penyelesaian perselisihan berdasarkan musyawarah diantara kedua belah pihak tersebut tidak berhasil, maka akan diselesaikan terlebih dahulu melalui mediasi sesuai dengan ketentuan hukum yang berlaku. Apabila tidak tercapai kesepakatan, maka sengketa akan diputuskan melalui pengadilan.</p>
    <p class="p1">15.7 &nbsp;Peraturan-peraturan dan Perundang-undangan Hukum yang berlaku di Negara Republik Indonesia berlaku terhadap Perjanjian ini.</p>
    <p class="p1">15.8 &nbsp;Mengenai apakah Perjanjian ini sebagaimana dimaksud dalam Perjanjian ini, kedua belah pihak sepakat untuk melepaskan ketentuan Pasal 1266 dan 1267 Kitab undang-undang Hukum Perdata Indonesia sepanjang diperlukannya putusan pengadilan untuk Perjanjian ini.</p>
    <p class="p1">15.9 &nbsp;Tidak ada satu pun yang dituangkan dalam Perjanjian ini yang dapat dibuat oleh pihak ataupun oleh pihak ketiga dapat dianggap menciptakan hubungan, kemitraan, atau suatu hubungan principal dengan agenda antara para pihak dalam Perjanjian ini.</p>
    <p class="p1">15.10 &nbsp;Segala bentuk kegiatan usaha ini harus legal dan bilamana terjadi kegiatan yang melanggar hukum maka Sewa Kantor Virtual (Virtual Office) Pihak Kedua akan diakhiri dan secara otomatis Perjanjian ini berakhir tanpa pengembalian/pembayaran apapun dari Pihak Pertama (tanpa ganti rugi).</p>
    <p class="p1">15.11 &nbsp;Segala kegiatan Pihak Kedua menjadi tanggung jawab sepenuhnya Pihak Kedua.</p>
    <p class="p1">15.12 &nbsp;Segala kegiatan usaha dalam surat-menyurat diluar tanggung jawab Pihak Pertama dan membebaskan Pihak Pertama dari segala tanggung jawab atas kegiatan usaha Pihak Kedua.</p>
    <p class="p1">15.13 &nbsp;Apabila Pihak Kedua melakukan kegiatan usaha yang melawan hukum maka langganan layanan Virtual Office dapat diputus sewaktu-waktu oleh Pihak Pertama tanpa ganti rugi dan Pihak Kedua tidak boleh mempergunakan alamat dan no telp sebagai Kantor Virtual (Virtual Office) pada waktu itu juga.</p>
    <p class="p1">15.14 &nbsp;Pihak Pertama mengasuransikan gedung &amp; segala fasilitasnya dari pencurian dan kebakaran, tetapi tidak mengasuransikan barang-barang, surat-surat dan dokumen-dokumen yang dimiliki Pihak Kedua sehingga Pihak Kedua harus mengasuransikan sendiri.</p>

    <h3>PASAL 16<br>PRIVASI DAN PERLINDUNGAN DATA PRIBADI</h3>
    <p>Pihak Pertama akan mengumpulkan, menyimpan, dan memproses data pribadi Pihak Kedua untuk keperluan administratif, pelaporan hukum, dan pelayanan jasa layanan Kantor Virtual. Pihak Pertama akan mematuhi ketentuan Undang-Undang No. 27 Tahun 2022 tentang Perlindungan Data Pribadi (UU PDP).</p>
    <p>Pihak Kedua setuju bahwa:</p>
    <p class="p3">a. &nbsp;Data yang diberikan adalah benar, lengkap, dan sah;</p>
    <p class="p3">b. &nbsp;Pihak Pertama dapat menyimpan dokumen identitas, NPWP, dan informasi kontak untuk kepentingan audit dan pelaporan yang sah;</p>
    <p class="p3">c. &nbsp;Pihak Pertama akan menjaga kerahasiaan data pribadi dan tidak menyebarluaskan kepada pihak ketiga kecuali diwajibkan oleh hukum.</p>

    <h3>PASAL 17<br>ADDENDUM</h3>
    <p>Hal-hal yang belum atau cukup diatur dalam perjanjian ini, apabila dikemudian hari dipandang perlu perubahan dalam perjanjian, akan ditetapkan tersendiri secara musyawarah dalam suatu addendum yang merupakan bagian yang tidak terpisahkan dari perjanjian Sewa-menyewa.</p>

    <h3>PASAL 18<br>D O M I S I L I</h3>
    <p>Tentang Perjanjian ini dan segala akibat hukumnya, para pihak menerangkan telah memilih tempat kediaman hukum yang sah dan tetap (domisili) di Kantor Kepaniteraan Pengadilan Negeri di {{ $kota }}.</p>

    <div>
        <p style="text-align: center; margin-top: 12pt;">
            Demikianlah Perjanjian Layanan Virtual Office ini dibuat dan ditandatangani oleh para pihak secara sah pada tanggal sebagaimana tersebut pada permulaan Perjanjian ini.
        </p>

        <p style="margin-top: 8pt;">{{ $kota }}, {{ $tanggal }} {{ $bulan }} {{ $tahun }}</p>

        <table width="100%" style="margin-top: 8px; border-collapse: collapse; page-break-inside: avoid; font-size: 11pt; line-height: 1.4;">
            <tr>
                {{-- Pihak Pertama --}}
                <td width="42%" style="text-align: center; vertical-align: top; padding: 0;">
                    <p style="margin: 0;"><strong>Pihak Pertama,</strong><br>PT. URBAN KREASI BERSAMA</p>
                    <div style="height: 68px; text-align: left; padding-left: 5mm;">
                        @if(!empty($directorSignature))
                            <img src="{{ $directorSignature }}" alt="TTD Direktur" style="max-height: 66px; max-width: 190px;">
                        @endif
                    </div>
                    <p class="underline font-bold" style="margin: 0;">{{ config('company.director') }}</p>
                    <p style="margin: 0;">Direktur / Pemberi Jasa Layanan</p>
                </td>

                {{-- E-Materai di Tengah-Tengah --}}
                <td width="16%" style="text-align: center; vertical-align: top; padding: 0;">
                    <div style="height: 28px;"></div>
                    <div style="height: 68px; text-align: center;">
                        @if(!empty($emateraiBase64))
                            <img src="{{ $emateraiBase64 }}" alt="E-Materai" style="width: 65px; height: 65px; display: block; margin: 0 auto; object-fit: contain;">
                            @if(!empty($contract->ematerai_serial_number))
                                <span style="font-size: 5.5pt; color: #444; display: block; margin-top: 2px; font-family: monospace; line-height: 1;">
                                    {{ Str::limit($contract->ematerai_serial_number, 18, '') }}
                                </span>
                            @endif
                        @endif
                    </div>
                </td>

                {{-- Pihak Kedua --}}
                <td width="42%" style="text-align: center; vertical-align: top; padding: 0;">
                    <p style="margin: 0;"><strong>Pihak Kedua,</strong><br>{{ $company_name }}</p>
                    <div style="height: 68px; text-align: left; padding-left: 5mm;">
                        @if(!empty($customerSignature))
                            <img src="{{ $customerSignature }}" alt="TTD Pihak Kedua" style="max-height: 62px; max-width: 190px;">
                        @else
                            <span style="font-size: 8pt; color: #b91c1c; font-style: italic;">Belum ditandatangani</span>
                        @endif
                    </div>
                    <p class="underline font-bold" style="margin: 0;">{{ $nama_lengkap }}</p>
                    <p style="margin: 0;">{{ $representativePosition ?? 'Direktur / Pengguna Jasa' }}</p>
                </td>
            </tr>
        </table>

        @if(empty($isPendingInvoicePreview))
        <div style="margin-top: 16pt; border-top: 1px solid #ccc; padding-top: 8pt; page-break-inside: avoid;">
            <table width="100%">
                <tr>
                    <td width="75%" style="vertical-align: middle;">
                        <p style="font-size: 9pt; color: #555; margin: 0;">
                            <strong>Verifikasi Keaslian Dokumen</strong><br>
                            Scan QR Code ini untuk melihat data kontrak secara online.<br>
                            Dokumen ini diterbitkan secara digital oleh PT. Urban Kreasi Bersama.
                        </p>
                        <p style="font-size: 8pt; color: #888; margin-top: 4px; word-break: break-all;">
                            {{ $contract->public_verify_url }}
                        </p>
                    </td>
                    <td width="25%" style="text-align: right; vertical-align: middle;">
                        <img src="{{ $qrCodeBase64 }}" width="100" height="100"
                            style="display: block; margin-left: auto;" />
                    </td>
                </tr>
            </table>
        </div>
        @endif
    </div>
</body>
</html>
