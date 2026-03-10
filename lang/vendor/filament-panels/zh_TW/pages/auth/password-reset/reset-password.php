<?php

return [

    'title' => '重設密碼',

    'heading' => '重設密碼',

    'form' => [

        'email' => [
            'label' => 'Email帳號',
        ],

        'password' => [
            'label'                => '密碼',
            'validation_attribute' => '密碼',
        ],

        'password_confirmation' => [
            'label' => '請再次輸入密碼',
        ],

        'actions' => [

            'reset' => [
                'label' => '重設密碼',
            ],

        ],

    ],

    'notifications' => [

        'throttled' => [
            'title' => 'Too many reset attempts',
            'body'  => 'Please try again in :seconds seconds.',
        ],

    ],

];
