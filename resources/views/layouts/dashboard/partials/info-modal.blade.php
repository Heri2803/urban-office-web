{{-- ===================================================================
     Modal Informasi / Pop-Up Message (Pengganti Alert Bawaan Browser)
     Di-include di booking form; berbagi scope Alpine (x-data) yang sama.
     State & method: showInfoModal, infoModalTitle, infoModalMessage, infoModalType,
                     openInfoModal(message, title, type), closeInfoModal()
=================================================================== --}}
<div x-show="showInfoModal" 
     x-cloak 
     class="fixed inset-0 z-[70] overflow-y-auto" 
     style="display: none;"
     @keydown.window.escape="closeInfoModal()">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        {{-- Backdrop --}}
        <div x-show="showInfoModal" 
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 transition-opacity bg-gray-900/60 backdrop-blur-sm" 
             @click="closeInfoModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

        {{-- Modal Content Box --}}
        <div x-show="showInfoModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="relative inline-block w-full max-w-md p-6 my-8 overflow-hidden text-center align-middle transition-all transform bg-white shadow-2xl rounded-2xl border border-gray-100">
            
            {{-- Tombol Close (X) di pojok kanan atas --}}
            <button type="button" @click="closeInfoModal()" 
                    class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 hover:bg-gray-100 p-1.5 rounded-full transition-colors focus:outline-none">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            {{-- Icon Type --}}
            <div class="mx-auto mb-4 flex items-center justify-center w-16 h-16 rounded-2xl shadow-inner"
                 :class="{
                     'bg-amber-100 text-amber-600': infoModalType === 'warning',
                     'bg-blue-100 text-blue-600': infoModalType === 'info',
                     'bg-red-100 text-red-600': infoModalType === 'error',
                     'bg-green-100 text-green-600': infoModalType === 'success'
                 }">
                {{-- Warning Icon --}}
                <template x-if="infoModalType === 'warning'">
                    <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </template>
                {{-- Info Icon --}}
                <template x-if="infoModalType === 'info'">
                    <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
                {{-- Error Icon --}}
                <template x-if="infoModalType === 'error'">
                    <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
                {{-- Success Icon --}}
                <template x-if="infoModalType === 'success'">
                    <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
            </div>

            {{-- Title --}}
            <h3 class="text-xl font-bold text-gray-900 mb-2" x-text="infoModalTitle"></h3>

            {{-- Message --}}
            <div class="bg-gray-50 rounded-xl p-3.5 mb-5 border border-gray-100">
                <p class="text-sm text-gray-700 leading-relaxed break-words" x-text="infoModalMessage"></p>
            </div>

            {{-- Action Button --}}
            <button type="button" 
                    @click="closeInfoModal()"
                    class="w-full py-2.5 px-5 rounded-xl font-semibold text-white bg-orange-500 hover:bg-orange-600 shadow-md hover:shadow-lg transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2"
                    x-text="infoModalBtnText || 'Tutup'">
                Tutup
            </button>
        </div>
    </div>
</div>
