{{-- Financial Card --}}
<div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-3.5">
    <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100">
        <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-200/60 flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-heading">Rincian Finansial & Komisi</h3>
    </div>

    <div class="space-y-2 text-xs text-slate-600 divide-y divide-slate-100">
        <div class="flex items-center justify-between pt-1">
            <span class="text-slate-500">Biaya Layanan Client:</span>
            <span class="font-mono font-bold text-slate-800 text-xs">Rp {{ number_format($order->gross_amount, 0, ',', '.') }}</span>
        </div>

        @if($order->passthrough_pnbp > 0)
            <div class="flex items-center justify-between pt-2">
                <span class="text-amber-700">Passthrough (PNBP/LPH):</span>
                <span class="font-mono font-semibold text-amber-700 text-xs">Rp {{ number_format($order->passthrough_pnbp, 0, ',', '.') }}</span>
            </div>
        @endif

        @if($order->discount_amount > 0)
            <div class="flex items-center justify-between pt-2 text-rose-600">
                <span>Diskon Promosi:</span>
                <span class="font-mono font-semibold text-xs">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="flex items-center justify-between pt-2">
            <span class="text-slate-500">Status Pembayaran:</span>
            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>{{ ucfirst($order->payment_status) }}</span>
            </span>
        </div>

        @php
            $user = auth()->user();
            $isMyReferral = ($order->referral_user_id == $user->id) || (!empty($profile->referral_code) && $order->referral_code === $profile->referral_code);
            $refBonus = ($isMyReferral && $order->referral_fee_amount > 0) ? (float) $order->referral_fee_amount : 0;
            $totalNotarisFee = (float) $order->fee_notaris + $refBonus;
        @endphp

        @if($refBonus > 0)
            <div class="flex items-center justify-between pt-2 text-emerald-600 font-medium">
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Bonus Referral VO (10%):</span>
                </span>
                <span class="font-mono font-bold text-xs text-emerald-600">+ Rp {{ number_format($refBonus, 0, ',', '.') }}</span>
            </div>
        @endif

        {{-- FEE NOTARIS HIGHLIGHT --}}
        <div class="pt-2.5 border-t border-slate-200 flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-800 font-heading">Total Fee Diterima:</p>
                <p class="text-[10px] text-slate-400">
                    @if($refBonus > 0 && $order->fee_notaris > 0)
                        Fee Jasa (Rp {{ number_format($order->fee_notaris, 0, ',', '.') }}) + Bonus Referral
                    @elseif($refBonus > 0)
                        Bonus Komisi Referral Sewa VO
                    @else
                        Hak komisi bagi hasil jasa berkas
                    @endif
                </p>
            </div>
            <span class="font-mono text-sm font-bold text-orange-600">
                Rp {{ number_format($totalNotarisFee, 0, ',', '.') }}
            </span>
        </div>
    </div>
</div>
