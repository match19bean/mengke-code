<?php

return [
    'mailpit_dashboard_port'     => env('FORWARD_MAILPIT_DASHBOARD_PORT', 8025),
    'date_format'                => 'Y-m-d',
    'aitehub_url'                => env('AITEHUB_URL', 'https://aitehub.com'),
    'enable_2fa'                 => env('ENABLE_2FA', false),
    'ecpay_invoice_iv'           => env('ECPAY_INVOICE_IV', 'q9jcZX8Ib9LM8wYk'),
    'ecpay_invoice_key'          => env('ECPAY_INVOICE_KEY', 'ejCk326UnaZWKisg'),
    'ecpay_invoice_merchant_id'  => env('ECPAY_INVOICE_MERCHANTID', '2000132'),
    'ecpay_invoice_began_at'     => env('ECPAY_INVOICE_BEGAN_AT', now()->format('Y-m-d H:i:s')),
    'ecpay_payment_iv'           => env('ECPAY_PAYMENT_IV', 'EkRm7iFT261dpevs'),
    'ecpay_payment_key'          => env('ECPAY_PAYMENT_KEY', 'pwFHCqoQZGmho4w6'),
    'ecpay_payment_merchant_id'  => env('ECPAY_PAYMENT_MERCHANTID', '3002607'),
    'show_register_button'       => env('SHOW_REGISTER_BUTTON', false),
    'trial_run'                  => env('TRIAL_RUN', false),
    'subdomain'                  => env('SUBDOMAIN', 'platform.test'),
    'show_filament_render_hooks' => env('SHOW_FILAMENT_RENDER_HOOKS', false),
    'ebook_debug_mode'           => env('EBOOK_DEBUG_MODE', false),
    'ebook_reader_route'         => env('EBOOK_READER_ROUTE', 'epub-reader.reader'),
    'ebook_preview_route'        => env('EBOOK_PREVIEW_ROUTE', 'epub-reader.preview'),
    'ebook_location_base_url'    => env('EBOOK_LOCATION_BASE_URL')
        ?: (env('APP_ENV') === 'local' ? 'http://nginx' : env('APP_URL')),
    'ebook_disable_web_security'    => env('EBOOK_DISABLE_WEB_SECURITY', false),
    'product_home_category_1_id'    => env('PRODUCT_HOME_CATEGORY_1_ID', 2),
    'product_home_category_2_id'    => env('PRODUCT_HOME_CATEGORY_2_ID', 15),
    'product_home_category_3_id'    => env('PRODUCT_HOME_CATEGORY_3_ID', 6),
    'product_cover_height'          => env('PRODUCT_COVER_HEIGHT', 592),
    'product_cover_width'           => env('PRODUCT_COVER_WIDTH', 444),
    'ebook_email'                   => env('EBOOK_EMAIL', 'admin@admin.com'),
    'review_email'                  => env('REVIEW_EMAIL', 'admin@admin.com'),
    'order_email'                   => env('ORDER_EMAIL', 'order@unlocking.today'),
    'invoice_email'                 => env('INVOICE_EMAIL', 'admin@admin.com'),
    'aws_cloudfront_expire_minutes' => env('AWS_CLOUDFRONT_EXPIRE_MINUTES', 1),
    'invoice_issue_after_days'      => env('INVOICE_ISSUE_AFTER_DAYS', 6),
    'report_disk'                   => env('S3_REPORT_DISK', 'public'),
    'epub_validation'               => [
        'active_gate_enabled' => env('EPUB_VALIDATION_ACTIVE_GATE_ENABLED', true),
        'block_pending'       => env('EPUB_VALIDATION_BLOCK_PENDING', true),
        'schedule_enabled'    => env('EPUB_VALIDATION_SCHEDULE_ENABLED', true),
        'schedule_time'       => env('EPUB_VALIDATION_SCHEDULE_TIME', '04:20'),
        'queue_connection'    => env('EPUB_VALIDATION_QUEUE_CONNECTION', 'redis-long-running'),
        'queue_name'          => env('EPUB_VALIDATION_QUEUE_NAME', 'long-running-queue'),
        'fail_mail_enabled'   => env('EPUB_VALIDATION_FAIL_MAIL_ENABLED', true),
        'fail_mail_fallback'  => env('EPUB_VALIDATION_FAIL_MAIL_FALLBACK'),
    ],
    'login_max_attempts'  => env('LOGIN_MAX_ATTEMPTS', 3),
    'login_decay_seconds' => env('LOGIN_DECAY_SECONDS', 86400),
    'fastapi_url'         => env('FASTAPI_URL', 'http://fastapi_app'),
    'company_ip'          => env('COMPANY_IP', '127.0.0.1, 27.147.28.215'),
    'search_rate_limit'   => env('SEARCH_RATE_LIMIT', 10),
    'tiptap_preview'      => [
        'character_limit' => env('TIPTAP_PREVIEW_CHARACTER_LIMIT', 200),
        'node_limit'      => env('TIPTAP_PREVIEW_NODE_LIMIT', 2),
    ],
    'company_pages' => [
        'aitehub' => [
            'view_namespace' => 'components.aitehub',
            'templates'      => [
                'home' => 'main',
            ],
            'static_pages' => [],
        ],
        'jenny-lei' => [
            'view_namespace' => 'components.jenny-lei',
            'templates'      => [
                'home'      => 'main',
                'news_list' => 'news-lists',
                'news_item' => 'news',
                'team'      => 'team-lists',
            ],
            'static_pages' => [],
            'news_filters' => [
                'exclude_team_member_title' => '何志培 醫師',
            ],
            'team_filters' => [
                [
                    'team_id' => 2,
                    'mode'    => 'only',
                    'title'   => '何志培 醫師',
                ],
                [
                    'team_id' => '*',
                    'mode'    => 'exclude',
                    'title'   => '何志培 醫師',
                ],
            ],
        ],
        'yunwu' => [
            'view_namespace' => 'components.yunwu',
            'templates'      => [
                'home'      => 'main',
                'news_list' => 'news-lists',
                'news_item' => 'news',
            ],
            'static_pages' => [
                'rental',
                'about-us',
                'intro',
                'volunteer',
                'donation',
            ],
        ],
    ],
    'mfa_required' => env('MFA_REQUIRED', false),
    /*
    |--------------------------------------------------------------------------
    | 到期自動停用對象設定
    |--------------------------------------------------------------------------
    | key：Eloquent Model::class
    | value：
    |   - cache_tags: （可選）對應要清掉的 Cache::tags([]) 陣列
    |   - column_active: （可選）啟用欄位，預設 'active'
    |   - column_end_date: （可選）到期欄位，預設 'end_date'
    */
    'expiration_targets' => [],
];
