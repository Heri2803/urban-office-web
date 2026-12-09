@php
    $type = $type ?? 'contract';
    $rawStatus = $status ?? ($processingStatus ?? $contractStatus ?? ($paymentStatus ?? 'draft'));

    if ($type === 'kind') {
        [$label, $badgeClass, $icon] = match ((string) $rawStatus) {
            'transfer' => ['Pindah Unit', 'bg-blue-50 text-blue-700 border-blue-200', 'fa-right-left'],
            default => ['Perpanjangan', 'bg-purple-50 text-purple-700 border-purple-200', 'fa-rotate'],
        };
    } elseif ($type === 'payment') {
        [$label, $badgeClass, $icon] = match ((string) $rawStatus) {
            'settlement', 'paid', 'capture' => ['Lunas (Settlement)', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'fa-check-circle'],
            'pending' => ['Menunggu Pembayaran', 'bg-amber-50 text-amber-700 border-amber-200', 'fa-clock'],
            'expire', 'expired' => ['Kedaluwarsa (Expire)', 'bg-gray-100 text-gray-600 border-gray-200', 'fa-calendar-xmark'],
            'cancel', 'cancelled', 'deny' => ['Dibatalkan', 'bg-red-50 text-red-700 border-red-200', 'fa-xmark-circle'],
            default => [ucfirst((string) $rawStatus), 'bg-gray-50 text-gray-600 border-gray-200', 'fa-circle-info'],
        };
    } else {
        [$label, $badgeClass, $icon] = match ((string) $rawStatus) {
            'active' => ['Aktif', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'fa-circle-check'],
            'conflict' => ['Perlu Rekonsiliasi', 'bg-rose-50 text-rose-700 border-rose-200', 'fa-triangle-exclamation'],
            'expired' => ['Expired', 'bg-orange-50 text-orange-700 border-orange-200', 'fa-clock'],
            'terminated' => ['Terminated', 'bg-red-100 text-red-800 border-red-300', 'fa-ban'],
            'renewed' => ['Diperpanjang', 'bg-purple-50 text-purple-700 border-purple-200', 'fa-rotate'],
            'draft', 'pending' => ['Menunggu Termin Pertama', 'bg-amber-50 text-amber-700 border-amber-200', 'fa-hourglass-half'],
            default => [ucfirst((string) $rawStatus), 'bg-gray-50 text-gray-600 border-gray-200', 'fa-circle-info'],
        };
    }
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
    <i class="fas {{ $icon }} text-[10px]" aria-hidden="true"></i>
    <span>{{ $label }}</span>
</span>
