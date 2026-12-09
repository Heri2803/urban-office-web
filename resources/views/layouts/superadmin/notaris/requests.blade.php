@extends('layouts.superadmin')

@section('title', 'Monitoring Pesanan Legalitas')

@section('content')
<div class="space-y-6" x-data>

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 font-heading">Monitoring Pesanan Legalitas Terintegrasi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau seluruh order PT/CV, Sertifikasi Halal, PIRT, BPOM, dan NIB se-Indonesia</p>
        </div>
    </div>


    {{-- FILTER & SEARCH SECTION --}}
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-3.5">
        {{-- Row 1: Status Filter Tabs (Dengan Counter Lengkap) --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="inline-flex items-center p-1 bg-slate-100/90 rounded-xl gap-1 overflow-x-auto max-w-full">
                {{-- Semua Status --}}
                <a href="{{ route('superadmin.notaris.requests') }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ empty($status) || $status === 'all' ? 'bg-orange-500 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60' }}">
                    <span>Semua Status</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ empty($status) || $status === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['all'] ?? 0 }}
                    </span>
                </a>

                {{-- Menunggu Bayar (Unpaid) --}}
                <a href="{{ route('superadmin.notaris.requests', ['status' => 'unpaid']) }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ $status === 'unpaid' ? 'bg-amber-500 text-white font-bold shadow-xs' : 'text-amber-800 hover:text-amber-950 hover:bg-amber-100/60' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Menunggu Bayar</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $status === 'unpaid' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800 font-bold' }}">
                        {{ $counts['unpaid'] ?? 0 }}
                    </span>
                </a>

                {{-- Siap Ditugaskan (Lunas, Belum Ada Notaris) --}}
                <a href="{{ route('superadmin.notaris.requests', ['status' => 'ready']) }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ $status === 'ready' ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-orange-700 hover:text-orange-900 hover:bg-orange-100/60' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Siap Ditugaskan</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $status === 'ready' ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-800 font-bold' }}">
                        {{ $counts['ready'] ?? 0 }}
                    </span>
                </a>

                {{-- Ditugaskan --}}
                <a href="{{ route('superadmin.notaris.requests', ['status' => 'assigned']) }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ $status === 'assigned' ? 'bg-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60' }}">
                    <span>Ditugaskan</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $status === 'assigned' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['assigned'] ?? 0 }}
                    </span>
                </a>

                {{-- Diproses --}}
                <a href="{{ route('superadmin.notaris.requests', ['status' => 'in_progress']) }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ $status === 'in_progress' ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60' }}">
                    <span>Diproses</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $status === 'in_progress' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['in_progress'] ?? 0 }}
                    </span>
                </a>

                {{-- Selesai --}}
                <a href="{{ route('superadmin.notaris.requests', ['status' => 'completed']) }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ $status === 'completed' ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60' }}">
                    <span>Selesai</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $status === 'completed' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['completed'] ?? 0 }}
                    </span>
                </a>

                {{-- Dibatalkan / Refund --}}
                <a href="{{ route('superadmin.notaris.requests', ['status' => 'cancelled']) }}" 
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap {{ $status === 'cancelled' ? 'bg-rose-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60' }}">
                    <span>Dibatalkan</span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $status === 'cancelled' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['cancelled'] ?? 0 }}
                    </span>
                </a>
            </div>

            @if(!empty($search) || !empty($notarisId) || (!empty($status) && $status !== 'all'))
                <a href="{{ route('superadmin.notaris.requests') }}" class="text-xs text-orange-600 hover:text-orange-700 font-semibold inline-flex items-center gap-1 transition shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reset Filter</span>
                </a>
            @endif
        </div>

        {{-- Row 2: Search by Order/PT & Kantor Notaris Filter --}}
        <form method="GET" action="{{ route('superadmin.notaris.requests') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center pt-1 border-t border-slate-100">
            <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
            
            {{-- Search Box --}}
            <div class="sm:col-span-6 relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari No. Order (NSR-...), nama PT, atau email..." 
                       class="w-full h-9 pl-9 pr-3 text-xs rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 text-slate-800 transition">
            </div>

            {{-- Notaris Select --}}
            <div class="sm:col-span-4">
                <select name="notaris_id" class="w-full h-9 text-xs rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 text-slate-700 px-3 transition">
                    <option value="">-- Semua Kantor Notaris --</option>
                    @foreach($allNotaries as $notaris)
                        <option value="{{ $notaris->id }}" {{ ($notarisId == $notaris->id) ? 'selected' : '' }}>
                            {{ $notaris->office_name }} ({{ $notaris->city }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Submit Button --}}
            <div class="sm:col-span-2 flex items-center">
                <button type="submit" class="w-full h-9 px-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-bold transition shadow-xs shadow-orange-500/20 active:scale-95 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Terapkan</span>
                </button>
            </div>
        </form>
    </div>

    {{-- MODERN STREAMLINED TABLE --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 border-collapse table-fixed">
                <colgroup>
                    <col style="width: 17%;">
                    <col style="width: 25%;">
                    <col style="width: 16%;">
                    <col style="width: 14%;">
                    <col style="width: 16%;">
                    <col style="width: 12%;">
                </colgroup>
                <thead class="bg-slate-50/90 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="px-4 py-3.5 whitespace-nowrap">No. Order & Tanggal</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Layanan & Klien</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Nilai & Fee Notaris</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Status Pembayaran</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Status Penugasan</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($requests as $req)
                        @php
                            $isPaid = ($req->payment_status === \App\Constants\NotarisConstants::PAYMENT_PAID);
                            $isCancelled = ($req->status === \App\Constants\NotarisConstants::STATUS_CANCELLED);
                            
                            // Client Order Data Object for Modals
                            $orderJson = [
                                'id'                  => $req->id,
                                'request_number'      => $req->request_number,
                                'order_number'        => $req->order_number,
                                'created_at_fmt'      => $req->created_at->format('d M Y, H:i'),
                                'paid_at_fmt'         => $req->paid_at ? $req->paid_at->format('d M Y, H:i') : null,
                                'service_name'        => $req->service->name ?? 'Layanan Legalitas',
                                'category_label'      => ucfirst(str_replace('_', ' ', $req->service->category ?? 'legalitas')),
                                'is_bundling'         => $req->isBundling(),
                                'contract_id'         => $req->contract_id,
                                'company_name'        => $req->company_name ?: ($req->applicant_name ?: ($req->user->name ?? 'Client')),
                                'client_name'         => $req->applicant_name ?: ($req->user->name ?? '-'),
                                'client_email'        => $req->user->email ?? '-',
                                'client_phone'        => $req->user->telephone ?? ($req->user->phone ?? '-'),
                                'branch_name'         => $req->branchLocation->name ?? 'Semua Lokasi / Mandiri',
                                'notes'               => $req->service_details ?? '-',
                                'gross_amount'        => (float) $req->gross_amount,
                                'notaris_fee'         => (float) $req->fee_notaris,
                                'urban_fee'           => (float) $req->urban_fee,
                                'official_fee'        => (float) ($req->official_fee_passthrough ?? 0),
                                'referral_code'       => $req->referral_code,
                                'referral_fee_amount' => (float) $req->referral_fee_amount,
                                'payment_status'      => $req->payment_status,
                                'payment_type'        => $req->payment_type ?? 'midtrans',
                                'midtrans_order_id'   => $req->midtrans_order_id,
                                'status'              => $req->status,
                                'notaris_profile_id'  => $req->notaris_profile_id,
                                'notaris_office_name' => $req->notarisProfile->office_name ?? null,
                                'notaris_pic_name'    => $req->notarisProfile->nama_lengkap ?? null,
                                'notaris_city'        => $req->notarisProfile->city ?? null,
                                'notaris_phone'       => $req->notarisProfile->no_hp ?? ($req->notarisProfile->user?->telephone ?? '-'),
                                'documents'           => $req->documents->map(fn($d) => [
                                    'id'            => $d->id,
                                    'name'          => $d->document_name,
                                    'status'        => $d->status,
                                    'type'          => $d->document_type,
                                    'download_url'  => route('customer.legalitas.documents.download', $d->id),
                                    'notes'         => $d->notes,
                                ]),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            {{-- Col 1: Order & Tanggal --}}
                            <td class="px-4 py-3.5 align-middle">
                                <span class="font-mono font-bold text-slate-900 text-xs tracking-tight block truncate" title="{{ $req->order_number }}">
                                    {{ $req->order_number }}
                                </span>
                                <div class="text-slate-400 text-[10px] mt-0.5 whitespace-nowrap">
                                    {{ $req->created_at->format('d M Y, H:i') }}
                                </div>
                            </td>

                            {{-- Col 2: Layanan & Klien --}}
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-bold text-slate-900 text-xs truncate" title="{{ $req->service->name ?? 'Layanan' }}">
                                    {{ $req->service->name ?? 'Layanan' }}
                                </div>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="inline-flex items-center gap-0.5 text-[9px] px-1.5 py-0.5 rounded-md bg-orange-50 text-orange-700 font-semibold border border-orange-200/60 truncate max-w-full">
                                        {{ ucfirst(str_replace('_', ' ', $req->service->category ?? 'legalitas')) }}
                                    </span>
                                    @if($req->contract_id)
                                        <span class="inline-flex items-center gap-1 text-[9px] px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold border border-blue-200/60" title="Kontrak VO Aktif #{{ $req->contract_id }}">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                            <span>VO #{{ $req->contract_id }}</span>
                                        </span>
                                    @endif
                                <div class="mt-1 text-[11px] text-slate-800 font-semibold truncate" title="{{ $req->company_name ?: ($req->applicant_name ?: ($req->user->name ?? 'Client')) }}">
                                    {{ $req->company_name ?: ($req->applicant_name ?: ($req->user->name ?? 'Client')) }}
                                </div>
                                @if($req->applicant_name)
                                    <div class="text-[10px] text-slate-400 truncate">
                                        Pemohon: {{ $req->applicant_name }}
                                    </div>
                                @endif
                            </td>

                            {{-- Col 3: Nilai & Fee Notaris --}}
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-mono font-bold text-slate-900 text-xs truncate">
                                    Rp {{ number_format($req->gross_amount, 0, ',', '.') }}
                                </div>
                                <div class="text-orange-600 font-mono text-[11px] font-semibold truncate mt-0.5">
                                    Fee: Rp {{ number_format($req->fee_notaris, 0, ',', '.') }}
                                </div>
                                @if($req->referral_code && $req->referral_fee_amount > 0)
                                    <div class="text-purple-700 font-mono text-[9px] font-semibold truncate mt-0.5" title="Komisi Referral: {{ $req->referral_code }}">
                                        Ref: Rp {{ number_format($req->referral_fee_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>

                            {{-- Col 4: Status Pembayaran (Terpisah Jelas) --}}
                            <td class="px-4 py-3.5 align-middle text-center">
                                @if($isPaid)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap shadow-2xs">
                                        <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Lunas</span>
                                    </span>
                                @elseif($isCancelled)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                        <svg class="w-3 h-3 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        <span>Dibatalkan</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap shadow-2xs">
                                        <svg class="w-3 h-3 text-amber-600 shrink-0 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Menunggu Bayar</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Col 5: Status Penugasan Notaris --}}
                            <td class="px-4 py-3.5 align-middle text-center">
                                @if(!$isPaid && !$isCancelled)
                                    {{-- Belum Bayar: Belum Siap Ditugaskan --}}
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-500 border border-slate-200 whitespace-nowrap" title="Menunggu pembayaran dari klien">
                                        <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        <span>Belum Siap</span>
                                    </span>
                                @elseif($isPaid && empty($req->notaris_profile_id) && !$isCancelled)
                                    {{-- Lunas tapi Belum Ada Notaris: Siap Ditugaskan --}}
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-800 border border-orange-300 whitespace-nowrap shadow-xs animate-pulse">
                                        <svg class="w-3 h-3 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        <span>Siap Ditugaskan</span>
                                    </span>
                                @elseif($req->notarisProfile)
                                    {{-- Sudah Ditugaskan ke Notaris --}}
                                    <div class="inline-flex flex-col items-center max-w-full">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $req->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }} truncate max-w-full">
                                            <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            <span class="truncate">{{ $req->status === 'completed' ? 'Selesai' : ($req->status === 'in_progress' ? 'Diproses' : 'Ditugaskan') }}</span>
                                        </span>
                                        <span class="text-[9px] text-slate-500 font-medium truncate max-w-[120px] mt-0.5 block" title="{{ $req->notarisProfile->office_name }}">
                                            {{ $req->notarisProfile->office_name }}
                                        </span>
                                    </div>
                                @elseif($isCancelled)
                                    <span class="text-[10px] text-rose-500 font-semibold italic">Dibatalkan</span>
                                @else
                                    <span class="text-[10px] text-slate-400 italic">-</span>
                                @endif
                            </td>

                            {{-- Col 6: Aksi (ICON-ONLY DENGAN TOOLTIP) --}}
                            <td class="px-4 py-3.5 align-middle text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    {{-- 1. Tombol Detail (Eye Icon) --}}
                                    <button @click="$dispatch('open-legal-detail', {{ json_encode($orderJson) }})" 
                                            type="button" 
                                            title="Lihat Detail Lengkap Pesanan"
                                            class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 transition flex items-center justify-center shadow-2xs active:scale-95">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    {{-- 2. Tombol Tugaskan / Alihkan (User Plus / Switch Icon) --}}
                                    @if(!$isCancelled && $req->status !== 'completed')
                                        @if($isPaid)
                                            <button @click="$dispatch('open-legal-reassign', { 
                                                        id: {{ $req->id }}, 
                                                        order_number: '{{ $req->request_number }}', 
                                                        request_number: '{{ $req->request_number }}',
                                                        service_name: '{{ addslashes($req->notarisService->name ?? 'Layanan Legalitas') }}',
                                                        gross_amount: {{ (float) ($req->total_package_price ?? $req->agreed_price ?? 0) }},
                                                        notaris_profile_id: '{{ $req->notaris_profile_id ?? '' }}'
                                                    })"
                                                    type="button"
                                                    title="{{ $req->notarisProfile ? 'Alihkan Rekanan Notaris' : 'Tugaskan Rekanan Notaris (Lunas)' }}"
                                                    class="w-8 h-8 rounded-xl bg-orange-500 hover:bg-orange-600 text-white transition flex items-center justify-center shadow-xs shadow-orange-500/20 active:scale-95">
                                                @if($req->notarisProfile)
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                                @endif
                                            </button>
                                        @else
                                            {{-- Disabled jika belum bayar --}}
                                            <button type="button" 
                                                    disabled 
                                                    title="Terkunci: Klien belum menyelesaikan pembayaran. Konfirmasi lunas terlebih dahulu."
                                                    class="w-8 h-8 rounded-xl bg-slate-100 text-slate-300 border border-slate-200 flex items-center justify-center cursor-not-allowed">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            </button>
                                        @endif
                                    @endif

                                    {{-- 3. Tombol Konfirmasi Bayar Manual (Credit Card Icon) --}}
                                    @if(!$isPaid && !$isCancelled)
                                        <button @click="$dispatch('open-legal-confirm-pay', {{ json_encode($orderJson) }})" 
                                                type="button" 
                                                title="Verifikasi Pembayaran Manual (Transfer / Kas)"
                                                class="w-8 h-8 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-500 text-emerald-700 hover:text-white transition flex items-center justify-center shadow-2xs active:scale-95">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                        </button>
                                    @endif

                                    {{-- 4. Tombol Batalkan / Refund (X Icon) --}}
                                    @if(!$isCancelled && $req->status !== 'completed')
                                        <button @click="$dispatch('open-legal-cancel', {
                                                    id: {{ $req->id }},
                                                    request_number: '{{ $req->request_number }}',
                                                    gross_amount: {{ (float) ($req->total_package_price ?? 0) }},
                                                    customer_name: '{{ addslashes($req->user?->name ?? $req->company_name ?? 'Customer') }}'
                                                })"
                                                type="button"
                                                title="Batalkan & Refund Pesanan"
                                                class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-slate-400 hover:text-rose-600 transition flex items-center justify-center shadow-2xs active:scale-95">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @elseif($isCancelled)
                                        <button @click="$dispatch('open-legal-refund-detail', {
                                                    id: {{ $req->id }},
                                                    request_number: '{{ $req->request_number }}',
                                                    cancelled_by_type: '{{ $req->cancelled_by_type ?? 'customer' }}',
                                                    cancellation_reason: '{{ addslashes($req->cancellation_reason ?? '-') }}',
                                                    total_package_price: {{ (float) $req->total_package_price }},
                                                    cancellation_fee: {{ (float) $req->cancellation_fee }},
                                                    refund_amount: {{ (float) ($req->refund_amount ?? max(0, $req->total_package_price - $req->cancellation_fee)) }},
                                                    refund_bank_name: '{{ $req->refund_bank_name ?? '-' }}',
                                                    refund_account_number: '{{ $req->refund_account_number ?? '-' }}',
                                                    refund_account_holder: '{{ $req->refund_account_holder ?? '-' }}',
                                                    refund_proof_url: '{{ $req->refund_proof_path ? Storage::url($req->refund_proof_path) : '' }}'
                                                })"
                                                type="button"
                                                title="Lihat Rincian Refund"
                                                class="w-8 h-8 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 transition flex items-center justify-center shadow-2xs active:scale-95">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-16 text-center text-slate-400 font-medium">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <p class="text-xs font-semibold text-slate-600">Tidak ada pesanan legalitas yang ditemukan.</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Coba ubah filter status atau kata kunci pencarian Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3.5 border-t border-slate-100 flex items-center justify-between text-xs bg-slate-50/50">
            {{ $requests->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection

@push('modals')
    {{-- ======================================================== --}}
    {{-- MODAL 1: DETAIL LENGKAP PESANAN (ELEGANT POPUP)          --}}
    {{-- ======================================================== --}}
    <div x-data="{
             detailModalOpen: false,
             selectedDetailOrder: null
         }"
         @open-legal-detail.window="selectedDetailOrder = $event.detail; detailModalOpen = true"
         x-show="detailModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70"
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="detailModalOpen = false">
        
        <div class="w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden"
             @click.away="detailModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            {{-- Modal Header --}}
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-orange-500/20 text-orange-400 flex items-center justify-center border border-orange-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-sm text-white font-mono" x-text="selectedDetailOrder?.order_number || selectedDetailOrder?.request_number || '-'"></h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                  :class="selectedDetailOrder?.payment_status === 'paid' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'"
                                  x-text="selectedDetailOrder?.payment_status === 'paid' ? 'Lunas' : 'Menunggu Bayar'"></span>
                        </div>
                        <p class="text-[11px] text-slate-400" x-text="'Dibuat pada ' + (selectedDetailOrder?.created_at_fmt || '-')"></p>
                    </div>
                </div>
                <button @click="detailModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center text-sm transition">&times;</button>
            </div>

            {{-- Modal Body (Scrollable) --}}
            <div class="p-6 space-y-5 overflow-y-auto flex-1 text-xs">
                
                {{-- Card Layanan & Usaha --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-orange-600 block" x-text="selectedDetailOrder?.category_label || 'Legalitas'"></span>
                            <h4 class="text-sm font-bold text-slate-900 mt-0.5" x-text="selectedDetailOrder?.service_name || '-'"></h4>
                        </div>
                        <template x-if="selectedDetailOrder?.contract_id">
                            <span class="inline-flex items-center gap-1 text-[10px] px-2 py-1 rounded-lg bg-blue-50 text-blue-700 font-semibold border border-blue-200">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span x-text="'Bundling VO #' + selectedDetailOrder?.contract_id"></span>
                            </span>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200/60">
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Nama Perusahaan / Merek Usaha</span>
                            <span class="font-bold text-slate-800 text-xs" x-text="selectedDetailOrder?.company_name || '-'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Afiliasi Cabang VO</span>
                            <span class="font-medium text-slate-800 text-xs" x-text="selectedDetailOrder?.branch_name || 'Mandiri'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Nama Pemohon (Sesuai KTP)</span>
                            <span class="font-bold text-slate-800 text-xs" x-text="selectedDetailOrder?.client_name || '-'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Email Akun</span>
                            <span class="font-medium text-slate-800 text-xs" x-text="selectedDetailOrder?.client_email || '-'"></span>
                        </div>
                    </div>

                    <template x-if="selectedDetailOrder?.notes && selectedDetailOrder?.notes !== '-'">
                        <div class="pt-2 border-t border-slate-200/60">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Catatan Tambahan / KBLI</span>
                            <p class="text-[11px] text-slate-700 italic mt-0.5" x-text="selectedDetailOrder?.notes"></p>
                        </div>
                    </template>
                </div>

                {{-- Card Finansial & Pembayaran --}}
                <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-3">
                    <h5 class="text-[11px] font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Rincian Pembayaran & Finansial</span>
                    </h5>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-[11px]">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 block font-semibold">Total Tagihan Klien</span>
                            <span class="font-mono font-bold text-slate-900 text-xs mt-0.5 block" x-text="'Rp ' + (selectedDetailOrder?.gross_amount || 0).toLocaleString('id-ID')"></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-blue-50 border border-blue-100">
                            <span class="text-[10px] text-blue-600 block font-semibold">Hak Fee Notaris</span>
                            <span class="font-mono font-bold text-blue-700 text-xs mt-0.5 block" x-text="'Rp ' + (selectedDetailOrder?.notaris_fee || 0).toLocaleString('id-ID')"></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-orange-50 border border-orange-100">
                            <span class="text-[10px] text-orange-600 block font-semibold">Margin Platform Urban</span>
                            <span class="font-mono font-bold text-orange-700 text-xs mt-0.5 block" x-text="'Rp ' + (selectedDetailOrder?.urban_fee || 0).toLocaleString('id-ID')"></span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Metode / Gateway:</span>
                        <span class="font-medium text-slate-800 uppercase" x-text="selectedDetailOrder?.payment_type || 'Midtrans Snap'"></span>
                    </div>
                    <template x-if="selectedDetailOrder?.paid_at_fmt">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500">Waktu Pembayaran Lunas:</span>
                            <span class="font-semibold text-emerald-700" x-text="selectedDetailOrder?.paid_at_fmt"></span>
                        </div>
                    </template>
                </div>

                {{-- Card Berkas Dokumen Persyaratan --}}
                <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <h5 class="text-[11px] font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span>Dokumen Persyaratan Pengajuan</span>
                        </h5>
                        <span class="text-[10px] text-slate-400" x-text="(selectedDetailOrder?.documents?.length || 0) + ' Berkas'"></span>
                    </div>

                    <template x-if="selectedDetailOrder?.documents && selectedDetailOrder?.documents?.length > 0">
                        <div class="space-y-2">
                            <template x-for="(doc, idx) in selectedDetailOrder?.documents" :key="doc.id">
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-800 text-xs truncate" x-text="doc.name"></p>
                                            <span class="text-[10px] font-medium"
                                                  :class="doc.status === 'approved' ? 'text-emerald-600' : (doc.status === 'rejected' ? 'text-rose-600' : 'text-amber-600')"
                                                  x-text="doc.status === 'approved' ? 'Terverifikasi Sah' : (doc.status === 'rejected' ? 'Ditolak' : 'Menunggu Pengecekan Notaris')"></span>
                                        </div>
                                    </div>
                                    <a :href="doc.download_url" 
                                       target="_blank"
                                       class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 hover:border-orange-300 text-slate-700 hover:text-orange-600 font-semibold text-[11px] inline-flex items-center gap-1 shadow-2xs transition shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!selectedDetailOrder?.documents || selectedDetailOrder?.documents?.length === 0">
                        <p class="text-[11px] text-slate-400 italic text-center py-2">Belum ada berkas dokumen yang diunggah untuk pesanan ini.</p>
                    </template>
                </div>

                {{-- Notaris Bertugas & Status Penugasan --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-2">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Mitra Notaris Bertugas</span>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-800 text-xs" x-text="selectedDetailOrder?.notaris_name || 'Belum ditugaskan'"></p>
                            <p class="text-[10px] text-slate-400" x-text="selectedDetailOrder?.notaris_city || 'Menunggu alokasi dari tim'"></p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider"
                              :class="{
                                  'bg-slate-200 text-slate-700': selectedDetailOrder?.assignment_status === 'pending_assignment',
                                  'bg-blue-100 text-blue-700': selectedDetailOrder?.assignment_status === 'assigned',
                                  'bg-amber-100 text-amber-700': selectedDetailOrder?.assignment_status === 'in_progress',
                                  'bg-emerald-100 text-emerald-700': selectedDetailOrder?.assignment_status === 'completed',
                                  'bg-rose-100 text-rose-700': selectedDetailOrder?.assignment_status === 'cancelled'
                              }"
                              x-text="selectedDetailOrder?.assignment_status_label || '-'"></span>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between shrink-0">
                <span class="text-[11px] text-slate-400">Urban Office Legal Services System</span>
                <button @click="detailModalOpen = false" 
                        type="button" 
                        class="h-9 px-4 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition active:scale-95">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL 2: KONFIRMASI PEMBAYARAN MANUAL (VERIFIKASI BAYAR)  --}}
    {{-- ======================================================== --}}
    <div x-data="{
             confirmPayModalOpen: false,
             confirmPayOrder: null,
             confirmPaymentType: 'manual_transfer'
         }"
         @open-legal-confirm-pay.window="confirmPayOrder = $event.detail; confirmPaymentType = 'manual_transfer'; confirmPayModalOpen = true"
         x-show="confirmPayModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70"
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="confirmPayModalOpen = false">
        
        <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden"
             @click.away="confirmPayModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 bg-orange-50/70 border-b border-orange-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-orange-500/15 text-orange-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-sm text-orange-600">Verifikasi Bayar Manual</h3>
                        <p class="text-[11px] text-slate-500">Tandai pesanan lunas secara offline/transfer</p>
                    </div>
                </div>
                <button @click="confirmPayModalOpen = false" class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm transition">&times;</button>
            </div>

            <form :action="'{{ url('/superadmin/notaris/requests') }}/' + (confirmPayOrder?.id || '') + '/confirm-payment'" 
                  method="POST" 
                  class="p-6 space-y-4 text-xs">
                @csrf

                <div class="p-3.5 rounded-2xl bg-orange-50/60 border border-orange-200/80 space-y-1.5">
                    <div class="flex justify-between items-center text-slate-600">
                        <span>No. Order:</span>
                        <span class="font-mono font-bold text-slate-900" x-text="confirmPayOrder?.order_number || confirmPayOrder?.request_number || '-'"></span>
                    </div>
                    <div class="flex justify-between items-center text-slate-600">
                        <span>Layanan:</span>
                        <span class="font-semibold text-slate-800 truncate max-w-[200px]" x-text="confirmPayOrder?.service_name || '-'"></span>
                    </div>
                    <div class="pt-1.5 border-t border-orange-200 flex justify-between items-center">
                        <span class="font-bold text-slate-700">Total Harus Dibayar:</span>
                        <span class="font-mono font-bold text-orange-600 text-sm" x-text="'Rp ' + (confirmPayOrder?.gross_amount || 0).toLocaleString('id-ID')"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Metode Penerimaan Dana:</label>
                    <select name="payment_type" x-model="confirmPaymentType" class="w-full h-10 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-orange-500">
                        <option value="manual_transfer">Transfer Bank (BCA / Mandiri / BRI Urban Office)</option>
                        <option value="cash">Kas Tunai / Cash di Kantor Cabang</option>
                        <option value="qris_manual">QRIS Statis / EDC Offline</option>
                    </select>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-[11px] leading-relaxed">
                    Setelah diverifikasi lunas, status pesanan akan langsung menjadi <strong class="text-orange-600 font-semibold">Lunas & Siap Ditugaskan</strong>. Kontrak otomatis untuk paket bundling VO juga akan langsung diterbitkan.
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button @click="confirmPayModalOpen = false" 
                            type="button" 
                            class="h-9 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                        Batal
                    </button>
                    <button type="submit" 
                            class="h-9 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-sm shadow-orange-500/20 transition active:scale-95 inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Konfirmasi Lunas Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL 3: ALOKASIKAN BERKAS KE NOTARIS                    --}}
    {{-- ======================================================== --}}
    <div x-data="{
             reassignModalOpen: false,
             selectedRequest: {},
             targetNotarisId: ''
         }"
         @open-legal-reassign.window="selectedRequest = $event.detail; targetNotarisId = $event.detail.notaris_profile_id || ''; reassignModalOpen = true"
         x-show="reassignModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70" 
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="reassignModalOpen = false">
        
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden" 
             @click.away="reassignModalOpen = false">
            
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-orange-500/20 text-orange-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-sm text-white">Alokasikan Berkas ke Notaris</h3>
                        <p class="text-[11px] text-slate-400">Pilih kantor rekanan untuk penanganan order</p>
                    </div>
                </div>
                <button @click="reassignModalOpen = false" class="w-7 h-7 rounded-lg bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center text-sm transition">&times;</button>
            </div>

            <form :action="'{{ url('/superadmin/notaris/requests') }}/' + (selectedRequest.id || '') + '/reassign'" 
                  method="POST" 
                  class="p-6 space-y-4 overflow-y-auto flex-1 text-xs"
                  x-data="{
                      dropdownOpen: false,
                      searchNotaris: '',
                      notaries: {{ json_encode($allNotaries->map(fn($n) => ['id' => $n->id, 'name' => $n->office_name, 'city' => $n->city, 'rate' => $n->commission_rate])) }},
                      get selectedItem() {
                          return this.notaries.find(n => n.id == targetNotarisId) || null;
                      },
                      get filteredList() {
                          if (!this.searchNotaris.trim()) return this.notaries;
                          const q = this.searchNotaris.toLowerCase();
                          return this.notaries.filter(n => n.name.toLowerCase().includes(q) || (n.city && n.city.toLowerCase().includes(q)));
                      }
                  }">
                @csrf

                <div class="p-3.5 rounded-xl bg-orange-50/60 border border-orange-100 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-orange-400 block">No. Order</span>
                        <span class="font-mono font-bold text-slate-800" x-text="selectedRequest.request_number || selectedRequest.order_number || '-'"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] uppercase font-bold text-orange-400 block">Layanan</span>
                        <span class="font-semibold text-slate-800" x-text="selectedRequest.service_name || '-'"></span>
                    </div>
                </div>

                <div class="space-y-1 relative">
                    <label class="block text-xs font-bold text-slate-700">Pilih Mitra Notaris Rekanan: <span class="text-rose-500">*</span></label>
                    <input type="hidden" name="notaris_partner_id" :value="targetNotarisId">

                    <button type="button" 
                            @click="dropdownOpen = !dropdownOpen" 
                            class="w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-left flex items-center justify-between hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/20 transition">
                        <div class="min-w-0 pr-2">
                            <template x-if="selectedItem">
                                <div>
                                    <p class="font-semibold text-slate-800 text-xs truncate" x-text="selectedItem.name"></p>
                                    <p class="text-[10px] text-slate-400" x-text="selectedItem.city || 'Kota belum diatur'"></p>
                                </div>
                            </template>
                            <template x-if="!selectedItem">
                                <span class="text-slate-400 text-xs">-- Pilih Notaris Rekanan --</span>
                            </template>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="dropdownOpen" 
                         @click.away="dropdownOpen = false"
                         class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 p-2 space-y-2 max-h-60 overflow-hidden flex flex-col">
                        <input type="text" 
                               x-model="searchNotaris" 
                               placeholder="Cari nama kantor atau kota..." 
                               class="w-full h-8 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:bg-white focus:border-orange-500">
                        
                        <div class="overflow-y-auto space-y-1 flex-1">
                            <template x-for="item in filteredList" :key="item.id">
                                <div @click="targetNotarisId = item.id; dropdownOpen = false" 
                                     class="p-2 rounded-xl cursor-pointer hover:bg-orange-50/70 transition flex items-center justify-between"
                                     :class="targetNotarisId == item.id ? 'bg-orange-50 border border-orange-200' : ''">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs text-slate-800 truncate" x-text="item.name"></p>
                                        <p class="text-[10px] text-slate-400" x-text="item.city || '-'"></p>
                                    </div>
                                    <span class="text-[10px] font-bold text-orange-600 bg-orange-100/60 px-1.5 py-0.5 rounded shrink-0 ml-2" x-text="item.rate + '%'"></span>
                                </div>
                            </template>
                            <template x-if="filteredList.length === 0">
                                <p class="text-center py-3 text-slate-400 text-xs italic">Notaris tidak ditemukan</p>
                            </template>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Instruksi untuk Notaris (Opsional):</label>
                    <textarea name="notes" rows="2" placeholder="Contoh: Dokumen fisik asli dapat diambil di cabang Surabaya Merr..." class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-orange-500"></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="reassignModalOpen = false" class="h-9 px-4 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition">Batal</button>
                    <button type="submit" :disabled="!targetNotarisId" class="h-9 px-4 text-xs font-bold text-white bg-orange-500 hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed rounded-xl transition shadow-xs shadow-orange-500/20 active:scale-95">Tugaskan Sekarang</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL 4: BATALKAN & REFUND                               --}}
    {{-- ======================================================== --}}
    <div x-data="{
             cancelModalOpen: false,
             cancelRequest: {},
             cancelledByType: 'notaris',
             cancellationReason: '',
             cancellationFee: 0,
             refundBankName: '',
             refundAccountNumber: '',
             refundAccountHolder: '',
             get calculatedRefund() {
                 const total = Number(this.cancelRequest.gross_amount || 0);
                 if (this.cancelledByType === 'notaris' || this.cancelledByType === 'admin') {
                     return total;
                 }
                 const fee = Number(this.cancellationFee || 0);
                 return Math.max(0, total - fee);
             }
         }"
         @open-legal-cancel.window="cancelRequest = $event.detail; cancelledByType = 'notaris'; cancellationFee = 0; cancellationReason = ''; refundBankName = ''; refundAccountNumber = ''; refundAccountHolder = ''; cancelModalOpen = true"
         x-show="cancelModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70"
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="cancelModalOpen = false">
        
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden"
             @click.away="cancelModalOpen = false">
            
            <div class="px-6 py-4 bg-rose-600 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-white/20 text-white flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-sm text-white">Batalkan & Refund Pesanan</h3>
                        <p class="text-[11px] text-rose-100">Pembatalan resmi & pengembalian dana</p>
                    </div>
                </div>
                <button @click="cancelModalOpen = false" class="w-7 h-7 rounded-lg bg-rose-700 text-rose-200 hover:text-white flex items-center justify-center text-sm transition">&times;</button>
            </div>

            <form :action="'{{ url('/superadmin/notaris/requests') }}/' + (cancelRequest.id || '') + '/cancel-refund'" 
                  method="POST" 
                  enctype="multipart/form-data"
                  class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                @csrf

                <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200/80 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider font-bold text-rose-400 block">No. Order</span>
                        <span class="font-mono font-bold text-rose-900 text-sm" x-text="cancelRequest.request_number || '-'"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] uppercase tracking-wider font-bold text-rose-400 block">Total Bayar Awal</span>
                        <span class="font-mono font-bold text-slate-900 text-sm" x-text="'Rp ' + Number(cancelRequest.gross_amount || 0).toLocaleString('id-ID')"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Pihak Pengaju Pembatalan: <span class="text-rose-500">*</span></label>
                    <select name="cancelled_by_type" x-model="cancelledByType" class="w-full h-10 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-rose-500">
                        <option value="notaris">Notaris Berhalangan / Batalkan (Refund 100% Penuh)</option>
                        <option value="admin">Superadmin / Sistem (Refund 100% Penuh)</option>
                        <option value="customer">Permintaan Klien Sendiri (Potong Cancellation Fee)</option>
                    </select>
                </div>

                <div x-show="cancelledByType === 'customer'">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Biaya Pembatalan (Cancellation Fee):</label>
                    <input type="number" name="cancellation_fee" x-model="cancellationFee" placeholder="Contoh: 250000" class="w-full h-10 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-rose-500">
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-center font-bold text-xs">
                    <span class="text-slate-600">Estimasi Dana yang Dikembalikan:</span>
                    <span class="text-emerald-700 font-mono text-sm" x-text="'Rp ' + Number(calculatedRefund).toLocaleString('id-ID')"></span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Pembatalan: <span class="text-rose-500">*</span></label>
                    <textarea name="cancellation_reason" x-model="cancellationReason" rows="2" required placeholder="Tuliskan alasan pembatalan order ini..." class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-rose-500"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Bank Penerima Refund:</label>
                        <input type="text" name="refund_bank_name" x-model="refundBankName" placeholder="BCA / Mandiri / BNI" class="w-full h-9 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nomor Rekening Tujuan:</label>
                        <input type="text" name="refund_account_number" x-model="refundAccountNumber" placeholder="1234567890" class="w-full h-9 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Pemilik Rekening:</label>
                    <input type="text" name="refund_account_holder" x-model="refundAccountHolder" placeholder="Sesuai buku tabungan" class="w-full h-9 px-3 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:bg-white">
                </div>

                <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="cancelModalOpen = false" class="h-9 px-4 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition">Tutup</button>
                    <button type="submit" class="h-9 px-4 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition shadow-xs active:scale-95">Batalkan & Proses Refund</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL 5: RINCIAN REFUND TERPROSES                        --}}
    {{-- ======================================================== --}}
    <div x-data="{
             refundDetailModalOpen: false,
             selectedCancelledRequest: {}
         }"
         @open-legal-refund-detail.window="selectedCancelledRequest = $event.detail; refundDetailModalOpen = true"
         x-show="refundDetailModalOpen" 
         x-cloak 
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70"
         style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 999999 !important; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         @keydown.escape.window="refundDetailModalOpen = false">
        
        <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden"
             @click.away="refundDetailModalOpen = false">
            
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <h4 class="font-bold text-xs text-white">Rincian Pembatalan & Refund</h4>
                <button @click="refundDetailModalOpen = false" class="text-slate-400 hover:text-white">&times;</button>
            </div>

            <div class="p-5 space-y-3 text-xs">
                <div class="space-y-1.5 p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <div class="flex justify-between text-slate-500">
                        <span>Pihak Pengaju:</span>
                        <span class="font-bold uppercase text-slate-800" x-text="selectedCancelledRequest.cancelled_by_type || 'Customer'"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Total Bayar Awal:</span>
                        <span class="font-mono font-bold text-slate-800" x-text="'Rp ' + Number(selectedCancelledRequest.total_package_price || 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Biaya Pembatalan:</span>
                        <span class="font-mono font-bold" x-text="'Rp ' + Number(selectedCancelledRequest.cancellation_fee || 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="pt-1.5 border-t border-slate-200 flex justify-between font-bold text-emerald-700 text-sm">
                        <span>Dana Dikembalikan:</span>
                        <span class="font-mono" x-text="'Rp ' + Number(selectedCancelledRequest.refund_amount || 0).toLocaleString('id-ID')"></span>
                    </div>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1 text-[11px]">
                    <span class="text-slate-400 font-bold block uppercase tracking-wider text-[10px]">Rekening Penerima Refund</span>
                    <div class="font-semibold text-slate-800" x-text="(selectedCancelledRequest.refund_bank_name || '-') + ' - ' + (selectedCancelledRequest.refund_account_number || '-')"></div>
                    <div class="text-slate-500" x-text="'a.n. ' + (selectedCancelledRequest.refund_account_holder || '-')"></div>
                </div>

                <div class="p-3 bg-rose-50/60 border border-rose-200 rounded-xl space-y-1 text-[11px]">
                    <span class="text-rose-800 font-bold block uppercase tracking-wider text-[10px]">Alasan Pembatalan</span>
                    <p class="text-slate-700 italic" x-text="selectedCancelledRequest.cancellation_reason || '-'"></p>
                </div>

                <div class="pt-2 flex justify-end">
                    <button @click="refundDetailModalOpen = false" type="button" class="h-8 px-4 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endpush
