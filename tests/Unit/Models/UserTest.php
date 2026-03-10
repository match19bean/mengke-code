<?php

use App\Enums\ProductTypeEnum;
use App\Models\Product;
use App\Models\ProductUser;
use App\Models\User;
use Illuminate\Support\Str;

it('returns false when product is null', function () {
    $user = User::factory()->create();

    // 確認當商品為 null 時會回傳 false
    expect($user->hasPurchasedProduct(null))->toBeFalse();
});

it('returns true when user purchased the product', function () {
    $user = User::factory()->create();
    $product = Product::factory()->type(ProductTypeEnum::COURSE)->create();

    ProductUser::create([
        'product_id'   => $product->id,
        'product_type' => ProductTypeEnum::COURSE->value,
        'user_id'      => $user->id,
        'order_number' => Str::upper(Str::random(10)),
        'pages_read'   => 0,
        'bookmarks'    => null,
        'highlights'   => null,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    // 確認當使用者已購買該商品時回傳 true
    expect($user->hasPurchasedProduct($product))->toBeTrue();
});
