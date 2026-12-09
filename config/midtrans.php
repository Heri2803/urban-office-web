<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Server Key
    |--------------------------------------------------------------------------
    |
    | Dapatkan dari dashboard Midtrans (Access Key)
    |
    */
    'server_key' => env('MIDTRANS_SERVER_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Client Key
    |--------------------------------------------------------------------------
    |
    | Digunakan untuk Snap JS di frontend
    |
    */
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Environment
    |--------------------------------------------------------------------------
    |
    | Pilih true jika production, false jika sandbox
    |
    */
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),

    /*
    |--------------------------------------------------------------------------
    | Snap Expiry (jam)
    |--------------------------------------------------------------------------
    |
    | Masa berlaku sesi pembayaran Snap sejak token dibuat. Nilai ini dikirim
    | sebagai parameter `expiry` ke Snap dan disimpan sebagai `expired_at` pada
    | transaksi. Dipakai untuk: (1) menentukan sampai kapan sebuah pending masih
    | memblokir ketersediaan ruangan, dan (2) reuse "lanjutkan pembayaran".
    | Default 24 jam mengikuti window terpanjang (Virtual Account).
    |
    */
    'snap_expiry_hours' => (int) env('MIDTRANS_SNAP_EXPIRY_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Manual Invoice Expiry (jam)
    |--------------------------------------------------------------------------
    |
    | Masa berlaku transaksi / invoice manual (payment_type = 'manual') sebelum
    | otomatis ditandai kedaluwarsa oleh transactions:expire-stale.
    | Default 168 jam (7 hari) agar cukup untuk proses review kontrak,
    | transfer bank customer, dan approval Finance.
    |
    */
    'manual_expiry_hours' => (int) env('MIDTRANS_MANUAL_EXPIRY_HOURS', 168),
];
