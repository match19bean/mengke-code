<?php

return [

    'title' => '驗證Email',

    'heading' => '驗證Email',

    'actions' => [

        'resend_notification' => [
            'label' => '重新發送',
        ],

    ],

    'messages' => [
        'notification_not_received' => '尚未收到Email驗證通知?',
        'notification_sent'         => '系統已經將Email驗證通知發到您的 :email ，請依照 Email 中的步驟完成您的 Email 驗證.',
    ],

    'notifications' => [

        'notification_resent' => [
            'title' => 'Email驗證通知已寄出.',
        ],

        'notification_resend_throttled' => [
            'title' => '申請次數過於頻繁',
            'body'  => '請於 :seconds 秒之後重新申請.',
        ],

    ],

];
