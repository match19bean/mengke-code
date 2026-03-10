<?php

use App\Models\Merchant;
use App\Models\MerchantApiKey;
use App\Models\MerchantSubscription;
use App\Models\SubscriptionPlan;
use App\Services\MerchantJwtService;
use App\Services\QdrantService;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\EmbeddingsResponseFake;
use Prism\Prism\ValueObjects\Embedding;
use Prism\Prism\ValueObjects\EmbeddingsUsage;

beforeEach(function () {
    $this->merchant = Merchant::factory()->active()->create();
    $plan = SubscriptionPlan::factory()->starter()->create();
    MerchantSubscription::factory()->active()->create([
        'merchant_id'          => $this->merchant->id,
        'subscription_plan_id' => $plan->id,
    ]);

    $this->apiKey = MerchantApiKey::factory()->create([
        'merchant_id' => $this->merchant->id,
    ]);

    $this->jwtService = app(MerchantJwtService::class);
    $this->token = $this->jwtService->issue($this->merchant, 'https://example.com', $this->apiKey->id);

    $this->fakeVector = array_fill(0, 1536, 0.1);
});

it('returns search results for a text query', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(5)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class);
    $qdrantService->shouldReceive('search')
        ->once()
        ->with("merchant_{$this->merchant->id}", $this->fakeVector, 5)
        ->andReturn([
            [
                'id'      => 1,
                'score'   => 0.92,
                'payload' => [
                    'external_id' => 'SKU_001',
                    'title'       => '智慧手錶',
                    'url'         => 'https://example.com/product/1',
                    'image_url'   => 'https://example.com/img/1.jpg',
                    'price'       => 1299,
                    'category'    => 'electronics',
                ],
            ],
        ]);

    app()->instance(QdrantService::class, $qdrantService);

    $this->postJson('/api/widget/v1/search', [
        'query' => '智慧穿戴',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.products.0.id', 'SKU_001')
        ->assertJsonPath('data.products.0.title', '智慧手錶')
        ->assertJsonPath('data.products.0.score', 0.92)
        ->assertJsonPath('meta.query', '智慧穿戴')
        ->assertJsonPath('meta.limit', 5);
});

it('accepts a custom limit parameter', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(5)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class);
    $qdrantService->shouldReceive('search')
        ->once()
        ->with("merchant_{$this->merchant->id}", $this->fakeVector, 10)
        ->andReturn([]);

    app()->instance(QdrantService::class, $qdrantService);

    $this->postJson('/api/widget/v1/search', [
        'query' => '手機配件',
        'limit' => 10,
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])
        ->assertOk()
        ->assertJsonPath('meta.limit', 10);
});

it('returns validation error when query is empty', function () {
    $this->postJson('/api/widget/v1/search', [
        'query' => '',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['query']);
});

it('returns validation error when query is missing', function () {
    $this->postJson('/api/widget/v1/search', [], [
        'Authorization' => "Bearer {$this->token}",
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['query']);
});

it('returns validation error when query exceeds max length', function () {
    $this->postJson('/api/widget/v1/search', [
        'query' => str_repeat('a', 201),
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['query']);
});

it('returns 401 without authorization token', function () {
    $this->postJson('/api/widget/v1/search', [
        'query' => '智慧手錶',
    ])
        ->assertUnauthorized();
});

it('returns 503 when embedding service fails', function () {
    Prism::fake([]);

    $qdrantService = Mockery::mock(QdrantService::class);
    app()->instance(QdrantService::class, $qdrantService);

    // Force Prism to throw by not providing a fake response
    $this->postJson('/api/widget/v1/search', [
        'query' => '智慧手錶',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])
        ->assertStatus(503)
        ->assertJsonPath('error', 'search_failed');
});
