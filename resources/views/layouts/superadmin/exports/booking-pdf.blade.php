<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Booking Report</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: 9px; }
        .summary { margin: 10px 0 12px; font-size: 10px; }
        .summary strong { color: #059669; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 5px; text-align: left; }
        th { background: #f3f4f6; font-size: 8px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        .settlement { color: #059669; font-weight: bold; }
        .pending { color: #d97706; font-weight: bold; }
        .other { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>
    <h1>📅 Booking Report</h1>
    <p class="muted">
        @if(!empty($filters['dateFrom']) || !empty($filters['dateTo']))
            Periode: {{ $filters['dateFrom'] ?? '…' }} s/d {{ $filters['dateTo'] ?? '…' }} &middot;
        @endif
        @if(!empty($filters['mitra'])) Mitra: {{ $filters['mitra'] }} &middot; @endif
        @if(!empty($filters['branch'])) Cabang: {{ $filters['branch'] }} &middot; @endif
        @if(!empty($filters['service'])) Layanan: {{ $filters['service'] }} &middot; @endif
        @if(!empty($filters['status'])) Status: {{ $filters['status'] }} &middot; @endif
        Dicetak: {{ now()->format('d M Y H:i') }}
    </p>

    <p class="summary">
        {{ $rows->count() }} transaksi &middot;
        Total Revenue (settlement): <strong>Rp {{ number_format($rows->where('paymentStatus', 'settlement')->sum('revenue'), 0, ',', '.') }}</strong>
    </p>

    <table>
        <thead>
            <tr>
                <th>Booking ID</th>
                <th>Customer</th>
                <th>Mitra</th>
                <th>Branch</th>
                <th>Service</th>
                <th>Date</th>
                <th class="num">Amount (Rp)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['id'] }}</td>
                    <td>{{ $r['customerName'] }}</td>
                    <td>{{ $r['mitraName'] }}</td>
                    <td>{{ $r['branchName'] }}</td>
                    <td>{{ $r['serviceType'] }}</td>
                    <td>{{ $r['date'] }}</td>
                    <td class="num">{{ number_format($r['revenue'], 0, ',', '.') }}</td>
                    <td class="{{ $r['paymentStatus'] === 'settlement' ? 'settlement' : ($r['paymentStatus'] === 'pending' ? 'pending' : 'other') }}">
                        {{ ucfirst($r['paymentStatus']) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center; padding:16px;">Tidak ada transaksi untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
