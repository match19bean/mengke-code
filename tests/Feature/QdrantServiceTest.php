<?php

use App\Services\QdrantService;

beforeEach(function () {
    $this->service = new QdrantService();
    $this->collection = 'test_' . uniqid();

    $host = (string) config('qdrant-laravel.connections.main.host', 'http://localhost:6333');
    $port = 6333;

    $parsed = parse_url($host);
    if (is_array($parsed)) {
        $host = $parsed['host'] ?? $parsed['path'] ?? $host;
        $port = isset($parsed['port']) ? (int) $parsed['port'] : $port;
    }

    $connection = @fsockopen($host, $port, $errno, $errstr, 0.5);
    if (! is_resource($connection)) {
        $this->markTestSkipped("Qdrant not available at {$host}:{$port}.");
    }

    if (is_resource($connection)) {
        fclose($connection);
    }
});

afterEach(function () {
    try {
        $this->service->deleteCollection($this->collection);
    } catch (\Throwable) {
        // 清理失敗不影響測試
    }
});

it('can create a collection', function () {
    $result = $this->service->createCollection($this->collection, 3);

    expect($result)->toBeTrue();
});

it('is idempotent when creating an existing collection', function () {
    $this->service->createCollection($this->collection, 3);

    $result = $this->service->createCollection($this->collection, 3);

    expect($result)->toBeTrue();
});

it('can delete a collection', function () {
    $this->service->createCollection($this->collection, 3);

    $result = $this->service->deleteCollection($this->collection);

    expect($result)->toBeTrue();
});

it('is idempotent when deleting a non-existent collection', function () {
    $result = $this->service->deleteCollection('non_existent_' . uniqid());

    expect($result)->toBeTrue();
});

it('can upsert points', function () {
    $this->service->createCollection($this->collection, 3);

    $points = [
        ['id' => 1, 'vector' => [0.1, 0.2, 0.3], 'payload' => ['title' => 'Product A']],
        ['id' => 2, 'vector' => [0.4, 0.5, 0.6], 'payload' => ['title' => 'Product B']],
    ];

    $result = $this->service->upsertPoints($this->collection, $points);

    expect($result)->toBeTrue();
});

it('can search and return similar points', function () {
    $this->service->createCollection($this->collection, 3);
    $this->service->upsertPoints($this->collection, [
        ['id' => 1, 'vector' => [1.0, 0.0, 0.0], 'payload' => ['title' => 'Product A']],
        ['id' => 2, 'vector' => [0.0, 1.0, 0.0], 'payload' => ['title' => 'Product B']],
        ['id' => 3, 'vector' => [0.0, 0.0, 1.0], 'payload' => ['title' => 'Product C']],
    ]);

    usleep(500_000);

    $results = $this->service->search($this->collection, [1.0, 0.0, 0.0], limit: 2);

    expect($results)->toHaveCount(2);
    expect($results[0])->toHaveKey('payload');
});

it('search respects limit parameter', function () {
    $this->service->createCollection($this->collection, 3);
    $this->service->upsertPoints($this->collection, [
        ['id' => 1, 'vector' => [0.1, 0.2, 0.3], 'payload' => ['title' => 'A']],
        ['id' => 2, 'vector' => [0.4, 0.5, 0.6], 'payload' => ['title' => 'B']],
        ['id' => 3, 'vector' => [0.7, 0.8, 0.9], 'payload' => ['title' => 'C']],
    ]);

    usleep(500_000);

    $results = $this->service->search($this->collection, [0.1, 0.2, 0.3], limit: 1);

    expect($results)->toHaveCount(1);
});

it('can filter search by payload field', function () {
    $this->service->createCollection($this->collection, 3);
    $this->service->upsertPoints($this->collection, [
        ['id' => 1, 'vector' => [0.1, 0.2, 0.3], 'payload' => ['title' => 'A', 'category' => 'electronics']],
        ['id' => 2, 'vector' => [0.4, 0.5, 0.6], 'payload' => ['title' => 'B', 'category' => 'books']],
    ]);

    usleep(500_000);

    $results = $this->service->search(
        $this->collection,
        [0.1, 0.2, 0.3],
        limit: 10,
        filter: ['category' => 'electronics'],
    );

    expect($results)->toHaveCount(1);
    expect($results[0]['payload']['category'])->toBe('electronics');
});

it('can search by existing point id and return similar points', function () {
    $this->service->createCollection($this->collection, 3);
    $this->service->upsertPoints($this->collection, [
        ['id' => 1, 'vector' => [1.0, 0.0, 0.0], 'payload' => ['title' => 'Product A']],
        ['id' => 2, 'vector' => [0.9, 0.1, 0.0], 'payload' => ['title' => 'Product B']],
        ['id' => 3, 'vector' => [0.0, 0.0, 1.0], 'payload' => ['title' => 'Product C']],
    ]);

    usleep(500_000);

    $results = $this->service->searchByPointId($this->collection, 1, limit: 2);

    expect($results)->toHaveCount(2);
    foreach ($results as $result) {
        expect($result)->toHaveKey('payload');
        expect($result)->toHaveKey('score');
    }
});

it('can delete specific points', function () {
    $this->service->createCollection($this->collection, 3);
    $this->service->upsertPoints($this->collection, [
        ['id' => 1, 'vector' => [0.1, 0.2, 0.3], 'payload' => ['title' => 'A']],
        ['id' => 2, 'vector' => [0.4, 0.5, 0.6], 'payload' => ['title' => 'B']],
    ]);

    usleep(500_000);

    $result = $this->service->deletePoints($this->collection, [1]);

    expect($result)->toBeTrue();

    usleep(500_000);

    $results = $this->service->search($this->collection, [0.1, 0.2, 0.3], limit: 10);

    expect($results)->toHaveCount(1);
    expect($results[0]['payload']['title'])->toBe('B');
});
