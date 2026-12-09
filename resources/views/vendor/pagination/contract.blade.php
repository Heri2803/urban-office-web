@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination"
         class="flex flex-row items-center justify-between gap-3">

        {{-- Info halaman: kiri (nomor halaman di area kiri) --}}
        <p class="text-[11px] sm:text-xs text-gray-500">
            Halaman <span class="font-semibold text-gray-700">{{ $paginator->currentPage() }}</span>
            dari <span class="font-semibold text-gray-700">{{ $paginator->lastPage() }}</span>
            <span class="hidden sm:inline text-gray-400">&middot; {{ $paginator->total() }} data</span>
        </p>

        {{-- Tombol: kanan --}}
        <div class="flex items-center gap-1">
            {{-- Previous: hanya muncul jika BUKAN halaman pertama --}}
            @if (! $paginator->onFirstPage())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] sm:text-xs font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Sebelumnya
                </a>
            @endif

            {{-- Nomor halaman (disembunyikan di mobile agar tidak wrap; info "Halaman X dari Y" tetap ada) --}}
            <div class="hidden sm:flex items-center gap-1">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2.5 py-1.5 text-xs text-gray-400">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                      class="px-3 py-1.5 text-xs font-semibold text-white bg-orange-500 rounded-lg">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}"
                                   class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Next: hilang jika sudah di halaman terakhir --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] sm:text-xs font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                    Berikutnya
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @endif
        </div>
    </nav>
@endif
