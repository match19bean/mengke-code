<?php

use CptwAndYunwu\EpubReader\Services\EpubLocationExecutorService;

it('parses s3 protocol url', function (): void {
    $service = new EpubLocationExecutorService();

    $parsed = $service->parseS3Url('s3://demo-bucket/path/to/book.epub', 'ap-northeast-1');

    expect($parsed)->toBe([
        'bucket' => 'demo-bucket',
        'key'    => 'path/to/book.epub',
        'region' => 'ap-northeast-1',
    ]);
});

it('parses virtual host s3 url', function (): void {
    $service = new EpubLocationExecutorService();

    $parsed = $service->parseS3Url('https://demo-bucket.s3.us-west-2.amazonaws.com/path/to/book.epub');

    expect($parsed)->toBe([
        'bucket' => 'demo-bucket',
        'key'    => 'path/to/book.epub',
        'region' => 'us-west-2',
    ]);
});

it('parses path style s3 url', function (): void {
    $service = new EpubLocationExecutorService();

    $parsed = $service->parseS3Url('https://s3.ap-northeast-1.amazonaws.com/demo-bucket/path/to/book.epub');

    expect($parsed)->toBe([
        'bucket' => 'demo-bucket',
        'key'    => 'path/to/book.epub',
        'region' => 'ap-northeast-1',
    ]);
});

it('returns null for invalid s3 url', function (): void {
    $service = new EpubLocationExecutorService();

    expect($service->parseS3Url('https://example.com/not-s3'))->toBeNull();
});

it('returns node executable error for puppeteer mode when binary is missing', function (): void {
    $service = new EpubLocationExecutorService();

    $result = $service->runPuppeteerLocationFetch(
        'https://example.com/ebook',
        null,
        '/tmp/fetch-epub-data.js',
        [],
        60,
        base_path()
    );

    expect($result['exit_code'])->toBe(127)
        ->and($result['error'])->toBe('node executable not found.');
});

it('returns invalid s3 url error in node mode', function (): void {
    $service = new EpubLocationExecutorService();
    $scriptPath = tempnam(sys_get_temp_dir(), 'epub-node-script-');
    if ($scriptPath === false) {
        throw new RuntimeException('Unable to create temporary script file.');
    }

    $result = $service->runNodeLocationFetch(
        'https://example.com/not-s3',
        '/usr/bin/node',
        $scriptPath,
        [],
        60,
        base_path(),
        fn (string $url): ?array => $service->parseS3Url($url)
    );

    expect($result['exit_code'])->toBe(1)
        ->and($result['error'])->toBe('Invalid S3 URL: https://example.com/not-s3');

    @unlink($scriptPath);
});
