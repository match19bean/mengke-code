<?php

use App\Enums\Coupon\CouponAllTypeEnum;
use App\Enums\Coupon\CouponScopeEnum;
use App\Enums\ProductTypeEnum;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\Events\CouponService;
use Illuminate\Support\Collection;
use Tests\Support\RefreshDatabaseWithoutSeed;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithoutSeed::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    actingAs($this->user);
});

it('在結帳時依照購物車篩選符合條件的優惠券', function () {
    $coupons = Coupon::factory()->count(3)->create([
        'type'           => CouponAllTypeEnum::PROMOTION,
        'trigger_amount' => 100,
        'start_date'     => now()->subDay(),
        'end_date'       => now()->addDay(),
    ])->collect();

    $coupons[0]->update([
        'scope'  => CouponScopeEnum::ALL,
        'amount' => 50,
    ]);
    $coupons[1]->update([
        'scope'          => CouponScopeEnum::COURSE,
        'trigger_amount' => 0,
        'amount'         => 30,
    ]);
    $coupons[2]->update([
        'scope'          => CouponScopeEnum::SPECIFIC_PRODUCTS_ONLY,
        'scope_products' => [],
    ]);

    $products = Product::factory()->count(2)->create([
        'list_price' => 80,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);
    $courses = Product::factory()->count(1)->create([
        'list_price' => 120,
        'type'       => ProductTypeEnum::COURSE,
    ]);

    $cartItems = $products
        ->merge($courses)
        ->map(fn (Product $product) => ['id' => $product->id])
        ->all();

    $service = new CouponService();
    $service->getEnableCoupons(true, $cartItems);

    expect($service->enableCoupons)->toHaveCount(2);
    expect($service->enableCoupons->pluck('id'))->toContain($coupons[0]->id, $coupons[1]->id);
});

it('取得會員優惠券會檢查 trigger amount', function () {
    $coupon = Coupon::factory()->create([
        'type'           => CouponAllTypeEnum::MEMBER,
        'scope'          => CouponScopeEnum::ALL,
        'user_id'        => $this->user->id,
        'trigger_amount' => 200,
        'amount'         => 50,
        'start_date'     => now()->subDay(),
        'end_date'       => now()->addDay(),
    ]);

    $service = new CouponService();
    $service->enableCoupons = Coupon::whereKey($coupon->id)->get();

    $available = $service->getMemberCoupons(150);
    expect($available)->toBeInstanceOf(Collection::class);
    expect($available)->toBeEmpty();

    $available = $service->getMemberCoupons(250);
    expect($available->pluck('id'))->toContain($coupon->id);
});

it('生成生日優惠券會包含使用者資訊與流水碼', function () {
    $number = CouponService::createCouponNumber(CouponAllTypeEnum::SCHEDULE_BIRTHDAY->value, $this->user->id, 5);

    expect($number)->toStartWith('BC');
    expect($number)->toContain((string) $this->user->id);
});

it('可以產生無綁定會員的優惠碼', function () {
    $code = CouponService::createCouponNumber(CouponAllTypeEnum::PROMOTION->value);

    expect($code)->not->toBeEmpty();
    expect($code)->toMatch('/^[A-Z0-9]+$/');
});

it('排程優惠券建立時會產生唯一代碼', function () {
    $data = [
        'type'  => CouponAllTypeEnum::SCHEDULE_BIRTHDAY->value,
        'title' => '生日禮',
    ];

    $first = CouponService::prepareCreationData($data);
    Coupon::factory()->create();
    $second = CouponService::prepareCreationData($data);

    expect($first['code'])->not->toBe($second['code']);
    expect($first['title'])->toStartWith('排程_');
});

it('Line 相關排程會以標題與序號產生代碼', function () {
    $data = [
        'type'  => CouponAllTypeEnum::SCHEDULE_LINE_BINDING->value,
        'title' => 'Line活動',
    ];

    $first = CouponService::prepareCreationData($data);
    Coupon::factory()->create();
    $second = CouponService::prepareCreationData($data);

    expect($first['code'])->toStartWith('Line活動_');
    expect($first['code'])->not->toBe($second['code']);
});
