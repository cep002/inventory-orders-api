<?php

return [
    'environment' => env('EBAY_ENVIRONMENT', 'sandbox'),
    'client_id' => env('EBAY_CLIENT_ID'),
    'client_secret' => env('EBAY_CLIENT_SECRET'),
    'base_url' => env('EBAY_ENVIRONMENT', 'sandbox') === 'production'
        ? 'https://api.ebay.com'
        : 'https://api.sandbox.ebay.com',
];
