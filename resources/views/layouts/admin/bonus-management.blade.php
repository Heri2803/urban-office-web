@extends('layouts.admin')

@section('title', 'Bonus Meeting')

@section('content')
<div x-data="bonusManagement()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">🎁 Bonus Meeting</h1>
        <p class="text-sm text-gray-500 mt-1">Kelola klaim, monitoring, dan paket bonus ruang meeting.</p>
    </div>

    {{-- Toast --}}
    <div x-show="toast.show" x-cloak x-transition
         :class="toast.type === 'error' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-green-50 text-green-700 border-green-200'"
         class="mb-4 px-4 py-3 rounded-lg border text-sm flex items-center justify-between">
        <span x-text="toast.message"></span>
        <button @click="toast.show = false" class="ml-4 text-lg leading-none">&times;</button>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-2 border-b border-gray-200 mb-6">
        <button @click="tab = 'claim'"
                :class="tab === 'claim' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="px-4 py-2 border-b-2 font-medium text-sm transition">Klaim Bonus</button>
        <button @click="tab = 'monitor'; loadMonitor(1)"
                :class="tab === 'monitor' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="px-4 py-2 border-b-2 font-medium text-sm transition">Monitoring</button>
        <button @click="tab = 'rules'; loadRules()"
                :class="tab === 'rules' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="px-4 py-2 border-b-2 font-medium text-sm transition">Paket Bonus</button>
    </div>

    {{-- ============ TAB: KLAIM ============ --}}
    <div x-show="tab === 'claim'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Kiri: pilih customer (combobox) --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h2 class="font-semibold text-gray-800 mb-4">1. Pilih Bonus Customer</h2>

            <div class="relative">
                <input type="text" x-model="claimSearch" @focus="claimOpen = true" @input="claimOpen = true"
                       placeholder="Ketik nama / perusahaan / paket..."
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-400 focus:border-orange-400">
                <div x-show="claimOpen" @click.away="claimOpen = false" x-cloak
                     class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-auto">
                    <template x-for="c in filteredCustomers" :key="c.bonus_id">
                        <button type="button" @click="selectClaim(c)"
                                class="w-full text-left px-3 py-2 text-sm hover:bg-orange-50 border-b border-gray-50">
                            <span class="font-medium text-gray-800" x-text="c.name"></span>
                            <span class="text-gray-500" x-text="' — ' + c.company_name"></span>
                            <span class="text-gray-500" x-text="' — ' + c.package"></span>
                            <span class="text-orange-600" x-text="' (sisa ' + c.remaining_hours + ' jam' + (c.bonus_type === 'monthly' ? '/bln' : '') + ')'"></span>
                        </button>
                    </template>
                    <div x-show="filteredCustomers.length === 0" class="px-3 py-3 text-sm text-gray-400">Tidak ada bonus cocok.</div>
                </div>
            </div>
            <p x-show="customers.length === 0" class="text-sm text-gray-400 mt-3">Tidak ada customer dengan bonus aktif di lokasi Anda.</p>

            {{-- Detail bonus terpilih --}}
            <template x-if="selectedClaim">
                <div class="mt-5 rounded-lg bg-orange-50 border border-orange-100 p-4 text-sm space-y-1">
                    <p class="font-semibold text-orange-800" x-text="selectedClaim.name"></p>
                    <p class="text-gray-600" x-text="selectedClaim.company_name + ' • ' + selectedClaim.package"></p>
                    <div class="grid grid-cols-2 gap-2 mt-3 text-gray-700">
                        <div><span class="text-gray-500">Tipe:</span> <span class="font-medium" x-text="selectedClaim.bonus_type === 'monthly' ? 'Bulanan' : 'Sekali pakai'"></span></div>
                        <div><span class="text-gray-500">Kuota:</span> <span class="font-medium" x-text="selectedClaim.quota + ' jam'"></span></div>
                        <div><span class="text-gray-500" x-text="'Sisa ' + (selectedClaim.bonus_type === 'monthly' ? selectedClaim.month_name : 'total') + ':'"></span> <span class="font-medium" x-text="selectedClaim.remaining_hours + ' jam'"></span></div>
                        <div x-show="selectedClaim.bonus_type === 'monthly'"><span class="text-gray-500">Sisa bulan:</span> <span class="font-medium" x-text="selectedClaim.months_remaining"></span></div>
                        <div class="col-span-2"><span class="text-gray-500">Berlaku s/d:</span> <span class="font-medium" x-text="selectedClaim.valid_until"></span></div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Kanan: form booking --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h2 class="font-semibold text-gray-800 mb-4">2. Jadwal Meeting</h2>

            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal</label>
                        <input type="date" x-model="claim.booking_date" @change="rooms = []; claim.room_id = null"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Jam Mulai</label>
                        <input type="time" x-model="claim.start_time" @change="rooms = []; claim.room_id = null"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Durasi (jam)</label>
                        <input type="number" min="1" x-model.number="claim.duration" @change="rooms = []; claim.room_id = null"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Jumlah Orang</label>
                        <input type="number" min="1" x-model.number="claim.jumlah_orang"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>

                <button @click="loadAvailableRooms()"
                        :disabled="!canCheckRooms || loadingRooms"
                        :class="(!canCheckRooms || loadingRooms) ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-orange-500 text-white hover:bg-orange-600'"
                        class="w-full py-2 rounded-lg text-sm font-medium transition">
                    <span x-show="!loadingRooms">Cek Room Tersedia</span>
                    <span x-show="loadingRooms">Memeriksa...</span>
                </button>

                <div x-show="rooms.length > 0" class="space-y-2">
                    <label class="block text-xs font-medium text-gray-600">Pilih Room</label>
                    <template x-for="r in rooms" :key="r.id">
                        <label class="flex items-center gap-2 border border-gray-200 rounded-lg px-3 py-2 cursor-pointer hover:bg-gray-50"
                               :class="claim.room_id === r.id ? 'border-orange-400 bg-orange-50' : ''">
                            <input type="radio" :value="r.id" x-model.number="claim.room_id" class="text-orange-500">
                            <span class="text-sm" x-text="(r.room_number || r.name || ('Room #' + r.id))"></span>
                        </label>
                    </template>
                </div>
                <p x-show="checkedRooms && rooms.length === 0" class="text-sm text-gray-400">Tidak ada room tersedia pada slot tersebut.</p>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Catatan (opsional)</label>
                    <textarea x-model="claim.notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
                </div>

                <button @click="submitClaim()"
                        :disabled="!canSubmit || submitting"
                        :class="(!canSubmit || submitting) ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'"
                        class="w-full py-2.5 rounded-lg text-sm font-semibold transition">
                    <span x-show="!submitting">🎁 Konfirmasi Klaim Bonus</span>
                    <span x-show="submitting">Memproses...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TAB: MONITORING ============ --}}
    <div x-show="tab === 'monitor'" x-cloak class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-800">Monitoring Sisa Bonus <span class="text-gray-400 font-normal text-sm" x-text="'• ' + monitorMonth"></span></h2>
            <button @click="loadMonitor(monitorMeta.current_page)" class="text-sm text-orange-600 hover:underline">↻ Refresh</button>
        </div>

        {{-- Filter --}}
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-4">
            <input type="text" x-model="filters.search" @keydown.enter="loadMonitor(1)"
                   placeholder="Cari nama / perusahaan..."
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <select x-model="filters.package" @change="loadMonitor(1)" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua Paket</option>
                <template x-for="p in packageOptions" :key="p.id">
                    <option :value="p.id" x-text="p.name"></option>
                </template>
            </select>
            <select x-model="filters.status" @change="loadMonitor(1)" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="can_claim">Bisa klaim bulan ini</option>
                <option value="exhausted_month">Habis bulan ini</option>
                <option value="expiring">Segera kadaluarsa (≤30 hari)</option>
            </select>
            <button @click="loadMonitor(1)" class="bg-orange-500 text-white rounded-lg px-3 py-2 text-sm hover:bg-orange-600">Terapkan</button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 border-b border-gray-200">
                        <th class="py-2 pr-4">Customer</th>
                        <th class="py-2 pr-4">Perusahaan</th>
                        <th class="py-2 pr-4">Paket</th>
                        <th class="py-2 pr-4">Sisa Bulan Ini</th>
                        <th class="py-2 pr-4">Sisa Total</th>
                        <th class="py-2 pr-4">Sisa Bulan</th>
                        <th class="py-2 pr-4">Berlaku s/d</th>
                        <th class="py-2 pr-4"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="c in monitor" :key="c.bonus_id">
                        <tr class="border-b border-gray-100">
                            <td class="py-2 pr-4">
                                <div class="font-medium text-gray-800" x-text="c.name"></div>
                                <div class="text-xs text-gray-400" x-text="c.email"></div>
                            </td>
                            <td class="py-2 pr-4 text-gray-700" x-text="c.company_name"></td>
                            <td class="py-2 pr-4"><span class="px-2 py-0.5 rounded-full text-xs bg-orange-50 text-orange-600" x-text="c.package"></span></td>
                            <td class="py-2 pr-4">
                                <span class="font-medium" x-text="c.bonus_type === 'monthly' ? (c.remaining_hours + ' jam') : '-'"></span>
                                <div class="text-xs text-gray-400" x-show="c.bonus_type === 'monthly'" x-text="c.month_name"></div>
                            </td>
                            <td class="py-2 pr-4" x-text="c.total_remaining + ' jam'"></td>
                            <td class="py-2 pr-4" x-text="c.bonus_type === 'monthly' ? (c.months_remaining + ' bln') : '-'"></td>
                            <td class="py-2 pr-4 text-gray-600" x-text="c.valid_until"></td>
                            <td class="py-2 pr-4">
                                <button x-show="c.bonus_type === 'monthly'" @click="openDetail(c)" class="text-orange-600 hover:underline text-xs">Detail</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="monitor.length === 0"><td colspan="8" class="py-6 text-center text-gray-400">Tidak ada data sesuai filter.</td></tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div x-show="monitorMeta.total > 0" class="flex items-center justify-between mt-4 text-sm">
            <span class="text-gray-500" x-text="'Total ' + monitorMeta.total + ' bonus • Halaman ' + monitorMeta.current_page + '/' + monitorMeta.last_page"></span>
            <div class="flex gap-1">
                <button @click="loadMonitor(monitorMeta.current_page - 1)" :disabled="monitorMeta.current_page <= 1"
                        :class="monitorMeta.current_page <= 1 ? 'text-gray-300' : 'text-gray-700 hover:bg-gray-100'"
                        class="px-3 py-1 rounded border border-gray-200">‹ Prev</button>
                <button @click="loadMonitor(monitorMeta.current_page + 1)" :disabled="monitorMeta.current_page >= monitorMeta.last_page"
                        :class="monitorMeta.current_page >= monitorMeta.last_page ? 'text-gray-300' : 'text-gray-700 hover:bg-gray-100'"
                        class="px-3 py-1 rounded border border-gray-200">Next ›</button>
            </div>
        </div>
    </div>

    {{-- ============ TAB: PAKET BONUS ============ --}}
    <div x-show="tab === 'rules'" x-cloak class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="font-semibold text-gray-800">Paket Bonus</h2>
                <p class="text-xs text-gray-400" x-show="!canManage">Hanya dapat dilihat. Perubahan dilakukan oleh superadmin.</p>
            </div>
            <button x-show="canManage" @click="openManual()" class="text-sm bg-orange-500 text-white px-3 py-1.5 rounded-lg hover:bg-orange-600">+ Bonus Manual</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 border-b border-gray-200">
                        <th class="py-2 pr-4">Paket / Nama</th>
                        <th class="py-2 pr-4">Tipe</th>
                        <th class="py-2 pr-4">Jam/Bulan</th>
                        <th class="py-2 pr-4">Durasi</th>
                        <th class="py-2 pr-4">Total Jam</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4" x-show="canManage"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in rules" :key="r.id">
                        <tr class="border-b border-gray-100">
                            <td class="py-2 pr-4">
                                <div class="font-medium text-gray-800" x-text="r.service_category ? r.service_category.name : r.name"></div>
                                <div class="text-xs text-gray-400" x-text="r.name"></div>
                            </td>
                            <td class="py-2 pr-4" x-text="r.bonus_type === 'monthly' ? 'Bulanan' : 'Sekali'"></td>
                            <td class="py-2 pr-4" x-text="r.bonus_type === 'monthly' ? (r.monthly_quota_hours + ' jam') : '-'"></td>
                            <td class="py-2 pr-4" x-text="r.bonus_type === 'monthly' ? (r.duration_months + ' bln') : (r.valid_days + ' hari')"></td>
                            <td class="py-2 pr-4" x-text="r.bonus_type === 'monthly' ? ((r.monthly_quota_hours * r.duration_months) + ' jam') : (r.bonus_hours + ' jam')"></td>
                            <td class="py-2 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-xs" :class="r.is_active ? 'bg-green-50 text-green-600' : 'bg-gray-100 text-gray-500'" x-text="r.is_active ? 'Aktif' : 'Nonaktif'"></span>
                            </td>
                            <td class="py-2 pr-4" x-show="canManage">
                                <button @click="openEdit(r)" class="text-orange-600 hover:underline text-xs">Edit</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="rules.length === 0"><td colspan="7" class="py-6 text-center text-gray-400">Belum ada paket bonus.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ MODAL: DETAIL 12 BULAN ============ --}}
    <div x-show="detailModal.show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="detailModal.show = false" class="fixed inset-0 bg-black bg-opacity-50"></div>
        <div class="relative bg-white rounded-xl shadow-lg w-full max-w-lg p-6">
            <h3 class="font-semibold text-gray-800 mb-1">Rincian Bonus per Bulan</h3>
            <p class="text-sm text-gray-500 mb-4" x-text="detailModal.title"></p>
            <div x-show="detailModal.loading" class="py-6 text-center text-gray-400 text-sm">Memuat...</div>
            <div x-show="!detailModal.loading" class="max-h-80 overflow-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-gray-500 border-b border-gray-200">
                        <th class="py-2 pr-4">Bulan</th><th class="py-2 pr-4">Kuota</th><th class="py-2 pr-4">Terpakai</th><th class="py-2 pr-4">Sisa</th>
                    </tr></thead>
                    <tbody>
                        <template x-for="m in detailModal.months" :key="m.month_name">
                            <tr class="border-b border-gray-100" :class="m.is_current ? 'bg-orange-50' : ''">
                                <td class="py-2 pr-4" x-text="m.month_name + (m.is_current ? ' (ini)' : '')"></td>
                                <td class="py-2 pr-4" x-text="m.quota + ' jam'"></td>
                                <td class="py-2 pr-4" x-text="m.used + ' jam'"></td>
                                <td class="py-2 pr-4 font-medium" x-text="m.remaining + ' jam'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end mt-5">
                <button @click="detailModal.show = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Tutup</button>
            </div>
        </div>
    </div>

    {{-- ============ MODAL: EDIT RULE ============ --}}
    <div x-show="editModal.show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editModal.show = false" class="fixed inset-0 bg-black bg-opacity-50"></div>
        <div class="relative bg-white rounded-xl shadow-lg w-full max-w-md p-6">
            <h3 class="font-semibold text-gray-800 mb-4">Edit Paket Bonus</h3>
            <div class="space-y-3 text-sm">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Nama</label>
                    <input x-model="editModal.form.name" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Jam / Bulan</label>
                        <input type="number" min="1" x-model.number="editModal.form.monthly_quota_hours" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Durasi (bulan)</label>
                        <input type="number" min="1" x-model.number="editModal.form.duration_months" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" x-model="editModal.form.is_active" class="text-orange-500">
                    <span>Aktif</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 mt-5">
                <button @click="editModal.show = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                <button @click="submitEdit()" :disabled="submitting" class="px-4 py-2 text-sm bg-orange-500 text-white rounded-lg hover:bg-orange-600">Simpan</button>
            </div>
        </div>
    </div>

    {{-- ============ MODAL: BONUS MANUAL ============ --}}
    <div x-show="manualModal.show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="manualModal.show = false" class="fixed inset-0 bg-black bg-opacity-50"></div>
        <div class="relative bg-white rounded-xl shadow-lg w-full max-w-md p-6">
            <h3 class="font-semibold text-gray-800 mb-4">Tambah Bonus Manual (sekali pakai)</h3>
            <div class="space-y-3 text-sm">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">User ID Customer</label>
                    <input type="number" min="1" x-model.number="manualModal.form.user_id" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Jam Bonus</label>
                        <input type="number" min="1" x-model.number="manualModal.form.bonus_hours" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Berlaku (hari)</label>
                        <input type="number" min="1" x-model.number="manualModal.form.valid_days" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Catatan</label>
                    <input x-model="manualModal.form.notes" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-5">
                <button @click="manualModal.show = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                <button @click="submitManual()" :disabled="submitting" class="px-4 py-2 text-sm bg-orange-500 text-white rounded-lg hover:bg-orange-600">Simpan</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bonusManagement() {
    const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const EP = {
        rules:        "{{ route('admin.bonus.rules.index') }}",
        customers:    "{{ route('admin.bonus.customers.with-active-bonus') }}",
        monitoring:   "{{ route('admin.bonus.monitoring') }}",
        rooms:        "{{ route('admin.bonus.rooms.available') }}",
        claim:        "{{ route('admin.bonus.claim') }}",
        manualAdd:    "{{ route('admin.bonus.manual-add') }}",
        ruleBase:     "{{ url('admin/bonus/rules') }}",
        bonusBase:    "{{ url('admin/bonus/bonuses') }}",
    };
    const jsonHeaders = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };

    return {
        tab: 'claim',
        canManage: {{ $canManage ? 'true' : 'false' }},
        toast: { show: false, type: 'success', message: '' },

        rules: [],
        customers: [],            // sumber combobox claim
        monitor: [],              // baris monitoring (paginasi)
        monitorMeta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
        monitorMonth: '',
        filters: { search: '', package: '', status: '', type: '' },

        rooms: [],
        checkedRooms: false,
        loadingRooms: false,
        submitting: false,

        // Claim combobox
        claimSearch: '',
        claimOpen: false,
        selectedClaim: null,
        claim: { user_bonus_id: '', user_id: null, booking_date: '', start_time: '', duration: 1, jumlah_orang: 1, room_id: null, notes: '' },

        editModal: { show: false, id: null, form: {} },
        manualModal: { show: false, form: { user_id: null, bonus_hours: 1, valid_days: 30, notes: '' } },
        detailModal: { show: false, loading: false, title: '', months: [] },

        init() {
            this.loadCustomers();
            this.loadRules();
        },

        get filteredCustomers() {
            const q = this.claimSearch.toLowerCase().trim();
            if (!q) return this.customers.slice(0, 50);
            return this.customers.filter(c =>
                (c.name || '').toLowerCase().includes(q) ||
                (c.company_name || '').toLowerCase().includes(q) ||
                (c.package || '').toLowerCase().includes(q)
            ).slice(0, 50);
        },
        get packageOptions() {
            const seen = {};
            const out = [];
            this.rules.forEach(r => {
                if (r.service_category && !seen[r.service_category.id]) {
                    seen[r.service_category.id] = true;
                    out.push({ id: r.service_category.id, name: r.service_category.name });
                }
            });
            return out;
        },
        get canCheckRooms() {
            return this.claim.booking_date && this.claim.start_time && this.claim.duration > 0;
        },
        get canSubmit() {
            return this.selectedClaim && this.claim.room_id && this.canCheckRooms;
        },

        notify(message, type = 'success') {
            this.toast = { show: true, type, message };
            setTimeout(() => { this.toast.show = false; }, 4000);
        },

        selectClaim(c) {
            this.selectedClaim = c;
            this.claim.user_bonus_id = c.bonus_id;
            this.claim.user_id = c.user_id;
            this.claim.room_id = null;
            this.rooms = [];
            this.checkedRooms = false;
            this.claimSearch = `${c.name} — ${c.company_name} — ${c.package}`;
            this.claimOpen = false;
        },

        async loadCustomers() {
            try {
                const res = await fetch(EP.customers, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.customers = data.data || [];
            } catch (e) { this.notify('Gagal memuat data customer', 'error'); }
        },

        async loadRules() {
            try {
                const res = await fetch(EP.rules, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.rules = data.data || [];
                if (typeof data.can_manage !== 'undefined') this.canManage = data.can_manage;
            } catch (e) { this.notify('Gagal memuat paket bonus', 'error'); }
        },

        async loadMonitor(page = 1) {
            if (page < 1) return;
            try {
                const q = new URLSearchParams({
                    page,
                    search: this.filters.search || '',
                    package: this.filters.package || '',
                    status: this.filters.status || '',
                });
                const res = await fetch(EP.monitoring + '?' + q.toString(), { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.monitor = data.data || [];
                this.monitorMeta = data.meta || this.monitorMeta;
                this.monitorMonth = (data.current_period && data.current_period.month_name) || '';
            } catch (e) { this.notify('Gagal memuat monitoring', 'error'); }
        },

        async openDetail(c) {
            this.detailModal = { show: true, loading: true, title: `${c.name} — ${c.company_name} — ${c.package}`, months: [] };
            try {
                const res = await fetch(`${EP.bonusBase}/${c.bonus_id}/detail`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.detailModal.months = data.data || [];
            } catch (e) {
                this.notify('Gagal memuat detail', 'error');
            } finally {
                this.detailModal.loading = false;
            }
        },

        async loadAvailableRooms() {
            if (!this.canCheckRooms) return;
            this.loadingRooms = true;
            this.checkedRooms = false;
            this.claim.room_id = null;
            try {
                const q = new URLSearchParams({
                    booking_date: this.claim.booking_date,
                    start_time: this.claim.start_time,
                    duration: this.claim.duration,
                });
                const res = await fetch(EP.rooms + '?' + q.toString(), { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.rooms = data.data || [];
                this.checkedRooms = true;
            } catch (e) {
                this.notify('Gagal memeriksa room', 'error');
            } finally {
                this.loadingRooms = false;
            }
        },

        async submitClaim() {
            if (!this.canSubmit) return;
            this.submitting = true;
            try {
                const res = await fetch(EP.claim, {
                    method: 'POST', headers: jsonHeaders,
                    body: JSON.stringify({
                        user_id: this.claim.user_id,
                        user_bonus_id: this.claim.user_bonus_id,
                        room_id: this.claim.room_id,
                        booking_date: this.claim.booking_date,
                        start_time: this.claim.start_time,
                        duration: this.claim.duration,
                        jumlah_orang: this.claim.jumlah_orang,
                        notes: this.claim.notes,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Gagal klaim bonus');
                this.notify('Bonus berhasil diklaim & booking meeting dibuat.');
                this.selectedClaim = null;
                this.claimSearch = '';
                this.claim = { user_bonus_id: '', user_id: null, booking_date: '', start_time: '', duration: 1, jumlah_orang: 1, room_id: null, notes: '' };
                this.rooms = []; this.checkedRooms = false;
                this.loadCustomers();
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.submitting = false;
            }
        },

        openEdit(rule) {
            this.editModal = {
                show: true, id: rule.id,
                form: {
                    name: rule.name,
                    monthly_quota_hours: rule.monthly_quota_hours,
                    duration_months: rule.duration_months,
                    is_active: !!rule.is_active,
                },
            };
        },

        async submitEdit() {
            this.submitting = true;
            try {
                const res = await fetch(EP.ruleBase + '/' + this.editModal.id, {
                    method: 'PUT', headers: jsonHeaders,
                    body: JSON.stringify(this.editModal.form),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menyimpan');
                this.notify('Paket bonus diperbarui.');
                this.editModal.show = false;
                this.loadRules();
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.submitting = false;
            }
        },

        openManual() {
            this.manualModal = { show: true, form: { user_id: null, bonus_hours: 1, valid_days: 30, notes: '' } };
        },

        async submitManual() {
            this.submitting = true;
            try {
                const res = await fetch(EP.manualAdd, {
                    method: 'POST', headers: jsonHeaders,
                    body: JSON.stringify(this.manualModal.form),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menambah bonus');
                this.notify('Bonus manual ditambahkan.');
                this.manualModal.show = false;
                this.loadCustomers();
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.submitting = false;
            }
        },
    };
}
</script>
@endpush
