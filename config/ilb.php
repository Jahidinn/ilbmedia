<?php

return [
    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),
    'operations_email' => env('ILB_OPERATIONS_EMAIL'),
    'disk' => env('ILB_PRIVATE_DISK', 'local'),
    'max_file_kb' => (int) env('ILB_MAX_FILE_KB', 10240),
    'access_minutes' => 30,
    'payment_provider' => env('ILB_PAYMENT_PROVIDER', 'midtrans'),
    'midtrans' => [
        'mode' => env('MIDTRANS_MODE', 'test'),
        'channels' => array_map('trim', explode(',', env('MIDTRANS_CHANNELS', 'QRIS,BCA_VA,BNI_VA,BRI_VA,CIMB_VA,PERMATA_VA,MANDIRI_BILL,GOPAY,SHOPEEPAY'))),
        'test_key' => env('MIDTRANS_TEST_KEY'),
        'test_signature_key' => env('MIDTRANS_TEST_SIGNATURE_KEY'),
        'live_key' => env('MIDTRANS_LIVE_KEY'),
        'live_signature_key' => env('MIDTRANS_LIVE_SIGNATURE_KEY'),
    ],
    'xendit' => [
        'mode' => env('XENDIT_MODE', 'test'),
        'test_key' => env('XENDIT_TEST_KEY'),
        'test_token' => env('XENDIT_TEST_TOKEN'),
        'live_key' => env('XENDIT_LIVE_KEY'),
        'live_token' => env('XENDIT_LIVE_TOKEN'),
        'business_id' => env('XENDIT_BUSINESS_ID'),
        'channels' => explode(',', (string) env('XENDIT_CHANNELS', '')),
    ],
];
