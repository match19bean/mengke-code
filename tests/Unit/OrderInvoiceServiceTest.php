<?php

use App\Enums\Coupon\CouponAllTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Enums\ProductTypeEnum;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderInvoice;
use App\Models\Product;
use App\Models\User;
use App\Services\Invoices\ECPayInvoiceService;
use App\Services\Orders\OrderInvoiceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->fakeInvoiceService = new class () extends ECPayInvoiceService {
        public array $issued = [];
        public array $queried = [];
        public array $invalidated = [];
        public array $notified = [];
        public array $printed = [];
        public array $loveCodeChecks = [];
        public array $barcodeChecks = [];

        public function __construct()
        {
            // Skip parent initialization.
        }

        public function issue(string $orderNoWithTax, int $taxType, Model $order, array $details): array
        {
            $this->issued[] = compact('orderNoWithTax', 'taxType', 'details');

            return [
                'order_number' => $orderNoWithTax,
                'tax_type'     => $taxType,
            ];
        }

        public function getIssue(string $orderNumber): array
        {
            $this->queried[] = $orderNumber;

            return ['order_number' => $orderNumber];
        }

        public function getCompanyNameByTaxID(string $unifiedBusinessNo): ?string
        {
            return 'Company ' . $unifiedBusinessNo;
        }

        public function invalidInvoice(OrderInvoice $orderInvoice): array
        {
            $this->invalidated[] = $orderInvoice->order_number;

            return ['invalidated' => $orderInvoice->order_number];
        }

        public function isLoveCodeValid(string $loveCode): bool
        {
            $this->loveCodeChecks[] = $loveCode;

            return $loveCode === 'GOOD_CODE';
        }

        public function isBarcodeValid(string $barcode): bool
        {
            $this->barcodeChecks[] = $barcode;

            return $barcode === 'VALID_BARCODE';
        }

        public function invoiceNotify(OrderInvoice $orderInvoice): array
        {
            $this->notified[] = $orderInvoice->order_number;

            return ['notified' => $orderInvoice->order_number];
        }

        public function print(OrderInvoice|Model $orderInvoice): array
        {
            $orderNumber = $orderInvoice->order_number ?? null;
            $this->printed[] = $orderNumber;

            return ['printed' => $orderNumber];
        }
    };

    app()->instance('invoice_ecpay', $this->fakeInvoiceService);
});

test('訂單不存在時會回傳空陣列並記錄警告', function () {
    Log::shouldReceive('warning')
        ->once()
        ->with('嘗試開立發票時找不到訂單', ['order_id' => 999999]);

    $result = OrderInvoiceService::issueInvoicesByOrderId(999999);

    expect($result)->toBeArray()->toBeEmpty();
});

test('會依稅別逐一開立發票', function () {
    $user = User::factory()->create();
    $orderNumber = Str::upper(Str::random(10));

    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 350,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::COMPLETE->value,
        'status'             => OrderStatusEnum::COMPLETE->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE->value,
        'created_by'         => $user->id,
        'created_at'         => now(),
    ]);

    $taxableProduct = Product::factory()->create(['tax' => 1]);
    $dutyFreeProduct = Product::factory()->create(['tax' => 0]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $taxableProduct->id,
        'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
        'company_id'   => $taxableProduct->company_id,
        'title'        => $taxableProduct->title,
        'qty'          => 1,
        'list_price'   => 200,
        'sales_price'  => 200,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $dutyFreeProduct->id,
        'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
        'company_id'   => $dutyFreeProduct->company_id,
        'title'        => $dutyFreeProduct->title,
        'qty'          => 3,
        'list_price'   => 50,
        'sales_price'  => 50,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    $responses = OrderInvoiceService::issueInvoicesByOrderId($order->id);

    $issuedOrderNumbers = collect($this->fakeInvoiceService->issued)
        ->pluck('orderNoWithTax')
        ->sort()
        ->values()
        ->all();

    expect($responses)->toHaveCount(2)
        ->and($this->fakeInvoiceService->issued)->toHaveCount(2)
        ->and($issuedOrderNumbers)->toBe([$orderNumber . '-0', $orderNumber . '-1']);
});

test('使用促銷券且含應稅與免稅商品時開立發票會保留明細標題', function () {
    $user = User::factory()->create();
    $coupon = Coupon::factory()
        ->promotion()
        ->state([
            'type'           => CouponAllTypeEnum::PROMOTION,
            'amount'         => 50,
            'trigger_amount' => 0,
            'start_date'     => now()->subDay(),
            'end_date'       => now()->addDay(),
        ])
        ->create();
    $orderNumber = Str::upper(Str::random(10));

    $order = Order::query()->create([
        'number'              => $orderNumber,
        'user_id'             => $user->id,
        'total_discount_amt'  => 50,
        'total_sales_price'   => 300,
        'payment_type'        => PaymentTypeEnum::CC->value,
        'payment_status'      => PaymentStatusEnum::COMPLETE->value,
        'status'              => OrderStatusEnum::COMPLETE->value,
        'invoice_type'        => InvoiceTypeEnum::DUPLICATE->value,
        'promotion_coupon_id' => $coupon->id,
        'created_by'          => $user->id,
        'created_at'          => now(),
    ]);

    $taxableProduct = Product::factory()->create([
        'tax'        => 1,
        'list_price' => 200,
        'title'      => '應稅商品',
    ]);
    $dutyFreeProduct = Product::factory()->create([
        'tax'        => 0,
        'list_price' => 150,
        'title'      => '免稅商品',
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $taxableProduct->id,
        'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
        'company_id'   => $taxableProduct->company_id,
        'title'        => $taxableProduct->title,
        'qty'          => 1,
        'list_price'   => 200,
        'sales_price'  => 200,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $dutyFreeProduct->id,
        'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
        'company_id'   => $dutyFreeProduct->company_id,
        'title'        => $dutyFreeProduct->title,
        'qty'          => 1,
        'list_price'   => 150,
        'sales_price'  => 150,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    OrderInvoiceService::issueInvoicesByOrderId($order->id);

    $issuedByTaxType = collect($this->fakeInvoiceService->issued)->keyBy('taxType');
    $allDetails = collect($this->fakeInvoiceService->issued)
        ->flatMap(fn (array $issued) => $issued['details']);
    $taxableDetails = collect(optional($issuedByTaxType->get(1))['details'] ?? []);
    $discountLine = $taxableDetails->firstWhere('sales_price', -50);

    expect($this->fakeInvoiceService->issued)->toHaveCount(2)
        ->and($allDetails->filter(fn (array $detail) => empty($detail['title'] ?? null)))->toBeEmpty()
        ->and($discountLine)->not->toBeNull()
        ->and($discountLine['title'])->toBe('折扣金額');
});

test('orderNoWithTax 格式錯誤會記錄警告並中止', function () {
    Log::shouldReceive('warning')
        ->once()
        ->with('發票號碼格式不正確', ['order_no_with_tax' => 'INVALID']);

    expect(OrderInvoiceService::issueInvoicesByOrderNoWithTax('INVALID'))->toBe([]);
});

test('orderNoWithTax 合法時會成功呼叫 invoice 服務', function () {
    $user = User::factory()->create();
    $orderNumber = Str::upper(Str::random(10));

    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 200,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::COMPLETE->value,
        'status'             => OrderStatusEnum::COMPLETE->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE->value,
        'created_by'         => $user->id,
        'created_at'         => now(),
    ]);

    $product = Product::factory()->create(['tax' => 1]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $product->id,
        'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
        'company_id'   => $product->company_id,
        'title'        => $product->title,
        'qty'          => 1,
        'list_price'   => 200,
        'sales_price'  => 200,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    $result = OrderInvoiceService::issueInvoicesByOrderNoWithTax($orderNumber . '-1');

    expect($result)->toMatchArray([
        'order_number' => $orderNumber . '-1',
        'tax_type'     => 1,
    ]);

    expect($this->fakeInvoiceService->issued)->toHaveCount(1);
});

test('對應方法會轉送至電子發票服務', function () {
    $user = User::factory()->create();
    $orderNumber = Str::upper(Str::random(10));

    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 100,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::COMPLETE->value,
        'status'             => OrderStatusEnum::COMPLETE->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE->value,
        'created_by'         => $user->id,
        'created_at'         => now(),
    ]);

    $orderInvoice = OrderInvoice::query()->create([
        'user_id'           => $user->id,
        'order_id'          => $order->id,
        'order_number'      => $order->number,
        'total_sales_price' => 100,
        'type'              => InvoiceTypeEnum::DUPLICATE->value,
        'number'            => 'INV' . random_int(100000, 999999),
        'status'            => InvoiceStatusEnum::PENDING->value,
        'created_by'        => $user->id,
        'created_at'        => now(),
    ]);

    expect(OrderInvoiceService::queryInvoice($orderNumber))->toBe(['order_number' => $orderNumber]);
    expect(OrderInvoiceService::getCompanyNameByTaxID('12345678'))->toBe('Company 12345678');
    expect(OrderInvoiceService::invalidInvoice($orderInvoice))->toBe(['invalidated' => $orderNumber]);
    expect((new OrderInvoiceService())->isLoveCodeValid('GOOD_CODE'))->toBeTrue();
    expect((new OrderInvoiceService())->isBarcodeValid('VALID_BARCODE'))->toBeTrue();
    expect(OrderInvoiceService::invoiceNotify($orderInvoice))->toBe(['notified' => $orderNumber]);
    expect(OrderInvoiceService::printInvoice($orderInvoice))->toBe(['printed' => $orderNumber]);

    expect($this->fakeInvoiceService->queried)->toContain($orderNumber);
    expect($this->fakeInvoiceService->invalidated)->toContain($orderNumber);
    expect($this->fakeInvoiceService->notified)->toContain($orderNumber);
    expect($this->fakeInvoiceService->printed)->toContain($orderNumber);
    expect($this->fakeInvoiceService->loveCodeChecks)->toContain('GOOD_CODE');
    expect($this->fakeInvoiceService->barcodeChecks)->toContain('VALID_BARCODE');
});

test('訂單稅別明細為空時會略過開立流程', function () {
    $user = User::factory()->create();
    $orderNumber = Str::upper(Str::random(10));

    $order = Order::query()->create([
        'number'             => $orderNumber,
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 0,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::COMPLETE->value,
        'status'             => OrderStatusEnum::COMPLETE->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE->value,
        'created_by'         => $user->id,
        'created_at'         => now(),
    ]);

    Log::shouldReceive('info')->once()->with('傳入的訂單稅別明細為空', [
        'order_id'     => $order->id,
        'order_number' => $order->number,
    ]);

    expect(OrderInvoiceService::issueInvoicesWithOrderAndOrderDetailsWithTax($order, []))
        ->toBeArray()
        ->toBeEmpty();
});
