<?php

return [
    // 三竹簡訊 API 網域（PDF 寫 {三竹網域名稱}，需向三竹申請後填入）
    'url' => env('SMS_URL'),

    // 三竹帳號 / 密碼
    'account'  => env('SMS_ACC', ''),
    'password' => env('SMS_MIMA', ''),

    // 點數低於此門檻時發送通知
    'points_warning' => env('SMS_POINTS_WARNING', 1),
];
