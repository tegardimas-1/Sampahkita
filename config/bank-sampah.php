<?php

return [
    'rts' => ['RT 31', 'RT 57', 'RT 35'],
    'admin' => [
        'name' => env('BANK_SAMPAH_ADMIN_NAME', 'Administrator'),
        'email' => env('BANK_SAMPAH_ADMIN_EMAIL'),
        'password' => env('BANK_SAMPAH_ADMIN_PASSWORD'),
    ],
    'withdrawal' => [
        'minimum' => (int) env('BANK_SAMPAH_WITHDRAWAL_MINIMUM', 10000),
        'fee' => env('BANK_SAMPAH_WITHDRAWAL_FEE') === null || env('BANK_SAMPAH_WITHDRAWAL_FEE') === ''
            ? null
            : (int) env('BANK_SAMPAH_WITHDRAWAL_FEE'),
    ],
];
