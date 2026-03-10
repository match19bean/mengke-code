<?php

return [

    'label' => '關閉',

    'modal' => [

        'heading' => '停用驗證器 App',

        'description' => '確定要停用驗證器 App 嗎？停用後將少一層安全防護。',

        'form' => [

            'code' => [

                'label' => '輸入驗證器 App 顯示的 6 碼數字',

                'validation_attribute' => '驗證碼',

                'actions' => [

                    'use_recovery_code' => [
                        'label' => '改用復原碼',
                    ],

                ],

                'messages' => [

                    'invalid' => '驗證碼錯誤，請再試一次。',

                ],

            ],

            'recovery_code' => [

                'label' => '或輸入復原碼',

                'validation_attribute' => '復原碼',

                'messages' => [

                    'invalid' => '復原碼錯誤，請再試一次。',

                ],

            ],

        ],

        'actions' => [

            'submit' => [
                'label' => '停用驗證器 App',
            ],

        ],

    ],

    'notifications' => [

        'disabled' => [
            'title' => '已停用驗證器 App',
        ],

    ],

];
