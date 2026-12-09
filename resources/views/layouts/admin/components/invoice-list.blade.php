{{-- resources/views/layouts/admin/components/invoice-list.blade.php --}}

{{-- Header dengan tombol input manual --}}
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <h5 class="text-lg font-bold text-gray-800">Daftar Invoice</h5>
    <button @click="openManualModal" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm" style="background-color: #16a34a; color: #ffffff;">
        <i class="fas fa-hand-pointer"></i> Input Invoice Manual
    </button>
</div>

{{-- Filter Section --}}
<div class="mb-6 bg-white p-4 sm:p-5 rounded-xl border border-gray-200 shadow-sm" style="border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 1px 3px 0 rgba(0,0,0,0.06); background-color: #ffffff;">
    <form method="GET" action="{{ route('admin.invoices.index') }}" class="space-y-3.5">
        {{-- Row 1: Dropdown Filters --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ !empty($canBypassLocation) ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-3">
            {{-- Status Pembayaran --}}
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    <i class="fas fa-info-circle text-blue-500 mr-1"></i> Status Pembayaran
                </label>
                <div class="relative">
                    <select name="status" class="w-full text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 pr-8 appearance-none text-gray-700">
                        <option value="">Semua Status</option>
                        <option value="pending"    {{ request('status') == 'pending'    ? 'selected' : '' }}>Pending</option>
                        <option value="settlement" {{ request('status') == 'settlement' ? 'selected' : '' }}>Settlement</option>
                        <option value="expired"    {{ request('status') == 'expired'    ? 'selected' : '' }}>Expired</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </div>
                </div>
            </div>

            {{-- Sumber Transaksi --}}
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    <i class="fas fa-layer-group text-blue-500 mr-1"></i> Sumber Transaksi
                </label>
                <div class="relative">
                    <select name="source" class="w-full text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 pr-8 appearance-none text-gray-700">
                        <option value="">Semua Sumber</option>
                        <option value="manual" {{ request('source') == 'manual' ? 'selected' : '' }}>Manual (Admin)</option>
                        <option value="online" {{ request('source') == 'online' ? 'selected' : '' }}>Online (Website)</option>
                        <option value="bonus"  {{ request('source') == 'bonus'  ? 'selected' : '' }}>Klaim Bonus (Meeting)</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </div>
                </div>
            </div>

            {{-- Tipe Layanan / Ruangan --}}
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    <i class="fas fa-door-open text-blue-500 mr-1"></i> Tipe Layanan
                </label>
                <div class="relative">
                    <select name="room_type" class="w-full text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 pr-8 appearance-none text-gray-700">
                        <option value="">Semua Layanan</option>
                        @if(!empty($roomTypes))
                            @foreach($roomTypes as $type)
                                <option value="{{ $type }}" {{ request('room_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        @endif
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </div>
                </div>
            </div>

            {{-- Cabang / Lokasi (khusus bypass superadmin & finance) --}}
            @if(!empty($canBypassLocation))
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    <i class="fas fa-map-marker-alt text-blue-500 mr-1"></i> Cabang / Lokasi
                </label>
                <div class="relative">
                    <select name="location_id" class="w-full text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 pr-8 appearance-none text-gray-700">
                        <option value="">Semua Cabang</option>
                        @if(!empty($locations))
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        @endif
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Row 2: Periode Tanggal --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    <i class="far fa-calendar-alt text-blue-500 mr-1"></i> Dari Tanggal
                </label>
                <input type="date" name="date_from"
                       class="w-full text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 text-gray-700"
                       value="{{ request('date_from') }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    <i class="far fa-calendar-check text-blue-500 mr-1"></i> Sampai Tanggal
                </label>
                <input type="date" name="date_to"
                       class="w-full text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 text-gray-700"
                       value="{{ request('date_to') }}">
            </div>
        </div>

        {{-- Row 3: Pencarian yang SEJAJAR dengan Button Filter & Reset (Desktop & Tablet) --}}
        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">
                <i class="fas fa-search text-blue-500 mr-1"></i> Pencarian
            </label>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                {{-- Field Search --}}
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                        <i class="fas fa-search text-xs"></i>
                    </span>
                    <input type="text" name="search"
                           class="w-full pl-9 pr-3 py-2 text-sm bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-gray-700 placeholder-gray-400"
                           value="{{ request('search') }}"
                           placeholder="Cari no invoice, nama, telp/WA, PT, NIK, NPWP...">
                </div>

                {{-- Button Filter & Reset (Kecil, Sejajar, Tidak Terlalu Lebar) --}}
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                            class="inline-flex justify-center items-center gap-1.5 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm whitespace-nowrap">
                        <i class="fas fa-filter text-xs"></i> Filter
                    </button>
                    <a href="{{ route('admin.invoices.index') }}"
                       class="inline-flex justify-center items-center gap-1.5 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors whitespace-nowrap"
                       title="Reset Filter">
                        <i class="fas fa-sync text-xs"></i> Reset
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- Stats Cards (Kembali ke Warna Asli) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    {{-- Total Invoice --}}
    <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-5 text-white shadow-md relative overflow-hidden group">
        <div class="relative z-10">
            <h3 class="text-3xl font-bold mb-1">{{ $stats['total'] ?? 0 }}</h3>
            <p class="text-blue-100 text-sm font-medium">Total Invoice</p>
        </div>
        <div class="absolute -right-2 -top-2 text-blue-400 opacity-50 group-hover:scale-110 group-hover:opacity-70 transition-all duration-300">
            <i class="fas fa-file-invoice text-7xl"></i>
        </div>
    </div>

    {{-- Pending --}}
    <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl p-5 text-white shadow-md relative overflow-hidden group">
        <div class="relative z-10">
            <h3 class="text-3xl font-bold mb-1">{{ $stats['pending'] ?? 0 }}</h3>
            <p class="text-amber-100 text-sm font-medium">Pending</p>
        </div>
        <div class="absolute -right-2 -top-2 text-amber-400 opacity-50 group-hover:scale-110 group-hover:opacity-70 transition-all duration-300">
            <i class="fas fa-clock text-7xl"></i>
        </div>
    </div>

    {{-- Settlement --}}
    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-5 text-white shadow-md relative overflow-hidden group">
        <div class="relative z-10">
            <h3 class="text-3xl font-bold mb-1">{{ $stats['settlement'] ?? 0 }}</h3>
            <p class="text-green-100 text-sm font-medium">Settlement</p>
        </div>
        <div class="absolute -right-2 -top-2 text-green-400 opacity-50 group-hover:scale-110 group-hover:opacity-70 transition-all duration-300">
            <i class="fas fa-check-circle text-7xl"></i>
        </div>
    </div>

    {{-- Expired (Red, bukan Rose) --}}
    <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-5 text-white shadow-md relative overflow-hidden group">
        <div class="relative z-10">
            <h3 class="text-3xl font-bold mb-1">{{ $stats['expired'] ?? 0 }}</h3>
            <p class="text-red-100 text-sm font-medium">Expired</p>
        </div>
        <div class="absolute -right-2 -top-2 text-red-400 opacity-50 group-hover:scale-110 group-hover:opacity-70 transition-all duration-300">
            <i class="fas fa-times-circle text-7xl"></i>
        </div>
    </div>
</div>

{{-- Table Invoice dengan Stroke & Shadow Modern --}}
<div class="overflow-hidden bg-white border border-slate-200 rounded-2xl shadow-md shadow-slate-200/50 mb-6" style="border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.07), 0 2px 4px -2px rgba(0,0,0,0.05); background-color: #ffffff;">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600" style="min-width: 950px; width: 100%;">
            <thead class="text-xs text-slate-700 uppercase bg-slate-50/90 border-b border-slate-200" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold w-12 text-center" style="width: 48px; text-align: center;">No</th>
                    <th scope="col" class="px-4 py-3.5 font-bold whitespace-nowrap" style="white-space: nowrap;">Nomor Invoice</th>
                    <th scope="col" class="px-4 py-3.5 font-bold whitespace-nowrap" style="white-space: nowrap;">Order ID</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Pembeli</th>
                    <th scope="col" class="px-4 py-3.5 font-bold text-right whitespace-nowrap" style="white-space: nowrap; text-align: right;">Total</th>
                    <th scope="col" class="px-4 py-3.5 font-bold text-center whitespace-nowrap" style="white-space: nowrap; text-align: center;">Status</th>
                    <th scope="col" class="px-4 py-3.5 font-bold text-center whitespace-nowrap" style="white-space: nowrap; text-align: center;">Tanggal</th>
                    <th scope="col" class="px-4 py-3.5 font-bold text-center whitespace-nowrap min-w-[130px]" style="white-space: nowrap; text-align: center; min-width: 130px;">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($invoices as $index => $invoice)
                <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="px-4 py-3.5 text-slate-900 font-semibold text-center" style="text-align: center;">{{ $invoices->firstItem() + $index }}</td>
                    <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $invoice->invoice_number }}</td>
                    <td class="px-4 py-3.5 text-xs text-slate-500">
                        <div class="font-medium text-slate-700">{{ $invoice->transaction->order_id ?? '-' }}</div>
                        @if($invoice->isManual())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 shadow-xs mt-1">
                                <i class="fas fa-hand-pointer mr-1 text-[9px]"></i> Manual
                            </span>
                        @elseif($invoice->isBonus())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 shadow-xs mt-1">
                                <i class="fas fa-gift mr-1 text-[9px]"></i> Bonus
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shadow-xs mt-1">
                                <i class="fas fa-globe mr-1 text-[9px]"></i> Online
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="text-slate-900 font-semibold">{{ $invoice->transaction->nama_lengkap ?? '-' }}</div>
                        @if($invoice->transaction?->company_name)
                            <div class="text-xs text-slate-500 mt-0.5 font-normal">{{ $invoice->transaction->company_name }}</div>
                        @endif
                        @if($invoice->transaction?->room_type)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 shadow-xs mt-1">
                                {{ $invoice->transaction->room_type }}
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right text-slate-900 font-bold whitespace-nowrap" style="white-space: nowrap; text-align: right;">
                        Rp {{ number_format($invoice->transaction->gross_amount ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3.5 text-center whitespace-nowrap" style="text-align: center;">
                        @if($invoice->status === 'settlement')
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200 shadow-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-600 mr-1.5"></span> Settlement
                            </span>
                        @elseif($invoice->status === 'pending')
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 shadow-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-600 mr-1.5"></span> Pending
                            </span>
                            @include('layouts.admin.components.invoice-expiry-badge', ['invoiceModel' => $invoice])
                        @elseif($invoice->status === 'expired')
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200 shadow-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-600 mr-1.5"></span> Expired
                            </span>
                        @else
                            {!! $invoice->status_badge !!}
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap font-medium text-center" style="white-space: nowrap; text-align: center;">{{ $invoice->created_at->format('d/m/Y') }}</td>
                    <td class="px-4 py-3.5 text-center whitespace-nowrap" style="text-align: center; white-space: nowrap;">
                        <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: nowrap; white-space: nowrap;">
                            <button @click="openDetailModal({{ $invoice->id }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50/80 border border-blue-200 hover:bg-blue-100 rounded-lg shadow-sm transition-all whitespace-nowrap" title="Lihat">
                                <i class="fas fa-eye text-[11px]"></i> Lihat
                            </button>
                            <a href="{{ route('admin.invoices.pdf', $invoice) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50/80 border border-rose-200 hover:bg-rose-100 rounded-lg shadow-sm transition-all whitespace-nowrap" title="PDF">
                                <i class="fas fa-file-pdf text-[11px]"></i> PDF
                            </a>
                            <a href="{{ route('admin.invoices.whatsapp', $invoice) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50/80 border border-emerald-200 hover:bg-emerald-100 rounded-lg shadow-sm transition-all whitespace-nowrap" title="WhatsApp">
                                <i class="fab fa-whatsapp text-[11px]"></i> WA
                            </a>
                            @if($invoice->transaction?->room_type === 'Virtual Office' && $invoice->transaction?->status === 'settlement')
                            <button @click="openContractModal({
                                transaction_id: {{ $invoice->transaction->id }},
                                contract_id: {{ $invoice->transaction->contract?->id ?? 'null' }},
                                contract_date: '{{ $invoice->transaction->contract_date ?? date('Y-m-d') }}',
                                company_name: {{ json_encode($invoice->transaction->company_name ?? '') }},
                                entity_type: {{ json_encode($invoice->transaction->entity_type ?? '') }},
                                nama_lengkap: {{ json_encode($invoice->transaction->nama_lengkap ?? '') }},
                                nik: {{ json_encode($invoice->transaction->nik ?? '') }},
                                identity_type: {{ json_encode($invoice->transaction->identity_type ?? 'ktp') }},
                                npwp: {{ json_encode($invoice->transaction->npwp ?? '') }},
                                business_field: {{ json_encode($invoice->transaction->business_field ?? '') }},
                                is_renewal: {{ $invoice->transaction->contract?->is_renewal ? 'true' : 'false' }},
                                deposit: {{ (int) ($invoice->transaction->deposit ?? 0) }}
                            })" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-purple-700 bg-purple-50/80 border border-purple-200 hover:bg-purple-100 rounded-lg shadow-sm transition-all whitespace-nowrap" title="Buat Kontrak">
                                <i class="fas fa-file-signature text-[11px]"></i> Kontrak
                            </button>
                            @elseif($invoice->transaction?->room_type === 'Private Office' && in_array($invoice->transaction?->paket, ['monthly', 'yearly'], true) && $invoice->transaction?->status === 'settlement')
                            <a href="{{ route('admin.contracts.index', ['service' => 'po', 'tab' => 'po', 'po_search' => $invoice->invoice_number]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-purple-700 bg-purple-50/80 border border-purple-200 hover:bg-purple-100 rounded-lg shadow-sm transition-all whitespace-nowrap" title="Kelola Kontrak Private Office">
                                <i class="fas fa-file-signature text-[11px]"></i> Kontrak PO
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-4 py-14 text-center text-slate-400">
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center mb-3 text-slate-400 shadow-sm">
                                <i class="fas fa-file-invoice text-2xl"></i>
                            </div>
                            <p class="text-sm font-semibold text-slate-600">Tidak ada data invoice</p>
                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau reset filter</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Pagination --}}
<div class="mt-4">
    {{ $invoices->appends(request()->query())->links() }}
</div>
