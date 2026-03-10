<?php

use CptwAndYunwu\EpubReader\Services\EpubLocationPayloadService;

it('extracts valid location payload', function (): void {
    $service = new EpubLocationPayloadService();

    $result = $service->extract(json_encode([
        'totalPages' => 123,
        'location'   => 'encoded-location',
        'error'      => '',
    ], JSON_UNESCAPED_UNICODE) ?: '');

    expect($result['status'])->toBe('ok')
        ->and($result['data']['totalPages'] ?? null)->toBe(123)
        ->and($result['data']['location'] ?? null)->toBe('encoded-location');
});

it('returns invalid json status when output cannot be decoded', function (): void {
    $service = new EpubLocationPayloadService();

    $result = $service->extract('not-a-json');

    expect($result)->toBe(['status' => 'invalid_json']);
});

it('returns payload error status when script reports error message', function (): void {
    $service = new EpubLocationPayloadService();

    $result = $service->extract(json_encode([
        'totalPages' => 100,
        'location'   => 'encoded-location',
        'error'      => 'boom',
    ], JSON_UNESCAPED_UNICODE) ?: '');

    expect($result['status'])->toBe('payload_error')
        ->and($result['error'] ?? null)->toBe('boom');
});

it('returns invalid payload status when required fields are missing', function (): void {
    $service = new EpubLocationPayloadService();

    $result = $service->extract(json_encode([
        'totalPages' => 0,
        'error'      => '',
    ], JSON_UNESCAPED_UNICODE) ?: '');

    expect($result['status'])->toBe('invalid_payload')
        ->and($result['total_pages'] ?? null)->toBe(0)
        ->and($result['has_location'] ?? null)->toBeFalse();
});
