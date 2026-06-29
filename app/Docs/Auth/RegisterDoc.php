<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/register',
    description: '使用 email + 密碼建立新帳號，成功後回傳使用者資訊與 Sanctum Token。',
    summary: '一般帳號註冊',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation', 'phone'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'John Doe', description: '使用者名稱'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com', description: '電子郵件（唯一）'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: 'password123', description: '密碼（至少 8 字元）'),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', minLength: 8, example: 'password123', description: '確認密碼（須與 password 相同）'),
                new OA\Property(property: 'phone', description: '台灣手機號碼', type: 'string', example: '0912345678'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 200,
            description: '註冊成功',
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
class RegisterDoc
{
}
