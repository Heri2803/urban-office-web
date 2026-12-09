{{-- DOKUMEN OUTPUT (Hasil Legalitas Dari Notaris) --}}
<div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading">Dokumen Hasil Legalitas & Draf</h3>
                <p class="text-[11px] text-slate-400">Berkas resmi notaris untuk diserahkan ke klien</p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
            @if($order->status !== 'cancelled')
                <button @click="uploadModalOpen = true" 
                        type="button" 
                        class="h-8 px-3 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs shadow-orange-500/20 active:scale-95 cursor-pointer"
                        title="{{ $order->status === 'completed' ? 'Unggah Dokumen Susulan' : 'Unggah Dokumen Hasil' }}">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>{{ $order->status === 'completed' ? 'Unggah Berkas Susulan' : 'Unggah Dokumen' }}</span>
                </button>
            @endif
            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                {{ $outputDocuments->count() }} Berkas
            </span>
        </div>
    </div>

    @if($outputDocuments->isEmpty())
        <div class="p-6 text-center bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
            <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-500 mx-auto flex items-center justify-center mb-1.5 border border-orange-200/70">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
            </div>
            <p class="text-xs font-semibold text-slate-700">Belum Ada Dokumen Hasil yang Diunggah</p>
            <p class="text-[11px] text-slate-400 mt-0.5 max-w-sm mx-auto">
                Klik tombol "Unggah Dokumen" untuk mengunggah Draf Akta, SK Kemenkumham, atau Sertifikat (bisa pilih banyak file sekaligus).
            </p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($outputDocuments as $doc)
                <div class="p-3.5 sm:p-4 rounded-xl border border-orange-200/70 bg-white hover:border-orange-300 shadow-2xs transition space-y-2.5">
                    {{-- Baris Atas: Nama Dokumen & Tombol Unduh --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/80 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 break-words leading-snug">{{ $doc->document_name }}</h4>
                            </div>
                        </div>

                        <a href="{{ route('notarispanel.documents.download', $doc->id) }}"
                           class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 border border-slate-200 text-slate-700 font-semibold text-xs transition shrink-0 self-end sm:self-center active:scale-95 shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Unduh Hasil</span>
                        </a>
                    </div>

                    {{-- Baris Tengah: Metadata --}}
                    <div class="flex items-center flex-wrap gap-2 text-[11px] text-slate-500 pt-1 border-t border-slate-100">
                        <span class="inline-flex items-center gap-1.5 font-mono text-slate-700 bg-slate-100/80 px-2 py-0.5 rounded-md border border-slate-200/60 max-w-xs truncate" title="{{ $doc->original_filename ?: $doc->file_name }}">
                            <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span class="truncate">{{ $doc->original_filename ?: $doc->file_name }}</span>
                        </span>

                        @if($doc->file_size)
                            <span class="bg-slate-100/80 px-2 py-0.5 rounded-md text-slate-600 font-medium border border-slate-200/60">
                                {{ $doc->formatted_file_size }}
                            </span>
                        @endif

                        <span class="inline-flex items-center gap-1 text-slate-400">
                            <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Diunggah {{ $doc->created_at->format('d/m/Y H:i') }} WIB</span>
                        </span>

                        <span class="text-slate-400">oleh <strong class="text-slate-700 font-semibold">{{ $doc->uploader->name ?? 'Notaris' }}</strong></span>
                    </div>

                    {{-- Baris Bawah: Catatan Dokumen jika ada --}}
                    @if($doc->notes)
                        <div class="p-2.5 rounded-lg bg-orange-50/70 border border-orange-200/70 text-xs text-orange-950 flex items-start gap-2">
                            <span class="font-semibold text-orange-900 shrink-0">Catatan:</span>
                            <span class="break-words text-orange-950/90">{{ $doc->notes }}</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
