<?php

use App\Enums\ActiveEnum;
use App\Enums\EventTypeEnum;
use App\Models\CartStorage;
use App\Models\Company;
use App\Models\Event;
use App\Models\Product;
use App\Providers\CartServiceProvider;
use App\Services\Carts\CartService;
use App\Services\CartStorages\CacheStorage;
use App\Services\Carts\CptwCart;
use App\Services\Carts\CptwCartCondition;
use Darryldecode\Cart\CartCollection;
use Darryldecode\Cart\CartConditionCollection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Tests\Support\RefreshDatabaseWithoutSeed;

uses(RefreshDatabaseWithoutSeed::class);

beforeEach(function (): void {
    $this->startSession();
    Cache::flush();
    CartStorage::query()->delete();

    $storage = new class () {
        public array $store = [];

        public function has(string $key): bool
        {
            return array_key_exists($key, $this->store);
        }

        public function get(string $key)
        {
            if (! array_key_exists($key, $this->store)) {
                if (str_contains($key, '_cart_conditions')) {
                    return new CartConditionCollection();
                }

                return new CartCollection();
            }

            return $this->store[$key];
        }

        public function put(string $key, $value): void
        {
            $this->store[$key] = $value;
        }
    };

    app()->forgetInstance('cart');
    app()->singleton('cart', function ($app) use ($storage) {
        return new CptwCart(
            $storage,
            $app['events'],
            'cart',
            'AsASDMCks0ks1',
            config('shopping_cart')
        );
    });

    (new CartService())->clear();
    (new CartService(isCheckout: true))->clear();
});

afterEach(function (): void {
    app()->forgetInstance('cart');
    app()->register(CartServiceProvider::class);
});

it('加入有效商品會建立購物車條目', function (): void {
    $company = Company::factory()->create();
    $product = Product::factory()->company($company->id)->create([
        'list_price' => 880,
    ]);

    $service = new CartService();
    $service->clear();
    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 2,
    ], $product);

    $item = $service->getCart()->getContent()->get($product->id);

    expect($item)->not->toBeNull();
    expect($item->quantity)->toBe(2);
    expect($item->price)->toBe($product->list_price);
});

it('數量為零或重複加入時不會新增購物車條目', function (): void {
    $product = Product::factory()->create([
        'list_price' => 600,
    ]);

    $service = new CartService();
    $service->clear();

    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 0,
    ], $product);

    expect($service->getCart()->getContent())->toBeEmpty();

    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    expect($service->getCart()->getContent()->count())->toBe(1);
});

it('滿件折符合條件時會建立折扣條件', function (): void {
    $product = Product::factory()->create(['list_price' => 1000]);

    $service = new CartService();
    $service->clear();
    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    $bundleEvent = Event::factory()->create([
        'type'                  => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY,
        'rebate_trigger_amount' => 1,
        'rebate_get_amount'     => 0.8,
        'active'                => ActiveEnum::TRUE,
        'end_date'              => now()->addDay(),
        'title'                 => '滿件折',
    ]);

    $events = collect([$bundleEvent]);

    $service->setCartItemCondition(
        $product->id,
        $product->list_price,
        $events,
        [$product->id => $bundleEvent->id]
    );

    $item = $service->getCart()->getContent()->get($product->id);
    $conditionList = normalizeConditions($item?->getConditions());

    $orders = $conditionList->map(fn (CptwCartCondition $condition) => $condition->getOrder());
    expect($orders)->toContain(6);
});

it('未符合活動時不會新增商品條件', function (): void {
    $product = Product::factory()->create(['list_price' => 700]);

    $service = new CartService();
    $service->clear();
    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    $event = Event::factory()->create([
        'type'                  => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY,
        'rebate_trigger_amount' => 2,
        'rebate_get_amount'     => 0.9,
        'active'                => ActiveEnum::TRUE,
        'end_date'              => now()->addDay(),
    ]);

    $service->setCartItemCondition(
        $product->id,
        $product->list_price,
        collect([$event]),
        []
    );

    $item = $service->getCart()->getContent()->get($product->id);
    $conditionList = normalizeConditions($item?->getConditions());

    expect($conditionList)->toBeEmpty();
});

it('固定價活動會以負值折抵寫入條件', function (): void {
    $product = Product::factory()->create(['list_price' => 1000]);

    $service = new CartService();
    $service->clear();
    $service->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    $event = Event::factory()->create([
        'type'            => EventTypeEnum::FIX_AMOUNT_ONLY,
        'discount_amount' => 400,
        'active'          => ActiveEnum::TRUE,
        'end_date'        => now()->addDay(),
        'title'           => '固定價',
    ]);

    $service->setCartItemCondition(
        $product->id,
        $product->list_price,
        collect([$event]),
        []
    );

    $item = $service->getCart()->getContent()->get($product->id);
    $discountCondition = normalizeConditions($item?->getConditions())->first();

    expect($discountCondition)->toBeInstanceOf(CptwCartCondition::class);
    expect((string) $discountCondition?->getValue())->toBe('-600');
});

it('updateFromCart 會將購物車內容複製到結帳車', function (): void {
    $product = Product::factory()->create(['list_price' => 420]);

    $cartService = new CartService();
    $cartService->clear();
    $cartService->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    $latestContent = (new CartService())->cartContent;
    (new CartService())->updateFromCart($latestContent);

    $checkout = new CartService(isCheckout: true);
    expect($checkout->cartContent->count())->toBe(1);
});

it('addFromCart 會將指定商品加入結帳車', function (): void {
    $product = Product::factory()->create();

    $cartService = new CartService();
    $cartService->clear();
    $cartService->saveToUserCart([
        'id'       => $product->id,
        'quantity' => 1,
    ], $product);

    (new CartService(isCheckout: true))->clear();

    $cartService->addFromCart($product->id);

    $checkout = new CartService(isCheckout: true);
    expect($checkout->cartContent->has($product->id))->toBeTrue();
});

it('addFromCart 找不到商品時不會異動結帳車', function (): void {
    (new CartService(isCheckout: true))->clear();

    $service = new CartService();
    $service->clear();
    $service->addFromCart('non-existent');

    $checkout = new CartService(isCheckout: true);
    expect($checkout->cartContent)->toBeEmpty();
});

it('clearCartCheckoutConditions 只會移除會員與促銷折扣', function (): void {
    $service = new CartService();
    $service->clear();
    $cart = $service->getCart();

    $cart->condition(new CptwCartCondition([
        'name'   => '會員折扣',
        'type'   => 'member_coupon',
        'value'  => '-10%',
        'target' => 'total',
        'order'  => 1,
    ]));

    $cart->condition(new CptwCartCondition([
        'name'   => '促銷折扣',
        'type'   => 'promotion_coupon',
        'value'  => '-50',
        'target' => 'total',
        'order'  => 2,
    ]));

    $cart->condition(new CptwCartCondition([
        'name'   => '滿額折',
        'type'   => 'rebate',
        'value'  => '-30',
        'target' => 'total',
        'order'  => 3,
    ]));

    $service->clearCartCheckoutConditions();

    expect($cart->getConditionsByType('member_coupon'))->toHaveCount(0);
    expect($cart->getConditionsByType('promotion_coupon'))->toHaveCount(0);
    expect($cart->getConditionsByType('rebate'))->toHaveCount(1);
});

it('CacheStorage 可以儲存購物車折扣條件而不會觸發型別錯誤', function (): void {
    Cache::flush();
    $storage = new CacheStorage();

    $conditions = new CartConditionCollection();
    $conditions->put('member_coupon', new CptwCartCondition([
        'name'   => '會員折扣',
        'type'   => 'member_coupon',
        'value'  => '-20%',
        'target' => 'total',
    ]));

    $storage->put('checkout_cart_conditions', $conditions);

    $result = $storage->get('checkout_cart_conditions');

    expect($result)->toBeInstanceOf(CartConditionCollection::class);
    expect($result->count())->toBe(1);
});

function normalizeConditions(mixed $conditions): SupportCollection
{
    if ($conditions instanceof SupportCollection) {
        return collect($conditions->all())->filter();
    }

    if (is_array($conditions)) {
        return collect($conditions)->filter();
    }

    return collect($conditions ? [$conditions] : [])->filter();
}
