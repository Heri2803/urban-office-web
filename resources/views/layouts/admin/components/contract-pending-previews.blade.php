@if($previews->isNotEmpty())
    <section class="mx-4 mt-4 rounded-lg border border-gray-200 bg-white p-4" aria-label="Pratinjau kontrak yang disetujui">
        <h2 class="text-base font-semibold text-gray-800">Pratinjau Disetujui</h2>
        <ul class="mt-2 divide-y divide-gray-200">
            @foreach($previews as $invoice)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0 break-words">
                        <p class="text-sm font-semibold text-gray-900">{{ $invoice->invoice_number }}</p>
                        <p class="text-sm text-gray-600">
                            {{ $invoice->transaction->nama_lengkap }}
                            @if($invoice->transaction->company_name) · {{ $invoice->transaction->company_name }} @endif
                            @if($invoice->transaction->location) · {{ $invoice->transaction->location->name }} @endif
                        </p>
                        <p class="mt-1 text-sm font-medium text-amber-800">Draf · Menunggu Pembayaran</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if(in_array(auth()->user()->role, ['admin', 'finance'], true))
                            <a href="{{ route('admin.invoices.contract-preview.show', [$invoice, 'revision' => $invoice->contract_preview['revision']]) }}"
                               target="_blank" rel="noopener"
                               class="rounded-md border border-blue-200 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">
                                Pratinjau PDF
                            </a>
                        @endif
                        <a href="{{ route('admin.invoices.index', ['search' => $invoice->invoice_number]) }}"
                           class="text-sm font-medium text-blue-700 underline">Lihat Invoice</a>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
