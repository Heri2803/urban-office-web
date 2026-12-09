@php
    if (!isset($coverBase64) || !$coverBase64) {
        $coverPath = public_path('assets/cover SO.jpeg');
        $coverBase64 = is_file($coverPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($coverPath)) : '';
    }
    if (!isset($bgBase64) || !$bgBase64) {
        $bgPath = public_path('assets/template bg page perjanjian.jpeg');
        $bgBase64 = is_file($bgPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($bgPath)) : '';
    }
    if (empty($isPendingInvoicePreview) && empty($stampImage)) {
        $stampPath = public_path('assets/stempel_urban.png');
        $stampImage = is_file($stampPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($stampPath)) : '';
    }
    $contractDateCarbon = \Carbon\Carbon::parse($snapshot['contract_date'] ?? now())->locale('id');
    $signingCity = $snapshot['location']['city'] ?? 'Surabaya';
    $signingDateStr = $contractDateCarbon->translatedFormat('d F Y');
    $partyCompany = $snapshot['party']['company_name'] ?? '';
    $partyRepresentative = $snapshot['party']['nama_lengkap'] ?? '';
    $partyPosition = !empty($snapshot['party']['representative_position'])
        ? $snapshot['party']['representative_position']
        : 'Direktur / Penyewa';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $number ?? 'Perjanjian Sewa Menyewa Private Office' }}</title>
    <style>
        @page {
            margin-top: 2.4cm;
            margin-bottom: 2.8cm;
            margin-left: 3.0cm;
            margin-right: 2.5cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            line-height: 1.35;
            color: #000;
        }
        /* Background halaman berulang otomatis di setiap halaman */
        .page-bg {
            position: fixed;
            top: -2.4cm;
            left: -3.0cm;
            width: 21cm;
            height: 29.7cm;
            z-index: -10;
        }
        /* Cover Halaman Pertama (Full Bleed A4) */
        .cover-page {
            position: absolute;
            top: -2.4cm;
            left: -3.0cm;
            width: 21cm;
            height: 29.7cm;
            z-index: 50;
        }
        .title {
            text-align: center;
            margin-bottom: 14px;
            line-height: 1.32;
        }
        .title-main {
            font-weight: bold;
            font-size: 12pt;
        }
        .title-number {
            font-weight: normal;
            font-size: 10.5pt;
            text-decoration: underline;
            margin-top: 2px;
        }
        .pasal-title {
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
            margin-top: 14px;
            margin-bottom: 6px;
            line-height: 1.28;
            page-break-after: avoid;
        }
        p {
            text-align: justify;
            margin-top: 0;
            margin-bottom: 5px;
        }
        /* Hanging Indent untuk Komparisi (1., 2.) */
        .indent {
            margin-left: 32px;
            text-indent: -32px;
            text-align: justify;
            margin-bottom: 5px;
        }
        /* Hanging Indent untuk Bahwa */
        .bahwa-row {
            margin-left: 72px;
            text-indent: -72px;
            text-align: justify;
            margin-bottom: 5px;
        }
        .bahwa-label {
            display: inline-block;
            width: 68px;
            text-indent: 0;
        }
        /* Hanging Indent untuk Pasal 2 digit (1.1, 17.10, 17.17, dst) */
        .p1 {
            margin-left: 46px;
            text-indent: -46px;
            text-align: justify;
            margin-bottom: 5px;
        }
        .p1-cont {
            margin-left: 46px;
            text-align: justify;
            margin-bottom: 5px;
        }
        /* Hanging Indent untuk Sub-Pasal 3 level (2.2.1, 5.4.1, 8.1.1, 12.1.1, 16.1.1, dst) */
        .p2 {
            margin-left: 94px;
            text-indent: -48px;
            text-align: justify;
            margin-bottom: 4px;
        }
        .p2-cont {
            margin-left: 94px;
            text-align: justify;
            margin-bottom: 4px;
        }
        /* Hanging Indent rapat untuk daftar fasilitas (1..15, a..g) */
        .p2-tight {
            margin-left: 74px;
            text-indent: -28px;
            text-align: justify;
            margin-bottom: 0px;
            line-height: 1.20;
        }
        .keep-together {
            page-break-inside: avoid;
        }
        .num {
            display: inline-block;
            width: 44px;
            text-indent: 0;
        }
        .sub {
            display: inline-block;
            width: 46px;
            text-indent: 0;
        }
        .sub-sm {
            display: inline-block;
            width: 26px;
            text-indent: 0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 10px;
            font-size: 10.5pt;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #222;
            padding: 5px 8px;
            text-align: left;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #f3f4f6;
            font-weight: bold;
        }
        table.info-plain {
            border-collapse: collapse;
            margin-left: 46px;
            margin-bottom: 6px;
            font-size: 11pt;
        }
        table.info-plain td {
            border: none;
            padding: 1px 4px 1px 0;
            vertical-align: top;
        }
        .signature-section {
            margin-top: 12px;
            page-break-inside: avoid;
        }
        table.signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.signature-table td {
            vertical-align: top;
            border: none;
            padding: 0;
            font-size: 11pt;
        }
        .verify-box {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px dashed #ccc;
            font-size: 7.5pt;
            color: #555;
            page-break-inside: avoid;
        }
        .draft-badge {
            color: #a74317;
            font-weight: bold;
            font-size: 8pt;
        }
    </style>
</head>
<body>

    {{-- 1. COVER PAGE (Halaman 1 Penuh - Khusus Kontrak Induk) --}}
    @if(!$version->addendum_id && !empty($coverBase64))
        <div class="cover-page">
            <img src="{{ $coverBase64 }}" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="page-break-after: always; height: 1px;"></div>
    @endif

    {{-- Watermark DRAFT / PREVIEW untuk dokumen yang belum bermaterai --}}
    @if(!empty($isPreview))
    <div style="position: fixed; top: 38%; left: -2cm; width: 22cm; text-align: center; z-index: 999; transform: rotate(-35deg); opacity: 0.16;">
        <p style="font-family: Arial, Helvetica, sans-serif; font-size: 38pt; font-weight: bold; color: #dc2626; border: 4pt solid #dc2626; padding: 10pt 18pt; display: inline-block; letter-spacing: 4px; text-transform: uppercase;">
            {{ !empty($isPendingInvoicePreview) ? 'DRAF' : 'PREVIEW / DRAFT' }}<br><span style="font-size: 22pt; font-weight: normal; letter-spacing: 2px;">{{ !empty($isPendingInvoicePreview) ? 'MENUNGGU PEMBAYARAN' : 'BELUM BERMATERAI' }}</span>
        </p>
    </div>
    @endif

    {{-- 2. BACKGROUND TIAP HALAMAN (Berulang Otomatis) --}}
    @if(!empty($bgBase64))
        <div class="page-bg">
            <img src="{{ $bgBase64 }}" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
    @endif

    {{-- 3. ISI DOKUMEN PERJANJIAN / ADDENDUM --}}
    @yield('document')

    {{-- 4. PENUTUP & PENANDATANGANAN (Sesuai Halaman 14 Referensi) --}}
    <div class="signature-section">
        <p style="text-indent: 36px; margin-bottom: 14px;">Demikianlah Perjanjian Sewa Menyewa ini dibuat dan ditandatangani oleh para pihak secara sah pada tanggal sebagaimana tersebut pada permulaan Perjanjian ini.</p>

        <p style="margin-bottom: 2px;">{{ $signingCity }}, {{ $signingDateStr }}</p>

        <table class="signature-table" style="width: 100%;">
            <tr>
                <td style="width: 50%; vertical-align: top;">
                    Pihak Pertama<br>
                    {{ config('company.name', 'PT. URBAN KREASI BERSAMA') }}
                    <div style="position: relative; height: 82px; width: 250px; margin: 4px 0;">
                        {{-- Layer 1: Stempel Urban Office diperkecil sedikit & digeser ke kanan --}}
                        @if(empty($isPendingInvoicePreview) && !empty($stampImage))
                            <img src="{{ $stampImage }}" style="position: absolute; left: 22px; top: 18px; width: 135px; height: auto; z-index: 1;">
                        @endif
                        {{-- Layer 2: Tanda Tangan Direktur menimpa di atas stempel --}}
                        @if(!empty($directorSignature))
                            <img src="{{ $directorSignature }}" style="position: absolute; left: 45px; top: 8px; width: 175px; height: auto; z-index: 2;">
                        @endif
                    </div>
                    <table style="border-collapse: collapse; font-size: 11pt;">
                        <tr>
                            <td style="width: 52px; padding: 0;">Nama</td>
                            <td style="width: 10px; padding: 0;">:</td>
                            <td style="padding: 0;">{{ config('company.director', 'HARRIS') }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0;">Jabatan</td>
                            <td style="padding: 0;">:</td>
                            <td style="padding: 0;">{{ config('company.representative_title', 'Direktur') }} / Pemberi Sewa</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 50%; vertical-align: top;">
                    <div style="float: right; width: 220px; text-align: left;">
                        Pihak Kedua<br>
                        {{ $partyCompany }}
                        <div style="position: relative; height: 82px; width: 220px; margin: 4px 0;">
                            @if(!empty($emateraiImage))
                                <img src="{{ $emateraiImage }}" style="position: absolute; left: 0; top: 6px; width: 65px; height: auto; z-index: 1;">
                                @if(!empty($emateraiSerial))
                                    <span style="position: absolute; left: 0; top: 72px; font-size: 5.5pt; color: #444; font-family: monospace; line-height: 1;">{{ \Illuminate\Support\Str::limit($emateraiSerial, 18, '') }}</span>
                                @endif
                            @endif
                            @if(!empty($signature))
                                <img src="{{ $signature }}" style="position: absolute; left: {{ !empty($emateraiImage) ? '38px' : '0px' }}; top: 8px; width: 165px; height: auto; z-index: 2;">
                            @endif
                        </div>
                        <table style="border-collapse: collapse; font-size: 11pt;">
                            <tr>
                                <td style="width: 52px; padding: 0;">Nama</td>
                                <td style="width: 10px; padding: 0;">:</td>
                                <td style="padding: 0;">{{ $partyRepresentative }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 0;">Jabatan</td>
                                <td style="padding: 0;">:</td>
                                <td style="padding: 0;">{{ $partyPosition }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        @if(empty($isPendingInvoicePreview))
        <div style="margin-top: 14px; border-top: 1px solid #ccc; padding-top: 8px; page-break-inside: avoid;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 78%; vertical-align: middle; border: none; padding: 0 10px 0 0; text-align: left;">
                        <p style="font-size: 9pt; color: #555; margin: 0; text-align: left; line-height: 1.35;">
                            <strong>Verifikasi Keaslian Dokumen</strong><br>
                            Scan QR Code ini untuk melihat data kontrak secara online.<br>
                            Dokumen ini diterbitkan secara digital oleh PT. Urban Kreasi Bersama.
                        </p>
                        <p style="font-size: 8pt; color: #888; margin: 3px 0 0 0; text-align: left; word-break: break-all;">
                            {{ $verifyUrl }}
                        </p>
                    </td>
                    <td style="width: 22%; text-align: right; vertical-align: middle; border: none; padding: 0;">
                        <img src="data:image/svg+xml;base64,{{ $qr }}" width="72" height="72" style="display: inline-block; margin-left: auto;">
                    </td>
                </tr>
            </table>
            <div style="font-size: 1pt; color: #ffffff; line-height: 1pt;">{{ $marker }}</div>
        </div>
        @endif
    </div>

</body>
</html>
