<?php

use App\Enums\Coupon\CouponActiveEnum;
use App\Enums\Coupon\CouponScopeEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Services\Events\Support\EloquentCouponRepository;
use Discount\Kernel\Enums\CouponKind;
use Illuminate\Support\Str;
use Tests\Support\RefreshDatabaseWithoutSeed;

uses(RefreshDatabaseWithoutSeed::class);

it('findActiveByCode 會回傳正確的 CouponData 映射', function (): void {
    $coupon = Coupon::factory()
        ->promotion()
        ->create([
            'code'           => 'PROMO-MAP-' . Str::upper(Str::random(5)),
            'title'          => '測試促銷券',
            'scope'          => CouponScopeEnum::ALL,
            'amount'         => 80,
            'trigger_amount' => 100,
            'limit_qty'      => 10,
            'left_qty'       => 8,
            'start_date'     => now()->subDay(),
            'end_date'       => now()->addDay(),
            'active'         => CouponActiveEnum::TRUE,
        ]);

    $repository = new EloquentCouponRepository();
    $couponData = $repository->findActiveByCode($coupon->code, CouponKind::Promotion);

    expect($couponData)->not->toBeNull()
        ->and($couponData?->code)->toBe($coupon->code)
        ->and($couponData?->kind)->toBe(CouponKind::Promotion)
        ->and($couponData?->scope)->toBe(CouponScopeEnum::ALL->value)
        ->and($couponData?->triggerAmount)->toBe($coupon->trigger_amount)
        ->and($couponData?->amount)->toBe((float) $coupon->amount)
        ->and($couponData?->limitQty)->toBe($coupon->limit_qty)
        ->and($couponData?->leftQty)->toBe($coupon->left_qty)
        ->and($couponData?->userId)->toBe($coupon->user_id)
        ->and(data_get($couponData?->attributes, 'id'))->toBe($coupon->id)
        ->and(data_get($couponData?->attributes, 'title'))->toBe($coupon->title);
});

it('hasUserUsed 會忽略已取消訂單', function (): void {
    $user = User::factory()->create();
    $coupon = Coupon::factory()
        ->promotion()
        ->create([
            'code'       => 'PROMO-USED-' . Str::upper(Str::random(5)),
            'start_date' => now()->subDay(),
            'end_date'   => now()->addDay(),
            'active'     => CouponActiveEnum::TRUE,
        ]);

    Order::query()->create([
        'number'              => 'USED' . Str::upper(Str::random(6)),
        'user_id'             => $user->id,
        'total_discount_amt'  => 0,
        'total_sales_price'   => 500,
        'payment_type'        => PaymentTypeEnum::CC->value,
        'payment_status'      => 1,
        'invoice_type'        => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'status'              => OrderStatusEnum::CANCEL->value,
        'promotion_coupon_id' => $coupon->id,
        'created_by'          => $user->id,
        'updated_by'          => $user->id,
    ]);

    $repository = new EloquentCouponRepository();
    expect($repository->hasUserUsed($coupon->code, $user->id))->toBeFalse();

    Order::query()->create([
        'number'              => 'USED' . Str::upper(Str::random(6)),
        'user_id'             => $user->id,
        'total_discount_amt'  => 0,
        'total_sales_price'   => 500,
        'payment_type'        => PaymentTypeEnum::CC->value,
        'payment_status'      => 1,
        'invoice_type'        => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'status'              => OrderStatusEnum::COMPLETE->value,
        'promotion_coupon_id' => $coupon->id,
        'created_by'          => $user->id,
        'updated_by'          => $user->id,
    ]);

    expect($repository->hasUserUsed($coupon->code, $user->id))->toBeTrue();
});

it('decrementInventory 會在庫存足夠時扣減並於不足時回傳 false', function (): void {
    $coupon = Coupon::factory()
        ->promotion()
        ->create([
            'code'       => 'PROMO-STOCK-' . Str::upper(Str::random(4)),
            'limit_qty'  => 2,
            'left_qty'   => 1,
            'start_date' => now()->subDay(),
            'end_date'   => now()->addDay(),
            'active'     => CouponActiveEnum::TRUE,
        ]);

    $repository = new EloquentCouponRepository();

    expect($repository->decrementInventory($coupon->code))->toBeTrue();
    expect($coupon->fresh()?->left_qty)->toBe(0);

    expect($repository->decrementInventory($coupon->code))->toBeFalse();
    expect($coupon->fresh()?->left_qty)->toBe(0);
});
