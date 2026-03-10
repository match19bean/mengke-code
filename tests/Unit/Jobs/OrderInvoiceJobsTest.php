<?php

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Enums\ProductTypeEnum;
use App\Jobs\IssueOrderInvoiceForOrderJob;
use App\Jobs\ScheduleIssueOrderInvoiceJob;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderInvoice;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderInvoiceService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

it('排程工作只會派發符合條件的訂單', function () {
    Queue::fake();

    $user = User::factory()->create();
    $eligibleOrder = createOrderForInvoiceJobs($user, now()->subDays(20));
    createOrderForInvoiceJobs($user, now()->subDays(3));
    createOrderForInvoiceJobs($user, now()->subDays(70));
    $orderWithInvoice = createOrderForInvoiceJobs($user, now()->subDays(15));

    OrderInvoice::query()->create([
        'user_id'           => $user->id,
        'order_id'          => $orderWithInvoice->id,
        'order_number'      => $orderWithInvoice->number,
        'total_sales_price' => 100,
        'type'              => InvoiceTypeEnum::DUPLICATE->value,
        'number'            => 'INV' . random_int(100000, 999999),
        'status'            => InvoiceStatusEnum::COMPLETE->value,
        'created_by'        => $user->id,
        'created_at'        => now(),
    ]);

    (new ScheduleIssueOrderInvoiceJob(days: 7, chunkSize: 1))->handle();

    Queue::assertPushed(IssueOrderInvoiceForOrderJob::class, 1);
    Queue::assertPushed(IssueOrderInvoiceForOrderJob::class, function (IssueOrderInvoiceForOrderJob $job) use ($eligibleOrder): bool {
        return $job->orderId === $eligibleOrder->id;
    });
});

it('排程工作找不到訂單時會記錄警告', function () {
    Log::shouldReceive('warning')
        ->once()
        ->with('排程開立發票時找不到訂單', ['order_id' => 4242]);

    $service = \Mockery::mock(OrderInvoiceService::class);
    $service->shouldNotReceive('issueInvoicesForOrder');

    (new IssueOrderInvoiceForOrderJob(4242))->handle($service);
});

it('排程工作遇到沒有商品的訂單會略過開立', function () {
    $user = User::factory()->create();
    $order = createOrderForInvoiceJobs($user, now()->subDays(15));

    Log::shouldReceive('info')
        ->once()
        ->with('排程開立發票時發現訂單沒有可開立商品', [
            'order_id'     => $order->id,
            'order_number' => $order->number,
        ]);

    $service = \Mockery::mock(OrderInvoiceService::class);
    $service->shouldNotReceive('issueInvoicesForOrder');

    (new IssueOrderInvoiceForOrderJob($order->id))->handle($service);
});

it('排程工作在有商品時會呼叫服務開立發票', function () {
    $user = User::factory()->create();
    $order = createOrderForInvoiceJobs($user, now()->subDays(30));
    $product = Product::factory()->create(['tax' => 1]);

    OrderDetail::query()->create([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $product->id,
        'product_type' => ProductTypeEnum::EPUB_FLOATING->value,
        'company_id'   => $product->company_id,
        'title'        => $product->title,
        'qty'          => 1,
        'list_price'   => 100,
        'sales_price'  => 100,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    $service = \Mockery::mock(OrderInvoiceService::class);
    $service->shouldReceive('issueInvoicesForOrder')
        ->once()
        ->withArgs(function (Order $argumentOrder, array $details) use ($order): bool {
            return $argumentOrder->id === $order->id && ! empty($details);
        })
        ->andReturn([
            ['order_number' => $order->number . '-1'],
        ]);

    (new IssueOrderInvoiceForOrderJob($order->id))->handle($service);
});

function createOrderForInvoiceJobs(User $user, CarbonInterface $createdAt, array $overrides = []): Order
{
    return Order::query()->create(array_merge([
        'number'             => Str::upper(Str::random(10)),
        'user_id'            => $user->id,
        'total_discount_amt' => 0,
        'total_sales_price'  => 100,
        'payment_type'       => PaymentTypeEnum::CC->value,
        'payment_status'     => PaymentStatusEnum::COMPLETE->value,
        'status'             => OrderStatusEnum::COMPLETE->value,
        'invoice_type'       => InvoiceTypeEnum::DUPLICATE->value,
        'created_by'         => $user->id,
        'created_at'         => $createdAt,
    ], $overrides));
}
