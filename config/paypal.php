<?php

/*
 * PayPal REST API settings. Get the sandbox Client ID and Secret from
 * https://developer.paypal.com/dashboard/applications/sandbox
 */
return [
    // sandbox while testing, live for real payments.
    'mode' => env('PAYPAL_MODE', 'sandbox'),

    'client_id' => env('PAYPAL_CLIENT_ID'),
    'client_secret' => env('PAYPAL_CLIENT_SECRET'),

    // The currency PayPal charges in.
    'currency' => env('PAYPAL_CURRENCY', 'USD'),

    // How many PayPal-currency units one unit of the store's prices is worth.
    // The store's prices are already in dollars, so 1. (If prices were in EGP, this would be e.g. 0.02.)
    'exchange_rate' => (float) env('PAYPAL_EXCHANGE_RATE', 1),

    'base_url' => [
        'sandbox' => 'https://api-m.sandbox.paypal.com',
        'live' => 'https://api-m.paypal.com',
    ],
];
