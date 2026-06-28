<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/verify/resend',
    summary: '重新發送驗證碼',
    description: '依 type（sms / email）對 identifier 重發 OTP，60 秒內冷卻會回 422。',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['type', 'identifier'],
            properties: [
                new OA\Property(property: 'type', type: 'string', enum: ['sms', 'email'], example: 'sms'),
                new OA\Property(property: 'identifier', type: 'string', description: '手機號或 email（依 type）', example: '0912345678'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(response: 200, description: '已重新發送'),
        new OA\Response(response: 422, description: '冷卻中 / 參數錯誤', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
class ResendDoc
{
}
