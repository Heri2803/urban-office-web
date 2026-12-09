@php
    $isCheckout = (bool) ($isCheckout ?? false);
    $hasErrors = $errors->has('email') || $errors->has('password') || $errors->has('name');
    $errorTab = old('name') ? 'register' : 'login';
    $defaultTab = $hasErrors
        ? $errorTab
        : ((session()->has('verified_success') || session()->has('verification_required') || session()->has('unverified_email')) ? 'login' : 'options');
@endphp

<div x-data="{
        isCheckout: @json($isCheckout),
        authTab: '{{ $defaultTab }}',
        loginEmail: @js(old('email', session('verified_email', session('unverified_email', '')))),
        registerName: @js(old('name', '')),
        registerEmail: @js(old('email', '')),
        customRedirectTo: @js(session('auth_redirect_to', '')),
        showLoginPwd: false,
        showRegPwd: false,
        get isGmailTyped() {
            const mail = this.authTab === 'login' ? this.loginEmail : this.registerEmail;
            return typeof mail === 'string' && mail.trim().toLowerCase().endsWith('@gmail.com');
        },
        applyPrefill(detail) {
            if (!detail) return;
            if (detail.name && !this.registerName) {
                this.registerName = detail.name;
            }
            if (detail.email) {
                if (!this.loginEmail) this.loginEmail = detail.email;
                if (!this.registerEmail) this.registerEmail = detail.email;
            }
        },
        persistCheckoutState() {
            @if($isCheckout)
            window.dispatchEvent(new CustomEvent('persist-checkout-state'));
            @endif
        },
        getRedirectUrl() {
            @if($isCheckout)
                return '/dashboard/bookingform?resume_checkout=1#booking-summary-section';
            @else
                const fallbackPath = window.location.pathname === '/' ? '/dashboard/home' : (window.location.pathname + window.location.search);
                return this.customRedirectTo || fallbackPath;
            @endif
        }
    }"
    @sync-checkout-auth-prefill.window="applyPrefill($event.detail)"
    @set-auth-redirect.window="customRedirectTo = $event.detail?.redirectTo || ''">

    <div class="w-14 h-14 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center mx-auto mb-3 shadow-inner">
        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
    </div>

    <h3 class="text-xl font-extrabold text-gray-900 mb-1">
        {{ $isCheckout ? 'Satu Langkah Lagi!' : 'Masuk atau Daftar Akun' }}
    </h3>
    <p class="text-xs text-gray-500 mb-5 leading-relaxed">
        {{ $isCheckout
            ? 'Data pemesanan Anda tersimpan aman. Masuk atau daftar akun terlebih dahulu sebelum melanjutkan pembayaran.'
            : 'Masuk untuk mengakses kontrak, invoice, kupon promo, dan melakukan pembayaran.' }}
    </p>

    {{-- Tab Switcher --}}
    <div class="grid grid-cols-3 gap-1 bg-gray-100 p-1 rounded-xl mb-4 text-xs font-semibold">
        <button type="button" @click="authTab = 'options'"
                :class="authTab === 'options' ? 'bg-white text-orange-600 shadow-sm' : 'text-gray-600 hover:text-gray-800'"
                class="py-2 rounded-lg transition">
            Google
        </button>
        <button type="button" @click="authTab = 'login'"
                :class="authTab === 'login' ? 'bg-white text-orange-600 shadow-sm' : 'text-gray-600 hover:text-gray-800'"
                class="py-2 rounded-lg transition">
            Email
        </button>
        <button type="button" @click="authTab = 'register'"
                :class="authTab === 'register' ? 'bg-white text-orange-600 shadow-sm' : 'text-gray-600 hover:text-gray-800'"
                class="py-2 rounded-lg transition">
            Daftar
        </button>
    </div>

    @if($hasErrors)
        <div x-show="authTab === '{{ $errorTab }}'" class="mb-4 bg-red-50 border border-red-200 text-red-700 px-3 py-2.5 rounded-xl text-xs text-left">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Tab 1: Google OAuth (Utama) --}}
    <div x-show="authTab === 'options'" class="space-y-3">
        <a href="{{ $isCheckout ? '/auth/google?affiliate_checkout=1' : '/auth/google' }}"
           @if(!$isCheckout)
           :href="'/auth/google?redirect_to=' + encodeURIComponent(getRedirectUrl())"
           @endif
           @click="persistCheckoutState()"
           class="flex items-center justify-center gap-3 w-full bg-white hover:bg-gray-50 text-gray-700 font-bold py-3.5 px-4 rounded-xl border border-gray-300 shadow-sm transition hover:shadow-md cursor-pointer select-none">
            <svg class="w-5 h-5" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            <span class="text-sm">Lanjutkan dengan Google</span>
        </a>

        <div class="relative flex py-1 items-center">
            <div class="flex-grow border-t border-gray-200"></div>
            <span class="flex-shrink mx-3 text-xs text-gray-400">atau email non-Google (Yahoo / kantor)</span>
            <div class="flex-grow border-t border-gray-200"></div>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <button type="button" @click="authTab = 'login'"
                    class="w-full py-2.5 px-3 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700 transition">
                Masuk Pakai Email
            </button>
            <button type="button" @click="authTab = 'register'"
                    class="w-full py-2.5 px-3 rounded-xl border border-orange-200 bg-orange-50 hover:bg-orange-100 text-xs font-semibold text-orange-700 transition">
                Daftar Akun Baru
            </button>
        </div>
    </div>

    {{-- Tab 2: Login Email & Password --}}
    <form x-show="authTab === 'login'" method="POST" action="{{ route('login') }}"
          @submit="persistCheckoutState()" class="space-y-3 text-left">
        @csrf
        <input type="hidden" name="redirect_to" :value="getRedirectUrl()">

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Email</label>
            <input type="email" name="email" x-model="loginEmail" required placeholder="nama@yahoo.com"
                   class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50">
            <div x-show="isGmailTyped" x-cloak class="mt-2 p-2.5 bg-blue-50 border border-blue-200 rounded-xl text-xs text-blue-800 flex items-center justify-between gap-2">
                <span>Pakai Gmail? Masuk lebih cepat tanpa password lewat Google.</span>
                <button type="button" @click="authTab = 'options'" class="shrink-0 font-bold text-blue-700 underline">Pakai Google</button>
            </div>
        </div>

        <div>
            <div class="flex justify-between items-center mb-1">
                <label class="block text-xs font-semibold text-gray-700">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs text-orange-600 hover:underline">Lupa password?</a>
            </div>
            <div class="relative">
                <input :type="showLoginPwd ? 'text' : 'password'" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2.5 pr-10 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50">
                <button type="button" @click="showLoginPwd = !showLoginPwd" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 text-xs">
                    <span x-text="showLoginPwd ? 'Tutup' : 'Lihat'"></span>
                </button>
            </div>
        </div>

        <button type="submit"
                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3 rounded-xl text-sm shadow-md transition">
            {{ $isCheckout ? 'Masuk & Lanjutkan Pembayaran' : 'Masuk' }}
        </button>
    </form>

    {{-- Tab 3: Register Akun Baru (Tanpa Username, Pakai Nama Lengkap) --}}
    <form x-show="authTab === 'register'" method="POST" action="{{ route('register') }}"
          @submit="persistCheckoutState()" class="space-y-3 text-left">
        @csrf
        <input type="hidden" name="redirect_to" :value="getRedirectUrl()">

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap</label>
            <input type="text" name="name" x-model="registerName" required placeholder="Contoh: Budi Santoso"
                   class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50">
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Email</label>
            <input type="email" name="email" x-model="registerEmail" required placeholder="nama@yahoo.com"
                   class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50">
            <div x-show="isGmailTyped" x-cloak class="mt-2 p-2.5 bg-blue-50 border border-blue-200 rounded-xl text-xs text-blue-800 flex items-center justify-between gap-2">
                <span>Email Gmail terdeteksi! Klik tombol Google agar akun &amp; invoice manual langsung aktif tanpa verifikasi email.</span>
                <button type="button" @click="authTab = 'options'" class="shrink-0 font-bold text-blue-700 underline">Pakai Google</button>
            </div>
            <p x-show="!isGmailTyped" class="mt-1.5 text-xs text-gray-500">
                Punya invoice manual dari admin? Daftar dengan email yang sama lalu klik link verifikasi di kotak masuk Anda.
            </p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Password</label>
            <div class="relative">
                <input :type="showRegPwd ? 'text' : 'password'" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2.5 pr-10 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50">
                <button type="button" @click="showRegPwd = !showRegPwd" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 text-xs">
                    <span x-text="showRegPwd ? 'Tutup' : 'Lihat'"></span>
                </button>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Ulangi Password</label>
            <input :type="showRegPwd ? 'text' : 'password'" name="password_confirmation" required minlength="6" placeholder="Ulangi password"
                   class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50">
        </div>

        <button type="submit"
                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3 rounded-xl text-sm shadow-md transition">
            {{ $isCheckout ? 'Daftar & Lanjutkan Pembayaran' : 'Daftar Akun' }}
        </button>
    </form>

    <div class="mt-4 text-xs text-gray-400">
        {{ $isCheckout
            ? 'Akun Anda akan langsung terhubung dengan pesanan tanpa perlu mengisi ulang form.'
            : 'Mendukung akun Google, Yahoo, maupun email perusahaan Anda.' }}
    </div>
</div>
