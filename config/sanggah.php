<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Unggahan Sanggah Publik
    |--------------------------------------------------------------------------
    |
    | Endpoint publik menerima maksimal lima dokumen per pengajuan. Kuota di
    | bawah membatasi berapa banyak data baru yang boleh masuk ke disk privat
    | `appeals` dari satu IP dan dari seluruh layanan per hari kalender lokal.
    | Nilai disimpan dalam byte; variabel env dinyatakan dalam megabyte.
    |
    */

    'upload' => [
        'per_ip_daily_bytes' => (int) env('SANGGAH_UPLOAD_PER_IP_DAILY_MB', 100) * 1024 * 1024,
        'global_daily_bytes' => (int) env('SANGGAH_UPLOAD_GLOBAL_DAILY_MB', 5120) * 1024 * 1024,
        'minimum_free_bytes' => (int) env('SANGGAH_UPLOAD_MIN_FREE_MB', 1024) * 1024 * 1024,
    ],

];
