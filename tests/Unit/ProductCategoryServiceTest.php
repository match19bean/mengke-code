<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\Products\ProductCategoryService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();

    Category::query()->truncate();
    DB::table('category_product')->truncate();

    Category::factory()->create([
        'id'        => 1,
        'parent_id' => 0,
        'name'      => '全站分類',
        'sort'      => 1,
        'active'    => 1,
    ]);

    Category::factory()->create([
        'id'        => 2,
        'parent_id' => 1,
        'name'      => '社會科學',
        'sort'      => 1,
        'active'    => 1,
    ]);

    Category::factory()->create([
        'id'        => 3,
        'parent_id' => 1,
        'name'      => '文學連載',
        'sort'      => 2,
        'active'    => 1,
    ]);

    Category::factory()->create([
        'id'        => 101,
        'parent_id' => 2,
        'name'      => '人文歷史',
        'sort'      => 1,
        'active'    => 1,
    ]);

    Category::factory()->create([
        'id'        => 505,
        'parent_id' => 101,
        'name'      => '文化史',
        'sort'      => 5,
        'active'    => 1,
    ]);
});

it('回傳自下而上的分類路徑', function () {
    $path = ProductCategoryService::getCategoryPath(505);

    expect($path)->toBe([
        505 => '文化史',
        101 => '人文歷史',
        2   => '社會科學',
    ]);
});

it('回傳自上而下的分類路徑資料', function () {
    $path = ProductCategoryService::getCategoryPathAsc(505);

    expect($path)->toBe([
        1 => ['id' => 2, 'name' => '社會科學'],
        2 => ['id' => 101, 'name' => '人文歷史'],
        3 => ['id' => 505, 'name' => '文化史'],
    ]);
});

it('取得啟用分類清單並包含完整路徑', function () {
    $result = ProductCategoryService::getEnabledProductCategory(2);

    expect($result)->toHaveKey(101, '人文歷史');
    expect($result)->toHaveKey(505, '人文歷史 > 文化史');
    expect(array_key_first($result))->toBe(101);
});

it('建立分類樹狀結構', function () {
    $tree = ProductCategoryService::getCategoryTree(1);

    expect($tree)->toHaveKey(1);
    expect($tree[1])->toHaveKey(2, '社會科學');
    expect($tree)->toHaveKey(2);
    expect($tree[2])->toHaveKey(101, '人文歷史');
    expect($tree)->toHaveKey(101);
    expect($tree[101])->toHaveKey(505, '文化史');
});

it('重設分類快取時會清除紀錄並重新暖快取', function () {
    ProductCategoryService::getEnabledProductCategory(2);

    expect(Cache::has('category_product_enabled_2'))->toBeTrue();

    ProductCategoryService::resetCategoryProductCache();

    expect(Cache::has('category_product_enabled_2'))->toBeFalse();
    expect(Cache::has('category_product_enabled_1'))->toBeTrue();
});

it('僅回傳有商品的啟用分類（含子分類），格式為樹狀', function () {
    $productWithGrandchildCategory = Product::factory()->create();
    $productWithGrandchildCategory->categories()->attach(505, ['created_by' => 1]);

    $productWithParentCategory = Product::factory()->create();
    $productWithParentCategory->categories()->attach(3, ['created_by' => 1]);

    $inactiveCategory = Category::factory()->create([
        'parent_id' => 1,
        'active'    => 0,
    ]);
    $inactiveProduct = Product::factory()->create();
    $inactiveProduct->categories()->attach($inactiveCategory->id, ['created_by' => 1]);

    $result = ProductCategoryService::getEnabledProductCategoryWithProducts(1);

    expect($result)->toHaveKey(1);
    expect($result[1])->toHaveKey(2, '社會科學');
    expect($result[1])->toHaveKey(3, '文學連載');
    expect($result)->toHaveKey(2);
    expect($result[2])->toHaveKey(101, '人文歷史');
    expect($result)->toHaveKey(101);
    expect($result[101])->toHaveKey(505, '文化史');
    expect($result[1])->not->toHaveKey($inactiveCategory->id);
});
