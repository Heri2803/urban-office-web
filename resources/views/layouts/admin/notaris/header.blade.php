{{-- resources/views/layouts/admin/notaris/header.blade.php --}}
<div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/60">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    Portal Finansial Khusus
                </span>
                <span class="text-xs text-slate-400">Urban Office Legal Services</span>
            </div>
            <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Manajemen Komisi &amp; Rekanan Notaris</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola kemitraan kantor notaris, pantau komisi pesanan legalitas, dan eksekusi pencairan dana (payout).</p>
        </div>

        @if(request()->routeIs('admin.notaris.rekanan') || request()->routeIs('admin.notaris.index'))
            <div class="shrink-0">
                <button 
                    type="button"
                    @click="createModalOpen = true"
                    class="inline-flex items-center gap-2 px-3.5 py-2 bg-orange-500 hover:bg-orange-600 text-white font-semibold text-xs rounded-xl shadow-xs transition active:scale-95 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Rekanan</span>
                </button>
            </div>
        @elseif(request()->routeIs('admin.notaris.services'))
            <div class="shrink-0">
                <button
                    type="button"
                    @click="$dispatch('open-add-notaris-service')"
                    class="inline-flex items-center gap-2 px-3.5 py-2 bg-orange-500 hover:bg-orange-600 text-white font-semibold text-xs rounded-xl shadow-xs transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Layanan</span>
                </button>
            </div>
        @endif
    </div>

    {{-- Segmented Route Links --}}
    <div class="pt-3 border-t border-slate-100 flex items-center justify-between flex-wrap gap-2">
        <nav class="inline-flex p-1 bg-slate-100/80 rounded-xl border border-slate-200/60 text-xs font-medium">
            <a 
                href="{{ route('admin.notaris.rekanan') }}"
                class="flex items-center gap-2 px-3.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.rekanan') || (request()->routeIs('admin.notaris.index') && request('tab') !== 'orders' && request('tab') !== 'payouts') ? 'bg-white text-orange-600 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <span>Rekanan & Komisi</span>
            </a>

            <a 
                href="{{ route('admin.notaris.orders') }}"
                class="flex items-center gap-2 px-3.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.orders') ? 'bg-white text-orange-600 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Pesanan Legalitas</span>
            </a>

            <a 
                href="{{ route('admin.notaris.payouts') }}"
                class="flex items-center gap-2 px-3.5 py-1.5 rounded-lg transition {{ request()->routeIs('admin.notaris.payouts') ? 'bg-white text-orange-600 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                <span>Pencairan Komisi</span>
                @if(isset($pendingPayoutsCount) && $pendingPayoutsCount > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ $pendingPayoutsCount }}</span>
                @endif
            </a>

            <a
                href="{{ route('admin.notaris.services') }}"
                class="flex items-center gap-2 px-3.5 py-1.5 rounded-lg transition cursor-pointer {{ request()->routeIs('admin.notaris.services') ? 'bg-white text-orange-600 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <span>Tarif Layanan Legalitas</span>
            </a>
        </nav>
    </div>
</div>
