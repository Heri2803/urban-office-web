<!-- Modal Overlay -->
<div id="maintenanceModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[9999] flex items-center justify-center px-3 py-4 sm:px-4 sm:py-6" style="display: none;">
    <!-- Modal Container (Kompak & Ramping) -->
    <div class="bg-white rounded-2xl shadow-2xl max-w-[340px] sm:max-w-md w-full max-h-[90vh] overflow-y-auto transform transition-all duration-300 scale-95 opacity-0 relative" id="modalContent">
        <!-- Close Button -->
        <button type="button" onclick="closeMaintenanceModal()" class="absolute top-2.5 right-2.5 sm:top-3 sm:right-3 text-white/80 hover:text-white bg-black/20 hover:bg-black/30 rounded-full p-1 sm:p-1.5 transition-colors z-20" aria-label="Tutup Modal">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>

        <!-- Header dengan Gradient Oranye Urban Office -->
        <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 px-4 pt-5 pb-4 sm:px-6 sm:pt-6 sm:pb-5 text-center rounded-t-2xl relative overflow-hidden">
            <!-- Background Decorative Circles -->
            <div class="absolute -top-8 -right-8 w-28 h-28 rounded-full bg-white/10 pointer-events-none"></div>
            <div class="absolute -bottom-6 -left-6 w-24 h-24 rounded-full bg-white/10 pointer-events-none"></div>

            <!-- Icon Maintenance (Diperbesar Seperti Awal) -->
            <div class="inline-flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 bg-white rounded-2xl mb-2 sm:mb-2.5 shadow-xl shadow-orange-950/20 relative">
                <svg class="w-7 h-7 sm:w-8 sm:h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span class="absolute -top-1 -right-1 flex h-3 w-3 sm:h-3.5 sm:w-3.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-300 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 sm:h-3.5 sm:w-3.5 bg-amber-400"></span>
                </span>
            </div>

            <!-- Judul Utama -->
            <h2 id="maintenanceModalTitle" class="text-base sm:text-lg md:text-xl font-extrabold text-white tracking-tight leading-snug">
                Sedang Dalam Pemeliharaan
            </h2>
        </div>

        <!-- Content Body -->
        <div class="px-4 py-3.5 sm:px-5 sm:py-4">
            <!-- Pesan Utama -->
            <div class="text-center mb-3">
                <p id="maintenanceModalMessage" class="text-gray-600 leading-relaxed text-xs sm:text-sm">
                    Fitur ini sedang dalam proses pemeliharaan berkala untuk menghadirkan pengalaman pengguna yang lebih baik. Kami akan segera kembali online.
                </p>
            </div>

            <!-- Estimasi Selesai (Jika Ada) -->
            <div id="maintenanceModalEstimateWrapper" class="mb-3.5 hidden">
                <div class="bg-orange-50 border border-orange-200/80 rounded-xl p-2 sm:p-2.5 flex items-center justify-center gap-1.5 text-[11px] sm:text-xs text-orange-800">
                    <svg class="w-3.5 h-3.5 text-orange-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="font-medium">Estimasi selesai:</span>
                    <span id="maintenanceModalEstimate" class="font-bold text-orange-950">Segera</span>
                </div>
            </div>

            <!-- Tombol Aksi Sejajar (Grid 2 Kolom) Baik di Mobile maupun Desktop -->
            <div class="grid grid-cols-2 gap-2 sm:gap-2.5 pt-0.5">
                <!-- Tutup / Kembali Button -->
                <button type="button" onclick="closeMaintenanceModal()" class="w-full flex items-center justify-center py-2 px-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-xl transition-colors duration-200 text-xs sm:text-sm">
                    Tutup
                </button>

                <!-- WhatsApp Support Button -->
                <a id="maintenanceModalWaBtn" href="https://wa.me/628123456789?text=Halo%20Urban%20Office%2C%20saya%20ingin%20menanyakan%20mengenai%20fitur%20yang%20sedang%20maintenance." target="_blank" class="w-full flex items-center justify-center gap-1.5 py-2 px-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-medium rounded-xl transition-all duration-200 shadow-sm hover:shadow-md text-xs sm:text-sm group">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 fill-current transition-transform group-hover:scale-110 flex-shrink-0" viewBox="0 0 24 24">
                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                    </svg>
                    <span class="truncate">Hubungi CS</span>
                </a>
            </div>
        </div>

        <!-- Footer (Lebih Tipis) -->
        <div class="bg-gray-50 px-4 py-2 sm:py-2.5 text-center border-t border-gray-100 rounded-b-2xl">
            <p class="text-[10px] sm:text-xs text-gray-400">
                Terima kasih atas kesabaran Anda 🙏
            </p>
        </div>
    </div>
</div>

{{-- Indikator Floating Khusus Tester yang Melakukan Bypass --}}
@if($maintenanceBypassActive ?? false)
<div id="maintenanceBypassFloatingPill" class="fixed bottom-5 right-5 z-[9990] flex items-center gap-2.5 bg-gradient-to-r from-amber-600 to-orange-600 text-white px-4 py-2.5 rounded-full shadow-2xl border border-amber-300/40 text-xs font-medium tracking-wide">
    <span class="flex h-2.5 w-2.5 relative">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-white"></span>
    </span>
    <span class="font-bold">Mode Bypass Maintenance:</span>
    <span class="bg-black/20 px-2 py-0.5 rounded-md">{{ $maintenanceBypassFeature['name'] ?? 'Tester Mode' }}</span>
    <button type="button" onclick="document.getElementById('maintenanceBypassFloatingPill').style.display='none'" class="ml-1 text-white/80 hover:text-white text-base leading-none focus:outline-none" title="Sembunyikan badge">&times;</button>
</div>
@endif

<script>
window.openMaintenanceModal = function(options = {}) {
    const modal = document.getElementById('maintenanceModal');
    const content = document.getElementById('modalContent');
    
    if (!modal || !content) return;

    // Normalisasi parameter jika dikirim sebagai string
    if (typeof options === 'string') {
        options = { message: options };
    }

    // Elemen Modal
    const titleEl = document.getElementById('maintenanceModalTitle');
    const subtitleEl = document.getElementById('maintenanceModalSubtitle');
    const badgeEl = document.getElementById('maintenanceModalBadge');
    const badgeWrapper = document.getElementById('maintenanceModalBadgeWrapper');
    const messageEl = document.getElementById('maintenanceModalMessage');
    const estimateWrapper = document.getElementById('maintenanceModalEstimateWrapper');
    const estimateEl = document.getElementById('maintenanceModalEstimate');
    const waBtn = document.getElementById('maintenanceModalWaBtn');

    // Update Data Dinamis
    if (options.title && titleEl) {
        titleEl.textContent = options.title;
    }
    if (options.subtitle && subtitleEl) {
        subtitleEl.textContent = options.subtitle;
    }
    if (options.feature_name || options.featureName) {
        const feat = options.feature_name || options.featureName;
        if (badgeEl) badgeEl.textContent = feat;
        if (badgeWrapper) badgeWrapper.classList.remove('hidden');
    }
    if (options.message && messageEl) {
        messageEl.textContent = options.message;
    }

    // Estimasi Selesai
    const est = options.estimated_time || options.estimatedTime;
    if (est && estimateWrapper && estimateEl) {
        estimateEl.textContent = est;
        estimateWrapper.classList.remove('hidden');
    } else if (estimateWrapper) {
        estimateWrapper.classList.add('hidden');
    }

    // Link WhatsApp
    const waNumber = options.contact_wa || options.contactWa || '{{ config('maintenance.default_contact_wa', '628123456789') }}';
    if (waBtn && waNumber) {
        const featName = options.feature_name || options.featureName || 'fitur';
        const msg = encodeURIComponent(`Halo Urban Office, saya ingin menanyakan mengenai informasi pemeliharaan pada ${featName}.`);
        waBtn.href = `https://wa.me/${waNumber}?text=${msg}`;
    }

    // Tampilkan Modal
    modal.style.display = 'flex';
    modal.classList.remove('hidden');
    
    // Animasi muncul
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
    
    // Kunci scroll halaman
    document.body.style.overflow = 'hidden';
};

window.closeMaintenanceModal = function() {
    const modal = document.getElementById('maintenanceModal');
    const content = document.getElementById('modalContent');
    
    if (!modal || !content) return;

    content.classList.add('scale-95', 'opacity-0');
    content.classList.remove('scale-100', 'opacity-100');
    
    setTimeout(() => {
        modal.style.display = 'none';
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }, 250);
};

// Event listener untuk klik backdrop luar
document.getElementById('maintenanceModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeMaintenanceModal();
    }
});

// Event listener tombol ESC keyboard
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('maintenanceModal');
        if (modal && modal.style.display !== 'none' && !modal.classList.contains('hidden')) {
            closeMaintenanceModal();
        }
    }
});
</script>

{{-- Auto-Trigger Pop Up Jika Ada Flash Session atau Query Param maintenance --}}
@php
    $blockedData = session('maintenance_blocked');
    if (!$blockedData && request()->has('maintenance')) {
        $featKey = request()->get('maintenance');
        $featConfig = config("maintenance.features.{$featKey}");
        if ($featConfig) {
            $blockedData = [
                'feature_key'    => $featKey,
                'feature_name'   => $featConfig['name'] ?? 'Fitur Aplikasi',
                'title'          => $featConfig['title'] ?? 'Sedang Dalam Pemeliharaan',
                'message'        => $featConfig['message'] ?? 'Fitur ini sedang dalam pemeliharaan berkala untuk peningkatan kualitas layanan.',
                'estimated_time' => $featConfig['estimated_time'] ?? null,
                'contact_wa'     => $featConfig['contact_wa'] ?? config('maintenance.default_contact_wa', '628123456789'),
            ];
        }
    }
@endphp

@if($blockedData)
<script>
(function() {
    function fireMaintenanceModal() {
        try {
            const maintenanceBlockedData = @json($blockedData);
            if (typeof window.openMaintenanceModal === 'function' && maintenanceBlockedData) {
                window.openMaintenanceModal(maintenanceBlockedData);

                // Bersihkan query param dari URL browser agar URL tetap bersih
                if (window.history && window.history.replaceState && window.location.search.includes('maintenance=')) {
                    const cleanUrl = new URL(window.location.href);
                    cleanUrl.searchParams.delete('maintenance');
                    window.history.replaceState({}, document.title, cleanUrl.pathname + (cleanUrl.search ? cleanUrl.search : '') + cleanUrl.hash);
                }
            }
        } catch (e) {
            console.error('[Urban Office] Gagal memicu popup maintenance:', e);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fireMaintenanceModal);
    } else {
        fireMaintenanceModal();
    }

    // Fallback timer untuk memastikan rendering modal selesai sempurna
    setTimeout(fireMaintenanceModal, 100);
    setTimeout(fireMaintenanceModal, 300);
})();
</script>
@endif