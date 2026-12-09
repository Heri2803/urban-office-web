@extends('layouts.app')

@section('content')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>

{{-- Style terisolasi & independen: memastikan modal selalu di atas bottom-nav mobile
     dan menjaga tinggi viewport tetap terkunci agar continuous scroll PDF bekerja presisi --}}
<style>
    @media (max-width: 767px) {
        #contract-wrapper {
            padding-bottom: 4rem !important;
        }
        .contract-modal-overlay {
            z-index: 10005 !important;
            padding: 0.5rem 0.5rem 4.75rem 0.5rem !important;
        }
        .contract-sign-overlay {
            z-index: 10010 !important;
            padding: 0.5rem 0.5rem 4.75rem 0.5rem !important;
        }
        .pdf-preview-panel {
            height: 75vh !important;
            max-height: 75vh !important;
            width: 96vw !important;
            max-width: 96vw !important;
        }
        .installments-modal-panel {
            max-height: 75vh !important;
            width: 96vw !important;
            max-width: 96vw !important;
        }
        .sign-modal-panel {
            max-height: 80vh !important;
            width: 96vw !important;
            max-width: 96vw !important;
            overflow-y: auto !important;
        }
    }
    @media (min-width: 768px) {
        .contract-modal-overlay {
            z-index: 10005 !important;
            padding: 1.5rem !important;
        }
        .contract-sign-overlay {
            z-index: 10010 !important;
            padding: 1.5rem !important;
        }
        .pdf-preview-panel {
            height: 88vh !important;
            max-height: 88vh !important;
            width: 100% !important;
            max-width: 56rem !important;
        }
        .installments-modal-panel {
            max-height: 85vh !important;
            width: 100% !important;
            max-width: 32rem !important;
        }
        .sign-modal-panel {
            width: 100% !important;
            max-width: 28rem !important;
        }
    }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

let _rawPdfDoc = null;
let _renderAbortFlag = false;

document.addEventListener('alpine:init', () => {
    Alpine.data('contractData', () => ({
        allContracts: @json($contractsData),
        filterStatus: '',
        service: @json($service ?? 'vo'),
        showInstallmentsModal: false,
        activeInstallmentsContract: null,
        payingInstallmentId: null,
        installmentMessage: '',

        formatCurrency(val) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
        },

        openInstallmentsModal(contract) {
            this.activeInstallmentsContract = contract;
            this.showInstallmentsModal = true;
            this.installmentMessage = '';
        },

        closeInstallmentsModal() {
            this.showInstallmentsModal = false;
            this.activeInstallmentsContract = null;
            this.payingInstallmentId = null;
            this.installmentMessage = '';
        },

        async payInstallment(installmentId) {
            this.payingInstallmentId = installmentId;
            this.installmentMessage = 'Menyiapkan pembayaran...';
            try {
                const res = await fetch(`/private-office/installments/${installmentId}/pay`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                let data;
                const contentType = res.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    data = await res.json();
                } else {
                    throw new Error('Respon server tidak valid (' + res.status + '). Silakan muat ulang halaman.');
                }
                if (!res.ok) throw new Error(data.message || 'Pembayaran belum dapat diproses');
                if (data.settled) {
                    this.installmentMessage = 'Pembayaran terverifikasi dan telah Lunas! Memperbarui halaman...';
                    setTimeout(() => location.reload(), 1000);
                    return;
                }
                if (data.manual && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (window.snap && data.snap_token) {
                    window.snap.pay(data.snap_token, {
                        onSuccess: () => location.reload(),
                        onPending: () => location.reload(),
                        onError: () => {
                            this.installmentMessage = 'Pembayaran belum berhasil. Silakan coba lagi.';
                            this.payingInstallmentId = null;
                        },
                        onClose: () => {
                            this.payingInstallmentId = null;
                        }
                    });
                } else {
                    window.location.reload();
                }
            } catch (err) {
                this.installmentMessage = err.message || 'Terjadi kesalahan saat memproses pembayaran.';
                this.payingInstallmentId = null;
            }
        },

        async syncInstallment(installmentId) {
            this.payingInstallmentId = installmentId;
            this.installmentMessage = 'Memeriksa status pembayaran ke payment gateway...';
            try {
                const res = await fetch(`/private-office/installments/${installmentId}/sync`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal memeriksa status');
                if (data.settled) {
                    this.installmentMessage = 'Pembayaran terverifikasi lunas! Memperbarui halaman...';
                    setTimeout(() => location.reload(), 1000);
                } else {
                    this.installmentMessage = data.message || 'Pembayaran belum terkonfirmasi di Midtrans.';
                    this.payingInstallmentId = null;
                }
            } catch (err) {
                this.installmentMessage = err.message || 'Terjadi kesalahan saat memeriksa status.';
                this.payingInstallmentId = null;
            }
        },

        // ===== Signature pad =====
        showSignModal: false,
        signUrl: '',
        signLabel: '',
        signing: false,
        hasDrawn: false,
        _ctx: null,
        _drawing: false,

        // ===== PDF Preview (Continuous Scroll via PDF.js) =====
        showPreviewModal: false,
        previewLoading: false,
        previewError: '',
        previewTitle: '',
        previewPageNum: 1,
        previewTotalPages: 0,
        previewScale: 1.1,
        activeContractForPreview: null,

        isReSigning: false,

        openSignModal(url, label, isReSign = false) {
            this.signUrl   = url;
            this.signLabel = label || 'Dokumen';
            this.isReSigning = !!isReSign;
            this.hasDrawn  = false;
            this.showSignModal = true;
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.setupCanvas());
        },

        closeSignModal() {
            this.showSignModal = false;
            this.signUrl = '';
            this.isReSigning = false;
            document.body.style.overflow = '';
        },

        proceedToSignFromPreview() {
            if (!this.activeContractForPreview) return;
            const signUrl = this.activeContractForPreview.sign_url;
            const signLabel = this.activeContractForPreview.contract_number || this.activeContractForPreview.number || ('Dokumen #' + this.activeContractForPreview.id);
            const isReSigning = !!this.activeContractForPreview.is_signed;
            this.closePreviewModal();
            this.openSignModal(signUrl, signLabel, isReSigning);
        },

        setupCanvas() {
            const canvas = this.$refs.sigCanvas;
            if (!canvas) return;
            const rect  = canvas.getBoundingClientRect();
            if (rect.width === 0) {
                requestAnimationFrame(() => this.setupCanvas());
                return;
            }
            const ratio = window.devicePixelRatio || 1;
            canvas.width  = rect.width  * ratio;
            canvas.height = rect.height * ratio;
            const ctx = canvas.getContext('2d');
            ctx.scale(ratio, ratio);
            ctx.lineWidth   = 2;
            ctx.lineCap     = 'round';
            ctx.strokeStyle = '#111827';
            ctx.fillStyle   = '#ffffff';
            ctx.fillRect(0, 0, rect.width, rect.height);
            this._ctx = ctx;
            this._drawing = false;

            const pos = (e) => {
                const r = canvas.getBoundingClientRect();
                const p = e.touches ? e.touches[0] : e;
                return { x: p.clientX - r.left, y: p.clientY - r.top };
            };
            const start = (e) => { e.preventDefault(); this._drawing = true; const c = pos(e); ctx.beginPath(); ctx.moveTo(c.x, c.y); };
            const move  = (e) => { if (!this._drawing) return; e.preventDefault(); const c = pos(e); ctx.lineTo(c.x, c.y); ctx.stroke(); this.hasDrawn = true; };
            const end   = () => { this._drawing = false; };

            canvas.onmousedown  = start; canvas.onmousemove  = move; canvas.onmouseup = end; canvas.onmouseleave = end;
            canvas.ontouchstart = start; canvas.ontouchmove  = move; canvas.ontouchend = end;
        },

        clearSignature() {
            const canvas = this.$refs.sigCanvas;
            if (!canvas || !this._ctx) return;
            const rect = canvas.getBoundingClientRect();
            this._ctx.fillStyle = '#ffffff';
            this._ctx.fillRect(0, 0, rect.width, rect.height);
            this.hasDrawn = false;
        },

        async submitSignature() {
            if (!this.hasDrawn) { alert('Silakan bubuhkan tanda tangan terlebih dahulu.'); return; }
            if (this.signing) return;
            this.signing = true;
            try {
                const dataUrl = this.$refs.sigCanvas.toDataURL('image/png');
                const res = await fetch(this.signUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ signature: dataUrl }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal menandatangani dokumen.');
                window.location.reload();
            } catch (e) {
                alert(e.message || 'Terjadi kesalahan.');
                this.signing = false;
            }
        },

        // ===== PDF.js Continuous Scroll Methods =====
        calculateInitialScale(page) {
            const defaultViewport = page.getViewport({ scale: 1.0 });
            const w = window.innerWidth;
            if (w > 1024) {
                // Desktop: proporsional & nyaman dibaca (sekitar 85%)
                return 0.85;
            } else if (w > 640) {
                // Tablet: sekitar 68%
                return 0.68;
            } else {
                // Mobile (HP): perkecil agar tampilan dokumen terlihat utuh, rapi, dan proporsional di layar HP
                const availableWidth = Math.max(180, w - 52);
                const fitScale = (availableWidth / defaultViewport.width) * 0.82;
                return Math.min(Math.max(fitScale, 0.35), 0.50);
            }
        },

        async openPreviewModal(contract) {
            this.activeContractForPreview = contract;
            this.previewTitle = contract.contract_number || contract.number || ('Dokumen #' + contract.id);
            this.showPreviewModal = true;
            this.previewLoading = true;
            this.previewError = '';
            _rawPdfDoc = null;
            _renderAbortFlag = false;
            this.previewPageNum = 1;
            this.previewTotalPages = 0;

            document.body.style.overflow = 'hidden';

            this.$nextTick(async () => {
                try {
                    if (!window.pdfjsLib) {
                        throw new Error('Pustaka viewer belum selesai dimuat. Silakan periksa koneksi internet Anda.');
                    }
                    const loadingTask = pdfjsLib.getDocument({
                        url: contract.preview_url,
                        withCredentials: true
                    });
                    _rawPdfDoc = await loadingTask.promise;
                    this.previewTotalPages = _rawPdfDoc.numPages;

                    const firstPage = await _rawPdfDoc.getPage(1);
                    this.previewScale = Math.round(this.calculateInitialScale(firstPage) * 100) / 100;

                    this.setupScrollObserver();
                    await this.renderAllPages();
                } catch (err) {
                    console.error('Failed to load PDF via PDF.js', err);
                    this.previewLoading = false;
                    this.previewError = 'Gagal memuat pratinjau dokumen: ' + (err.message || 'Terjadi kesalahan.');
                }
            });
        },

        closePreviewModal() {
            _renderAbortFlag = true;
            if (_rawPdfDoc) {
                try { _rawPdfDoc.destroy(); } catch(e) {}
                _rawPdfDoc = null;
            }
            if (this.$refs.pdfPagesContainer) {
                this.$refs.pdfPagesContainer.innerHTML = '';
            }
            this.showPreviewModal = false;
            this.activeContractForPreview = null;
            document.body.style.overflow = '';
        },

        async renderAllPages() {
            if (!_rawPdfDoc) return;
            const container = this.$refs.pdfPagesContainer;
            if (!container) return;

            _renderAbortFlag = true;
            await new Promise(r => setTimeout(r, 20));
            _renderAbortFlag = false;

            container.innerHTML = '';
            const numPages = _rawPdfDoc.numPages;
            this.previewTotalPages = numPages;

            // HiDPI / Retina output scale (minimal 2.0 agar teks & garis selalu tajam bebas pecah piksel)
            const outputScale = Math.min(Math.max(window.devicePixelRatio || 1, 2), 3);

            for (let i = 1; i <= numPages; i++) {
                if (_renderAbortFlag || !this.showPreviewModal) break;

                const pageWrapper = document.createElement('div');
                pageWrapper.className = 'relative shadow-xl rounded-sm overflow-hidden bg-white mb-6 max-w-full';
                pageWrapper.id = `pdf-page-${i}`;
                pageWrapper.dataset.page = i;

                const canvas = document.createElement('canvas');
                canvas.style.display = 'block';
                canvas.style.maxWidth = '100%';
                canvas.style.height = 'auto';
                pageWrapper.appendChild(canvas);

                const badge = document.createElement('div');
                badge.className = 'absolute bottom-2 right-2 bg-black/60 text-white text-[10px] font-mono px-2 py-0.5 rounded backdrop-blur-sm pointer-events-none select-none';
                badge.textContent = `Halaman ${i} dari ${numPages}`;
                pageWrapper.appendChild(badge);

                container.appendChild(pageWrapper);

                try {
                    const page = await _rawPdfDoc.getPage(i);
                    const viewport = page.getViewport({ scale: this.previewScale });

                    pageWrapper.style.width = Math.floor(viewport.width) + 'px';

                    // Ukuran buffer internal canvas dikali outputScale untuk ketajaman HiDPI
                    canvas.width = Math.floor(viewport.width * outputScale);
                    canvas.height = Math.floor(viewport.height * outputScale);

                    // Ukuran tampilan CSS tetap proporsional sesuai viewport logis
                    canvas.style.width = Math.floor(viewport.width) + 'px';
                    canvas.style.height = 'auto';

                    const ctx = canvas.getContext('2d');
                    const transform = outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null;

                    await page.render({
                        canvasContext: ctx,
                        viewport: viewport,
                        transform: transform
                    }).promise;
                } catch (e) {
                    if (e && e.name !== 'RenderingCancelledException') {
                        console.warn(`Render page ${i} error`, e);
                    }
                }

                if (i === 1) {
                    this.previewLoading = false;
                }
            }
            this.previewLoading = false;
        },

        setupScrollObserver() {
            const scrollArea = this.$refs.pdfScrollArea;
            if (!scrollArea) return;

            scrollArea.onscroll = () => {
                const pages = scrollArea.querySelectorAll('[data-page]');
                const containerTop = scrollArea.scrollTop;
                const containerMid = containerTop + (scrollArea.clientHeight / 3);

                for (const page of pages) {
                    const top = page.offsetTop - scrollArea.offsetTop;
                    const bottom = top + page.offsetHeight;
                    if (top <= containerMid && bottom >= containerMid) {
                        this.previewPageNum = parseInt(page.dataset.page, 10);
                        break;
                    }
                }
            };
        },

        scrollToPage(pageNum) {
            this.previewPageNum = pageNum;
            const target = document.getElementById(`pdf-page-${pageNum}`);
            const scrollArea = this.$refs.pdfScrollArea;
            if (target && scrollArea) {
                const targetTop = target.offsetTop - scrollArea.offsetTop;
                scrollArea.scrollTo({ top: targetTop - 10, behavior: 'smooth' });
            }
        },

        prevPdfPage() {
            if (this.previewPageNum <= 1 || this.previewLoading) return;
            this.scrollToPage(this.previewPageNum - 1);
        },

        nextPdfPage() {
            if (this.previewPageNum >= this.previewTotalPages || this.previewLoading) return;
            this.scrollToPage(this.previewPageNum + 1);
        },

        async zoomInPdf() {
            if (this.previewScale >= 2.0 || this.previewLoading) return;
            this.previewScale = Math.round((this.previewScale + 0.1) * 100) / 100;
            await this.renderAllPages();
            this.scrollToPage(this.previewPageNum);
        },

        async zoomOutPdf() {
            if (this.previewScale <= 0.35 || this.previewLoading) return;
            this.previewScale = Math.round((this.previewScale - 0.1) * 100) / 100;
            await this.renderAllPages();
            this.scrollToPage(this.previewPageNum);
        },

        handleKeydown(e) {
            if (!this.showPreviewModal) return;
            if (e.key === 'ArrowRight' || e.key === 'PageDown') {
                this.nextPdfPage();
            } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                this.prevPdfPage();
            } else if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P' || e.key === 's' || e.key === 'S')) {
                e.preventDefault();
            }
        },

        get filteredContracts() {
            return this.allContracts.filter(c =>
                this.filterStatus === '' || c.status === this.filterStatus
            );
        },

        resetFilter() { this.filterStatus = ''; },

        statusLabel(status) {
            return ({
                draft:          'Menunggu Pembayaran',
                on_process:     'On Process',
                active:         'Aktif',
                active_renewed: 'Aktif · Diperpanjang',
                scheduled: 'Perpanjangan terjadwal',
                expired:        'Berakhir',
                terminated:     'Dibatalkan',
                renewed:        'Diperpanjang',
            })[status] ?? status;
        },

        statusClass(status) {
            return ({
                draft:          'bg-amber-50 text-amber-700 border border-amber-200',
                on_process:     'bg-blue-50 text-blue-700 border border-blue-200',
                active:         'bg-green-50 text-green-700 border border-green-200',
                active_renewed: 'bg-green-50 text-green-700 border border-green-200',
                scheduled: 'bg-blue-50 text-blue-700 border border-blue-200',
                expired:        'bg-gray-100 text-gray-600 border border-gray-200',
                terminated:     'bg-red-50 text-red-700 border border-red-200',
                renewed:        'bg-blue-50 text-blue-700 border border-blue-200',
            })[status] ?? 'bg-gray-100 text-gray-600 border border-gray-200';
        },

        // Perpanjangan terbaru (untuk menentukan target tombol Perpanjang)
        latestAddendum(c) {
            return (c.addendums || []).find(a => a.is_latest) || null;
        },

        // Bisa diperpanjang?
        // 1. Status kontrak / addendum aktif atau expired.
        // 2. Kontrak harus sudah ditandatangani.
        // 3. Seluruh termin pembayaran wajib sudah lunas.
        // 4. Belum ada addendum yang masih berstatus draft/pending.
        canRenew(c) {
            const la = this.latestAddendum(c);
            const s  = la ? la.status : c.status;
            if (!['active', 'expired'].includes(s)) {
                return false;
            }

            // Wajib sudah ditandatangani
            if (!c.is_signed) {
                return false;
            }

            // Jika memiliki termin pembayaran, seluruh termin wajib sudah lunas
            if (c.installment_total > 0 && c.installment_paid < c.installment_total) {
                return false;
            }

            // Jangan izinkan perpanjang ganda jika addendum terbaru masih berstatus draft atau pending
            if (c.addendums && c.addendums.some(a => ['draft', 'pending'].includes(a.status))) {
                return false;
            }

            return true;
        },

        renewUrl(c) {
            const la = this.latestAddendum(c);
            return la ? la.renew_url : c.renew_url;
        },

        // Sisa hari mendekati habis → tampilkan peringatan
        isExpiringSoon(days) {
            return days !== null && days !== undefined && days <= 30;
        },

        init() {
            const el = document.getElementById('contract-wrapper');
            if (el) {
                el.classList.remove('opacity-0', 'translate-y-6');
                el.classList.add('opacity-100', 'translate-y-0');
            }
            window.addEventListener('keydown', (e) => this.handleKeydown(e));

            // Auto-open modal rincian termin jika URL memuat parameter open_termin
            const urlParams = new URLSearchParams(window.location.search);
            const openTerminId = urlParams.get('open_termin');
            if (openTerminId && Array.isArray(this.allContracts)) {
                const target = this.allContracts.find(c => String(c.id) === String(openTerminId));
                if (target) {
                    this.$nextTick(() => {
                        this.openInstallmentsModal(target);
                    });
                }
            }
        }
    }));
});
</script>

<div class="flex min-h-screen bg-gray-50">
    <div class="flex-1 min-w-0 ml-0 md:ml-60 lg:ml-64 flex flex-col">

        <div>
            @include('layouts.components.invoice')
        </div>

        <div x-data="contractData" id="contract-wrapper"
             class="flex-1 min-w-0 px-3 pt-3 pb-28 sm:px-6 sm:pt-6 md:pb-6 opacity-0 translate-y-6 transition-all duration-500">

            {{-- BANNER VERIFIKASI EMAIL (khusus akun register manual yang belum verifikasi) --}}
            @if(!empty($needsEmailVerificationForContracts))
                <div class="mb-4 max-w-4xl bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs sm:text-sm text-amber-900">
                        <strong class="font-semibold">Verifikasi Email untuk Menampilkan Kontrak Manual:</strong>
                        Akun <strong>{{ auth()->user()->email }}</strong> belum terverifikasi. Jika kontrak Anda dibuat oleh Admin (invoice manual), silakan klik tautan verifikasi di kotak masuk email Anda agar kontrak otomatis tampil di halaman ini.
                        @if (session('status') === 'verification-link-sent')
                            <span class="block mt-1 text-emerald-700 font-semibold">Tautan verifikasi baru berhasil dikirim ke email Anda!</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('verification.send') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg transition cursor-pointer">
                            Kirim Ulang Email
                        </button>
                    </form>
                </div>
            @endif

            {{-- HEADER --}}
            <div class="mb-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 relative max-w-4xl">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Kontrak Saya</h1>
                    <p class="text-sm text-gray-500 mt-0.5">
                        {{ $service === 'po' ? 'Dokumen sewa Private Office, unit ruangan, dan jadwal termin pembayaran.' : 'Dokumen sewa Virtual Office & riwayat perpanjangannya.' }}
                    </p>
                </div>

                {{-- FILTER DROPDOWN (server-side) --}}
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button @click="open = !open"
                        class="flex items-center gap-2 px-3 py-2 bg-white border border-gray-200 rounded-lg text-sm hover:bg-gray-50 transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M7 8h10M11 12h2"/>
                        </svg>
                        Filter
                        @if(request('status'))
                            <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                        @endif
                    </button>

                    <div x-show="open" x-transition x-cloak
                        class="absolute right-0 mt-2 w-56 bg-white border border-gray-200 p-4 rounded-xl shadow-lg z-10">
                        <h4 class="font-semibold text-sm mb-3 text-gray-700">Filter Status</h4>
                        <form method="GET" action="{{ route('customer.contracts.index') }}">
                            <input type="hidden" name="service" value="{{ $service }}">
                            <div class="space-y-2">
                                @php
                                    $filterOptions = $service === 'po'
                                        ? [
                                            'active'     => 'Aktif',
                                            'pending'    => 'Menunggu Pembayaran',
                                            'renewed'    => 'Diperpanjang',
                                            'expired'    => 'Berakhir',
                                            'terminated' => 'Dibatalkan',
                                        ]
                                        : [
                                            'active'     => 'Aktif',
                                            'pending'    => 'Menunggu Pembayaran',
                                            'renewed'    => 'Diperpanjang',
                                            'expired'    => 'Berakhir',
                                            'terminated' => 'Dibatalkan',
                                        ];
                                @endphp
                                @foreach($filterOptions as $value => $label)
                                    <label class="flex items-center gap-2 text-sm cursor-pointer text-gray-700">
                                        <input type="radio" name="status" value="{{ $value }}"
                                            {{ request('status') === $value ? 'checked' : '' }}
                                            class="accent-orange-500"
                                            onchange="this.form.submit()">
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <a href="{{ route('customer.contracts.index', ['service' => $service]) }}"
                               class="mt-4 block w-full text-sm text-gray-500 hover:text-gray-700 text-center">
                                Reset Filter
                            </a>
                        </form>
                    </div>
                </div>
            </div>

            {{-- SERVICE TABS (Pemisah Virtual Office vs Private Office) --}}
            <div class="flex items-center gap-2 mb-6 border-b border-gray-200 max-w-4xl">
                <a href="{{ route('customer.contracts.index', ['service' => 'vo']) }}"
                   class="pb-3 px-3 text-sm font-semibold transition border-b-2 flex items-center gap-2 {{ $service === 'vo' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Virtual Office</span>
                    <span class="px-2 py-0.5 text-xs rounded-full {{ $service === 'vo' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }}">{{ $voCount }}</span>
                </a>

                <a href="{{ route('customer.contracts.index', ['service' => 'po']) }}"
                   class="pb-3 px-3 text-sm font-semibold transition border-b-2 flex items-center gap-2 {{ $service === 'po' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                    <span>Private Office</span>
                    <span class="px-2 py-0.5 text-xs rounded-full {{ $service === 'po' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }}">{{ $poCount }}</span>
                </a>
            </div>

            {{-- STATS --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6 max-w-4xl">
                <div class="bg-white rounded-xl p-3 sm:p-4 border border-gray-100 shadow-xs">
                    <p class="text-[11px] text-gray-400 uppercase tracking-wide font-medium">Total Kontrak</p>
                    <p class="text-xl sm:text-2xl font-bold text-gray-800 mt-1">{{ $stats['total'] }}</p>
                </div>
                <div class="bg-white rounded-xl p-3 sm:p-4 border border-green-100 shadow-xs">
                    <p class="text-[11px] text-green-500 uppercase tracking-wide font-medium">Aktif</p>
                    <p class="text-xl sm:text-2xl font-bold text-green-700 mt-1">{{ $stats['active'] }}</p>
                </div>
                @if($service === 'po')
                    <div class="bg-white rounded-xl p-3 sm:p-4 border border-amber-100 shadow-xs">
                        <p class="text-[11px] text-amber-500 uppercase tracking-wide font-medium">Menunggu Pembayaran</p>
                        <p class="text-xl sm:text-2xl font-bold text-amber-700 mt-1">{{ $stats['pending'] ?? 0 }}</p>
                    </div>
                @else
                    <div class="bg-white rounded-xl p-3 sm:p-4 border border-blue-100 shadow-xs">
                        <p class="text-[11px] text-blue-500 uppercase tracking-wide font-medium">Diperpanjang</p>
                        <p class="text-xl sm:text-2xl font-bold text-blue-700 mt-1">{{ $stats['renewed'] }}</p>
                    </div>
                @endif
                <div class="bg-white rounded-xl p-3 sm:p-4 border border-gray-100 shadow-xs">
                    <p class="text-[11px] text-gray-400 uppercase tracking-wide font-medium">Berakhir / Batal</p>
                    <p class="text-xl sm:text-2xl font-bold text-gray-700 mt-1">{{ $stats['expired'] }}</p>
                </div>
            </div>

            {{-- LIST --}}
            <div class="space-y-3 max-w-4xl">
                @foreach($pendingPreviews ?? [] as $draft)
                    <div x-show="['', 'draft', 'pending'].includes(filterStatus)"
                         class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-white p-4">
                        <div class="min-w-0 space-y-1">
                            <p class="break-words text-sm font-semibold text-gray-900">{{ $draft['contract_number'] }}</p>
                            <p class="text-xs font-semibold text-amber-800">Draf · Menunggu Pembayaran</p>
                            <p class="text-sm text-gray-600">{{ $draft['start_date'] }} – {{ $draft['end_date'] }}</p>
                        </div>
                        <button type="button" @click="openPreviewModal(@js($draft))"
                                class="rounded-md border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                            Pratinjau
                        </button>
                    </div>
                @endforeach
                <template x-for="contract in filteredContracts" :key="contract.id">
                    <div class="bg-white rounded-2xl border border-gray-100 p-3 sm:p-5 hover:shadow-sm transition"
                         :class="isExpiringSoon(contract.remaining_days) && ['active','active_renewed'].includes(contract.display_status) ? 'ring-1 ring-amber-200 border-amber-200' : ''">

                        {{-- Head: nomor + kategori / unit + status --}}
                        <div class="flex justify-between items-start gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-xs sm:text-sm text-gray-800 break-words" x-text="contract.contract_number ?? ('Kontrak #' + contract.id)"></p>
                                
                                {{-- Unit Ruangan Khusus Private Office --}}
                                <template x-if="contract.unit_label">
                                    <p class="text-xs font-semibold text-orange-600 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                        <span x-text="contract.unit_label"></span>
                                        <template x-if="contract.floor">
                                            <span class="text-gray-400 font-normal" x-text="'(Lantai ' + contract.floor + (contract.capacity ? ', ' + contract.capacity + ' pax' : '') + ')'"></span>
                                        </template>
                                    </p>
                                </template>

                                <template x-if="!contract.unit_label">
                                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5" x-text="contract.type"></p>
                                </template>

                                <div class="flex items-center gap-2 flex-wrap mt-1">
                                    {{-- Status tanda tangan --}}
                                    <template x-if="contract.is_signed">
                                        <span class="inline-flex items-center gap-1 text-[10px] text-green-600 font-medium">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            Ditandatangani
                                        </span>
                                    </template>
                                    <template x-if="!contract.is_signed && contract.status !== 'terminated'">
                                        <span class="inline-flex items-center gap-1 text-[10px] text-amber-600 font-medium">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.86l-8.2 14.2A1.9 1.9 0 003.7 21h16.6a1.9 1.9 0 001.64-2.94l-8.3-14.2a1.9 1.9 0 00-3.34 0z"/></svg>
                                            Belum ditandatangani
                                        </span>
                                    </template>

                                    {{-- Badge Termin Khusus Private Office --}}
                                    <template x-if="contract.installment_total > 1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold transition"
                                              :class="contract.installment_paid >= contract.installment_total ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-blue-50 text-blue-700 border border-blue-200'">
                                            <i class="fas fa-calendar-alt text-[9px]" :class="contract.installment_paid >= contract.installment_total ? 'text-emerald-600' : 'text-blue-600'"></i>
                                            <span x-text="contract.installment_paid >= contract.installment_total ? 'Semua Termin Lunas (' + contract.installment_total + '/' + contract.installment_total + ')' : (contract.installment_paid + '/' + contract.installment_total + ' Termin Lunas')"></span>
                                        </span>
                                    </template>
                                </div>

                                {{-- Kategori paket VO (dari service_categories via transaksi) --}}
                                <template x-if="contract.category && !contract.unit_label">
                                    <span class="inline-flex items-center gap-1 mt-2 px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide border border-gray-300 text-gray-600 bg-gray-50">
                                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.9 6.1 6.7.9-4.9 4.6 1.2 6.7L12 17.9 5.9 20.9 7.1 14.2 2.2 9.6l6.7-.9z"/></svg>
                                        <span x-text="contract.category"></span>
                                    </span>
                                </template>
                            </div>
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] sm:text-xs font-semibold"
                                  :class="statusClass(contract.display_status)"
                                  x-text="statusLabel(contract.display_status)"></span>
                        </div>

                        {{-- Dates --}}
                        <div class="grid grid-cols-2 gap-3 mt-4 mb-1 max-w-md">
                            <div>
                                <p class="text-[10px] sm:text-[11px] text-gray-400 uppercase tracking-wide">Mulai</p>
                                <p class="text-xs sm:text-sm font-medium text-gray-700" x-text="contract.start_date"></p>
                            </div>
                            <div>
                                <p class="text-[10px] sm:text-[11px] text-gray-400 uppercase tracking-wide">Berakhir</p>
                                <p class="text-xs sm:text-sm font-medium text-gray-700" x-text="contract.end_date"></p>
                            </div>
                        </div>

                        <template x-if="latestAddendum(contract)">
                            <div class="mt-3 rounded-xl bg-blue-50 px-3 py-2 text-xs text-blue-800">
                                <p class="font-semibold" x-text="'Sudah diperpanjang ' + contract.renewal_count + ' kali'"></p>
                                <p>Telah diperpanjang hingga <strong x-text="latestAddendum(contract).end_date"></strong>.</p>
                                <p x-show="latestAddendum(contract).remaining_lease_days !== null"
                                   x-text="'Sisa masa sewa keseluruhan: ' + latestAddendum(contract).remaining_lease_days + ' hari'"></p>
                            </div>
                        </template>

                        {{-- Footline: sisa hari + aksi. Mobile: selalu stack (tombol di baris sendiri, konsisten 2/3 tombol). --}}
                        <div class="flex flex-col items-stretch gap-2 mt-3 sm:flex-row sm:justify-between sm:items-center sm:gap-3 sm:flex-wrap">
                            <div>
                                {{-- Sisa hari: hijau normal, kuning bila mendekati habis --}}
                                <template x-if="!latestAddendum(contract) && ['active','active_renewed'].includes(contract.display_status) && contract.remaining_days !== null">
                                    <span class="inline-flex items-center gap-1 text-[11px] sm:text-xs font-medium px-2 py-1 rounded-full"
                                          :class="isExpiringSoon(contract.remaining_days) ? 'bg-amber-50 text-amber-700' : 'bg-green-50 text-green-700'">
                                        <template x-if="isExpiringSoon(contract.remaining_days)">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.86l-8.2 14.2A1.9 1.9 0 003.7 21h16.6a1.9 1.9 0 001.64-2.94l-8.3-14.2a1.9 1.9 0 00-3.34 0z"/></svg>
                                        </template>
                                        <span x-text="isExpiringSoon(contract.remaining_days) ? ('Sisa ' + contract.remaining_days + ' hari — segera perpanjang') : ('Sisa ' + contract.remaining_days + ' hari')"></span>
                                    </span>
                                </template>
                                <template x-if="!['active','active_renewed'].includes(contract.display_status)">
                                    <span class="text-xs text-gray-400" x-text="statusLabel(contract.display_status)"></span>
                                </template>
                            </div>

                            <div class="flex gap-1.5 sm:gap-2 flex-wrap justify-end">
                                {{-- Tanda Tangani (hanya bila belum ditandatangani & bukan dibatalkan) --}}
                                <template x-if="!contract.is_signed && contract.status !== 'terminated'">
                                    <button @click="openSignModal(contract.sign_url, contract.contract_number || ('Kontrak #' + contract.id))"
                                       class="inline-flex items-center gap-0.5 px-2 py-1 sm:gap-1 sm:px-2.5 sm:py-1.5 bg-orange-500 text-white text-[10px] sm:text-xs rounded-lg hover:bg-orange-600 transition">
                                        <svg class="w-2.5 h-2.5 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Tanda Tangani
                                    </button>
                                </template>

                                {{-- Ubah TTD (bila sudah ditandatangani tapi BELUM bermaterai & bukan dibatalkan) --}}
                                <template x-if="contract.is_signed && !contract.has_ematerai && contract.status !== 'terminated'">
                                    <button @click="openSignModal(contract.sign_url, contract.contract_number || ('Kontrak #' + contract.id))"
                                       class="inline-flex items-center gap-0.5 px-2 py-1 sm:gap-1 sm:px-2.5 sm:py-1.5 bg-amber-50 border border-amber-200 text-amber-700 text-[10px] sm:text-xs rounded-lg hover:bg-amber-100 transition"
                                       title="Perbarui tanda tangan sebelum dibubuhi E-Materai">
                                        <svg class="w-2.5 h-2.5 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        Ubah TTD
                                    </button>
                                </template>

                                {{-- Rincian & Jadwal Termin (Khusus Private Office dengan termin belum lunas) --}}
                                <template x-if="contract.installments && contract.installments.length > 0 && contract.installment_paid < contract.installment_total">
                                    <button type="button"
                                        @click="openInstallmentsModal(contract)"
                                        class="inline-flex items-center gap-0.5 px-2 py-1 sm:gap-1 sm:px-2.5 sm:py-1.5 bg-blue-50 border border-blue-200 text-blue-700 text-[10px] sm:text-xs rounded-lg hover:bg-blue-100 transition shadow-xs"
                                        title="Lihat Jadwal & Status Termin Pembayaran">
                                        <i class="fas fa-receipt text-blue-600 text-[11px]"></i>
                                        <span>Rincian Termin (<span x-text="contract.installment_paid + '/' + contract.installment_total"></span>)</span>
                                    </button>
                                </template>

                                {{-- Pratinjau PDF (Modal Viewer Aman tanpa tombol unduh) --}}
                                <template x-if="contract.preview_url">
                                    <button type="button"
                                       @click="openPreviewModal(contract)"
                                       class="inline-flex items-center gap-0.5 px-2 py-1 sm:gap-1 sm:px-2.5 sm:py-1.5 bg-white border border-gray-200 text-gray-700 text-[10px] sm:text-xs rounded-lg hover:bg-gray-50 transition"
                                       title="Lihat Pratinjau Dokumen">
                                        <svg class="w-2.5 h-2.5 sm:w-3.5 sm:h-3.5 text-blue-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Pratinjau PDF
                                    </button>
                                </template>

                                {{-- Unduh PDF: Hanya tampil setelah E-Materai terpasang --}}
                                <template x-if="contract.is_final_document_ready && contract.has_pdf">
                                    <a :href="contract.download_url" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-0.5 px-2 py-1 sm:gap-1 sm:px-2.5 sm:py-1.5 bg-white border border-gray-200 text-gray-700 text-[10px] sm:text-xs rounded-lg hover:bg-gray-50 transition">
                                        <svg class="w-2.5 h-2.5 sm:w-3.5 sm:h-3.5 text-orange-500" fill="currentColor" viewBox="0 0 20 20"><path d="M13 8V2H7v6H2l8 8 8-8h-5zm-7 10h8v2H6v-2z"/></svg>
                                        Unduh PDF
                                    </a>
                                </template>

                                <template x-if="canRenew(contract)">
                                    <a :href="renewUrl(contract)"
                                       class="inline-flex items-center gap-0.5 px-2 py-1 sm:gap-1 sm:px-2.5 sm:py-1.5 text-white text-[10px] sm:text-xs rounded-lg transition"
                                       :class="isExpiringSoon(contract.remaining_days) ? 'bg-amber-500 hover:bg-amber-600' : 'bg-orange-500 hover:bg-orange-600'">
                                        <svg class="w-2.5 h-2.5 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        Perpanjang
                                    </a>
                                </template>
                            </div>
                        </div>

                        {{-- Alasan pembatalan --}}
                        <template x-if="contract.status === 'terminated' && contract.termination_reason">
                            <div class="mt-3 flex items-start gap-2 text-xs text-red-600 bg-red-50 rounded-lg px-3 py-2">
                                <svg class="w-3.5 h-3.5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="'Alasan: ' + contract.termination_reason"></span>
                            </div>
                        </template>

                        {{-- Riwayat perpanjangan (addendum) --}}
                        <template x-if="contract.addendums && contract.addendums.length > 0">
                            <div class="mt-4 pt-4 border-t border-dashed border-gray-200">
                                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mb-1">Riwayat Perpanjangan</p>
                                <p class="text-[11px] text-gray-400 mb-3">Dokumen resmi yang memperpanjang masa sewa kontrak ini.</p>
                                <div class="space-y-2">
                                    <template x-for="(addendum, idx) in contract.addendums" :key="addendum.id">
                                        <div class="flex justify-between items-center gap-3 bg-gray-50 border border-gray-100 rounded-xl px-3 py-2.5">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <p class="text-xs font-semibold text-gray-800" x-text="'Perpanjangan #' + (idx + 1)"></p>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium"
                                                          :class="statusClass(addendum.display_status)"
                                                          x-text="statusLabel(addendum.display_status)"></span>
                                                    <template x-if="['active','active_renewed','scheduled'].includes(addendum.display_status) && addendum.remaining_lease_days !== null">
                                                        <span class="text-[10px] bg-green-50 text-green-700 px-1.5 py-0.5 rounded"
                                                              :class="isExpiringSoon(addendum.remaining_lease_days) ? 'bg-amber-50 text-amber-700' : 'bg-green-50 text-green-700'">
                                                            Sisa <span x-text="addendum.remaining_lease_days"></span> hr
                                                        </span>
                                                    </template>
                                                </div>

                                                {{-- Badge Info Ruangan Perpanjangan (Pindah Ruangan vs Tetap) --}}
                                                <template x-if="addendum.target_room_number">
                                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                                        <template x-if="addendum.is_room_changed">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 border border-amber-200 text-amber-800" title="Pindah ke Unit Ini">
                                                                <svg class="w-3 h-3 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                                                <span>Unit <strong x-text="addendum.target_room_number"></strong></span>
                                                            </span>
                                                        </template>
                                                        <template x-if="!addendum.is_room_changed">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-blue-50 border border-blue-200 text-blue-800" title="Tetap di Unit Ini">
                                                                <svg class="w-3 h-3 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                                                <span>Unit <strong x-text="addendum.target_room_number"></strong></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </template>

                                                {{-- P2: tanggal berlaku milik addendum (bukan kontrak induk) --}}
                                                <p class="text-[11px] text-gray-500 mt-1">Berlaku s/d <span class="font-medium text-gray-700" x-text="addendum.end_date"></span></p>
                                                <template x-if="addendum.number">
                                                    <p class="text-[10px] text-gray-400 font-mono mt-0.5 truncate" x-text="addendum.number"></p>
                                                </template>
                                            </div>
                                            <div class="shrink-0 flex items-center gap-1.5 flex-wrap justify-end">
                                                <template x-if="!addendum.is_signed && addendum.status !== 'terminated' && addendum.status !== 'draft'">
                                                    <button @click="openSignModal(addendum.sign_url, addendum.number || 'Addendum')"
                                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-orange-500 text-white text-[10px] sm:text-xs rounded-lg hover:bg-orange-600 transition">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                        TTD
                                                    </button>
                                                </template>
                                                <template x-if="addendum.is_signed">
                                                    <span class="inline-flex items-center gap-0.5 text-[10px] text-green-600 font-medium">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </span>
                                                </template>
                                                {{-- Ubah TTD Addendum (jika belum e-materai di addendum) --}}
                                                <template x-if="addendum.is_signed && !addendum.has_ematerai && addendum.status !== 'terminated'">
                                                    <button @click="openSignModal(addendum.sign_url, addendum.number || 'Addendum')"
                                                       class="inline-flex items-center gap-1 px-2 py-1 bg-amber-50 border border-amber-200 text-amber-700 text-[10px] rounded-lg hover:bg-amber-100 transition"
                                                       title="Perbarui tanda tangan perpanjangan">
                                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                        Ubah TTD
                                                    </button>
                                                </template>

                                                {{-- Pratinjau PDF Addendum --}}
                                                <template x-if="addendum.preview_url">
                                                    <button type="button"
                                                       @click="openPreviewModal(addendum)"
                                                       class="inline-flex items-center gap-1 px-2 py-1 bg-white border border-gray-200 text-gray-700 text-[10px] rounded-lg hover:bg-gray-50 transition"
                                                       title="Lihat Pratinjau Addendum">
                                                        <svg class="w-2.5 h-2.5 text-blue-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                        Pratinjau
                                                    </button>
                                                </template>

                                                {{-- Unduh PDF Addendum (Hanya setelah e-materai dipasang) --}}
                                                <template x-if="addendum.is_final_document_ready && addendum.has_pdf">
                                                    <a :href="addendum.download_url" target="_blank" rel="noopener"
                                                       class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-white border border-gray-200 text-gray-700 text-[10px] sm:text-xs rounded-lg hover:bg-gray-50 transition">
                                                        <svg class="w-3 h-3 text-orange-500" fill="currentColor" viewBox="0 0 20 20"><path d="M13 8V2H7v6H2l8 8 8-8h-5zm-7 10h8v2H6v-2z"/></svg>
                                                        PDF
                                                    </a>
                                                </template>

                                                <template x-if="!addendum.has_ematerai && addendum.has_pdf">
                                                    <span class="inline-flex items-center gap-1 text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full" title="Menunggu pembubuhan E-Materai oleh finance">
                                                        <svg class="w-2.5 h-2.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                                        </svg>
                                                        Menunggu E-Materai
                                                    </span>
                                                </template>

                                                <template x-if="!addendum.has_pdf">
                                                    <span class="text-[10px] text-gray-400 italic">Menunggu</span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                    </div>
                </template>

                {{-- EMPTY STATE --}}
                <template x-if="filteredContracts.length === 0 && !(@js(($pendingPreviews ?? collect())->isNotEmpty()) && ['', 'draft', 'pending'].includes(filterStatus))">
                    <div class="bg-white border border-dashed border-gray-200 rounded-2xl py-14 px-6 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-orange-50 grid place-items-center mx-auto mb-4">
                            <svg class="w-7 h-7 text-orange-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <h3 class="text-base font-semibold text-gray-800" x-text="service === 'po' ? 'Belum ada kontrak Private Office' : 'Belum ada kontrak Virtual Office'"></h3>
                        <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto leading-relaxed"
                           x-text="service === 'po' ? 'Kontrak Private Office akan terbit setelah invoice sewa Anda diproses oleh tim kami. Anda dapat melihat unit ruangan, jadwal termin, serta menandatangani kontrak di sini.' : 'Kontrak terbit otomatis setelah pembayaran sewa Virtual Office Anda selesai dan diterbitkan oleh tim kami. Mulai dengan memesan layanan.'">
                        </p>
                        <template x-if="service !== 'po'">
                            <a href="{{ route('dashboard.booking') }}"
                               class="inline-flex items-center gap-2 mt-5 px-4 py-2 bg-orange-500 text-white text-sm font-medium rounded-lg hover:bg-orange-600 transition shadow-sm">
                                Sewa Virtual Office
                            </a>
                        </template>
                        <button x-show="filterStatus !== '' || {{ request('status') ? 'true' : 'false' }}"
                                onclick="window.location='{{ route('customer.contracts.index', ['service' => $service]) }}'"
                                class="block mx-auto mt-3 text-xs text-orange-500 hover:underline">
                            Reset filter
                        </button>
                    </div>
                </template>
            </div>

            {{-- PAGINATION --}}
            <div class="mt-6 max-w-4xl">
                {{ $contracts->links('vendor.pagination.contract') }}
            </div>

            {{-- MODAL TANDA TANGAN (teleport ke body agar tidak terpengaruh transform ancestor) --}}
            <template x-teleport="body">
            <div x-show="showSignModal" x-cloak
                 class="fixed inset-0 flex items-center justify-center contract-sign-overlay"
                 style="z-index: 10010;">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="closeSignModal()"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-100 p-4 sm:p-5 sign-modal-panel"
                     style="z-index: 10;"
                     @keydown.escape.window="closeSignModal()">
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="font-semibold text-gray-800" x-text="isReSigning ? 'Perbarui Tanda Tangan' : 'Tanda Tangan Dokumen'"></h3>
                        <button @click="closeSignModal()" class="p-1.5 hover:bg-gray-100 rounded-lg transition">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mb-3">
                        Dokumen: <span class="font-medium text-gray-700" x-text="signLabel"></span>.
                        <span x-text="isReSigning ? 'Bubuhkan tanda tangan baru untuk menggantikan tanda tangan lama pada draf dokumen.' : 'Bubuhkan tanda tangan Anda pada kotak di bawah.'"></span>
                    </p>

                    <div class="border border-gray-300 rounded-xl overflow-hidden bg-white">
                        <canvas x-ref="sigCanvas" style="width: 100%; height: 180px; display: block; touch-action: none; cursor: crosshair;"></canvas>
                    </div>

                    <div class="flex justify-between items-center mt-4 gap-2">
                        <button @click="clearSignature()" class="px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Ulangi</button>
                        <div class="flex gap-2">
                            <button @click="closeSignModal()" class="px-4 py-2 text-sm bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition">Batal</button>
                            <button @click="submitSignature()" :disabled="signing"
                                    class="px-4 py-2 text-sm bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition disabled:opacity-60">
                                <span x-show="!signing" x-text="isReSigning ? 'Simpan Perubahan TTD' : 'Simpan Tanda Tangan'"></span>
                                <span x-show="signing">Menyimpan...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            </template>

            {{-- MODAL PRATINJAU DOKUMEN (PDF.JS - AMAN TANPA TOMBOL DOWNLOAD/PRINT) --}}
            <template x-teleport="body">
            <div x-show="showPreviewModal" x-cloak
                 class="fixed inset-0 flex items-center justify-center contract-modal-overlay"
                 style="z-index: 10005;">
                {{-- Backdrop --}}
                <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="closePreviewModal()"></div>

                {{-- Modal Panel --}}
                <div class="relative bg-white rounded-2xl shadow-2xl flex flex-col border border-gray-100 overflow-hidden pdf-preview-panel"
                     style="z-index: 10; display: flex; flex-direction: column;"
                     @keydown.escape.window="closePreviewModal()">

                    {{-- Header Modal & Toolbar (shrink-0) --}}
                    <div class="flex items-center justify-between px-3 sm:px-6 py-2.5 sm:py-3 border-b border-gray-200 bg-gray-50/95 shrink-0"
                         style="flex-shrink: 0;">
                        <div class="flex items-center gap-2 min-w-0 mr-2">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-semibold text-xs sm:text-sm text-gray-800 truncate" x-text="previewTitle"></h3>
                                <template x-if="activeContractForPreview?.is_final_document_ready">
                                    <p class="text-[9px] sm:text-[11px] text-emerald-600 font-medium flex items-center gap-1">
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Dokumen Resmi / Bermeterai
                                    </p>
                                </template>
                                <template x-if="!activeContractForPreview?.is_final_document_ready">
                                    <p class="text-[9px] sm:text-[11px] text-amber-600 font-medium flex items-center gap-1">
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Draf / Pratinjau (Belum Bermeterai)
                                    </p>
                                </template>
                            </div>
                        </div>

                        {{-- Toolbar Kontrol (Navigasi Halaman & Zoom) --}}
                        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                            {{-- Navigasi Halaman --}}
                            <div class="flex items-center bg-white border border-gray-200 rounded-lg shadow-xs text-xs px-1 sm:px-2 py-0.5 sm:py-1">
                                <button @click="prevPdfPage()" :disabled="previewPageNum <= 1 || previewLoading"
                                        class="p-0.5 sm:p-1 text-gray-500 hover:text-gray-800 disabled:opacity-30 disabled:cursor-not-allowed transition"
                                        title="Halaman Sebelumnya">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <span class="text-[10px] sm:text-[11px] font-medium text-gray-700 px-1 select-none whitespace-nowrap">
                                    <span x-text="previewPageNum"></span> / <span x-text="previewTotalPages || '?'"></span>
                                </span>
                                <button @click="nextPdfPage()" :disabled="previewPageNum >= previewTotalPages || previewLoading"
                                        class="p-0.5 sm:p-1 text-gray-500 hover:text-gray-800 disabled:opacity-30 disabled:cursor-not-allowed transition"
                                        title="Halaman Selanjutnya">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>

                            {{-- Zoom Controls --}}
                            <div class="flex items-center bg-white border border-gray-200 rounded-lg shadow-xs text-xs px-0.5 sm:px-1 py-0.5 sm:py-1">
                                <button @click="zoomOutPdf()" :disabled="previewScale <= 0.35 || previewLoading"
                                        class="p-0.5 sm:p-1 text-gray-500 hover:text-gray-800 disabled:opacity-30 disabled:cursor-not-allowed transition" title="Perkecil">
                                    <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                </button>
                                <span class="text-[9px] sm:text-[10px] font-mono font-medium text-gray-600 px-0.5 select-none" x-text="Math.round(previewScale * 100) + '%'"></span>
                                <button @click="zoomInPdf()" :disabled="previewScale >= 2.0 || previewLoading"
                                        class="p-0.5 sm:p-1 text-gray-500 hover:text-gray-800 disabled:opacity-30 disabled:cursor-not-allowed transition" title="Perbesar">
                                    <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                </button>
                            </div>

                            {{-- Tombol Tutup (X) --}}
                            <button @click="closePreviewModal()" class="p-1 sm:p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition" title="Tutup">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Body: Scroll Area (Continuous Scrollable Container) --}}
                    <div x-ref="pdfScrollArea"
                         class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden bg-gray-100/90 p-2 sm:p-6 select-none"
                         style="flex: 1 1 0%; min-height: 0; overflow-y: auto; overflow-x: hidden; scroll-behavior: smooth; -webkit-overflow-scrolling: touch;"
                         oncontextmenu="return false;">

                        {{-- Loading State --}}
                        <div x-show="previewLoading" class="flex flex-col items-center justify-center p-8 text-center my-12">
                            <svg class="w-8 h-8 text-orange-500 animate-spin mb-3" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <p class="text-xs sm:text-sm font-medium text-gray-700">Memuat seluruh halaman dokumen...</p>
                            <p class="text-[11px] text-gray-400 mt-1">Halaman dokumen sedang disiapkan</p>
                        </div>

                        {{-- Error State --}}
                        <div x-show="!previewLoading && previewError" class="my-8 mx-auto p-6 bg-red-50 border border-red-200 rounded-xl max-w-md text-center">
                            <svg class="w-8 h-8 text-red-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <p class="text-xs sm:text-sm font-semibold text-red-800" x-text="previewError"></p>
                            <button @click="closePreviewModal()" class="mt-4 px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Tutup</button>
                        </div>

                        {{-- Pages Container (Semua Halaman Ditumpuk ke Bawah agar Bisa Di-scroll Mulus) --}}
                        <div x-ref="pdfPagesContainer" class="flex flex-col items-center justify-start w-full"></div>
                    </div>

                    {{-- Footer Modal (shrink-0) --}}
                    <div class="px-3 sm:px-6 py-2 sm:py-3 border-t border-gray-200 bg-white flex flex-col sm:flex-row items-center justify-between gap-2 sm:gap-2.5 shrink-0"
                         style="flex-shrink: 0;">
                        <template x-if="activeContractForPreview?.is_final_document_ready">
                            <div class="flex items-center gap-1.5 text-[10px] sm:text-[11px] text-emerald-700 text-center sm:text-left">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="line-clamp-2 sm:line-clamp-none">Dokumen telah ditandatangani dan dibubuhi <strong>E-Materai</strong>. Dokumen resmi siap diunduh.</span>
                            </div>
                        </template>
                        <template x-if="activeContractForPreview?.is_pending_invoice_preview">
                            <p class="text-sm text-gray-600">Draf · Menunggu Pembayaran</p>
                        </template>
                        <template x-if="!activeContractForPreview?.is_final_document_ready && !activeContractForPreview?.is_pending_invoice_preview">
                            <div class="flex items-center gap-1.5 text-[10px] sm:text-[11px] text-gray-500 text-center sm:text-left">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="line-clamp-2 sm:line-clamp-none">Pengunduhan dokumen resmi hanya tersedia setelah tanda tangan dan <strong>E-Materai</strong> lengkap.</span>
                            </div>
                        </template>

                        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 w-full sm:w-auto justify-end">
                            {{-- Dokumen Resmi Siap Diunduh --}}
                            <template x-if="activeContractForPreview && activeContractForPreview.is_final_document_ready">
                                <a :href="activeContractForPreview.download_url" target="_blank" rel="noopener"
                                   class="flex-1 sm:flex-none justify-center px-2.5 sm:px-3.5 py-1.5 text-[11px] sm:text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition shadow-xs flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span class="whitespace-nowrap hidden sm:inline">Unduh Dokumen Resmi</span>
                                    <span class="whitespace-nowrap sm:hidden">Unduh PDF</span>
                                </a>
                            </template>

                            {{-- Belum ditandatangani (hanya tampil jika bukan draft / sudah settled) --}}
                            <template x-if="activeContractForPreview && !activeContractForPreview.is_signed && activeContractForPreview.status !== 'terminated' && activeContractForPreview.status !== 'draft'">
                                <button type="button"
                                        @click="proceedToSignFromPreview()"
                                        class="flex-1 sm:flex-none justify-center px-2.5 sm:px-3.5 py-1.5 text-[11px] sm:text-xs font-medium text-white bg-orange-500 hover:bg-orange-600 rounded-lg transition shadow-xs flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span class="whitespace-nowrap">Tanda Tangani</span>
                                </button>
                            </template>

                            {{-- Sudah ditandatangani: Selalu sediakan opsi Perbarui TTD di dalam modal pratinjau --}}
                            <template x-if="activeContractForPreview && activeContractForPreview.is_signed && activeContractForPreview.status !== 'terminated'">
                                <button type="button"
                                        @click="proceedToSignFromPreview()"
                                        class="flex-1 sm:flex-none justify-center px-2.5 sm:px-3.5 py-1.5 text-[11px] sm:text-xs font-medium text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-300 rounded-lg transition shadow-xs flex items-center gap-1"
                                        title="Perbarui tanda tangan dokumen">
                                    <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    <span class="whitespace-nowrap">Perbarui TTD</span>
                                </button>
                            </template>
                            <button @click="closePreviewModal()"
                                    class="px-2.5 sm:px-3.5 py-1.5 text-[11px] sm:text-xs font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                                Tutup
                            </button>
                        </div>
                    </div>

                </div>
            </div>
            </template>

            {{-- MODAL RINCIAN TERMIN PEMBAYARAN (KHUSUS PRIVATE OFFICE) --}}
            <template x-teleport="body">
            <div x-show="showInstallmentsModal" x-cloak
                 class="fixed inset-0 flex items-center justify-center contract-modal-overlay"
                 style="z-index: 10005;">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeInstallmentsModal()"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl flex flex-col border border-gray-100 overflow-hidden installments-modal-panel"
                     style="z-index: 10; display: flex; flex-direction: column;"
                     @keydown.escape.window="closeInstallmentsModal()">
                    <div class="flex items-center justify-between px-4 py-3 sm:px-5 sm:py-3.5 border-b border-gray-100 shrink-0"
                         style="flex-shrink: 0;">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i class="fas fa-calendar-alt text-xs sm:text-sm"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="font-bold text-xs sm:text-sm text-gray-900 truncate">Jadwal &amp; Rincian Termin Pembayaran</h3>
                                <p class="text-[10px] sm:text-xs text-gray-500 font-mono truncate" x-text="activeInstallmentsContract?.contract_number || 'Kontrak Private Office'"></p>
                            </div>
                        </div>
                        <button type="button" @click="closeInstallmentsModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-3 sm:p-4 overflow-y-auto space-y-2.5 flex-1 min-h-0"
                         style="flex: 1 1 0%; min-height: 0; overflow-y: auto; -webkit-overflow-scrolling: touch;">
                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5 sm:p-3 flex items-center justify-between text-xs">
                            <div>
                                <span class="text-[10px] text-gray-500 block uppercase tracking-wider font-semibold">Total Nilai Kontrak</span>
                                <strong class="text-xs sm:text-sm font-bold text-gray-900" x-text="formatCurrency(activeInstallmentsContract?.gross_amount)"></strong>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-gray-500 block uppercase tracking-wider font-semibold">Progress</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold"
                                      :class="activeInstallmentsContract?.installment_paid === activeInstallmentsContract?.installment_total ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                      x-text="(activeInstallmentsContract?.installment_paid || 0) + ' / ' + (activeInstallmentsContract?.installment_total || 0) + ' Lunas'"></span>
                            </div>
                        </div>

                        <div class="divide-y divide-gray-100 border border-gray-200/80 rounded-xl overflow-hidden bg-white shadow-xs">
                            <template x-for="(inst, i) in (activeInstallmentsContract?.installments || [])" :key="inst.id">
                                <div class="px-3 py-2 sm:px-3.5 sm:py-2.5 flex items-center justify-between gap-2 hover:bg-gray-50/70 transition">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full flex items-center justify-center text-[10px] sm:text-xs font-bold shrink-0"
                                              :class="inst.is_paid ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'"
                                              x-text="inst.position"></span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="text-xs font-bold text-gray-900" x-text="'Termin ' + inst.position"></span>
                                                <span class="text-[10px] text-gray-400">·</span>
                                                <span class="text-[10px] sm:text-[11px] text-gray-500" x-text="inst.due_date"></span>
                                            </div>
                                            <template x-if="inst.is_paid && inst.paid_at">
                                                <div class="text-[9px] sm:text-[10px] text-emerald-600 flex items-center gap-1 font-medium mt-0.5 leading-none">
                                                    <i class="fas fa-check-circle text-[8px]"></i>
                                                    <span>Lunas <span x-text="inst.paid_at"></span></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="text-right">
                                            <div class="text-xs sm:text-sm font-bold text-gray-900" x-text="formatCurrency(inst.amount)"></div>
                                        </div>
                                        <template x-if="inst.is_paid">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                                Lunas
                                            </span>
                                        </template>
                                        <template x-if="!inst.is_paid">
                                            <div class="flex items-center gap-1 shrink-0">
                                                <button type="button"
                                                    @click="payInstallment(inst.id)"
                                                    :disabled="payingInstallmentId === inst.id"
                                                    class="px-2.5 py-1 rounded-md bg-orange-500 hover:bg-orange-600 text-white text-[11px] font-semibold shadow-xs transition disabled:opacity-50">
                                                    <span x-show="payingInstallmentId !== inst.id">Bayar</span>
                                                    <span x-show="payingInstallmentId === inst.id">...</span>
                                                </button>
                                                <button type="button"
                                                    @click="syncInstallment(inst.id)"
                                                    :disabled="payingInstallmentId === inst.id"
                                                    title="Periksa status pembayaran di gateway"
                                                    class="p-1 sm:px-2 sm:py-1 rounded-md bg-gray-100 hover:bg-gray-200 text-gray-600 text-[11px] font-medium border border-gray-200 shadow-xs transition disabled:opacity-50 flex items-center gap-1">
                                                    <i class="fas fa-sync-alt text-[10px]" :class="payingInstallmentId === inst.id ? 'fa-spin' : ''"></i>
                                                    <span class="hidden sm:inline">Cek</span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <template x-if="installmentMessage">
                            <p class="text-xs text-center font-medium mt-1.5"
                               :class="installmentMessage.includes('berhasil') ? 'text-emerald-600' : 'text-amber-700'"
                               x-text="installmentMessage"></p>
                        </template>
                    </div>

                    <div class="px-4 py-2.5 sm:px-5 sm:py-3 bg-gray-50 border-t border-gray-100 flex justify-end shrink-0">
                        <button type="button" @click="closeInstallmentsModal()"
                                class="px-3.5 py-1.5 sm:px-4 sm:py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition shadow-xs">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
            </template>

        </div>
    </div>
</div>

@endsection
