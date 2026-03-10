<?php

use App\Enums\CompanyTypeEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Models\Company;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductUser;
use App\Models\SalesChartAggregate;
use App\Models\User;
use CptwAndYunwu\EpubReader\Models\ReadingDailyMetric as EbookReadingDailyMetric;
use Illuminate\Support\Carbon;

use function Pest\Laravel\artisan;

it('aggregates sales chart metrics into period rows and upserts safely', function (): void {
    Carbon::setTestNow('2025-01-20 12:00:00');

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'aggregate-sales-' . fake()->unique()->lexify('??????'),
    ]);

    $user = User::factory()->company($company->id)->create();
    $product = Product::factory()->company($company->id)->create();

    $order = Order::query()->forceCreate([
        'number'                 => 'ORDER-AGG-001',
        'user_id'                => $user->id,
        'total_discount_amt'     => 0,
        'total_sales_price'      => 0,
        'payment_type'           => 1,
        'payment_status'         => 1,
        'payment_status_message' => null,
        'invoice_type'           => InvoiceTypeEnum::DUPLICATE->value,
        'status'                 => OrderStatusEnum::COMPLETE->value,
        'created_by'             => $user->id,
        'created_at'             => Carbon::parse('2025-01-05 12:00:00'),
        'updated_at'             => Carbon::parse('2025-01-05 12:00:00'),
    ]);

    OrderDetail::query()->forceCreate([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $product->id,
        'product_type' => $product->type->value,
        'company_id'   => $company->id,
        'title'        => $product->title,
        'qty'          => 5,
        'list_price'   => 100,
        'sales_price'  => 100,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'event_id'     => null,
        'event_title'  => ['檔期活動'],
        'created_by'   => $user->id,
        'updated_by'   => null,
        'created_at'   => Carbon::parse('2025-01-05 12:00:00'),
        'updated_at'   => Carbon::parse('2025-01-05 12:00:00'),
    ]);

    ProductUser::query()->forceCreate([
        'product_id'   => $product->id,
        'product_type' => $product->type->value,
        'user_id'      => $user->id,
        'order_number' => 'ORDER-AGG-PU-001',
        'pages_read'   => 0,
        'bookmarks'    => null,
        'highlights'   => null,
        'created_by'   => $user->id,
        'created_at'   => now(),
        'settings'     => json_encode([
            'readingTimeSeconds'   => 3600,
            'readPercentage'       => 1,
            'readingTimeUpdatedAt' => '2025-01-05T08:00:00+00:00',
        ]),
    ]);

    EbookReadingDailyMetric::query()->create([
        'ebookable_type'  => Product::class,
        'ebookable_id'    => (string) $product->id,
        'date'            => '2025-01-05',
        'reading_seconds' => 3600,
    ]);

    artisan('app:aggregate-sales-chart-metrics', [
        '--company' => (string) $company->id,
        '--date'    => '2025-01-20',
    ])->assertSuccessful();

    artisan('app:aggregate-sales-chart-metrics', [
        '--company' => (string) $company->id,
        '--date'    => '2025-01-20',
    ])->assertSuccessful();

    $rows = SalesChartAggregate::query()
        ->where('company_id', $company->id)
        ->whereDate('summary_date', '2025-01-20')
        ->orderBy('period_key')
        ->get();

    expect($rows)->toHaveCount(3);

    $thisMonth = $rows->firstWhere('period_key', 'thisMonth');
    expect($thisMonth)->not->toBeNull();
    expect($thisMonth->overview_data['revenue']['total'])->toBe(500)
        ->and($thisMonth->analysis_data['marketingEvent']['total'])->toBe(500)
        ->and($thisMonth->behavior_data['readingTime']['detail'])->toBe([1, 0, 0, 0])
        ->and($thisMonth->metadata)->toHaveKey('missing_data');

    Carbon::setTestNow();
});
