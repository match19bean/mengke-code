<?php

return [

    'label' => '帳號資訊',

    'form' => [

        'email' => [
            'label' => 'Email帳號',
        ],

        'name' => [
            'label' => '姓名',
        ],

        'password' => [
            'label'                => '新密碼',
            'validation_attribute' => '密碼',
        ],

        'password_confirmation' => [
            'label'                => '請再次輸入密碼',
            'validation_attribute' => '密碼確認',
        ],

        'current_password' => [
            'label'                => '目前密碼',
            'below_content'        => '為了安全，請先確認目前密碼再繼續。',
            'validation_attribute' => '目前密碼',
        ],

        'actions' => [

            'save' => [
                'label' => '儲存變更',
            ],

        ],

    ],

    'multi_factor_authentication' => [
        'label' => '雙因素驗證 (2FA)',
    ],

    'notifications' => [

        'email_change_verification_sent' => [
            'title' => '已寄出 Email 變更確認',
            'body'  => '已寄出變更 Email 至 :email 的確認信，請查收並完成驗證。',
        ],

        'saved' => [
            'title' => '儲存成功',
        ],

    ],

    'actions' => [

        'cancel' => [
            'label' => '取消',
        ],

    ],

];
