<?php

namespace App\Docs\Test;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/test/sms',
    summary: '（測試）發送簡訊',
    description: '抽出簡訊發送管道供測試：自訂手機號與訊息內容，走正式 SMSService。僅 admin / super admin token 可呼叫。',
    security: [['Authorization' => []]],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['phone', 'message'],
            properties: [
                new OA\Property(property: 'phone', type: 'string', description: '台灣手機號（09 開頭 10 碼）', example: '0912345678'),
                new OA\Property(property: 'message', type: 'string', description: '簡訊內容', example: '這是一封測試簡訊'),
            ]
        )
    ),
    tags: ['Test'],
    responses: [
        new OA\Response(response: 200, description: '已發送'),
        new OA\Response(response: 403, description: '非 admin / super admin，或號碼在黑名單'),
        new OA\Response(response: 422, description: '參數錯誤', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        new OA\Response(response: 500, description: '簡訊發送失敗', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
class SendSmsDoc
{
}
