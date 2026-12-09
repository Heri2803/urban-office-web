<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Addendum {{ $addendum->roman_order }} - {{ $addendum->addendum_number }}</title>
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
            font-size: 8.8pt;
            line-height: 1.38;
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
            padding: 24mm 22mm 18mm 22mm;
            box-sizing: border-box;
            position: relative;
        }

        .page-break {
            page-break-after: always;
        }

        p {
            margin: 0 0 4pt 0;
            text-align: justify;
        }

        .text-justify {
            text-align: justify;
            margin-bottom: 4pt;
            font-size: 8.8pt;
            line-height: 1.38;
        }

        /* Header / Judul Dokumen */
        .doc-title {
            text-align: center;
            margin-bottom: 9pt;
        }

        .doc-title h2 {
            font-size: 11.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 2pt;
        }

        .doc-title p {
            font-size: 8.8pt;
            text-decoration: underline;
            margin: 0;
            text-align: center;
        }

        /* Para Pihak */
        .pihak-table {
            width: 100%;
            margin-bottom: 3.5pt;
            font-size: 8.8pt;
        }

        .pihak-table td {
            vertical-align: top;
            padding: 0.8pt 0;
        }

        .pihak-table td:first-child { width: 85px; }
        .pihak-table td:nth-child(2) { width: 12px; text-align: center; }

        .pihak-label {
            font-weight: bold;
            margin-bottom: 4pt;
            font-size: 8.8pt;
        }

        /* Section Title */
        .section-title {
            font-weight: bold;
            font-size: 9.2pt;
            margin-top: 5pt;
            margin-bottom: 3pt;
        }

        /* Pasal-Pasal */
        .pasal-item {
            text-align: justify;
            margin-bottom: 4pt;
            font-size: 8.8pt;
            line-height: 1.38;
        }

        .pasal-sebelum {
            margin: 1.5pt 0;
            padding-left: 14pt;
            text-align: justify;
            font-size: 8.8pt;
            line-height: 1.38;
        }

        .berubah-label {
            margin: 1.5pt 0 0.5pt 0;
            font-weight: bold;
            font-size: 8.8pt;
        }

        .berubah-isi {
            margin: 0.5pt 0 3pt 0;
            padding-left: 14pt;
            text-align: justify;
            font-size: 8.8pt;
            line-height: 1.38;
        }

        /* Rekening Table - Gaya Legal Formal */
        .rekening-table {
            width: 100%;
            margin: 5pt 0 8pt 0;
            font-size: 8.8pt;
        }

        .rekening-table td {
            padding: 2pt 0;
            vertical-align: top;
        }

        .rekening-table td:first-child { width: 125px; color: #333; }
        .rekening-table td:nth-child(2) { width: 14px; text-align: center; }

        /* Penutup */
        .penutup {
            text-align: justify;
            margin-top: 14pt;
            margin-bottom: 12pt;
            font-size: 8.8pt;
            line-height: 1.45;
        }

        /* Tanda Tangan */
        .ttd-container {
            margin-top: 16pt;
            margin-bottom: 18pt;
        }

        .ttd-table {
            width: 100%;
            font-size: 8.8pt;
        }

        .ttd-table td {
            vertical-align: top;
            padding: 0;
        }

        .ttd-label {
            font-weight: bold;
            margin-bottom: 2pt;
            font-size: 9pt;
        }

        .ttd-company {
            margin-bottom: 4pt;
            font-size: 8.8pt;
        }
    </style>
</head>
<body>

    {{-- HALAMAN 1 — COVER POLOS GAMBAR RESMI --}}
    <div class="cover-page">
        <img class="cover-img" src="{{ public_path('assets/cover_addendum.jpg') }}" alt="Cover Addendum">
    </div>

    {{-- Watermark Background Layer (Halaman 2 & 3) --}}
    <div class="bg-layer">
        <img src="{{ public_path('assets/template bg page perjanjian.jpeg') }}" alt="">
    </div>

    @if(!empty($isPreview))
    {{-- Watermark DRAFT / PREVIEW untuk dokumen yang belum bermaterai --}}
    <div style="position: fixed; top: 38%; left: -2cm; width: 22cm; text-align: center; z-index: 999; transform: rotate(-35deg); opacity: 0.16;">
        <p style="font-family: 'Helvetica', Arial, sans-serif; font-size: 38pt; font-weight: bold; color: #dc2626; border: 4pt solid #dc2626; padding: 10pt 18pt; display: inline-block; letter-spacing: 4px; text-transform: uppercase;">
            PREVIEW / DRAFT<br><span style="font-size: 18pt; letter-spacing: 2px;">BELUM BERMATERAI</span>
        </p>
    </div>
    @endif

    {{-- =============================================
         HALAMAN 2: JUDUL, PARA PIHAK, KESEPAKATAN, PASAL 2, PASAL 4, & KETENTUAN DENDA
    ============================================= --}}
    <div class="page-content page-break">
        <div class="doc-title">
            <h2>Addendum {{ $addendum->roman_order }}</h2>
            <p>Nomor: {{ $addendum->addendum_number }}</p>
        </div>

        <div class="text-justify">
            Perpanjangan Perjanjian Sewa Menyewa Kantor Virtual (Virtual Office) antara
            {{ config('company.name') }} (Urban Office) dengan
            {{ $transaction->company_name ?? $transaction->nama_lengkap }}
        </div>

        <div class="text-justify">
            Pada hari ini {{ $addendum->addendum_date ? $addendum->addendum_date->translatedFormat('l') : now()->translatedFormat('l') }},
            {{ $addendum->addendum_date ? $addendum->addendum_date->translatedFormat('j F Y') : now()->translatedFormat('j F Y') }}
            yang bertanda tangan di bawah ini:
        </div>

        {{-- PIHAK PERTAMA --}}
        <table class="pihak-table">
            <tr><td>Nama</td><td>:</td><td>{{ config('company.director') }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>{{ config('company.representative_title') }}</td></tr>
            <tr><td>Perusahaan</td><td>:</td><td>{{ config('company.name') }}</td></tr>
            <tr>
                <td>Alamat</td><td>:</td>
                <td>{{ config('company.address') }}, {{ config('company.city') }}</td>
            </tr>
        </table>
        <div class="pihak-label">Selanjutnya disebut "PIHAK PERTAMA"</div>

        {{-- PIHAK KEDUA --}}
        @php
            $representativePosition = filled($transaction->representative_position ?? null) ? $transaction->representative_position : null;
        @endphp
        <table class="pihak-table">
            <tr><td>Nama</td><td>:</td><td>{{ $transaction->nama_lengkap }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>{{ $representativePosition ?? 'Penyewa Urban' }}</td></tr>
            <tr><td>Perusahaan</td><td>:</td><td>{{ $transaction->company_name ?? '-' }}</td></tr>
            <tr>
                <td>Alamat</td><td>:</td>
                <td>{{ $transaction->location->address ?? config('company.address') }},
                    {{ $transaction->location->city->name ?? config('company.city') }}</td>
            </tr>
        </table>
        <div class="pihak-label">Selanjutnya disebut "PIHAK KEDUA"</div>

        {{-- Referensi Kelanjutan Dokumen --}}
        <div class="text-justify">
            @if($parentAddendum)
                PARA PIHAK sebelumnya telah menandatangani Addendum Perjanjian Sewa Menyewa kantor virtual antara
                {{ config('company.name') }} dengan {{ $transaction->company_name ?? $transaction->nama_lengkap }}
                tertanggal {{ $parentAddendum->addendum_date?->translatedFormat('j F Y') ?? '-' }}
                nomor: {{ $parentAddendum->addendum_number ?? '-' }};
            @else
                PARA PIHAK sebelumnya telah menandatangani Perjanjian Sewa Menyewa kantor virtual antara
                {{ config('company.name') }} dengan {{ $transaction->company_name ?? $transaction->nama_lengkap }}
                tertanggal {{ $originalContract->contract_date?->translatedFormat('j F Y') ?? '-' }}
                nomor: {{ $originalContract->contract_number ?? '-' }};
            @endif
        </div>

        {{-- Kesepakatan --}}
        <div class="text-justify">
            Atas hal-hal tersebut diatas, maka PARA PIHAK telah sepakat untuk menandatangani addendum
            dari Perpanjangan Perjanjian Sewa Menyewa Kantor Virtual (selanjutnya disebut
            "Addendum {{ $addendum->roman_order }}")
            dengan ini menerangkan hal-hal lebih lanjut sebagai berikut:
        </div>

        {{-- Section Title --}}
        <div class="section-title">Perubahan dan Penambahan Ketentuan</div>

        {{-- PASAL 2 — DURASI --}}
        <div class="pasal-item">
            1.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Pasal 2 ayat (1)/2.1 sebelumnya berbunyi:

            <div class="pasal-sebelum">
                @if($parentAddendum)
                    "Perjanjian ini dilangsungkan untuk jangka waktu
                    {{ $parentAddendum->duration_text }}
                    kecuali diakhiri lebih awal oleh salah satu pihak berdasarkan ketentuan dalam
                    Perjanjian ini, terhitung sejak tanggal
                    {{ $parentAddendum->formatted_start_date }}
                    hingga {{ $parentAddendum->formatted_end_date }}."
                @else
                    "Perjanjian ini dilangsungkan untuk jangka waktu
                    {{ $originalContract->duration_text ?? ($originalContract->transaction->bulan . ' (' . $addendum->numberToWordsPublic($originalContract->transaction->bulan ?? 12) . ') bulan') }}
                    kecuali diakhiri lebih awal oleh salah satu pihak berdasarkan ketentuan dalam
                    Perjanjian ini, terhitung sejak tanggal
                    {{ $originalContract->formatted_start_date ?? '-' }}
                    hingga {{ $originalContract->formatted_end_date ?? '-' }}."
                @endif
            </div>

            <div class="berubah-label">Berubah Menjadi :</div>

            <div class="berubah-isi">
                "Perjanjian ini dilangsungkan untuk jangka waktu
                {{ $addendum->duration_text }}
                kecuali diakhiri lebih awal oleh salah satu pihak berdasarkan ketentuan dalam
                Perjanjian ini, terhitung sejak tanggal
                {{ $addendum->formatted_start_date }}
                hingga {{ $addendum->formatted_end_date }}."
            </div>
        </div>

        {{-- PASAL 4 — PEMBAYARAN --}}
        <div class="pasal-item">
            2.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Pasal 4 ayat (2)/4.2 sebelumnya berbunyi:<br>

            <div class="pasal-sebelum">
                @if($parentAddendum)
                    Cara Pembayaran Uang Sewa, Uang Sewa untuk
                    {{ $parentAddendum->duration_text }}
                    total sejumlah Rp&nbsp;{{ number_format($parentAddendum->gross_amount, 0, ',', '.') }},-
                    ({{ $terbilang_sebelum }})
                    yang akan dibayarkan dalam 1 termin yaitu:<br>
                    1.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Rp&nbsp;{{ number_format($parentAddendum->gross_amount, 0, ',', '.') }},-
                    ({{ $terbilang_sebelum }})
                    pada saat kontrak ditandatangani atau tanggal {{ $parentAddendum->formatted_addendum_date }}
                @else
                    @php
                        $origTxAmount = max(0, (int) ($originalContract->transaction->gross_amount ?? 0) - (int) ($originalContract->transaction->bundling_amount ?? 0));
                    @endphp
                    Cara Pembayaran Uang Sewa, Uang Sewa untuk jangka waktu
                    {{ $originalContract->transaction->bulan ?? 12 }}
                    ({{ $addendum->numberToWordsPublic($originalContract->transaction->bulan ?? 12) }})
                    bulan total sejumlah
                    Rp&nbsp;{{ number_format($origTxAmount, 0, ',', '.') }},-
                    ({{ $terbilang_original }})
                    yang akan dibayarkan dalam 1 termin yaitu:<br>
                    1.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Rp&nbsp;{{ number_format($origTxAmount, 0, ',', '.') }},-
                    ({{ $terbilang_original }})
                    pada saat kontrak ditandatangani atau tanggal
                    {{ $originalContract->formatted_contract_date }}
                @endif
            </div>

            <div class="berubah-label">Berubah menjadi :</div>

            <div class="berubah-isi">
                Cara Pembayaran Uang Sewa, Uang Sewa untuk
                {{ $addendum->duration_text }}
                total sejumlah Rp&nbsp;{{ number_format($addendum->gross_amount, 0, ',', '.') }},-
                ({{ $terbilang_baru }})
                yang akan dibayarkan dalam 1 termin yaitu:<br>
                1.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Rp&nbsp;{{ number_format($addendum->gross_amount, 0, ',', '.') }},-
                ({{ $terbilang_baru }})
                pada saat kontrak ditandatangani atau tanggal {{ $addendum->formatted_addendum_date }}.
            </div>
        </div>

        {{-- Ketentuan Denda (DINAIKKAN KE HALAMAN 2) --}}
        <div class="text-justify" style="margin-top: 4pt;">
            Dengan ketentuan bilamana Pihak Kedua tidak memenuhi kewajibannya tepat pada waktunya atau
            setelah tenggang waktu 7 (tujuh) hari kerja, maka Pihak Kedua diwajibkan untuk membayar denda
            sebesar 10% untuk tiap-tiap hari terlambat membayar angsuran Uang Sewa tersebut, yang harus
            dibayar tiap-tiap hari dengan seketika dan sekali lunas dengan cara ditransfer ke rekening Pihak
            Pertama. Jumlah Uang Sewa tersebut adalah untuk Kantor Virtual (Virtual Office) paket office.
        </div>
    </div>

    {{-- =============================================
         HALAMAN 3: INFO REKENING, PENUTUP, TANDA TANGAN & VERIFIKASI
    ============================================= --}}
    <div class="page-content">
        {{-- Section Title Rekening --}}
        <div class="section-title" style="margin-top: 0; margin-bottom: 6pt;">Ketentuan Rekening Pembayaran</div>

        <div class="text-justify">
            Pembayaran Uang Sewa dan/atau kewajiban finansial lainnya berdasarkan Addendum ini wajib disetorkan melalui transfer ke Rekening resmi Pihak Pertama sebagai berikut:
        </div>

        <table class="rekening-table">
            <tr>
                <td>Bank Tujuan</td>
                <td>:</td>
                <td><strong>{{ config('company.bank_name') }}</strong></td>
            </tr>
            <tr>
                <td>Nomor Rekening</td>
                <td>:</td>
                <td><strong>{{ config('company.bank_account') }}</strong></td>
            </tr>
            <tr>
                <td>Atas Nama</td>
                <td>:</td>
                <td><strong>{{ config('company.bank_holder') }}</strong></td>
            </tr>
            <tr>
                <td>Portal Layanan</td>
                <td>:</td>
                <td>my.urbanoffice.id</td>
            </tr>
        </table>

        {{-- Penutup --}}
        <div class="penutup">
            Demikian addendum ini dibuat dan berlaku efektif sejak ditandatangani oleh PARA PIHAK, dalam
            rangkap dua dan bermaterai cukup. Addendum ini merupakan satu kesatuan yang tidak terpisahkan
            dari Perjanjian sebelumnya dan seluruh ketentuan lainnya yang tidak mengalami perubahan tetap
            berlaku secara sah dan mengikat kedua belah pihak.
        </div>

        {{-- Tanggal Penandatanganan --}}
        <div style="margin-top: 18pt; margin-bottom: 12pt; font-size: 8.8pt;">
            {{ $transaction->location->city->name ?? config('company.city', 'Surabaya') }},
            {{ $addendum->addendum_date ? $addendum->addendum_date->translatedFormat('j F Y') : now()->translatedFormat('j F Y') }}
        </div>

        {{-- Tanda Tangan --}}
        <div class="ttd-container">
            <table class="ttd-table">
                <tr>
                    <td width="42%">
                        <div class="ttd-label">PIHAK PERTAMA</div>
                        <div class="ttd-company">{{ config('company.name') }}</div>
                    </td>
                    <td width="16%" style="text-align: center;">
                        <div style="height: 18px;"></div>
                        <div style="height: 64px; text-align: center;">
                            @if(!empty($emateraiBase64))
                                <img src="{{ $emateraiBase64 }}" alt="E-Materai" style="width: 58px; height: 58px; display: block; margin: 0 auto; object-fit: contain;">
                                @if(!empty($addendum->ematerai_serial_number))
                                    <span style="font-size: 5pt; color: #444; display: block; margin-top: 2px; font-family: monospace; line-height: 1;">
                                        {{ Str::limit($addendum->ematerai_serial_number, 18, '') }}
                                    </span>
                                @endif
                            @endif
                        </div>
                    </td>
                    <td width="42%">
                        <div class="ttd-label">PIHAK KEDUA</div>
                        <div class="ttd-company">{{ $transaction->company_name ?? '-' }}</div>
                    </td>
                </tr>
                <tr>
                    <td width="42%">
                        <div style="height: 64px; text-align: left;">
                            @if(!empty($directorSignature))
                                <img src="{{ $directorSignature }}" alt="TTD Direktur" style="max-height: 62px; max-width: 170px;">
                            @endif
                        </div>
                        <div style="font-weight: bold; text-decoration: underline; font-size: 9pt;">{{ config('company.director') }}</div>
                        <div style="font-size: 8pt; color: #444;">{{ config('company.representative_title') }}</div>
                    </td>
                    <td width="16%"></td>
                    <td width="42%">
                        <div style="height: 64px; text-align: left;">
                            @if(!empty($customerSignature))
                                <img src="{{ $customerSignature }}" alt="TTD Pihak Kedua" style="max-height: 62px; max-width: 170px;">
                            @else
                                <span style="font-size: 8pt; color: #b91c1c; font-style: italic;">Belum ditandatangani</span>
                            @endif
                        </div>
                        <div style="font-weight: bold; text-decoration: underline; font-size: 9pt;">{{ $transaction->nama_lengkap }}</div>
                        <div style="font-size: 8pt; color: #444;">{{ $representativePosition ?? 'Penyewa' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Kotak Verifikasi Dokumen --}}
        <div style="margin-top: 36pt; border-top: 1px solid #d1d5db; padding-top: 8pt;">
            <table width="100%">
                <tr>
                    <td width="78%" style="vertical-align: middle;">
                        <p style="font-size: 7.5pt; color: #4b5563; margin: 0; line-height: 1.35;">
                            <strong>Verifikasi Keaslian Dokumen</strong><br>
                            Scan QR Code di samping untuk memverifikasi keaslian dan status resmi dokumen Addendum secara digital.<br>
                            Dokumen ini diterbitkan secara sah oleh {{ config('company.name') }}.
                        </p>
                        <p style="font-size: 7pt; color: #6b7280; margin-top: 3px; margin-bottom: 0; word-break: break-all;">
                            {{ $addendum->public_verify_url ?? route('addendum.public.verify', ['token' => $addendum->public_token ?? '-']) }}
                        </p>
                    </td>
                    <td width="22%" style="text-align: right; vertical-align: middle;">
                        @if(!empty($qrCodeBase64))
                            <img src="{{ $qrCodeBase64 }}" width="76" height="76" style="display: block; margin-left: auto;" />
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>