<?php

$cacheTimeoutSeconds = (int) env('EPUB_READER_CACHE_TIMEOUT_SECONDS', 600);

return [
    // 授權驗證器：用於驗證使用者是否有權限閱讀電子書
    'authorizer' => null,

    // 安全設定
    'security' => [
        'enforce_authorizer'         => env('EPUB_READER_ENFORCE_AUTHORIZER', false),
        'log_denied_requests'        => env('EPUB_READER_LOG_DENIED_REQUESTS', true),
        'legacy_deprecation_enabled' => env('EPUB_READER_LEGACY_DEPRECATION_ENABLED', true),
        'legacy_sunset'              => env('EPUB_READER_LEGACY_SUNSET', '2026-12-31'),
        'legacy_route_names'         => [
            'epub-reader.reading',
            'api.epub-reader.reading',
            'epub-reader.reading.get',
            'epub-reader.reading.set',
            'api.epub-reader.reading.get',
            'api.epub-reader.reading.set',
        ],
    ],

    // 電子書對應的 Eloquent Model
    'ebookable_model' => null,

    // 自訂電子書查詢邏輯（可選）
    'ebookable_query' => null,

    // 佇列設定：用於處理耗時的 EPUB locations 計算
    'queue' => [
        'connection'       => null, // null 使用預設連線
        'name'             => 'long-running-queue', // 佇列名稱
        'lock_ttl_minutes' => 10, // 工作鎖定時間
    ],

    // Locations 計算與快取設定
    'cache' => [
        // URL 解析器：用於生成 EPUB 檔案的存取 URL
        'location_url_resolver' => [\App\Support\EpubLocationUrlResolver::class, 'resolve'],

        // ⚠️ 已棄用：Puppeteer 版本的腳本路徑（driver='node' 時不使用）
        'script_path' => base_path('node-scripts/fetch-epub-data.js'),

        // Node.js 執行檔路徑（null 使用系統預設）
        'node_binary' => null,

        // 計算逾時時間（秒）
        'timeout_seconds' => $cacheTimeoutSeconds,

        // ⚠️ 已棄用：Puppeteer 相關設定（driver='node' 時不使用）
        'disable_web_security' => env('EPUB_READER_DISABLE_WEB_SECURITY', true),
        'epub_locations_break' => env('EPUB_LOCATIONS_BREAK', '1024'),

        'env' => [
            // ⚠️ 以下 Puppeteer 設定已棄用，改用 Node 版本後不需要
            // 保留是為了向下相容，未來版本可移除
            // 'PUPPETEER_TIMEOUT_MS'           => env('PUPPETEER_TIMEOUT_MS', '595000'),
            // 'PUPPETEER_PROTOCOL_TIMEOUT_MS'  => env('PUPPETEER_PROTOCOL_TIMEOUT_MS', '600000'),
            // 'PUPPETEER_POLL_MAX_MS'          => env('PUPPETEER_POLL_MAX_MS', '595000'),
            // 'PUPPETEER_POLL_STEP_TIMEOUT_MS' => env('PUPPETEER_POLL_STEP_TIMEOUT_MS', '4000'),
            // 'PUPPETEER_DISABLE_WEB_SECURITY' => env('EPUB_READER_DISABLE_WEB_SECURITY', true) ? 'true' : 'false',
            // 'PUPPETEER_EXECUTABLE_PATH'      => env('PUPPETEER_EXECUTABLE_PATH', '/usr/bin/google-chrome'),
        ],

        // 引擎選擇：'node' (推薦) | 'puppeteer' (舊版)
        'driver' => env('EPUB_LOCATION_ENGINE', 'node'),

        // Node 版本腳本路徑
        'node_script_path' => env('EPUB_NODE_SCRIPT_PATH', base_path('node-scripts/compute-epub-locations.js')),

        // DEK 快取改版：命中快取時不再額外讀 S3 .dek
        'dek_v2' => env('EPUB_READER_DEK_CACHE_V2', true),

        // 章節快取安全失效：使用索引刪除，避免 Redis KEYS 掃描
        'safe_invalidation' => env('EPUB_READER_CHUNK_SAFE_INVALIDATION', true),

        // 章節快取清理批次大小（避免一次刪除大量 key 造成尖峰）
        'invalidation_batch_size' => env('EPUB_READER_CACHE_INVALIDATION_BATCH_SIZE', 200),

        // 每個批次間的暫停微秒（0 表示不暫停）
        'invalidation_batch_pause_microseconds' => env('EPUB_READER_CACHE_INVALIDATION_PAUSE_US', 0),

        // Redis Set 清理時 SSCAN 每次抓取數量
        'invalidation_scan_count' => env('EPUB_READER_CACHE_INVALIDATION_SCAN_COUNT', 200),

        // 快取觀測指標保存時間（秒）
        'metrics_ttl_seconds' => env('EPUB_READER_CACHE_METRICS_TTL', 2592000),

        // CloudFront 簽名 URL 的短期快取 TTL（秒）
        'cloudfront_sign_ttl_seconds' => env('EPUB_READER_CLOUDFRONT_SIGN_CACHE_TTL', 60),

        // S3 設定（使用與 s3-ebook-unlocking 相同的環境變數）
        's3' => [
            'bucket'                => env('AWS_BUCKET_EBOOK_UNLOCKING'),
            'region'                => env('AWS_DEFAULT_REGION', 'ap-northeast-1'),
            'aws_access_key_id'     => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'aws_secret_access_key' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
        ],
    ],

    // EPUB 章節內容快取設定
    'chunk_cache' => [
        'driver' => env('EPUB_CHUNK_CACHE_DRIVER', 'redis'),
    ],

    // 維護清理設定
    'maintenance' => [
        'cleanup_disk'      => 'local', // 清理的磁碟
        'cleanup_directory' => 'epub', // 清理的目錄
    ],

    // 儲存設定
    'storage' => [
        'disk'       => 's3-ebook-unlocking', // 使用的 filesystem disk
        'visibility' => 'private', // 檔案可見性
    ],

    // AWS KMS 加密設定
    'kms' => [
        'key_id' => env('EPUB_READER_KMS_KEY_ID', null),
        'region' => env('EPUB_READER_KMS_REGION', 'ap-northeast-1'),
    ],

    // CloudFront CDN 設定
    'cloudfront' => [
        'enabled'          => env('EPUB_READER_CLOUDFRONT_ENABLED', false),
        'domain'           => env('EPUB_READER_CLOUDFRONT_DOMAIN'),
        'key_pair_id'      => env('EPUB_READER_CLOUDFRONT_KEY_PAIR_ID'),
        'private_key_path' => env('EPUB_READER_CLOUDFRONT_PRIVATE_KEY_PATH'),
    ],

    // 前端 UI 配置
    'ui' => [
        'back_route' => env('EPUB_READER_BACK_ROUTE', '/member/bookshelf'),
        'back_title' => env('EPUB_READER_BACK_TITLE', '返回我的書櫃'),
    ],

    // 路由設定
    'routes' => [
        'prefix'      => 'epub-reader', // Web 路由前綴
        'api_prefix'  => 'api/v1/epub-reader', // API 路由前綴
        'route_names' => [
            'web' => 'epub-reader.',
            'api' => 'api.epub-reader.',
        ],
        'middleware'     => ['web', 'auth'], // Web 中介層
        'api_middleware' => ['api', 'auth:sanctum'], // API 中介層
    ],

    // Inertia.js 整合設定
    'inertia' => [
        'enabled'   => false, // 是否啟用 Inertia 渲染
        'component' => 'Ebook/Reader', // Inertia 元件路徑
    ],

    // 閱讀器預設設定
    'reader' => [
        // 可選：指定 profile 套用整組閱讀器參數；null 代表不套用 profile（維持現有各鍵設定）
        'profile' => env('EPUB_READER_PROFILE', null),
        // 可選：依環境指定 profile。當 `profile` 未設定時，才會採用這個映射。
        'profile_by_env' => [
            'production' => env('EPUB_READER_PROFILE_PRODUCTION', null),
            'staging'    => env('EPUB_READER_PROFILE_STAGING', null),
            'local'      => env('EPUB_READER_PROFILE_LOCAL', null),
            'testing'    => env('EPUB_READER_PROFILE_TESTING', null),
        ],

        'nav_loading_delay_ms'                 => env('EPUB_READER_NAV_LOADING_DELAY_MS', 300), // 切頁開始後，延遲多久才顯示「頁面切換中」
        'nav_loading_timeout_ms'               => env('EPUB_READER_NAV_LOADING_TIMEOUT_MS', 3000), // 頁面切換中 最長可顯示時間
        'nav_loading_content_ready_timeout_ms' => env('EPUB_READER_NAV_LOADING_CONTENT_READY_TIMEOUT_MS', 1000), // 內容就緒等待的「配置上限」，但實際快速關閉會先用 120~250ms 的短窗優先收斂
        'copy_protection'                      => [
            'enabled'            => env('EPUB_READER_COPY_PROTECTION_ENABLED', true),
            'notify_enabled'     => env('EPUB_READER_COPY_PROTECTION_NOTIFY', true),
            'notify_throttle_ms' => env('EPUB_READER_COPY_PROTECTION_NOTIFY_THROTTLE_MS', 8000),
        ],
        'capture_protection' => [
            'enabled'     => env('EPUB_READER_CAPTURE_PROTECTION_ENABLED', true),
            'mode'        => env('EPUB_READER_CAPTURE_PROTECTION_MODE', 'strict'),
            'reader_only' => env('EPUB_READER_CAPTURE_PROTECTION_READER_ONLY', true),
        ],
        'watermark_protection' => [
            'enabled'     => env('EPUB_READER_WATERMARK_PROTECTION_ENABLED', true),
            'reader_only' => env('EPUB_READER_WATERMARK_PROTECTION_READER_ONLY', true),
            'mode'        => env('EPUB_READER_WATERMARK_PROTECTION_MODE', 'traceable'),
            'template'    => env(
                'EPUB_READER_WATERMARK_PROTECTION_TEMPLATE',
                'UID:{userHash} SID:{sessionFragment} T:{timestampBucket} PID:{productId}',
            ),
            'opacity'          => env('EPUB_READER_WATERMARK_PROTECTION_OPACITY', 0.24),
            'rotation_seconds' => env('EPUB_READER_WATERMARK_PROTECTION_ROTATION_SECONDS', 90),
            'grid_gap'         => env('EPUB_READER_WATERMARK_PROTECTION_GRID_GAP', 160),
        ],
        'chunk_retry_policy' => [
            'max_retries'   => env('EPUB_READER_CHUNK_RETRY_MAX_RETRIES', 2),
            'base_delay_ms' => env('EPUB_READER_CHUNK_RETRY_BASE_DELAY_MS', 350),
            'max_delay_ms'  => env('EPUB_READER_CHUNK_RETRY_MAX_DELAY_MS', 2000),
            'jitter_ratio'  => env('EPUB_READER_CHUNK_RETRY_JITTER_RATIO', 0.2),
        ],
        'restore_progress' => [
            'timeout_ms'     => env('EPUB_READER_RESTORE_TIMEOUT_MS', 12000),
            'strategy_order' => ['cfi', 'chapter', 'percentage', 'page'],
        ],
        'prefetch' => [
            'relocated_window' => [
                'ahead'  => env('EPUB_READER_PREFETCH_RELOCATED_AHEAD', 2),
                'behind' => env('EPUB_READER_PREFETCH_RELOCATED_BEHIND', 1),
            ],
            'page_navigation' => [
                'next_page' => [
                    'depth'           => env('EPUB_READER_PREFETCH_NEXT_DEPTH', 1),
                    'behind_depth'    => env('EPUB_READER_PREFETCH_NEXT_BEHIND_DEPTH', 1),
                    'include_current' => env('EPUB_READER_PREFETCH_NEXT_INCLUDE_CURRENT', false),
                ],
                'chapter_jump' => [
                    'depth'           => env('EPUB_READER_PREFETCH_CHAPTER_JUMP_DEPTH', 1),
                    'behind_depth'    => env('EPUB_READER_PREFETCH_CHAPTER_JUMP_BEHIND_DEPTH', 1),
                    'include_current' => env('EPUB_READER_PREFETCH_CHAPTER_JUMP_INCLUDE_CURRENT', true),
                ],
            ],
        ],

        // profile 範本：可透過 EPUB_READER_PROFILE 指向其中一個 key
        // 注意：若未設定 profile，這裡不會生效。
        'profiles' => [
            'balanced' => [
                'chunk_retry_policy' => [
                    'max_retries'   => 2,
                    'base_delay_ms' => 350,
                    'max_delay_ms'  => 2000,
                    'jitter_ratio'  => 0.2,
                ],
                'restore_progress' => [
                    'timeout_ms'     => 12000,
                    'strategy_order' => ['cfi', 'chapter', 'percentage', 'page'],
                ],
                'prefetch' => [
                    'relocated_window' => [
                        'ahead'  => 2,
                        'behind' => 1,
                    ],
                    'page_navigation' => [
                        'next_page' => [
                            'depth'           => 1,
                            'behind_depth'    => 1,
                            'include_current' => false,
                        ],
                        'chapter_jump' => [
                            'depth'           => 1,
                            'behind_depth'    => 1,
                            'include_current' => true,
                        ],
                    ],
                ],
            ],
            'aggressive' => [
                'chunk_retry_policy' => [
                    'max_retries'   => 3,
                    'base_delay_ms' => 250,
                    'max_delay_ms'  => 1800,
                    'jitter_ratio'  => 0.15,
                ],
                'restore_progress' => [
                    'timeout_ms'     => 10000,
                    'strategy_order' => ['cfi', 'chapter', 'percentage', 'page'],
                ],
                'prefetch' => [
                    'relocated_window' => [
                        'ahead'  => 3,
                        'behind' => 1,
                    ],
                    'page_navigation' => [
                        'next_page' => [
                            'depth'           => 2,
                            'behind_depth'    => 1,
                            'include_current' => true,
                        ],
                        'chapter_jump' => [
                            'depth'           => 2,
                            'behind_depth'    => 1,
                            'include_current' => true,
                        ],
                    ],
                ],
            ],
            'conservative' => [
                'chunk_retry_policy' => [
                    'max_retries'   => 1,
                    'base_delay_ms' => 500,
                    'max_delay_ms'  => 3000,
                    'jitter_ratio'  => 0.25,
                ],
                'restore_progress' => [
                    'timeout_ms'     => 14000,
                    'strategy_order' => ['chapter', 'cfi', 'percentage', 'page'],
                ],
                'prefetch' => [
                    'relocated_window' => [
                        'ahead'  => 1,
                        'behind' => 0,
                    ],
                    'page_navigation' => [
                        'next_page' => [
                            'depth'           => 1,
                            'behind_depth'    => 0,
                            'include_current' => false,
                        ],
                        'chapter_jump' => [
                            'depth'           => 1,
                            'behind_depth'    => 0,
                            'include_current' => true,
                        ],
                    ],
                ],
            ],
        ],
    ],

    // 離線閱讀設定
    'offline' => [
        'token_ttl_seconds' => 300, // Token 有效期（秒）
        'key_ttl_seconds'   => 60, // 金鑰有效期（秒）
    ],

    // 資料表名稱設定
    'tables' => [
        'ebooks'           => 'ebooks',
        'reading_progress' => 'ebook_reading_progress',
        'reading_metrics'  => 'ebook_reading_daily_metrics',
    ],

    'dek_cache' => [
        'enabled'     => env('EPUB_DEK_CACHE_ENABLED', true),
        'ttl_seconds' => env('EPUB_DEK_CACHE_TTL', 3600),
    ],
];
