<?php

use App\Actions\Merchants\SearchRelatedProductsAction;
use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Services\QdrantService;

afterEach(function () {
    \Mockery::close();
});

it('uses qdrant point id as source id and excludes the source point', function () {
    $merchant = Merchant::factory()->create();

    MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
    ]);

    $product = MerchantProduct::factory()->create([
        'merchant_id'     => $merchant->id,
        'qdrant_point_id' => '1',
        'embedded_at'     => now(),
    ]);

    expect($product->id)->not->toBe((int) $product->qdrant_point_id);

    $qdrantService = \Mockery::mock(QdrantService::class);
    $qdrantService
        ->shouldReceive('searchByPointId')
        ->once()
        ->with("merchant_{$merchant->id}", 1, 6)
        ->andReturn([
            ['id' => 1, 'score' => 1.0, 'payload' => ['title' => 'self']],
            ['id' => 2, 'score' => 0.9, 'payload' => ['title' => 'p2']],
            ['id' => '3', 'score' => 0.8, 'payload' => ['title' => 'p3']],
        ]);

    $action = new SearchRelatedProductsAction($qdrantService);
    $results = $action->execute($product, 5);

    expect($results)->toHaveCount(2)
        ->and($results[0]['id'])->toBe(2)
        ->and($results[1]['id'])->toBe('3');
});

it('returns empty result when product is not embedded', function () {
    $merchant = Merchant::factory()->create();

    $product = MerchantProduct::factory()->create([
        'merchant_id'     => $merchant->id,
        'qdrant_point_id' => null,
        'embedded_at'     => null,
    ]);

    $qdrantService = \Mockery::mock(QdrantService::class);
    $qdrantService->shouldNotReceive('searchByPointId');

    $action = new SearchRelatedProductsAction($qdrantService);

    expect($action->execute($product, 5))->toBe([]);
});
