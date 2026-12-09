<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Global Bypass Settings
    |--------------------------------------------------------------------------
    |
    | Pengguna atau kredensial yang didaftarkan di sini akan memiliki akses
    | bypass ke SEMUA fitur yang sedang dalam mode pemeliharaan (maintenance).
    |
    | - roles        : Role user (misal: 'superadmin', 'admin', 'developer')
    | - emails       : Daftar email user (dipisahkan koma pada .env atau array di sini)
    | - user_ids     : Daftar user ID (dipisahkan koma pada .env atau array di sini)
    | - secret_token : Token opsional untuk local/staging/testing saja. Bypass
    |                  ini sengaja dinonaktifkan pada environment production.
    |
    */
    'global_bypass' => [
        'roles' => [
            'superadmin',
        ],

        // Anda bisa langsung tulis email tester di sini: ['tester@gmail.com']
        'emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('MAINTENANCE_BYPASS_EMAILS', ''))))),

        'user_ids' => array_values(array_filter(array_map('intval', explode(',', (string) env('MAINTENANCE_BYPASS_USER_IDS', ''))))),

        'secret_token' => env('MAINTENANCE_BYPASS_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Bantuan Default
    |--------------------------------------------------------------------------
    | Nomor WhatsApp yang ditampilkan di modal popup maintenance jika user
    | butuh bantuan (gunakan format angka internasional tanpa tanda +, misal: 628123456789).
    */
    'default_contact_wa' => env('MAINTENANCE_CONTACT_WA', '628123456789'),

    /*
    |--------------------------------------------------------------------------
    | Daftar Fitur & Halaman yang Dikelola
    |--------------------------------------------------------------------------
    |
    | Anda dapat mendaftarkan fitur-fitur yang ingin diproteksi saat pembaruan.
    | Kunci array (contoh: 'booking', 'mitra', 'reward') akan digunakan pada
    | middleware:
    |
    | Route::middleware('feature.maintenance:booking')->group(...);
    | atau
    | Route::get('/dashboard/bookingform', ...)->middleware('feature.maintenance:booking');
    |
    */
    'features' => [
        'booking' => [
            'name' => 'Pemesanan Ruangan & Coworking',
            'enabled' => env('MAINTENANCE_BOOKING', false),
            'title' => 'Fitur Pemesanan Sedang Dalam Pemeliharaan',
            'message' => 'Kami sedang melakukan pembaruan pada alur pemesanan untuk menghadirkan pengalaman yang lebih cepat dan nyaman. Kami akan segera kembali!',
            'estimated_time' => env('MAINTENANCE_BOOKING_ESTIMATE', 'Segera selesai'),
            'contact_wa' => null, // null = gunakan default_contact_wa
            'redirect_route' => 'dashboard.home',
            // Bypass khusus fitur ini:
            'allowed_roles' => [],
            'allowed_emails' => [],
            'allowed_user_ids' => [],
        ],

        'mitra' => [
            'name' => 'Portal & Registrasi Mitra',
            'enabled' => env('MAINTENANCE_MITRA', false),
            'title' => 'Portal Mitra Sedang Dalam Pemeliharaan',
            'message' => 'Sistem portal mitra sedang menjalani pemeliharaan rutin. Silakan kembali beberapa saat lagi.',
            'estimated_time' => env('MAINTENANCE_MITRA_ESTIMATE', null),
            'contact_wa' => null,
            'redirect_route' => 'dashboard.home',
            'allowed_roles' => ['superadmin'],
            'allowed_emails' => [],
            'allowed_user_ids' => [],
        ],

        'reward' => [
            'name' => 'Klaim Reward & Transaksi',
            'enabled' => env('MAINTENANCE_REWARD', false),
            'title' => 'Halaman Reward Sedang Diperbarui',
            'message' => 'Sistem reward dan katalog penukaran poin sedang diperbarui.',
            'estimated_time' => null,
            'contact_wa' => null,
            'redirect_route' => 'dashboard.home',
            'allowed_roles' => ['superadmin'],
            'allowed_emails' => [],
            'allowed_user_ids' => [],
        ],

        'mails' => [
            'name' => 'Layanan Surat & Dokumen',
            'enabled' => env('MAINTENANCE_MAILS', false),
            'title' => 'Layanan Surat Sedang Dalam Pemeliharaan',
            'message' => 'Modul pengelolaan surat masuk dan dokumen sedang dalam sinkronisasi server.',
            'estimated_time' => null,
            'contact_wa' => null,
            'redirect_route' => 'dashboard.home',
            'allowed_roles' => ['superadmin'],
            'allowed_emails' => [],
            'allowed_user_ids' => [],
        ],

        'deals' => [
            'name' => 'Deals & Promo',
            'enabled' => env('MAINTENANCE_DEALS', false),
            'title' => 'Promo & Deals Sedang Disiapkan',
            'message' => 'Katalog penawaran spesial sedang kami perbarui dengan promo-promo terbaru.',
            'estimated_time' => null,
            'contact_wa' => null,
            'redirect_route' => 'dashboard.home',
            'allowed_roles' => ['superadmin'],
            'allowed_emails' => [],
            'allowed_user_ids' => [],
        ],
    ],

];
