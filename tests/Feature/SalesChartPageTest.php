<?php

use App\Enums\CompanyTypeEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\RolesEnum;
use App\Filament\Pages\SalesChart;
use App\Models\Company;
use App\Models\Ga4DailyMetric;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductUser;
use App\Models\SalesChartDataGapEvent;
use App\Models\User;
use CptwAndYunwu\EpubReader\Models\ReadingDailyMetric as EbookReadingDailyMetric;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    foreach (RolesEnum::cases() as $role) {
        Role::query()->firstOrCreate(
            ['name' => $role->value, 'guard_name' => 'web'],
            []
        );
    }
});

function decodeSalesChartDataAttribute(string $html, string $attribute): array
{
    preg_match('/' . preg_quote($attribute, '/') . '="([^"]*)"/', $html, $matches);

    expect($matches)->not->toBeEmpty();

    $decoded = json_decode(html_entity_decode($matches[1]), true);

    expect($decoded)->toBeArray();

    return $decoded;
}

it('允許超級管理者載入銷售分析頁面', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()->create();
    $user->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $this->actingAs($user);

    livewire(SalesChart::class)
        ->assertOk()
        ->assertSee('sales-chart-homepage');
});

it('平台人員可使用公司篩選器', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'platform',
    ]);

    $user = User::factory()->company($company->id)->create();
    $user->syncRoles(RolesEnum::ADMIN->value);

    $gaCompany = Company::factory()->create([
        'type'           => CompanyTypeEnum::EC,
        'slug'           => 'ga-company',
        'ga_property_id' => 'GA-TEST-123',
        'name'           => 'GA Company',
    ]);

    $noGaCompany = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'no-ga-company',
        'name' => 'No GA Company',
    ]);

    $this->actingAs($user);

    livewire(SalesChart::class)
        ->assertOk()
        ->assertSee('data-company-options', false)
        ->assertSee($gaCompany->name, false)
        ->assertDontSee($noGaCompany->name, false);
});

it('在啟用真實資料時輸出總閱讀時數', function (): void {
    config(['sales-chart.use_real_data' => true]);

    Carbon::setTestNow('2025-01-15 12:00:00');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()->create();
    $user->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'demo-' . Str::random(8),
    ]);

    $user->forceFill(['company_id' => $company->id])->save();

    $product = Product::factory()->company($company->id)->create();

    $order = Order::query()->forceCreate([
        'number'                 => 'ORDER0001',
        'user_id'                => $user->id,
        'total_discount_amt'     => 0,
        'total_sales_price'      => 0,
        'payment_type'           => 1,
        'payment_status'         => 1,
        'payment_status_message' => null,
        'invoice_type'           => InvoiceTypeEnum::DUPLICATE->value,
        'status'                 => OrderStatusEnum::COMPLETE->value,
        'created_by'             => $user->id,
        'created_at'             => now(),
        'updated_at'             => now(),
    ]);

    OrderDetail::query()->forceCreate([
        'order_id'     => $order->id,
        'order_number' => $order->number,
        'product_id'   => $product->id,
        'product_type' => $product->type->value,
        'company_id'   => $company->id,
        'title'        => $product->title,
        'qty'          => 3,
        'list_price'   => 200,
        'sales_price'  => 150,
        'status'       => OrderStatusEnum::COMPLETE->value,
        'event_id'     => null,
        'event_title'  => null,
        'created_by'   => $user->id,
        'updated_by'   => null,
        'created_at'   => now(),
        'updated_at'   => now(),
    ]);

    ProductUser::query()->forceCreate([
        'product_id'   => $product->id,
        'product_type' => $product->type->value,
        'user_id'      => $user->id,
        'order_number' => 'ORDER00001',
        'pages_read'   => 0,
        'bookmarks'    => null,
        'highlights'   => null,
        'created_by'   => $user->id,
        'created_at'   => now(),
        'settings'     => json_encode([
            'readingTimeSeconds'   => 7200,
            'readPercentage'       => 0.5,
            'readingTimeUpdatedAt' => '2025-01-10T08:00:00+00:00',
        ]),
    ]);

    ProductUser::query()->forceCreate([
        'product_id'   => $product->id,
        'product_type' => $product->type->value,
        'user_id'      => $user->id,
        'order_number' => 'ORDER00002',
        'pages_read'   => 0,
        'bookmarks'    => null,
        'highlights'   => null,
        'created_by'   => $user->id,
        'created_at'   => now(),
        'settings'     => json_encode([
            'readingTimeSeconds'   => 1800,
            'readPercentage'       => 1,
            'readingTimeUpdatedAt' => '2025-01-12T08:00:00+00:00',
        ]),
    ]);

    $ga4Rows = [
        ['date' => '2025-01-03', 'dimension' => '', 'dimension_value' => '', 'value' => 100],
        ['date' => '2025-01-10', 'dimension' => '', 'dimension_value' => '', 'value' => 200],
        ['date' => '2025-01-15', 'dimension' => '', 'dimension_value' => '', 'value' => 50],
        ['date' => '2025-01-03', 'dimension' => 'gender', 'dimension_value' => 'male', 'value' => 60],
        ['date' => '2025-01-03', 'dimension' => 'gender', 'dimension_value' => 'female', 'value' => 40],
        ['date' => '2025-01-10', 'dimension' => 'gender', 'dimension_value' => 'male', 'value' => 120],
        ['date' => '2025-01-10', 'dimension' => 'gender', 'dimension_value' => 'female', 'value' => 80],
        ['date' => '2025-01-15', 'dimension' => 'gender', 'dimension_value' => 'male', 'value' => 30],
        ['date' => '2025-01-15', 'dimension' => 'gender', 'dimension_value' => 'female', 'value' => 20],
        ['date' => '2025-01-03', 'dimension' => 'age', 'dimension_value' => '18-24', 'value' => 50],
        ['date' => '2025-01-03', 'dimension' => 'age', 'dimension_value' => '25-34', 'value' => 50],
        ['date' => '2025-01-10', 'dimension' => 'age', 'dimension_value' => '35-44', 'value' => 20],
        ['date' => '2025-01-15', 'dimension' => 'age', 'dimension_value' => '65+', 'value' => 10],
        ['date' => '2025-01-03', 'dimension' => 'age_gender', 'dimension_value' => 'male|18-24', 'value' => 30],
        ['date' => '2025-01-03', 'dimension' => 'age_gender', 'dimension_value' => 'female|18-24', 'value' => 20],
        ['date' => '2025-01-10', 'dimension' => 'age_gender', 'dimension_value' => 'male|25-34', 'value' => 15],
        ['date' => '2025-01-10', 'dimension' => 'age_gender', 'dimension_value' => 'female|25-34', 'value' => 25],
        ['date' => '2025-01-15', 'dimension' => 'age_gender', 'dimension_value' => 'male|65+', 'value' => 8],
        ['date' => '2025-01-15', 'dimension' => 'age_gender', 'dimension_value' => 'female|65+', 'value' => 12],
        ['date' => '2025-01-03', 'dimension' => 'device', 'dimension_value' => 'desktop', 'value' => 70],
        ['date' => '2025-01-03', 'dimension' => 'device', 'dimension_value' => 'mobile', 'value' => 30],
        ['date' => '2025-01-10', 'dimension' => 'device', 'dimension_value' => 'desktop', 'value' => 120],
        ['date' => '2025-01-10', 'dimension' => 'device', 'dimension_value' => 'mobile', 'value' => 60],
        ['date' => '2025-01-10', 'dimension' => 'device', 'dimension_value' => 'tablet', 'value' => 20],
        ['date' => '2025-01-15', 'dimension' => 'device', 'dimension_value' => 'tablet', 'value' => 10],
        ['date' => '2025-01-10', 'dimension' => 'device', 'dimension_value' => 'other', 'value' => 999],
        ['date' => '2025-01-10', 'dimension' => 'age', 'dimension_value' => 'unknown', 'value' => 999],
        ['date' => '2025-01-10', 'dimension' => 'gender', 'dimension_value' => 'unknown', 'value' => 999],
        ['date' => '2025-01-03', 'dimension' => 'country', 'dimension_value' => 'Taiwan', 'value' => 100],
        ['date' => '2025-01-03', 'dimension' => 'country', 'dimension_value' => 'Japan', 'value' => 40],
        ['date' => '2025-01-03', 'dimension' => 'country', 'dimension_value' => 'United States', 'value' => 30],
        ['date' => '2025-01-03', 'dimension' => 'country', 'dimension_value' => 'Hong Kong', 'value' => 20],
        ['date' => '2025-01-03', 'dimension' => 'country', 'dimension_value' => 'Singapore', 'value' => 10],
        ['date' => '2025-01-03', 'dimension' => 'country', 'dimension_value' => 'Korea', 'value' => 5],
    ];

    foreach ($ga4Rows as $row) {
        Ga4DailyMetric::query()->create([
            'company_id'      => $company->id,
            'date'            => $row['date'],
            'metric'          => 'activeUsers',
            'dimension'       => $row['dimension'],
            'dimension_value' => $row['dimension_value'],
            'value'           => $row['value'],
        ]);
    }

    $this->actingAs($user);

    $component = livewire(SalesChart::class)
        ->assertOk()
        ->assertSee('data-use-real-data="1"', false)
        ->assertSee('data-total-reading-hours="2.5"', false)
        ->assertSee('data-overview-totals', false)
        ->assertSee('&quot;totalRevenue&quot;:450', false)
        ->assertSee('&quot;totalSalesVolume&quot;:3', false)
        ->assertSee('&quot;averageCompletionRate&quot;:75', false)
        ->assertSee($product->title, false);

    $html = $component->html();
    preg_match('/data-reader-insight="([^"]*)"/', $html, $matches);

    expect($matches)->not->toBeEmpty();

    $readerInsight = json_decode(html_entity_decode($matches[1]), true);
    expect($readerInsight['gender']['thisMonth']['detail'])->toBe([210, 140])
        ->and($readerInsight['age']['thisMonth']['detail'])->toBe([50, 50, 20, 0, 0, 10])
        ->and($readerInsight['ageGender']['thisMonth']['male'])->toBe([30, 15, 0, 0, 0, 8])
        ->and($readerInsight['ageGender']['thisMonth']['female'])->toBe([20, 25, 0, 0, 0, 12])
        ->and($readerInsight['device']['thisMonth']['detail'])->toBe([190, 90, 30])
        ->and($readerInsight['country']['thisMonth']['labels'])->toBe([
            'Taiwan',
            'Japan',
            'United States',
            'Hong Kong',
            'Singapore',
            '其他',
        ])
        ->and($readerInsight['country']['thisMonth']['detail'])->toBe([100, 40, 30, 20, 10, 5])
        ->and($readerInsight['visitor']['thisMonth']['detail'])->toBe([100, 200, 50, 0]);

    preg_match('/data-book-profile="([^"]*)"/', $html, $profileMatches);
    expect($profileMatches)->not->toBeEmpty();

    $bookProfile = json_decode(html_entity_decode($profileMatches[1]), true);
    expect($bookProfile['specification']['name'])->toBe($product->title)
        ->and($bookProfile['salesVolume']['thisMonth']['total'])->toBe(3)
        ->and($bookProfile['readingProgress']['thisMonth']['detail'])->toBe([0, 0, 1, 0, 1]);

    Carbon::setTestNow();
});

it('use_real_data=true 時輸出 overview/analysis/behavior 真實資料且不回退 mock', function (): void {
    config(['sales-chart.use_real_data' => true]);
    Carbon::setTestNow('2025-01-20 12:00:00');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()->create();
    $user->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'real-data-' . Str::random(8),
    ]);

    $user->forceFill(['company_id' => $company->id])->save();

    $bookA = Product::factory()->company($company->id)->create([
        'title' => '資料工程實戰',
        'eisbn' => '9789570531111',
    ]);
    $bookB = Product::factory()->company($company->id)->create([
        'title' => '商業分析筆記',
        'eisbn' => '9789570532222',
    ]);

    $createOrderDetail = function (
        Product $product,
        int $qty,
        int $salesPrice,
        string $createdAt,
        array|null $eventTitle = null
    ) use ($user, $company): void {
        $timestamp = Carbon::parse($createdAt);
        $orderNumber = 'ORDER-' . Str::upper(Str::random(8));

        $order = Order::query()->forceCreate([
            'number'                 => $orderNumber,
            'user_id'                => $user->id,
            'total_discount_amt'     => 0,
            'total_sales_price'      => 0,
            'payment_type'           => 1,
            'payment_status'         => 1,
            'payment_status_message' => null,
            'invoice_type'           => InvoiceTypeEnum::DUPLICATE->value,
            'status'                 => OrderStatusEnum::COMPLETE->value,
            'created_by'             => $user->id,
            'created_at'             => $timestamp,
            'updated_at'             => $timestamp,
        ]);

        OrderDetail::query()->forceCreate([
            'order_id'     => $order->id,
            'order_number' => $order->number,
            'product_id'   => $product->id,
            'product_type' => $product->type->value,
            'company_id'   => $company->id,
            'title'        => $product->title,
            'qty'          => $qty,
            'list_price'   => $salesPrice,
            'sales_price'  => $salesPrice,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'event_id'     => null,
            'event_title'  => $eventTitle,
            'created_by'   => $user->id,
            'updated_by'   => null,
            'created_at'   => $timestamp,
            'updated_at'   => $timestamp,
        ]);
    };

    $createOrderDetail($bookA, 5, 100, '2025-01-03 09:00:00', ['新春活動']);
    $createOrderDetail($bookA, 2, 100, '2025-01-12 09:00:00');
    $createOrderDetail($bookB, 3, 100, '2024-12-10 09:00:00');
    $createOrderDetail($bookB, 1, 100, '2024-11-12 09:00:00');

    ProductUser::query()->forceCreate([
        'product_id'   => $bookA->id,
        'product_type' => $bookA->type->value,
        'user_id'      => $user->id,
        'order_number' => 'PU-ORDER-1',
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

    ProductUser::query()->forceCreate([
        'product_id'   => $bookB->id,
        'product_type' => $bookB->type->value,
        'user_id'      => $user->id,
        'order_number' => 'PU-ORDER-2',
        'pages_read'   => 0,
        'bookmarks'    => null,
        'highlights'   => null,
        'created_by'   => $user->id,
        'created_at'   => now(),
        'settings'     => json_encode([
            'readingTimeSeconds'   => 1800,
            'readPercentage'       => 0.25,
            'readingTimeUpdatedAt' => '2024-12-20T08:00:00+00:00',
        ]),
    ]);

    EbookReadingDailyMetric::query()->create([
        'ebookable_type'  => Product::class,
        'ebookable_id'    => (string) $bookA->id,
        'date'            => '2025-01-03',
        'reading_seconds' => 3600,
    ]);
    EbookReadingDailyMetric::query()->create([
        'ebookable_type'  => Product::class,
        'ebookable_id'    => (string) $bookB->id,
        'date'            => '2024-12-10',
        'reading_seconds' => 7200,
    ]);
    EbookReadingDailyMetric::query()->create([
        'ebookable_type'  => Product::class,
        'ebookable_id'    => (string) $bookB->id,
        'date'            => '2024-11-15',
        'reading_seconds' => 1800,
    ]);

    $this->artisan('app:aggregate-sales-chart-metrics', [
        '--company' => (string) $company->id,
        '--date'    => '2025-01-20',
    ])->assertSuccessful();

    $this->actingAs($user);

    $component = livewire(SalesChart::class)
        ->assertOk()
        ->assertSee('data-overview-data', false)
        ->assertSee('data-analysis-data', false)
        ->assertSee('data-behavior-data', false);

    $html = $component->html();
    $overviewData = decodeSalesChartDataAttribute($html, 'data-overview-data');
    $analysisData = decodeSalesChartDataAttribute($html, 'data-analysis-data');
    $behaviorData = decodeSalesChartDataAttribute($html, 'data-behavior-data');

    expect($overviewData['revenue']['lastThreeMonths']['detail'])->toBe([100, 300, 700])
        ->and($overviewData['salesVolume']['lastThreeMonths']['detail'])->toBe([1, 3, 7])
        ->and($overviewData['revenue']['thisMonth']['detail'])->toBe([500, 200, 0, 0])
        ->and($overviewData['readingTime']['lastThreeMonths']['detail'])->toBe([0.5, 2, 1])
        ->and($overviewData['bookSalesRank']['thisMonth'][0]['name'])->toBe('資料工程實戰');

    expect($analysisData['marketingEvent']['thisMonth']['detail'])->toBe([500, 0, 0, 0])
        ->and($analysisData['bookSet']['lastThreeMonths']['detail'])->toHaveCount(2)
        ->and($analysisData['bookSalesRank']['lastThreeMonths'][0]['name'])->toBe('資料工程實戰');

    expect($behaviorData['readingTime']['thisMonth']['detail'])->toBe([1, 0, 0, 0])
        ->and($behaviorData['readingProgress']['lastThreeMonths']['detail'])->toBe([0, 1, 0, 0, 1])
        ->and($behaviorData['bookFinishedRank']['thisMonth'][0]['name'])->toBe('資料工程實戰');

    expect($html)->not->toContain('3189642');

    Carbon::setTestNow();
});

it('use_real_data=true 且無資料時回傳空桶與 0，不回退 mock', function (): void {
    config(['sales-chart.use_real_data' => true]);
    Carbon::setTestNow('2025-01-20 12:00:00');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()->create();
    $user->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'empty-real-data-' . Str::random(8),
    ]);

    $user->forceFill(['company_id' => $company->id])->save();

    $this->artisan('app:aggregate-sales-chart-metrics', [
        '--company' => (string) $company->id,
        '--date'    => '2025-01-20',
    ])->assertSuccessful();

    $this->actingAs($user);

    $component = livewire(SalesChart::class)
        ->assertOk()
        ->assertSee('data-overview-data', false)
        ->assertSee('data-analysis-data', false)
        ->assertSee('data-behavior-data', false);

    $html = $component->html();
    $overviewData = decodeSalesChartDataAttribute($html, 'data-overview-data');
    $analysisData = decodeSalesChartDataAttribute($html, 'data-analysis-data');
    $behaviorData = decodeSalesChartDataAttribute($html, 'data-behavior-data');

    expect($overviewData['revenue']['thisMonth']['detail'])->toBe([0, 0, 0, 0])
        ->and($overviewData['salesVolume']['lastThreeMonths']['detail'])->toBe([0, 0, 0])
        ->and($overviewData['bookSalesRank']['lastTwelveMonths'])->toBe([]);

    expect($analysisData['marketingEvent']['lastThreeMonths']['detail'])->toBe([0, 0, 0])
        ->and($analysisData['bookCategory']['thisMonth']['detail'])->toBe([])
        ->and($analysisData['bookSet']['thisMonth']['detail'])->toBe([0, 0]);

    expect($behaviorData['satisfaction']['thisMonth']['detail'])->toBe([0, 0, 0, 0, 0])
        ->and($behaviorData['readingTime']['lastTwelveMonths']['detail'])->toBe(array_fill(0, 12, 0))
        ->and($behaviorData['bookFinishedRank']['thisMonth'])->toBe([]);

    expect($html)->not->toContain('3189642');

    Carbon::setTestNow();
});

it('use_real_data=true 且缺資料時會記錄資料缺失事件', function (): void {
    config([
        'sales-chart.use_real_data'         => true,
        'sales-chart.summary_cache.enabled' => true,
        'sales-chart.track_data_gaps'       => true,
    ]);
    Carbon::setTestNow('2025-01-20 12:00:00');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()->create();
    $user->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'gap-event-' . Str::random(8),
    ]);

    $user->forceFill(['company_id' => $company->id])->save();
    $this->actingAs($user);

    livewire(SalesChart::class)->assertOk();

    expect(
        SalesChartDataGapEvent::query()
            ->where('company_id', $company->id)
            ->where('source', 'ga4')
            ->where('period_key', 'all')
            ->whereDate('summary_date', '2025-01-20')
            ->exists()
    )->toBeTrue();

    expect(
        SalesChartDataGapEvent::query()
            ->where('company_id', $company->id)
            ->where('source', 'rating')
            ->where('period_key', 'all')
            ->whereDate('summary_date', '2025-01-20')
            ->exists()
    )->toBeTrue();

    expect(
        SalesChartDataGapEvent::query()
            ->where('company_id', $company->id)
            ->where('source', 'reading_metrics')
            ->where('period_key', 'all')
            ->whereDate('summary_date', '2025-01-20')
            ->exists()
    )->toBeTrue();

    expect(
        SalesChartDataGapEvent::query()
            ->where('company_id', $company->id)
            ->where('source', 'aggregate')
            ->where('period_key', 'thisMonth')
            ->whereDate('summary_date', '2025-01-20')
            ->exists()
    )->toBeTrue();

    Carbon::setTestNow();
});

it('僅超級管理者可註冊銷售分析導覽', function (): void {
    $superAdmin = User::factory()->create();
    $superAdmin->syncRoles(RolesEnum::SUPER_ADMIN->value);
    $this->actingAs($superAdmin);

    expect(SalesChart::shouldRegisterNavigation())->toBeTrue();

    auth()->logout();

    $otherCompany = Company::factory()->create([
        'slug' => 'other',
        'type' => CompanyTypeEnum::EC,
    ]);
    $admin = User::factory()->company($otherCompany->id)->create();
    $admin->syncRoles(RolesEnum::ADMIN->value);
    $this->actingAs($admin);

    expect(SalesChart::shouldRegisterNavigation())->toBeFalse();
});

it('可用書名或 EISBN 搜尋書籍', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $company = Company::factory()->create([
        'type' => CompanyTypeEnum::EC,
        'slug' => 'demo-' . Str::random(8),
    ]);

    $user = User::factory()->company($company->id)->create();
    $user->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $product = Product::factory()->company($company->id)->create([
        'title' => '成語之鑰：從典故到應用的完整指南１０',
        'eisbn' => '9789570537185',
    ]);

    $this->actingAs($user);

    livewire(SalesChart::class)
        ->call('searchBooks', '成語之鑰：從典故到應用的完整指南１０')
        ->assertReturned(function ($result) use ($product): bool {
            return collect($result)->pluck('isbn')->contains($product->eisbn);
        });

    livewire(SalesChart::class)
        ->call('searchBooks', 'EISBN:9789570537185')
        ->assertReturned(function ($result) use ($product): bool {
            return collect($result)->pluck('isbn')->contains($product->eisbn);
        });
});
