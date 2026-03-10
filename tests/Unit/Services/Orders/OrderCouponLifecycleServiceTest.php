<?php

use App\Enums\Coupon\CouponActiveEnum;
use App\Enums\Coupon\CouponScopeEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Exceptions\InvalidOrderException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderCouponLifecycleService;
use Illuminate\Support\Str;
use Tests\Support\RefreshDatabaseWithoutSeed;

uses(RefreshDatabaseWithoutSeed::class);

it('member coupon 不存在時 resolveCouponsForOrder 會拋出既有訊息', function (): void {
    $service = new OrderCouponLifecycleService();

    $this->expectException(InvalidOrderException::class);
    $this->expectExceptionMessage('會員折扣券不存在或已失效，請重新選擇。');

    $service->resolveCouponsForOrder([
        'member_coupon_code' => 'MEM-NOT-EXISTS',
    ], 99999);
});

it('promotion coupon 額滿時 resolveCouponsForOrder 會拋出既有訊息', function (): void {
    config()->set('project.trial_run', false);

    $coupon = Coupon::factory()
        ->promotion()
        ->create([
            'code'           => 'PROMO-FULL-' . Str::upper(Str::random(4)),
            'scope'          => CouponScopeEnum::ALL,
            'amount'         => 50,
            'trigger_amount' => 0,
            'limit_qty'      => 1,
            'left_qty'       => 0,
            'start_date'     => now()->subDay(),
            'end_date'       => now()->addDay(),
            'active'         => CouponActiveEnum::TRUE,
        ]);

    $service = new OrderCouponLifecycleService();

    $this->expectException(InvalidOrderException::class);
    $this->expectExceptionMessage('活動折扣券已額滿，請重新選擇。');

    $service->resolveCouponsForOrder([
        'promotion_coupon_code' => $coupon->code,
    ], 1);
});

it('resolveCouponsForOrder 成功時會回傳 coupon id 並預扣 promotion 庫存', function (): void {
    config()->set('project.trial_run', false);

    $user = User::factory()->create();
    $memberCoupon = Coupon::factory()
        ->member($user->id)
        ->create([
            'code'           => 'MEM-LIFE-' . Str::upper(Str::random(4)),
            'scope'          => CouponScopeEnum::ALL,
            'amount'         => 80,
            'trigger_amount' => 0,
            'start_date'     => now()->subDay(),
            'end_date'       => now()->addDay(),
            'active'         => CouponActiveEnum::TRUE,
        ]);
    $promotionCoupon = Coupon::factory()
        ->promotion()
        ->create([
            'code'           => 'PRO-LIFE-' . Str::upper(Str::random(4)),
            'scope'          => CouponScopeEnum::ALL,
            'amount'         => 50,
            'trigger_amount' => 0,
            'limit_qty'      => 3,
            'left_qty'       => 3,
            'start_date'     => now()->subDay(),
            'end_date'       => now()->addDay(),
            'active'         => CouponActiveEnum::TRUE,
        ]);

    $service = new OrderCouponLifecycleService();
    $resolved = $service->resolveCouponsForOrder([
        'member_coupon_code'    => $memberCoupon->code,
        'promotion_coupon_code' => $promotionCoupon->code,
    ], $user->id);

    expect($resolved['member_coupon_id'])->toBe($memberCoupon->id);
    expect($resolved['promotion_coupon_id'])->toBe($promotionCoupon->id);
    expect($promotionCoupon->fresh()?->left_qty)->toBe(2);
});

it('deactivateMemberCouponAfterOrder 與 restoreCouponsAfterCancel 會維持既有狀態語意', function (): void {
    config()->set('project.trial_run', false);

    $user = User::factory()->create();
    $memberCoupon = Coupon::factory()
        ->member($user->id)
        ->create([
            'code'       => 'MEM-RESTORE-' . Str::upper(Str::random(3)),
            'start_date' => now()->subDay(),
            'end_date'   => now()->addDay(),
            'active'     => CouponActiveEnum::TRUE,
        ]);
    $promotionCoupon = Coupon::factory()
        ->promotion()
        ->create([
            'code'       => 'PRO-RESTORE-' . Str::upper(Str::random(3)),
            'limit_qty'  => 4,
            'left_qty'   => 3,
            'start_date' => now()->subDay(),
            'end_date'   => now()->addDay(),
            'active'     => CouponActiveEnum::TRUE,
        ]);

    $service = new OrderCouponLifecycleService();
    $service->deactivateMemberCouponAfterOrder($memberCoupon, now());

    expect((int) ($memberCoupon->fresh()?->active ?? 1))->toBe(CouponActiveEnum::FALSE->value);

    $order = Order::query()->create([
        'number'              => 'OR' . Str::upper(Str::random(8)),
        'user_id'             => $user->id,
        'total_discount_amt'  => 150,
        'total_sales_price'   => 350,
        'payment_type'        => PaymentTypeEnum::CC->value,
        'payment_status'      => 1,
        'invoice_type'        => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'status'              => OrderStatusEnum::CANCEL->value,
        'member_coupon_id'    => $memberCoupon->id,
        'promotion_coupon_id' => $promotionCoupon->id,
        'created_by'          => $user->id,
        'updated_by'          => $user->id,
    ]);

    $service->restoreCouponsAfterCancel($order, $user->id, now());

    expect((int) ($memberCoupon->fresh()?->active ?? 0))->toBe(CouponActiveEnum::TRUE->value);
    expect($promotionCoupon->fresh()?->left_qty)->toBe(4);
});
