@php
    $popupBanner = isset($banners) ? $banners->first() : null;
    $popupHasDiscount = $popupBanner && (float) ($popupBanner->discount_amount ?? 0) > 0;
    $popupDiscountLabel = '';
    if ($popupHasDiscount) {
        $popupDiscountLabel = $popupBanner->discount_type === 'percentage'
            ? 'Diskon ' . rtrim(rtrim(number_format((float) $popupBanner->discount_amount, 2, '.', ''), '0'), '.') . '%'
            : 'Diskon Rp ' . number_format((float) $popupBanner->discount_amount, 0, ',', '.');
    }
    $popupEndDate = $popupBanner && $popupBanner->end_date
        ? $popupBanner->end_date->copy()->endOfDay()->toIso8601String()
        : now()->endOfMonth()->toIso8601String();
@endphp

@if($popupBanner)
<!-- Modal Overlay Promo -->
<div id="promoModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[9999] flex items-center justify-center px-4 py-6" style="display: none;">
    <!-- Modal Container -->
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full transform transition-all duration-300 scale-95 opacity-0 overflow-hidden relative" id="promoContent">
        <!-- Close Button -->
        <button onclick="closePromoModal()" class="absolute top-4 right-4 text-white hover:text-gray-200 transition-colors z-10 bg-black/40 rounded-full p-1">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>

        @if($popupBanner->image_url)
            <div class="relative w-full bg-gray-100 overflow-hidden" style="padding-bottom: 56.25%;">
                <img src="{{ $popupBanner->image_url }}" alt="{{ $popupBanner->name }}" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute top-4 left-4">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-yellow-400 text-orange-900 shadow-lg animate-pulse">
                        🔥 PROMO SPESIAL
                    </span>
                </div>
            </div>
        @else
            <!-- Header fallback bila banner belum punya gambar -->
            <div class="relative bg-gradient-to-br from-orange-500 via-orange-600 to-red-600 px-6 py-10 text-center">
                <div class="absolute top-4 left-4">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-yellow-400 text-orange-900 shadow-lg animate-pulse">
                        🔥 PROMO SPESIAL
                    </span>
                </div>

                <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full mb-3 shadow-xl">
                    <svg class="w-10 h-10 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>

                <h2 class="text-2xl sm:text-3xl font-bold text-white mb-1">{{ $popupDiscountLabel ?: $popupBanner->name }}</h2>
                @if($popupDiscountLabel)
                    <p class="text-orange-100 text-sm">{{ $popupBanner->name }}</p>
                @endif
            </div>
        @endif

        <!-- Content -->
        <div class="px-6 py-6">
            <div class="text-center mb-4">
                <h3 class="text-xl font-bold text-gray-800 mb-2">{{ $popupBanner->name }}</h3>
                @if($popupBanner->description)
                    <p class="text-gray-600 leading-relaxed text-sm mb-3">{{ $popupBanner->description }}</p>
                @endif
                @if($popupHasDiscount && $popupBanner->code)
                    <div class="inline-flex items-center gap-2 bg-orange-50 border border-orange-200 rounded-lg px-3 py-1.5 text-xs">
                        <span class="text-orange-700 font-medium">Kode Promo:</span>
                        <span class="font-mono font-bold text-orange-900 tracking-wider">{{ $popupBanner->code }}</span>
                        @if($popupDiscountLabel)
                            <span class="bg-orange-500 text-white px-2 py-0.5 rounded font-semibold">{{ $popupDiscountLabel }}</span>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Countdown Timer -->
            <div class="bg-red-50 border-2 border-red-200 rounded-lg p-3 mb-5 text-center">
                <p class="text-xs text-red-600 font-semibold mb-1">⏰ PROMO BERAKHIR DALAM:</p>
                <div class="flex justify-center gap-2 text-red-700">
                    <div class="bg-white px-3 py-1 rounded shadow">
                        <span class="text-lg font-bold" id="days">00</span>
                        <p class="text-xs">Hari</p>
                    </div>
                    <div class="bg-white px-3 py-1 rounded shadow">
                        <span class="text-lg font-bold" id="hours">00</span>
                        <p class="text-xs">Jam</p>
                    </div>
                    <div class="bg-white px-3 py-1 rounded shadow">
                        <span class="text-lg font-bold" id="minutes">00</span>
                        <p class="text-xs">Menit</p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('dashboard.booking') }}" class="flex-1 inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Sewa Sekarang
                </a>
                <button onclick="closePromoModal()" class="flex-1 px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-lg transition-colors duration-200">
                    Nanti Saja
                </button>
            </div>

            <!-- Checkbox "Jangan tampilkan lagi hari ini" -->
            <div class="mt-4 text-center">
                <label class="inline-flex items-center cursor-pointer text-sm text-gray-600 hover:text-gray-800">
                    <input type="checkbox" id="dontShowToday" class="rounded border-gray-300 text-orange-500 focus:ring-orange-500 mr-2">
                    <span>Jangan tampilkan lagi hari ini</span>
                </label>
            </div>
        </div>
    </div>
</div>

<script>
// ========== KONFIGURASI ==========
const PROMO_CONFIG = {
    // Interval tampil ulang (dalam menit)
    showInterval: 5, // Tampil lagi setiap 5 menit
    
    // Target halaman (path yang akan menampilkan modal)
    targetPages: [
        '/dashboard/home',
        '/dashboard',
    ],
    
    // Countdown end date dinamis dari database
    promoEndDate: @json($popupEndDate),
    
    debugMode: false
};

// ========== FUNGSI UTAMA ==========
function openPromoModal() {
    const modal = document.getElementById('promoModal');
    const content = document.getElementById('promoContent');
    
    if (!modal || !content) return;
    
    // Show modal
    modal.style.display = 'flex';
    
    // Trigger animation
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
    
    // Prevent body scroll
    document.body.style.overflow = 'hidden';
    
    // Update timestamp terakhir ditampilkan
    localStorage.setItem('promoLastShown', Date.now());
}

function closePromoModal() {
    const modal = document.getElementById('promoModal');
    const content = document.getElementById('promoContent');
    const dontShowCheckbox = document.getElementById('dontShowToday');
    
    if (!modal || !content) return;
    
    // Cek checkbox "Jangan tampilkan lagi hari ini"
    if (dontShowCheckbox && dontShowCheckbox.checked) {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        tomorrow.setHours(0, 0, 0, 0);
        localStorage.setItem('promoDontShowUntil', tomorrow.getTime());
    }
    
    // Trigger close animation
    content.classList.add('scale-95', 'opacity-0');
    content.classList.remove('scale-100', 'opacity-100');
    
    setTimeout(() => {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }, 300);
}

// Cek apakah modal harus ditampilkan
function shouldShowPromoModal() {
    const currentPath = window.location.pathname;
    
    // 1. Cek apakah di halaman target
    const isTargetPage = PROMO_CONFIG.targetPages.some(page => currentPath === page || currentPath.includes(page));
    
    if (PROMO_CONFIG.debugMode) {
        console.log('Is Target Page:', isTargetPage);
    }
    
    if (!isTargetPage) {
        if (PROMO_CONFIG.debugMode) console.log('❌ Bukan halaman target');
        return false;
    }
    
    // 2. Cek "jangan tampilkan hari ini"
    const dontShowUntil = localStorage.getItem('promoDontShowUntil');
    if (dontShowUntil && Date.now() < parseInt(dontShowUntil)) {
        if (PROMO_CONFIG.debugMode) console.log('❌ User memilih "jangan tampilkan hari ini"');
        return false;
    }
    
    // 3. Cek interval waktu
    const lastShown = localStorage.getItem('promoLastShown');
    if (lastShown) {
        const minutesSinceLastShown = (Date.now() - parseInt(lastShown)) / (1000 * 60);
        if (PROMO_CONFIG.debugMode) {
            console.log('Minutes since last shown:', minutesSinceLastShown.toFixed(2));
        }
        if (minutesSinceLastShown < PROMO_CONFIG.showInterval) {
            if (PROMO_CONFIG.debugMode) console.log('❌ Belum waktunya tampil lagi');
            return false;
        }
    }
    
    if (PROMO_CONFIG.debugMode) console.log('✅ Modal akan ditampilkan!');
    return true;
}

// Countdown Timer
function updateCountdown() {
    const endDate = new Date(PROMO_CONFIG.promoEndDate).getTime();
    const now = new Date().getTime();
    const distance = endDate - now;
    
    if (distance < 0) {
        document.getElementById('days').textContent = '00';
        document.getElementById('hours').textContent = '00';
        document.getElementById('minutes').textContent = '00';
        return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    
    document.getElementById('days').textContent = String(days).padStart(2, '0');
    document.getElementById('hours').textContent = String(hours).padStart(2, '0');
    document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
}

// ========== INISIALISASI ==========
document.addEventListener('DOMContentLoaded', function() {
    // Tampilkan modal jika memenuhi kondisi
    if (shouldShowPromoModal()) {
        // Delay 2 detik setelah halaman load
        setTimeout(() => {
            openPromoModal();
        }, 2000);
    }
    
    // Update countdown setiap detik
    updateCountdown();
    setInterval(updateCountdown, 1000);
});

// Close modal ketika klik di luar
document.getElementById('promoModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closePromoModal();
    }
});

// Close modal dengan ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('promoModal');
        if (modal && modal.style.display === 'flex') {
            closePromoModal();
        }
    }
});

// ========== FUNGSI TAMBAHAN ==========
// Reset promo (untuk testing - hapus di production)
function resetPromoModal() {
    localStorage.removeItem('promoLastShown');
    localStorage.removeItem('promoDontShowUntil');
    console.log('Promo modal reset! Refresh halaman untuk melihat modal lagi.');
}

// Panggil di console untuk testing: resetPromoModal()
</script>

<style>
/* Animasi pulse untuk badge */
@keyframes pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.05);
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
</style>
@endif