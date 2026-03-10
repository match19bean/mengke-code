<?php

return [

    'label' => '重新產生復原碼',

    'modal' => [

        'heading' => '重新產生驗證器 App 復原碼',

        'description' => '若遺失復原碼，可在此重新產生，舊的復原碼會立即失效。',

        'form' => [

            'code' => [

                'label' => '輸入驗證器 App 顯示的 6 碼數字',

                'validation_attribute' => '驗證碼',

                'messages' => [

                    'invalid' => '驗證碼錯誤，請再試一次。',

                ],

            ],

            'password' => [

                'label' => '或輸入目前的密碼',

                'validation_attribute' => '密碼',

            ],

        ],

        'actions' => [

            'submit' => [
                'label' => '重新產生復原碼',
            ],

        ],

    ],

    'notifications' => [

        'regenerated' => [
            'title' => '已產生新的驗證器 App 復原碼',
        ],

    ],

    'show_new_recovery_codes' => [

        'modal' => [

            'heading' => '新的復原碼',

            'description' => '請妥善保存以下復原碼，只會顯示一次，若遺失裝置將需要用它登入：',

            'actions' => [

                'submit' => [
                    'label' => '關閉',
                ],

            ],

        ],

    ],

];
