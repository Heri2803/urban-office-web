<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Occupancy Report</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: 10px; }
        .metrics { margin: 10px 0 14px; }
        .metrics span { display: inline-block; margin-right: 16px; }
        .metrics strong { color: #4f46e5; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        .high { color: #059669; font-weight: bold; }
        .mid { color: #d97706; font-weight: bold; }
        .low { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>
    <h1>🏢 Occupancy Report</h1>
    <p class="muted">
        Periode: {{ $period['start'] }} s/d {{ $period['end'] }}
        &middot; Dicetak: {{ now()->format('d M Y H:i') }}
    </p>

    <p class="metrics">
        <span>Overall Occupancy: <strong>{{ $metrics['overallOccupancy'] }}%</strong></span>
        <span>Available Hours: <strong>{{ number_format($metrics['availableHours'], 0, ',', '.') }}</strong></span>
        <span>Booked Hours: <strong>{{ number_format($metrics['bookedHours'], 0, ',', '.') }}</strong></span>
        <span>Revenue/Hour: <strong>Rp {{ number_format($metrics['revenuePerHour'], 0, ',', '.') }}</strong></span>
    </p>

    <table>
        <thead>
            <tr>
                <th>Room</th>
                <th>Service</th>
                <th>Branch</th>
                <th class="num">Available (h)</th>
                <th class="num">Booked (h)</th>
                <th class="num">Idle (h)</th>
                <th class="num">Occupancy</th>
                <th class="num">Revenue (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rooms as $room)
                <tr>
                    <td>{{ $room['number'] }}</td>
                    <td>{{ $room['service'] }}</td>
                    <td>{{ $room['branch'] }}</td>
                    <td class="num">{{ $room['availableHours'] }}</td>
                    <td class="num">{{ $room['bookedHours'] }}</td>
                    <td class="num">{{ $room['unutilizedHours'] }}</td>
                    <td class="num {{ $room['occupancy'] >= 80 ? 'high' : ($room['occupancy'] >= 50 ? 'mid' : 'low') }}">
                        {{ $room['occupancy'] }}%
                    </td>
                    <td class="num">{{ number_format($room['revenue'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center; padding:16px;">Tidak ada room untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
