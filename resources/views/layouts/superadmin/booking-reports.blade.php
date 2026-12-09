{{-- resources/views/superadmin/reports/export.blade.php --}}
@extends('layouts.superadmin')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-7xl">
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Export Reports</h1>
        <p class="text-gray-600 mt-1 text-sm md:text-base">Generate and download reports for analysis</p>
    </div>

    {{-- Main Content --}}
    <div class="bg-white rounded-lg shadow-sm">
        {{-- Filter Section --}}
        <div class="border-b border-gray-200 p-4 md:p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Report Configuration</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Report Type --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
                    <select id="reportType" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="booking">Booking Report</option>
                        <option value="revenue">Revenue Report →</option>
                        <option value="occupancy">Occupancy Report →</option>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Revenue &amp; Occupancy membuka halaman report khusus.</p>
                </div>

                {{-- Date Range From --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" id="dateFrom" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                {{-- Date Range To --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" id="dateTo" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                {{-- Mitra Filter --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mitra</label>
                    <select id="mitraFilter" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Mitra</option>
                    </select>
                </div>

                {{-- Branch Filter --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Branch</label>
                    <select id="branchFilter" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Branches</option>
                    </select>
                </div>

                {{-- Service Type Filter --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Type</label>
                    <select id="serviceFilter" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Services</option>
                    </select>
                </div>

                {{-- Status Filter (for Booking Report) --}}
                <div id="statusFilter">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select id="statusSelect" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Status</option>
                        <option value="settlement">Settlement (Lunas)</option>
                        <option value="pending">Pending</option>
                        <option value="expired">Expired / Gagal</option>
                    </select>
                </div>

                {{-- Payment Method Filter (for Revenue Report) --}}
                <div id="paymentFilter" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                    <select id="paymentSelect" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Methods</option>
                        <option value="va">Virtual Account</option>
                        <option value="cc">Credit Card</option>
                        <option value="qris">QRIS</option>
                        <option value="ewallet">E-Wallet</option>
                    </select>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-col sm:flex-row gap-3 mt-6">
                <button id="resetBtn" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors">
                    Reset Filters
                </button>
                <button id="generateBtn" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">
                    Generate Report
                </button>
            </div>
        </div>

        {{-- Preview Section --}}
        <div class="p-4 md:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900 mb-2 sm:mb-0">
                    <span id="reportTitle">Booking Report</span> Preview
                </h2>
                <div class="flex items-center gap-4">
                    <div class="text-sm text-gray-600">
                        <span class="font-medium text-blue-600" id="totalRecords">156</span> records found
                    </div>
                    <select id="perPageSelect" class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="5">5 per page</option>
                        <option value="10" selected>10 per page</option>
                        <option value="25">25 per page</option>
                        <option value="50">50 per page</option>
                        <option value="100">100 per page</option>
                    </select>
                </div>
            </div>

            {{-- Summary Cards --}}
            <div id="summaryCards" class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-gray-900" id="stat1Value">156</div>
                    <div class="text-sm text-gray-600 mt-1" id="stat1Label">Total Bookings</div>
                </div>
                <div class="bg-green-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-green-600" id="stat2Value">142</div>
                    <div class="text-sm text-gray-600 mt-1" id="stat2Label">Completed</div>
                </div>
                <div class="bg-blue-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-blue-600" id="stat3Value">Rp 42.3M</div>
                    <div class="text-sm text-gray-600 mt-1" id="stat3Label">Total Revenue</div>
                </div>
                <div class="bg-purple-50 rounded-lg p-4">
                    <div class="text-2xl font-bold text-purple-600" id="stat4Value">68%</div>
                    <div class="text-sm text-gray-600 mt-1" id="stat4Label">Occupancy Rate</div>
                </div>
            </div>

            {{-- Data Table --}}
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full table-auto divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr id="tableHeader">
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[10%]">Booking ID</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[15%]">Customer</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[12%]">Mitra</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[10%]">Branch</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[15%]">Service</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[10%]">Date</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[13%]">Amount</th>
                                <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[15%]">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200" id="tableBody">
                            {{-- Data will be loaded via JavaScript --}}
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <p class="text-sm text-gray-600" id="paginationInfo">Showing 1-10 of 156 records</p>
                    <div class="flex gap-2" id="paginationButtons">
                        <button class="px-3 py-1.5 border border-gray-300 rounded text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed" id="prevBtn" disabled>Previous</button>
                        <div class="flex gap-1" id="pageNumbers"></div>
                        <button class="px-3 py-1.5 border border-gray-300 rounded text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed" id="nextBtn">Next</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Download Section --}}
        <div class="border-t border-gray-200 p-4 md:p-6 bg-gray-50">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Download Options</h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <button id="dlExcel" class="flex items-center justify-center px-4 py-3 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Download Excel
                </button>

                <button id="dlPdf" class="flex items-center justify-center px-4 py-3 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    Download PDF
                </button>

                <button id="dlCsv" class="flex items-center justify-center px-4 py-3 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Download CSV
                </button>
            </div>
            <p class="text-xs text-gray-400 mt-3">Unduhan mengikuti filter yang sedang aktif.</p>
        </div>
    </div>
</div>

<script>
    // ===== Data nyata dari controller =====
    const allBookings = @json($bookings ?? []);
    const mitraList   = @json($mitras ?? []);
    const branchList  = @json($branches ?? []);
    const serviceList = @json($services ?? []);

    const EXPORT_URL   = "{{ route('superadmin.booking.reports.export') }}";
    const REVENUE_URL  = "{{ route('superadmin.reports.revenue') }}";
    const OCCUPANCY_URL= "{{ route('superadmin.reports.occupancy') }}";

    const EXPIRED_SET = ['expired', 'expire', 'cancelled', 'cancel', 'failed', 'deny'];

    let currentPage = 1;
    let perPage = 10;
    let filteredData = [...allBookings];

    document.addEventListener('DOMContentLoaded', function () {
        populateSelect('mitraFilter', mitraList);
        populateSelect('branchFilter', branchList);
        populateSelect('serviceFilter', serviceList);
        setupEventListeners();
        applyFilters();
    });

    function populateSelect(id, items) {
        const el = document.getElementById(id);
        if (!el) return;
        items.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            el.appendChild(opt);
        });
    }

    function setupEventListeners() {
        document.getElementById('reportType').addEventListener('change', handleReportTypeChange);

        ['dateFrom', 'dateTo', 'mitraFilter', 'branchFilter', 'serviceFilter', 'statusSelect'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', applyFilters);
        });

        document.getElementById('perPageSelect').addEventListener('change', function () {
            perPage = parseInt(this.value);
            currentPage = 1;
            renderTable();
        });

        document.getElementById('resetBtn').addEventListener('click', resetFilters);
        document.getElementById('generateBtn').addEventListener('click', applyFilters);

        document.getElementById('prevBtn').addEventListener('click', () => {
            if (currentPage > 1) { currentPage--; renderTable(); }
        });
        document.getElementById('nextBtn').addEventListener('click', () => {
            if (currentPage < Math.ceil(filteredData.length / perPage)) { currentPage++; renderTable(); }
        });

        // Downloads — ikut filter aktif
        document.getElementById('dlExcel').addEventListener('click', () => downloadReport('excel'));
        document.getElementById('dlPdf').addEventListener('click', () => downloadReport('pdf'));
        document.getElementById('dlCsv').addEventListener('click', () => downloadReport('csv'));
    }

    // Revenue & Occupancy punya halaman report khusus → alihkan.
    function handleReportTypeChange() {
        const t = this.value;
        if (t === 'revenue') { window.location.href = REVENUE_URL; return; }
        if (t === 'occupancy') { window.location.href = OCCUPANCY_URL; return; }
        applyFilters();
    }

    function currentFilters() {
        return {
            dateFrom: document.getElementById('dateFrom').value,
            dateTo:   document.getElementById('dateTo').value,
            mitra:    document.getElementById('mitraFilter').value,
            branch:   document.getElementById('branchFilter').value,
            service:  document.getElementById('serviceFilter').value,
            status:   document.getElementById('statusSelect').value,
        };
    }

    function applyFilters() {
        const f = currentFilters();
        filteredData = allBookings.filter(item => {
            if (f.dateFrom && (item.date || '') < f.dateFrom) return false;
            if (f.dateTo && (item.date || '') > f.dateTo) return false;
            if (f.mitra && item.mitraName !== f.mitra) return false;
            if (f.branch && item.branchName !== f.branch) return false;
            if (f.service && item.serviceType !== f.service) return false;
            if (f.status) {
                const s = (item.paymentStatus || '').toLowerCase();
                const match = f.status === 'expired' ? EXPIRED_SET.includes(s) : s === f.status;
                if (!match) return false;
            }
            return true;
        });
        currentPage = 1;
        updateStats();
        renderTable();
    }

    function resetFilters() {
        ['dateFrom', 'dateTo', 'mitraFilter', 'branchFilter', 'serviceFilter', 'statusSelect'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('reportType').value = 'booking';
        applyFilters();
    }

    function formatRupiah(v) {
        return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
    }

    function updateStats() {
        const settlement = filteredData.filter(d => (d.paymentStatus || '').toLowerCase() === 'settlement');
        const pending = filteredData.filter(d => (d.paymentStatus || '').toLowerCase() === 'pending');
        const revenue = settlement.reduce((sum, d) => sum + (d.revenue || 0), 0);

        setText('stat1Value', filteredData.length);   setText('stat1Label', 'Total Bookings');
        setText('stat2Value', settlement.length);      setText('stat2Label', 'Settlement (Lunas)');
        setText('stat3Value', formatRupiah(revenue));  setText('stat3Label', 'Revenue (Settlement)');
        setText('stat4Value', pending.length);         setText('stat4Label', 'Pending');
        setText('totalRecords', filteredData.length);
    }

    function setText(id, val) {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    function statusBadge(status) {
        const s = (status || '').toLowerCase();
        const map = {
            settlement: 'bg-green-100 text-green-800',
            pending: 'bg-yellow-100 text-yellow-800',
        };
        const cls = map[s] || 'bg-red-100 text-red-800';
        const label = s ? s.charAt(0).toUpperCase() + s.slice(1) : '-';
        return `<span class="inline-flex px-2 py-1 text-xs font-medium rounded-full ${cls}">${label}</span>`;
    }

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    }

    function renderTable() {
        const body = document.getElementById('tableBody');
        const start = (currentPage - 1) * perPage;
        const pageData = filteredData.slice(start, start + perPage);

        if (pageData.length === 0) {
            body.innerHTML = `<tr><td colspan="8" class="px-3 py-8 text-center text-sm text-gray-400">Tidak ada data untuk filter ini.</td></tr>`;
        } else {
            body.innerHTML = pageData.map(item => `
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-3 py-3 text-sm font-medium text-indigo-600">${esc(item.id)}</td>
                    <td class="px-3 py-3 text-sm text-gray-700">${esc(item.customerName)}</td>
                    <td class="px-3 py-3 text-sm text-gray-700">${esc(item.mitraName)}</td>
                    <td class="px-3 py-3 text-sm text-gray-700">${esc(item.branchName)}</td>
                    <td class="px-3 py-3 text-sm text-gray-700">${esc(item.serviceType)}</td>
                    <td class="px-3 py-3 text-sm text-gray-700">${esc(item.date)}</td>
                    <td class="px-3 py-3 text-sm font-semibold text-gray-900">${formatRupiah(item.revenue)}</td>
                    <td class="px-3 py-3">${statusBadge(item.paymentStatus)}</td>
                </tr>
            `).join('');
        }
        renderPagination();
    }

    function renderPagination() {
        const totalPages = Math.max(1, Math.ceil(filteredData.length / perPage));
        const start = filteredData.length ? (currentPage - 1) * perPage + 1 : 0;
        const end = Math.min(currentPage * perPage, filteredData.length);

        document.getElementById('paginationInfo').textContent =
            `Showing ${start}-${end} of ${filteredData.length} records`;

        document.getElementById('prevBtn').disabled = currentPage === 1;
        document.getElementById('nextBtn').disabled = currentPage >= totalPages;

        let pages = [];
        if (totalPages <= 5) {
            pages = Array.from({ length: totalPages }, (_, i) => i + 1);
        } else if (currentPage <= 3) {
            pages = [1, 2, 3, 4, '...', totalPages];
        } else if (currentPage >= totalPages - 2) {
            pages = [1, '...', totalPages - 3, totalPages - 2, totalPages - 1, totalPages];
        } else {
            pages = [1, '...', currentPage - 1, currentPage, currentPage + 1, '...', totalPages];
        }

        document.getElementById('pageNumbers').innerHTML = pages.map(p => {
            if (p === '...') return '<span class="px-3 py-1.5 text-sm text-gray-500">...</span>';
            const active = p === currentPage;
            const cls = active ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-300 text-gray-700 hover:bg-gray-50';
            return `<button class="px-3 py-1.5 border rounded text-sm font-medium transition-colors ${cls}" onclick="goToPage(${p})">${p}</button>`;
        }).join('');
    }

    function goToPage(page) {
        currentPage = page;
        renderTable();
    }

    function downloadReport(format) {
        const f = currentFilters();
        const params = new URLSearchParams({ format });
        Object.entries(f).forEach(([k, v]) => { if (v) params.append(k, v); });
        window.location.href = EXPORT_URL + '?' + params.toString();
    }
</script>
@endsection