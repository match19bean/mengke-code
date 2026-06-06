<?php

namespace App\Docs\Schemas;

use OpenApi\Attributes as OA;

/**
 * 課程與課程會議相關的 OpenAPI Schema 定義。
 */
#[OA\Schema(
    schema: 'CourseMeeting',
    title: '課程會議',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 10),
        new OA\Property(property: 'ulid', type: 'string', example: '01HQZDEF12345678901234567'),
        new OA\Property(property: 'title', type: 'string', example: '第 1 週 五十音', nullable: true),
        new OA\Property(property: 'start_at', type: 'string', format: 'date-time', example: '2026-06-10T19:00:00.000000Z'),
        new OA\Property(property: 'end_at', type: 'string', format: 'date-time', example: '2026-06-10T21:00:00.000000Z'),
        new OA\Property(property: 'status', type: 'string', enum: ['scheduled', 'started', 'ended', 'cancelled'], example: 'scheduled'),
        new OA\Property(
            property: 'meeting_url',
            description: '依請求者身分與時間動態回傳：未登入為 null；已報名學生於上課前 15 分鐘~結束間為 join_url；本人老師/admin 一律為 join_url。start_url 不在此，需另呼叫 start-meeting。',
            type: 'string',
            nullable: true,
            example: 'https://zoom.us/j/987654321'
        ),
    ]
)]
#[OA\Schema(
    schema: 'Course',
    title: '課程',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'ulid', type: 'string', example: '01HQZABCDE12345678901234'),
        new OA\Property(property: 'title', type: 'string', example: '日文初級班'),
        new OA\Property(property: 'subtitle', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'status', type: 'string', enum: ['draft', 'published', 'archived'], example: 'published'),
        new OA\Property(property: 'language', type: 'string', nullable: true, example: 'ja'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'language'),
        new OA\Property(property: 'difficulty', type: 'string', nullable: true, example: 'beginner'),
        new OA\Property(
            property: 'teacher',
            type: 'object',
            nullable: true,
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 1),
                new OA\Property(property: 'display_name', type: 'string', example: '王老師'),
            ]
        ),
        new OA\Property(property: 'max_students', type: 'integer', nullable: true, example: 20),
        new OA\Property(
            property: 'meetings',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/CourseMeeting')
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-30T00:00:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-30T00:00:00.000000Z'),
    ]
)]
#[OA\Schema(
    schema: 'CourseStoreRequest',
    title: '建立課程請求',
    required: ['user_teacher_id', 'title'],
    properties: [
        new OA\Property(property: 'user_teacher_id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: '日文初級班'),
        new OA\Property(property: 'subtitle', type: 'string', nullable: true),
        new OA\Property(property: 'cover_image', type: 'string', nullable: true),
        new OA\Property(property: 'language', type: 'string', nullable: true, example: 'ja'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'language'),
        new OA\Property(property: 'difficulty', type: 'string', nullable: true, example: 'beginner'),
        new OA\Property(property: 'primary_tags', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
        new OA\Property(property: 'schedule_days', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
        new OA\Property(property: 'schedule_text', type: 'string', nullable: true),
        new OA\Property(property: 'max_students', type: 'integer', nullable: true, example: 20),
        new OA\Property(property: 'is_limited_time', type: 'boolean', nullable: true, example: false),
        new OA\Property(property: 'limited_until', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'allow_repeat_enrollment', type: 'boolean', nullable: true),
        new OA\Property(property: 'repeat_enrollment_limit', type: 'integer', nullable: true),
        new OA\Property(property: 'requires_homework_review', type: 'boolean', nullable: true),
        new OA\Property(property: 'goal', type: 'string', nullable: true),
        new OA\Property(property: 'outline', type: 'array', items: new OA\Items(type: 'object'), nullable: true),
        new OA\Property(property: 'status', type: 'string', enum: ['draft', 'published', 'archived'], nullable: true),
    ]
)]
#[OA\Schema(
    schema: 'CourseMeetingStoreRequest',
    title: '建立課程會議請求',
    required: ['start_at', 'end_at'],
    properties: [
        new OA\Property(property: 'title', type: 'string', nullable: true, example: '第 1 週 五十音'),
        new OA\Property(property: 'start_at', type: 'string', format: 'date-time', example: '2026-06-10 19:00:00'),
        new OA\Property(property: 'end_at', type: 'string', format: 'date-time', example: '2026-06-10 21:00:00'),
        new OA\Property(property: 'status', type: 'string', enum: ['scheduled', 'started', 'ended', 'cancelled'], nullable: true),
    ]
)]
#[OA\Schema(
    schema: 'CourseResponse',
    title: '單一課程回應',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'success'),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/Course'),
            ]
        ),
    ]
)]
#[OA\Schema(
    schema: 'CourseMeetingResponse',
    title: '單一會議回應',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'success'),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/CourseMeeting'),
            ]
        ),
    ]
)]
#[OA\Schema(
    schema: 'StartMeetingResponse',
    title: '開課 start_url 回應',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'success'),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'start_url', type: 'string', example: 'https://zoom.us/s/987654321?zak=...'),
            ]
        ),
    ]
)]
class CourseSchema {}
