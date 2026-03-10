<?php

return [

    'title' => '登入',

    'heading' => '登入帳號',

    'actions' => [

        'register' => [
            'before' => '或是',
            'label'  => '註冊帳號',
        ],

        'request_password_reset' => [
            'label' => '忘記密碼',
        ],

    ],

    'form' => [

        'email' => [
            'label' => 'Email帳號',
        ],

        'password' => [
            'label' => '密碼',
        ],

        'remember' => [
            'label' => '記住我',
        ],

        'actions' => [

            'authenticate' => [
                'label' => '登入',
            ],

        ],

    ],

    'multi_factor' => [

        'heading' => '請驗證身分',

        'subheading' => '為繼續登入，請先完成身分驗證。',

        'form' => [

            'provider' => [
                'label' => '選擇驗證方式',
            ],

            'actions' => [

                'authenticate' => [
                    'label' => '確認登入',
                ],

            ],

        ],

    ],

    'messages' => [

        'failed' => '所提供的帳號密碼與資料庫中的記錄不相符。',

    ],

    'notifications' => [

        'throttled' => [
            'title' => '嘗試登入次數過多。請在 :seconds 秒後重試。',
        ],

    ],

];
