@php
    $expiryMeta = ($invoiceModel ?? null)?->expiryReminderMeta();
@endphp
@if($expiryMeta)
    @php
        $badgeClasses = $expiryMeta['is_overdue']
            ? 'bg-red-50 text-red-700 border-red-200'
            : ($expiryMeta['is_urgent']
                ? 'bg-amber-50 text-amber-700 border-amber-200'
                : 'bg-slate-100 text-slate-600 border-slate-200');
    @endphp
    <div class="mt-1">
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-medium border {{ $badgeClasses }}"
              style="font-size: 10px; line-height: 1.3;"
              title="Batas waktu: {{ $expiryMeta['formatted_at'] }} ({{ $expiryMeta['remaining_text'] }})">
            <i class="far fa-clock" style="font-size: 9px;"></i>
            <span>{{ $expiryMeta['badge_text'] }}</span>
        </span>
    </div>
@endif
