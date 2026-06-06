<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Zoom Server-to-Server OAuth 憑證
    |--------------------------------------------------------------------------
    |
    | 平台持有一組 Zoom App（Server-to-Server OAuth）憑證，
    | 用於以平台帳號身分呼叫 Zoom REST API 建立／管理會議。
    | 老師不需擁有 Zoom 帳號，會議一律由平台帳號代為建立。
    |
    */

    // Zoom 帳號 ID，取得 access token 時作為 account_credentials 的識別
    'account_id' => env('ZOOM_ACCOUNT_ID'),

    // Zoom App 的 Client ID，用於 OAuth Basic 驗證
    'client_id' => env('ZOOM_CLIENT_ID'),

    // Zoom App 的 Client Secret，用於 OAuth Basic 驗證（請勿外洩）
    'client_secret' => env('ZOOM_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Zoom API 端點
    |--------------------------------------------------------------------------
    |
    | token_url 用於換取 access token；api_base_url 為所有會議相關 API 的前綴。
    | 為固定常數，毋須環境變數覆寫。
    |
    */

    // 取得 access token 的 OAuth 端點
    'token_url' => 'https://zoom.us/oauth/token',

    // Zoom REST API v2 的基底 URL
    'api_base_url' => 'https://api.zoom.us/v2',

    /*
    |--------------------------------------------------------------------------
    | 連結開放時間窗
    |--------------------------------------------------------------------------
    |
    | 控制學生與老師取得會議連結的時間限制。
    |
    */

    // 學生：上課開始前幾分鐘起可取得 join_url（now ∈ [start_at − N 分鐘, end_at]）
    'student_join_lead_minutes' => 15,

    // 老師：上課開始前幾小時內可取得 start_url（避開 ZAK token 2 小時過期限制）
    'teacher_start_lead_hours' => 2,
];
