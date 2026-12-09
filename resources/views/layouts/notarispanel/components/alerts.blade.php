{{-- Rich Animated Notification Alerts with Auto-Dismiss --}}
@if(session('success'))
    <div x-data="{ show: true, percent: 100 }"
         x-show="show"
         x-init="
            const interval = setInterval(() => {
                percent -= 2;
                if (percent <= 0) {
                    clearInterval(interval);
                    show = false;
                }
            }, 100);
         "
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-98"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-98"
         class="relative mb-4 overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-50 via-emerald-50/80 to-teal-50 border border-emerald-200/90 p-4 shadow-sm">
        
        <div class="flex items-start gap-3.5">
            <div class="flex-shrink-0 w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center shadow-sm shadow-emerald-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            
            <div class="flex-1 pt-0.5">
                <h4 class="text-sm font-bold text-emerald-900 font-heading">Berhasil</h4>
                <p class="text-sm text-emerald-800/90 mt-0.5 leading-relaxed">{{ session('success') }}</p>
            </div>

            <button @click="show = false" type="button" class="text-emerald-600 hover:text-emerald-900 rounded-lg p-1 hover:bg-emerald-100/60 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Smooth progress bar --}}
        <div class="absolute bottom-0 left-0 h-1 bg-emerald-500/40 transition-all ease-linear duration-100" :style="`width: ${percent}%`"></div>
    </div>
@endif

@if(session('error'))
    <div x-data="{ show: true, percent: 100 }"
         x-show="show"
         x-init="
            const interval = setInterval(() => {
                percent -= 1.5;
                if (percent <= 0) {
                    clearInterval(interval);
                    show = false;
                }
            }, 100);
         "
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-98"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-98"
         class="relative mb-4 overflow-hidden rounded-2xl bg-gradient-to-r from-rose-50 via-rose-50/80 to-red-50 border border-rose-200/90 p-4 shadow-sm">
        
        <div class="flex items-start gap-3.5">
            <div class="flex-shrink-0 w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center shadow-sm shadow-rose-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            
            <div class="flex-1 pt-0.5">
                <h4 class="text-sm font-bold text-rose-900 font-heading">Pemberitahuan Kendala</h4>
                <p class="text-sm text-rose-800/90 mt-0.5 leading-relaxed">{{ session('error') }}</p>
            </div>

            <button @click="show = false" type="button" class="text-rose-600 hover:text-rose-900 rounded-lg p-1 hover:bg-rose-100/60 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="absolute bottom-0 left-0 h-1 bg-rose-500/40 transition-all ease-linear duration-100" :style="`width: ${percent}%`"></div>
    </div>
@endif

@if(session('warning'))
    <div x-data="{ show: true }"
         x-show="show"
         x-transition
         class="relative mb-4 overflow-hidden rounded-2xl bg-gradient-to-r from-amber-50 via-amber-50/80 to-yellow-50 border border-amber-200/90 p-4 shadow-sm">
        
        <div class="flex items-start gap-3.5">
            <div class="flex-shrink-0 w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-sm shadow-amber-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            
            <div class="flex-1 pt-0.5">
                <h4 class="text-sm font-bold text-amber-900 font-heading">Perhatian</h4>
                <p class="text-sm text-amber-800/90 mt-0.5 leading-relaxed">{{ session('warning') }}</p>
            </div>

            <button @click="show = false" type="button" class="text-amber-600 hover:text-amber-900 rounded-lg p-1 hover:bg-amber-100/60 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
@endif

@if($errors->any())
    <div x-data="{ show: true }"
         x-show="show"
         x-transition
         class="relative mb-4 overflow-hidden rounded-2xl bg-gradient-to-r from-rose-50 to-orange-50 border border-rose-200/90 p-4 shadow-sm">
        <div class="flex items-start gap-3.5">
            <div class="flex-shrink-0 w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center shadow-sm shadow-rose-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="flex-1 pt-0.5">
                <h4 class="text-sm font-bold text-rose-900 font-heading">Terdapat kesalahan pengisian formulir:</h4>
                <ul class="mt-1 text-xs text-rose-800 list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button @click="show = false" type="button" class="text-rose-600 hover:text-rose-900 rounded-lg p-1 hover:bg-rose-100/60 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
@endif
