@extends('layouts.admin')
@section('title', 'Manajemen Addendum')

@section('content')
<div class="space-y-6" x-data="addendumManager()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Manajemen Addendum</h1>
            <p class="text-gray-500 text-sm mt-1">Kelola perpanjangan dan perubahan kontrak Virtual Office maupun Private Office</p>
        </div>
        <a href="{{ route('admin.contracts.index', ['service' => $activeTab, 'tab' => $activeTab]) }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-200 text-gray-600 text-sm rounded-lg hover:bg-gray-50 transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            Ke Manajemen Kontrak
        </a>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <nav class="flex px-3 sm:px-6 -mb-px overflow-x-auto" aria-label="Jenis layanan">
            <a href="{{ route('admin.addendums.index', ['service' => 'vo', 'tab' => 'vo']) }}"
               class="inline-flex items-center gap-2 px-4 py-4 border-b-2 text-sm font-semibold whitespace-nowrap {{ $activeTab === 'vo' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                <i class="far fa-building"></i> Virtual Office
            </a>
            <a href="{{ route('admin.addendums.index', ['service' => 'po', 'tab' => 'po']) }}"
               class="inline-flex items-center gap-2 px-4 py-4 border-b-2 text-sm font-semibold whitespace-nowrap {{ $activeTab === 'po' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                <i class="fas fa-house"></i> Private Office
            </a>
        </nav>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl flex items-center gap-2">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl flex items-center gap-2">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('error') }}
    </div>
    @endif

    @if($activeTab === 'vo')
        @include('layouts.admin.components.addendum-vo-list')
    @else
        @include('layouts.admin.components.addendum-po-list')
    @endif

</div>
@endsection

@push('modals')
@include('layouts.admin.components.modal-contract-ematerai')
@endpush

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('addendumManager', () => ({
            async terminateAddendum(addendumId) {
                const reason = prompt('Alasan pembatalan Addendum ini:');
                if (reason === null) return;

                if (!reason.trim()) {
                    this.showToast('Alasan pembatalan wajib diisi', 'error');
                    return;
                }

                try {
                    const response = await fetch(`/admin/addendums/${addendumId}/terminate`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ reason }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || 'Gagal membatalkan addendum');
                    }

                    this.showToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 1000);

                } catch (error) {
                    console.error('Error terminating addendum:', error);
                    this.showToast(error.message || 'Terjadi kesalahan', 'error');
                }
            },

            showToast(message, type = 'success') {
                if (window.showToast) {
                    window.showToast(message, type);
                    return;
                }
                const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
                const toast = document.createElement('div');
                toast.className = `fixed top-6 right-6 ${bgColor} text-white px-4 py-2 rounded-lg shadow-lg z-50 transition-opacity`;
                toast.textContent = message;
                document.body.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            },
        }));
    });
</script>
@endpush
