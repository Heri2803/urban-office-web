<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Superadmin user IDs (fallback / override)
    |--------------------------------------------------------------------------
    |
    | Daftar user_id yang secara eksplisit diberikan hak bypass lokasi
    | selain dari role 'superadmin' dan 'finance'.
    | Default: kosong [] karena role 'superadmin' dan 'finance' sudah
    | aktif dan didukung penuh di level aplikasi.
    | Bisa diaktifkan via .env jika dibutuhkan: SUPERADMIN_USER_IDS=1,2
    |
    */
    'superadmin_user_ids' => array_values(array_filter(array_map(
        'intval',
        explode(',', (string) env('SUPERADMIN_USER_IDS', ''))
    ))),

];