<?php

use App\Enums\CompanyTypeEnum;
use App\Models\Company;
use App\Models\Product;
use App\Services\AWS\AWSService;
use App\Services\EBook\EBookService;
use CptwAndYunwu\EpubReader\Services\AwsKmsService;
use CptwAndYunwu\EpubReader\Services\EpubPackageManifestBuilder;
use CptwAndYunwu\EpubReader\Services\EpubEncryptor;
use CptwAndYunwu\EpubReader\Support\DataKey as KmsDataKey;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Storage::fake('s3-ebook-unlocking');
    Storage::fake('local');
    Storage::fake('public');
});

afterEach(function () {
    Mockery::close();
});

function makeEBookService(AWSService $awsService): EBookService
{
    $manifestBuilder = Mockery::mock(EpubPackageManifestBuilder::class);
    $manifestBuilder->shouldReceive('fromBinary')
        ->zeroOrMoreTimes()
        ->andReturn([
            'spine'      => [],
            'toc'        => [],
            'files'      => [],
            'start_pack' => [],
        ]);

    $kmsService = Mockery::mock(AwsKmsService::class);
    $kmsService->shouldReceive('generateDataKey')
        ->andReturn(new KmsDataKey(str_repeat('a', 32), 'cipher'));

    return new EBookService($awsService, $manifestBuilder, $kmsService);
}

function makePartialEBookService(AWSService $awsService): \Mockery\MockInterface
{
    $manifestBuilder = Mockery::mock(EpubPackageManifestBuilder::class);
    $manifestBuilder->shouldReceive('fromBinary')
        ->zeroOrMoreTimes()
        ->andReturn([
            'spine'      => [],
            'toc'        => [],
            'files'      => [],
            'start_pack' => [],
        ]);

    $kmsService = Mockery::mock(AwsKmsService::class);
    $kmsService->shouldReceive('generateDataKey')
        ->andReturn(new KmsDataKey(str_repeat('a', 32), 'cipher'));

    return Mockery::mock(EBookService::class, [$awsService, $manifestBuilder, $kmsService])->makePartial();
}

function tinyPngBinary(): string
{
    $image = imagecreatetruecolor(2, 2);
    if ($image === false) {
        throw new RuntimeException('Failed to create GD image resource.');
    }

    $background = imagecolorallocate($image, 255, 255, 255);
    imagefill($image, 0, 0, $background);

    ob_start();
    imagepng($image);
    $binary = ob_get_clean();
    imagedestroy($image);

    if (! is_string($binary)) {
        throw new RuntimeException('Failed to capture PNG binary.');
    }

    return $binary;
}

it('加密 EPUB 時會寫入 pkg 與 dek 檔案', function () {
    $company = Company::factory()->create([
        'slug' => 'acme',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '1234567890',
    ]);

    Storage::disk('s3-ebook-unlocking')->put('acme/1234567890/1234567890.epub', 'EPUB CONTENT');

    $awsService = Mockery::mock(AWSService::class);

    $service = makeEBookService($awsService);
    $service->setEpub($product)->setEpubEncrypt();

    expect(Storage::disk('s3-ebook-unlocking')->exists('acme/1234567890/1234567890.pkg.json'))
        ->toBeTrue();
    expect(Storage::disk('s3-ebook-unlocking')->exists('acme/1234567890/1234567890.dek'))
        ->toBeTrue();

    $payload = json_decode(Storage::disk('s3-ebook-unlocking')->get('acme/1234567890/1234567890.pkg.json'), true);

    expect($payload)->toMatchArray([
        'version'      => 1,
        'content_type' => 'application/epub+zip',
    ]);
    expect($payload)->toHaveKeys(['iv_b64', 'tag_b64', 'cipher_b64']);
});

it('加密 EPUB 時若缺少來源檔案會丟出例外', function () {
    $company = Company::factory()->create([
        'slug' => 'acme',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'missing-epub',
    ]);

    $awsService = Mockery::mock(AWSService::class);
    $awsService->shouldNotReceive('getKmsDataKey');

    $service = makeEBookService($awsService);

    expect(fn () => $service->setEpub($product)->setEpubEncrypt())
        ->toThrow(RuntimeException::class, 'EPUB not found');
});

it('可解密並串流下載 EPUB', function () {
    $company = Company::factory()->create([
        'slug' => 'acme',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '1234567890',
    ]);

    $plainKey = random_bytes(32);
    $plaintext = 'EPUB CONTENT';
    $encrypted = EpubEncryptor::encrypt($plaintext, $plainKey);

    $pkg = [
        'version'      => 1,
        'content_type' => 'application/epub+zip',
        'iv_b64'       => base64_encode($encrypted['iv']),
        'tag_b64'      => base64_encode($encrypted['tag']),
        'cipher_b64'   => base64_encode($encrypted['cipher']),
    ];

    Storage::disk('s3-ebook-unlocking')->put('acme/1234567890/1234567890.pkg.json', json_encode($pkg, JSON_UNESCAPED_SLASHES));
    Storage::disk('s3-ebook-unlocking')->put('acme/1234567890/1234567890.dek', 'cipher-dek');

    $awsService = Mockery::mock(AWSService::class);
    $awsService->shouldReceive('getKmsDecrypt')
        ->once()
        ->with('cipher-dek')
        ->andReturn($plainKey);

    $service = makeEBookService($awsService);
    $response = $service->setEpub($product)->decryptAndDownload();

    expect($response)->toBeInstanceOf(StreamedResponse::class);
    expect($response->headers->get('Content-Type'))->toBe('application/epub+zip');

    ob_start();
    $response->sendContent();
    $content = ob_get_clean();

    expect($content)->toBe($plaintext);
});

it('解密 EPUB 時若 pkg 內容無法 base64 解碼會回傳 422', function () {
    $company = Company::factory()->create([
        'slug' => 'acme',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'invalid-base64',
    ]);

    Storage::disk('s3-ebook-unlocking')->put('acme/invalid-base64/invalid-base64.pkg.json', json_encode([
        'version'      => 1,
        'content_type' => 'application/epub+zip',
        'iv_b64'       => '***',
        'tag_b64'      => base64_encode(random_bytes(16)),
        'cipher_b64'   => base64_encode('cipher'),
    ], JSON_UNESCAPED_SLASHES));

    Storage::disk('s3-ebook-unlocking')->put('acme/invalid-base64/invalid-base64.dek', 'cipher-dek');

    $awsService = Mockery::mock(AWSService::class);
    $awsService->shouldReceive('getKmsDecrypt')
        ->once()
        ->with('cipher-dek')
        ->andReturn(random_bytes(32));

    $service = makeEBookService($awsService);

    expect(fn () => $service->setEpub($product)->decryptAndDownload())
        ->toThrow(HttpException::class, 'Base64 decode failed');
});

it('更新 EPUB 檔案大小時不會重置快取內容', function () {
    $slug = 'acme-'.strtolower(bin2hex(random_bytes(4)));
    $eisbn = '978'.str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT);

    $company = Company::factory()->create([
        'slug' => $slug,
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => $eisbn,
    ]);

    $basePath = "{$slug}/{$eisbn}";
    Storage::disk('s3-ebook-unlocking')->deleteDirectory($basePath);
    Storage::disk('s3-ebook-unlocking')->put("{$basePath}/{$eisbn}.epub", str_repeat('A', 10));
    Storage::disk('s3-ebook-unlocking')->put("{$basePath}/{$eisbn}.pkg.json", json_encode([
        'files' => [
            [
                'chunk_id' => 'chunk-1',
            ],
        ],
    ], JSON_UNESCAPED_SLASHES));
    Storage::disk('s3-ebook-unlocking')->put("{$basePath}/chunks/chunk-1.json", '{}');

    $ebook = $product->ebook()->create([
        'total_pages' => 12,
        'location'    => 'epubcfi(/6/2[chapter])',
    ]);

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);

    $service->setEpub($product)->prepareFileSizeAndCache();

    $ebook->refresh();

    expect($ebook->epub_file_size_bytes)->toBe(10);
    expect($ebook->total_pages)->toBe(12);
    expect($ebook->location)->toBe('epubcfi(/6/2[chapter])');
});

it('可透過抓取結果更新電子書快取', function () {
    // 此測試已移至套件 epub-reader/tests/Unit/EbookServicePrepareCacheTest.php
    // 因為 EBookService 現在繼承 BaseEbookService，prepareCache() 是套件方法
    // 主專案不需要重複測試套件已覆蓋的功能
})->skip('Covered by package tests');

it('抓取結果空白時會回傳無法取得資料', function () {
    // 此測試已移至套件 epub-reader/tests/Unit/EbookServicePrepareCacheTest.php
})->skip('Covered by package tests');

it('Puppeteer 發生錯誤時會記錄 console 與 failed requests', function () {
    // 此測試已移至套件 epub-reader/tests/Unit/EbookServicePrepareCacheTest.php
})->skip('Covered by package tests');

it('可透過設定啟用 Puppeteer disable web security', function () {
    unset($_ENV['PUPPETEER_DISABLE_WEB_SECURITY'], $_SERVER['PUPPETEER_DISABLE_WEB_SECURITY']);
    config()->set('project.ebook_disable_web_security', true);

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);

    $reflection = new ReflectionClass($service);
    $method = $reflection->getMethod('getPuppeteerEnv');
    $method->setAccessible(true);
    $env = $method->invoke($service);

    expect($env['PUPPETEER_DISABLE_WEB_SECURITY'])->toBe('true');
});

it('可優先使用 manifest cover-image 來更新封面', function () {
    $company = Company::factory()->create([
        'slug' => 'acme-cover',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'cover-manifest',
    ]);

    $imageBinary = tinyPngBinary();

    Storage::disk('s3-ebook-unlocking')->put(
        'acme-cover/cover-manifest/cover-manifest.pkg.json',
        json_encode([
            'files' => [
                [
                    'path'       => 'OEBPS/images/cover.png',
                    'media_type' => 'image/png',
                    'properties' => 'cover-image',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES)
    );
    Storage::disk('s3-ebook-unlocking')->put('acme-cover/cover-manifest/OEBPS/images/cover.png', $imageBinary);

    Storage::disk('local')->put('old-cover.png', $imageBinary);
    $oldMedia = $product
        ->addMediaFromDisk('old-cover.png', 'local')
        ->toMediaCollection('product', 'public');

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);
    $status = $service->setEpub($product)->resetCoverFromEpub();

    $product->refresh();
    $media = $product->getMedia('product');

    expect($status)->toBe(EBookService::COVER_RESET_SUCCESS);
    expect($media)->toHaveCount(1);
    expect($media->first()?->file_name)->toBe('cover.png');
    expect($media->pluck('id')->contains($oldMedia->getKey()))->toBeFalse();
});

it('manifest 無 cover-image 時會 fallback 檔名 heuristic', function () {
    $company = Company::factory()->create([
        'slug' => 'acme-fallback',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'cover-fallback',
    ]);

    $imageBinary = tinyPngBinary();

    Storage::disk('s3-ebook-unlocking')->put(
        'acme-fallback/cover-fallback/cover-fallback.pkg.json',
        json_encode([
            'files' => [
                [
                    'path'       => 'OEBPS/images/page-1.png',
                    'media_type' => 'image/png',
                    'properties' => 'nav',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES)
    );
    Storage::disk('s3-ebook-unlocking')->put('acme-fallback/cover-fallback/assets/front-cover.png', $imageBinary);

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);
    $status = $service->setEpub($product)->resetCoverFromEpub();

    $product->refresh();
    $media = $product->getMedia('product');

    expect($status)->toBe(EBookService::COVER_RESET_SUCCESS);
    expect($media)->toHaveCount(1);
    expect($media->first()?->file_name)->toBe('front-cover.png');
});

it('讀取封面失敗時會回傳 read_failed 並保留舊封面', function () {
    $company = Company::factory()->create([
        'slug' => 'acme-read-failed',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'cover-read-failed',
    ]);

    $imageBinary = tinyPngBinary();

    Storage::disk('s3-ebook-unlocking')->put(
        'acme-read-failed/cover-read-failed/cover-read-failed.pkg.json',
        json_encode([
            'files' => [
                [
                    'path'       => 'OEBPS/images/cover-dir.png',
                    'media_type' => 'image/png',
                    'properties' => 'cover-image',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES)
    );
    Storage::disk('s3-ebook-unlocking')->makeDirectory('acme-read-failed/cover-read-failed/OEBPS/images/cover-dir.png');

    Storage::disk('local')->put('read-failed-old-cover.png', $imageBinary);
    $oldMedia = $product
        ->addMediaFromDisk('read-failed-old-cover.png', 'local')
        ->toMediaCollection('product', 'public');

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);
    $status = $service->setEpub($product)->resetCoverFromEpub();

    $product->refresh();
    $media = $product->getMedia('product');

    expect($status)->toBe(EBookService::COVER_RESET_READ_FAILED);
    expect($media)->toHaveCount(1);
    expect($media->first()?->getKey())->toBe($oldMedia->getKey());
});

it('寫入封面失敗時會回傳 write_failed 並保留舊封面', function () {
    $company = Company::factory()->create([
        'slug' => 'acme-write-failed',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'cover-write-failed',
    ]);

    $imageBinary = tinyPngBinary();

    Storage::disk('s3-ebook-unlocking')->put(
        'acme-write-failed/cover-write-failed/cover-write-failed.pkg.json',
        json_encode([
            'files' => [
                [
                    'path'       => 'OEBPS/images/cover.png',
                    'media_type' => 'image/png',
                    'properties' => 'cover-image',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES)
    );
    Storage::disk('s3-ebook-unlocking')->put('acme-write-failed/cover-write-failed/OEBPS/images/cover.png', $imageBinary);

    Storage::disk('local')->put('write-failed-old-cover.png', $imageBinary);
    $oldMedia = $product
        ->addMediaFromDisk('write-failed-old-cover.png', 'local')
        ->toMediaCollection('product', 'public');

    config(['filament.default_filesystem_disk' => 'missing-disk']);

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);
    $status = $service->setEpub($product)->resetCoverFromEpub();

    $product->refresh();
    $media = $product->getMedia('product');

    expect($status)->toBe(EBookService::COVER_RESET_WRITE_FAILED);
    expect($media)->toHaveCount(1);
    expect($media->first()?->getKey())->toBe($oldMedia->getKey());
});

it('manifest 無法解析且無 fallback 封面時回傳 invalid_manifest', function () {
    $company = Company::factory()->create([
        'slug' => 'acme-invalid-manifest',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => 'invalid-manifest',
    ]);

    Storage::disk('s3-ebook-unlocking')->put(
        'acme-invalid-manifest/invalid-manifest/invalid-manifest.pkg.json',
        '{"files":'
    );

    $awsService = Mockery::mock(AWSService::class);
    $service = makeEBookService($awsService);
    $status = $service->setEpub($product)->resetCoverFromEpub();

    expect($status)->toBe(EBookService::COVER_RESET_INVALID_MANIFEST);
});
