<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $maintenance['title'] ?? 'Sedang Dalam Pemeliharaan' }} - Urban Office</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/LOGO_URBAN_OFFICE.png?v=1') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-gray-50 text-gray-900 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-lg w-full bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
        <!-- Header -->
        <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 px-6 pt-10 pb-8 text-center relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-36 h-36 rounded-full bg-white/10 pointer-events-none"></div>
            <div class="absolute -bottom-8 -left-8 w-28 h-28 rounded-full bg-white/10 pointer-events-none"></div>

            <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-2xl mb-4 shadow-xl shadow-orange-950/20 relative">
                <svg class="w-10 h-10 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>

            @if(!empty($maintenance['feature_name']))
            <div class="mb-2">
                <span class="inline-block px-3 py-1 bg-white/20 text-white font-medium text-xs rounded-full backdrop-blur-md border border-white/30 tracking-wide">
                    {{ $maintenance['feature_name'] }}
                </span>
            </div>
            @endif

            <h1 class="text-2xl font-extrabold text-white mb-2 tracking-tight">
                {{ $maintenance['title'] ?? 'Sedang Dalam Pemeliharaan' }}
            </h1>
            <p class="text-orange-100 text-sm">
                Mohon maaf atas ketidaknyamanannya.
            </p>
        </div>

        <!-- Body -->
        <div class="p-6 md:p-8 text-center">
            <p class="text-gray-600 leading-relaxed text-sm md:text-base mb-6">
                {{ $maintenance['message'] ?? 'Kami sedang melakukan pemeliharaan untuk meningkatkan performa dan layanan. Kami akan segera kembali online.' }}
            </p>

            @if(!empty($maintenance['estimated_time']))
            <div class="mb-6 inline-flex items-center gap-2 bg-orange-50 border border-orange-200/80 rounded-xl px-4 py-2.5 text-xs text-orange-800">
                <svg class="w-4 h-4 text-orange-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span class="font-medium">Estimasi selesai:</span>
                <span class="font-bold text-orange-950">{{ $maintenance['estimated_time'] }}</span>
            </div>
            @endif

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                @if(Auth::check())
                <a href="{{ route('dashboard.home') }}" class="px-5 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded-xl text-sm transition-colors shadow-md hover:shadow-lg">
                    Kembali ke Beranda
                </a>
                @else
                <a href="{{ url('/') }}" class="px-5 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded-xl text-sm transition-colors shadow-md hover:shadow-lg">
                    Kembali ke Halaman Utama
                </a>
                @endif

                @if(!empty($maintenance['contact_wa']))
                <a href="https://wa.me/{{ $maintenance['contact_wa'] }}?text={{ urlencode('Halo Urban Office, saya ingin menanyakan mengenai update fitur ' . ($maintenance['feature_name'] ?? '')) }}" target="_blank" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl text-sm transition-colors shadow-md hover:shadow-lg flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                    </svg>
                    <span>Hubungi CS WhatsApp</span>
                </a>
                @endif
            </div>
        </div>

        <!-- Footer -->
        <div class="bg-gray-50 px-6 py-4 text-center border-t border-gray-100 text-xs text-gray-400">
            &copy; {{ date('Y') }} Urban Office. All rights reserved.
        </div>
    </div>

</body>
</html>
