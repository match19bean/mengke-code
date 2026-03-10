<?php

use App\Models\Merchant;
use App\Models\MerchantApiKey;
use App\Models\MerchantApiLog;
use App\Models\MerchantSubscription;
use App\Models\SubscriptionPlan;
use App\Services\MerchantJwtService;
use App\Services\QdrantService;
use Illuminate\Support\Facades\Hash;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\EmbeddingsResponseFake;
use Prism\Prism\ValueObjects\Embedding;
use Prism\Prism\ValueObjects\EmbeddingsUsage;

beforeEach(function () {
    $this->merchant = Merchant::factory()->active()->create([
        'allowed_domains' => ['example.com'],
    ]);
    $plan = SubscriptionPlan::factory()->starter()->create();
    MerchantSubscription::factory()->active()->create([
        'merchant_id'          => $this->merchant->id,
        'subscription_plan_id' => $plan->id,
    ]);

    $this->serverSecret = 'sk_server_log_test_secret';
    $this->apiKey = MerchantApiKey::factory()->create([
        'merchant_id'     => $this->merchant->id,
        'secret_key_hash' => Hash::make($this->serverSecret),
    ]);

    $this->jwtService = app(MerchantJwtService::class);
    $this->token = $this->jwtService->issue($this->merchant, 'https://example.com', $this->apiKey->id);

    $this->fakeVector = array_fill(0, 1536, 0.1);
});

it('logs widget similar API calls with correct api_key_id', function () {
    $qdrantService = Mockery::mock(QdrantService::class);
    $qdrantService->shouldReceive('searchByPointId')->andReturn([]);
    app()->instance(QdrantService::class, $qdrantService);

    $merchant = $this->merchant;
    $product = \App\Models\MerchantProduct::factory()->create([
        'merchant_id'     => $merchant->id,
        'qdrant_point_id' => '1',
        'embedded_at'     => now(),
    ]);

    $this->postJson('/api/widget/v1/similar', [
        'product_id' => $product->external_id,
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])->assertOk();

    $log = MerchantApiLog::query()->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log->merchant_id)->toBe($merchant->id);
    expect($log->merchant_api_key_id)->toBe($this->apiKey->id);
    expect($log->endpoint)->toBe('similar');
    expect($log->status_code)->toBe(200);
    expect($log->response_time_ms)->toBeGreaterThanOrEqual(0);
});

it('logs widget search API calls with correct api_key_id', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(5)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class);
    $qdrantService->shouldReceive('search')->andReturn([]);
    app()->instance(QdrantService::class, $qdrantService);

    $response = $this->postJson('/api/widget/v1/search', [
        'query' => '智慧手錶',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])->assertOk()->assertHeader('X-Request-ID');

    $log = MerchantApiLog::query()->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log->merchant_id)->toBe($this->merchant->id);
    expect($log->merchant_api_key_id)->toBe($this->apiKey->id);
    expect($log->endpoint)->toBe('search');
    expect($log->status_code)->toBe(200);
    expect($log->request_id)->toBe($response->headers->get('X-Request-ID'));
});

it('does not log auth/token calls', function () {
    $this->postJson('/api/widget/v1/auth/token', [
        'public_key' => $this->apiKey->public_key,
    ], [
        'Origin' => 'https://example.com',
    ])->assertOk();

    expect(MerchantApiLog::query()->count())->toBe(0);
});

it('does not log failed auth/token calls', function () {
    $this->postJson('/api/widget/v1/auth/token', [
        'public_key' => 'pk_invalid_key',
    ], [
        'Origin' => 'https://example.com',
    ])->assertUnauthorized();

    expect(MerchantApiLog::query()->count())->toBe(0);
});

it('does not log auth/server-token calls', function () {
    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => $this->serverSecret,
    ])->assertOk();

    expect(MerchantApiLog::query()->count())->toBe(0);
});

it('records correct ip address in log', function () {
    Prism::fake([
        EmbeddingsResponseFake::make()
            ->withEmbeddings([Embedding::fromArray($this->fakeVector)])
            ->withUsage(new EmbeddingsUsage(5)),
    ]);

    $qdrantService = Mockery::mock(QdrantService::class);
    $qdrantService->shouldReceive('search')->andReturn([]);
    app()->instance(QdrantService::class, $qdrantService);

    $this->postJson('/api/widget/v1/search', [
        'query' => 'test',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ])->assertOk();

    $log = MerchantApiLog::query()->latest('id')->first();
    expect($log->ip_address)->not->toBeNull();
});
