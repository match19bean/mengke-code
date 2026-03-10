<?php

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use CptwAndYunwu\EpubReader\Services\AwsKmsService;
use CptwAndYunwu\EpubReader\Services\DekCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    Storage::fake('local');
    Cache::store('array')->flush();

    config()->set('epub-reader.storage.disk', 'local');
    config()->set('cache.default', 'array');
    config()->set('epub-reader.dek_cache.enabled', true);
    config()->set('epub-reader.dek_cache.ttl_seconds', 3600);
    config()->set('epub-reader.cache.dek_v2', true);
});

function makeFakeEbook(string $eisbn = '9780000000001', int $id = 101): EbookableContract
{
    return new class ($eisbn, $id) implements EbookableContract {
        public function __construct(
            private string $eisbn,
            private int $id,
        ) {
        }

        public function getEbookId(): int|string
        {
            return $this->id;
        }

        public function getEbookEisbn(): string
        {
            return $this->eisbn;
        }

        public function getEbookTitle(): string
        {
            return 'Test Ebook';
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

it('uses dek_v2 cache to avoid repeated s3 dek reads on cache hit', function (): void {
    $ebook = makeFakeEbook();
    $dekPath = "publisher/{$ebook->getEbookEisbn()}/{$ebook->getEbookEisbn()}.dek";
    Storage::disk('local')->put($dekPath, 'encrypted-dek-payload');

    $kms = mock(AwsKmsService::class);
    $kms->shouldReceive('decryptCiphertext')
        ->once()
        ->with('encrypted-dek-payload')
        ->andReturn('decrypted-dek');

    $service = new DekCacheService($kms);

    $first = $service->getDecryptedDek($ebook);
    $second = $service->getDecryptedDek($ebook);

    expect($first)->toBe('decrypted-dek')
        ->and($second)->toBe('decrypted-dek')
        ->and(Cache::get('epub:metrics:dek_s3_get_count'))->toBe(1);
});

it('resolves key version from cache without requiring s3 file on subsequent calls', function (): void {
    $ebook = makeFakeEbook('9780000000002', 202);
    $dekPath = "publisher/{$ebook->getEbookEisbn()}/{$ebook->getEbookEisbn()}.dek";
    Storage::disk('local')->put($dekPath, 'encrypted-dek-payload-v2');

    $kms = mock(AwsKmsService::class);
    $kms->shouldReceive('decryptCiphertext')->once()->andReturn('decrypted-dek');

    $service = new DekCacheService($kms);
    $service->getDecryptedDek($ebook);

    $versionFromWarm = $service->getKeyVersion($ebook);

    Storage::disk('local')->delete($dekPath);

    $versionFromCache = $service->getKeyVersion($ebook);

    expect($versionFromWarm)->toBeString()
        ->and($versionFromCache)->toBe($versionFromWarm);
});

it('invalidates both plain dek cache and key version cache', function (): void {
    $ebook = makeFakeEbook('9780000000003', 303);
    $dekPath = "publisher/{$ebook->getEbookEisbn()}/{$ebook->getEbookEisbn()}.dek";
    Storage::disk('local')->put($dekPath, 'encrypted-dek-payload-v3');

    $kms = mock(AwsKmsService::class);
    $kms->shouldReceive('decryptCiphertext')->once()->andReturn('decrypted-dek');

    $service = new DekCacheService($kms);
    $service->getDecryptedDek($ebook);

    expect(Cache::get("epub:dek:plain:{$ebook->getEbookId()}"))->toBe('decrypted-dek');
    expect(Cache::get("epub:dek:version:{$ebook->getEbookId()}"))->toBeString();

    $service->invalidate($ebook);

    expect(Cache::get("epub:dek:plain:{$ebook->getEbookId()}"))->toBeNull();
    expect(Cache::get("epub:dek:version:{$ebook->getEbookId()}"))->toBeNull();
});

it('throws dek_missing when storage read fails', function (): void {
    $ebook = makeFakeEbook('9780000000004', 404);

    $kms = mock(AwsKmsService::class);
    $kms->shouldNotReceive('decryptCiphertext');

    $service = new DekCacheService($kms);

    expect(fn () => $service->getDecryptedDek($ebook))
        ->toThrow(RuntimeException::class, 'dek_missing');
});

it('propagates kms errors during dek decryption', function (): void {
    $ebook = makeFakeEbook('9780000000005', 505);
    $dekPath = "publisher/{$ebook->getEbookEisbn()}/{$ebook->getEbookEisbn()}.dek";
    Storage::disk('local')->put($dekPath, 'encrypted-dek-kms-failure');

    $kms = mock(AwsKmsService::class);
    $kms->shouldReceive('decryptCiphertext')
        ->once()
        ->with('encrypted-dek-kms-failure')
        ->andThrow(new RuntimeException('kms_failed'));

    $service = new DekCacheService($kms);

    expect(fn () => $service->getDecryptedDek($ebook))
        ->toThrow(RuntimeException::class, 'kms_failed');
});
