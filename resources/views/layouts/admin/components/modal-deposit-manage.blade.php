{{-- resources/views/layouts/admin/components/modal-deposit-manage.blade.php --}}
<div x-show="showDepositModal"
     class="fixed inset-0 z-[1050] overflow-y-auto"
     aria-labelledby="modal-title" role="dialog" aria-modal="true"
     x-cloak>
     
    {{-- Backdrop with soft blur matching modal-invoice-manual --}}
    <div x-show="showDepositModal"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 transition-opacity"
         style="background-color: rgba(255, 255, 255, 0.5); backdrop-filter: blur(2px);"
         @click="showDepositModal = false"></div>

    <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
        {{-- Modal Panel (Centered Placement) --}}
        <div x-show="showDepositModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-gray-200">
             
            {{-- Modal Header --}}
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h5 class="text-base font-bold text-gray-900 flex items-center gap-2.5" id="modal-title">
                    <span class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-sm font-bold shadow-sm">
                        🛡️
                    </span>
                    <span>Kelola Uang Jaminan (Security Deposit)</span>
                </h5>
                <button type="button" @click="showDepositModal = false" class="text-gray-400 text-lg hover:text-gray-500 hover:bg-gray-100 rounded-xl p-1.5 transition-colors focus:outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form :action="'{{ url('admin/financial-monitoring/deposit') }}/' + activeDeposit.id" method="POST">
                @csrf
                @method('PATCH')

                <div class="px-6 py-5 space-y-5">
                    {{-- Customer & Transaction Summary Section --}}
                    <div>
                        <h6 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">Ringkasan Data Transaksi</h6>
                        <div class="bg-slate-50/80 p-4 rounded-2xl border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <span class="text-slate-400 block text-[11px]">Order ID:</span>
                                <strong class="text-slate-900 font-mono font-bold text-xs" x-text="activeDeposit.order_id"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Layanan:</span>
                                <strong class="text-slate-800" x-text="activeDeposit.product_name"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nama Klien:</span>
                                <strong class="text-slate-800" x-text="activeDeposit.client_name"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Perusahaan:</span>
                                <strong class="text-slate-800" x-text="activeDeposit.company_name"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Cabang:</span>
                                <strong class="text-slate-800" x-text="activeDeposit.location_name"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nominal Uang Jaminan:</span>
                                <strong class="text-indigo-900 font-black text-sm" x-text="'Rp ' + Number(activeDeposit.deposit).toLocaleString('id-ID')"></strong>
                            </div>
                        </div>
                    </div>

                    {{-- Form Input Status & Catatan --}}
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                Status Uang Jaminan Baru <span class="text-red-500">*</span>
                            </label>
                            <select name="deposit_status" x-model="activeDeposit.deposit_status" 
                                    class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 focus:outline-none shadow-sm cursor-pointer"
                                    required>
                                <option value="holding">🔒 Tetap Ditahan (Masa Sewa Masih Berjalan / Aktif)</option>
                                <option value="refund_pending">⏳ Ajukan Pengembalian / Refund (Sewa Selesai)</option>
                                <option value="refunded">✅ Selesai Dikembalikan ke Rekening Klien (Refunded)</option>
                                <option value="deducted">✂️ Potong Jaminan (Denda / Kerusakan Fasilitas)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                Catatan Mutasi / Nomor Referensi Transfer Bank
                            </label>
                            <textarea name="deposit_notes" x-model="activeDeposit.deposit_notes" rows="3" 
                                      placeholder="Contoh: Pengembalian ditransfer via Bank BCA 123456789 a.n PT Nusantara Ref #TRX99201..." 
                                      class="w-full bg-white border border-slate-300 rounded-xl p-3 text-xs focus:ring-2 focus:ring-orange-500 focus:border-orange-500 focus:outline-none shadow-sm placeholder:text-slate-400"></textarea>
                            <p class="mt-1 text-[11px] text-slate-400">Cantumkan bank tujuan, nomor rekening, dan nomor referensi mutasi jika dana sudah di-refund.</p>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showDepositModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-orange-600 hover:bg-orange-700 text-white shadow-sm transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
