{{-- UPDATE STATUS CONTROLS --}}
<div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-3.5" x-data="{ selectedStatus: '{{ $order->status }}' }">
    <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100">
        <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading">Perbarui Status Berkas</h3>
    </div>

    @if($order->status === 'completed')
        <div class="p-3.5 rounded-xl bg-orange-50/80 text-orange-900 border border-orange-200 text-xs">
            <div class="flex items-center gap-1.5 font-bold mb-1 text-orange-700">
                <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Pesanan Telah Selesai Resmi</span>
            </div>
            @php
                $user = auth()->user();
                $isMyReferral = ($order->referral_user_id == $user->id) || (!empty($profile->referral_code) && $order->referral_code === $profile->referral_code);
                $refBonus = ($isMyReferral && $order->referral_fee_amount > 0) ? (float) $order->referral_fee_amount : 0;
                $totalEarnedOrder = (float) $order->fee_notaris + $refBonus;
            @endphp
            <p class="leading-relaxed text-[11px] text-orange-800">
                Berkas telah selesai disahkan pada {{ optional($order->completed_at)->format('d/m/Y H:i') }}. Hak komisi bagi hasil sebesar <strong>Rp {{ number_format($totalEarnedOrder, 0, ',', '.') }}</strong>@if($refBonus > 0) <span class="text-emerald-700 font-medium">(termasuk bonus referral Rp {{ number_format($refBonus, 0, ',', '.') }})</span>@endif telah ditambahkan ke saldo siap cair Anda.
            </p>
        </div>
    @elseif($order->status === 'cancelled')
        <div class="p-3.5 rounded-xl bg-rose-50 text-rose-900 border border-rose-200 text-xs">
            <div class="flex items-center gap-1.5 font-bold mb-1 text-rose-700">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Pesanan Berkas Ditolak / Dibatalkan</span>
            </div>
            @if($order->cancellation_reason || $order->notaris_notes)
                <p class="text-[11px] text-rose-800 italic mt-1 leading-relaxed">
                    Alasan: "{{ $order->cancellation_reason ?: $order->notaris_notes }}"
                </p>
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('notarispanel.orders.update_status', $order->id) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Tahapan Status Baru:</label>
                <select name="status" 
                        x-model="selectedStatus"
                        class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition">
                    <option value="in_progress" {{ $order->status === 'in_progress' ? 'selected' : '' }}>
                        Sedang Dikerjakan (In Progress)
                    </option>
                    <option value="review" {{ in_array($order->status, ['review', 'waiting_approval']) ? 'selected' : '' }}>
                        Menunggu Review Draf Dokumen (Review)
                    </option>
                    <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>
                        Tandai Selesai Resmi (Completed)
                    </option>
                    <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>
                        Tolak / Batalkan Berkas (Cancelled)
                    </option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1" :class="selectedStatus === 'cancelled' ? 'text-rose-700 font-bold' : 'text-slate-700'">
                    <span x-show="selectedStatus !== 'cancelled'">Catatan Progress / Pesan untuk Klien:</span>
                    <span x-show="selectedStatus === 'cancelled'">Alasan Penolakan Berkas (Tampil ke Klien): <strong class="text-rose-500">*</strong></span>
                </label>
                <textarea name="notes" 
                          rows="3" 
                          :required="selectedStatus === 'cancelled'"
                          :placeholder="selectedStatus === 'cancelled' ? 'Tuliskan alasan lengkap penolakan berkas agar klien mengetahui hal yang harus diperbaiki...' : 'Contoh: Akta pendirian nomor 12 telah didaftarkan ke AHU Kemenkumham...'" 
                          class="w-full p-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/15 text-slate-800 transition"></textarea>
                <p class="text-[10px] text-slate-400 mt-1" x-show="selectedStatus === 'cancelled'">
                    Pesan ini akan langsung ditampilkan di halaman tracking customer.
                </p>
            </div>

            <button type="submit" 
                    :class="selectedStatus === 'cancelled' ? 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/20' : 'bg-orange-500 hover:bg-orange-600 shadow-orange-500/20'"
                    class="w-full h-9 rounded-xl text-white text-xs font-bold transition shadow-xs active:scale-95 flex items-center justify-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span x-text="selectedStatus === 'cancelled' ? 'Konfirmasi Penolakan Berkas' : 'Simpan Perubahan Status'">Simpan Perubahan Status</span>
            </button>
        </form>
    @endif
</div>
