<?php

use CptwAndYunwu\EpubReader\Services\ReaderManifestService;

it('builds reader manifest payload with normalized toc titles', function (): void {
    $service = new ReaderManifestService();

    $manifest = $service->build([
        'version'      => 1,
        'content_type' => 'application/epub+zip',
        'spine'        => [['href' => 'chapter-1.xhtml']],
        'toc'          => [
            [
                'label'    => 'Chapter 1',
                'title'    => '',
                'children' => [
                    [
                        'label' => '',
                        'title' => 'Section 1.1',
                    ],
                ],
            ],
        ],
        'files' => [
            [
                'id'         => 'chapter-1',
                'path'       => 'OEBPS/Text/chapter-1.xhtml',
                'media_type' => 'application/xhtml+xml',
                'properties' => null,
            ],
        ],
        'start_pack'  => ['OEBPS/Text/chapter-1.xhtml'],
        'totalPages'  => 12,
        'location'    => ['start' => 'epubcfi(...)'],
        'key_version' => 'kv-1',
    ], 'Reader Title');

    expect($manifest['metadata']['title'] ?? null)->toBe('Reader Title')
        ->and($manifest['toc'][0]['title'] ?? null)->toBe('Chapter 1')
        ->and($manifest['toc'][0]['children'][0]['label'] ?? null)->toBe('Section 1.1')
        ->and($manifest['resources'][0]['href'] ?? null)->toBe('OEBPS/Text/chapter-1.xhtml')
        ->and($manifest['resources'][0]['type'] ?? null)->toBe('application/xhtml+xml')
        ->and($manifest['totalPages'] ?? null)->toBe(12)
        ->and($manifest['location'] ?? null)->toBe(['start' => 'epubcfi(...)'])
        ->and($manifest['key_version'] ?? null)->toBe('kv-1');
});

it('determines rebuild necessity based on required fields and toc title consistency', function (): void {
    $service = new ReaderManifestService();

    expect($service->needsRebuild([
        'totalPages'  => 10,
        'location'    => ['start' => 'epubcfi(...)'],
        'toc'         => [['label' => 'Chapter', 'title' => 'Chapter']],
        'key_version' => 'kv-1',
    ]))->toBeFalse();

    expect($service->needsRebuild([
        'location'    => ['start' => 'epubcfi(...)'],
        'toc'         => [],
        'key_version' => 'kv-1',
    ]))->toBeTrue();

    expect($service->needsRebuild([
        'totalPages' => 10,
        'location'   => ['start' => 'epubcfi(...)'],
        'toc'        => [],
    ]))->toBeTrue();

    expect($service->needsRebuild([
        'totalPages'  => 10,
        'location'    => ['start' => 'epubcfi(...)'],
        'toc'         => [['label' => 'Chapter', 'title' => '']],
        'key_version' => 'kv-1',
    ]))->toBeTrue();
});
