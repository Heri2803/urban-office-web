@props([
    'contract',
    'addendum' => null,
    'versions' => collect(),
])
@php
    $document = $addendum ?? $contract;
    $isAddendum = $addendum !== null;
    $routeParams = $isAddendum ? [$contract, $addendum] : [$contract];
    $current = $versions->first();
    $docService = app(\App\Services\PrivateOffice\DocumentService::class);
    $isReady = $current ? $docService->ready($current) : false;
    $isSigned = $current && !empty($current->signed_at);
    $canUploadFinal = $current && $isSigned && !$isReady && $document->status !== 'terminated' && $contract->status !== 'terminated';
@endphp
<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-100 bg-gray-50/70 px-3.5 py-2.5 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            @if(!$current)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 font-semibold">
                    <i class="fas fa-hourglass-start text-[10px]" aria-hidden="true"></i>
                    Belum Ada Versi Aktif (Menunggu Settlement Termin Pertama)
                </span>
            @else
                <span class="font-semibold text-gray-700">Versi Aktif: v{{ $current->version }}</span>
                @if($isSigned)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 font-semibold">
                        <i class="fas fa-pen-nib text-[10px]" aria-hidden="true"></i>
                        TTD: {{ $current->signed_name ?: 'Penyewa' }} ({{ \Carbon\Carbon::parse($current->signed_at)->format('d/m/Y H:i') }})
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 font-semibold">
                        <i class="fas fa-signature text-[10px]" aria-hidden="true"></i>
                        Menunggu Tanda Tangan Customer
                    </span>
                @endif

                @if($isReady)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 px-2 py-0.5 font-semibold">
                        <i class="fas fa-shield-halved text-[10px]" aria-hidden="true"></i>
                        PDF Final Bermaterai Siap
                    </span>
                @elseif($isSigned)
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 font-medium">
                        <i class="fas fa-file-arrow-up text-[10px]" aria-hidden="true"></i>
                        Menunggu Upload PDF Final Bermaterai
                    </span>
                @endif
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($current)
                <a target="_blank"
                   href="{{ route($isAddendum ? 'po.addendum.document' : 'po.document', $routeParams) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50">
                    <i class="far fa-eye" aria-hidden="true"></i>
                    <span>Pratinjau / PDF Sumber</span>
                </a>
                @if($isReady)
                    <a target="_blank"
                       href="{{ route($isAddendum ? 'po.addendum.document' : 'po.document', $routeParams) }}?final=1"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-orange-500 text-white text-xs font-semibold hover:bg-orange-600">
                        <i class="fas fa-download" aria-hidden="true"></i>
                        <span>Unduh PDF Final</span>
                    </a>
                @endif
            @endif

            @if($document->public_token)
                <a target="_blank"
                   href="{{ route('po.verify', $document->public_token) }}"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white text-gray-600 text-xs font-medium hover:bg-gray-50"
                   title="Halaman Verifikasi QR Publik">
                    <i class="fas fa-qrcode" aria-hidden="true"></i>
                    <span>Verifikasi QR</span>
                </a>
            @endif
        </div>
    </div>

    @if($current && $document->status !== 'terminated' && $contract->status !== 'terminated')
        <details class="rounded-lg bg-gray-50 border border-gray-200 p-3">
            <summary class="cursor-pointer text-xs font-semibold text-gray-700 flex items-center justify-between">
                <span><i class="fas fa-stamp mr-1.5 text-orange-500" aria-hidden="true"></i>Upload PDF Final Bermaterai (Versi {{ $current->version }})</span>
                <span class="text-[11px] font-normal text-gray-500">{{ $isSigned ? 'Siap diunggah' : 'Wajib TTD customer terlebih dahulu' }}</span>
            </summary>
            <div class="mt-2.5 space-y-2">
                <p class="text-xs text-gray-500">
                    Unduh PDF pratinjau versi terbaru (v{{ $current->version }}) yang sudah ditandatangani, proses pembubuhan E-Materai, lalu unggah kembali tanpa mengubah teks atau identifier versi.
                </p>
                <form method="POST" enctype="multipart/form-data" action="{{ route($isAddendum ? 'po.addendum.stamp' : 'po.stamp', $routeParams) }}" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="file" name="final_pdf" accept="application/pdf" required class="flex-1 text-xs border border-gray-200 rounded-lg p-2 bg-white">
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-gray-800 text-white text-xs font-semibold hover:bg-gray-900">
                        <i class="fas fa-upload mr-1" aria-hidden="true"></i> Upload PDF Final
                    </button>
                </form>
            </div>
        </details>
    @endif

    @if($versions->isNotEmpty())
        <details class="rounded-lg border border-gray-100 bg-white px-3.5 py-2.5">
            <summary class="cursor-pointer text-xs font-semibold text-gray-600">
                Riwayat &amp; Arsip Versi Dokumen ({{ $versions->count() }} versi)
            </summary>
            <div class="mt-2 divide-y divide-gray-100">
                @foreach($versions as $version)
                    @php($versionReady = $docService->ready($version))
                    <div class="py-2 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-gray-800">Versi {{ $version->version }}</span>
                            <span>· {{ \Carbon\Carbon::parse($version->created_at)->format('d/m/Y H:i') }}</span>
                            @if($version->signed_at)
                                <span class="text-emerald-700">· TTD {{ \Carbon\Carbon::parse($version->signed_at)->format('d/m/Y H:i') }}</span>
                            @else
                                <span class="text-amber-700">· Belum TTD</span>
                            @endif
                            <span class="font-mono text-[10px] text-gray-400">SHA: {{ substr((string) $version->snapshot_hash, 0, 10) }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a target="_blank"
                               href="{{ route($isAddendum ? 'po.addendum.document' : 'po.document', $routeParams) }}?version={{ $version->version }}"
                               class="text-gray-600 hover:text-gray-900 underline">
                                Pratinjau v{{ $version->version }}
                            </a>
                            @if($versionReady)
                                <a target="_blank"
                                   href="{{ route($isAddendum ? 'po.addendum.document' : 'po.document', $routeParams) }}?final=1&amp;version={{ $version->version }}"
                                   class="font-semibold text-orange-600 hover:text-orange-700 underline">
                                    PDF Final Arsip v{{ $version->version }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</div>
