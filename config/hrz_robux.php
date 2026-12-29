<?php

return [
    'minimum' => env('HRZ_RBX_MIN', 10),
    'maximum' => env('HRZ_RBX_MAX', 5000),
    'normal' => env('HRZ_RBX_REGULAR_RATE', 140),
    'launch' => env('HRZ_RBX_LAUNCH_RATE', 131),
    // Satu kode opsional. Harga per Robux untuk kode ini harus lebih murah dari tarif aktif.
    'voucher' => env('HRZ_RBX_VOUCHER', ''),
    'voucher_rate' => env('HRZ_RBX_VOUCHER_RATE', 0),
    // Filter tampilan Snap. Hapus pilihan bila kanal belum tersedia di akun merchant.
    'methods' => [
        'all' => ['Semua metode', []],
        'qr' => ['QRIS', ['other_qris']],
        'wallet' => ['Dompet digital', ['gopay', 'shopeepay', 'dana', 'ovo']],
        'bank' => ['Virtual account', ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel', 'cimb_va', 'bsi_va', 'danamon_va', 'seabank_va']],
        'card' => ['Kartu', ['credit_card']],
        'cash' => ['Gerai ritel', ['indomaret', 'alfamart']],
    ],
];
