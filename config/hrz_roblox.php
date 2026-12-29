<?php

return [
    'enabled' => env('HRZ_RBX_ENABLED', true),
    'mode' => env('HRZ_RBX_MODE', 'sandbox'),
    'launch' => env('HRZ_RBX_LAUNCH', true),
    // Kosong berarti promo berlaku sampai dimatikan. Waktu akhir eksklusif dalam WIB.
    'ends_at' => env('HRZ_RBX_ENDS_AT'),
    'live_approved' => env('HRZ_RBX_LIVE_APPROVED', false),
    'live_amounts' => array_filter(array_map('trim', explode(',', (string) env('HRZ_RBX_LIVE_AMOUNTS', '')))),
    // Origin HTTPS tanpa path. Kosongkan pada localhost tanpa tunnel.
    'public_url' => env('HRZ_RBX_PUBLIC_URL'),
    'sandbox' => [
        'server' => env('HRZ_RBX_SB_SERVER_KEY', env('MIDTRANS_SERVER_KEY')),
        'client' => env('HRZ_RBX_SB_CLIENT_KEY', env('MIDTRANS_CLIENT_KEY')),
        'signature' => env('HRZ_RBX_SB_SIGNATURE_KEY', env('MIDTRANS_SIGNATURE_KEY')),
    ],
    'production' => [
        'server' => env('HRZ_RBX_LIVE_SERVER_KEY'),
        'client' => env('HRZ_RBX_LIVE_CLIENT_KEY'),
        'signature' => env('HRZ_RBX_LIVE_SIGNATURE_KEY'),
    ],
    // Jumlah Robux => [harga reguler HRZPLAY, harga peluncuran] dalam rupiah.
    'packs' => [
        10 => [1400, 1350],
        20 => [2800, 2680],
        25 => [3500, 3325],
        50 => [7000, 6600],
        80 => [11200, 10560],
        100 => [14000, 13200],
        150 => [21000, 19800],
        200 => [28000, 26400],
        300 => [42000, 39600],
        400 => [56000, 52600],
        500 => [70000, 65500],
        600 => [84000, 78600],
        700 => [98000, 91700],
        800 => [112000, 104800],
        900 => [126000, 117900],
        1000 => [140000, 130900],
        1500 => [210000, 196350],
        2000 => [280000, 261000],
        3000 => [420000, 391500],
        4000 => [560000, 520000],
        5000 => [700000, 650000],
    ],
];
