<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/verify/sms',
    summary: '手機簡訊驗證',
    description: '提交手機收到的 6 位數驗證碼，通過後寫入 phone_verified_at。',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['phone', 'code'],
            properties: [
                new OA\Property(property: 'phone', type: 'string', example: '0912345678'),
                new OA\Property(property: 'code', type: 'string', example: '123456'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(response: 200, description: '驗證成功'),
        new OA\Response(response: 422, description: '驗證碼錯誤 / 過期 / 次數過多', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
#[OA\Post(
    path: '/api/verify/email',
    summary: 'Email 驗證',
    description: '提交 Email 收到的 6 位數驗證碼，通過後寫入 email_verified_at。',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'code'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                new OA\Property(property: 'code', type: 'string', example: '123456'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(response: 200, description: '驗證成功'),
        new OA\Response(response: 422, description: '驗證碼錯誤 / 過期 / 次數過多', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
class VerifyDoc
{
}
