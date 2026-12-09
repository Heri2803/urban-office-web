@extends('layouts.superadmin')

@section('title', 'Revenue Share Management')

@section('content')
<div class="container-fluid px-4 py-6">
    <!-- Page Header -->
    <div class="mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Revenue Share Management</h1>
                <p class="text-sm text-gray-600 mt-1">Kelola pembagian hasil dan settlement pembayaran ke mitra</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2">
                <button onclick="exportReport()" class="inline-flex items-center justify-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Export Report
                </button>
                <button onclick="openSettlementModal()" class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Process Settlement
                </button>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Revenue</p>
                    <h3 class="text-base md:text-lg font-bold text-gray-800">Rp {{ number_format($summary['totalRevenue'] ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Transaksi Lunas</p>
                </div>
                <div class="bg-blue-100 p-2.5 rounded-lg">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Share Mitra</p>
                    <h3 class="text-base md:text-lg font-bold text-green-600">Rp {{ number_format($summary['totalMitraShare'] ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Hak Seluruh Mitra</p>
                </div>
                <div class="bg-green-100 p-2.5 rounded-lg">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Share Urban Office</p>
                    <h3 class="text-base md:text-lg font-bold text-orange-600">Rp {{ number_format($summary['totalCompanyShare'] ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Hak Pengelola Pusat</p>
                </div>
                <div class="bg-orange-100 p-2.5 rounded-lg">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Transaksi</p>
                    <h3 class="text-base md:text-lg font-bold text-gray-800">{{ number_format($summary['totalTransactions'] ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Jumlah Transaksi Lunas</p>
                </div>
                <div class="bg-amber-100 p-2.5 rounded-lg">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Periode</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option>Oktober 2025</option>
                    <option>September 2025</option>
                    <option>Agustus 2025</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option>All Status</option>
                    <option>Pending</option>
                    <option>Paid</option>
                    <option>Overdue</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mitra</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option>All Mitra</option>
                    <option>PT Workspace Indonesia</option>
                    <option>CV Ruang Kerja</option>
                    <option>PT Office Hub</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Lokasi</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option>All Locations</option>
                    <option>Surabaya</option>
                    <option>Jakarta</option>
                    <option>Bandung</option>
                </select>
            </div>
            <div class="flex items-end">
                <button class="w-full px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition">
                    Reset Filter
                </button>
            </div>
        </div>
    </div>

    <!-- Revenue Share Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">
                            <input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Mitra</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider hidden md:table-cell">Periode</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Total Revenue</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider hidden lg:table-cell">Share %</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Amount to Pay</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($revenueShares ?? [] as $share)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-4">
                            <input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-lg flex items-center justify-center font-bold text-blue-600">
                                    {{ strtoupper(substr($share['name'], 0, 2)) }}
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-900">{{ $share['name'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $share['branches_count'] }} Cabang ({{ $share['branches_list'] }})</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-900 hidden md:table-cell">Semua Periode</td>
                        <td class="px-4 py-4">
                            <p class="text-sm font-semibold text-gray-900">Rp {{ number_format($share['total_revenue'], 0, ',', '.') }}</p>
                            <p class="text-xs text-gray-500">{{ $share['total_transactions'] }} transaksi</p>
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-900 hidden lg:table-cell">
                            <span class="font-bold text-green-600">{{ $share['revenue_share_pct'] }}%</span> (Mitra)<br>
                            <span class="text-xs text-gray-500">{{ $share['company_share_pct'] }}% (Urban)</span>
                        </td>
                        <td class="px-4 py-4">
                            <p class="text-sm font-bold text-green-600">Rp {{ number_format($share['mitra_share_amount'], 0, ',', '.') }}</p>
                            <p class="text-xs text-orange-600 font-semibold">Rp {{ number_format($share['company_share_amount'], 0, ',', '.') }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Calculated
                            </span>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-2">
                                <button onclick="openEditRekeningModal({{ json_encode($share) }})" class="px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-xs font-semibold transition flex items-center gap-1">
                                    <span>✏️</span> Edit Rekening
                                </button>
                                <button onclick="openDetailModal({{ json_encode($share) }})" class="px-2.5 py-1.5 bg-gray-100 text-gray-700 hover:bg-gray-200 rounded-lg text-xs font-semibold transition flex items-center gap-1" title="Detail Rincian">
                                    <span>👁️</span> Detail
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-8 text-sm text-gray-500">Belum ada data Mitra / Transaksi.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Dynamic Pagination -->
        <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-sm text-gray-700">
                    Menampilkan <span class="font-semibold text-gray-900">{{ $revenueShares->firstItem() ?? ($revenueShares->count() > 0 ? 1 : 0) }}</span> sampai <span class="font-semibold text-gray-900">{{ $revenueShares->lastItem() ?? $revenueShares->count() }}</span> dari <span class="font-semibold text-gray-900">{{ $revenueShares->total() }}</span> Mitra
                </div>
                @if($revenueShares->hasPages())
                    <div class="flex items-center gap-1">
                        {{ $revenueShares->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Bulk Actions Bar (Hidden by default, shown when checkboxes selected) -->
    <div id="bulkActionsBar" class="hidden fixed bottom-6 left-1/2 transform -translate-x-1/2 bg-gray-900 text-white rounded-lg shadow-2xl px-6 py-4 z-50">
        <div class="flex items-center gap-6">
            <span class="text-sm font-medium"><span id="selectedCount">0</span> items selected</span>
            <div class="flex items-center gap-3">
                <button onclick="bulkProcessPayment()" class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-medium transition">
                    Process Selected
                </button>
                <button onclick="bulkExport()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg text-sm font-medium transition">
                    Export Selected
                </button>
                <button onclick="clearSelection()" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 rounded-lg text-sm font-medium transition">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Bank Account & Revenue Share Modal -->
<div id="editRekeningModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>🏦</span> Edit Data Rekening & Bagi Hasil
            </h3>
            <button onclick="closeEditRekeningModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="editRekeningForm" method="POST" action="" class="space-y-4 mt-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="nama_lengkap_ktp" id="edit_nama_lengkap_ktp">
            <input type="hidden" name="alamat_email" id="edit_alamat_email">
            <input type="hidden" name="status" id="edit_status" value="active">

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Mitra</label>
                <input type="text" id="display_mitra_name" class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg text-sm font-bold text-gray-700" readonly>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Bank</label>
                    <input type="text" name="bank_name" id="edit_bank_name" required placeholder="BCA / Mandiri / BNI" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nomor Rekening</label>
                    <input type="text" name="bank_account_number" id="edit_bank_account_number" required placeholder="1234567890" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Atas Nama Rekening</label>
                <input type="text" name="bank_account_holder" id="edit_bank_account_holder" required placeholder="Nama pemilik rekening" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Persentase Bagi Hasil Mitra (%)</label>
                <div class="flex items-center gap-2">
                    <input type="number" min="0" max="100" name="revenue_share" id="edit_revenue_share" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-bold text-green-600 focus:ring-2 focus:ring-blue-500">
                    <span class="text-xs text-gray-500 font-medium">% Hak Mitra</span>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-200 flex justify-end gap-3">
                <button type="button" onclick="closeEditRekeningModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Process Payment Modal -->
<div id="paymentModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-gray-900">Process Settlement</h3>
                <button onclick="closePaymentModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4">
                <div class="bg-gray-50 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-gray-700 mb-2">Settlement Details</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Mitra:</span>
                            <span class="font-medium">PT Workspace Indonesia</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Periode:</span>
                            <span class="font-medium">Oktober 2025</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total Revenue:</span>
                            <span class="font-medium">Rp 85.500.000</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Share (70%):</span>
                            <span class="font-bold text-blue-600">Rp 59.850.000</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Pembayaran</label>
                    <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Metode Pembayaran</label>
                    <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option>Transfer Bank</option>
                        <option>Virtual Account</option>
                        <option>Cek/Giro</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Bukti Transfer</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-blue-500 transition cursor-pointer">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                        <p class="mt-2 text-sm text-gray-600">Click to upload or drag and drop</p>
                        <p class="text-xs text-gray-500">PNG, JPG, PDF up to 5MB</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Catatan (Optional)</label>
                    <textarea rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button onclick="closePaymentModal()" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button onclick="submitPayment()" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                    Process Payment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6 pb-3 border-b border-gray-200">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Rincian Laporan Bagi Hasil (Revenue Share)</h3>
                    <p class="text-xs text-gray-500 mt-0.5" id="detail_mitra_email">mitra@company.com</p>
                </div>
                <button onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Mitra Info Card -->
            <div class="bg-gradient-to-r from-orange-600 via-amber-500 to-yellow-500 rounded-xl p-6 text-white mb-6 shadow-md">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs text-orange-100 uppercase font-semibold tracking-wider">Mitra Terdaftar</span>
                        <h4 class="text-2xl font-extrabold mt-0.5 text-white" id="detail_mitra_name">PT Workspace Indonesia</h4>
                        <p class="text-xs text-orange-50 mt-1 flex items-center gap-2">
                            <span>🏦 Settlement Bank:</span>
                            <strong id="detail_bank_info" class="text-white">BCA - 1234567890</strong>
                        </p>
                    </div>
                    <div class="text-left sm:text-right bg-black/20 p-3.5 rounded-xl border border-white/30 backdrop-blur-sm">
                        <p class="text-xs text-amber-100 mb-0.5 font-semibold">Amount to Pay (Hak Mitra)</p>
                        <p class="text-2xl md:text-3xl font-extrabold text-white drop-shadow-sm" id="detail_mitra_share_amount">Rp 0</p>
                        <p class="text-[11px] text-amber-100 mt-0.5 font-medium" id="detail_mitra_share_pct">Share: 70% Mitra | 30% Urban Office</p>
                    </div>
                </div>
            </div>

            <!-- Revenue Breakdown by Branch -->
            <div class="mb-6">
                <h4 class="text-sm font-bold text-gray-900 mb-3 flex items-center gap-1.5">
                    <span>🏢</span> Pendapatan per Cabang (Revenue by Branch)
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3" id="detail_branch_container">
                    {{-- Dynamically populated via JS --}}
                </div>
            </div>

            <!-- Revenue by Service Type -->
            <div class="mb-6">
                <h4 class="text-sm font-bold text-gray-900 mb-3 flex items-center gap-1.5">
                    <span>🏨</span> Pendapatan per Tipe Layanan (Revenue by Service Type)
                </h4>
                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tipe Layanan</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase">Transaksi</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase">Total Revenue</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-green-600 uppercase">Hak Mitra</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200" id="detail_service_body">
                            {{-- Dynamically populated via JS --}}
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Summary Table Details -->
            <div class="mb-6 bg-gray-50 rounded-lg p-4 border border-gray-200 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Total Omset Kotor (Gross Revenue):</span>
                    <span class="font-bold text-gray-900" id="detail_summary_gross">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Hak Pengelola Central (Urban Office):</span>
                    <span class="font-bold text-orange-600" id="detail_summary_company">Rp 0</span>
                </div>
                <div class="border-t border-gray-300 pt-2 flex justify-between text-base">
                    <span class="font-bold text-gray-900">Total Hak Mitra (Net Amount to Pay):</span>
                    <span class="font-extrabold text-green-600 text-lg" id="detail_summary_mitra">Rp 0</span>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button onclick="closeDetailModal()" class="px-6 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg text-sm font-semibold transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="hidden fixed top-6 right-6 bg-white rounded-lg shadow-lg border border-gray-200 p-4 z-50 max-w-sm">
    <div class="flex items-start gap-3">
        <div id="toastIcon" class="flex-shrink-0">
            <!-- Icon will be injected via JS -->
        </div>
        <div class="flex-1">
            <h4 id="toastTitle" class="text-sm font-semibold text-gray-900 mb-1"></h4>
            <p id="toastMessage" class="text-sm text-gray-600"></p>
        </div>
        <button onclick="closeToast()" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
</div>

<script>
// Edit Rekening Modal Functions
function openEditRekeningModal(shareData) {
    document.getElementById('edit_nama_lengkap_ktp').value = shareData.name || '';
    document.getElementById('edit_alamat_email').value = shareData.email || '';
    document.getElementById('display_mitra_name').value = shareData.name || '';
    document.getElementById('edit_bank_name').value = shareData.bank_name !== '-' ? shareData.bank_name : '';
    document.getElementById('edit_bank_account_number').value = shareData.bank_account_number !== '-' ? shareData.bank_account_number : '';
    document.getElementById('edit_bank_account_holder').value = shareData.bank_account_holder !== '-' ? shareData.bank_account_holder : '';
    document.getElementById('edit_revenue_share').value = shareData.revenue_share_pct || 70;
    
    document.getElementById('editRekeningForm').action = '/superadmin/mitra/' + shareData.id;
    document.getElementById('editRekeningModal').classList.remove('hidden');
}

function closeEditRekeningModal() {
    document.getElementById('editRekeningModal').classList.add('hidden');
}

// Modal Functions
function openSettlementModal() {
    document.getElementById('paymentModal').classList.remove('hidden');
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
}

function processPayment(id) {
    openSettlementModal();
}

function openDetailModal(shareData) {
    if (!shareData) return;
    
    document.getElementById('detail_mitra_name').textContent = shareData.name || 'Tanpa Nama';
    document.getElementById('detail_mitra_email').textContent = 'Email: ' + (shareData.email || '-');
    document.getElementById('detail_bank_info').textContent = (shareData.bank_name || '-') + ' - ' + (shareData.bank_account_number || '-') + ' a.n ' + (shareData.bank_account_holder || '-');
    
    const formatRp = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(num || 0);

    document.getElementById('detail_mitra_share_amount').textContent = formatRp(shareData.mitra_share_amount);
    document.getElementById('detail_mitra_share_pct').textContent = 'Share: ' + (shareData.revenue_share_pct || 70) + '% Mitra | ' + (shareData.company_share_pct || 30) + '% Urban Office';

    document.getElementById('detail_summary_gross').textContent = formatRp(shareData.total_revenue);
    document.getElementById('detail_summary_company').textContent = formatRp(shareData.company_share_amount);
    document.getElementById('detail_summary_mitra').textContent = formatRp(shareData.mitra_share_amount);

    // Populate Branch Breakdown
    const branchContainer = document.getElementById('detail_branch_container');
    if (shareData.branch_breakdown && shareData.branch_breakdown.length > 0) {
        branchContainer.innerHTML = shareData.branch_breakdown.map(b => `
            <div class="bg-white border border-gray-200 rounded-lg p-3.5 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-gray-800 truncate">${b.name}</span>
                    <span class="text-[10px] bg-green-100 text-green-800 px-2 py-0.5 rounded font-semibold">${b.status}</span>
                </div>
                <p class="text-sm font-extrabold text-gray-900">${formatRp(b.revenue)}</p>
                <p class="text-[11px] text-gray-500 mt-0.5">${b.transactions} transaksi lunas</p>
            </div>
        `).join('');
    } else {
        branchContainer.innerHTML = `<div class="col-span-3 bg-gray-50 p-3 rounded text-xs text-gray-500 text-center">Belum ada data cabang aktif.</div>`;
    }

    // Populate Service Breakdown
    const serviceBody = document.getElementById('detail_service_body');
    if (shareData.service_breakdown && shareData.service_breakdown.length > 0) {
        serviceBody.innerHTML = shareData.service_breakdown.map(s => `
            <tr class="hover:bg-gray-50 transition">
                <td class="px-4 py-2.5 text-xs font-semibold text-gray-900">${s.service}</td>
                <td class="px-4 py-2.5 text-xs text-center text-gray-600">${s.transactions}</td>
                <td class="px-4 py-2.5 text-xs text-right font-medium text-gray-900">${formatRp(s.revenue)}</td>
                <td class="px-4 py-2.5 text-xs text-right font-bold text-green-600">${formatRp(s.share)}</td>
            </tr>
        `).join('');
    } else {
        serviceBody.innerHTML = `<tr><td colspan="4" class="text-center py-4 text-xs text-gray-500">Belum ada rincian transaksi per layanan.</td></tr>`;
    }

    document.getElementById('detailModal').classList.remove('hidden');
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.add('hidden');
}

function viewDetail(id) {
    document.getElementById('detailModal').classList.remove('hidden');
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.add('hidden');
}

function processPaymentFromDetail() {
    closeDetailModal();
    openSettlementModal();
}

function viewProof(id) {
    // Open proof document in new tab
    showToast('Info', 'Opening payment proof document...', 'info');
}

// Bulk Actions
const checkboxes = document.querySelectorAll('input[type="checkbox"]');
const bulkActionsBar = document.getElementById('bulkActionsBar');
const selectedCount = document.getElementById('selectedCount');

checkboxes.forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const checkedBoxes = document.querySelectorAll('tbody input[type="checkbox"]:checked');
    if (checkedBoxes.length > 0) {
        bulkActionsBar.classList.remove('hidden');
        selectedCount.textContent = checkedBoxes.length;
    } else {
        bulkActionsBar.classList.add('hidden');
    }
}

function bulkProcessPayment() {
    showToast('Success', 'Processing payment for selected items...', 'success');
    clearSelection();
}

function bulkExport() {
    showToast('Success', 'Exporting selected items...', 'success');
}

function clearSelection() {
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    bulkActionsBar.classList.add('hidden');
}

// Export Functions
function exportReport() {
    const rawData = @json($revenueShares ?? []);
    if (!rawData || rawData.length === 0) {
        showToast('Info', 'Tidak ada data Laporan Revenue Share untuk diexport.', 'info');
        return;
    }

    const headers = ['ID Mitra', 'Nama Mitra', 'Daftar Cabang', 'Total Transaksi', 'Total Revenue (Rp)', 'Share Mitra (%)', 'Hak Mitra (Rp)', 'Share Urban (%)', 'Hak Urban (Rp)', 'Nama Bank', 'No Rekening', 'Atas Nama'];

    const rows = rawData.map(m => [
        m.id,
        `"${String(m.name || '').replace(/"/g, '""')}"`,
        `"${String(m.branches_list || '').replace(/"/g, '""')}"`,
        m.total_transactions || 0,
        m.total_revenue || 0,
        m.revenue_share_pct || 70,
        m.mitra_share_amount || 0,
        m.company_share_pct || 30,
        m.company_share_amount || 0,
        `"${String(m.bank_name || '').replace(/"/g, '""')}"`,
        `"${String(m.bank_account_number || '').replace(/"/g, '""')}"`,
        `"${String(m.bank_account_holder || '').replace(/"/g, '""')}"`
    ]);

    const csvContent = "\uFEFF" + [headers.join(","), ...rows.map(r => r.join(","))].join("\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", `Laporan_Revenue_Share_Mitra_${new Date().toISOString().slice(0,10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    showToast('Success', 'Laporan Revenue Share berhasil diexport ke Excel!', 'success');
}

function printReport() {
    window.print();
}

// Submit Payment
function submitPayment() {
    showToast('Success', 'Payment processed successfully! Notification sent to mitra.', 'success');
    closePaymentModal();
    // Reload page or update table
    setTimeout(() => {
        location.reload();
    }, 2000);
}

// Toast Notification
function showToast(title, message, type = 'success') {
    const toast = document.getElementById('toast');
    const toastTitle = document.getElementById('toastTitle');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = document.getElementById('toastIcon');
    
    toastTitle.textContent = title;
    toastMessage.textContent = message;
    
    // Set icon based on type
    const icons = {
        success: '<svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        error: '<svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        info: '<svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
    };
    
    toastIcon.innerHTML = icons[type] || icons.success;
    
    toast.classList.remove('hidden');
    
    setTimeout(() => {
        closeToast();
    }, 5000);
}

function closeToast() {
    document.getElementById('toast').classList.add('hidden');
}
</script>

<style>
/* Additional responsive styles */
@media print {
    .no-print {
        display: none !important;
    }
}

/* Smooth transitions */
.transition {
    transition: all 0.2s ease-in-out;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #555;
}
</style>
@endsection