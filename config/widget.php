<?php

return [
    'jwt' => [
        'secret'    => env('WIDGET_JWT_SECRET'),
        'algorithm' => 'HS256',
        'ttl'       => 3600,  // 1 hour
        'issuer'    => env('APP_URL', 'https://aitehub.com'),
    ],

    'rate_limits' => [
        'token_exchange'        => 30,   // 每分鐘每 IP
        'server_token_exchange' => 20,   // 每分鐘每 IP
        'similar'               => 60,   // 每分鐘每 merchant
        'search'                => 30,   // 每分鐘每 merchant（需呼叫 OpenAI Embedding）
        'product_upsert'        => 60,   // 每分鐘每 merchant
        'product_batch_upsert'  => 20, // 每分鐘每 merchant
        'product_status'        => 120, // 每分鐘每 merchant
    ],

    'demo' => [
        'real_public_key'   => env('WIDGET_DEMO_REAL_PUBLIC_KEY', ''),
        'real_product_id'   => env('WIDGET_DEMO_REAL_PRODUCT_ID', ''),
        'sample_public_key' => env('WIDGET_DEMO_SAMPLE_PUBLIC_KEY', 'pk_xxxxxxxxxxxxx'),
        'sample_product_id' => env('WIDGET_DEMO_SAMPLE_PRODUCT_ID', 'PRODUCT_SKU_001'),
    ],
];
