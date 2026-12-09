@php
    $shouldAutoOpenAuthModal = !Auth::check() && (
        $errors->has('email')
        || $errors->has('password')
        || $errors->has('name')
        || session()->has('open_auth_modal')
        || session()->has('verification_required')
        || session()->has('unverified_email')
    );
@endphp

<div x-data="{ open: @json($shouldAutoOpenAuthModal) }"
     @open-google-modal.window="open = true; window.dispatchEvent(new CustomEvent('set-auth-redirect', { detail: { redirectTo: $event.detail?.redirectTo || '' } }))"
     @keydown.escape.window="open = false"
     x-show="open"
     x-cloak
     style="z-index: 10010;"
     class="fixed inset-0 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div @click.away="open = false"
         x-show="open"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl text-center relative border border-gray-100">

        <button type="button" @click="open = false"
                class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition text-xl leading-none">
            &times;
        </button>

        @if(session('verified_success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-left text-xs font-semibold text-emerald-800">
                {{ session('verified_success') }}
            </div>
        @endif

        @if(session('verification_required'))
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-left text-xs text-amber-900 space-y-2">
                <p class="font-semibold leading-relaxed">{{ session('verification_required') }}</p>
                @if(session('unverified_email'))
                    <form method="POST" action="{{ route('verification.resend.guest') }}" class="pt-0.5">
                        @csrf
                        <input type="hidden" name="email" value="{{ session('unverified_email') }}">
                        <button type="submit"
                                class="inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition">
                            Kirim Ulang Email Verifikasi
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @include('layouts.components.auth-modal-tabs', ['isCheckout' => false])
    </div>
</div>
