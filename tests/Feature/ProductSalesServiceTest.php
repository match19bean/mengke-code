<?php

use App\Enums\OrderStatusEnum;
use App\Enums\ProductTypeEnum;
use App\Models\Product;
use App\Services\Products\ProductSalesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('returns top selling products ordered by qty', function (): void {
    [$first, $second, $third] = Product::factory()->count(3)->create();

    $now = now();
    DB::table('order_details')->insert([
        [
            'order_id'     => 1,
            'order_number' => Str::random(10),
            'product_id'   => $first->getKey(),
            'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
            'company_id'   => 1,
            'title'        => $first->title,
            'qty'          => 3,
            'list_price'   => 100,
            'sales_price'  => 90,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'created_by'   => 1,
            'updated_by'   => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ],
        [
            'order_id'     => 2,
            'order_number' => Str::random(10),
            'product_id'   => $second->getKey(),
            'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
            'company_id'   => 1,
            'title'        => $second->title,
            'qty'          => 2,
            'list_price'   => 100,
            'sales_price'  => 90,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'created_by'   => 1,
            'updated_by'   => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ],
        [
            'order_id'     => 3,
            'order_number' => Str::random(10),
            'product_id'   => $third->getKey(),
            'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
            'company_id'   => 1,
            'title'        => $third->title,
            'qty'          => 1,
            'list_price'   => 100,
            'sales_price'  => 90,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'created_by'   => 1,
            'updated_by'   => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ],
    ]);

    $service = app(ProductSalesService::class);

    $results = $service->getTopSelling(
        types: [ProductTypeEnum::EPUB_FLOATING],
        limit: 2,
        fillWithLatestRecords: false
    );

    expect($results)->toHaveCount(2);
    expect($results->first()->getKey())->toBe($first->getKey());
    expect($results->get(1)->getKey())->toBe($second->getKey());
    expect($results->pluck('sales_count'))->toEqual(collect([3, 2]));
});

it('fills with latest products when sales are fewer than limit', function (): void {
    $products = Product::factory()->count(4)->create();
    $now = now();

    // 只有前兩筆有銷售紀錄
    DB::table('order_details')->insert([
        [
            'order_id'     => 10,
            'order_number' => Str::random(10),
            'product_id'   => $products[0]->getKey(),
            'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
            'company_id'   => 1,
            'title'        => $products[0]->title,
            'qty'          => 5,
            'list_price'   => 100,
            'sales_price'  => 90,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'created_by'   => 1,
            'updated_by'   => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ],
        [
            'order_id'     => 11,
            'order_number' => Str::random(10),
            'product_id'   => $products[1]->getKey(),
            'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
            'company_id'   => 1,
            'title'        => $products[1]->title,
            'qty'          => 1,
            'list_price'   => 100,
            'sales_price'  => 90,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'created_by'   => 1,
            'updated_by'   => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ],
    ]);

    $service = app(ProductSalesService::class);

    $results = $service->getTopSelling(
        types: [ProductTypeEnum::EPUB_FLOATING],
        limit: 4,
        fillWithLatestRecords: true
    );

    expect($results)->toHaveCount(4);
    expect($results->take(2)->pluck('id')->sort()->values())
        ->toEqual(collect([$products[0]->id, $products[1]->id])->sort()->values());

    $filled = $results->skip(2);
    expect($filled->pluck('sales_count')->unique()->values())->toEqual(collect([0]));
    expect($results->pluck('id')->unique()->count())->toBe(4);
});
