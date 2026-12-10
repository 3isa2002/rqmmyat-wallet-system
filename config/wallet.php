<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Currency & Supported Currencies
    |--------------------------------------------------------------------------
    */
    'default_currency' => env('WALLET_DEFAULT_CURRENCY', 'EGP'),

    'supported_currencies' => ['EGP', 'USD'],

    /*
    |--------------------------------------------------------------------------
    | Decimal Precision Scale (bcmath)
    |--------------------------------------------------------------------------
    */
    'scale' => 2,

    /*
    |--------------------------------------------------------------------------
    | Server-Side Transfer Fee Configuration
    |--------------------------------------------------------------------------
    | Fees are computed strictly on the server using bcmath:
    | raw_fee = amount * (percentage / 100), clamped between [min_fee, max_fee].
    */
    'fees' => [
        'percentage' => (string) env('WALLET_FEE_PERCENTAGE', '1.50'),
        'min_fee' => (string) env('WALLET_FEE_MIN', '2.00'),
        'max_fee' => (string) env('WALLET_FEE_MAX', '50.00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transfer Validation Limits
    |--------------------------------------------------------------------------
    */
    'limits' => [
        'min_transfer_amount' => (string) env('WALLET_MIN_TRANSFER_AMOUNT', '1.00'),
        'max_transfer_amount' => (string) env('WALLET_MAX_TRANSFER_AMOUNT', '100000.00'),
        'recent_transactions_limit' => 10,
        'max_per_page' => 100,
        'default_per_page' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Idempotency Protection Settings
    |--------------------------------------------------------------------------
    */
    'idempotency' => [
        'header_name' => 'Idempotency-Key',
        'ttl_hours' => (int) env('WALLET_IDEMPOTENCY_TTL_HOURS', 24),
        'lock_timeout_seconds' => 30,
    ],
];
