<?php

/*
 * Store settings used at checkout. Shipping cost is worked out on the subtotal after the coupon discount.
 * free_over: the order ships free when that amount is reached (null = never free).
 */
return [
    'currency_symbol' => '$',

    // Printed at the top of invoices. Change these to your real store details (or set them in .env).
    'store' => [
        'name' => env('STORE_NAME', 'AI Powered E-commerce'),
        'address' => env('STORE_ADDRESS', '123 Market Street, Cairo, Egypt'),
        'email' => env('STORE_EMAIL', 'support@example.com'),
        'phone' => env('STORE_PHONE', '+20 100 000 0000'),
    ],

    // Starting shipping methods only: the migration copied them into the shipping_methods table.
    // Manage shipping in the admin panel (Shipping Methods); changing this list has no effect any more.
    'shipping' => [
        'standard' => [
            'label' => 'Standard Delivery',
            'description' => '3-5 business days',
            'cost' => 10.00,
            'free_over' => 100.00,
        ],
        'express' => [
            'label' => 'Express Delivery',
            'description' => '1-2 business days',
            'cost' => 25.00,
            'free_over' => null,
        ],
        'pickup' => [
            'label' => 'Local Pickup',
            'description' => 'Collect from our store',
            'cost' => 0.00,
            'free_over' => null,
        ],
    ],

    'default_shipping' => 'standard',
];
