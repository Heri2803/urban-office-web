{{-- DOKUMEN INPUT (Syarat dari Pelanggan) --}}
<div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                </svg>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading">Dokumen Syarat Masuk (Dari Client)</h3>
                <p class="text-[11px] text-slate-400">Berkas identitas, formulir, atau data pendukung yang diunggah pemesan</p>
            </div>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
            {{ $inputDocuments->count() }} Berkas
        </span>
    </div>

    @if($inputDocuments->isEmpty())
        <div class="p-6 text-center bg-slate-50/60 rounded-xl border border-dashed border-slate-200">
            <p class="text-xs text-slate-400">Client belum mengunggah dokumen syarat terpisah, atau data terlampir pada formulir.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($inputDocuments as $doc)
                @php
                    $isApproved = $doc->isApproved();
                    $isRejected = $doc->isRejected();
                    // Deteksi apakah catatan adalah teks otomatis atau catatan riil dari notaris
                    $isAutoNote = !empty($doc->notes) && (
                        str_starts_with($doc->notes, 'Dokumen Persyaratan:') ||
                        $doc->notes === 'Dokumen Pendukung Tambahan' ||
                        trim($doc->notes) === trim($doc->document_name)
                    );
                    $hasRealNote = !empty($doc->notes) && (!$isAutoNote || $isRejected);
                @endphp
                <div class="p-3.5 sm:p-4 rounded-xl border transition {{ $isRejected ? 'border-rose-200 bg-rose-50/20' : ($isApproved ? 'border-emerald-200/80 bg-white hover:border-emerald-300' : 'border-slate-200 bg-slate-50/30 hover:bg-white') }} shadow-2xs space-y-3">
                    
                    {{-- Baris Atas: Info Dokumen di Kiri & Tombol Aksi di Kanan (Rapi Sejajar) --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            {{-- Status Icon --}}
                            <div class="w-7 h-7 rounded-lg shrink-0 flex items-center justify-center {{ $isApproved ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : ($isRejected ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-amber-50 text-amber-600 border border-amber-200') }}">
                                @if($isApproved)
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                @elseif($isRejected)
                                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                @else
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 flex-wrap min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 break-words leading-snug">{{ $doc->document_name }}</h4>
                                @if($isApproved)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 shrink-0">
                                        <svg class="w-2.5 h-2.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Lolos Verifikasi
                                    </span>
                                @elseif($isRejected)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80 shrink-0">
                                        <svg class="w-2.5 h-2.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Ditolak / Revisi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/80 shrink-0">
                                        Menunggu Verifikasi
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Tombol Aksi di Kanan --}}
                        <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                            {{-- Lihat --}}
                            <a href="{{ route('notarispanel.documents.view', $doc->id) }}"
                               target="_blank"
                               class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-xs transition shadow-2xs active:scale-95"
                               title="Lihat Pratinjau">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Lihat</span>
                            </a>

                            {{-- Unduh --}}
                            <a href="{{ route('notarispanel.documents.download', $doc->id) }}"
                               class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition shadow-2xs active:scale-95"
                               title="Unduh Berkas">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                <span>Unduh</span>
                            </a>

                            {{-- Tombol Lolos (Jika belum di-ACC) --}}
                            @if(!$isApproved)
                                <form method="POST" action="{{ route('notarispanel.orders.documents.verify', [$order->id, $doc->id]) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold text-xs transition shadow-2xs active:scale-95 cursor-pointer"
                                            title="Setujui dokumen ini">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Lolos</span>
                                    </button>
                                </form>
                            @endif

                            {{-- Tombol Tolak (Hanya jika belum di-ACC dan belum ditolak) --}}
                            @if(!$isApproved && !$isRejected)
                                <button type="button"
                                        @click="rejectDocId = {{ $doc->id }}; rejectDocName = '{{ addslashes($doc->document_name) }}'; rejectModalOpen = true;"
                                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold text-xs transition shadow-2xs active:scale-95 cursor-pointer"
                                        title="Tolak dokumen ini dan berikan instruksi perbaikan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Tolak</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Baris Tengah: Metadata Terstruktur (Nama File, Ukuran, Tanggal Unggah) --}}
                    <div class="flex items-center flex-wrap gap-2 text-[11px] text-slate-500 pt-1 border-t border-slate-100/80">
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
                    </div>

                    {{-- Baris Bawah: Catatan Revisi / Catatan Notaris Riil (Hanya jika ada instruksi revisi atau catatan non-default) --}}
                    @if($hasRealNote)
                        @if($isRejected)
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200/90 text-xs text-rose-900 flex items-start gap-2.5">
                                <div class="w-5 h-5 rounded-md bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <strong class="font-bold text-rose-950 block">Instruksi Revisi dari Notaris:</strong>
                                    <p class="text-rose-800 leading-relaxed mt-0.5 break-words">{{ $doc->notes }}</p>
                                </div>
                            </div>
                        @else
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 flex items-start gap-2">
                                <span class="font-semibold text-slate-900 shrink-0">Catatan Notaris:</span>
                                <span class="break-words text-slate-600">{{ $doc->notes }}</span>
                            </div>
                        @endif
                    @endif

                </div>
            @endforeach
        </div>
    @endif
</div>
