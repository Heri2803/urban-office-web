<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Surat Keterangan Domisili - {{ $suratDomisili->nomor_surat }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            color: #111;
            line-height: 1.35;
            text-align: justify;
            margin: 0;
            padding: 0;
        }

        /* Layer background membentang penuh dari ujung ke ujung kanvas (0 margin) */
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

        /* Container isi surat dengan margin / padding seimbang */
        .content-container {
            padding-top: 3.3cm;
            padding-bottom: 1.5cm;
            padding-left: 2.2cm;
            padding-right: 3.5cm;
        }

        /* Header Logo */
        .header-wrap {
            margin-bottom: 16pt;
        }

        .header-logo {
            height: 38pt;
            display: block;
        }

        /* Judul Dokumen */
        .doc-title-wrap {
            text-align: center;
            margin-bottom: 14pt;
        }

        .doc-title {
            font-size: 11.5pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
            margin-bottom: 2pt;
        }

        .doc-number {
            font-size: 10.5pt;
            font-weight: normal;
        }

        /* Paragraphs */
        p {
            margin-bottom: 6pt;
            text-align: justify;
        }

        /* Form Table Layout */
        .info-table {
            width: 100%;
            margin-left: 6pt;
            margin-bottom: 8pt;
            border-collapse: collapse;
        }

        .info-table td {
            vertical-align: top;
            padding: 1.5pt 0;
            font-size: 10.5pt;
        }

        .info-table .col-label {
            width: 135pt;
            color: #222;
        }

        .info-table .col-separator {
            width: 12pt;
            text-align: center;
        }

        .info-table .col-value {
            color: #000;
        }

        .font-bold {
            font-weight: bold;
        }

        .italic {
            font-style: italic;
        }

        .statement-text {
            margin-top: 6pt;
            margin-bottom: 6pt;
            line-height: 1.45;
        }

        .closing-text {
            margin-top: 6pt;
            margin-bottom: 12pt;
            line-height: 1.45;
        }

        /* Keterangan box */
        .ket-wrap {
            margin-bottom: 12pt;
            font-size: 10pt;
            line-height: 1.35;
        }

        /* Signature block */
        .signature-section {
            width: 100%;
            margin-top: 10pt;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-box {
            width: 210pt;
            text-align: center;
            vertical-align: top;
            padding-left: 20pt;
        }

        .signature-city-date {
            margin-bottom: 2pt;
        }

        .signature-company {
            font-weight: normal;
            margin-bottom: 4pt;
        }

        .stamp-area {
            height: 48pt;
            margin: 2pt 0;
            position: relative;
            text-align: center;
        }

        .stamp-img {
            max-height: 44pt;
            max-width: 120pt;
            display: inline-block;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 2pt;
        }

        /* Fixed Footer at bottom */
        .footer-fixed {
            position: fixed;
            bottom: 1.25cm;
            left: 2.2cm;
            right: 3.5cm;
            font-size: 7.5pt;
            color: #444;
            line-height: 1.35;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .footer-table td {
            vertical-align: bottom;
            padding: 0;
        }

        .footer-left {
            text-align: left;
            font-size: 7.5pt;
            color: #444;
        }

        .footer-right {
            text-align: right;
            font-size: 7.5pt;
            color: #444;
            white-space: nowrap;
            padding-left: 10pt;
        }
    </style>
</head>
<body>

    {{-- Full-Page Background Layer (A4: 21cm x 29.7cm - menutupi seluruh kanvas tanpa margin) --}}
    @if(file_exists(public_path('assets/template_bg_surat_domisili.png')))
        <div class="bg-layer">
            <img src="{{ public_path('assets/template_bg_surat_domisili.png') }}" />
        </div>
    @else
        {{-- Header: Logo Urban Office Fallback --}}
        <div style="padding: 1.5cm 2.2cm 0 2.2cm;">
            <img class="header-logo" src="{{ public_path('assets/LOGO_URBAN_OFFICE.png') }}" alt="Urban Office" />
        </div>
    @endif

    {{-- Container Isi Dokumen (Padding atas, bawah, serta margin kanan & kiri yang rapi) --}}
    <div class="content-container">

        {{-- Judul Surat & Nomor --}}
        <div class="doc-title-wrap">
            <div class="doc-title">SURAT KETERANGAN DOMISILI</div>
            <div class="doc-number">No. {{ $suratDomisili->nomor_surat }}</div>
        </div>

    {{-- Pembuka Pihak Pertama --}}
    <p>Yang bertanda tangan di bawah ini :</p>

    <table class="info-table">
        <tr>
            <td class="col-label">Nama Perusahaan</td>
            <td class="col-separator">:</td>
            <td class="col-value font-bold">{{ config('company.name', 'PT. URBAN KREASI BERSAMA') }}</td>
        </tr>
        <tr>
            <td class="col-label">Nama</td>
            <td class="col-separator">:</td>
            <td class="col-value">{{ $suratDomisili->signatory_name ?? config('company.director', 'Harris') }}</td>
        </tr>
        <tr>
            <td class="col-label">Jabatan</td>
            <td class="col-separator">:</td>
            <td class="col-value">{{ $suratDomisili->signatory_position ?? config('company.representative_title', 'Direktur') }}</td>
        </tr>
        <tr>
            <td class="col-label">Alamat Kantor</td>
            <td class="col-separator">:</td>
            <td class="col-value">Gedung Urban Office : {{ config('company.full_address', 'Jl. Dr. Ir. H. Soekarno No. 470 RT 002 RW 009 Kel. Kedung Baruk Kec. Rungkut, Surabaya Jawa Timur 60298') }}</td>
        </tr>
        <tr>
            <td class="col-label">No. Telepon</td>
            <td class="col-separator">:</td>
            <td class="col-value">{{ config('company.phone', '031 - 87855578') }}</td>
        </tr>
    </table>

    {{-- Pembuka Pihak Kedua --}}
    <p>Dengan ini menerangkan bahwa,</p>

    <table class="info-table">
        <tr>
            <td class="col-label">Nama Perusahaan</td>
            <td class="col-separator">:</td>
            <td class="col-value font-bold">{{ strtoupper($suratDomisili->company_name) }}</td>
        </tr>
        <tr>
            <td class="col-label">Nama Penyewa</td>
            <td class="col-separator">:</td>
            <td class="col-value font-bold">{{ strtoupper($suratDomisili->tenant_name) }}</td>
        </tr>
        <tr>
            <td class="col-label">NPWP / NIK</td>
            <td class="col-separator">:</td>
            <td class="col-value">
                {{ $suratDomisili->npwp ?: '-' }} / {{ $suratDomisili->nik ?: '-' }}
            </td>
        </tr>
        <tr>
            <td class="col-label">Jabatan</td>
            <td class="col-separator">:</td>
            <td class="col-value">{{ $suratDomisili->position ?? 'Direktur/Penyewa' }}</td>
        </tr>
    </table>

    {{-- Klausul Pernyataan Domisili --}}
    @php
        $branchCity = $suratDomisili->location->city->name ?? 'Surabaya';
        $branchAddress = $suratDomisili->building_address;
        // Pastikan format diakhiri titik
        $branchAddress = rtrim($branchAddress, " .") . '.';
    @endphp
    <p class="statement-text">
        Adalah benar berkantor di <strong>Urban Office {{ $branchCity }}</strong> yang beralamat di <strong>{{ $branchAddress }}</strong> dan sedang dalam proses pengurusan Surat Keterangan Domisili Usaha dari Kelurahan setempat.
    </p>

    <p class="closing-text">
        Demikian surat keterangan domisili gedung ini kami buat untuk keperluan administrasi kelengkapan Domisili Perusahaan.
    </p>

    {{-- Keterangan Masa Berlaku --}}
    <div class="ket-wrap">
        <div><em>Ket : Diterbitkan sesuai permohonan dari</em></div>
        <div class="font-bold">{{ strtoupper($suratDomisili->tenant_name) }}</div>
        <div class="italic">berlaku sampai dengan {{ \Carbon\Carbon::parse($suratDomisili->valid_until)->translatedFormat('d F Y') }}</div>
    </div>

    {{-- Tanda Tangan & Stempel --}}
    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td style="width: 52%;"></td>
                <td class="signature-box">
                    <div class="signature-city-date">
                        {{ $branchCity }}, {{ \Carbon\Carbon::parse($suratDomisili->issued_date)->translatedFormat('d F Y') }}
                    </div>
                    <div class="signature-company font-bold">
                        {{ config('company.name', 'PT. URBAN KREASI BERSAMA') }}
                    </div>

                    <div class="stamp-area" style="position: relative; height: 58pt; text-align: center; margin: 2pt 0;">
                        {{-- Cap Kotak Stempel Urban Office (Base64 agar pasti ter-render di DomPDF) --}}
                        @php
                            $stempelFile = null;
                            if (file_exists(public_path('templates/stempel_urban.png'))) {
                                $stempelFile = public_path('templates/stempel_urban.png');
                            } elseif (file_exists(public_path('templates/stempel_urban-removebg-preview.png'))) {
                                $stempelFile = public_path('templates/stempel_urban-removebg-preview.png');
                            } elseif (file_exists(public_path('assets/stempel_urban.png'))) {
                                $stempelFile = public_path('assets/stempel_urban.png');
                            }
                            $stempelBase64 = $stempelFile ? 'data:image/png;base64,' . base64_encode(file_get_contents($stempelFile)) : null;
                        @endphp

                        @if($stempelBase64)
                            <img src="{{ $stempelBase64 }}" alt="Stempel" style="position: absolute; left: 45pt; top: 6pt; height: 46pt; opacity: 0.88; z-index: 1;" />
                        @endif

                        {{-- Tanda Tangan Direktur --}}
                        @if(file_exists(public_path('assets/TT.png')))
                            <img src="{{ public_path('assets/TT.png') }}" alt="TTD Direktur" style="height: 54pt; max-width: 145pt; position: relative; z-index: 2; display: inline-block;" />
                        @endif
                    </div>

                    <div class="signature-name font-bold underline">
                        {{ $suratDomisili->signatory_name ?? config('company.director', 'Harris') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    </div>{{-- End .content-container --}}

    {{-- Fixed Footer (Dinamis sesuai data lokasi cabang order booking customer) --}}
    @php
        $loc = $suratDomisili->location;
        $locName = $loc->name ?? '';
        $locNameClean = trim(preg_replace('/^Urban Office\s*[-–]?\s*/i', '', $locName));
        $footerBranchTitle = $locNameClean ? "Urban Office {$locNameClean}" : "Urban Office Center";

        $footerAddress = $suratDomisili->building_address ?: ($loc->address ?? config('company.full_address'));
        $footerAddressClean = rtrim($footerAddress, " .");
        $footerPhone = (!empty($loc->phone)) ? $loc->phone : config('company.phone', '031-87855578');
    @endphp
    <div class="footer-fixed">
        <table class="footer-table">
            <tr>
                <td class="footer-left">
                    <span>{{ $footerBranchTitle }} : {{ $footerAddressClean }}</span>
                    <span style="white-space: nowrap;"> - Telp {{ $footerPhone }}</span>
                </td>
                <td class="footer-right">
                    <span>urbanoffice.co.id</span>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
