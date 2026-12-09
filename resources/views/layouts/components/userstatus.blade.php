<div class="bg-white shadow rounded-xl p-3 sm:p-4 md:p-5 mb-6 flex items-center justify-between">
    @auth 
        {{-- Kiri: Name + Status Pengguna Login --}}
        <div class="flex items-center space-x-2 sm:space-x-3">
            <h2 class="text-sm sm:text-base md:text-lg font-semibold text-gray-700">
                Selamat Datang <span class="font-bold">{{ Auth::user()->name }}</span>
            </h2>
            
            <span class="flex items-center justify-center
                @if(($status ?? '') === 'Guest')
                    bg-blue-100 text-blue-600
                @else
                    bg-green-100 text-green-600
                @endif
                px-1.5 sm:px-2 py-0.5 text-[10px] sm:text-xs font-medium rounded-full leading-none">
                {{ $status ?? 'Customer' }}
            </span>
        </div>

        {{-- Kanan: Profile Icon / Photo --}}
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-gray-200 rounded-full overflow-hidden flex items-center justify-center">
            <a href="{{ route('dashboard.profile') }}" class="w-full h-full flex items-center justify-center">
                @if (Auth::user()->profile_photo)
                    <img 
                        src="{{ asset('storage/' . Auth::user()->profile_photo) }}" 
                        alt="Foto Profil" 
                        class="w-full h-full object-cover"
                    >
                @else
                    <svg
                        class="w-5 h-5 sm:w-6 sm:h-6 text-gray-500"
                        fill="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M12 2a6 6 0 016 6c0 3.313-2.687 6-6 6s-6-2.687-6-6a6 6 0 016-6zm0 14c-4.418 0-8 2.015-8 4.5V22h16v-1.5c0-2.485-3.582-4.5-8-4.5z"
                            clip-rule="evenodd"
                        />
                    </svg>
                @endif
            </a>
        </div>
    @else
        {{-- Kiri: Selamat Datang Tamu --}}
        <div class="flex items-center space-x-2 sm:space-x-3">
            <h2 class="text-sm sm:text-base md:text-lg font-semibold text-gray-700">
                Selamat Datang <span class="font-bold">Pengunjung</span>
            </h2>
            <span class="flex items-center justify-center bg-blue-100 text-blue-600 px-1.5 sm:px-2 py-0.5 text-[10px] sm:text-xs font-medium rounded-full leading-none">
                Tamu
            </span>
        </div>

        {{-- Kanan: Tombol Login Pop Up Google --}}
        <div>
            <button 
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-google-modal'))"
                class="inline-flex items-center gap-2 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-semibold shadow-sm hover:shadow transition-all duration-200 cursor-pointer"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24">
                    <path fill="currentColor" d="M10 17l5-5-5-5v3H3v4h7v3zm9-14H5c-1.11 0-2 .9-2 2v4h2V5h14v14H5v-4H3v4c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/>
                </svg>
                <span>Login</span>
            </button>
        </div>
    @endauth
</div>