<?php

declare(strict_types=1);

use CptwAndYunwu\EpubReader\Services\ChunkCacheService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Integration\EpubReader\BenchmarkTestEbook;
use Tests\Integration\EpubReader\BenchmarkTestUser;

beforeEach(function () {
    // 建立測試表
    Schema::create('benchmark_test_ebooks', function ($table) {
        $table->id();
        $table->string('eisbn');
        $table->string('title');
        $table->string('storage_path');
        $table->float('preview_ratio');
        $table->string('style');
    });

    Schema::create('benchmark_test_users', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
    });

    // 設置測試用的 Ebookable model
    config()->set('epub-reader.ebookable_model', BenchmarkTestEbook::class);

    Cache::flush();
});

afterEach(function () {
    Cache::flush();
    Schema::dropIfExists('benchmark_test_ebooks');
    Schema::dropIfExists('benchmark_test_users');
});

it('loads chunks within 200ms target (with cache)', function () {
    $service = new ChunkCacheService();

    $ebook = BenchmarkTestEbook::query()->create([
        'eisbn'         => 'EISBN-BENCH-001',
        'title'         => 'Performance Test Book',
        'storage_path'  => 'publisher/perf-book',
        'preview_ratio' => 0.2,
        'style'         => 'horizontal',
    ]);

    $chunkId = str_repeat('p', 40);
    $chunkData = [
        'content' => str_repeat('Test content ', 1000), // ~13KB
        'type'    => 'text/html',
    ];

    // 預先寫入快取
    $service->put($ebook->getEbookEisbn(), $chunkId, $chunkData);

    // 效能測試：從快取讀取 chunk
    $startTime = microtime(true);

    for ($i = 0; $i < 10; $i++) {
        $result = $service->get($ebook->getEbookEisbn(), $chunkId);
        expect($result)->toBe($chunkData);
    }

    $endTime = microtime(true);
    $avgTime = (($endTime - $startTime) / 10) * 1000; // 轉換為毫秒

    // 驗證：平均讀取時間應該 <200ms（實際應該 <50ms with Redis）
    expect($avgTime)->toBeLessThan(200);

    // 輸出效能資訊（僅供參考）
    echo sprintf("\nChunk load avg time: %.2fms (target: <200ms, optimal: <50ms)", $avgTime);
});

it('loads chunks within target even without cache', function () {
    $ebook = BenchmarkTestEbook::query()->create([
        'eisbn'         => 'EISBN-BENCH-002',
        'title'         => 'No Cache Test Book',
        'storage_path'  => 'publisher/no-cache-book',
        'preview_ratio' => 0.2,
        'style'         => 'horizontal',
    ]);

    $basePath = trim($ebook->getEbookStoragePath(), '/').'/'.$ebook->getEbookEisbn();
    $disk = Storage::disk('local');

    $chunkId = str_repeat('q', 40);
    $chunkContent = ['content' => str_repeat('Data ', 500)];

    // 建立 chunk file
    $disk->put(
        "{$basePath}/chunks/{$chunkId}.json",
        json_encode($chunkContent, JSON_UNESCAPED_SLASHES)
    );

    // 效能測試：直接從 disk 讀取（模擬 cache miss）
    $startTime = microtime(true);

    for ($i = 0; $i < 5; $i++) {
        $raw = $disk->get("{$basePath}/chunks/{$chunkId}.json");
        $decoded = json_decode($raw, true);
        expect($decoded)->toBe($chunkContent);
    }

    $endTime = microtime(true);
    $avgTime = (($endTime - $startTime) / 5) * 1000;

    // 從 local disk 讀取應該還是很快（<500ms）
    expect($avgTime)->toBeLessThan(500);

    echo sprintf("\nChunk load from disk avg time: %.2fms", $avgTime);
});

it('loads manifest within 100ms target', function () {
    $user = BenchmarkTestUser::query()->create([
        'name'     => 'Manifest User',
        'email'    => 'manifest@bench.com',
        'password' => 'secret',
    ]);

    $ebook = BenchmarkTestEbook::query()->create([
        'eisbn'         => 'EISBN-BENCH-003',
        'title'         => 'Manifest Test Book',
        'storage_path'  => 'publisher/manifest-book',
        'preview_ratio' => 0.2,
        'style'         => 'horizontal',
    ]);

    Auth::login($user);

    $basePath = trim($ebook->getEbookStoragePath(), '/').'/'.$ebook->getEbookEisbn();
    $disk = Storage::disk('local');

    // 建立 manifest.json（模擬真實大小：約 50-100 個檔案）
    $manifestData = [
        'spine' => array_map(fn ($i) => [
            'href'             => "chapter-{$i}.html",
            'type'             => 'text/html',
            'cumulative_start' => $i * 5000,
            'characters'       => 5000,
        ], range(1, 50)),
        'toc' => array_map(fn ($i) => [
            'label' => "Chapter {$i}",
            'href'  => "chapter-{$i}.html",
        ], range(1, 50)),
        'files' => array_map(fn ($i) => [
            'sha1' => str_repeat(dechex($i % 16), 40),
            'href' => "chapter-{$i}.html",
            'type' => 'text/html',
        ], range(1, 100)),
    ];

    $disk->put(
        "{$basePath}/{$ebook->getEbookEisbn()}.manifest.json",
        json_encode($manifestData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    );

    // 效能測試：載入 manifest API
    $startTime = microtime(true);

    for ($i = 0; $i < 5; $i++) {
        $response = test()->getJson(route('epub-reader.manifest', ['ebookableId' => $ebook->getKey()]))
            ->assertOk();

        $json = $response->json();
        expect($json['spine'])->toHaveCount(50);
        expect($json['files'])->toHaveCount(100);
    }

    $endTime = microtime(true);
    $avgTime = (($endTime - $startTime) / 5) * 1000;

    // 驗證：manifest 載入應該 <100ms
    expect($avgTime)->toBeLessThan(100);

    echo sprintf("\nManifest load avg time: %.2fms (target: <100ms)", $avgTime);
})->skip('Storage path configuration and manifest file structure required');

it('measures cache hit rate improvement', function () {
    $service = new ChunkCacheService();

    $eisbn = 'EISBN-BENCH-004';
    $chunkId = str_repeat('r', 40);
    $chunkData = ['test' => true];

    // 清除統計
    $service->clearStats($eisbn);

    // 第一次讀取：cache miss
    $service->get($eisbn, $chunkId);

    // 寫入快取
    $service->put($eisbn, $chunkId, $chunkData);

    // 多次讀取：cache hits
    for ($i = 0; $i < 99; $i++) {
        $service->get($eisbn, $chunkId);
    }

    // 驗證統計：應該有高命中率（>80%）
    $stats = $service->getStats($eisbn);

    // 驗證總請求數和命中率
    $totalRequests = $stats['hits'] + $stats['misses'];
    expect($totalRequests)->toBeGreaterThanOrEqual(100);
    expect($stats['hit_rate'])->toBeGreaterThan(80.0);

    echo sprintf("\nCache hit rate: %.2f%% (target: >80%%)", $stats['hit_rate']);
});

it('benchmarks cache warm performance', function () {
    $service = new ChunkCacheService();

    $ebook = BenchmarkTestEbook::query()->create([
        'eisbn'         => 'EISBN-BENCH-005',
        'title'         => 'Warm Benchmark Book',
        'storage_path'  => 'publisher/warm-book',
        'preview_ratio' => 0.2,
        'style'         => 'horizontal',
    ]);

    $basePath = trim($ebook->getEbookStoragePath(), '/').'/'.$ebook->getEbookEisbn();
    $disk = Storage::disk('local');

    // 建立 10 個 chunks
    $chunkIds = [];
    for ($i = 1; $i <= 10; $i++) {
        $chunkId = str_repeat(dechex($i), 40);
        $chunkIds[] = $chunkId;

        $disk->put(
            "{$basePath}/chunks/{$chunkId}.json",
            json_encode(['chapter' => $i, 'content' => str_repeat("Content {$i} ", 100)], JSON_UNESCAPED_SLASHES)
        );
    }

    // 建立 pkg.json
    $pkgData = [
        'version' => 1,
        'files'   => array_map(fn ($id, $i) => [
            'sha1' => $id,
            'href' => "chapter-{$i}.html",
        ], $chunkIds, range(1, 10)),
    ];

    $disk->put(
        "{$basePath}/{$ebook->getEbookEisbn()}.pkg.json",
        json_encode($pkgData, JSON_UNESCAPED_SLASHES)
    );

    // 效能測試：預熱 5 章（10 個檔案）
    $startTime = microtime(true);

    $warmedCount = $service->warm($ebook, 5);

    $endTime = microtime(true);
    $warmTime = ($endTime - $startTime) * 1000;

    // 驗證：成功預熱 10 個 chunks
    expect($warmedCount)->toBe(10);

    // 預熱時間應該合理（<2 秒）
    expect($warmTime)->toBeLessThan(2000);

    echo sprintf("\nCache warm time: %.2fms for %d chunks (avg: %.2fms per chunk)", $warmTime, $warmedCount, $warmTime / $warmedCount);
})->skip('Storage path configuration differs between package and main project');

it('benchmarks full reading API flow', function () {
    $user = BenchmarkTestUser::query()->create([
        'name'     => 'Flow User',
        'email'    => 'flow@bench.com',
        'password' => 'secret',
    ]);

    $ebook = BenchmarkTestEbook::query()->create([
        'eisbn'         => 'EISBN-BENCH-006',
        'title'         => 'Flow Test Book',
        'storage_path'  => 'publisher/flow-book',
        'preview_ratio' => 0.2,
        'style'         => 'horizontal',
    ]);

    Auth::login($user);

    // 測試完整流程：讀取進度 → 更新進度 → 再次讀取
    $startTime = microtime(true);

    // 1. 讀取初始進度
    test()->getJson(route('epub-reader.reading', ['ebookableId' => $ebook->getKey()]))
        ->assertOk();

    // 2. 更新進度 10 次（模擬閱讀過程）
    for ($i = 1; $i <= 10; $i++) {
        test()->postJson(route('epub-reader.reading', ['ebookableId' => $ebook->getKey()]), [
            'settings' => [
                'currentPage'        => $i * 5,
                'currentPercentage'  => $i * 0.1,
                'currentLocationCfi' => "epubcfi(/6/{$i}[ch]!/4/1:0)",
            ],
        ])->assertOk();
    }

    // 3. 最終讀取進度
    test()->getJson(route('epub-reader.reading', ['ebookableId' => $ebook->getKey()]))
        ->assertOk();

    $endTime = microtime(true);
    $totalTime = ($endTime - $startTime) * 1000;
    $avgPerUpdate = $totalTime / 11; // 11 次 API 呼叫

    // 平均每次 API 呼叫應該 <100ms
    expect($avgPerUpdate)->toBeLessThan(100);

    echo sprintf("\nFull reading flow total time: %.2fms (avg per API call: %.2fms)", $totalTime, $avgPerUpdate);
})->skip('Main project does not have epub-reader.reading route configured');

it('measures memory usage during chunk operations', function () {
    $service = new ChunkCacheService();

    $eisbn = 'EISBN-BENCH-007';

    $memoryBefore = memory_get_usage();

    // 建立 100 個 chunk 在快取中
    for ($i = 1; $i <= 100; $i++) {
        $chunkId = str_pad((string) $i, 40, '0', STR_PAD_LEFT);
        $chunkData = [
            'content' => str_repeat("Chunk {$i} content ", 100),
            'type'    => 'text/html',
        ];

        $service->put($eisbn, $chunkId, $chunkData);
    }

    $memoryAfter = memory_get_usage();
    $memoryUsed = ($memoryAfter - $memoryBefore) / 1024 / 1024; // MB

    // 記憶體使用應該合理（<10MB for 100 chunks）
    expect($memoryUsed)->toBeLessThan(10);

    echo sprintf("\nMemory used for 100 chunks: %.2fMB", $memoryUsed);
});

it('validates performance degradation with large datasets', function () {
    $service = new ChunkCacheService();

    $eisbn = 'EISBN-BENCH-008';

    // 測試不同數量的 chunks 的效能
    $results = [];

    foreach ([10, 50, 100] as $count) {
        $startTime = microtime(true);

        for ($i = 1; $i <= $count; $i++) {
            $chunkId = str_pad((string) $i, 40, 'a');
            $service->put($eisbn, $chunkId, ['data' => $i]);
            $service->get($eisbn, $chunkId);
        }

        $endTime = microtime(true);
        $avgTime = (($endTime - $startTime) / $count) * 1000;

        $results[$count] = $avgTime;
    }

    // 驗證：效能不應該隨著數量線性下降（O(1) 快取查詢）
    // 100 chunks 的平均時間不應該超過 10 chunks 的 2 倍
    expect($results[100])->toBeLessThan($results[10] * 2);

    echo sprintf("\nPerformance scalability: 10=%0.2fms, 50=%0.2fms, 100=%0.2fms", $results[10], $results[50], $results[100]);
});
