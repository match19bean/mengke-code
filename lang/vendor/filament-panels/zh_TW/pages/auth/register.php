<?php

return [

    'title' => '註冊',

    'heading' => '註冊',

    'actions' => [

        'login' => [
            'before' => '或',
            'label'  => '登入目前帳號',
        ],

    ],

    'form' => [

        'email' => [
            'label' => 'Email帳號',
        ],

        'name' => [
            'label' => '姓名',
        ],

        'password' => [
            'label'                => '密碼',
            'validation_attribute' => '密碼',
        ],

        'password_confirmation' => [
            'label' => '請再次輸入密碼',
        ],

        'actions' => [

            'register' => [
                'label' => '註冊',
            ],

        ],

    ],

    'notifications' => [

        'throttled' => [
            'title' => '嘗試註冊過於頻繁',
            'body'  => '請在 :seconds 秒後重新嘗試',
        ],

    ],

];
