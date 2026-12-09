<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Revenue Report</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: 10px; }
        .summary { margin: 10px 0 14px; }
        .summary strong { font-size: 14px; color: #059669; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        .badge { font-weight: bold; }
        .settlement { color: #059669; }
        .pending { color: #d97706; }
    </style>
</head>
<body>
    <h1>💰 Revenue Report</h1>
    <p class="muted">
        Periode:
        {{ $filters['startDate'] ?? '—' }} s/d {{ $filters['endDate'] ?? '—' }}
        @if(!empty($filters['mitra'])) &middot; Mitra: {{ $filters['mitra'] }} @endif
        @if(!empty($filters['branch'])) &middot; Cabang: {{ $filters['branch'] }} @endif
        @if(!empty($filters['service'])) &middot; Layanan: {{ $filters['service'] }} @endif
        &middot; Dicetak: {{ now()->format('d M Y H:i') }}
    </p>

    <p class="summary">
        Total Revenue (settlement): <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
        &middot; {{ $rows->count() }} transaksi
    </p>

    <table>
        <thead>
            <tr>
                <th>Transaction ID</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Service</th>
                <th>Branch</th>
                <th>Mitra</th>
                <th>Status</th>
                <th class="num">Amount (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['id'] }}</td>
                    <td>{{ $r['date'] }} {{ $r['time'] }}</td>
                    <td>{{ $r['customer'] }}</td>
                    <td>{{ $r['service'] }}</td>
                    <td>{{ $r['branch'] }}</td>
                    <td>{{ $r['mitra'] }}</td>
                    <td class="badge {{ $r['status'] === 'settlement' ? 'settlement' : 'pending' }}">
                        {{ ucfirst($r['status']) }}
                    </td>
                    <td class="num">{{ number_format($r['amount'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center; padding:16px;">Tidak ada transaksi untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
