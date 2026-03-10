<?php

use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Models\Order;
use App\Models\User;
use App\Services\Invoices\ECPayInvoiceService;
use Ecpay\Sdk\Factories\Factory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

afterEach(function () {
    \Mockery::close();
});

test('缺少商品資料時會改用訂單明細標題當作發票品名', function () {
    Log::shouldReceive('channel')->andReturnSelf()->byDefault();
    Log::shouldReceive('alert')->andReturnNull()->byDefault();
    Log::shouldReceive('warning')->andReturnNull()->byDefault();
    Log::shouldReceive('info')->andReturnNull()->byDefault();
    Log::shouldReceive('error')->andReturnNull()->byDefault();

    $user = User::factory()->create();
    $order = Order::query()->create([
        'number'             => Str::upper(Str::random(10)),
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

    $order->setRelation('user', $user);

    $service = new ECPayInvoiceService();

    $postService = new class ([
        ['TransCode' => 0, 'TransMsg' => 'not found'],
        ['TransCode' => 0, 'TransMsg' => 'issue failed'],
    ]) {
        /** @var list<array{input: array<string, mixed>, url: string}> */
        public array $requests = [];

        /** @var list<array<string, mixed>> */
        private array $responses;

        public function __construct(array $responses)
        {
            $this->responses = $responses;
        }

        /**
         * @param array<string, mixed> $input
         * @return array<string, mixed>
         */
        public function post(array $input, string $url): array
        {
            $this->requests[] = compact('input', 'url');

            return array_shift($this->responses) ?? [];
        }
    };

    $factory = \Mockery::mock(Factory::class);
    $factory->shouldReceive('create')
        ->twice()
        ->with('PostWithAesJsonResponseService')
        ->andReturn($postService);

    $reflection = new \ReflectionClass($service);
    $factoryProperty = $reflection->getProperty('factory');
    $factoryProperty->setAccessible(true);
    $factoryProperty->setValue($service, $factory);

    $orderDetail = [
        'qty'         => 1,
        'list_price'  => 100,
        'sales_price' => 100,
        'title'       => '訂單明細標題',
        'product'     => [],
    ];

    $service->issue($order->number . '-1', 1, $order, [$orderDetail]);

    expect($postService->requests)->toHaveCount(2);
    $payload = $postService->requests[1]['input']['Data']['Items'][0];

    expect($payload['ItemName'])->toBe('訂單明細標題');
});
