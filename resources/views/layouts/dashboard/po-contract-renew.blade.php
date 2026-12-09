@extends('layouts.app')

@section('title', 'Perpanjang Sewa Private Office')

@section('content')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>

<div class="md:ml-60 lg:ml-64 min-h-screen bg-gray-50 pb-20 sm:pb-8">
<div class="max-w-5xl mx-auto py-8 px-4" x-data="poRenewForm()" x-init="init()">

    {{-- Breadcrumb --}}
    <nav class="flex mb-4 text-sm text-gray-500">
        <a href="{{ route('customer.contracts.index', ['service' => 'po']) }}" class="hover:text-orange-500">Kontrak Saya</a>
        <span class="mx-2">/</span>
        <span class="text-gray-700 font-medium">Perpanjang Private Office</span>
    </nav>

    <h1 class="text-2xl font-bold text-gray-800">Perpanjang Sewa Private Office</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">Lanjutkan masa sewa unit ruangan Anda. Sesuaikan durasi dan skema termin pembayaran, lalu selesaikan pembayaran.</p>

    {{-- Detail Kontrak & Unit Ruangan Saat Ini --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6 shadow-sm">
        <h2 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                <i class="fas fa-door-open text-xs"></i>
            </span>
            <span>Detail Unit &amp; Kontrak Berjalan</span>
        </h2>

        <dl class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-sm">
            <div>
                <dt class="text-gray-400 text-xs uppercase tracking-wider font-medium">No. Kontrak Induk</dt>
                <dd class="font-medium text-gray-800 mt-0.5 font-mono text-xs">{{ $contract->contract_number ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-400 text-xs uppercase tracking-wider font-medium">Unit Private Office</dt>
                <dd class="font-semibold text-gray-900 mt-0.5 flex items-center gap-1.5">
                    <span class="text-orange-600 font-bold">Unit {{ $room->room_number }}</span>
                    <span class="text-xs text-gray-500 font-normal">({{ $room->floor ? 'Lantai ' . $room->floor : 'Lantai 1' }}, {{ $room->size_m2 ?? '-' }} m², {{ $room->capacity ?? '-' }} pax)</span>
                </dd>
            </div>
            <div>
                <dt class="text-gray-400 text-xs uppercase tracking-wider font-medium">Lokasi Cabang</dt>
                <dd class="font-medium text-gray-800 mt-0.5">{{ $room->location->name ?? 'Urban Office' }}</dd>
            </div>
            <div>
                <dt class="text-gray-400 text-xs uppercase tracking-wider font-medium">Status Kontrak</dt>
                <dd class="mt-0.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        {{ ucfirst($contract->status) }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-gray-400 text-xs uppercase tracking-wider font-medium">Masa Sewa Berjalan</dt>
                <dd class="font-medium text-gray-700 mt-0.5">
                    {{ $contract->start_date ? $contract->start_date->format('d M Y') : '-' }} s/d {{ $latest->end_date ? \Carbon\Carbon::parse($latest->end_date)->format('d M Y') : '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-gray-400 text-xs uppercase tracking-wider font-medium">Tarif Dasar Unit</dt>
                <dd class="font-bold text-gray-900 mt-0.5" x-text="formatRupiah(monthlyPrice) + ' / bulan'"></dd>
            </div>
        </dl>
    </div>

    {{-- Form Dua Kolom: Kiri Pilihan, Kanan Ringkasan --}}
    <form @submit.prevent="submitForm" class="grid lg:grid-cols-3 gap-6 items-start">
        @csrf

        {{-- KOLOM KIRI: Konfigurasi Sewa & Termin --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- 1. PILIHAN UNIT RUANGAN --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 flex-wrap mb-4">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="font-semibold text-gray-900">1. Pilihan Unit Ruangan</h2>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                <svg class="w-3 h-3 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Cabang: {{ $contract->po_snapshot['location']['name'] ?? $room->location->name ?? 'Merr' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">Tentukan apakah ingin melanjutkan sewa di ruangan saat ini atau pindah ke unit lain di cabang yang sama.</p>
                    </div>
                </div>

                {{-- Option A: Tetap di Ruangan Saat Ini vs Option B: Pindah Unit --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-4">
                    <button type="button"
                            @click="toggleStayInCurrentRoom(true)"
                            :class="stayInCurrentRoom ? 'border-orange-500 bg-orange-50/60 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300 bg-white'"
                            class="p-4 border rounded-xl text-left transition flex items-start gap-3 relative cursor-pointer">
                        <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 mt-0.5 transition"
                             :class="stayInCurrentRoom ? 'border-orange-500 bg-orange-500 text-white' : 'border-gray-300 bg-white'">
                            <svg x-show="stayInCurrentRoom" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-gray-900 text-sm">Tetap di Ruangan Saat Ini</span>
                                <span class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.2 rounded">Unit {{ $room->room_number }}</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $room->floor ? 'Lantai ' . $room->floor : 'Lantai 1' }} • {{ $room->size_m2 ?? '-' }} m² • {{ $room->capacity ?? '-' }} pax
                            </p>
                            <span class="inline-block mt-2 text-xs font-semibold text-orange-600" x-text="formatRupiah(currentRoom.monthly_price) + ' / bln'"></span>
                        </div>
                    </button>

                    <button type="button"
                            @click="toggleStayInCurrentRoom(false)"
                            :class="!stayInCurrentRoom ? 'border-orange-500 bg-orange-50/60 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300 bg-white'"
                            class="p-4 border rounded-xl text-left transition flex items-start gap-3 relative cursor-pointer">
                        <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 mt-0.5 transition"
                             :class="!stayInCurrentRoom ? 'border-orange-500 bg-orange-500 text-white' : 'border-gray-300 bg-white'">
                            <svg x-show="!stayInCurrentRoom" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-gray-900 text-sm">Pindah ke Ruangan Lain</span>
                                <span class="text-[10px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.2 rounded">Cabang {{ $room->location->name ?? 'Sama' }}</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Pilih ruangan lain yang tersedia untuk masa sewa baru berikutnya.</p>
                            <span class="inline-block mt-2 text-xs font-semibold text-amber-700" x-show="!stayInCurrentRoom && selectedRoomId !== currentRoomId" x-text="'Dipilih: Unit ' + selectedRoom.room_number"></span>
                        </div>
                    </button>
                </div>

                {{-- Daftar Unit Ruangan Lain jika Pindah Dipilih --}}
                <div x-show="!stayInCurrentRoom" x-transition class="pt-3.5 border-t border-gray-100">
                    <label class="block text-xs font-semibold text-gray-700 mb-2.5">Pilih Unit Ruangan Tujuan:</label>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        <template x-for="r in branchRooms.filter(item => item.id !== currentRoomId)" :key="r.id">
                            <div @click="selectRoom(r.id)"
                                 :class="selectedRoomId === r.id ? 'border-orange-500 bg-orange-50/50 ring-2 ring-orange-500/20 shadow-xs' : 'border-gray-200 hover:border-gray-300 bg-white'"
                                 class="p-3 border rounded-xl cursor-pointer transition flex flex-col justify-between relative group">
                                <div class="flex items-start justify-between gap-1 mb-2">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-gray-900 text-sm" x-text="'Unit ' + r.room_number"></span>
                                        </div>
                                        <span class="text-[11px] text-gray-500 block mt-0.5" x-text="(r.floor ? 'Lt. ' + r.floor : 'Lt. 1') + ' • ' + (r.size_m2 || '-') + ' m² • ' + (r.capacity || '-') + ' pax'"></span>
                                    </div>
                                    <div class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 mt-0.5"
                                         :class="selectedRoomId === r.id ? 'border-orange-500 bg-orange-500 text-white' : 'border-gray-300 bg-white'">
                                        <svg x-show="selectedRoomId === r.id" class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                </div>
                                <div class="pt-2 border-t border-gray-100 flex items-baseline justify-between">
                                    <span class="text-[10px] text-gray-400">Tarif/bln</span>
                                    <span class="text-xs font-bold text-gray-900" x-text="formatRupiah(r.monthly_price)"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p x-show="branchRooms.filter(item => item.id !== currentRoomId).length === 0" class="text-xs text-gray-500 italic p-3 bg-gray-50 rounded-lg text-center">
                        Tidak ada unit ruangan lain yang tersedia dengan tarif aktif di cabang ini saat ini. Anda tetap dapat melanjutkan perpanjangan di ruangan saat ini.
                    </p>
                </div>
            </div>

            {{-- 2. PILIH DURASI SEWA --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 flex-wrap mb-4">
                    <div>
                        <h2 class="font-semibold text-gray-900">2. Pilih Durasi Perpanjangan</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Tentukan lama masa sewa lanjutan untuk unit ini.</p>
                    </div>
                    <span class="text-xs bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg font-medium">
                        Tarif: <strong class="text-gray-900" x-text="formatRupiah(monthlyPrice)"></strong>/bln
                    </span>
                </div>

                {{-- Segmented Quick Options --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
                    <button type="button"
                            @click="setDuration(1, 'month')"
                            :class="durationValue === 1 && durationType === 'month' ? 'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'"
                            class="p-3.5 border rounded-xl font-medium text-center transition flex flex-col items-center justify-center">
                        <span class="text-sm font-bold">1 Bulan</span>
                        <span class="text-[11px] text-gray-500 mt-0.5" x-text="formatRupiah(monthlyPrice)"></span>
                    </button>
                    <button type="button"
                            @click="setDuration(3, 'month')"
                            :class="durationValue === 3 && durationType === 'month' ? 'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'"
                            class="p-3.5 border rounded-xl font-medium text-center transition flex flex-col items-center justify-center">
                        <span class="text-sm font-bold">3 Bulan</span>
                        <span class="text-[11px] text-gray-500 mt-0.5" x-text="formatRupiah(monthlyPrice * 3)"></span>
                    </button>
                    <button type="button"
                            @click="setDuration(6, 'month')"
                            :class="durationValue === 6 && durationType === 'month' ? 'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'"
                            class="p-3.5 border rounded-xl font-medium text-center transition flex flex-col items-center justify-center">
                        <span class="text-sm font-bold">6 Bulan</span>
                        <span class="text-[11px] text-gray-500 mt-0.5" x-text="formatRupiah(monthlyPrice * 6)"></span>
                    </button>
                    <button type="button"
                            @click="setDuration(1, 'year')"
                            :class="durationValue === 1 && durationType === 'year' ? 'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'"
                            class="p-3.5 border rounded-xl font-medium text-center transition flex flex-col items-center justify-center">
                        <span class="text-sm font-bold">1 Tahun</span>
                        <span class="text-[11px] text-gray-500 mt-0.5" x-text="formatRupiah(yearlyPrice || (monthlyPrice * 12))"></span>
                    </button>
                </div>

                {{-- Kustomisasi Durasi --}}
                <div class="bg-gray-50/70 border border-gray-200/80 rounded-xl p-3.5 flex items-center justify-between gap-3 flex-wrap">
                    <span class="text-xs text-gray-600 font-medium">Atau tentukan durasi khusus:</span>
                    <div class="flex items-center gap-2">
                        <input type="number" x-model.number="durationValue" min="1" max="60"
                               @input="sanitizeDuration()"
                               class="w-20 text-center border-gray-300 rounded-lg text-sm p-1.5 focus:ring-orange-500 focus:border-orange-500 bg-white">
                        <select x-model="durationType" @change="onDurationTypeChange()"
                                class="border-gray-300 rounded-lg text-sm p-1.5 focus:ring-orange-500 focus:border-orange-500 bg-white">
                            <option value="month">Bulan</option>
                            <option value="year">Tahun</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 3. SKEMA TERMIN PEMBAYARAN --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3 flex-wrap mb-4">
                    <div>
                        <h2 class="font-semibold text-gray-900">3. Skema Termin Pembayaran</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Kesepakatan awal: <strong class="text-gray-700">{{ $defaultInstallmentCount }}x Termin</strong>. Anda dapat menyesuaikan jumlah termin (1 s/d maksimal 12x).
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="fas fa-calendar-alt text-[10px]"></i>
                        <span x-text="installmentCount + 'x Pembayaran'"></span>
                    </span>
                </div>

                {{-- Pilihan Jumlah Termin --}}
                <div class="mb-5">
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Pilih Jumlah Termin</label>
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                        <template x-for="count in availableInstallmentOptions" :key="count">
                            <button type="button"
                                    @click="installmentCount = count"
                                    :class="installmentCount === count ? 'border-orange-500 bg-orange-500 text-white shadow-xs font-bold' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-300 font-medium'"
                                    class="py-2.5 px-3 border rounded-xl text-xs text-center transition">
                                <span x-text="count === 1 ? '1x (Lunas)' : count + 'x Termin'"></span>
                            </button>
                        </template>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">
                        * Maksimal jumlah termin dibatasi hingga <strong x-text="maxAllowedInstallments"></strong>x menyesuaikan lama durasi sewa (<span x-text="totalMonths"></span> bulan).
                    </p>
                </div>

                {{-- Tabel Rincian Jadwal Termin Real-time --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Estimasi Jadwal &amp; Nominal Tiap Termin</label>
                    <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-xs">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50/80 border-b border-gray-200 text-gray-500">
                                <tr>
                                    <th class="py-2.5 px-3 font-semibold">Termin</th>
                                    <th class="py-2.5 px-3 font-semibold">Estimasi Jatuh Tempo</th>
                                    <th class="py-2.5 px-3 font-semibold text-right">Nominal Tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <template x-for="(inst, i) in installmentSchedule" :key="i">
                                    <tr :class="i === 0 ? 'bg-orange-50/40 font-medium' : 'hover:bg-gray-50/50'">
                                        <td class="py-2.5 px-3 flex items-center gap-2">
                                            <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold"
                                                  :class="i === 0 ? 'bg-orange-500 text-white' : 'bg-gray-100 text-gray-700'"
                                                  x-text="i + 1"></span>
                                            <div>
                                                <span class="font-semibold text-gray-800" x-text="'Termin ' + (i + 1)"></span>
                                                <template x-if="i === 0">
                                                    <span class="ml-1 text-[10px] text-orange-600 font-semibold bg-orange-100/70 px-1.5 py-0.5 rounded">Bayar Sekarang</span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-gray-600" x-text="inst.due_date_formatted"></td>
                                        <td class="py-2.5 px-3 text-right font-bold"
                                            :class="i === 0 ? 'text-orange-600' : 'text-gray-800'"
                                            x-text="formatRupiah(inst.amount)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">
                        Termin pertama mengaktifkan seluruh masa sewa perpanjangan. Sisa termin dapat dibayarkan bertahap sesuai jadwal di portal kontrak.
                    </p>
                </div>
            </div>

            {{-- 4. TANGGAL MULAI PERPANJANGAN --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
                <label class="block text-sm font-semibold text-gray-900 mb-1">
                    4. Tanggal Mulai Perpanjangan <span class="text-red-500">*</span>
                </label>
                <p class="text-xs text-gray-500 mb-3">
                    Masa sewa baru harus dimulai setelah kontrak saat ini berakhir.
                    Tanggal paling awal: <strong class="text-gray-800" x-text="formatDate(minimumRenewalDate)"></strong>.
                </p>
                <input type="date" x-model="startDate"
                       :min="minimumRenewalDate"
                       @change="validateStartDate()"
                       class="w-full sm:w-72 border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500 p-2.5 text-sm">
                <p x-show="startDateError" x-text="startDateError" class="mt-1.5 text-xs text-red-500"></p>
            </div>

        </div>

        {{-- KOLOM KANAN: Sidebar Ringkasan & Checkout (Sticky) --}}
        <aside class="lg:sticky lg:top-6">
            <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
                <h3 class="font-bold text-gray-900 text-base mb-3.5 pb-2.5 border-b border-gray-100 flex items-center justify-between">
                    <span>Ringkasan Perpanjangan</span>
                    <span class="text-[11px] text-gray-400 font-normal">Private Office</span>
                </h3>

                <div class="space-y-2.5 text-xs sm:text-sm">
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-gray-500">Unit Ruangan</span>
                        <div class="text-right flex items-center gap-1.5">
                            <span class="font-bold text-gray-900" x-text="'Unit ' + selectedRoom.room_number"></span>
                            <span x-show="selectedRoomId !== currentRoomId" class="text-[10px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.2 rounded">Pindah</span>
                        </div>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Durasi Sewa</span>
                        <span class="font-medium text-gray-800 text-right" x-text="durationText"></span>
                    </div>
                    <div class="flex justify-between gap-3" x-show="startDate">
                        <span class="text-gray-500">Mulai Sewa</span>
                        <span class="font-medium text-gray-800 text-right" x-text="formatDate(startDate)"></span>
                    </div>
                    <div class="flex justify-between gap-3" x-show="startDate">
                        <span class="text-gray-500">Berakhir Sewa</span>
                        <span class="font-medium text-gray-800 text-right" x-text="estimatedEndDate"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Skema Termin</span>
                        <span class="font-semibold text-blue-700 text-right" x-text="installmentCount + 'x Pembayaran'"></span>
                    </div>
                </div>

                {{-- Biaya & Deposit --}}
                <div class="mt-4 pt-4 border-t border-gray-100 space-y-2.5">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Nilai Sewa (Subtotal)</span>
                        <span class="font-medium text-gray-800" x-text="formatRupiah(subtotal)"></span>
                    </div>
                    <div class="flex justify-between text-sm items-center">
                        <div class="flex items-center gap-1 text-gray-500">
                            <span>Deposit</span>
                            <span class="text-[10px] text-emerald-600 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Bebas Deposit</span>
                        </div>
                        <span class="font-semibold text-emerald-700">Rp 0</span>
                    </div>

                    {{-- Input Voucher / Promo --}}
                    <div class="pt-2">
                        <template x-if="!appliedPromo">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs text-gray-500">Punya kupon / voucher?</span>
                                    <button type="button" @click="showPromoModal = true" class="text-xs font-semibold text-orange-600 hover:underline">Pilih Kupon</button>
                                </div>
                                <div class="flex gap-1.5">
                                    <input type="text" x-model="promoInput" placeholder="Kode promo"
                                           @keydown.enter.prevent="applyPromo()"
                                           class="flex-1 min-w-0 border-gray-300 rounded-lg text-xs px-2.5 py-2 uppercase placeholder:normal-case focus:ring-orange-500 focus:border-orange-500">
                                    <button type="button" @click="applyPromo()" :disabled="promoLoading"
                                            class="px-3 py-2 text-xs font-semibold rounded-lg bg-gray-800 text-white hover:bg-gray-900 disabled:opacity-50 whitespace-nowrap">
                                        <span x-show="!promoLoading">Gunakan</span>
                                        <span x-show="promoLoading">...</span>
                                    </button>
                                </div>
                                <p x-show="promoError" x-text="promoError" class="mt-1 text-[11px] text-red-500"></p>
                            </div>
                        </template>

                        {{-- Promo Terpasang --}}
                        <template x-if="appliedPromo">
                            <div class="flex justify-between items-center text-xs bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-2">
                                <span class="text-emerald-800 font-semibold truncate">Promo: <span x-text="appliedPromo.code"></span></span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="text-emerald-700 font-bold" x-text="'- ' + formatRupiah(discountAmount)"></span>
                                    <button type="button" @click="removePromo()" class="text-gray-400 hover:text-red-500 text-sm font-bold leading-none">&times;</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Total Kontrak Keseluruhan --}}
                    <div class="flex justify-between text-xs text-gray-600 pt-1">
                        <span>Total Nilai Kontrak</span>
                        <span class="font-bold text-gray-900" x-text="formatRupiah(grandTotal)"></span>
                    </div>
                </div>

                {{-- Highlight: Tagihan Pertama (Termin 1) --}}
                <div class="mt-4 pt-4 border-t-2 border-dashed border-gray-200 bg-orange-50/50 -mx-5 -mb-5 p-5 rounded-b-2xl">
                    <div class="flex items-baseline justify-between mb-1">
                        <div>
                            <span class="text-xs text-gray-600 block">Tagihan Pembayaran Pertama</span>
                            <span class="text-[11px] text-orange-700 font-bold uppercase tracking-wider">Termin 1 dari <span x-text="installmentCount"></span></span>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl font-black text-orange-600 leading-tight block" x-text="formatRupiah(firstInstallmentAmount)"></span>
                        </div>
                    </div>
                    <p class="text-[10px] text-gray-500 mt-1">
                        Termin 1 wajib dibayar untuk mengonfirmasi perpanjangan unit. Sisa <span x-text="installmentCount - 1"></span> termin dibayar berkala nanti.
                    </p>

                    <div x-show="submitError" class="mt-3 bg-red-50 text-red-600 p-2.5 rounded-lg text-xs" x-text="submitError"></div>

                    <div x-show="isSubmitting" class="mt-3 flex items-center justify-center gap-2 text-orange-600 text-xs font-semibold py-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <span>Menghubungkan ke Gateway...</span>
                    </div>

                    <button type="submit"
                            :disabled="isSubmitting || firstInstallmentAmount <= 0 || !startDate"
                            class="w-full mt-3.5 px-5 py-3 bg-orange-500 text-white text-sm font-bold rounded-xl hover:bg-orange-600 shadow-md hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Bayar Termin 1 (<span x-text="formatRupiah(firstInstallmentAmount)"></span>)</span>
                    </button>

                    <a href="{{ route('customer.contracts.index', ['service' => 'po']) }}"
                       class="block text-center mt-3 text-xs text-gray-500 hover:text-gray-800 transition">
                        Batal dan kembali
                    </a>
                </div>

            </div>
        </aside>

    </form>

    {{-- Modal Pilihan Voucher & Promo --}}
    <style>[x-cloak]{display:none!important}</style>
    <div x-show="showPromoModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-xs" @click="showPromoModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-5 z-10 max-h-[85vh] flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h4 class="font-bold text-gray-800 text-sm">Voucher &amp; Promo Saya</h4>
                <button type="button" @click="showPromoModal = false" class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
            </div>
            <div class="overflow-y-auto py-3 space-y-2.5 flex-1 min-h-0">
                <template x-for="p in userVouchers" :key="p.id">
                    <div class="p-3 border border-gray-200 rounded-xl hover:border-orange-500 transition cursor-pointer flex items-center justify-between"
                         @click="promoInput = p.code; applyPromo(); showPromoModal = false;">
                        <div>
                            <span class="font-bold text-gray-800 font-mono text-xs block" x-text="p.code"></span>
                            <span class="text-[11px] text-gray-500" x-text="p.name || 'Voucher Eksklusif'"></span>
                        </div>
                        <button type="button" class="px-2.5 py-1 text-xs bg-orange-50 text-orange-600 font-semibold rounded-lg border border-orange-200">Gunakan</button>
                    </div>
                </template>
                <template x-if="userVouchers.length === 0">
                    <p class="text-xs text-center text-gray-400 py-6">Tidak ada voucher yang tersedia saat ini.</p>
                </template>
            </div>
        </div>
    </div>

</div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('poRenewForm', () => ({
        branchRooms: @json($branchRooms ?? []),
        currentRoomId: @js($room->id),
        selectedRoomId: @js($room->id),
        stayInCurrentRoom: true,

        monthlyPrice: @js($monthlyPrice),
        yearlyPrice: @js($yearlyPrice),
        defaultInstallmentCount: @js($defaultInstallmentCount),
        minimumRenewalDate: @js($minimumRenewalDate),

        durationValue: 1,
        durationType: 'year', // default perpanjangan 1 tahun

        installmentCount: @js($defaultInstallmentCount),

        startDate: @js($minimumRenewalDate),
        startDateError: '',

        promoInput: '',
        appliedPromo: null,
        discountAmount: 0,
        promoLoading: false,
        promoError: '',

        showPromoModal: false,
        userVouchers: @json($userVouchers ?? []),

        isSubmitting: false,
        submitError: '',

        init() {
            if (!this.startDate) {
                this.startDate = this.minimumRenewalDate;
            }
            this.adjustInstallmentCount();
        },

        selectRoom(roomId) {
            this.selectedRoomId = roomId;
            const target = this.branchRooms.find(r => r.id === roomId);
            if (target) {
                this.monthlyPrice = target.monthly_price;
                this.yearlyPrice = target.yearly_price;
                this.adjustInstallmentCount();
                this.resetPromo();
            }
        },

        toggleStayInCurrentRoom(stay) {
            this.stayInCurrentRoom = stay;
            if (stay) {
                this.selectRoom(this.currentRoomId);
            } else {
                const other = this.branchRooms.find(r => r.id !== this.currentRoomId);
                if (other) {
                    this.selectRoom(other.id);
                }
            }
        },

        get currentRoom() {
            return this.branchRooms.find(r => r.id === this.currentRoomId) || {
                id: this.currentRoomId,
                room_number: '{{ $room->room_number }}',
                floor: '{{ $room->floor }}',
                size_m2: '{{ $room->size_m2 }}',
                capacity: '{{ $room->capacity }}',
                monthly_price: @js($monthlyPrice),
                yearly_price: @js($yearlyPrice)
            };
        },

        get selectedRoom() {
            return this.branchRooms.find(r => r.id === this.selectedRoomId) || this.currentRoom;
        },

        setDuration(val, type) {
            this.durationValue = val;
            this.durationType = type;
            this.adjustInstallmentCount();
            this.resetPromo();
        },

        onDurationTypeChange() {
            this.adjustInstallmentCount();
            this.resetPromo();
        },

        sanitizeDuration() {
            if (!this.durationValue || this.durationValue < 1) this.durationValue = 1;
            if (this.durationValue > 60) this.durationValue = 60;
            this.adjustInstallmentCount();
            this.resetPromo();
        },

        get totalMonths() {
            return this.durationType === 'year' ? (this.durationValue * 12) : this.durationValue;
        },

        get maxAllowedInstallments() {
            return Math.min(12, Math.max(1, this.totalMonths));
        },

        get availableInstallmentOptions() {
            const max = this.maxAllowedInstallments;
            const standardOptions = [1, 2, 3, 4, 6, 12];
            return standardOptions.filter(opt => opt <= max);
        },

        adjustInstallmentCount() {
            if (this.installmentCount > this.maxAllowedInstallments) {
                this.installmentCount = this.maxAllowedInstallments;
            }
        },

        get subtotal() {
            if (this.durationType === 'year' && this.yearlyPrice > 0) {
                return this.yearlyPrice * this.durationValue;
            }
            return this.monthlyPrice * this.totalMonths;
        },

        get grandTotal() {
            return Math.max(0, this.subtotal - this.discountAmount);
        },

        get installmentSchedule() {
            const count = Math.max(1, this.installmentCount);
            const total = this.grandTotal;
            const base = Math.floor(total / count);
            const remainder = total % count;
            const start = this.startDate ? new Date(this.startDate) : new Date(this.minimumRenewalDate);
            const totalMonths = this.totalMonths;
            const stepMonths = (count > 1 && totalMonths >= count) ? Math.floor(totalMonths / count) : 1;

            const schedule = [];
            for (let i = 0; i < count; i++) {
                const amount = base + (i === count - 1 ? remainder : 0);
                const dueDate = new Date(start.getTime());
                dueDate.setMonth(dueDate.getMonth() + (i * stepMonths));

                schedule.push({
                    position: i + 1,
                    amount: amount,
                    due_date: dueDate.toISOString().split('T')[0],
                    due_date_formatted: dueDate.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                });
            }
            return schedule;
        },

        get firstInstallmentAmount() {
            return this.installmentSchedule.length > 0 ? this.installmentSchedule[0].amount : this.grandTotal;
        },

        get durationText() {
            return this.durationValue + ' ' + (this.durationType === 'year' ? 'Tahun' : 'Bulan');
        },

        get estimatedEndDate() {
            if (!this.startDate) return '-';
            const d = new Date(this.startDate);
            d.setMonth(d.getMonth() + this.totalMonths);
            d.setDate(d.getDate() - 1);
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        },

        validateStartDate() {
            if (this.startDate < this.minimumRenewalDate) {
                this.startDateError = 'Tanggal mulai minimal harus ' + this.formatDate(this.minimumRenewalDate);
                return false;
            }
            this.startDateError = '';
            return true;
        },

        resetPromo() {
            this.appliedPromo = null;
            this.discountAmount = 0;
            this.promoError = '';
        },

        async applyPromo() {
            if (!this.promoInput.trim()) return;
            this.promoLoading = true;
            this.promoError = '';

            try {
                const res = await fetch('{{ route("promo.check") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        code: this.promoInput.trim(),
                        amount: this.subtotal,
                        service_type: 'Private Office',
                        location_id: @js((int) ($room->location_id ?? 0))
                    })
                });
                const data = await res.json();
                if (data.valid) {
                    this.appliedPromo = { code: this.promoInput.trim() };
                    this.discountAmount = data.discount_amount || 0;
                    this.promoError = '';
                } else {
                    this.promoError = data.message || 'Kode promo tidak valid.';
                    this.appliedPromo = null;
                    this.discountAmount = 0;
                }
            } catch (err) {
                this.promoError = 'Gagal memvalidasi kode promo.';
            } finally {
                this.promoLoading = false;
            }
        },

        removePromo() {
            this.resetPromo();
            this.promoInput = '';
        },

        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num || 0);
        },

        formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        },

        async submitForm() {
            if (!this.validateStartDate()) return;
            if (this.isSubmitting) return;

            this.isSubmitting = true;
            this.submitError = '';

            try {
                const res = await fetch('{{ route("customer.contracts.po_renew.process", $contract->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        room_id: this.selectedRoomId,
                        duration: this.durationValue,
                        duration_type: this.durationType,
                        installment_count: this.installmentCount,
                        start_date: this.startDate,
                        promo_code: this.appliedPromo ? this.appliedPromo.code : null,
                    })
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Gagal memproses perpanjangan.');
                }

                if (data.snap_token) {
                    window.snap.pay(data.snap_token, {
                        onSuccess: (result) => {
                            window.location.href = data.redirect_url || '{{ route("customer.contracts.index", ["service" => "po"]) }}';
                        },
                        onPending: (result) => {
                            window.location.href = data.redirect_url || '{{ route("customer.contracts.index", ["service" => "po"]) }}';
                        },
                        onError: (result) => {
                            this.submitError = 'Pembayaran gagal. Silakan ulangi kembali.';
                            this.isSubmitting = false;
                        },
                        onClose: () => {
                            window.location.href = data.redirect_url || '{{ route("customer.contracts.index", ["service" => "po"]) }}';
                        }
                    });
                } else {
                    window.location.href = data.redirect_url || '{{ route("customer.contracts.index", ["service" => "po"]) }}';
                }

            } catch (err) {
                this.submitError = err.message || 'Terjadi kesalahan saat memproses perpanjangan.';
                this.isSubmitting = false;
            }
        }
    }));
});
</script>
@endsection
