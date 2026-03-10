<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Proxy Configuration
    |--------------------------------------------------------------------------
    |
    | 設定 AI 代理服務的連線資訊。支援 OpenAI 相容格式的 API。
    |
    */

    'proxy' => [
        'url'     => env('GEMINI_PROXY_URL', 'http://host.docker.internal:8045/v1'),
        'api_key' => env('GEMINI_PROXY_API_KEY', env('GEMINI_API_KEY')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Configuration
    |--------------------------------------------------------------------------
    |
    | 指定用於文字生成和圖片生成的 AI 模型。
    |
    */

    'models' => [
        'text'  => env('AI_TEXT_MODEL', 'gemini-3-flash'),
        'image' => env('AI_IMAGE_MODEL', 'gemini-3-pro-image'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Parameters
    |--------------------------------------------------------------------------
    |
    | AI 生成時的預設參數設定。
    |
    */

    'defaults' => [
        'max_tokens'    => 4000,
        'temperature'   => 0.7,
        'timeout'       => 120,
        'image_timeout' => 180,
        'image_size'    => '1024x1024',
    ],

    'fallback' => [
        'enabled'       => env('AI_IMAGE_FALLBACK_ENABLED', true),
        'retry_count'   => (int) env('AI_IMAGE_RETRY_COUNT', 2),
        'retry_delay'   => (int) env('AI_IMAGE_RETRY_DELAY', 2),
        'default_image' => 'assets/img/news/default-news-cover.webp',
    ],
];
