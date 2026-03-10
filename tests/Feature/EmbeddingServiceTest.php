<?php

use App\Jobs\EmbedProductJob;
use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Services\EmbeddingService;
use App\Services\QdrantService;
use Illuminate\Support\Facades\Queue;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\EmbeddingsResponseFake;
use Prism\Prism\ValueObjects\Embedding;
use Prism\Prism\ValueObjects\EmbeddingsUsage;

beforeEach(function () {
    $this->fakeVector = array_fill(0, 1536, 0.1);
});

it('can generate an embedding from text', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(5)),
    ]);

    $service = app(EmbeddingService::class);
    $result = $service->generateEmbedding('智慧手錶');

    expect($result)->toHaveCount(1536);
    expect($result[0])->toBe(0.1);
});

it('can embed a merchant product and update its fields', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(10)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class, function ($mock) {
        $mock->shouldReceive('createCollection')
            ->once()
            ->with('merchant_1', 1536)
            ->andReturn(true);

        $mock->shouldReceive('upsertPoints')
            ->once()
            ->with(
                'merchant_1',
                Mockery::on(function (array $points) {
                    return count($points) === 1
                        && $points[0]['payload']['title'] === '智慧手錶'
                        && $points[0]['payload']['category'] === 'electronics';
                })
            )
            ->andReturn(true);
    });

    app()->instance(QdrantService::class, $qdrantService);

    $merchant = Merchant::factory()->create(['id' => 1]);
    $product = MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
        'title'       => '智慧手錶',
        'description' => '智能穿戴設備',
        'category'    => 'electronics',
        'url'         => 'https://example.com/product/1',
        'price'       => '199.00',
    ]);

    $service = new EmbeddingService($qdrantService);
    $service->embedProduct($product);

    $product->refresh();
    expect($product->qdrant_point_id)->toBe((string) $product->id);
    expect($product->embedded_at)->not->toBeNull();
});

it('assembles embedding text only from non-null fields', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(5)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class, function ($mock) {
        $mock->shouldReceive('createCollection')->andReturn(true);
        $mock->shouldReceive('upsertPoints')
            ->once()
            ->with(
                Mockery::any(),
                Mockery::on(function (array $points) {
                    return $points[0]['payload']['category'] === null;
                })
            )
            ->andReturn(true);
    });

    $merchant = Merchant::factory()->create();
    $product = MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
        'title'       => 'Simple Item',
        'description' => null,
        'category'    => null,
        'url'         => 'https://example.com/item',
    ]);

    $service = new EmbeddingService($qdrantService);
    $service->embedProduct($product);
});

it('EmbedProductJob dispatches and executes correctly', function () {
    Queue::fake();

    $merchant = Merchant::factory()->create();
    $product = MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
    ]);

    EmbedProductJob::dispatch($product->id);

    Queue::assertPushed(EmbedProductJob::class, function ($job) use ($product) {
        return $job->productId === $product->id;
    });
});

it('EmbedProductJob calls embedProduct on the service', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(10)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class, function ($mock) {
        $mock->shouldReceive('createCollection')->andReturn(true);
        $mock->shouldReceive('upsertPoints')->andReturn(true);
    });

    app()->instance(QdrantService::class, $qdrantService);

    $merchant = Merchant::factory()->create();
    $product = MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
        'title'       => 'Test Product',
        'url'         => 'https://example.com/test',
    ]);

    $job = new EmbedProductJob($product->id);
    $job->handle(new EmbeddingService($qdrantService));

    $product->refresh();
    expect($product->embedding_status)->toBe('completed')
        ->and($product->embedded_at)->not->toBeNull();
});

it('marks product as failed when EmbedProductJob embedding throws exception', function () {
    $merchant = Merchant::factory()->create();
    $product = MerchantProduct::factory()->create([
        'merchant_id'      => $merchant->id,
        'embedding_status' => 'pending',
    ]);

    $embeddingService = Mockery::mock(EmbeddingService::class);
    $embeddingService->shouldReceive('embedProduct')
        ->once()
        ->andThrow(new RuntimeException('embedding failed for test'));

    $job = new EmbedProductJob($product->id);

    expect(fn () => $job->handle($embeddingService))
        ->toThrow(RuntimeException::class);

    $product->refresh();
    expect($product->embedding_status)->toBe('failed')
        ->and($product->embedding_failed_at)->not->toBeNull()
        ->and($product->embedding_error)->toContain('embedding failed for test');
});
