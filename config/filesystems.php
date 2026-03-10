<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app'),
            'throw'  => false,
        ],

        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        'tiptap-carousel' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public/tiptap-carousel'),
            'url'        => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        's3' => [
            'driver'                  => 's3',
            'key'                     => env('AWS_ACCESS_KEY_ID'),
            'secret'                  => env('AWS_SECRET_ACCESS_KEY'),
            'region'                  => env('AWS_DEFAULT_REGION'),
            'bucket'                  => env('AWS_BUCKET'),
            'url'                     => env('AWS_URL'),
            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw'                   => false,
        ],

        //上傳圖片 cptw (已複製到 unlocking)
        's3-storage' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'secret' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_STORAGE_UNLOCKING'),
            'url'    => env('AWS_URL_STORAGE_UNLOCKING'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            //            'driver' => 's3',
            //            'key'    => env('AWS_ACCESS_KEY_ID'),
            //            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            //            'region' => env('AWS_DEFAULT_REGION'),
            //            'bucket' => env('AWS_BUCKET_STORAGE'),
            //            'url'    => env('AWS_URL_STORAGE'),
            //            //            'endpoint'                => env('AWS_ENDPOINT'),
            //            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

        //上傳圖片 unlocking
        's3-storage-unlocking' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'secret' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_STORAGE_UNLOCKING'),
            'url'    => env('AWS_URL_STORAGE_UNLOCKING'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

        's3-ebook-cptw' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_EBOOK'),
            'url'    => env('AWS_URL_EBOOK'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

        's3-ebook-unlocking' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'secret' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_EBOOK_UNLOCKING'),
            'url'    => env('AWS_URL_EBOOK_UNLOCKING'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint'    => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'kms_key_id'                 => env('AWS_KMS_KEY_ID'),
            'cloudfront_distribution_id' => env('AWS_CLOUDFRONT_DISTRIBUTION_ID_EBOOK', 'EP3794RH0WU8Q'),
        ],

        's3-storage-unlocking-dev' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'secret' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_EBOOK_UNLOCKING-DEV', 'unlocking-dev'),
            'url'    => env('AWS_URL_EBOOK_UNLOCKING-DEV'. 'https://unlocking-dev.s3.ap-northeast-1.amazonaws.com'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'kms_key_id'              => env('AWS_KMS_KEY_ID'),
        ],

        's3-reports-unlocking' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'secret' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_REPORTS_UNLOCKING', 'unlocking-reports'),
            'url'    => env('AWS_URL_REPORTS_UNLOCKING', 'https://unlocking-reports.s3.ap-northeast-1.amazonaws.com/'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

        'backup' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID_UNLOCKING'),
            'secret' => env('AWS_SECRET_ACCESS_KEY_UNLOCKING'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_BACKUP_UNLOCKING'),
            'url'    => env('AWS_URL_BACKUP_UNLOCKING'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

        'backup_cptw' => [
            'driver' => 's3',
            'key'    => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET_BACKUP'),
            'url'    => env('AWS_URL_BACKUP'),
            //            'endpoint'                => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
