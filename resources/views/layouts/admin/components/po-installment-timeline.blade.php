@props([
    'installments' => collect(),
    'attemptsByInstallment' => collect(),
    'title' => 'Timeline Termin Pembayaran',
    'subtitle' => 'Termin pertama yang settlement mengaktifkan masa sewa dan mengalokasikan unit untuk seluruh periode.',
])
@php
    $actorRole = auth()->user()?->role;
    $isFinance = $actorRole === 'finance';
@endphp
<section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="font-semibold text-gray-800">{{ $title }}</h2>
            <p class="text-xs text-gray-400 mt-0.5">{{ $subtitle }}</p>
        </div>
        @if($installments->isNotEmpty())
            @php
                $paidCount = $installments->whereNotNull('paid_at')->count();
                $totalCount = $installments->count();
            @endphp
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $paidCount === $totalCount ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                <i class="fas fa-receipt text-[10px]" aria-hidden="true"></i>
                Progress Termin: {{ $paidCount }}/{{ $totalCount }} Lunas
            </span>
        @endif
    </div>

    @if($installments->isEmpty())
        <div class="p-8 text-center text-sm text-gray-400">Belum ada jadwal termin pembayaran.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Dokumen / Termin</th>
                        <th class="px-4 py-3 text-left">Jatuh Tempo</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3 text-left">Order / Invoice &amp; Metode</th>
                        <th class="px-4 py-3 text-center">Status &amp; Waktu Bayar</th>
                        <th class="px-4 py-3 text-left">Outcome / Histori Attempt</th>
                        <th class="px-4 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($installments as $item)
                        @php
                            $attempts = $attemptsByInstallment->get($item->id, collect());
                            $isPaid = !empty($item->paid_at);
                            $paymentStatus = $isPaid ? 'settlement' : ($item->payment_status ?: 'unbilled');
                            $paymentType = $item->payment_type ?: ($item->order_id ? 'online' : '-');
                            $usesPreview = !empty($contract?->invoice?->contract_preview) && !$item->addendum_id && (int) $item->position === 1;
                            $canFinanceConfirm = $isFinance && !$isPaid && !$usesPreview && $item->payment_status === 'pending' && ($item->payment_type === 'manual' || empty($item->payment_type));
                        @endphp
                        <tr class="hover:bg-gray-50/70">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-800 text-xs">
                                    {{ $item->addendum_id ? 'Addendum #' . $item->addendum_id : 'Kontrak Awal' }} · Termin {{ $item->position }}
                                </p>
                                @if((int) $item->position === 1)
                                    <span class="inline-block mt-0.5 text-[10px] font-medium text-orange-600 bg-orange-50 px-1.5 py-0.5 rounded">Termin Aktivasi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-700 whitespace-nowrap">
                                {{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d/m/Y') : '-' }}
                                @if(!$isPaid && $item->due_date && \Carbon\Carbon::parse($item->due_date)->isPast())
                                    <span class="block text-[10px] font-semibold text-rose-600 mt-0.5">Jatuh tempo</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-800 whitespace-nowrap">
                                Rp {{ number_format((int) $item->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if($item->order_id)
                                    <p class="font-mono text-[11px] text-gray-700">{{ $item->order_id }}</p>
                                    @if(!empty($item->invoice_number))
                                        <p class="text-[11px] text-gray-500">{{ $item->invoice_number }}</p>
                                    @endif
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-600">
                                        <i class="fas {{ $item->payment_type === 'manual' ? 'fa-file-invoice' : 'fa-credit-card' }} text-[9px]" aria-hidden="true"></i>
                                        {{ $item->payment_type === 'manual' ? 'Manual (Finance)' : ucfirst((string) $paymentType) }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400 italic">Belum ditagih</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if($isPaid)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold">
                                        <i class="fas fa-check text-[9px]" aria-hidden="true"></i> Dibayar (Settlement)
                                    </span>
                                    <p class="text-[10px] text-gray-500 mt-1">
                                        {{ \Carbon\Carbon::parse($item->paid_at)->format('d/m/Y H:i') }}
                                    </p>
                                @elseif($paymentStatus === 'pending')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 text-[11px] font-semibold">
                                        <i class="fas fa-hourglass-half text-[9px]" aria-hidden="true"></i> Menunggu Pembayaran
                                    </span>
                                @elseif(in_array($paymentStatus, ['expire', 'expired'], true))
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 text-gray-600 border border-gray-200 px-2.5 py-0.5 text-[11px] font-semibold">
                                        <i class="fas fa-clock text-[9px]" aria-hidden="true"></i> Kedaluwarsa
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-50 text-gray-500 border border-gray-200 px-2.5 py-0.5 text-[11px] font-medium">
                                        Belum Ditagih
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if($attempts->isEmpty())
                                    <span class="text-gray-400 text-[11px]">-</span>
                                @else
                                    <div class="space-y-1">
                                        @foreach($attempts as $attempt)
                                            @php
                                                $outcome = $attempt->outcome ?: 'pending';
                                                [$outcomeLabel, $outcomeColor] = match ($outcome) {
                                                    'applied' => ['Applied (Sah)', 'text-emerald-700 bg-emerald-50 border-emerald-200'],
                                                    'duplicate_received' => ['Duplicate / Late Payment', 'text-amber-800 bg-amber-50 border-amber-200'],
                                                    'allocation_conflict' => ['Allocation Conflict', 'text-rose-700 bg-rose-50 border-rose-200'],
                                                    'chain_conflict' => ['Chain Conflict', 'text-rose-700 bg-rose-50 border-rose-200'],
                                                    'contract_terminated' => ['Contract Terminated', 'text-red-700 bg-red-50 border-red-200'],
                                                    default => ['Menunggu Settlement', 'text-gray-600 bg-gray-50 border-gray-200'],
                                                };
                                            @endphp
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                                <span class="inline-flex rounded border px-1.5 py-0.5 font-semibold text-[10px] {{ $outcomeColor }}">
                                                    {{ $outcomeLabel }}
                                                </span>
                                                <span class="font-mono text-[10px] text-gray-500">{{ $attempt->order_id ?? ('TRX#' . $attempt->transaction_id) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap justify-end items-center gap-1.5">
                                    @if($item->order_id)
                                        <a href="{{ route('admin.invoices.index', ['search' => $item->order_id]) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white text-gray-700 text-xs font-medium hover:bg-gray-50"
                                           title="Lihat Invoice di Manajemen Invoice">
                                            <i class="fas fa-file-invoice text-[11px]" aria-hidden="true"></i>
                                            <span>Lihat Invoice</span>
                                        </a>
                                    @endif

                                    @if(!$isPaid)
                                        <form method="POST" action="{{ route('po.pay', $item->id) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-800 text-white text-xs font-semibold hover:bg-gray-900">
                                                <i class="fas fa-plus-circle text-[11px]" aria-hidden="true"></i>
                                                <span>{{ $item->order_id ? 'Tagih Ulang / Invoice' : 'Siapkan Invoice' }}</span>
                                            </button>
                                        </form>
                                        @if($canFinanceConfirm)
                                            <form method="POST" action="{{ route('po.confirm', $item->id) }}" onsubmit="return confirm('Konfirmasi pembayaran manual termin ini telah diterima?')">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                                                    <i class="fas fa-check-double text-[11px]" aria-hidden="true"></i>
                                                    <span>Konfirmasi Settlement</span>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-emerald-700 font-medium px-2">Selesai</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
