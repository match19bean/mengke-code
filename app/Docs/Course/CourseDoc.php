<?php

namespace App\Docs\Course;

use OpenApi\Attributes as OA;

/**
 * 課程（Course）CRUD API 的 OpenAPI 文件。
 *
 * GET 端點為公開（帶 Authorization token 時會影響內嵌 meetings 的 meeting_url）；
 * 寫入端點需 Sanctum token，且限該課程本人老師或 admin。
 */
#[OA\Get(
    path: '/api/courses',
    description: '列出課程（公開）。帶 token 時，內嵌會議的 meeting_url 會依身分回傳。',
    summary: '課程列表',
    tags: ['Course'],
    responses: [
        new OA\Response(response: 200, description: '成功'),
    ]
)]
#[OA\Get(
    path: '/api/courses/{course}',
    description: '取得課程詳情（公開），含 meetings 清單。',
    summary: '課程詳情',
    tags: ['Course'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '成功', content: new OA\JsonContent(ref: '#/components/schemas/CourseResponse')),
        new OA\Response(response: 404, description: '找不到課程'),
    ]
)]
#[OA\Post(
    path: '/api/courses',
    description: '建立課程。需 Sanctum token，且為本人老師（user_teacher_id 屬於自己）或 admin。',
    summary: '建立課程',
    security: [['Authorization' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourseStoreRequest')),
    tags: ['Course'],
    responses: [
        new OA\Response(response: 200, description: '建立成功', content: new OA\JsonContent(ref: '#/components/schemas/CourseResponse')),
        new OA\Response(response: 401, description: '未登入'),
        new OA\Response(response: 403, description: '無權限'),
        new OA\Response(response: 500, description: '驗證失敗', content: new OA\JsonContent(ref: '#/components/schemas/ValidationErrorResponse')),
    ]
)]
#[OA\Put(
    path: '/api/courses/{course}',
    description: '更新課程。需 Sanctum token，且為本人老師或 admin。',
    summary: '更新課程',
    security: [['Authorization' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourseStoreRequest')),
    tags: ['Course'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '更新成功', content: new OA\JsonContent(ref: '#/components/schemas/CourseResponse')),
        new OA\Response(response: 403, description: '無權限'),
        new OA\Response(response: 404, description: '找不到課程'),
    ]
)]
#[OA\Delete(
    path: '/api/courses/{course}',
    description: '刪除課程（軟刪除）。需 Sanctum token，且為本人老師或 admin。',
    summary: '刪除課程',
    security: [['Authorization' => []]],
    tags: ['Course'],
    parameters: [
        new OA\Parameter(name: 'course', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(response: 200, description: '刪除成功'),
        new OA\Response(response: 403, description: '無權限'),
        new OA\Response(response: 404, description: '找不到課程'),
    ]
)]
class CourseDoc {}
