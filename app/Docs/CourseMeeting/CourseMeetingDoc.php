<?php

namespace App\Docs\CourseMeeting;

use OpenApi\Attributes as OA;

/**
 * 課程會議（CourseMeeting）CRUD + 開課 API 的 OpenAPI 文件。
 *
 * 巢狀於課程之下。GET 公開（meeting_url 依身分/時間回傳）；
 * 寫入與開課需 Sanctum token，且限該課程本人老師或 admin。
 */
#[OA\Get(
    path: '/api/courses/{course}/meetings',
    description: '列出指定課程的所有會議（公開）。',
    summary: '會議列表',
    tags: ['CourseMeeting'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '成功'),
        new OA\Response(response: 404, description: '找不到課程'),
    ]
)]
#[OA\Get(
    path: '/api/courses/{course}/meetings/{meeting}',
    description: '取得單一會議詳情（公開）。meeting_url 依請求者身分與上課時間動態回傳。',
    summary: '會議詳情',
    tags: ['CourseMeeting'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'meeting', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '成功', content: new OA\JsonContent(ref: '#/components/schemas/CourseMeetingResponse')),
        new OA\Response(response: 404, description: '找不到課程或會議'),
    ]
)]
#[OA\Post(
    path: '/api/courses/{course}/meetings',
    description: '建立會議並串接 Zoom 產生連結。需 Sanctum token，限本人老師或 admin。',
    summary: '建立會議',
    security: [['Authorization' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourseMeetingStoreRequest')),
    tags: ['CourseMeeting'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '建立成功', content: new OA\JsonContent(ref: '#/components/schemas/CourseMeetingResponse')),
        new OA\Response(response: 401, description: '未登入'),
        new OA\Response(response: 403, description: '無權限'),
    ]
)]
#[OA\Put(
    path: '/api/courses/{course}/meetings/{meeting}',
    description: '更新會議並同步 Zoom。需 Sanctum token，限本人老師或 admin。',
    summary: '更新會議',
    security: [['Authorization' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourseMeetingStoreRequest')),
    tags: ['CourseMeeting'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'meeting', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '更新成功', content: new OA\JsonContent(ref: '#/components/schemas/CourseMeetingResponse')),
        new OA\Response(response: 403, description: '無權限'),
        new OA\Response(response: 404, description: '找不到課程或會議'),
    ]
)]
#[OA\Delete(
    path: '/api/courses/{course}/meetings/{meeting}',
    description: '刪除會議並同步刪除 Zoom 會議。需 Sanctum token，限本人老師或 admin。',
    summary: '刪除會議',
    security: [['Authorization' => []]],
    tags: ['CourseMeeting'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'meeting', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '刪除成功'),
        new OA\Response(response: 403, description: '無權限'),
        new OA\Response(response: 404, description: '找不到課程或會議'),
    ]
)]
#[OA\Get(
    path: '/api/courses/{course}/meetings/{meeting}/start-meeting',
    description: '老師開課：即時取得含 ZAK token 的 start_url（限上課前 2 小時內）。需 Sanctum token，限本人老師或 admin。',
    summary: '老師開課取得 start_url',
    security: [['Authorization' => []]],
    tags: ['CourseMeeting'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'meeting', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '成功', content: new OA\JsonContent(ref: '#/components/schemas/StartMeetingResponse')),
        new OA\Response(response: 403, description: '無權限'),
        new OA\Response(response: 404, description: '會議尚未建立 Zoom 連結'),
        new OA\Response(response: 422, description: '尚未開放（距上課超過 2 小時）'),
    ]
)]
class CourseMeetingDoc {}
