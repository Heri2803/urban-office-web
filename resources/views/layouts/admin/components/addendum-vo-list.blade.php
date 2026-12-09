{{-- resources/views/layouts/admin/components/addendum-vo-list.blade.php --}}
<div class="space-y-6">
    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <p class="text-xs text-gray-400 font-medium uppercase tracking-wide">Total</p>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-green-100 shadow-sm p-4">
            <p class="text-xs text-green-500 font-medium uppercase tracking-wide">Aktif</p>
            <p class="text-2xl font-bold text-green-700 mt-1">{{ $stats['active'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-yellow-100 shadow-sm p-4">
            <p class="text-xs text-yellow-500 font-medium uppercase tracking-wide">Draft</p>
            <p class="text-2xl font-bold text-yellow-700 mt-1">{{ $stats['draft'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-red-100 shadow-sm p-4">
            <p class="text-xs text-red-400 font-medium uppercase tracking-wide">Terminated</p>
            <p class="text-2xl font-bold text-red-700 mt-1">{{ $stats['terminated'] }}</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <form method="GET" action="{{ route('admin.addendums.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="service" value="vo">
            <input type="hidden" name="tab" value="vo">
            <div class="flex-1">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nomor addendum, nama, order ID..."
                       class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-orange-300 focus:border-orange-400 outline-none">
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-orange-300 focus:border-orange-400 outline-none bg-white">
                    <option value="">Semua Status</option>
                    <option value="draft"      {{ request('status') === 'draft'      ? 'selected' : '' }}>Draft</option>
                    <option value="active"     {{ request('status') === 'active'     ? 'selected' : '' }}>Active</option>
                    <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
                </select>
            </div>
            <button type="submit"
                    class="px-4 py-2 bg-orange-500 text-white text-sm font-medium rounded-lg hover:bg-orange-600 transition">
                Cari
            </button>
            @if(request()->anyFilled(['search','status']))
            <a href="{{ route('admin.addendums.index', ['service' => 'vo', 'tab' => 'vo']) }}"
               class="px-4 py-2 bg-gray-100 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-200 transition text-center">
                Reset
            </a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-800">Daftar Addendum Virtual Office</h2>
            <span class="text-xs text-gray-400">{{ $addendums->total() }} data ditemukan</span>
        </div>

        @if($addendums->isEmpty())
        <div class="text-center py-16">
            <svg class="w-16 h-16 text-gray-200 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-gray-400 text-sm">Belum ada data addendum.</p>
        </div>
        @else
        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left">Nomor Addendum</th>
                        <th class="px-4 py-3 text-left">Customer</th>
                        <th class="px-4 py-3 text-left">Kontrak Induk</th>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Berlaku s/d</th>
                        <th class="px-4 py-3 text-right">Nilai</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">E-Materai</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($addendums as $addendum)
                    @php
                        $contract    = $addendum->contract;
                        $transaction = $contract?->transaction ?? $addendum->transaction;
                        $customer    = $transaction?->user ?? null;
                        $customerName = $transaction?->nama_lengkap ?? $customer?->name ?? '-';
                        $companyName  = $transaction?->company_name ?? '-';
                    @endphp
                    <tr class="hover:bg-gray-50 transition" data-addendum-id="{{ $addendum->id }}">
                        {{-- Urutan --}}
                        <td class="px-4 py-3 text-gray-400 font-mono text-xs">
                            {{ $addendum->roman_order }}
                        </td>

                        {{-- Nomor Addendum --}}
                        <td class="px-4 py-3">
                            @if($addendum->addendum_number)
                                <p class="font-medium text-gray-800 text-xs leading-tight">{{ $addendum->addendum_number }}</p>
                            @else
                                <span class="text-gray-400 italic text-xs">Belum digenerate</span>
                            @endif
                        </td>

                        {{-- Customer --}}
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-800">{{ $customerName }}</p>
                            @if($companyName !== '-')
                                <p class="text-xs text-gray-400">{{ $companyName }}</p>
                            @endif
                            @if($transaction?->order_id)
                                <p class="text-xs text-gray-400 font-mono">{{ $transaction->order_id }}</p>
                            @endif
                            <div class="mt-1">
                                @if($addendum->isSigned())
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-full"
                                          title="Ditandatangani customer pada {{ $addendum->signed_at?->format('d/m/Y H:i') }}">
                                        <svg class="w-2.5 h-2.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        Customer TTD
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-full"
                                          title="Customer belum menandatangani draf addendum">
                                        <svg class="w-2.5 h-2.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Belum TTD
                                    </span>
                                @endif
                            </div>
                        </td>

                        {{-- Kontrak Induk --}}
                        <td class="px-4 py-3">
                            @if($contract)
                                <p class="text-xs font-medium text-gray-700">{{ $contract->contract_number ?? 'Kontrak #' . $contract->id }}</p>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                    {{ $contract->status === 'active'     ? 'bg-green-100 text-green-700'  : '' }}
                                    {{ $contract->status === 'expired'    ? 'bg-orange-100 text-orange-700' : '' }}
                                    {{ $contract->status === 'renewed'    ? 'bg-blue-100 text-blue-700'    : '' }}
                                    {{ $contract->status === 'terminated' ? 'bg-red-100 text-red-700'      : '' }}
                                ">
                                    {{ ucfirst($contract->status) }}
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">-</span>
                            @endif
                        </td>

                        {{-- Tanggal Addendum --}}
                        <td class="px-4 py-3 text-gray-600 text-xs whitespace-nowrap">
                            {{ $addendum->formatted_addendum_date }}
                        </td>

                        {{-- End Date --}}
                        <td class="px-4 py-3 text-gray-600 text-xs whitespace-nowrap">
                            {{ $addendum->formatted_end_date }}
                        </td>

                        {{-- Nilai --}}
                        <td class="px-4 py-3 text-right">
                            <span class="font-medium text-gray-800 text-xs whitespace-nowrap">
                                Rp {{ number_format($addendum->gross_amount ?? 0, 0, ',', '.') }}
                            </span>
                        </td>

                        {{-- Status Badge --}}
                        <td class="px-4 py-3 text-center">
                            {!! $addendum->status_badge !!}
                        </td>

                        {{-- E-Materai Badge --}}
                        <td class="px-4 py-3 text-center whitespace-nowrap text-xs">
                            @if($addendum->hasEmaterai())
                                <span class="inline-flex items-center gap-1 text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full text-[11px] font-medium"
                                      title="SN: {{ $addendum->ematerai_serial_number ?? 'Ada' }}">
                                    <svg class="w-3 h-3 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Terpasang
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full text-[11px] font-medium">
                                    <svg class="w-3 h-3 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Belum Ada
                                </span>
                            @endif
                        </td>

                        {{-- Aksi --}}
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-1.5">
                                {{-- Pasang / Kelola E-Materai --}}
                                <button type="button"
                                    @click="$dispatch('open-ematerai-modal', {
                                        contract_id: {{ $addendum->id }},
                                        contract_number: {{ json_encode($addendum->addendum_number ?? 'Addendum #' . $addendum->id) }},
                                        ematerai_url: {{ json_encode($addendum->ematerai_url) }},
                                        ematerai_serial_number: {{ json_encode($addendum->ematerai_serial_number) }},
                                        has_ematerai_pdf: {{ $addendum->hasEmateraiPdf() ? 'true' : 'false' }},
                                        upload_url: '{{ route('admin.addendums.upload-ematerai', $addendum) }}',
                                        remove_url: '{{ route('admin.addendums.remove-ematerai', $addendum) }}'
                                    })"
                                    class="p-1.5 {{ $addendum->hasEmaterai() ? 'text-emerald-500 hover:bg-emerald-50' : 'text-amber-500 hover:bg-amber-50' }} rounded-lg transition"
                                    title="{{ $addendum->hasEmaterai() ? 'Kelola E-Materai' : 'Pasang E-Materai' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </button>

                                {{-- Kirim WA Perpanjangan --}}
                                @if($addendum->wa_link !== '#')
                                <a href="{{ $addendum->wa_link }}" target="_blank"
                                   class="p-1.5 text-green-500 hover:bg-green-50 hover:text-green-600 rounded-lg transition" 
                                   title="Kirim Notifikasi WA">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12.031 0C5.385 0 0 5.388 0 12.036c0 2.124.553 4.195 1.604 6.015L.17 24l6.096-1.597C8.016 23.36 10.007 23.94 12.025 23.94h.006C18.667 23.94 24 18.549 24 11.905 24 8.683 22.753 5.65 20.475 3.375 18.201 1.099 15.192 0 12.031 0zm.006 21.942c-1.785 0-3.535-.48-5.066-1.388l-.364-.215-3.766.986.997-3.667-.236-.376C2.65 15.753 2.016 13.882 2.016 11.904c0-5.541 4.512-10.057 10.052-10.057 2.684 0 5.205 1.047 7.1 2.943 1.895 1.896 2.939 4.417 2.939 7.102 0 5.543-4.512 10.05-10.063 10.05H12.03zm5.518-7.551c-.302-.153-1.792-.888-2.069-.99-.276-.102-.477-.153-.679.153-.201.305-.78 1.002-.955 1.206-.176.204-.352.229-.654.076-.302-.153-1.28-.472-2.438-1.506-.902-.806-1.509-1.802-1.686-2.107-.176-.305-.019-.47.133-.622.136-.135.302-.354.453-.531.151-.178.201-.305.302-.508.101-.203.051-.382-.025-.535-.075-.153-.679-1.637-.93-2.243-.243-.591-.491-.512-.678-.521-.176-.008-.377-.008-.579-.008s-.528.076-.805.381c-.276.305-1.055 1.03-1.055 2.511 0 1.482 1.08 2.915 1.231 3.118.151.204 2.127 3.245 5.15 4.549.718.31 1.28.495 1.716.634.721.23 1.378.197 1.894.12.576-.086 1.792-.733 2.043-1.442.251-.709.251-1.317.176-1.442-.075-.127-.276-.204-.579-.356z" />
                                    </svg>
                                </a>
                                @endif

                                {{-- Download PDF --}}
                                @if($addendum->file_path || $addendum->status === 'active')
                                    <a href="{{ route('admin.addendums.download', $addendum->id) }}"
                                       target="_blank"
                                       class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition"
                                       title="{{ $addendum->isSigned() ? 'Download PDF Addendum (Sudah TTD)' : 'Download PDF Addendum (Tanpa TTD Customer)' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                    </a>
                                @endif

                                {{-- Terminate (hanya active) --}}
                                @if($addendum->status === 'active')
                                    <button @click="terminateAddendum({{ $addendum->id }})"
                                            class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition"
                                            title="Batalkan Addendum">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                @endif

                                {{-- Link ke kontrak induk --}}
                                @if($contract)
                                    <a href="{{ route('admin.contracts.index', ['search_active' => $contract->contract_number ?? '', 'service' => 'vo', 'tab' => 'vo']) }}"
                                       class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition"
                                       title="Lihat Kontrak Induk">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden divide-y divide-gray-100">
            @foreach($addendums as $addendum)
            @php
                $contract    = $addendum->contract;
                $transaction = $contract?->transaction ?? $addendum->transaction;
                $customer    = $transaction?->user ?? null;
                $customerName = $transaction?->nama_lengkap ?? $customer?->name ?? '-';
                $companyName  = $transaction?->company_name ?? '-';
            @endphp
            <div class="p-4 space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-gray-800 text-sm">{{ $customerName }}</p>
                        @if($companyName !== '-')
                            <p class="text-xs text-gray-400">{{ $companyName }}</p>
                        @endif
                    </div>
                    {!! $addendum->status_badge !!}
                </div>
                <p class="text-xs text-gray-500 font-mono">{{ $addendum->addendum_number ?? 'Draft Addendum #'.$addendum->id }}</p>
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <span>Berlaku s/d: <strong class="text-gray-700">{{ $addendum->formatted_end_date }}</strong></span>
                    <span>·</span>
                    <span class="font-medium text-gray-700">Rp {{ number_format($addendum->gross_amount ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    @if($addendum->wa_link !== '#')
                        <a href="{{ $addendum->wa_link }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-50 text-green-600 text-xs rounded-lg hover:bg-green-100 transition font-medium">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 0C5.385 0 0 5.388 0 12.036c0 2.124.553 4.195 1.604 6.015L.17 24l6.096-1.597C8.016 23.36 10.007 23.94 12.025 23.94h.006C18.667 23.94 24 18.549 24 11.905 24 8.683 22.753 5.65 20.475 3.375 18.201 1.099 15.192 0 12.031 0zm.006 21.942c-1.785 0-3.535-.48-5.066-1.388l-.364-.215-3.766.986.997-3.667-.236-.376C2.65 15.753 2.016 13.882 2.016 11.904c0-5.541 4.512-10.057 10.052-10.057 2.684 0 5.205 1.047 7.1 2.943 1.895 1.896 2.939 4.417 2.939 7.102 0 5.543-4.512 10.05-10.063 10.05H12.03zm5.518-7.551c-.302-.153-1.792-.888-2.069-.99-.276-.102-.477-.153-.679.153-.201.305-.78 1.002-.955 1.206-.176.204-.352.229-.654.076-.302-.153-1.28-.472-2.438-1.506-.902-.806-1.509-1.802-1.686-2.107-.176-.305-.019-.47.133-.622.136-.135.302-.354.453-.531.151-.178.201-.305.302-.508.101-.203.051-.382-.025-.535-.075-.153-.679-1.637-.93-2.243-.243-.591-.491-.512-.678-.521-.176-.008-.377-.008-.579-.008s-.528.076-.805.381c-.276.305-1.055 1.03-1.055 2.511 0 1.482 1.08 2.915 1.231 3.118.151.204 2.127 3.245 5.15 4.549.718.31 1.28.495 1.716.634.721.23 1.378.197 1.894.12.576-.086 1.792-.733 2.043-1.442.251-.709.251-1.317.176-1.442-.075-.127-.276-.204-.579-.356z" /></svg>
                            WA
                        </a>
                    @endif
                    @if($addendum->file_path || $addendum->status === 'active')
                        <a href="{{ route('admin.addendums.download', $addendum->id) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-50 text-orange-600 text-xs rounded-lg hover:bg-orange-100 transition font-medium">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M13 8V2H7v6H2l8 8 8-8h-5zm-7 10h8v2H6v-2z"/></svg>
                            PDF
                        </a>
                    @endif
                    <button type="button"
                        @click="$dispatch('open-ematerai-modal', {
                            contract_id: {{ $addendum->id }},
                            contract_number: {{ json_encode($addendum->addendum_number ?? 'Addendum #' . $addendum->id) }},
                            ematerai_url: {{ json_encode($addendum->ematerai_url) }},
                            ematerai_serial_number: {{ json_encode($addendum->ematerai_serial_number) }},
                            has_ematerai_pdf: {{ $addendum->hasEmateraiPdf() ? 'true' : 'false' }},
                            upload_url: '{{ route('admin.addendums.upload-ematerai', $addendum) }}',
                            remove_url: '{{ route('admin.addendums.remove-ematerai', $addendum) }}'
                        })"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 {{ $addendum->hasEmaterai() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} text-xs rounded-lg hover:opacity-80 transition font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        {{ $addendum->hasEmaterai() ? 'E-Materai ✓' : 'E-Materai' }}
                    </button>
                    @if($addendum->status === 'active')
                        <button @click="terminateAddendum({{ $addendum->id }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 text-xs rounded-lg hover:bg-red-100 transition font-medium">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Batalkan
                        </button>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($addendums->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $addendums->links() }}
        </div>
        @endif
        @endif
    </div>
</div>
