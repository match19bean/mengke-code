<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponseTrait
{
    /**
     * @param  array<int|string, mixed>  $data
     */
    protected function successResponse(array $data = [], string $message = 'Success', int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'status'  => true,
            'message' => $message,
            'data'    => $data,
        ], $statusCode, options: JSON_UNESCAPED_UNICODE);
    }

    protected function errorResponse(string $message = 'Error', int $statusCode = 400): JsonResponse
    {
        return response()->json([
            'status'  => false,
            'message' => $message,
        ], $statusCode, options: JSON_UNESCAPED_UNICODE);
    }
}
