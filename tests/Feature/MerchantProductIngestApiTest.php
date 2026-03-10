<?php

use App\Enums\BillingCycle;
use App\Models\Merchant;
use App\Models\MerchantApiKey;
use App\Models\MerchantApiLog;
use App\Models\MerchantProduct;
use App\Models\MerchantSubscription;
use App\Models\SubscriptionPlan;
use App\Services\MerchantJwtService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

beforeEach(function (): void {
    Queue::fake();

    $this->merchant = Merchant::factory()->active()->create([
        'product_limit' => 5,
    ]);
    $plan = SubscriptionPlan::factory()->starter()->create([
        'monthly_api_limit' => 1000,
    ]);
    MerchantSubscription::factory()->active()->create([
        'merchant_id'          => $this->merchant->id,
        'subscription_plan_id' => $plan->id,
        'billing_cycle'        => BillingCycle::Monthly,
    ]);

    $this->apiKey = MerchantApiKey::factory()->create([
        'merchant_id' => $this->merchant->id,
        'scopes'      => ['widget:read', 'catalog:write'],
    ]);

    $jwtService = app(MerchantJwtService::class);
    $this->writeToken = $jwtService->issue(
        $this->merchant,
        'server',
        $this->apiKey->id,
        'server_write',
        ['catalog:write'],
    );
    $this->readToken = $jwtService->issue(
        $this->merchant,
        'https://example.com',
        $this->apiKey->id,
        'widget_read',
        ['widget:read'],
    );

    Redis::del("merchant:{$this->merchant->id}:api_calls:" . now()->format('Y-m'));
});

it('accepts single product upsert and marks embedding pending', function (): void {
    $response = $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_100',
        'title'       => '智慧手錶',
        'description' => '旗艦款',
        'url'         => 'https://example.com/p/100',
        'image_url'   => 'https://example.com/p/100.jpg',
        'price'       => 12900,
        'category'    => 'wearables',
        'attributes'  => ['color' => 'black'],
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ]);

    $response
        ->assertStatus(202)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.external_id', 'SKU_100')
        ->assertJsonPath('data.embedding_status', 'pending')
        ->assertJsonPath('meta.request_id', $response->headers->get('X-Request-ID'))
        ->assertHeader('X-Request-ID');

    $product = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->where('external_id', 'SKU_100')
        ->firstOrFail();

    expect($product->embedding_status)->toBe('pending')
        ->and($product->embedded_at)->toBeNull()
        ->and($product->qdrant_point_id)->toBeNull();
});

it('updates existing product and requeues embedding', function (): void {
    $product = MerchantProduct::factory()->embedded()->create([
        'merchant_id' => $this->merchant->id,
        'external_id' => 'SKU_200',
        'title'       => '舊標題',
        'url'         => 'https://example.com/old',
    ]);

    $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_200',
        'title'       => '新標題',
        'description' => null,
        'url'         => 'https://example.com/new',
        'image_url'   => null,
        'price'       => 888,
        'category'    => 'electronics',
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertStatus(202)
        ->assertJsonPath('data.embedding_status', 'pending');

    $product->refresh();
    expect($product->title)->toBe('新標題')
        ->and($product->url)->toBe('https://example.com/new')
        ->and($product->embedding_status)->toBe('pending')
        ->and($product->embedded_at)->toBeNull()
        ->and($product->qdrant_point_id)->toBeNull();
});

it('returns product_limit_exceeded when creating new product over limit', function (): void {
    $this->merchant->update(['product_limit' => 1]);
    MerchantProduct::factory()->create([
        'merchant_id' => $this->merchant->id,
        'external_id' => 'SKU_EXIST',
    ]);

    $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_NEW',
        'title'       => '新商品',
        'description' => null,
        'url'         => 'https://example.com/new',
        'image_url'   => null,
        'price'       => 100,
        'category'    => null,
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertStatus(422)
        ->assertJsonPath('error', 'product_limit_exceeded');
});

it('supports batch upsert with partial success', function (): void {
    $response = $this->postJson('/api/widget/v1/products/batch-upsert', [
        'items' => [
            [
                'external_id' => 'SKU_OK_1',
                'title'       => '可用商品',
                'description' => null,
                'url'         => 'https://example.com/ok-1',
                'image_url'   => null,
                'price'       => 300,
                'category'    => 'book',
            ],
            [
                'external_id' => 'SKU_BAD_1',
                'description' => null,
                'url'         => 'https://example.com/bad-1',
            ],
        ],
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ]);

    $response
        ->assertStatus(202)
        ->assertJsonPath('meta.summary.total', 2)
        ->assertJsonPath('meta.summary.accepted', 1)
        ->assertJsonPath('meta.summary.failed', 1)
        ->assertJsonPath('data.accepted.0.external_id', 'SKU_OK_1')
        ->assertJsonPath('data.failed.0.index', 1)
        ->assertJsonPath('data.failed.0.error', 'validation_failed');
});

it('rejects list-style attributes and requires object payload', function (): void {
    $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_ATTR_LIST',
        'title'       => '屬性錯誤',
        'url'         => 'https://example.com/attr-list',
        'attributes'  => ['red', 'large'],
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'validation_failed')
        ->assertJsonPath('errors.attributes.0', 'attributes must be a JSON object.');
});

it('rejects batch upsert when items exceed max size', function (): void {
    $items = [];
    for ($index = 0; $index < 101; $index++) {
        $items[] = [
            'external_id' => "SKU_{$index}",
            'title'       => "商品 {$index}",
            'url'         => "https://example.com/p/{$index}",
        ];
    }

    $this->postJson('/api/widget/v1/products/batch-upsert', [
        'items' => $items,
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'validation_failed');
});

it('returns embedding status for product', function (): void {
    MerchantProduct::factory()->create([
        'merchant_id'            => $this->merchant->id,
        'external_id'            => 'SKU_STATUS',
        'embedding_status'       => 'processing',
        'embedding_requested_at' => now()->subMinute(),
        'embedded_at'            => null,
        'embedding_failed_at'    => null,
        'embedding_error'        => null,
    ]);

    $this->getJson('/api/widget/v1/products/SKU_STATUS/embedding-status', [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.external_id', 'SKU_STATUS')
        ->assertJsonPath('data.embedding_status', 'processing')
        ->assertHeader('X-Request-ID');
});

it('returns all supported embedding status values', function (string $status): void {
    MerchantProduct::factory()->create([
        'merchant_id'      => $this->merchant->id,
        'external_id'      => "SKU_{$status}",
        'embedding_status' => $status,
    ]);

    $this->getJson("/api/widget/v1/products/SKU_{$status}/embedding-status", [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertOk()
        ->assertJsonPath('data.embedding_status', $status);
})->with(['pending', 'processing', 'completed', 'failed']);

it('rejects write endpoint when using read token', function (): void {
    $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_401',
        'title'       => '錯誤權限',
        'url'         => 'https://example.com/forbidden',
    ], [
        'Authorization' => "Bearer {$this->readToken}",
    ])
        ->assertForbidden()
        ->assertJsonPath('error', 'key_scope_forbidden');
});

it('rejects read endpoint when using server write token', function (): void {
    $this->postJson('/api/widget/v1/search', [
        'query' => '智慧手錶',
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertForbidden()
        ->assertJsonPath('error', 'key_scope_forbidden');
});

it('logs products upsert endpoint calls', function (): void {
    $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_LOG',
        'title'       => '紀錄測試',
        'description' => null,
        'url'         => 'https://example.com/log',
        'image_url'   => null,
        'price'       => 99,
        'category'    => 'test',
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertStatus(202);

    $log = MerchantApiLog::query()->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->endpoint)->toBe('products/upsert');
});

it('logs products batch-upsert endpoint calls', function (): void {
    $this->postJson('/api/widget/v1/products/batch-upsert', [
        'items' => [
            [
                'external_id' => 'SKU_BATCH_LOG',
                'title'       => '批次紀錄測試',
                'url'         => 'https://example.com/batch-log',
            ],
        ],
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertStatus(202);

    $log = MerchantApiLog::query()->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->endpoint)->toBe('products/batch-upsert');
});

it('logs products embedding-status endpoint calls with templated id path', function (): void {
    MerchantProduct::factory()->create([
        'merchant_id'      => $this->merchant->id,
        'external_id'      => 'SKU_STATUS_LOG',
        'embedding_status' => 'pending',
    ]);

    $this->getJson('/api/widget/v1/products/SKU_STATUS_LOG/embedding-status', [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertOk();

    $log = MerchantApiLog::query()->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->endpoint)->toBe('products/{id}/embedding-status');
});

it('returns 429 when upsert rate limit is exceeded', function (): void {
    config()->set('widget.rate_limits.product_upsert', 1);

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.21'])
        ->postJson('/api/widget/v1/products/upsert', [
            'external_id' => 'SKU_LIMIT_1',
            'title'       => '限流測試1',
            'url'         => 'https://example.com/rate-1',
        ], [
            'Authorization' => "Bearer {$this->writeToken}",
        ])
        ->assertStatus(202);

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.21'])
        ->postJson('/api/widget/v1/products/upsert', [
            'external_id' => 'SKU_LIMIT_2',
            'title'       => '限流測試2',
            'url'         => 'https://example.com/rate-2',
        ], [
            'Authorization' => "Bearer {$this->writeToken}",
        ])
        ->assertStatus(429);
});

it('returns 429 when batch-upsert rate limit is exceeded', function (): void {
    config()->set('widget.rate_limits.product_batch_upsert', 1);

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.22'])
        ->postJson('/api/widget/v1/products/batch-upsert', [
            'items' => [
                [
                    'external_id' => 'SKU_BATCH_LIMIT_1',
                    'title'       => '批次限流測試1',
                    'url'         => 'https://example.com/batch-rate-1',
                ],
            ],
        ], [
            'Authorization' => "Bearer {$this->writeToken}",
        ])
        ->assertStatus(202);

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.22'])
        ->postJson('/api/widget/v1/products/batch-upsert', [
            'items' => [
                [
                    'external_id' => 'SKU_BATCH_LIMIT_2',
                    'title'       => '批次限流測試2',
                    'url'         => 'https://example.com/batch-rate-2',
                ],
            ],
        ], [
            'Authorization' => "Bearer {$this->writeToken}",
        ])
        ->assertStatus(429);
});

it('returns 429 when embedding-status rate limit is exceeded', function (): void {
    config()->set('widget.rate_limits.product_status', 1);

    MerchantProduct::factory()->create([
        'merchant_id'      => $this->merchant->id,
        'external_id'      => 'SKU_STATUS_LIMIT',
        'embedding_status' => 'pending',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.23'])
        ->getJson('/api/widget/v1/products/SKU_STATUS_LIMIT/embedding-status', [
            'Authorization' => "Bearer {$this->writeToken}",
        ])
        ->assertOk();

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.23'])
        ->getJson('/api/widget/v1/products/SKU_STATUS_LIMIT/embedding-status', [
            'Authorization' => "Bearer {$this->writeToken}",
        ])
        ->assertStatus(429);
});

it('returns quota_exceeded when monthly quota is exhausted', function (): void {
    $key = "merchant:{$this->merchant->id}:api_calls:" . now()->format('Y-m');
    Redis::set($key, 1000);

    $this->postJson('/api/widget/v1/products/upsert', [
        'external_id' => 'SKU_QUOTA',
        'title'       => '超額測試',
        'url'         => 'https://example.com/quota',
    ], [
        'Authorization' => "Bearer {$this->writeToken}",
    ])
        ->assertStatus(429)
        ->assertJsonPath('error', 'quota_exceeded');
});
