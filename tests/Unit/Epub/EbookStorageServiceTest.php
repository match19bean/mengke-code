<?php

use CptwAndYunwu\EpubReader\Services\EbookStorageService;
use Illuminate\Support\Facades\Storage;

it('reads unlocking file with alternate slash path', function (): void {
    Storage::fake('local');
    $disk = Storage::disk('local');
    $service = new EbookStorageService();

    $disk->put('publisher/book/file.txt', 'payload');

    expect($service->readUnlockingFile($disk, '/publisher/book/file.txt'))->toBe('payload');
});

it('resolves key version from dek content', function (): void {
    Storage::fake('local');
    $disk = Storage::disk('local');
    $service = new EbookStorageService();

    $disk->put('publisher/book/book.dek', 'cipher-data');

    expect($service->resolveKeyVersion($disk, 'publisher/book/book.dek'))
        ->toBe(hash('sha256', 'cipher-data'));
});

it('stores manifest payload as json', function (): void {
    Storage::fake('local');
    $disk = Storage::disk('local');
    $service = new EbookStorageService();
    $manifestPath = 'publisher/book/book.manifest.json';

    $result = $service->storeManifestPayload($disk, $manifestPath, [
        'version' => 1,
        'title'   => 'Demo',
    ]);

    expect($result)->toBeTrue()
        ->and(json_decode((string) $disk->get($manifestPath), true))
        ->toBe(['version' => 1, 'title' => 'Demo']);
});

it('validates chunk package completeness', function (): void {
    Storage::fake('local');
    $disk = Storage::disk('local');
    $service = new EbookStorageService();

    $pkgPath = 'publisher/book/book.pkg.json';
    $chunk1 = 'chunk-a';
    $chunk2 = 'chunk-b';

    $disk->put($pkgPath, json_encode([
        'files' => [
            ['chunk_id' => $chunk1],
            ['chunk_id' => $chunk2],
        ],
    ], JSON_UNESCAPED_UNICODE) ?: '{}');
    $disk->put("publisher/book/chunks/{$chunk1}.json", '{}');
    $disk->put("publisher/book/chunks/{$chunk2}.json", '{}');

    $resolver = fn (string $chunkId): string => "publisher/book/chunks/{$chunkId}.json";

    expect($service->hasChunkPackage($disk, $pkgPath, $resolver))->toBeTrue();

    $disk->delete("publisher/book/chunks/{$chunk2}.json");

    expect($service->hasChunkPackage($disk, $pkgPath, $resolver))->toBeFalse();
});
