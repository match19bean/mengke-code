<?php

return [

    'label' => '開始設定',

    'modal' => [

        'heading' => '設定驗證器 App',

        'description' => '需要先安裝驗證器 App（例如 Google Authenticator：<x-filament::link href="https://itunes.apple.com/us/app/google-authenticator/id388497605" target="_blank">iOS</x-filament::link>、<x-filament::link href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">Android</x-filament::link>）。',

        'content' => [

            'qr_code' => [

                'instruction' => '請用驗證器 App 掃描此 QR Code：',

                'alt' => '驗證器 App 掃描用 QR Code',

            ],

            'text_code' => [

                'instruction' => '或手動輸入這組金鑰：',

                'messages' => [
                    'copied' => '已複製',
                ],

            ],

            'recovery_codes' => [

                'instruction' => '請妥善保存以下復原碼，只會顯示一次，若遺失裝置將需要用它登入：',

            ],

        ],

        'form' => [

            'code' => [

                'label' => '輸入驗證器 App 顯示的 6 碼數字',

                'validation_attribute' => '驗證碼',

                'below_content' => '之後每次登入或執行敏感操作都需要輸入驗證器 App 的 6 碼數字。',

                'messages' => [

                    'invalid' => '驗證碼錯誤，請再試一次。',

                ],

            ],

        ],

        'actions' => [

            'submit' => [
                'label' => '啟用驗證器 App',
            ],

        ],

    ],

    'notifications' => [

        'enabled' => [
            'title' => '已啟用驗證器 App',
        ],

    ],

];
