<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'EmailLoginRequest',
    title: 'Email 登入',
    required: ['email', 'password'],
    properties: [
        new OA\Property(property: 'email', description: '電子郵件', type: 'string', format: 'email', example: 'john@example.com'),
        new OA\Property(property: 'password', description: '密碼', type: 'string', format: 'password', example: 'password123'),
    ]
)]
#[OA\Schema(
    schema: 'SocialLoginRequest',
    title: '第三方登入',
    required: ['provider', 'provider_user_id'],
    properties: [
        new OA\Property(property: 'provider', description: '第三方登入來源', type: 'string', example: 'google', enum: ['google', 'line', 'facebook', 'apple']),
        new OA\Property(property: 'provider_user_id', description: '第三方平台的使用者 ID', type: 'string', example: '1234567890'),
    ]
)]
#[OA\Post(
    path: '/api/login',
    description: "支援兩種登入方式：\n1. **Email + 密碼**：傳入 `email` 與 `password`。\n2. **第三方登入**：傳入 `provider` 與 `provider_user_id`（需已透過 `/socialRegister` 完成綁定）。",
    summary: '登入',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            oneOf: [
                new OA\Schema(ref: '#/components/schemas/EmailLoginRequest'),
                new OA\Schema(ref: '#/components/schemas/SocialLoginRequest'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 200,
            description: '登入成功',
            content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')
        ),
        new OA\Response(
            response: 401,
            description: '帳號或密碼錯誤 / 找不到對應的第三方帳號',
            content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
        ),
        new OA\Response(
            response: 422,
            description: '驗證失敗',
            content: new OA\JsonContent(ref: '#/components/schemas/ValidationErrorResponse')
        ),
    ]
)]
class LoginDoc {}
