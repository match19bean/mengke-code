<?php

namespace App\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'ulid', type: 'string', example: '01HQZABCDE12345678901234'),
        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
        new OA\Property(property: 'email_verified_at', type: 'string', format: 'date-time', example: null, nullable: true),
        new OA\Property(property: 'company_id', type: 'integer', example: 0),
        new OA\Property(property: 'avatar_url', type: 'string', example: '/assets/img/celebrities/blank.png'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2024-01-01T00:00:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2024-01-01T00:00:00.000000Z'),
    ]
)]
#[OA\Schema(
    schema: 'AuthResponse',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'success'),
        new OA\Property(
            property: 'data',
            properties: [
                new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                new OA\Property(property: 'token', type: 'string', example: '1|abc123xyz456...'),
            ],
            type: 'object'
        ),
    ]
)]
#[OA\Schema(
    schema: 'ErrorResponse',
    properties: [
        new OA\Property(property: 'source', type: 'string', example: 'AuthService'),
        new OA\Property(property: 'message', type: 'string', example: '錯誤訊息描述'),
    ]
)]
#[OA\Schema(
    schema: 'ValidationErrorResponse',
    properties: [
        new OA\Property(property: 'source', type: 'string', example: 'Frontend Login'),
        new OA\Property(property: 'message', type: 'string', example: 'Email address is required.'),
    ]
)]
class UserSchema {}
