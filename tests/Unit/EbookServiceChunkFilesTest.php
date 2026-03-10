<?php

use CptwAndYunwu\EpubReader\Services\EbookService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Schema\Blueprint;
use Tests\Unit\ChunkTestEbook;
use Tests\Unit\FakeAwsKmsService;
use Tests\Unit\FakeChunkManifestBuilder;

$storageRoot = null;

beforeEach(function () use (&$storageRoot) {
    $storageRoot = rtrim(sys_get_temp_dir(), '/').'/epub-reader-tests/'.uniqid('chunks_', true);
    File::ensureDirectoryExists($storageRoot);
    config()->set('filesystems.disks.s3-ebook-unlocking', [
        'driver' => 'local',
        'root'   => $storageRoot,
        'throw'  => false,
    ]);

    $ebooksTable = (string) config('epub-reader.tables.ebooks', 'ebooks');
    if (! Schema::hasTable($ebooksTable)) {
        Schema::create($ebooksTable, function (Blueprint $table): void {
            $table->id();
            $table->string('ebookable_type');
            $table->string('ebookable_id');
            $table->unsignedSmallInteger('total_pages')->nullable();
            $table->longText('location')->nullable();
            $table->unsignedBigInteger('epub_file_size_bytes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }
});

afterEach(function () use (&$storageRoot) {
    $ebooksTable = (string) config('epub-reader.tables.ebooks', 'ebooks');
    Schema::dropIfExists($ebooksTable);
    if (is_string($storageRoot) && $storageRoot !== '') {
        File::deleteDirectory($storageRoot);
    }
    $storageRoot = null;
});

function makeEpubBinary(array $entries): string
{
    $path = tempnam(sys_get_temp_dir(), 'epub_zip_');
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($entries as $entry => $contents) {
        $zip->addFromString($entry, $contents);
    }

    $zip->close();

    $binary = file_get_contents($path);
    @unlink($path);

    return is_string($binary) ? $binary : '';
}

it('generates chunk file for encoded paths', function () {
    $ebookable = new ChunkTestEbook('EISBN-CHUNK-001', 'publisher/chunk-test');
    $epubBinary = makeEpubBinary([
        'OEBPS/Text/Chapter 1.xhtml' => '<html><body>Chapter 1</body></html>',
    ]);

    $epubPath = 'publisher/chunk-test/EISBN-CHUNK-001/EISBN-CHUNK-001.epub';
    Storage::disk('s3-ebook-unlocking')->put($epubPath, $epubBinary);

    $manifest = [
        'spine'      => ['item-1'],
        'toc'        => [],
        'start_pack' => [],
        'files'      => [
            [
                'id'         => 'item-1',
                'path'       => 'OEBPS/Text/Chapter%201.xhtml',
                'media_type' => 'application/xhtml+xml',
                'size'       => 0,
            ],
        ],
    ];

    $service = new EbookService(new FakeAwsKmsService(), new FakeChunkManifestBuilder($manifest));
    $service->setEbook($ebookable)->setEpubEncrypt();

    $chunkId = sha1('OEBPS/Text/Chapter%201.xhtml');
    $chunkPath = 'publisher/chunk-test/EISBN-CHUNK-001/chunks/'.$chunkId.'.json';
    expect(Storage::disk('s3-ebook-unlocking')->exists($chunkPath))->toBeTrue();

    $chunkPayload = json_decode(Storage::disk('s3-ebook-unlocking')->get($chunkPath), true);

    $pkgPath = 'publisher/chunk-test/EISBN-CHUNK-001/EISBN-CHUNK-001.pkg.json';
    $payload = json_decode(Storage::disk('s3-ebook-unlocking')->get($pkgPath), true);

    expect($chunkPayload)->toMatchArray([
        'version'      => 1,
        'content_type' => 'application/xhtml+xml',
    ])
        ->and($chunkPayload['iv_b64'])->not->toBeEmpty()
        ->and($chunkPayload['tag_b64'])->not->toBeEmpty()
        ->and($chunkPayload['cipher_b64'])->not->toBeEmpty();

    expect($payload['files'][0]['chunk_id'])->toBe($chunkId)
        ->and($payload['files'][0]['sha256'])->not->toBeNull()
        ->and($payload['files'][0]['size'])->toBe(strlen('<html><body>Chapter 1</body></html>'));
});

it('appends chunk defaults when zip entry is missing', function () {
    $ebookable = new ChunkTestEbook('EISBN-CHUNK-002', 'publisher/chunk-missing');
    $epubBinary = makeEpubBinary([
        'OEBPS/Text/Present.xhtml' => '<html><body>Present</body></html>',
    ]);

    $epubPath = 'publisher/chunk-missing/EISBN-CHUNK-002/EISBN-CHUNK-002.epub';
    Storage::disk('s3-ebook-unlocking')->put($epubPath, $epubBinary);

    $manifest = [
        'spine'      => ['missing'],
        'toc'        => [],
        'start_pack' => [],
        'files'      => [
            [
                'id'         => 'missing',
                'path'       => 'OEBPS/Text/Missing.xhtml',
                'media_type' => 'application/xhtml+xml',
                'size'       => 0,
            ],
        ],
    ];

    $service = new EbookService(new FakeAwsKmsService(), new FakeChunkManifestBuilder($manifest));
    $service->setEbook($ebookable)->setEpubEncrypt();

    $pkgPath = 'publisher/chunk-missing/EISBN-CHUNK-002/EISBN-CHUNK-002.pkg.json';
    $payload = json_decode(Storage::disk('s3-ebook-unlocking')->get($pkgPath), true);

    expect($payload['files'][0]['chunk_id'])->toBeNull()
        ->and($payload['files'][0]['sha256'])->toBeNull();
});

it('rebuilds chunks when package is incomplete', function () {
    $ebookable = new ChunkTestEbook('EISBN-CHUNK-003', 'publisher/chunk-rebuild');
    $epubBinary = makeEpubBinary([
        'OEBPS/Text/Chapter 2.xhtml' => '<html><body>Chapter 2</body></html>',
    ]);

    $epubPath = 'publisher/chunk-rebuild/EISBN-CHUNK-003/EISBN-CHUNK-003.epub';
    Storage::disk('s3-ebook-unlocking')->put($epubPath, $epubBinary);

    $pkgPath = 'publisher/chunk-rebuild/EISBN-CHUNK-003/EISBN-CHUNK-003.pkg.json';
    Storage::disk('s3-ebook-unlocking')->put($pkgPath, json_encode([
        'version' => 1,
        'files'   => [
            [
                'path'     => 'OEBPS/Text/Chapter 2.xhtml',
                'chunk_id' => 'missing-chunk',
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    $manifest = [
        'spine'      => ['item-2'],
        'toc'        => [],
        'start_pack' => [],
        'files'      => [
            [
                'id'         => 'item-2',
                'path'       => 'OEBPS/Text/Chapter 2.xhtml',
                'media_type' => 'application/xhtml+xml',
                'size'       => 0,
            ],
        ],
    ];

    $service = new EbookService(new FakeAwsKmsService(), new FakeChunkManifestBuilder($manifest));
    $service->setEbook($ebookable)->prepareFileSizeAndCache();

    $chunkId = sha1('OEBPS/Text/Chapter 2.xhtml');
    $chunkPath = 'publisher/chunk-rebuild/EISBN-CHUNK-003/chunks/'.$chunkId.'.json';
    expect(Storage::disk('s3-ebook-unlocking')->exists($chunkPath))->toBeTrue();
});
