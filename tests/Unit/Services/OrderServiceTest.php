<?php

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Enums\PointTypeEnum;
use App\Enums\ProductTypeEnum;
use App\Events\FirstPurchased;
use App\Events\OrderPaid;
use App\Exceptions\InvalidOrderException;
use App\Http\Requests\OrderRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderInvoice;
use App\Models\PaymentLog;
use App\Models\Product;
use App\Models\User;
use App\Services\Carts\CptwCartCondition;
use App\Services\Invoices\ECPayInvoiceService;
use App\Services\Orders\OrderService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\RefreshDatabaseWithoutSeed;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

afterEach(function (): void {
    \Mockery::close();
});

uses(RefreshDatabaseWithoutSeed::class);

it('能依日期與亂碼生成訂單編號', function (): void {
    Carbon::setTestNow(Carbon::create(2024, 5, 6, 10, 11, 12, 'Asia/Taipei'));

    $orderNumber = OrderService::generateOrderNumber();

    expect($orderNumber)
        ->toHaveLength(10)
        ->toMatch('/^\d{6}[A-Z]{4}$/');
    expect(substr($orderNumber, 0, 6))->toBe('240506');

    Carbon::setTestNow();
});

it('建立訂單成功會寫入訂單與明細', function (): void {
    $user = User::factory()->create([
        'ulid' => (string) Str::ulid(),
    ]);
    $this->actingAs($user);

    $product = Product::factory()->create([
        'company_id' => $user->company_id,
        'list_price' => 480,
    ]);

    $cartSession = app('checkout')->session((string) $user->id);
    $cartSession->clear();
    $cartSession->add([
        'id'         => $product->id,
        'name'       => $product->title,
        'price'      => 480,
        'quantity'   => 2,
        'attributes' => [
            'type'       => $product->type->value,
            'company_id' => $product->company_id,
        ],
    ]);

    $request = \Mockery::mock(OrderRequest::class);
    $request->shouldReceive('validated')->once()->andReturn([
        'payment_type'   => PaymentTypeEnum::CC->value,
        'invoice_type'   => InvoiceTypeEnum::DUPLICATE->value,
        'duplicate_type' => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
    ]);

    $service = new OrderService();
    $orderNumber = OrderService::generateOrderNumber();

    try {
        $order = $service->createOrder($request, $orderNumber);
    } finally {
        $cartSession->clear();
    }

    expect($order->number)->toBe($orderNumber);
    expect($order->total_sales_price)->toBe(960);
    expect($order->invoice_type)->toBe(InvoiceTypeEnum::DUPLICATE_MEMBER);
    expect($order->orderDetails)->toHaveCount(1);

    assertDatabaseHas('orders', [
        'number'            => $orderNumber,
        'payment_status'    => PaymentStatusEnum::PENDING->value,
        'status'            => OrderStatusEnum::PENDING->value,
        'total_sales_price' => 960,
    ]);

    assertDatabaseHas('order_details', [
        'order_number' => $orderNumber,
        'product_id'   => $product->id,
        'qty'          => 2,
        'list_price'   => '480',
        'sales_price'  => '480',
    ]);
});

it('建立訂單時折扣狀態不符會拋例外', function (): void {
    $user = User::factory()->create([
        'ulid' => (string) Str::ulid(),
    ]);
    $this->actingAs($user);

    $product = Product::factory()->create([
        'list_price' => 750,
        'start_date' => null,
        'end_date'   => null,
        'active'     => true,
    ]);

    $coupon = Coupon::factory()->member($user->id)->create([
        'code'           => 'MEMBER2024',
        'amount'         => 100,
        'trigger_amount' => 0,
    ]);

    $checkoutCart = app('checkout')->session((string) $user->id);
    $checkoutCart->clear();
    $checkoutCart->add([
        'id'         => $product->id,
        'name'       => $product->title,
        'price'      => 750,
        'quantity'   => 1,
        'attributes' => [
            'type'       => $product->type->value,
            'company_id' => $product->company_id,
        ],
    ]);

    $request = \Mockery::mock(OrderRequest::class);
    $request->shouldReceive('validated')->once()->andReturn([
        'payment_type'       => PaymentTypeEnum::CC->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE->value,
        'duplicate_type'     => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'member_coupon_code' => $coupon->code,
    ]);

    $service = new OrderService();

    $this->expectException(InvalidOrderException::class);
    $this->expectExceptionMessage('折扣金額已更新');

    try {
        $service->createOrder($request, OrderService::generateOrderNumber());
    } finally {
        $checkoutCart->clear();
    }
});

it('建立與取消訂單會正確扣減並回補促銷券庫存', function (): void {
    config()->set('project.trial_run', false);

    $user = User::factory()->create([
        'ulid' => (string) Str::ulid(),
    ]);
    $this->actingAs($user);

    $product = Product::factory()->create([
        'list_price' => 500,
        'start_date' => null,
        'end_date'   => null,
        'active'     => true,
    ]);

    $promotionCoupon = Coupon::factory()->promotion()->create([
        'code'           => 'PROMO-LIMIT-1',
        'scope'          => \App\Enums\Coupon\CouponScopeEnum::ALL,
        'amount'         => 50,
        'trigger_amount' => 0,
        'limit_qty'      => 2,
        'left_qty'       => 2,
        'start_date'     => now()->subDay(),
        'end_date'       => now()->addDay(),
        'active'         => true,
    ]);

    $checkoutCart = app('checkout')->session((string) $user->id);
    $checkoutCart->clear();
    $checkoutCart->add([
        'id'         => $product->id,
        'name'       => $product->title,
        'price'      => 500,
        'quantity'   => 1,
        'attributes' => [
            'type'       => $product->type->value,
            'company_id' => $product->company_id,
        ],
    ]);
    $checkoutCart->condition(new CptwCartCondition([
        'name'   => '促銷折扣',
        'type'   => 'promotion_coupon',
        'target' => 'total',
        'value'  => -50,
        'order'  => 10,
    ]));

    $request = \Mockery::mock(OrderRequest::class);
    $request->shouldReceive('validated')->once()->andReturn([
        'payment_type'          => PaymentTypeEnum::CC->value,
        'invoice_type'          => InvoiceTypeEnum::DUPLICATE->value,
        'duplicate_type'        => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'promotion_coupon_code' => $promotionCoupon->code,
    ]);

    $service = new OrderService();

    try {
        $order = $service->createOrder($request, OrderService::generateOrderNumber());
    } finally {
        $checkoutCart->clear();
    }

    expect($order->promotion_coupon_id)->toBe($promotionCoupon->id);
    expect($promotionCoupon->fresh()?->left_qty)->toBe(1);

    OrderService::cancelOrder($order->number, $user->id);

    expect($promotionCoupon->fresh()?->left_qty)->toBe(2);
});

it('付款完成會更新訂單並發放點數', function (): void {
    Event::fake([FirstPurchased::class, OrderPaid::class]);
    config()->set('project.trial_run', false);

    $now = Carbon::create(2025, 1, 15, 10, 30, 0, 'Asia/Taipei');
    Carbon::setTestNow($now);

    $user = User::factory()->create([
        'ulid'        => (string) Str::ulid(),
        'buy_points'  => 0,
        'gift_points' => 0,
    ]);
    $this->actingAs($user);

    $product = Product::factory()
        ->company($user->company_id)
        ->type(ProductTypeEnum::POINT)
        ->create();

    $orderNumber = OrderService::generateOrderNumber();
    $order = Order::query()->create([
        'number'                 => $orderNumber,
        'user_id'                => $user->id,
        'total_discount_amt'     => 0,
        'total_sales_price'      => 1000,
        'payment_type'           => PaymentTypeEnum::CC->value,
        'payment_status'         => PaymentStatusEnum::PENDING->value,
        'payment_status_message' => null,
        'payment_time'           => null,
        'member_coupon_id'       => null,
        'promotion_coupon_id'    => null,
        'invoice_type'           => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'invoice_code'           => ['code' => 'J123456789'],
        'notes'                  => null,
        'status'                 => OrderStatusEnum::PENDING->value,
        'created_by'             => $user->id,
        'updated_by'             => $user->id,
    ]);

    $quantity = 2;
    $orderDetail = OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $orderNumber,
        'product_id'   => $product->getKey(),
        'product_type' => $product->type->value,
        'company_id'   => $product->company_id,
        'title'        => $product->title,
        'qty'          => $quantity,
        'list_price'   => $product->list_price,
        'sales_price'  => $product->list_price,
        'status'       => OrderStatusEnum::PENDING->value,
        'created_by'   => $user->id,
        'updated_by'   => $user->id,
    ]);

    $paymentTime = $now->copy()->addMinutes(5);

    try {
        OrderService::paidOrder($orderNumber, '付款成功', $paymentTime, $user->id);
    } finally {
        Carbon::setTestNow();
    }

    $expectedPoints = (int) $product->word_count * $quantity;
    $expectedNotes = $orderDetail->title . '*' . $quantity;

    $freshOrder = $order->fresh(['orderDetails', 'points']);
    expect($freshOrder)->not->toBeNull();
    expect($freshOrder->status)->toBe(OrderStatusEnum::COMPLETE);
    expect($freshOrder->payment_status)->toBe(PaymentStatusEnum::COMPLETE);
    expect($freshOrder->payment_status_message)->toBe('付款成功');
    expect($freshOrder->payment_time)->toBe($paymentTime->toDateTimeString());
    expect($freshOrder->orderDetails)->toHaveCount(1);
    $freshOrder->orderDetails->each(function (OrderDetail $detail): void {
        expect($detail->status)->toBe(OrderStatusEnum::COMPLETE);
    });

    expect($freshOrder->points)->toHaveCount(1);
    $pointRecord = $freshOrder->points->first();
    expect($pointRecord->points)->toBe($expectedPoints);
    expect($pointRecord->type)->toBe(PointTypeEnum::BUY);
    expect($pointRecord->notes)->toBe($expectedNotes);
    expect($user->fresh()->buy_points)->toBe($expectedPoints);

    assertDatabaseHas('product_user', [
        'order_number' => $orderNumber,
        'user_id'      => $user->id,
        'product_id'   => $product->getKey(),
        'product_type' => ProductTypeEnum::POINT->value,
    ]);
    assertDatabaseCount('product_user', 1);
    assertDatabaseCount('points', 1);

    Event::assertDispatched(FirstPurchased::class, function (FirstPurchased $event) use ($freshOrder): bool {
        return $event->order->is($freshOrder);
    });

    Event::assertDispatched(OrderPaid::class, function (OrderPaid $event) use ($freshOrder): bool {
        return $event->order->is($freshOrder);
    });
});

it('非待付款訂單不會重複觸發付款流程', function (): void {
    Event::fake([FirstPurchased::class, OrderPaid::class]);
    config()->set('project.trial_run', false);

    $user = User::factory()->create([
        'ulid'        => (string) Str::ulid(),
        'buy_points'  => 0,
        'gift_points' => 0,
    ]);
    $this->actingAs($user);

    $product = Product::factory()
        ->company($user->company_id)
        ->type(ProductTypeEnum::POINT)
        ->create();

    $orderNumber = OrderService::generateOrderNumber();
    $originalPaymentTime = Carbon::create(2024, 12, 31, 9, 0, 0, 'Asia/Taipei');

    $order = Order::query()->create([
        'number'                 => $orderNumber,
        'user_id'                => $user->id,
        'total_discount_amt'     => 0,
        'total_sales_price'      => 1200,
        'payment_type'           => PaymentTypeEnum::CC->value,
        'payment_status'         => PaymentStatusEnum::COMPLETE->value,
        'payment_status_message' => '已付款',
        'payment_time'           => $originalPaymentTime,
        'member_coupon_id'       => null,
        'promotion_coupon_id'    => null,
        'invoice_type'           => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'invoice_code'           => ['code' => 'A987654321'],
        'notes'                  => null,
        'status'                 => OrderStatusEnum::COMPLETE->value,
        'created_by'             => $user->id,
        'updated_by'             => $user->id,
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $orderNumber,
        'product_id'   => $product->getKey(),
        'product_type' => $product->type->value,
        'company_id'   => $product->company_id,
        'title'        => $product->title,
        'qty'          => 1,
        'list_price'   => $product->list_price,
        'sales_price'  => $product->list_price,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'updated_by'   => $user->id,
    ]);

    $newPaymentTime = Carbon::create(2025, 1, 1, 8, 0, 0, 'Asia/Taipei');
    OrderService::paidOrder($orderNumber, '再次付款', $newPaymentTime, $user->id);

    $freshOrder = $order->fresh(['orderDetails', 'points']);
    expect($freshOrder->payment_status_message)->toBe('已付款');
    expect($freshOrder->payment_time)->toBe($originalPaymentTime->toDateTimeString());
    $freshOrder->orderDetails->each(function (OrderDetail $detail): void {
        expect($detail->status)->toBe(OrderStatusEnum::COMPLETE);
    });
    expect($freshOrder->points)->toBeEmpty();
    assertDatabaseCount('points', 0);
    assertDatabaseMissing('product_user', ['order_number' => $orderNumber]);
    expect($user->fresh()->buy_points)->toBe(0);

    Event::assertNotDispatched(FirstPurchased::class);
    Event::assertNotDispatched(OrderPaid::class);
});

it('取消訂單會更新狀態並解除商品擁有權', function (): void {
    config()->set('project.trial_run', true);

    $user = User::factory()->create();
    $product = Product::factory()->create();

    $orderNumber = OrderService::generateOrderNumber();
    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 600,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::COMPLETE->value,
        'status'             => OrderStatusEnum::PENDING->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'invoice_code'       => ['code' => 'ZZ12345678'],
        'created_by'         => $user->id,
        'updated_by'         => $user->id,
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $orderNumber,
        'product_id'   => $product->id,
        'product_type' => $product->type->value,
        'company_id'   => $product->company_id,
        'title'        => $product->title,
        'qty'          => 1,
        'list_price'   => $product->list_price,
        'sales_price'  => $product->list_price,
        'status'       => OrderStatusEnum::PENDING->value,
        'created_by'   => $user->id,
        'updated_by'   => $user->id,
    ]);

    $product->users()->attach($user->id, [
        'order_number' => $orderNumber,
        'product_type' => $product->type->value,
        'created_by'   => $user->id,
    ]);

    OrderInvoice::query()->create([
        'order_id'          => $order->id,
        'order_number'      => $orderNumber,
        'user_id'           => $user->id,
        'total_sales_price' => 600,
        'number'            => 'AB12345678',
        'status'            => InvoiceStatusEnum::COMPLETE->value,
        'type'              => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'created_by'        => $user->id,
        'updated_by'        => $user->id,
    ]);

    $invoiceService = \Mockery::mock(ECPayInvoiceService::class);
    $invoiceService->shouldReceive('invalidInvoice')->once()->andReturn(['status' => 1, 'msg' => 'OK']);
    app()->instance('invoice_ecpay', $invoiceService);

    OrderService::cancelOrder($orderNumber, $user->id);

    $freshOrder = $order->fresh();
    expect($freshOrder->status)->toBe(OrderStatusEnum::CANCEL);
    expect($freshOrder->payment_status)->toBe(PaymentStatusEnum::REFUND);
    expect($freshOrder->cancel_at)->not->toBeNull();

    OrderDetail::query()->where('order_number', $orderNumber)->get()->each(function (OrderDetail $detail): void {
        expect($detail->status)->toBe(OrderStatusEnum::CANCEL);
    });

    assertDatabaseMissing('product_user', [
        'order_number' => $orderNumber,
        'product_id'   => $product->id,
        'user_id'      => $user->id,
    ]);
});

it('同步商品擁有權會依訂單明細建立紀錄', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $orderNumber = OrderService::generateOrderNumber();
    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 0,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::PENDING->value,
        'status'             => OrderStatusEnum::PENDING->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'invoice_code'       => ['code' => 'SYNC'],
        'created_by'         => $user->id,
        'updated_by'         => $user->id,
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $product->id,
        'company_id'   => $product->company_id,
        'product_type' => $product->type->value,
        'title'        => $product->title,
        'qty'          => 1,
        'list_price'   => $product->list_price,
        'sales_price'  => $product->list_price,
        'status'       => OrderStatusEnum::PENDING->value,
        'created_by'   => $user->id,
        'updated_by'   => $user->id,
    ]);

    OrderService::attachProductOwnershipByOrder($order->number, now());

    assertDatabaseHas('product_user', [
        'order_number' => $order->number,
        'product_id'   => $product->id,
        'user_id'      => $user->id,
    ]);
});

it('訂單不存在時同步商品擁有權不會建立紀錄', function (): void {
    OrderService::attachProductOwnershipByOrder('NOTEXIST', now());

    assertDatabaseCount('product_user', 0);
});

it('依稅別整理明細會拆分折扣', function (): void {
    $user = User::factory()->create();

    $orderNumber = OrderService::generateOrderNumber();
    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 150,
        'total_sales_price'  => 150,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::PENDING->value,
        'status'             => OrderStatusEnum::PENDING->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'invoice_code'       => ['code' => 'TAX'],
        'created_by'         => $user->id,
        'updated_by'         => $user->id,
    ]);

    $taxedProduct = Product::factory()->create(['tax' => 5, 'list_price' => 100]);
    $freeProduct = Product::factory()->create(['tax' => 0, 'list_price' => 50]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $taxedProduct->id,
        'company_id'   => $taxedProduct->company_id,
        'product_type' => $taxedProduct->type->value,
        'title'        => $taxedProduct->title,
        'qty'          => 1,
        'list_price'   => $taxedProduct->list_price,
        'sales_price'  => $taxedProduct->list_price,
        'status'       => OrderStatusEnum::PENDING->value,
        'created_by'   => $user->id,
        'updated_by'   => $user->id,
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $freeProduct->id,
        'company_id'   => $freeProduct->company_id,
        'product_type' => $freeProduct->type->value,
        'title'        => $freeProduct->title,
        'qty'          => 1,
        'list_price'   => $freeProduct->list_price,
        'sales_price'  => $freeProduct->list_price,
        'status'       => OrderStatusEnum::PENDING->value,
        'created_by'   => $user->id,
        'updated_by'   => $user->id,
    ]);

    $details = OrderService::getOrderDetailsWithTaxKey($order);

    expect($details)->toHaveKeys([0, 1]);
    expect($details[1])->toHaveCount(2); // 商品 + 折扣
    expect($details[0])->toHaveCount(2); // 商品 + 剩餘折扣

    $taxedDiscount = collect($details[1])->firstWhere('product_id', 'POS-1');
    expect($taxedDiscount['sales_price'])->toBe(-100);

    $freeDiscount = collect($details[0])->firstWhere('product_id', 'POS-1');
    expect($freeDiscount['sales_price'])->toBe(-50);
});

it('取得訂單明細時會附加折扣商品', function (): void {
    $user = User::factory()->create();
    $orderNumber = OrderService::generateOrderNumber();

    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 80,
        'total_sales_price'  => 400,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::PENDING->value,
        'status'             => OrderStatusEnum::PENDING->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE_MEMBER->value,
        'invoice_code'       => ['code' => 'DISC'],
        'created_by'         => $user->id,
        'updated_by'         => $user->id,
    ]);

    $products = Product::factory()->count(2)->create();
    foreach ($products as $product) {
        OrderDetail::query()->create([
            'order_id'     => $order->id,
            'order_number' => $order->number,
            'product_id'   => $product->id,
            'company_id'   => $product->company_id,
            'product_type' => $product->type->value,
            'title'        => $product->title,
            'qty'          => 1,
            'list_price'   => $product->list_price,
            'sales_price'  => $product->list_price,
            'status'       => OrderStatusEnum::PENDING->value,
            'created_by'   => $user->id,
            'updated_by'   => $user->id,
        ]);
    }

    $list = OrderService::getOrderDetails($order->load('orderDetails'));

    expect($list)->toHaveCount(3);
    $discountRow = collect($list)->last();
    expect($discountRow['product_id'])->toBe('POS-1');
    expect($discountRow['sales_price'])->toBe(-80);
});

it('可取得金流記錄中的信用卡號', function (): void {
    $orderNumber = OrderService::generateOrderNumber();

    PaymentLog::query()->create([
        'order_number' => $orderNumber,
        'response'     => [
            'DATA' => [
                'txnData' => [
                    'AN' => '1234-5678-9012-3456',
                ],
            ],
        ],
        'status_code'    => '0',
        'status_message' => 'OK',
    ]);

    expect(OrderService::getCreditCardNumber($orderNumber))->toBe('1234-5678-9012-3456');
});

it('無合法金流記錄時信用卡號為空字串', function (): void {
    $orderNumber = OrderService::generateOrderNumber();

    PaymentLog::query()->create([
        'order_number'   => $orderNumber,
        'response'       => ['DATA' => ['txnData' => ['AN' => '9999']]],
        'status_code'    => '30',
        'status_message' => 'FAIL',
    ]);

    expect(OrderService::getCreditCardNumber($orderNumber))->toBe('');
});
