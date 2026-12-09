@php
    $amountToWords = function (int $amount) use (&$amountToWords): string {
        if ($amount === 0) return 'nol';
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas', 'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'];
        $puluhan = ['', '', 'dua puluh', 'tiga puluh', 'empat puluh', 'lima puluh', 'enam puluh', 'tujuh puluh', 'delapan puluh', 'sembilan puluh'];
        $convert = function (int $n) use (&$convert, $satuan, $puluhan): string {
            if ($n === 0) return '';
            if ($n < 20) return $satuan[$n];
            if ($n < 100) return trim($puluhan[(int)($n / 10)] . ' ' . $satuan[$n % 10]);
            if ($n < 200) return 'seratus ' . $convert($n - 100);
            if ($n < 1000) return $satuan[(int)($n / 100)] . ' ratus ' . $convert($n % 100);
            if ($n < 2000) return 'seribu ' . $convert($n - 1000);
            if ($n < 1000000) return $convert((int)($n / 1000)) . ' ribu ' . $convert($n % 1000);
            if ($n < 1000000000) return $convert((int)($n / 1000000)) . ' juta ' . $convert($n % 1000000);
            return $convert((int)($n / 1000000000)) . ' miliar ' . $convert($n % 1000000000);
        };
        return trim(preg_replace('/\s+/', ' ', $convert($amount)));
    };

    $numberToWords = function (int $number): string {
        $words = [
            1 => 'satu', 2 => 'dua', 3 => 'tiga', 4 => 'empat', 5 => 'lima',
            6 => 'enam', 7 => 'tujuh', 8 => 'delapan', 9 => 'sembilan', 10 => 'sepuluh',
            11 => 'sebelas', 12 => 'dua belas', 24 => 'dua puluh empat', 36 => 'tiga puluh enam',
        ];
        return $words[$number] ?? (string) $number;
    };

    $partyCompany = $snapshot['party']['company_name'] ?? '';
    if ($partyCompany === '-') $partyCompany = '';
    $partyRepresentative = $snapshot['party']['nama_lengkap'] ?? '';
    $partyPosition = !empty($snapshot['party']['representative_position']) && $snapshot['party']['representative_position'] !== '-'
        ? $snapshot['party']['representative_position']
        : 'Penyewa Urban';
    $partyNik = (!empty($snapshot['party']['nik']) && $snapshot['party']['nik'] !== '-') ? $snapshot['party']['nik'] : null;
    $partyNpwp = (!empty($snapshot['party']['npwp']) && $snapshot['party']['npwp'] !== '-') ? $snapshot['party']['npwp'] : null;
    $partyAddress = (!empty($snapshot['party']['company_address']) && $snapshot['party']['company_address'] !== '-')
        ? $snapshot['party']['company_address']
        : ((!empty($snapshot['party']['representative_address']) && $snapshot['party']['representative_address'] !== '-') ? $snapshot['party']['representative_address'] : null);

    $prevRoomNumber = $snapshot['previous_room_number'] ?? ($contract->po_snapshot['room']['number'] ?? null);
    $targetRoomNumber = (string) ($snapshot['room']['number'] ?? '');
    $targetFloor = $snapshot['room']['floor'] ?? '—';
    $targetSize = $snapshot['room']['size_m2'] ?? '—';
    $prevFloor = $contract->po_snapshot['room']['floor'] ?? $targetFloor;
    $prevSize = $contract->po_snapshot['room']['size_m2'] ?? $targetSize;

    $isRoomChanged = (($snapshot['kind'] ?? '') === 'transfer') || (!empty($prevRoomNumber) && $targetRoomNumber !== '' && (string)$prevRoomNumber !== $targetRoomNumber);

    $romanOrder = $addendum?->roman_order ?? ($snapshot['kind'] === 'transfer' ? 'Perubahan Unit' : 'II');
    $locationName = $snapshot['location']['name'] ?? 'Urban Office';
    $signingCity = $snapshot['location']['city'] ?? config('company.city', 'Surabaya');
    $contractDateCarbon = \Carbon\Carbon::parse($snapshot['contract_date'] ?? ($addendum?->addendum_date ?? now()))->locale('id');

    $durationMonths = (int) ($snapshot['months'] ?? ($addendum?->duration ?? 12));
    if ($durationMonths > 0 && $durationMonths % 12 === 0) {
        $years = (int) ($durationMonths / 12);
        $durationText = $years . ' (' . $numberToWords($years) . ') tahun';
    } else {
        $durationText = $durationMonths . ' (' . $numberToWords($durationMonths) . ') bulan';
    }

    $formattedStartDate = \Carbon\Carbon::parse($snapshot['start_date'])->translatedFormat('d F Y');
    $formattedEndDate = \Carbon\Carbon::parse($snapshot['end_date'])->translatedFormat('d F Y');

    // Dokumen Sebelumnya
    $prevDocNumber = $snapshot['previous_number'] ?? ($parentAddendum?->addendum_number ?? $contract->contract_number);
    $prevDocDate = $parentAddendum
        ? ($parentAddendum->addendum_date ? \Carbon\Carbon::parse($parentAddendum->addendum_date)->translatedFormat('d F Y') : '-')
        : ($contract->contract_date ? \Carbon\Carbon::parse($contract->contract_date)->translatedFormat('d F Y') : '-');
    $prevStartDate = $parentAddendum
        ? \Carbon\Carbon::parse($parentAddendum->start_date)->translatedFormat('d F Y')
        : \Carbon\Carbon::parse($contract->start_date)->translatedFormat('d F Y');
    $prevEndDate = $parentAddendum
        ? \Carbon\Carbon::parse($parentAddendum->end_date)->translatedFormat('d F Y')
        : \Carbon\Carbon::parse($contract->end_date)->translatedFormat('d F Y');

    $prevAmount = $parentAddendum
        ? (int) $parentAddendum->gross_amount
        : (int) ($contract->po_snapshot['total_amount'] ?? $contract->po_snapshot['rent_amount'] ?? $contract->transaction?->gross_amount ?? 0);
    $terbilangPrev = $amountToWords($prevAmount);

    $totalAmount = (int) ($snapshot['total_amount'] ?? $snapshot['rent_amount'] ?? 0);
    $rentAmount = (int) ($snapshot['rent_amount'] ?? 0);
    $discountAmount = (int) ($snapshot['discount_amount'] ?? 0);
    $terbilangTotal = $amountToWords($totalAmount);

    $schedule = $snapshot['schedule'] ?? [];

    $coverImg = !empty($coverAddendumBase64) ? $coverAddendumBase64 : (is_file(public_path('assets/cover_addendum.jpg')) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents(public_path('assets/cover_addendum.jpg'))) : '');
    $bgImg = !empty($bgBase64) ? $bgBase64 : (is_file(public_path('assets/template bg page perjanjian.jpeg')) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents(public_path('assets/template bg page perjanjian.jpeg'))) : '');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Addendum {{ $romanOrder }} - {{ $number }}</title>
    <style>
        @page {
            margin: 0;
            padding: 0;
            size: a4 portrait;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 7.8pt;
            line-height: 1.25;
            color: #111;
        }

        /* Cover Page */
        .cover-page {
            width: 21cm;
            height: 29.7cm;
            position: relative;
            page-break-after: always;
        }

        .cover-page img.cover-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 21cm;
            height: 29.7cm;
            z-index: 1;
        }

        /* Watermark Background Layer */
        .bg-layer {
            position: fixed;
            top: 0;
            left: 0;
            width: 21cm;
            height: 29.7cm;
            z-index: -100;
        }

        .bg-layer img {
            width: 21cm;
            height: 29.7cm;
            display: block;
        }

        /* Page Content Containers */
        .page-content {
            padding: 17mm 18mm 10mm 18mm;
            box-sizing: border-box;
            position: relative;
        }

        p {
            margin: 0 0 1.5pt 0;
            text-align: justify;
        }

        .text-justify {
            text-align: justify;
            margin-bottom: 1.5pt;
            font-size: 7.8pt;
            line-height: 1.24;
        }

        /* Header / Judul Dokumen */
        .doc-title {
            text-align: center;
            margin-bottom: 3pt;
        }

        .doc-title h2 {
            font-size: 10pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 1pt;
        }

        .doc-title p {
            font-size: 7.8pt;
            text-decoration: underline;
            margin: 0;
            text-align: center;
        }

        /* Para Pihak (2 Kolom Berdampingan: Pihak Pertama di kiri, Pihak Kedua di kanan) */
        .pihak-container {
            width: 100%;
            margin-bottom: 2pt;
        }

        .pihak-col {
            width: 48%;
            vertical-align: top;
            font-size: 7.6pt;
        }

        .pihak-label {
            font-weight: bold;
            margin-bottom: 1.5pt;
            font-size: 7.8pt;
            color: #0f172a;
        }

        .pihak-table {
            width: 100%;
            font-size: 7.6pt;
        }

        .pihak-table td {
            vertical-align: top;
            padding: 0.2pt 0;
        }

        .pihak-table td:first-child { width: 62px; color: #475569; }
        .pihak-table td:nth-child(2) { width: 8px; text-align: center; }

        /* Section Title */
        .section-title {
            font-weight: bold;
            font-size: 8.2pt;
            margin-top: 2pt;
            margin-bottom: 1.5pt;
        }

        /* Pasal-Pasal */
        .pasal-item {
            text-align: justify;
            margin-bottom: 1.5pt;
            font-size: 7.8pt;
            line-height: 1.24;
        }

        .pasal-sebelum {
            margin: 0.5pt 0;
            padding-left: 10pt;
            text-align: justify;
            font-size: 7.6pt;
            line-height: 1.22;
            color: #475569;
        }

        .berubah-label {
            margin: 0.5pt 0 0.2pt 0;
            font-weight: bold;
            font-size: 7.8pt;
        }

        .berubah-isi {
            margin: 0.2pt 0 1pt 0;
            padding-left: 10pt;
            text-align: justify;
            font-size: 7.8pt;
            line-height: 1.24;
        }

        /* Executive Financial Schedule Table */
        table.termin-table {
            width: 100%;
            border-collapse: collapse;
            margin: 2pt 0 2pt 0;
            font-size: 7.6pt;
        }

        table.termin-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: bold;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 1.8pt 5pt;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            border-left: none;
            border-right: none;
            text-align: left;
        }

        table.termin-table td {
            padding: 1.6pt 5pt;
            border-bottom: 0.5px solid #f1f5f9;
            border-left: none;
            border-right: none;
            vertical-align: middle;
            color: #1e293b;
        }

        table.termin-table tr:last-child td {
            border-bottom: 1px solid #cbd5e1;
        }

        table.termin-table td.termin-col {
            font-weight: bold;
            color: #0f172a;
            width: 70px;
        }

        table.termin-table td.date-col {
            color: #334155;
        }

        table.termin-table td.amount-col {
            text-align: right;
            font-weight: bold;
            color: #0f172a;
        }

        /* Penutup */
        .penutup {
            text-align: justify;
            margin-top: 3pt;
            margin-bottom: 2pt;
            font-size: 7.6pt;
            line-height: 1.25;
        }

        /* Tanda Tangan */
        .ttd-container {
            margin-top: 4pt;
            margin-bottom: 3pt;
        }

        .ttd-table {
            width: 100%;
            font-size: 7.8pt;
        }

        .ttd-table td {
            vertical-align: top;
            padding: 0;
        }

        .ttd-label {
            font-weight: bold;
            margin-bottom: 1pt;
            font-size: 8pt;
        }

        .ttd-company {
            margin-bottom: 1pt;
            font-size: 7.6pt;
        }
    </style>
</head>
<body>

    {{-- HALAMAN 1 — COVER RESMI URBAN OFFICE --}}
    <div class="cover-page">
        @if(!empty($coverImg))
            <img class="cover-img" src="{{ $coverImg }}" alt="Cover Addendum">
        @endif
    </div>

    {{-- Watermark Background Layer (Halaman 2) --}}
    @if(!empty($bgImg))
    <div class="bg-layer">
        <img src="{{ $bgImg }}" alt="">
    </div>
    @endif

    @if(!empty($isPreview))
    {{-- Watermark DRAFT / PREVIEW untuk dokumen yang belum bermaterai --}}
    <div style="position: fixed; top: 38%; left: -2cm; width: 22cm; text-align: center; z-index: 999; transform: rotate(-35deg); opacity: 0.16;">
        <p style="font-family: 'Helvetica', Arial, sans-serif; font-size: 38pt; font-weight: bold; color: #dc2626; border: 4pt solid #dc2626; padding: 10pt 18pt; display: inline-block; letter-spacing: 4px; text-transform: uppercase;">
            PREVIEW / DRAFT<br><span style="font-size: 18pt; letter-spacing: 2px;">BELUM BERMATERAI</span>
        </p>
    </div>
    @endif

    {{-- =============================================
         HALAMAN 2: SELURUH DOKUMEN ISI, PASAL, PENUTUP, TTD & QR CODE
    ============================================= --}}
    <div class="page-content">
        <div class="doc-title">
            <h2>Addendum {{ $romanOrder }}</h2>
            <p>Nomor: {{ $number }}</p>
        </div>

        <div class="text-justify">
            Perpanjangan Perjanjian Sewa Menyewa Private Office (Ruang Kantor) antara
            {{ config('company.name', 'PT. URBAN KREASI BERSAMA') }} (Urban Office) dengan
            {{ $partyCompany ?: $partyRepresentative }}
        </div>

        <div class="text-justify" style="margin-bottom: 2pt;">
            Pada hari ini {{ $contractDateCarbon->translatedFormat('l') }},
            {{ $contractDateCarbon->translatedFormat('j F Y') }}
            yang bertanda tangan di bawah ini:
        </div>

        {{-- PARA PIHAK: 2 Kolom Berdampingan (Ramping & Hemat Tempat) --}}
        <table class="pihak-container">
            <tr>
                <td class="pihak-col" style="padding-right: 8px;">
                    <div class="pihak-label">PIHAK PERTAMA</div>
                    <table class="pihak-table">
                        <tr><td>Nama</td><td>:</td><td>{{ config('company.director', 'HARRIS') }}</td></tr>
                        <tr><td>Jabatan</td><td>:</td><td>{{ config('company.representative_title', 'Direktur') }}</td></tr>
                        <tr><td>Perusahaan</td><td>:</td><td>{{ config('company.name', 'PT. URBAN KREASI BERSAMA') }}</td></tr>
                        <tr>
                            <td>Alamat</td><td>:</td>
                            <td>{{ config('company.address', 'Jl. Dr. Ir. H. Soekarno No. 470 RT 002 RW 009 Kel. Kedung Baruk Kec. Rungkut') }}, {{ config('company.city', 'Surabaya') }}</td>
                        </tr>
                    </table>
                </td>
                <td class="pihak-col" style="padding-left: 8px; border-left: 1px solid #e2e8f0;">
                    <div class="pihak-label">PIHAK KEDUA</div>
                    <table class="pihak-table">
                        <tr><td>Nama</td><td>:</td><td>{{ $partyRepresentative }}</td></tr>
                        <tr><td>Jabatan</td><td>:</td><td>{{ $partyPosition }}</td></tr>
                        <tr><td>Perusahaan</td><td>:</td><td>{{ $partyCompany ?: '-' }}</td></tr>
                        @if(!empty($partyNik))
                        <tr><td>Identitas</td><td>:</td><td>{{ $partyNik }}</td></tr>
                        @endif
                        @if(!empty($partyNpwp))
                        <tr><td>NPWP</td><td>:</td><td>{{ $partyNpwp }}</td></tr>
                        @endif
                        <tr>
                            <td>Alamat</td><td>:</td>
                            <td>{{ $partyAddress ?: ($snapshot['location']['address'] ?? '-') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Referensi Kelanjutan Dokumen --}}
        <div class="text-justify">
            @if($parentAddendum)
                PARA PIHAK sebelumnya telah menandatangani Addendum Perjanjian Sewa Menyewa Private Office antara
                {{ config('company.name', 'PT. URBAN KREASI BERSAMA') }} dengan {{ $partyCompany ?: $partyRepresentative }}
                tertanggal {{ $prevDocDate }}
                nomor: {{ $prevDocNumber }};
            @else
                PARA PIHAK sebelumnya telah menandatangani Perjanjian Sewa Menyewa Private Office antara
                {{ config('company.name', 'PT. URBAN KREASI BERSAMA') }} dengan {{ $partyCompany ?: $partyRepresentative }}
                tertanggal {{ $prevDocDate }}
                nomor: {{ $prevDocNumber }};
            @endif
        </div>

        {{-- Kesepakatan --}}
        <div class="text-justify">
            Atas hal-hal tersebut diatas, maka PARA PIHAK sepakat menandatangani addendum
            dari Perpanjangan Perjanjian Sewa Menyewa Private Office (selanjutnya disebut
            "Addendum {{ $romanOrder }}") dengan menerangkan ketentuan sebagai berikut:
        </div>

        {{-- Section Title --}}
        <div class="section-title">Perubahan dan Penambahan Ketentuan</div>

        {{-- PASAL 1 — OBJEK RUANGAN & DURASI --}}
        <div class="pasal-item">
            1.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Pasal 1 ayat (1)/1.1 sebelumnya berbunyi:

            <div class="pasal-sebelum">
                "Masa sewa atas Unit Nomor {{ $prevRoomNumber ?: ($snapshot['room']['number'] ?? '-') }} (Lantai {{ $prevFloor }}, luas {{ $prevSize }} m²) pada {{ $locationName }} terhitung sejak tanggal {{ $prevStartDate }} hingga {{ $prevEndDate }}."
            </div>

            <div class="berubah-label">Berubah Menjadi :</div>

            <div class="berubah-isi">
                @if($isRoomChanged)
                    "Objek Ruangan Sewa beralih dari Unit Nomor {{ $prevRoomNumber ?: ('#' . $snapshot['previous_room_id']) }} ke <strong>Unit Nomor {{ $targetRoomNumber }}</strong> (Lantai {{ $targetFloor }}, luas {{ $targetSize }} m²) pada {{ $locationName }}, dilangsungkan untuk jangka waktu {{ $durationText }} terhitung sejak tanggal <strong>{{ $formattedStartDate }}</strong> hingga <strong>{{ $formattedEndDate }}</strong>."
                @else
                    "Perjanjian ini dilangsungkan untuk jangka waktu {{ $durationText }} atas <strong>Unit Nomor {{ $targetRoomNumber }}</strong> (Lantai {{ $targetFloor }}, luas {{ $targetSize }} m²) pada {{ $locationName }}, terhitung sejak tanggal <strong>{{ $formattedStartDate }}</strong> hingga <strong>{{ $formattedEndDate }}</strong>."
                @endif
            </div>
        </div>

        {{-- PASAL 2 — CARA PEMBAYARAN & TERMIN --}}
        <div class="pasal-item">
            2.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Pasal 2 ayat (1)/2.1 sebelumnya berbunyi:<br>

            <div class="pasal-sebelum">
                "Cara Pembayaran Uang Sewa, total sejumlah Rp&nbsp;{{ number_format($prevAmount, 0, ',', '.') }},- ({{ $terbilangPrev }}) yang dibayarkan sesuai skema pembayaran yang disepakati."
            </div>

            <div class="berubah-label">Berubah menjadi :</div>

            <div class="berubah-isi">
                "Cara Pembayaran Uang Sewa, total nilai sewa perpanjangan adalah sebesar <strong>Rp&nbsp;{{ number_format($totalAmount, 0, ',', '.') }},-</strong> ({{ $terbilangTotal }}), dengan rincian harga sewa Rp&nbsp;{{ number_format($rentAmount, 0, ',', '.') }},-@if($discountAmount > 0) dan diskon sebesar Rp&nbsp;{{ number_format($discountAmount, 0, ',', '.') }},-@endif. Tidak ada penagihan Deposit Jaminan baru pada Addendum ini (bebas deposit, melanjutkan deposit jaminan dari Perjanjian induk). Uang Sewa tersebut dibayarkan dalam {{ count($schedule) }} termin pembayaran dengan jadwal sebagai berikut:"

                @if(!empty($schedule))
                <table class="termin-table">
                    <thead>
                        <tr>
                            <th style="width: 70px;">Termin</th>
                            <th>Tanggal Jatuh Tempo</th>
                            <th style="text-align: right; width: 120px;">Jumlah Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($schedule as $item)
                            <tr>
                                <td class="termin-col">Termin {{ $loop->iteration }}</td>
                                <td class="date-col">{{ \Carbon\Carbon::parse($item['due_date'])->translatedFormat('d F Y') }}</td>
                                <td class="amount-col">Rp&nbsp;{{ number_format($item['amount'], 0, ',', '.') }},-</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>

        {{-- Ketentuan Denda --}}
        <div class="text-justify" style="margin-top: 1.5pt;">
            Dengan ketentuan bilamana Pihak Kedua tidak memenuhi kewajibannya tepat pada waktunya atau setelah tenggang waktu 7 (tujuh) hari kerja, maka Pihak Kedua diwajibkan untuk membayar denda sebesar 10% untuk tiap-tiap hari terlambat membayar angsuran Uang Sewa tersebut, yang harus dibayar seketika dan sekali lunas dengan cara ditransfer ke rekening resmi Pihak Pertama. Jumlah Uang Sewa tersebut adalah untuk sewa ruang kantor Private Office.
        </div>

        {{-- Penutup (LANGSUNG LANJUT TANPA REKENING) --}}
        <div class="penutup">
            Demikian addendum ini dibuat dan berlaku efektif sejak ditandatangani oleh PARA PIHAK, dalam rangkap dua dan bermaterai cukup. Addendum ini merupakan satu kesatuan yang tidak terpisahkan dari Perjanjian sebelumnya dan seluruh ketentuan lainnya yang tidak mengalami perubahan tetap berlaku secara sah dan mengikat kedua belah pihak.
        </div>

        {{-- Tanggal Penandatanganan --}}
        <div style="margin-top: 3pt; margin-bottom: 2pt; font-size: 7.8pt;">
            {{ $signingCity }}, {{ $contractDateCarbon->translatedFormat('j F Y') }}
        </div>

        {{-- Tanda Tangan --}}
        <div class="ttd-container">
            <table class="ttd-table">
                <tr>
                    <td width="42%">
                        <div class="ttd-label">PIHAK PERTAMA</div>
                        <div class="ttd-company">{{ config('company.name', 'PT. URBAN KREASI BERSAMA') }}</div>
                    </td>
                    <td width="16%" style="text-align: center;">
                        <div style="height: 12px;"></div>
                        <div style="height: 50px; text-align: center;">
                            @if(!empty($emateraiImage))
                                <img src="{{ $emateraiImage }}" alt="E-Materai" style="width: 48px; height: 48px; display: block; margin: 0 auto; object-fit: contain;">
                                @if(!empty($emateraiSerial))
                                    <span style="font-size: 4.5pt; color: #444; display: block; margin-top: 1px; font-family: monospace; line-height: 1;">
                                        {{ Str::limit($emateraiSerial, 18, '') }}
                                    </span>
                                @endif
                            @endif
                        </div>
                    </td>
                    <td width="42%">
                        <div class="ttd-label">PIHAK KEDUA</div>
                        <div class="ttd-company">{{ $partyCompany ?: '-' }}</div>
                    </td>
                </tr>
                <tr>
                    <td width="42%">
                        <div style="position: relative; height: 52px; text-align: left;">
                            @if(!empty($stampImage))
                                <img src="{{ $stampImage }}" alt="Cap Urban" style="position: absolute; left: 10px; top: -4px; max-height: 52px; max-width: 100px; z-index: 1;">
                            @endif
                            @if(!empty($directorSignature))
                                <img src="{{ $directorSignature }}" alt="TTD Direktur" style="position: absolute; left: 25px; top: 0px; max-height: 50px; max-width: 120px; z-index: 2;">
                            @endif
                        </div>
                        <div style="font-weight: bold; text-decoration: underline; font-size: 8.2pt;">{{ config('company.director', 'HARRIS') }}</div>
                        <div style="font-size: 7.2pt; color: #444;">{{ config('company.representative_title', 'Direktur') }}</div>
                    </td>
                    <td width="16%"></td>
                    <td width="42%">
                        <div style="height: 52px; text-align: left;">
                            @if(!empty($signature))
                                <img src="{{ $signature }}" alt="TTD Pihak Kedua" style="max-height: 50px; max-width: 130px;">
                            @else
                                <span style="font-size: 7.5pt; color: #b91c1c; font-style: italic; line-height: 42px;">Belum ditandatangani</span>
                            @endif
                        </div>
                        <div style="font-weight: bold; text-decoration: underline; font-size: 8.2pt;">{{ $partyRepresentative }}</div>
                        <div style="font-size: 7.2pt; color: #444;">{{ $partyPosition }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Kotak Verifikasi Dokumen --}}
        <div style="margin-top: 6pt; border-top: 1px solid #d1d5db; padding-top: 4pt;">
            <table width="100%">
                <tr>
                    <td width="80%" style="vertical-align: middle;">
                        <p style="font-size: 6.8pt; color: #4b5563; margin: 0; line-height: 1.25;">
                            <strong>Verifikasi Keaslian Dokumen</strong><br>
                            Scan QR Code di samping untuk memverifikasi keaslian dan status resmi dokumen Addendum secara digital.<br>
                            Dokumen ini diterbitkan secara sah oleh {{ config('company.name', 'PT. URBAN KREASI BERSAMA') }}.
                        </p>
                        <p style="font-size: 6.2pt; color: #6b7280; margin-top: 1px; margin-bottom: 0; word-break: break-all;">
                            {{ $verifyUrl }}
                        </p>
                    </td>
                    <td width="20%" style="text-align: right; vertical-align: middle;">
                        @if(!empty($qr))
                            <img src="data:image/svg+xml;base64,{{ $qr }}" width="56" height="56" style="display: block; margin-left: auto;" />
                        @endif
                    </td>
                </tr>
            </table>
            <div style="font-size: 1pt; color: #ffffff; line-height: 1pt;">{{ $marker }}</div>
        </div>
    </div>

</body>
</html>
