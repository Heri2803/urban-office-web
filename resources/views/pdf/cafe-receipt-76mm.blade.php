<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk {{ $order->order_id }}</title>
    <style>
        @page {
            margin: 0pt 10pt 4pt 22pt;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans Mono', monospace, sans-serif;
            font-size: 8pt;
            line-height: 1.25;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .center {
            text-align: center;
        }
        .right {
            text-align: right;
        }
        .bold {
            font-weight: bold;
        }
        .title {
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 0.4pt;
        }
        .sub {
            font-size: 7.5pt;
        }
        .divider {
            border-top: 1px dashed #000000;
            margin: 3.5pt 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            vertical-align: top;
            padding: 1.5pt 0;
            color: #000000;
        }
        .meta td {
            font-size: 8pt;
            padding: 1pt 0;
        }
        .item-name {
            font-weight: bold;
            font-size: 8.5pt;
        }
        .item-sub {
            font-size: 8pt;
        }
        .total-row td {
            font-size: 10pt;
            font-weight: bold;
            padding-top: 3pt;
        }
        .footer {
            margin-top: 4pt;
            text-align: center;
            font-size: 7.5pt;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="center">
        <div class="title">URBAN OFFICE CAFE</div>
        <div class="sub bold">{{ $order->location?->name ?? 'Urban Office' }}</div>
        @if($order->location?->address)
            <div class="sub">{{ $order->location->address }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <table class="meta">
        <tr>
            <td>No. Order</td>
            <td class="right bold">{{ $order->order_id }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="right">{{ optional($order->transaction_time ?? $order->created_at)->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Customer</td>
            <td class="right bold">{{ $order->nama_lengkap ?: ($order->user?->name ?? 'Tamu / Walk-in') }}</td>
        </tr>
        @if($order->room)
            <tr>
                <td>Tujuan</td>
                <td class="right bold">Ruang {{ $order->room->room_number }}</td>
            </tr>
        @endif
        <tr>
            <td>Pembayaran</td>
            <td class="right bold">
                @php
                    $pm = match($order->payment_type) {
                        'manual_cash' => 'Tunai',
                        'manual_qris' => 'QRIS',
                        'manual_transfer' => 'Transfer',
                        'cafe_voucher' => 'Voucher Cafe',
                        default => $order->payment_type ? strtoupper((string) $order->payment_type) : 'Online',
                    };
                    $st = $order->status === 'settlement' ? 'LUNAS' : 'PENDING';
                @endphp
                {{ $pm }} ({{ $st }})
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table>
        @foreach($order->lunches as $item)
            <tr>
                <td colspan="2" class="item-name">{{ $item->lunchOption?->name ?? ('Menu #' . $item->lunch_option_id) }}</td>
            </tr>
            <tr>
                <td class="item-sub">{{ $item->quantity }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                <td class="right item-sub bold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>

    <div class="divider"></div>

    <table>
        @if((float) ($order->bonus_discount ?? 0) > 0)
            <tr>
                <td class="sub">Subtotal</td>
                <td class="right sub">Rp {{ number_format((float) ($order->lunch_total ?? $order->gross_amount), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="sub">Diskon Voucher</td>
                <td class="right sub">-Rp {{ number_format((float) $order->bonus_discount, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="total-row">
            <td>TOTAL</td>
            <td class="right">Rp {{ number_format((float) $order->gross_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if($order->notes)
        <div class="divider"></div>
        <div class="sub">Catatan: {{ $order->notes }}</div>
    @endif

    <div class="divider"></div>

    <div class="footer">
        <div>Terima kasih atas pesanan Anda!</div>
        <div>{{ now()->format('d/m/Y H:i') }}</div>
    </div>
</body>
</html>
