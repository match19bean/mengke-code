<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/socialRegister',
    description: '使用第三方 OAuth 資訊建立新帳號，並同步綁定社群帳號。成功後回傳使用者資訊與 Sanctum Token。',
    summary: '第三方帳號註冊',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'provider', 'provider_user_id'],
            properties: [
                new OA\Property(property: 'name', description: '使用者名稱', type: 'string', example: 'John Doe', maxLength: 255),
                new OA\Property(property: 'email', description: '電子郵件', type: 'string', format: 'email', example: 'john@example.com', maxLength: 255),
                new OA\Property(property: 'provider', description: '第三方登入來源', type: 'string', example: 'google', enum: ['google', 'line', 'facebook']),
                new OA\Property(property: 'provider_user_id', description: '第三方平台的使用者 ID', type: 'string', example: '1234567890'),
                new OA\Property(property: 'access_token', description: '第三方 Access Token（選填）', type: 'string', example: 'ya29.abc...', nullable: true),
                new OA\Property(property: 'refresh_token', description: '第三方 Refresh Token（選填）', type: 'string', example: '1//abc...', nullable: true),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 200,
            description: '第三方註冊成功',
            content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')
        ),
        new OA\Response(
            response: 422,
            description: '驗證失敗',
            content: new OA\JsonContent(ref: '#/components/schemas/ValidationErrorResponse')
        ),
        new OA\Response(
            response: 500,
            description: '伺服器錯誤',
            content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
        ),
    ]
)]
class SocialRegisterDoc {}
