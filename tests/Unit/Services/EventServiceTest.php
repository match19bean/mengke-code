<?php

use App\Enums\ActiveEnum;
use App\Enums\EventTypeEnum;
use App\Models\Event;
use App\Models\Product;
use App\Services\Events\EventService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\Support\RefreshDatabaseWithoutSeed;

use function Pest\Laravel\assertDatabaseCount;

uses(RefreshDatabaseWithoutSeed::class);

function createEventWithDefaults(array $attributes = []): Event
{
    $defaults = [
        'start_date' => now()->subDay(),
        'end_date'   => now()->addDay(),
        'active'     => ActiveEnum::TRUE,
        'sort'       => 1,
    ];

    return Event::factory()->create(array_replace($defaults, $attributes));
}

function attachEvent(Product $product, Event $event, int $sort = 1): void
{
    $product->events()->attach($event->id, [
        'sort'       => $sort,
        'created_by' => 1,
    ]);
}

it('互斥折扣時會優先取唯一價格並保留買贈活動', function (): void {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $product = Product::factory()->create(['list_price' => 1000]);

    $fixAmount = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_AMOUNT_ONLY,
        'discount_amount' => 299,
        'sort'            => 1,
    ]);
    $fixDiscount = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_DISCOUNT_ONLY,
        'discount_amount' => 0.5,
        'sort'            => 2,
    ]);
    $buyGift = createEventWithDefaults([
        'type' => EventTypeEnum::BUY_A_GET_B_FREE,
        'sort' => 3,
    ]);

    attachEvent($product, $fixAmount, 1);
    attachEvent($product, $fixDiscount, 2);
    attachEvent($product, $buyGift, 3);

    $events = EventService::getAvailableEvent($product);

    expect($events)->toHaveCount(2);
    expect($events->pluck('id')->all())->toBe([$fixAmount->id, $buyGift->id]);

    Carbon::setTestNow();
});

it('非互斥折扣會依序回傳相關活動', function (): void {
    Carbon::setTestNow('2025-02-01 10:00:00');

    $product = Product::factory()->create(['list_price' => 1200]);

    $buyX = createEventWithDefaults([
        'type' => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY,
        'sort' => 1,
    ]);
    $oncePrimary = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE,
        'discount_amount' => 0.8,
        'sort'            => 2,
    ]);
    $onceSecondary = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE,
        'discount_amount' => 0.5,
        'sort'            => 3,
    ]);
    $rebate = createEventWithDefaults([
        'type'            => EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y,
        'discount_amount' => 100,
        'sort'            => 4,
    ]);

    attachEvent($product, $buyX, 1);
    attachEvent($product, $oncePrimary, 2);
    attachEvent($product, $onceSecondary, 3);
    attachEvent($product, $rebate, 4);

    $events = EventService::getAvailableEvent($product->events);

    expect($events)->toHaveCount(3);
    expect($events->pluck('id')->all())->toBe([$buyX->id, $oncePrimary->id, $rebate->id]);
    expect($events->contains(fn (Event $event): bool => $event->is($onceSecondary)))->toBeFalse();

    Carbon::setTestNow();
});

it('單品售價會套用互斥活動並回傳字串', function (): void {
    $product = Product::factory()->create(['list_price' => 1500]);

    $event = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_AMOUNT_ONLY,
        'discount_amount' => 499,
    ]);

    attachEvent($product, $event, 1);

    $price = EventService::getProductSalesPrice($product);

    expect($price)->toBe('499');
});

it('單品售價過度折扣時會回傳零', function (): void {
    $product = Product::factory()->create(['list_price' => 300]);

    $event = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE,
        'discount_amount' => 500,
    ]);

    attachEvent($product, $event, 1);

    expect(EventService::getProductSalesPrice($product))->toBe('0');
});

it('批次計價會自動載入事件並回傳映射', function (): void {
    $productA = Product::factory()->create(['list_price' => 1000]);
    $productB = Product::factory()->create(['list_price' => 800]);

    $eventA = createEventWithDefaults([
        'type'            => EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE,
        'discount_amount' => 0.5,
    ]);

    attachEvent($productA, $eventA, 1);

    $products = Product::query()->whereIn('id', [$productA->id, $productB->id])->get();

    $prices = EventService::getProductsSalesPrice($products);

    expect($prices[$productA->id])->toBe('500');
    expect($prices[$productB->id])->toBe((string) $productB->list_price);
});

it('測試環境下 setEventProduct 不會異動資料表', function (): void {
    assertDatabaseCount('event_product', 0);

    EventService::setEventProduct([1, 2], (string) Str::ulid());

    assertDatabaseCount('event_product', 0);
});
