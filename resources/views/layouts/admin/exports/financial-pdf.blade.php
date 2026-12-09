<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pendapatan & Uang Jaminan - Urban Office</title>
    <style>
        @page {
            margin: 1.2cm 1cm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8pt;
            line-height: 1.4;
            color: #334155;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
            border: none;
        }
        .report-title {
            font-size: 14pt;
            font-weight: bold;
            color: #1e293b;
            margin: 0 0 4px 0;
        }
        .report-subtitle {
            font-size: 8.5pt;
            color: #64748b;
            margin: 0;
        }
        .metadata-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .metadata-table td {
            padding: 6px 10px;
            font-size: 7.5pt;
            border: none;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 5px;
            font-size: 7.5pt;
            border: 1px solid #1e293b;
            text-transform: uppercase;
        }
        .data-table td {
            padding: 5px 5px;
            border: 1px solid #e2e8f0;
            font-size: 7.5pt;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .summary-box {
            margin-top: 15px;
            float: right;
            width: 300px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 8pt;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="report-title">URBAN OFFICE</div>
                <div class="report-subtitle">Laporan Monitoring Finansial & Uang Jaminan</div>
            </td>
            <td style="text-align: right;">
                <div style="font-size: 8pt; color: #64748b;">Dicetak: {{ $printedAt }}</div>
                <div style="font-size: 8pt; color: #64748b;">Oleh: {{ $printedBy }}</div>
            </td>
        </tr>
    </table>

    <table class="metadata-table">
        <tr>
            <td style="width: 15%; font-weight: bold;">Cabang / Lokasi:</td>
            <td style="width: 35%;">{{ $locationName }}</td>
            <td style="width: 15%; font-weight: bold;">Periode:</td>
            <td style="width: 35%;">{{ $dateFrom ? Carbon\Carbon::parse($dateFrom)->translatedFormat('d M Y') . ' s/d ' . Carbon\Carbon::parse($dateTo)->translatedFormat('d M Y') : 'Semua Periode' }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 14%;">Order ID</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 18%;">Klien / Perusahaan</th>
                <th style="width: 14%;">Layanan</th>
                <th style="width: 10%;">Lokasi</th>
                <th style="width: 10%;" class="text-right">Sewa Dasar</th>
                <th style="width: 10%;" class="text-right">Uang Jaminan</th>
                <th style="width: 11%;" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $index => $trx)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="font-bold">{{ $trx->order_id }}</td>
                <td>{{ $trx->booking_date ? $trx->booking_date->format('d/m/Y') : ($trx->created_at ? $trx->created_at->format('d/m/Y') : '-') }}</td>
                <td>
                    <strong>{{ $trx->company_name ?? $trx->nama_lengkap }}</strong>
                    @if($trx->company_name && $trx->nama_lengkap)
                        <br><span style="font-size: 6.5pt; color: #64748b;">{{ $trx->nama_lengkap }}</span>
                    @endif
                </td>
                <td>{{ $trx->room_type ?? ($trx->room->roomType->name ?? 'Layanan') }}</td>
                <td>{{ $trx->location->name ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($trx->gross_amount - $trx->deposit, 0, ',', '.') }}</td>
                <td class="text-right">{{ $trx->deposit > 0 ? 'Rp ' . number_format($trx->deposit, 0, ',', '.') : '-' }}</td>
                <td class="text-right font-bold">Rp {{ number_format($trx->gross_amount, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center" style="padding: 15px; color: #94a3b8;">Tidak ada data transaksi pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td style="font-weight: bold;">Total Transaksi:</td>
                <td class="text-right">{{ count($transactions) }} Transaksi</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Total Uang Jaminan:</td>
                <td class="text-right font-bold" style="color: #4338ca;">Rp {{ number_format($totalDeposit, 0, ',', '.') }}</td>
            </tr>
            <tr style="background-color: #f1f5f9;">
                <td style="font-weight: bold; font-size: 9pt;">Total Pendapatan (Gross):</td>
                <td class="text-right font-bold" style="font-size: 9pt; color: #ea580c;">Rp {{ number_format($totalGross, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
