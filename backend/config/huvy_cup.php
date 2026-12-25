<?php

return [
    'delivery_fee' => (int) env('HUVY_DELIVERY_FEE', 15000),
    'free_shipping_threshold' => (int) env('HUVY_FREE_SHIPPING_THRESHOLD', 150000),

    'sugar_levels' => [0, 30, 50, 70, 100],
    'ice_levels' => [0, 30, 50, 70, 100],
    'default_sugar_level' => 100,
    'default_ice_level' => 100,

    'topping' => [
        'max_types' => 5,
        'max_quantity_per_topping' => 2,
        'max_total_portions' => 6,
    ],

    'cart' => [
        'max_item_quantity' => 20,
        'max_note_length' => 255,
    ],

    'payment_methods' => ['cash', 'banking'],

    'checkout_token_ttl_minutes' => (int) env('HUVY_CHECKOUT_TOKEN_TTL_MINUTES', 15),

    'bank_info' => [
        'bank_name' => env('HUVY_BANK_NAME', ''),
        'account_number' => env('HUVY_BANK_ACCOUNT_NUMBER', ''),
        'account_name' => env('HUVY_BANK_ACCOUNT_NAME', ''),
    ],
];
