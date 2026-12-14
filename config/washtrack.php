<?php

return [
    'shop_name' => env('WASH_SHOP_NAME', 'WashTrack Laundry Shop'),
    'shop_address' => env('WASH_SHOP_ADDRESS', '123 Rizal Avenue, Brgy. San Isidro'),
    'shop_contact' => env('WASH_SHOP_CONTACT', '0917-555-0199'),
    'currency_symbol' => env('WASH_CURRENCY_SYMBOL', '₱'),
    'claim_stub_prefix' => env('WASH_CLAIM_STUB_PREFIX', 'LND'),
    'express_premium_type' => env('WASH_EXPRESS_PREMIUM_TYPE', 'percentage'),
    'express_premium_value' => (float) env('WASH_EXPRESS_PREMIUM_VALUE', 25.00),
    'claim_instructions' => [
        'Present this claim stub when picking up your laundry.',
        'Full payment via Cash or GCash is required before laundry release.',
        'If this claim stub is lost, bring valid identification and verify your registered contact number.',
        'Please inspect your items at the counter upon release.',
    ],
];
