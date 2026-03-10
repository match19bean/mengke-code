<?php

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use CptwAndYunwu\EpubReader\Services\CloudfrontUrlService;
use CptwAndYunwu\EpubReader\Services\ReaderPageDataService;
use CptwAndYunwu\EpubReader\Services\ReadingProgressSettingsService;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    config()->set('epub-reader.storage.disk', 'local');
    config()->set('epub-reader.routes.prefix', 'epub-reader');
    config()->set('epub-reader.routes.api_prefix', 'api/v1/epub-reader');
    config()->set('epub-reader.reader.chunk_retry_policy.max_retries', 4);
    config()->set('epub-reader.reader.chunk_retry_policy.base_delay_ms', 120);
    config()->set('epub-reader.reader.chunk_retry_policy.max_delay_ms', 1800);
    config()->set('epub-reader.reader.chunk_retry_policy.jitter_ratio', 0.35);
    config()->set('epub-reader.reader.restore_progress.timeout_ms', 15000);
    config()->set('epub-reader.reader.restore_progress.strategy_order', ['chapter', 'cfi', 'percentage']);
    config()->set('epub-reader.reader.prefetch.relocated_window.ahead', 3);
    config()->set('epub-reader.reader.prefetch.relocated_window.behind', 2);
    config()->set('epub-reader.reader.prefetch.page_navigation.next_page.depth', 2);
    config()->set('epub-reader.reader.prefetch.page_navigation.next_page.behind_depth', 1);
    config()->set('epub-reader.reader.prefetch.page_navigation.next_page.include_current', true);
    config()->set('epub-reader.reader.prefetch.page_navigation.chapter_jump.depth', 4);
    config()->set('epub-reader.reader.prefetch.page_navigation.chapter_jump.behind_depth', 2);
    config()->set('epub-reader.reader.prefetch.page_navigation.chapter_jump.include_current', false);
    config()->set('epub-reader.reader.copy_protection.enabled', true);
    config()->set('epub-reader.reader.copy_protection.notify_enabled', true);
    config()->set('epub-reader.reader.copy_protection.notify_throttle_ms', 8000);
    config()->set('epub-reader.reader.capture_protection.enabled', true);
    config()->set('epub-reader.reader.capture_protection.mode', 'strict');
    config()->set('epub-reader.reader.capture_protection.reader_only', true);
    config()->set('epub-reader.reader.watermark_protection.enabled', true);
    config()->set('epub-reader.reader.watermark_protection.reader_only', true);
    config()->set('epub-reader.reader.watermark_protection.mode', 'traceable');
    config()->set(
        'epub-reader.reader.watermark_protection.template',
        'UID:{userHash} SID:{sessionFragment} T:{timestampBucket} PID:{productId}'
    );
    config()->set('epub-reader.reader.watermark_protection.opacity', 0.18);
    config()->set('epub-reader.reader.watermark_protection.rotation_seconds', 75);
    config()->set('epub-reader.reader.watermark_protection.grid_gap', 144);
});

function makeReaderPageDataEbook(
    int|string $id = 'reader-page-ebook',
    bool $ebookTtsEnabled = true,
): EbookableContract {
    return new class ($id, $ebookTtsEnabled) implements EbookableContract {
        public bool $ebook_tts_enabled;

        public function __construct(
            private int|string $id,
            bool $ebookTtsEnabled,
        ) {
            $this->ebook_tts_enabled = $ebookTtsEnabled;
        }

        public function getEbookId(): int|string
        {
            return $this->id;
        }

        public function getEbookEisbn(): string
        {
            return 'EISBN-READER-PAGE';
        }

        public function getEbookTitle(): string
        {
            return 'Reader Page Test';
        }

        public function getEbookStoragePath(): string
        {
            return 'publisher';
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

it('returns reader payload with error status when package is missing', function (): void {
    $service = new ReaderPageDataService(
        app(CloudfrontUrlService::class),
        new ReadingProgressSettingsService()
    );

    $payload = $service->build(
        makeReaderPageDataEbook(),
        null,
        false,
        false,
        false,
        null,
        '',
        false
    );

    expect($payload['status'])->toBe('error')
        ->and($payload['errMessage'])->toBe('電子書準備中')
        ->and($payload['packageSizeBytes'])->toBeNull()
        ->and($payload['ttsEnabled'])->toBeTrue()
        ->and($payload['settings'])->toBeArray()
        ->and($payload['readerProfile'])->toBeNull()
        ->and($payload['endpoints']['webPaths']['reader'])->toContain('/epub-reader/reader/')
        ->and($payload['chunkRetryPolicy']['maxRetries'])->toBe(4)
        ->and($payload['chunkRetryPolicy']['baseDelayMs'])->toBe(120)
        ->and($payload['chunkRetryPolicy']['maxDelayMs'])->toBe(1800)
        ->and($payload['chunkRetryPolicy']['jitterRatio'])->toBe(0.35)
        ->and($payload['restoreProgress']['timeoutMs'])->toBe(15000)
        ->and($payload['restoreProgress']['strategyOrder'])->toBe(['chapter', 'cfi', 'percentage'])
        ->and($payload['prefetch']['relocatedWindow']['ahead'])->toBe(3)
        ->and($payload['prefetch']['relocatedWindow']['behind'])->toBe(2)
        ->and($payload['prefetch']['pageNavigation']['nextPage']['depth'])->toBe(2)
        ->and($payload['prefetch']['pageNavigation']['nextPage']['includeCurrent'])->toBeTrue()
        ->and($payload['prefetch']['pageNavigation']['chapterJump']['depth'])->toBe(4)
        ->and($payload['prefetch']['pageNavigation']['chapterJump']['includeCurrent'])->toBeFalse()
        ->and($payload['copyProtection']['enabled'])->toBeTrue()
        ->and($payload['copyProtection']['notifyEnabled'])->toBeTrue()
        ->and($payload['copyProtection']['notifyThrottleMs'])->toBe(8000)
        ->and($payload['captureProtection']['enabled'])->toBeTrue()
        ->and($payload['captureProtection']['mode'])->toBe('strict')
        ->and($payload['captureProtection']['readerOnly'])->toBeTrue()
        ->and($payload['watermarkProtection']['enabled'])->toBeTrue()
        ->and($payload['watermarkProtection']['mode'])->toBe('traceable')
        ->and($payload['watermarkProtection']['readerOnly'])->toBeTrue()
        ->and($payload['watermarkProtection']['opacity'])->toBe(0.18)
        ->and($payload['watermarkProtection']['rotationSeconds'])->toBe(75)
        ->and($payload['watermarkProtection']['gridGap'])->toBe(144)
        ->and($payload['watermarkProtection']['trace']['productId'])->toBe('reader-page-ebook')
        ->and(strlen($payload['watermarkProtection']['trace']['userHash']))->toBe(12)
        ->and($payload['watermarkProtection']['text'])->toContain('PID:reader-page-ebook');
});

it('returns reader payload with success status when package exists', function (): void {
    $ebook = makeReaderPageDataEbook('reader-page-ebook-2');
    $path = 'publisher/EISBN-READER-PAGE/EISBN-READER-PAGE.pkg.json';
    Storage::disk('local')->put($path, '{"ok":true}');

    $service = new ReaderPageDataService(
        app(CloudfrontUrlService::class),
        new ReadingProgressSettingsService()
    );

    $payload = $service->build(
        $ebook,
        null,
        true,
        false,
        false,
        null,
        '',
        true
    );

    expect($payload['status'])->toBe('success')
        ->and($payload['isPreview'])->toBeTrue()
        ->and($payload['forcePackage'])->toBeTrue()
        ->and($payload['ttsEnabled'])->toBeTrue()
        ->and($payload['packageSizeBytes'])->toBe(strlen('{"ok":true}'))
        ->and($payload['epubUrl'])->toContain('EISBN-READER-PAGE.pkg.json')
        ->and($payload['readerProfile'])->toBeNull()
        ->and($payload['style'])->toBe(1);
});

it('removes ttsRate from payload settings when ebook tts is disabled', function (): void {
    $service = new ReaderPageDataService(
        app(CloudfrontUrlService::class),
        new ReadingProgressSettingsService()
    );

    $payload = $service->build(
        makeReaderPageDataEbook('reader-page-ebook-tts-disabled', false),
        null,
        false,
        true,
        false,
        null,
        '',
        false
    );

    expect($payload['ttsEnabled'])->toBeFalse()
        ->and(array_key_exists('ttsRate', $payload['settings']))->toBeFalse();
});

it('applies configured reader profile overrides', function (): void {
    config()->set('epub-reader.reader.profile', 'test-profile');
    config()->set('epub-reader.reader.profiles.test-profile', [
        'chunk_retry_policy' => [
            'max_retries'   => 9,
            'base_delay_ms' => 222,
            'max_delay_ms'  => 3333,
            'jitter_ratio'  => 0.12,
        ],
        'restore_progress' => [
            'timeout_ms'     => 21000,
            'strategy_order' => ['chapter', 'page'],
        ],
        'prefetch' => [
            'relocated_window' => [
                'ahead'  => 5,
                'behind' => 0,
            ],
            'page_navigation' => [
                'next_page' => [
                    'depth'           => 3,
                    'behind_depth'    => 0,
                    'include_current' => false,
                ],
                'chapter_jump' => [
                    'depth'           => 6,
                    'behind_depth'    => 0,
                    'include_current' => true,
                ],
            ],
        ],
    ]);

    $service = new ReaderPageDataService(
        app(CloudfrontUrlService::class),
        new ReadingProgressSettingsService()
    );

    $payload = $service->build(
        makeReaderPageDataEbook('reader-page-ebook-3'),
        null,
        false,
        false,
        false,
        null,
        '',
        false
    );

    expect($payload['chunkRetryPolicy']['maxRetries'])->toBe(9)
        ->and($payload['readerProfile'])->toBe('test-profile')
        ->and($payload['chunkRetryPolicy']['baseDelayMs'])->toBe(222)
        ->and($payload['chunkRetryPolicy']['maxDelayMs'])->toBe(3333)
        ->and($payload['chunkRetryPolicy']['jitterRatio'])->toBe(0.12)
        ->and($payload['restoreProgress']['timeoutMs'])->toBe(21000)
        ->and($payload['restoreProgress']['strategyOrder'])->toBe(['chapter', 'page'])
        ->and($payload['prefetch']['relocatedWindow']['ahead'])->toBe(5)
        ->and($payload['prefetch']['relocatedWindow']['behind'])->toBe(0)
        ->and($payload['prefetch']['pageNavigation']['nextPage']['depth'])->toBe(3)
        ->and($payload['prefetch']['pageNavigation']['chapterJump']['depth'])->toBe(6);
});

it('falls back to base settings when reader profile is unknown', function (): void {
    config()->set('epub-reader.reader.profile', 'missing-profile');

    $service = new ReaderPageDataService(
        app(CloudfrontUrlService::class),
        new ReadingProgressSettingsService()
    );

    $payload = $service->build(
        makeReaderPageDataEbook('reader-page-ebook-4'),
        null,
        false,
        false,
        false,
        null,
        '',
        false
    );

    expect($payload['chunkRetryPolicy']['maxRetries'])->toBe(4)
        ->and($payload['readerProfile'])->toBeNull()
        ->and($payload['restoreProgress']['timeoutMs'])->toBe(15000)
        ->and($payload['prefetch']['relocatedWindow']['ahead'])->toBe(3);
});

it('uses profile mapped by environment when explicit profile is not set', function (): void {
    config()->set('epub-reader.reader.profile', null);
    config()->set('epub-reader.reader.profile_by_env.testing', 'conservative');

    $service = new ReaderPageDataService(
        app(CloudfrontUrlService::class),
        new ReadingProgressSettingsService()
    );

    $payload = $service->build(
        makeReaderPageDataEbook('reader-page-ebook-5'),
        null,
        false,
        false,
        false,
        null,
        '',
        false
    );

    expect($payload['readerProfile'])->toBe('conservative')
        ->and($payload['chunkRetryPolicy']['maxRetries'])->toBe(1)
        ->and($payload['restoreProgress']['timeoutMs'])->toBe(14000)
        ->and($payload['prefetch']['relocatedWindow']['ahead'])->toBe(1)
        ->and($payload['prefetch']['relocatedWindow']['behind'])->toBe(0);
});
