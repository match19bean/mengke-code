<?php

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use CptwAndYunwu\EpubReader\Services\EpubLocationProcessService;

beforeEach(function (): void {
    config()->set('epub-reader.cache.driver', 'puppeteer');
    config()->set('epub-reader.cache.s3.bucket', 'unlocking-ebook');
});

function makeProcessTestEbook(): EbookableContract
{
    return new class () implements EbookableContract {
        public function getEbookId(): int|string
        {
            return 999;
        }

        public function getEbookEisbn(): string
        {
            return 'EISBN-PROCESS-001';
        }

        public function getEbookTitle(): string
        {
            return 'Process Test';
        }

        public function getEbookStoragePath(): string
        {
            return 'publisher/process-test';
        }

        public function getEbookPreviewRatio(): float
        {
            return 0.2;
        }

        public function getEbookStyle(): string
        {
            return 'horizontal';
        }
    };
}

it('dispatches node mode with generated s3 url', function (): void {
    config()->set('epub-reader.cache.driver', 'node');
    $service = new EpubLocationProcessService();
    $ebook = makeProcessTestEbook();

    $calledUrl = null;
    $result = $service->execute(
        $ebook,
        fn (string $url): array => throw new RuntimeException("unexpected puppeteer call: {$url}"),
        function (string $url) use (&$calledUrl): array {
            $calledUrl = $url;

            return [
                'output'    => '{"ok":true}',
                'error'     => '',
                'exit_code' => 0,
                'command'   => 'node',
            ];
        }
    );

    expect($result['status'])->toBe('ok')
        ->and($result['mode'])->toBe('node')
        ->and($calledUrl)->toBe('s3://unlocking-ebook/publisher/process-test/EISBN-PROCESS-001/EISBN-PROCESS-001.epub')
        ->and($result['target_url'])->toBe($calledUrl);
});

it('dispatches puppeteer mode with resolver url', function (): void {
    config()->set('epub-reader.cache.driver', 'puppeteer');
    config()->set('epub-reader.cache.location_url_resolver', fn (EbookableContract $ebookable): string => "https://example.com/{$ebookable->getEbookId()}");
    $service = new EpubLocationProcessService();
    $ebook = makeProcessTestEbook();

    $calledUrl = null;
    $result = $service->execute(
        $ebook,
        function (string $url) use (&$calledUrl): array {
            $calledUrl = $url;

            return [
                'output'    => '{"ok":true}',
                'error'     => '',
                'exit_code' => 0,
                'command'   => 'puppeteer',
            ];
        },
        fn (string $url): array => throw new RuntimeException("unexpected node call: {$url}")
    );

    expect($result['status'])->toBe('ok')
        ->and($result['mode'])->toBe('puppeteer')
        ->and($calledUrl)->toBe('https://example.com/999')
        ->and($result['target_url'])->toBe($calledUrl);
});

it('returns resolver_not_callable when resolver is missing in puppeteer mode', function (): void {
    config()->set('epub-reader.cache.driver', 'puppeteer');
    config()->set('epub-reader.cache.location_url_resolver', null);

    $service = new EpubLocationProcessService();
    $ebook = makeProcessTestEbook();

    $result = $service->execute(
        $ebook,
        fn (string $url): array => throw new RuntimeException("unexpected puppeteer call: {$url}"),
        fn (string $url): array => throw new RuntimeException("unexpected node call: {$url}")
    );

    expect($result)->toBe(['status' => 'resolver_not_callable']);
});

it('returns invalid_target_url when resolver output is empty', function (): void {
    config()->set('epub-reader.cache.driver', 'puppeteer');
    config()->set('epub-reader.cache.location_url_resolver', fn (): string => '');

    $service = new EpubLocationProcessService();
    $ebook = makeProcessTestEbook();

    $result = $service->execute(
        $ebook,
        fn (string $url): array => throw new RuntimeException("unexpected puppeteer call: {$url}"),
        fn (string $url): array => throw new RuntimeException("unexpected node call: {$url}")
    );

    expect($result['status'])->toBe('invalid_target_url')
        ->and($result['target_url'] ?? null)->toBe('');
});
