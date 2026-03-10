<?php

use App\Enums\Coupon\CouponActiveEnum;
use App\Enums\Coupon\CouponScopeEnum;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Rules\MemberCouponRule;
use App\Rules\PromotionCouponRule;
use App\Services\Carts\CptwCart;
use Illuminate\Support\Facades\Mail;
use Tests\Support\RefreshDatabaseWithoutSeed;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithoutSeed::class);

beforeEach(function (): void {
    Mail::fake();
});

it('promotion coupon rule 會回傳額滿訊息', function (): void {
    $user = User::factory()->create();
    actingAs($user);

    $product = Product::factory()->create(['list_price' => 200]);
    seedCheckoutCartForCouponRule($user, $product);

    $coupon = Coupon::factory()->promotion()->create([
        'scope'          => CouponScopeEnum::ALL,
        'amount'         => 50,
        'trigger_amount' => 0,
        'limit_qty'      => 1,
        'left_qty'       => 0,
        'start_date'     => now()->subDay(),
        'end_date'       => now()->addDay(),
        'active'         => CouponActiveEnum::TRUE,
    ]);

    $messages = [];

    (new PromotionCouponRule())->validate('code', $coupon->code, function ($message) use (&$messages): void {
        $messages[] = (string) $message;
    });

    expect($messages)->toHaveCount(1);
    expect($messages[0])->toContain('兌換已額滿');
});

it('member coupon rule 會回傳門檻不足訊息', function (): void {
    $user = User::factory()->create();
    actingAs($user);

    $product = Product::factory()->create(['list_price' => 100]);
    seedCheckoutCartForCouponRule($user, $product);

    $coupon = Coupon::factory()->member($user->id)->create([
        'scope'          => CouponScopeEnum::ALL,
        'amount'         => 50,
        'trigger_amount' => 300,
        'start_date'     => now()->subDay(),
        'end_date'       => now()->addDay(),
        'active'         => CouponActiveEnum::TRUE,
    ]);

    $messages = [];

    (new MemberCouponRule())->validate('code', $coupon->code, function ($message) use (&$messages): void {
        $messages[] = (string) $message;
    });

    expect($messages)->toHaveCount(1);
    expect($messages[0])->toContain('未達使用條件');
});

function seedCheckoutCartForCouponRule(User $user, Product $product): void
{
    /** @var CptwCart $checkout */
    $checkout = app('checkout')->session((string) $user->id);
    $checkout->clear();

    $checkout->add([
        'id'              => (string) $product->id,
        'name'            => $product->title,
        'price'           => $product->list_price,
        'quantity'        => 1,
        'associatedModel' => 'Product',
        'attributes'      => [
            'type'       => $product->type,
            'company_id' => $product->company_id,
        ],
    ]);
}
