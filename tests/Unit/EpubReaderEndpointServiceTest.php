<?php

use App\Services\EpubReaderEndpointService;

it('builds endpoint map from configured prefixes', function (): void {
    config()->set('epub-reader.routes.prefix', 'epub-reader');
    config()->set('epub-reader.routes.api_prefix', 'api/v1/epub-reader');

    $service = app(EpubReaderEndpointService::class);
    $endpoints = $service->build('book-123');

    expect($endpoints['webBase'])->toBe('/epub-reader')
        ->and($endpoints['webPaths']['manifest'])->toBe('/epub-reader/manifest/book-123/')
        ->and($endpoints['webPaths']['chunk'])->toBe('/epub-reader/chunk/book-123/{chunkId}')
        ->and($endpoints['apiPaths']['manifest'])->toBe('/api/v1/epub-reader/manifest/book-123/')
        ->and($endpoints['apiPaths']['chunk'])->toBe('/api/v1/epub-reader/chunk/book-123/{chunkId}');
});
