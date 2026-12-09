{{-- ===================================================================
     Modal Pemilih Bonus Meeting (voucher dari Virtual Office)
     Di-include di booking form; berbagi scope Alpine (x-data) yang sama.
     State & method: showBonusModal, eligibleBonuses, selectedBonusId,
                     applyBonus(id), clearBonus()
=================================================================== --}}
<div x-show="showBonusModal" x-cloak x-transition
     class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div @click="showBonusModal = false" class="fixed inset-0 bg-black bg-opacity-50"></div>

    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[85vh] overflow-hidden flex flex-col">
        {{-- Header --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <h3 class="text-xl font-bold text-gray-900">🎁 Bonus Meeting Saya</h3>
            <button type="button" @click="showBonusModal = false"
                    class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
        </div>

        {{-- List bonus eligible --}}
        <div class="p-6 overflow-y-auto space-y-3">
            <p class="text-sm text-gray-500" x-show="eligibleBonuses.length === 0">
                Tidak ada bonus meeting yang bisa dipakai.
            </p>

            <template x-for="b in eligibleBonuses" :key="b.bonus_id">
                <div class="border-2 rounded-xl p-4 flex items-center justify-between gap-3 transition"
                     :class="selectedBonusId === b.bonus_id ? 'border-orange-500 bg-orange-50' : 'border-gray-200 hover:border-orange-300'">
                    <div>
                        <p class="font-semibold text-gray-800" x-text="b.company_name"></p>
                        <p class="text-sm text-gray-500" x-text="b.package"></p>
                        <p class="text-xs text-orange-700 mt-1"
                           x-text="'Sisa ' + b.remaining_this_month + ' jam bulan ini • berlaku s/d ' + b.valid_until"></p>
                    </div>
                    <button type="button" @click="applyBonus(b.bonus_id)"
                            :class="selectedBonusId === b.bonus_id ? 'bg-orange-600' : 'bg-gray-800 hover:bg-orange-600'"
                            class="text-white text-sm font-semibold px-4 py-2 rounded-lg shrink-0">
                        <span x-show="selectedBonusId === b.bonus_id">Terpakai</span>
                        <span x-show="selectedBonusId !== b.bonus_id">Gunakan</span>
                    </button>
                </div>
            </template>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
            <button type="button" @click="clearBonus()"
                    class="text-sm text-red-500 hover:text-red-600 font-semibold">
                Tidak pakai bonus
            </button>
            <button type="button" @click="showBonusModal = false"
                    class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold px-4 py-2 rounded-lg">
                Selesai
            </button>
        </div>
    </div>
</div>
