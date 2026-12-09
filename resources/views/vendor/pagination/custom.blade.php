@if ($paginator->hasPages())
    @php
        $total = $paginator->lastPage();
        $current = $paginator->currentPage();
        $pages = [];

        if ($total <= 5) {
            $pages = range(1, $total);
        } else {
            if ($current <= 2) {
                $pages = [1, 2, 3, '...', $total];
            } elseif ($current >= $total - 1) {
                $pages = [1, '...', $total - 2, $total - 1, $total];
            } else {
                $pages = [1, '...', $current, '...', $total];
            }
        }
        $pages = array_values(array_unique($pages));
    @endphp

    <div class="mt-6 mb-2">
        <div class="flex items-center justify-between gap-2">
            {{-- Previous Button --}}
            @if ($paginator->onFirstPage())
                <button type="button" disabled
                        class="flex items-center justify-center px-3 md:px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg opacity-50 cursor-not-allowed">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span class="hidden sm:inline ml-2">Previous</span>
                </button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="flex items-center justify-center px-3 md:px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 active:bg-gray-200 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span class="hidden sm:inline ml-2">Previous</span>
                </a>
            @endif

            {{-- Page Numbers (Konsep Halaman Mails: Maksimal 5 tombol di tengah) --}}
            <div class="flex items-center gap-1">
                @foreach ($pages as $page)
                    @if ($page === '...')
                        <span class="px-1 md:px-2 text-gray-500 text-sm">...</span>
                    @elseif ($page == $current)
                        <span class="px-3 md:px-4 py-2 text-sm font-medium border rounded-lg bg-orange-500 text-white border-orange-500">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $paginator->url($page) }}"
                           class="px-3 md:px-4 py-2 text-sm font-medium border rounded-lg bg-white text-gray-700 hover:bg-gray-100 border-gray-300 transition-colors">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            </div>

            {{-- Next Button --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="flex items-center justify-center px-3 md:px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 active:bg-gray-200 transition-colors">
                    <span class="hidden sm:inline mr-2">Next</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <button type="button" disabled
                        class="flex items-center justify-center px-3 md:px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg opacity-50 cursor-not-allowed">
                    <span class="hidden sm:inline mr-2">Next</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            @endif
        </div>
    </div>
@endif
