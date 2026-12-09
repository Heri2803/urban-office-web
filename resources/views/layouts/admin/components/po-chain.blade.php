@props([
    'contract',
    'versions' => collect(),
    'activeDocumentKey' => null,
    'showVersionsInline' => true,
])
@php
    $chainNodes = collect([$contract])->merge($contract->addendums->sortBy('addendum_order'));
@endphp
<section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="font-semibold text-gray-800">Rantai Kontrak dan Addendum</h2>
            <p class="text-xs text-gray-400 mt-0.5">Urutan kronologis Kontrak Awal, Addendum Perpanjangan (Renewal), dan Addendum Pindah Unit.</p>
        </div>
        <span class="text-xs font-medium text-gray-500">Total {{ $chainNodes->count() }} dokumen dalam rantai</span>
    </div>

    <div class="p-4 sm:p-5 space-y-4">
        @foreach($chainNodes as $idx => $document)
            @php
                $isAddendum = $document instanceof \App\Models\Addendum;
                $nodeKey = $isAddendum ? 'addendum-' . $document->id : 'contract-' . $contract->id;
                $isCurrentNode = $activeDocumentKey === $nodeKey;
                $documentVersions = $versions->filter(fn ($version) => (int) ($version->addendum_id ?? 0) === (int) ($isAddendum ? $document->id : 0));
                $documentSnapshot = $document->po_snapshot ?? [];
                $kind = $isAddendum ? ($document->po_kind ?? ($documentSnapshot['kind'] ?? 'renewal')) : 'initial';
                $roomNumber = $documentSnapshot['room']['number'] ?? $contract->transaction?->room?->room_number ?? '-';
                $previousNumber = $documentSnapshot['previous_number'] ?? ($isAddendum ? $contract->contract_number : null);
            @endphp
            <article id="document-{{ $isAddendum ? $document->id : 'contract' }}"
                     class="relative rounded-xl border p-4 scroll-mt-24 transition {{ $isCurrentNode ? 'border-orange-300 bg-orange-50/20 ring-1 ring-orange-200' : 'border-gray-200 bg-white' }}"
                     style="margin-left: {{ min($idx * 12, 36) }}px">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ !$isAddendum ? 'bg-orange-50 text-orange-700 border border-orange-200' : ($kind === 'transfer' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-purple-50 text-purple-700 border border-purple-200') }}">
                                <i class="fas {{ !$isAddendum ? 'fa-file-Signature' : ($kind === 'transfer' ? 'fa-right-left' : 'fa-rotate') }} text-[10px]" aria-hidden="true"></i>
                                {{ !$isAddendum ? 'Kontrak Awal' : 'Addendum ' . ($document->roman_order ?? $document->addendum_order ?? $idx) . ' — ' . ($kind === 'transfer' ? 'Pindah Unit' : 'Perpanjangan (Renewal)') }}
                            </span>

                            @include('layouts.admin.components.po-status-badge', [
                                'contractStatus' => $document->status,
                                'processingStatus' => $document->po_processing_status,
                                'paymentStatus' => $document->transaction?->status,
                                'reason' => $document->po_processing_reason,
                                'compact' => true,
                            ])
                        </div>

                        <h3 class="font-semibold text-gray-800 text-sm sm:text-base">
                            {{ $isAddendum ? ($document->addendum_number ?: 'Draft Addendum #' . $document->id) : ($document->contract_number ?: 'Draft Kontrak — ' . ($document->transaction?->order_id ?? '#' . $document->id)) }}
                        </h3>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600">
                            <span>
                                <i class="far fa-calendar mr-1 text-gray-400" aria-hidden="true"></i>
                                Periode: <strong>{{ $document->start_date?->format('d/m/Y') ?? '-' }} – {{ $document->end_date?->format('d/m/Y') ?? '-' }}</strong>
                            </span>
                            <span>
                                <i class="fas fa-door-open mr-1 text-gray-400" aria-hidden="true"></i>
                                Unit: <strong>{{ $roomNumber }}</strong>
                            </span>
                            <span>
                                <i class="fas fa-coins mr-1 text-gray-400" aria-hidden="true"></i>
                                Nilai: <strong>Rp {{ number_format((int) ($documentSnapshot['total_amount'] ?? $document->gross_amount ?? $document->transaction?->gross_amount ?? 0), 0, ',', '.') }}</strong>
                                @if($isAddendum)
                                    <span class="text-gray-400">(Deposit: Rp0)</span>
                                @endif
                            </span>
                            @if($previousNumber)
                                <span class="text-gray-500">
                                    Rujukan: <span class="font-mono text-[11px]">{{ $previousNumber }}</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($isAddendum)
                            <a href="{{ route('admin.addendums.po.show', $document) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-orange-200 bg-orange-50 text-orange-700 text-xs font-semibold hover:bg-orange-100">
                                <i class="fas fa-up-right-from-square text-[10px]" aria-hidden="true"></i>
                                <span>Detail Addendum</span>
                            </a>
                        @else
                            <a href="{{ route('admin.contracts.po.show', $contract) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-gray-50 text-gray-700 text-xs font-semibold hover:bg-gray-100">
                                <i class="fas fa-folder-open text-[10px]" aria-hidden="true"></i>
                                <span>Detail Kontrak Induk</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if($showVersionsInline)
                    <div class="mt-3 pt-3 border-t border-gray-100">
                        @include('layouts.admin.components.po-document-versions', [
                            'contract' => $contract,
                            'addendum' => $isAddendum ? $document : null,
                            'versions' => $documentVersions,
                        ])
                    </div>
                @endif
            </article>
        @endforeach
    </div>
</section>
