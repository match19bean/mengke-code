<?php

return [

    'title' => '重設密碼通知信',

    'heading' => '重設密碼通知信',

    'actions' => [

        'login' => [
            'label' => '回到登入頁',
        ],

    ],

    'form' => [

        'email' => [
            'label' => '請填入Email帳號',
        ],

        'actions' => [

            'request' => [
                'label' => '送出重設密碼通知信',
            ],

        ],

    ],

    'notifications' => [

        'sent' => [
            'body' => '如果帳號Email不存在，系統將不會寄出忘記密碼通知信',
        ],

        'throttled' => [
            'title' => 'Too many requests',
            'body'  => 'Please try again in :seconds seconds.',
        ],

    ],

];
