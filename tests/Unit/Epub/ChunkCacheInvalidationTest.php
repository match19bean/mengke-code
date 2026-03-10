<?php

use CptwAndYunwu\EpubReader\Services\ChunkCacheService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::store('array')->flush();

    config()->set('cache.default', 'array');
    config()->set('epub-reader.chunk_cache.driver', 'array');
    config()->set('epub-reader.cache.metrics_ttl_seconds', 600);
});

it('forgets all book chunks via index when safe invalidation is enabled', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', true);
    $service = new ChunkCacheService();

    $eisbn = 'EISBN-SAFE-001';
    $chunkA = str_repeat('a', 40);
    $chunkB = str_repeat('b', 40);
    $chunkC = str_repeat('c', 40);

    $service->put($eisbn, $chunkA, ['chunk' => 'A']);
    $service->put($eisbn, $chunkB, ['chunk' => 'B'], 3600, 'kv-1');
    $service->put($eisbn, $chunkC, ['chunk' => 'C'], 3600, 'kv-2');

    expect($service->has($eisbn, $chunkA))->toBeTrue();
    expect($service->has($eisbn, $chunkB, 'kv-1'))->toBeTrue();
    expect($service->has($eisbn, $chunkC, 'kv-2'))->toBeTrue();

    $service->forget($eisbn);

    expect($service->has($eisbn, $chunkA))->toBeFalse();
    expect($service->has($eisbn, $chunkB, 'kv-1'))->toBeFalse();
    expect($service->has($eisbn, $chunkC, 'kv-2'))->toBeFalse();
});

it('still invalidates by index when safe invalidation is disabled', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', false);
    $service = new ChunkCacheService();

    $eisbn = 'EISBN-SAFE-002';
    $chunk = str_repeat('d', 40);
    $service->put($eisbn, $chunk, ['chunk' => 'D']);

    expect($service->has($eisbn, $chunk))->toBeTrue();

    $service->forget($eisbn);

    expect($service->has($eisbn, $chunk))->toBeFalse();
});

it('records chunk latency and updates chunk p95 metric', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', true);
    $service = new ChunkCacheService();

    $service->recordRequestLatency(10);
    $service->recordRequestLatency(25);
    $service->recordRequestLatency(50);
    $service->recordRequestLatency(80);

    $p95 = Cache::get('epub:metrics:chunk_p95_ms');
    $requestCount = Cache::get('epub:metrics:chunk_request_count');

    expect($p95)->toBeFloat()
        ->and($p95)->toBeGreaterThanOrEqual(50.0)
        ->and($requestCount)->toBe(4);
});

it('forgets all books when wildcard eisbn is used', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', true);
    $service = new ChunkCacheService();

    $bookA = 'EISBN-ALL-001';
    $bookB = 'EISBN-ALL-002';
    $chunkA = str_repeat('x', 40);
    $chunkB = str_repeat('y', 40);

    $service->put($bookA, $chunkA, ['chunk' => 'A']);
    $service->put($bookB, $chunkB, ['chunk' => 'B'], 3600, 'kv-2');

    expect($service->has($bookA, $chunkA))->toBeTrue();
    expect($service->has($bookB, $chunkB, 'kv-2'))->toBeTrue();

    $service->forget('*');

    expect($service->has($bookA, $chunkA))->toBeFalse();
    expect($service->has($bookB, $chunkB, 'kv-2'))->toBeFalse();
});

it('forgets all books with wildcard when safe invalidation is disabled', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', false);
    $service = new ChunkCacheService();

    $bookA = 'EISBN-ALL-003';
    $bookB = 'EISBN-ALL-004';
    $chunkA = str_repeat('m', 40);
    $chunkB = str_repeat('n', 40);

    $service->put($bookA, $chunkA, ['chunk' => 'A']);
    $service->put($bookB, $chunkB, ['chunk' => 'B']);

    expect($service->has($bookA, $chunkA))->toBeTrue();
    expect($service->has($bookB, $chunkB))->toBeTrue();

    $service->forget('*');

    expect($service->has($bookA, $chunkA))->toBeFalse();
    expect($service->has($bookB, $chunkB))->toBeFalse();
});

it('forgets chunk keys in small invalidation batches', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', false);
    config()->set('epub-reader.cache.invalidation_batch_size', 1);
    config()->set('epub-reader.cache.invalidation_batch_pause_microseconds', 0);

    $service = new ChunkCacheService();
    $eisbn = 'EISBN-BATCH-001';
    $chunks = [
        str_repeat('p', 40),
        str_repeat('q', 40),
        str_repeat('r', 40),
        str_repeat('s', 40),
    ];

    foreach ($chunks as $chunkId) {
        $service->put($eisbn, $chunkId, ['chunk' => $chunkId]);
    }

    foreach ($chunks as $chunkId) {
        expect($service->has($eisbn, $chunkId))->toBeTrue();
    }

    $service->forget($eisbn);

    foreach ($chunks as $chunkId) {
        expect($service->has($eisbn, $chunkId))->toBeFalse();
    }
});

it('records invalidation metrics after forgetting chunk cache', function (): void {
    config()->set('epub-reader.cache.safe_invalidation', false);
    config()->set('epub-reader.cache.invalidation_batch_size', 2);
    $service = new ChunkCacheService();
    $eisbn = 'EISBN-METRIC-001';

    $service->put($eisbn, str_repeat('t', 40), ['chunk' => 'T']);
    $service->put($eisbn, str_repeat('u', 40), ['chunk' => 'U']);
    $service->put($eisbn, str_repeat('v', 40), ['chunk' => 'V']);

    $service->forget($eisbn);

    $deleted = Cache::get('epub:metrics:cache_invalidation_keys_deleted');
    $duration = Cache::get('epub:metrics:cache_invalidation_duration_ms');

    expect((float) $deleted)->toBeGreaterThanOrEqual(3.0)
        ->and($duration)->toBeNumeric()
        ->and((float) $duration)->toBeGreaterThanOrEqual(0.0);
});

it('clamps invalidation scan count within safe range', function (): void {
    $service = new ChunkCacheService();

    config()->set('epub-reader.cache.invalidation_scan_count', -1);
    $resolver = function (): int {
        return $this->resolveInvalidationScanCount();
    };

    $minValue = $resolver->bindTo($service, $service)();

    config()->set('epub-reader.cache.invalidation_scan_count', 999999);
    $maxValue = $resolver->bindTo($service, $service)();

    config()->set('epub-reader.cache.invalidation_scan_count', 321);
    $customValue = $resolver->bindTo($service, $service)();

    expect($minValue)->toBe(10)
        ->and($maxValue)->toBe(5000)
        ->and($customValue)->toBe(321);
});

it('degrades gracefully when cache backend is unavailable', function (): void {
    $brokenStore = \Mockery::mock(CacheRepository::class);
    $brokenStore->shouldReceive('get')->andThrow(new RuntimeException('redis unavailable'));
    $brokenStore->shouldReceive('put')->andThrow(new RuntimeException('redis unavailable'));
    $brokenStore->shouldReceive('has')->andThrow(new RuntimeException('redis unavailable'));
    $brokenStore->shouldReceive('forget')->andThrow(new RuntimeException('redis unavailable'));

    Cache::shouldReceive('driver')
        ->once()
        ->with('broken')
        ->andReturn($brokenStore);

    config()->set('epub-reader.chunk_cache.driver', 'broken');

    $service = new ChunkCacheService();
    $eisbn = 'EISBN-REDIS-DOWN-001';
    $chunkId = str_repeat('z', 40);

    expect($service->get($eisbn, $chunkId))->toBeNull()
        ->and($service->has($eisbn, $chunkId))->toBeFalse();

    $service->put($eisbn, $chunkId, ['chunk' => 'Z']);
    $service->forget($eisbn, $chunkId);
});
