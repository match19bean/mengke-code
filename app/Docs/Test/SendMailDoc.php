<?php

namespace App\Docs\Test;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/test/mail',
    summary: '（測試）發送信件',
    description: '抽出寄信管道供測試：自訂收件者、主旨與內容（內容以 HTML 寄出）。僅 admin / super admin token 可呼叫。',
    security: [['Authorization' => []]],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'subject', 'message'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', description: '收件者信箱', example: 'demo@aitehub.com'),
                new OA\Property(property: 'subject', type: 'string', description: '信件主旨', example: '測試信件主旨'),
                new OA\Property(property: 'message', type: 'string', description: '信件內容（支援 HTML）', example: '<p>這是一封測試信件</p>'),
            ]
        )
    ),
    tags: ['Test'],
    responses: [
        new OA\Response(response: 200, description: '已寄出'),
        new OA\Response(response: 403, description: '非 admin / super admin'),
        new OA\Response(response: 422, description: '參數錯誤', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
class SendMailDoc
{
}
