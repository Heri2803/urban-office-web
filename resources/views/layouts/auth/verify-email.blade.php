<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - {{ config('app.name', 'Urban Office') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/LOGO_URBAN_OFFICE.png?v=1') }}">
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sm:p-8 text-center">
        <div class="w-14 h-14 mx-auto mb-4 bg-orange-50 text-orange-600 rounded-full flex items-center justify-center">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
        </div>
        <h1 class="text-xl font-bold text-gray-900 mb-2">Verifikasi Alamat Email Anda</h1>
        <p class="text-sm text-gray-600 mb-5 leading-relaxed">
            Kami telah mengirimkan tautan verifikasi ke <strong class="text-gray-900">{{ auth()->user()?->email }}</strong> dari <strong>info@urbanoffice.id</strong>.
            Klik tautan tersebut untuk menyinkronkan transaksi, invoice, dan kontrak Anda secara aman.
        </p>

        @if (session('status') === 'verification-link-sent')
            <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
                Tautan verifikasi baru telah dikirim ke kotak masuk email Anda.
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="space-y-3">
            @csrf
            <button type="submit" class="w-full py-2.5 px-4 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded-xl text-sm transition shadow-sm">
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
            <a href="{{ route('dashboard.home') }}" class="hover:text-orange-600 font-medium">Kembali ke Dashboard</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="hover:text-red-600 font-medium">Logout</button>
            </form>
        </div>
    </div>
</body>
</html>
