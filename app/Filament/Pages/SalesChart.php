<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatusEnum;
use App\Enums\ProductTypeEnum;
use App\Models\Company;
use App\Models\Ga4DailyMetric;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductUser;
use App\Models\Rating;
use App\Models\SalesChartAggregate;
use App\Models\SalesChartDataGapEvent;
use App\Models\Scopes\WithCompanyIdScope;
use App\Models\Visit;
use CptwAndYunwu\EpubReader\Models\ReadingDailyMetric as EbookReadingDailyMetric;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SalesChart extends Page
{
    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = '銷售分析';

    protected static ?string $title = '銷售分析';

    protected static string|null|\UnitEnum $navigationGroup = '報表與儀表板';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament-panels::filament.pages.sales-chart';

    public ?int $companyId = null;

    private ?int $summaryCompanyId = null;

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user?->company_id) {
            return;
        }

        if (! $user->is_platform_staff) {
            $this->companyId = (int) $user->company_id;

            return;
        }

        if ($this->companyId === null) {
            $this->companyId = (int) $user->company_id;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $useRealData = (bool) config('sales-chart.use_real_data');
        $periods = $useRealData ? $this->insightPeriodRanges() : [];

        $dailySummary = $useRealData ? $this->resolveDailySummaryCache($periods) : [
            'totalReadingHours' => 0.0,
            'topBooks'          => [],
            'bookReadingTotals' => [],
            'overviewTotals'    => [
                'totalRevenue'          => 0,
                'totalSalesVolume'      => 0,
                'averageCompletionRate' => 0.0,
            ],
        ];

        $aggregateDatasets = $useRealData ? $this->resolveDatasetsFromAggregates($periods) : [
            'overviewData' => [],
            'analysisData' => [],
            'behaviorData' => [],
            'missingData'  => [],
        ];

        $topBooks = $useRealData ? $dailySummary['topBooks'] : [];
        $bookReadingTotals = $useRealData ? $dailySummary['bookReadingTotals'] : [];
        $overviewData = $useRealData ? $aggregateDatasets['overviewData'] : [];
        $analysisData = $useRealData ? $aggregateDatasets['analysisData'] : [];
        $behaviorData = $useRealData ? $aggregateDatasets['behaviorData'] : [];
        $readerInsight = $useRealData ? $this->resolveReaderInsight() : [];
        $bookProfile = $useRealData ? $this->resolveDefaultBookProfile() : [];
        $overviewTotals = $useRealData ? $dailySummary['overviewTotals'] : [
            'totalRevenue'          => 0,
            'totalSalesVolume'      => 0,
            'averageCompletionRate' => 0,
        ];

        if ($useRealData && (bool) config('sales-chart.track_data_gaps', true)) {
            $this->trackMissingDataSources($periods, $aggregateDatasets['missingData']);
        }

        return [
            'salesChartConfig' => [
                'useRealData'       => $useRealData,
                'totalReadingHours' => $useRealData ? $dailySummary['totalReadingHours'] : 0,
                'topBooks'          => $topBooks,
                'bookReadingTotals' => $bookReadingTotals,
                'overviewData'      => $overviewData,
                'analysisData'      => $analysisData,
                'behaviorData'      => $behaviorData,
                'readerInsight'     => $readerInsight,
                'bookProfile'       => $bookProfile,
                'overviewTotals'    => $overviewTotals,
            ],
            'canSelectCompany' => $this->canSelectCompany(),
            'companyOptions'   => $this->canSelectCompany() ? $this->resolveCompanyOptions() : [],
            'companyId'        => $this->companyId,
        ];
    }

    /**
     * @return array<int, array{id:string, name:string, isbn:string}>
     */
    public function searchBooks(string $keyword): array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return [];
        }

        $companyId = $this->resolveBookProfileCompanyId();
        $isbnKeyword = $this->normalizeIsbnKeyword($keyword);

        return Product::query()
            ->select(['id', 'title', 'eisbn'])
            ->whereIn('type', $this->ebookProductTypes())
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->where(function ($query) use ($keyword, $isbnKeyword) {
                $query->where('title', 'like', "%{$keyword}%")
                    ->orWhere(
                        'eisbn',
                        'like',
                        $isbnKeyword !== '' ? "%{$isbnKeyword}%" : "%{$keyword}%"
                    );
            })
            ->orderBy('title')
            ->limit(10)
            ->get()
            ->map(fn (Product $product) => [
                'id'   => (string) $product->getKey(),
                'name' => (string) ($product->title ?? ''),
                'isbn' => (string) ($product->eisbn ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function loadBookProfile(string $productId): array
    {
        $companyId = $this->resolveBookProfileCompanyId();

        $product = Product::query()
            ->with('authors')
            ->whereKey($productId)
            ->whereIn('type', $this->ebookProductTypes())
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->first();

        if (! $product instanceof Product) {
            return [];
        }

        $periods = $this->bookProfilePeriodRanges();

        return $this->buildBookProfile($product, $periods);
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        return $user?->is_platform_staff === true;
    }

    /**
     * @return array{
     *     periods: array<string, array{start: Carbon, end: Carbon, group: string, count: int}>,
     *     overviewData: array<string, mixed>,
     *     analysisData: array<string, mixed>,
     *     behaviorData: array<string, mixed>,
     *     missingData: array<string, mixed>
     * }
     */
    public function buildSummaryForCompany(int $companyId, ?Carbon $anchorDate = null): array
    {
        $originalCompanyId = $this->companyId;
        $originalSummaryCompanyId = $this->summaryCompanyId;
        $resolvedDate = $anchorDate?->copy() ?? Carbon::today();

        $this->companyId = $companyId;
        $this->summaryCompanyId = $companyId;

        try {
            $periods = $this->insightPeriodRanges($resolvedDate);

            return [
                'periods'      => $periods,
                'overviewData' => $this->resolveOverviewData($periods),
                'analysisData' => $this->resolveAnalysisData($periods),
                'behaviorData' => $this->resolveBehaviorData($periods),
                'missingData'  => $this->detectMissingDataSources($periods),
            ];
        } finally {
            $this->companyId = $originalCompanyId;
            $this->summaryCompanyId = $originalSummaryCompanyId;
        }
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array{totalReadingHours:float, topBooks:array<int, mixed>, bookReadingTotals:array<int, mixed>, overviewTotals:array{totalRevenue:int, totalSalesVolume:int, averageCompletionRate:float}}
     */
    private function resolveDailySummaryCache(array $periods): array
    {
        $companyId = $this->resolveCompanyId();
        if (! $companyId) {
            return [
                'totalReadingHours' => 0.0,
                'topBooks'          => [],
                'bookReadingTotals' => [],
                'overviewTotals'    => [
                    'totalRevenue'          => 0,
                    'totalSalesVolume'      => 0,
                    'averageCompletionRate' => 0.0,
                ],
            ];
        }

        $summaryDate = $periods['thisMonth']['end']->toDateString();
        $periodKey = implode(',', array_keys($periods));
        $payloadResolver = fn (): array => [
            'totalReadingHours' => $this->resolveTotalReadingHours(),
            'topBooks'          => $this->resolveTopBooks(),
            'bookReadingTotals' => $this->resolveBookReadingTotals(),
            'overviewTotals'    => $this->resolveOverviewTotals(),
        ];

        if (! (bool) config('sales-chart.summary_cache.enabled', true)) {
            return $payloadResolver();
        }

        $cacheKey = sprintf('sales-chart:daily-summary:%d:%s:%s', $companyId, $summaryDate, $periodKey);
        $ttlMinutes = (int) config('sales-chart.daily_cache_ttl_minutes', 1440);

        return Cache::remember($cacheKey, now()->addMinutes(max(1, $ttlMinutes)), $payloadResolver);
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array{
     *     overviewData: array<string, mixed>,
     *     analysisData: array<string, mixed>,
     *     behaviorData: array<string, mixed>,
     *     missingData: array<string, mixed>
     * }
     */
    private function resolveDatasetsFromAggregates(array $periods): array
    {
        $overviewData = $this->buildEmptyOverviewData($periods);
        $analysisData = $this->buildEmptyAnalysisData($periods);
        $behaviorData = $this->buildEmptyBehaviorData($periods);
        $missingData = $this->detectMissingDataSources($periods);

        if (! (bool) config('sales-chart.summary_cache.enabled', true)) {
            return [
                'overviewData' => $this->resolveOverviewData($periods),
                'analysisData' => $this->resolveAnalysisData($periods),
                'behaviorData' => $this->resolveBehaviorData($periods),
                'missingData'  => $missingData,
            ];
        }

        $rows = $this->resolveAggregateRows($periods);
        $periodKeys = array_keys($periods);

        foreach ($periodKeys as $periodKey) {
            /** @var SalesChartAggregate|null $aggregate */
            $aggregate = $rows->get($periodKey);

            if (! $aggregate instanceof SalesChartAggregate) {
                $missingData['aggregate'][$periodKey] = true;
                continue;
            }

            $overviewData = $this->mergeAggregatePeriodData(
                $overviewData,
                $this->normalizeAggregatePayload($aggregate->overview_data),
                $periodKey
            );
            $analysisData = $this->mergeAggregatePeriodData(
                $analysisData,
                $this->normalizeAggregatePayload($aggregate->analysis_data),
                $periodKey
            );
            $behaviorData = $this->mergeAggregatePeriodData(
                $behaviorData,
                $this->normalizeAggregatePayload($aggregate->behavior_data),
                $periodKey
            );
        }

        return [
            'overviewData' => $overviewData,
            'analysisData' => $analysisData,
            'behaviorData' => $behaviorData,
            'missingData'  => $missingData,
        ];
    }

    /**
     * @param array<string, mixed> $dataset
     * @param array<string, mixed> $periodData
     * @return array<string, mixed>
     */
    private function mergeAggregatePeriodData(array $dataset, array $periodData, string $periodKey): array
    {
        foreach ($dataset as $metric => $periodMap) {
            if (! is_array($periodMap)) {
                continue;
            }

            if (! isset($periodMap[$periodKey])) {
                continue;
            }

            if (! array_key_exists($metric, $periodData) || ! is_array($periodData[$metric])) {
                continue;
            }

            $dataset[$metric][$periodKey] = $periodData[$metric];
        }

        return $dataset;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeAggregatePayload(mixed $payload): array
    {
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);

            return is_array($decoded) ? $this->normalizeAggregatePayload($decoded) : [];
        }

        if (! is_array($payload)) {
            return [];
        }

        $normalized = [];
        foreach ($payload as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return EloquentCollection<int, SalesChartAggregate>
     */
    private function resolveAggregateRows(array $periods): EloquentCollection
    {
        $companyId = $this->resolveCompanyId();
        if (! $companyId) {
            return new EloquentCollection();
        }

        $summaryDate = $periods['thisMonth']['end']->toDateString();
        $periodKeys = array_keys($periods);

        return SalesChartAggregate::query()
            ->where('company_id', $companyId)
            ->whereDate('summary_date', $summaryDate)
            ->whereIn('period_key', $periodKeys)
            ->get()
            ->keyBy('period_key');
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, mixed>
     */
    private function detectMissingDataSources(array $periods): array
    {
        $companyId = $this->resolveCompanyId();
        if (! $companyId) {
            return [
                'ga4'             => true,
                'rating'          => true,
                'reading_metrics' => true,
                'aggregate'       => [],
            ];
        }

        $start = $periods['lastTwelveMonths']['start']->copy()->startOfDay();
        $end = $periods['thisMonth']['end']->copy()->endOfDay();
        $readingTable = (new EbookReadingDailyMetric())->getTable();

        $hasGa4 = Ga4DailyMetric::query()
            ->where('company_id', $companyId)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->exists();

        $hasRating = Rating::query()
            ->join('products', 'products.id', '=', 'ratings.rateable_id')
            ->where('ratings.rateable_type', Product::class)
            ->whereIn('products.type', $this->ebookProductTypes())
            ->where('products.company_id', $companyId)
            ->whereBetween('ratings.created_at', [$start, $end])
            ->exists();

        $hasReadingMetrics = EbookReadingDailyMetric::query()
            ->from("{$readingTable} as reading_metrics")
            ->join('products', 'products.id', '=', 'reading_metrics.ebookable_id')
            ->where('reading_metrics.ebookable_type', Product::class)
            ->whereIn('products.type', $this->ebookProductTypes())
            ->where('products.company_id', $companyId)
            ->whereDate('reading_metrics.date', '>=', $start->toDateString())
            ->whereDate('reading_metrics.date', '<=', $end->toDateString())
            ->exists();

        return [
            'ga4'             => ! $hasGa4,
            'rating'          => ! $hasRating,
            'reading_metrics' => ! $hasReadingMetrics,
            'aggregate'       => [],
        ];
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @param array<string, mixed> $missingData
     */
    private function trackMissingDataSources(array $periods, array $missingData): void
    {
        $companyId = $this->resolveCompanyId();
        if (! $companyId) {
            return;
        }

        $summaryDate = $periods['thisMonth']['end']->toDateString();
        $context = [
            'range' => [
                'start' => $periods['lastTwelveMonths']['start']->toDateString(),
                'end'   => $periods['thisMonth']['end']->toDateString(),
            ],
        ];

        foreach (['ga4', 'rating', 'reading_metrics'] as $source) {
            if (($missingData[$source] ?? false) !== true) {
                continue;
            }

            $this->storeDataGapEvent($companyId, $summaryDate, $source, 'all', $context);
        }

        $aggregateMissing = $missingData['aggregate'] ?? [];
        if (! is_array($aggregateMissing)) {
            return;
        }

        foreach ($aggregateMissing as $periodKey => $isMissing) {
            if ($isMissing !== true) {
                continue;
            }

            $this->storeDataGapEvent(
                $companyId,
                $summaryDate,
                'aggregate',
                (string) $periodKey,
                ['reason' => 'aggregate_period_missing']
            );
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function storeDataGapEvent(
        int $companyId,
        string $summaryDate,
        string $source,
        string $periodKey,
        array $context
    ): void {
        $now = now();

        SalesChartDataGapEvent::query()->upsert(
            [[
                'company_id'        => $companyId,
                'summary_date'      => $summaryDate,
                'source'            => $source,
                'period_key'        => $periodKey,
                'context'           => json_encode($context, JSON_UNESCAPED_UNICODE),
                'first_detected_at' => $now,
                'last_detected_at'  => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]],
            ['company_id', 'summary_date', 'source', 'period_key'],
            ['context', 'last_detected_at', 'updated_at']
        );
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, mixed>
     */
    private function buildEmptyOverviewData(array $periods): array
    {
        $result = [
            'revenue'        => [],
            'salesVolume'    => [],
            'readingTime'    => [],
            'completionRate' => [],
            'bookSalesRank'  => [],
        ];

        foreach ($periods as $periodKey => $period) {
            $count = (int) $period['count'];
            $result['revenue'][$periodKey] = ['total' => 0, 'detail' => array_fill(0, $count, 0)];
            $result['salesVolume'][$periodKey] = ['total' => 0, 'detail' => array_fill(0, $count, 0)];
            $result['readingTime'][$periodKey] = ['total' => 0.0, 'detail' => array_fill(0, $count, 0.0)];
            $result['completionRate'][$periodKey] = ['averageNum' => 0.0, 'detail' => array_fill(0, $count, 0.0)];
            $result['bookSalesRank'][$periodKey] = [];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, mixed>
     */
    private function buildEmptyAnalysisData(array $periods): array
    {
        $result = [
            'revenue'        => [],
            'salesVolume'    => [],
            'bookSalesRank'  => [],
            'marketingEvent' => [],
            'bookCategory'   => [],
            'bookSet'        => [],
        ];

        foreach ($periods as $periodKey => $period) {
            $count = (int) $period['count'];
            $result['revenue'][$periodKey] = ['total' => 0, 'detail' => array_fill(0, $count, 0)];
            $result['salesVolume'][$periodKey] = ['total' => 0, 'detail' => array_fill(0, $count, 0)];
            $result['bookSalesRank'][$periodKey] = [];
            $result['marketingEvent'][$periodKey] = ['total' => 0, 'detail' => array_fill(0, $count, 0)];
            $result['bookCategory'][$periodKey] = ['total' => 0, 'detail' => [], 'labels' => []];
            $result['bookSet'][$periodKey] = ['total' => 0, 'detail' => [0, 0]];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, mixed>
     */
    private function buildEmptyBehaviorData(array $periods): array
    {
        $result = [
            'satisfaction'     => [],
            'readingProgress'  => [],
            'readingTime'      => [],
            'bookFinishedRank' => [],
        ];

        foreach ($periods as $periodKey => $period) {
            $count = (int) $period['count'];
            $result['satisfaction'][$periodKey] = ['total' => 0, 'detail' => [0, 0, 0, 0, 0]];
            $result['readingProgress'][$periodKey] = ['total' => 0, 'detail' => [0, 0, 0, 0, 0]];
            $result['readingTime'][$periodKey] = ['total' => 0.0, 'detail' => array_fill(0, $count, 0.0)];
            $result['bookFinishedRank'][$periodKey] = [];
        }

        return $result;
    }

    private function resolveTotalReadingHours(): float
    {
        $seconds = $this->resolveTotalReadingSeconds();
        if ($seconds <= 0) {
            return 0;
        }

        return round($seconds / 3600, 1);
    }

    private function resolveTotalReadingSeconds(): int
    {
        $expression = $this->readingTimeSecondsExpression();
        $companyId = $this->resolveCompanyId();

        return (int) ProductUser::query()
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->sum($expression);
    }

    /**
     * @return Expression<string>
     */
    private function readingTimeSecondsExpression(): Expression
    {
        return new Expression($this->readingTimeSecondsExpressionSql());
    }

    private function readingTimeSecondsExpressionSql(): string
    {
        /** @var \Illuminate\Database\Connection $connection */
        $connection = ProductUser::query()->getConnection();
        $driver = $connection->getDriverName();
        $path = '$.readingTimeSeconds';

        if ($driver === 'sqlite') {
            return "COALESCE(CAST(json_extract(settings, '{$path}') AS INTEGER), 0)";
        }

        return "COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(settings, '{$path}')) AS UNSIGNED), 0)";
    }

    /**
     * @return Expression<string>
     */
    private function readingPercentageExpression(): Expression
    {
        return new Expression($this->readingPercentageExpressionSql());
    }

    private function readingPercentageExpressionSql(): string
    {
        /** @var \Illuminate\Database\Connection $connection */
        $connection = ProductUser::query()->getConnection();
        $driver = $connection->getDriverName();
        $path = '$.readPercentage';

        if ($driver === 'sqlite') {
            return "COALESCE(CAST(json_extract(settings, '{$path}') AS REAL), 0)";
        }

        return "COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(settings, '{$path}')) AS DECIMAL(10,4)), 0)";
    }

    private function readingTimeUpdatedAtExpressionSql(): string
    {
        /** @var \Illuminate\Database\Connection $connection */
        $connection = ProductUser::query()->getConnection();
        $driver = $connection->getDriverName();
        $path = '$.readingTimeUpdatedAt';

        if ($driver === 'sqlite') {
            return "json_extract(settings, '{$path}')";
        }

        return "JSON_UNQUOTE(JSON_EXTRACT(settings, '{$path}'))";
    }

    /**
     * @return array<int, int>
     */
    private function ebookProductTypes(): array
    {
        return [
            ProductTypeEnum::EPUB_FLOATING->value,
            ProductTypeEnum::EPUB_FIXED->value,
        ];
    }

    /**
     * @return array{totalRevenue:int, totalSalesVolume:int, averageCompletionRate:float}
     */
    private function resolveOverviewTotals(): array
    {
        return [
            'totalRevenue'          => $this->resolveTotalRevenue(),
            'totalSalesVolume'      => $this->resolveTotalSalesVolume(),
            'averageCompletionRate' => $this->resolveAverageCompletionRate(),
        ];
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}>|null $periods
     * @return array<string, mixed>
     */
    private function resolveOverviewData(?array $periods = null): array
    {
        $periods ??= $this->insightPeriodRanges();

        return [
            'revenue'        => $this->resolveRevenueByPeriods($periods),
            'salesVolume'    => $this->resolveSalesVolumeByPeriods($periods),
            'readingTime'    => $this->resolveReadingHoursByPeriods($periods),
            'completionRate' => $this->resolveCompletionRateByPeriods($periods),
            'bookSalesRank'  => $this->resolveBookSalesRankByPeriods($periods),
        ];
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}>|null $periods
     * @return array<string, mixed>
     */
    private function resolveAnalysisData(?array $periods = null): array
    {
        $periods ??= $this->insightPeriodRanges();

        return [
            'revenue'        => $this->resolveRevenueByPeriods($periods),
            'salesVolume'    => $this->resolveSalesVolumeByPeriods($periods),
            'bookSalesRank'  => $this->resolveBookSalesRankByPeriods($periods),
            'marketingEvent' => $this->resolveRevenueByPeriods($periods, true),
            'bookCategory'   => $this->resolveBookCategoryRevenueByPeriods($periods),
            'bookSet'        => $this->resolveBookSetRevenueByPeriods($periods),
        ];
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}>|null $periods
     * @return array<string, mixed>
     */
    private function resolveBehaviorData(?array $periods = null): array
    {
        $periods ??= $this->insightPeriodRanges();

        return [
            'satisfaction'     => $this->resolveSatisfactionByPeriods($periods),
            'readingProgress'  => $this->resolveReadingProgressByPeriods($periods),
            'readingTime'      => $this->resolveReadingHoursByPeriods($periods),
            'bookFinishedRank' => $this->resolveBookFinishedRankByPeriods($periods),
        ];
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveRevenueByPeriods(array $periods, bool $onlyMarketingEvent = false): array
    {
        return $this->resolveOrderDetailSeriesByPeriods(
            periods: $periods,
            aggregateSql: 'order_details.sales_price * order_details.qty',
            onlyMarketingEvent: $onlyMarketingEvent,
        );
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveSalesVolumeByPeriods(array $periods): array
    {
        return $this->resolveOrderDetailSeriesByPeriods(
            periods: $periods,
            aggregateSql: 'order_details.qty',
        );
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveOrderDetailSeriesByPeriods(
        array $periods,
        string $aggregateSql,
        bool $onlyMarketingEvent = false
    ): array {
        $companyId = $this->resolveCompanyId();
        $dateExpression = $this->dateExpression('order_details.created_at');

        $baseQuery = OrderDetail::query()
            ->whereIn('order_details.product_type', $this->ebookProductTypes())
            ->where('order_details.status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('order_details.company_id', $companyId));

        if ($onlyMarketingEvent) {
            $baseQuery
                ->whereNotNull('order_details.event_title')
                ->whereRaw($this->eventTitleNotEmptyExpressionSql());
        }

        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $rows = (clone $baseQuery)
                ->whereBetween('order_details.created_at', [$start, $end])
                ->selectRaw("{$dateExpression} as date, SUM({$aggregateSql}) as value")
                ->groupBy('date')
                ->get();

            $detail = $period['group'] === 'week'
                ? $this->groupByWeek($rows)
                : $this->groupByMonth($rows, $period['start'], $period['count']);

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    private function eventTitleNotEmptyExpressionSql(): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return 'COALESCE(json_array_length(order_details.event_title), 0) > 0';
        }

        return 'COALESCE(JSON_LENGTH(order_details.event_title), 0) > 0';
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array<int, array{id:string, isbn:string, name:string, quantity:int}>>
     */
    private function resolveBookSalesRankByPeriods(array $periods): array
    {
        $companyId = $this->resolveCompanyId();
        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $topSales = OrderDetail::query()
                ->select('product_id')
                ->selectRaw('SUM(qty) as total_qty')
                ->whereIn('product_type', $this->ebookProductTypes())
                ->where('status', OrderStatusEnum::COMPLETE->value)
                ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('product_id')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();

            if ($topSales->isEmpty()) {
                $result[$key] = [];
                continue;
            }

            $productIds = $topSales->pluck('product_id')->all();
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $result[$key] = $topSales->map(function ($row) use ($products): array {
                $product = $products->get($row->product_id);

                return [
                    'id'       => (string) $row->product_id,
                    'isbn'     => (string) ($product->eisbn ?? ''),
                    'name'     => (string) ($product->title ?? ''),
                    'quantity' => (int) ($row->total_qty ?? 0),
                ];
            })->values()->all();
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>, labels: array<int, string>}>
     */
    private function resolveBookCategoryRevenueByPeriods(array $periods): array
    {
        $companyId = $this->resolveCompanyId();
        $result = [];

        $baseQuery = OrderDetail::query()
            ->join('category_product', 'category_product.product_id', '=', 'order_details.product_id')
            ->join('categories', 'categories.id', '=', 'category_product.category_id')
            ->whereIn('order_details.product_type', $this->ebookProductTypes())
            ->where('order_details.status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('order_details.company_id', $companyId));

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $rows = (clone $baseQuery)
                ->whereBetween('order_details.created_at', [$start, $end])
                ->selectRaw('categories.name as category_name, SUM(order_details.sales_price * order_details.qty) as value')
                ->groupBy('categories.id', 'categories.name')
                ->orderByDesc('value')
                ->orderBy('categories.name')
                ->get()
                ->map(function ($row): array {
                    return [
                        'label' => (string) ($row->category_name ?? ''),
                        'value' => (int) ($row->value ?? 0),
                    ];
                });

            $topRows = $rows->take(5);
            $othersTotal = (int) $rows->slice(5)->sum('value');
            $labels = $topRows->pluck('label')->filter()->values()->all();
            $detail = $topRows->pluck('value')->map(fn ($value): int => (int) $value)->values()->all();

            if ($rows->count() > 5) {
                $labels[] = '其他';
                $detail[] = $othersTotal;
            }

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
                'labels' => $labels,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveBookSetRevenueByPeriods(array $periods): array
    {
        $companyId = $this->resolveCompanyId();
        $result = [];

        $baseQuery = OrderDetail::withoutGlobalScope(WithCompanyIdScope::class)
            ->join('products', 'products.id', '=', 'order_details.product_id')
            ->whereIn('order_details.product_type', $this->ebookProductTypes())
            ->where('order_details.status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('order_details.company_id', $companyId));

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $totals = (clone $baseQuery)
                ->whereBetween('order_details.created_at', [$start, $end])
                ->selectRaw("CASE WHEN products.installment_id IS NULL THEN 'single' ELSE 'set' END as group_key")
                ->selectRaw('SUM(order_details.sales_price * order_details.qty) as value')
                ->groupBy('group_key')
                ->pluck('value', 'group_key')
                ->map(fn ($value): int => (int) $value);

            $detail = [
                (int) ($totals['single'] ?? 0),
                (int) ($totals['set'] ?? 0),
            ];

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveSatisfactionByPeriods(array $periods): array
    {
        $companyId = $this->resolveCompanyId();
        $result = [];

        $baseQuery = Rating::query()
            ->join('products', 'products.id', '=', 'ratings.rateable_id')
            ->where('ratings.rateable_type', Product::class)
            ->whereIn('products.type', $this->ebookProductTypes())
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId));

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $scores = (clone $baseQuery)
                ->whereBetween('ratings.created_at', [$start, $end])
                ->selectRaw('ratings.score, COUNT(*) as total')
                ->groupBy('ratings.score')
                ->pluck('total', 'score')
                ->map(fn ($value): int => (int) $value);

            $detail = [
                (int) ($scores[1] ?? 0),
                (int) ($scores[2] ?? 0),
                (int) ($scores[3] ?? 0),
                (int) ($scores[4] ?? 0),
                (int) ($scores[5] ?? 0),
            ];

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveReadingProgressByPeriods(array $periods): array
    {
        $percentageExpression = $this->readingPercentageExpressionSql();
        $updatedAtExpression = $this->readingTimeUpdatedAtExpressionSql();
        $companyId = $this->resolveCompanyId();

        $rows = ProductUser::query()
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('product_user.settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->selectRaw("{$percentageExpression} as read_percentage, {$updatedAtExpression} as reading_time_updated_at")
            ->get();

        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();
            $buckets = [0, 0, 0, 0, 0];

            foreach ($rows as $row) {
                $updatedAt = $this->parseReadingTimeUpdatedAt($row->reading_time_updated_at ?? null);
                if (! $updatedAt || $updatedAt->lt($start) || $updatedAt->gt($end)) {
                    continue;
                }

                $percentage = $this->normalizeReadingPercentage($row->read_percentage ?? 0);
                $bucket = $this->resolveReadingProgressBucket($percentage);
                $buckets[$bucket] += 1;
            }

            $result[$key] = [
                'total'  => array_sum($buckets),
                'detail' => $buckets,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array<int, array{id:string, isbn:string, name:string, quantity:int}>>
     */
    private function resolveBookFinishedRankByPeriods(array $periods): array
    {
        $percentageExpression = $this->readingPercentageExpressionSql();
        $updatedAtExpression = $this->readingTimeUpdatedAtExpressionSql();
        $companyId = $this->resolveCompanyId();

        $rows = ProductUser::query()
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('product_user.settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->select('product_user.product_id', 'products.title', 'products.eisbn')
            ->selectRaw("{$percentageExpression} as read_percentage, {$updatedAtExpression} as reading_time_updated_at")
            ->get();

        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();
            $counter = [];
            $books = [];

            foreach ($rows as $row) {
                $updatedAt = $this->parseReadingTimeUpdatedAt($row->reading_time_updated_at ?? null);
                if (! $updatedAt || $updatedAt->lt($start) || $updatedAt->gt($end)) {
                    continue;
                }

                $percentage = $this->normalizeReadingPercentage($row->read_percentage ?? 0);
                if ($percentage < 100) {
                    continue;
                }

                $productId = (string) ($row->product_id ?? '');
                if ($productId === '') {
                    continue;
                }

                $counter[$productId] = (int) ($counter[$productId] ?? 0) + 1;
                $books[$productId] = [
                    'name' => (string) ($row->title ?? ''),
                    'isbn' => (string) ($row->eisbn ?? ''),
                ];
            }

            arsort($counter);

            $rankRows = [];
            foreach ($counter as $productId => $quantity) {
                $rankRows[] = [
                    'id'       => (string) $productId,
                    'isbn'     => (string) ($books[$productId]['isbn'] ?? ''),
                    'name'     => (string) ($books[$productId]['name'] ?? ''),
                    'quantity' => (int) $quantity,
                ];

                if (count($rankRows) >= 5) {
                    break;
                }
            }

            $result[$key] = $rankRows;
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:float, detail: array<int, float>}>
     */
    private function resolveReadingHoursByPeriods(array $periods, ?Product $product = null): array
    {
        $companyId = $product ? $this->resolveBookProfileCompanyId() : $this->resolveCompanyId();
        $productId = $product instanceof Product ? (string) $product->getKey() : null;
        $table = (new EbookReadingDailyMetric())->getTable();

        $baseQuery = EbookReadingDailyMetric::query()
            ->from("{$table} as reading_metrics")
            ->join('products', 'products.id', '=', 'reading_metrics.ebookable_id')
            ->where('reading_metrics.ebookable_type', Product::class)
            ->whereIn('products.type', $this->ebookProductTypes())
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->when($productId !== null, fn ($query) => $query->where('reading_metrics.ebookable_id', $productId));

        $result = [];

        foreach ($periods as $key => $period) {
            $rows = (clone $baseQuery)
                ->whereDate('reading_metrics.date', '>=', $period['start']->toDateString())
                ->whereDate('reading_metrics.date', '<=', $period['end']->toDateString())
                ->selectRaw('reading_metrics.date as date, SUM(reading_metrics.reading_seconds) as value')
                ->groupBy('date')
                ->get();

            $detailSeconds = $period['group'] === 'week'
                ? $this->groupByWeek($rows)
                : $this->groupByMonth($rows, $period['start'], $period['count']);

            $detail = array_map(
                fn (int $seconds): float => $this->formatReadingHours($seconds),
                $detailSeconds
            );

            $result[$key] = [
                'total'  => round(array_sum($detail), 1),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{averageNum:float, detail: array<int, float>}>
     */
    private function resolveCompletionRateByPeriods(array $periods): array
    {
        $percentageExpression = $this->readingPercentageExpressionSql();
        $updatedAtExpression = $this->readingTimeUpdatedAtExpressionSql();
        $companyId = $this->resolveCompanyId();

        $rows = ProductUser::query()
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('product_user.settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->selectRaw("{$percentageExpression} as read_percentage, {$updatedAtExpression} as reading_time_updated_at")
            ->get();

        $result = [];

        foreach ($periods as $key => $period) {
            $bucketCount = array_fill(0, $period['count'], 0);
            $bucketSum = array_fill(0, $period['count'], 0.0);
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            foreach ($rows as $row) {
                $updatedAt = $this->parseReadingTimeUpdatedAt($row->reading_time_updated_at ?? null);
                if (! $updatedAt || $updatedAt->lt($start) || $updatedAt->gt($end)) {
                    continue;
                }

                $bucketIndex = $this->resolvePeriodBucketIndex($updatedAt, $period);
                if ($bucketIndex === null) {
                    continue;
                }

                $percentage = $this->normalizeReadingPercentage($row->read_percentage ?? 0);
                $bucketCount[$bucketIndex] += 1;
                $bucketSum[$bucketIndex] += $percentage;
            }

            $detail = array_map(
                function (float $sum, int $count): float {
                    if ($count <= 0) {
                        return 0;
                    }

                    return round($sum / $count, 1);
                },
                $bucketSum,
                $bucketCount
            );

            $totalCount = array_sum($bucketCount);
            $averageNum = $totalCount > 0
                ? round(array_sum($bucketSum) / $totalCount, 1)
                : 0;

            $result[$key] = [
                'averageNum' => $averageNum,
                'detail'     => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array{start: Carbon, end: Carbon, group: string, count: int} $period
     */
    private function resolvePeriodBucketIndex(Carbon $date, array $period): ?int
    {
        if ($period['group'] === 'week') {
            $day = $date->day;

            return match (true) {
                $day <= 7  => 0,
                $day <= 14 => 1,
                $day <= 21 => 2,
                default    => 3,
            };
        }

        $periodStart = $period['start']->copy()->startOfMonth();
        $monthKey = $date->copy()->startOfMonth();
        $index = (int) $periodStart->diffInMonths($monthKey, false);

        if ($index < 0 || $index >= $period['count']) {
            return null;
        }

        return $index;
    }

    private function resolveTotalRevenue(): int
    {
        $expression = new Expression('sales_price * qty');
        $companyId = $this->resolveCompanyId();

        return (int) OrderDetail::query()
            ->whereIn('order_details.product_type', $this->ebookProductTypes())
            ->where('status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('order_details.company_id', $companyId))
            ->sum($expression);
    }

    private function resolveTotalSalesVolume(): int
    {
        $companyId = $this->resolveCompanyId();

        return (int) OrderDetail::query()
            ->whereIn('order_details.product_type', $this->ebookProductTypes())
            ->where('status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('order_details.company_id', $companyId))
            ->sum('qty');
    }

    private function resolveAverageCompletionRate(): float
    {
        $expression = $this->readingPercentageExpression();
        $companyId = $this->resolveCompanyId();

        $average = (float) ProductUser::query()
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->avg($expression);

        if ($average <= 0) {
            return 0;
        }

        return round($average * 100, 1);
    }

    /**
     * @return array<int, array{id:string, isbn:string, name:string, quantity:int, readingHours:float}>
     */
    private function resolveTopBooks(): array
    {
        $companyId = $this->resolveCompanyId();

        $topSales = OrderDetail::query()
            ->select('product_id')
            ->selectRaw('SUM(qty) as total_qty')
            ->whereIn('product_type', $this->ebookProductTypes())
            ->where('status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        if ($topSales->isEmpty()) {
            return [];
        }

        $productIds = $topSales->pluck('product_id')->all();
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');
        $readingTotals = $this->readingTotalsByProduct($productIds);

        return $topSales->map(function ($row) use ($products, $readingTotals) {
            $product = $products->get($row->product_id);
            $readingSeconds = $readingTotals[$row->product_id] ?? 0;
            $isbn = '';
            $name = '';

            if ($product instanceof Product) {
                $isbn = (string) ($product->eisbn ?? '');
                $name = (string) ($product->title ?? '');
            }

            return [
                'id'           => (string) $row->product_id,
                'isbn'         => $isbn,
                'name'         => $name,
                'quantity'     => (int) ($row->total_qty ?? 0),
                'readingHours' => $this->formatReadingHours($readingSeconds),
            ];
        })->all();
    }

    /**
     * @return array<int, array{isbn:string, name:string, readingHours:float}>
     */
    private function resolveBookReadingTotals(): array
    {
        $expression = $this->readingTimeSecondsExpressionSql();
        $companyId = $this->resolveCompanyId();

        return ProductUser::query()
            ->select('product_user.product_id', 'products.title', 'products.eisbn')
            ->selectRaw("SUM({$expression}) as reading_seconds")
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->groupBy('product_user.product_id', 'products.title', 'products.eisbn')
            ->orderByDesc('reading_seconds')
            ->get()
            ->map(function ($row) {
                return [
                    'isbn'         => (string) ($row->eisbn ?? ''),
                    'name'         => (string) ($row->title ?? ''),
                    'readingHours' => $this->formatReadingHours((int) ($row->reading_seconds ?? 0)),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveDefaultBookProfile(): array
    {
        $companyId = $this->resolveBookProfileCompanyId();
        $expression = $this->readingTimeSecondsExpressionSql();

        $productId = ProductUser::query()
            ->select('product_user.product_id')
            ->selectRaw("SUM({$expression}) as reading_seconds")
            ->join('products', 'products.id', '=', 'product_user.product_id')
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('product_user.settings')
            ->when($companyId, fn ($query) => $query->where('products.company_id', $companyId))
            ->groupBy('product_user.product_id')
            ->orderByDesc('reading_seconds')
            ->value('product_user.product_id');

        if (! $productId) {
            return [];
        }

        $product = Product::query()
            ->with('authors')
            ->whereKey($productId)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->first();

        if (! $product instanceof Product) {
            return [];
        }

        $periods = $this->bookProfilePeriodRanges();

        return $this->buildBookProfile($product, $periods);
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, mixed>
     */
    private function buildBookProfile(Product $product, array $periods): array
    {
        $product->loadMissing('authors');

        return [
            'specification' => [
                'name'   => (string) ($product->title ?? ''),
                'isbn'   => (string) ($product->eisbn ?? ''),
                'author' => $product->authors->pluck('name')->filter()->values()->all(),
            ],
            'salesVolume'     => $this->resolveProductSalesVolume($product, $periods),
            'readingTime'     => $this->resolveProductReadingTime($product, $periods),
            'visitor'         => $this->resolveProductVisitors($product, $periods),
            'readingProgress' => $this->resolveProductReadingProgress($product, $periods),
            'gender'          => $this->resolveProductGender($product, $periods),
            'age'             => $this->resolveProductAge($product, $periods),
        ];
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveProductSalesVolume(Product $product, array $periods): array
    {
        $companyId = $this->resolveBookProfileCompanyId();
        $dateExpression = $this->dateExpression('order_details.created_at');

        $baseQuery = OrderDetail::query()
            ->where('order_details.product_id', $product->getKey())
            ->whereIn('order_details.product_type', $this->ebookProductTypes())
            ->where('order_details.status', OrderStatusEnum::COMPLETE->value)
            ->when($companyId, fn ($query) => $query->where('order_details.company_id', $companyId));

        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $rows = (clone $baseQuery)
                ->whereBetween('order_details.created_at', [$start, $end])
                ->selectRaw("{$dateExpression} as date, SUM(qty) as value")
                ->groupBy('date')
                ->get();

            $detail = $period['group'] === 'week'
                ? $this->groupByWeek($rows)
                : $this->groupByMonth($rows, $period['start'], $period['count']);

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:float, detail: array<int, float>}>
     */
    private function resolveProductReadingTime(Product $product, array $periods): array
    {
        return $this->resolveReadingHoursByPeriods($periods, $product);
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveProductVisitors(Product $product, array $periods): array
    {
        $dateExpression = $this->dateExpression('created_at');
        $morphType = $product->getMorphClass();

        $baseQuery = Visit::query()
            ->where('visitable_type', $morphType)
            ->where('visitable_id', $product->getKey());

        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();

            $rows = (clone $baseQuery)
                ->whereBetween('created_at', [$start, $end])
                ->selectRaw("{$dateExpression} as date, COUNT(*) as value")
                ->groupBy('date')
                ->get();

            $detail = $period['group'] === 'week'
                ? $this->groupByWeek($rows)
                : $this->groupByMonth($rows, $period['start'], $period['count']);

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveProductReadingProgress(Product $product, array $periods): array
    {
        $percentageExpression = $this->readingPercentageExpressionSql();
        $updatedAtExpression = $this->readingTimeUpdatedAtExpressionSql();

        $rows = ProductUser::query()
            ->where('product_user.product_id', $product->getKey())
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereNotNull('product_user.settings')
            ->selectRaw("{$percentageExpression} as read_percentage, {$updatedAtExpression} as reading_time_updated_at")
            ->get();

        $result = [];

        foreach ($periods as $key => $period) {
            $start = $period['start']->copy()->startOfDay();
            $end = $period['end']->copy()->endOfDay();
            $buckets = array_fill(0, 5, 0);

            foreach ($rows as $row) {
                $updatedAt = $this->parseReadingTimeUpdatedAt($row->reading_time_updated_at ?? null);
                if (! $updatedAt || $updatedAt->lt($start) || $updatedAt->gt($end)) {
                    continue;
                }

                $percentage = $this->normalizeReadingPercentage($row->read_percentage ?? 0);
                $bucket = $this->resolveReadingProgressBucket($percentage);
                $buckets[$bucket] += 1;
            }

            $result[$key] = [
                'total'  => array_sum($buckets),
                'detail' => $buckets,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveProductGender(Product $product, array $periods): array
    {
        return $this->resolveProductDimensionInsight(
            $product,
            $periods,
            'gender',
            ['male', 'female']
        );
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveProductAge(Product $product, array $periods): array
    {
        return $this->resolveProductDimensionInsight(
            $product,
            $periods,
            'age',
            ['18-24', '25-34', '35-44', '45-54', '55-64', '65+']
        );
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @param array<int, string> $orderedValues
     * @param array<int, string>|null $queryValues
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveProductDimensionInsight(
        Product $product,
        array $periods,
        string $dimension,
        array $orderedValues,
        ?array $queryValues = null
    ): array {
        $companyId = $this->resolveBookProfileCompanyId();
        $pagePath = $this->resolveProductPagePath($product);
        $values = $queryValues ?? $orderedValues;
        $result = [];

        if ($pagePath === '') {
            return $this->buildEmptyInsight($periods, $orderedValues);
        }

        $query = Ga4DailyMetric::query()
            ->where('company_id', $companyId ?? $product->company_id)
            ->where('metric', 'activeUsers')
            ->where('dimension', $dimension)
            ->where('page_path', $pagePath)
            ->whereIn('dimension_value', $values);

        foreach ($periods as $key => $period) {
            $totals = (clone $query)
                ->whereDate('date', '>=', $period['start']->toDateString())
                ->whereDate('date', '<=', $period['end']->toDateString())
                ->selectRaw('dimension_value, SUM(value) as total')
                ->groupBy('dimension_value')
                ->pluck('total', 'dimension_value')
                ->map(fn ($value) => (int) $value);

            $detail = array_map(
                fn (string $value) => (int) ($totals[$value] ?? 0),
                $orderedValues
            );

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<int, string> $productIds
     * @return array<string, int>
     */
    private function readingTotalsByProduct(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $expression = $this->readingTimeSecondsExpressionSql();

        return ProductUser::query()
            ->select('product_id')
            ->selectRaw("SUM({$expression}) as reading_seconds")
            ->whereIn('product_user.product_type', $this->ebookProductTypes())
            ->whereIn('product_id', $productIds)
            ->whereNotNull('settings')
            ->groupBy('product_id')
            ->pluck('reading_seconds', 'product_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    private function formatReadingHours(int $seconds): float
    {
        if ($seconds <= 0) {
            return 0;
        }

        return round($seconds / 3600, 1);
    }

    /**
     * @return array{visitor: array<string, array{total:int, detail: array<int, int>}>, gender: array<string, array{total:int, detail: array<int, int>}>, age: array<string, array{total:int, detail: array<int, int>}>, ageGender: array<string, array{male: array<int, int>, female: array<int, int>}>, device: array<string, array{total:int, detail: array<int, int>}>, country: array<string, array{total:int, detail: array<int, int>, labels: array<int, string>}>}
     */
    private function resolveReaderInsight(): array
    {
        $companyId = $this->resolveCompanyId();
        if (! $companyId) {
            return [
                'visitor'   => [],
                'gender'    => [],
                'age'       => [],
                'ageGender' => [],
                'device'    => [],
                'country'   => [],
            ];
        }

        return [
            'visitor' => $this->resolveVisitorInsight($companyId),
            'gender'  => $this->resolveDimensionInsight($companyId, 'gender', ['male', 'female']),
            'age'     => $this->resolveDimensionInsight(
                $companyId,
                'age',
                ['18-24', '25-34', '35-44', '45-54', '55-64', '65+']
            ),
            'ageGender' => $this->resolveAgeGenderInsight($companyId),
            'device'    => $this->resolveDimensionInsight($companyId, 'device', ['desktop', 'mobile', 'tablet']),
            'country'   => $this->resolveCountryInsight($companyId),
        ];
    }

    /**
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveVisitorInsight(int $companyId): array
    {
        $query = Ga4DailyMetric::query()
            ->where('company_id', $companyId)
            ->where('metric', 'activeUsers')
            ->where('dimension', '')
            ->where('page_path', '');

        $periods = $this->insightPeriodRanges();
        $result = [];

        foreach ($periods as $key => $period) {
            $rows = (clone $query)
                ->whereDate('date', '>=', $period['start']->toDateString())
                ->whereDate('date', '<=', $period['end']->toDateString())
                ->get(['date', 'value']);

            if ($period['group'] === 'week') {
                $detail = $this->groupByWeek($rows);
            } else {
                $detail = $this->groupByMonth($rows, $period['start'], $period['count']);
            }

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @param array<int, string> $orderedValues
     * @param array<int, string>|null $queryValues
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function resolveDimensionInsight(
        int $companyId,
        string $dimension,
        array $orderedValues,
        ?array $queryValues = null
    ): array {
        $values = $queryValues ?? $orderedValues;
        $periods = $this->insightPeriodRanges();
        $result = [];

        $query = Ga4DailyMetric::query()
            ->where('company_id', $companyId)
            ->where('metric', 'activeUsers')
            ->where('dimension', $dimension)
            ->where('page_path', '')
            ->whereIn('dimension_value', $values);

        foreach ($periods as $key => $period) {
            $totals = (clone $query)
                ->whereDate('date', '>=', $period['start']->toDateString())
                ->whereDate('date', '<=', $period['end']->toDateString())
                ->selectRaw('dimension_value, SUM(value) as total')
                ->groupBy('dimension_value')
                ->pluck('total', 'dimension_value')
                ->map(fn ($value) => (int) $value);

            $detail = array_map(
                fn (string $value) => (int) ($totals[$value] ?? 0),
                $orderedValues
            );

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, array{male: array<int, int>, female: array<int, int>}>
     */
    private function resolveAgeGenderInsight(int $companyId): array
    {
        $periods = $this->insightPeriodRanges();
        $orderedAges = ['18-24', '25-34', '35-44', '45-54', '55-64', '65+'];
        $queryAges = ['18-24', '25-34', '35-44', '45-54', '55-64', '65+'];

        $query = Ga4DailyMetric::query()
            ->where('company_id', $companyId)
            ->where('metric', 'activeUsers')
            ->where('dimension', 'age_gender')
            ->where('page_path', '');

        $result = [];

        foreach ($periods as $key => $period) {
            $totals = (clone $query)
                ->whereDate('date', '>=', $period['start']->toDateString())
                ->whereDate('date', '<=', $period['end']->toDateString())
                ->selectRaw('dimension_value, SUM(value) as total')
                ->groupBy('dimension_value')
                ->pluck('total', 'dimension_value')
                ->map(fn ($value) => (int) $value);

            $male = [];
            $female = [];

            foreach ($orderedAges as $age) {
                if (! in_array($age, $queryAges, true)) {
                    $male[] = 0;
                    $female[] = 0;
                    continue;
                }

                $male[] = (int) ($totals["male|{$age}"] ?? 0);
                $female[] = (int) ($totals["female|{$age}"] ?? 0);
            }

            $result[$key] = [
                'male'   => $male,
                'female' => $female,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, array{total:int, detail: array<int, int>, labels: array<int, string>}>
     */
    private function resolveCountryInsight(int $companyId): array
    {
        $periods = $this->insightPeriodRanges();
        $result = [];

        $query = Ga4DailyMetric::query()
            ->where('company_id', $companyId)
            ->where('metric', 'activeUsers')
            ->where('dimension', 'country')
            ->where('page_path', '');

        foreach ($periods as $key => $period) {
            $rows = (clone $query)
                ->whereDate('date', '>=', $period['start']->toDateString())
                ->whereDate('date', '<=', $period['end']->toDateString())
                ->selectRaw('dimension_value, SUM(value) as total')
                ->groupBy('dimension_value')
                ->orderByDesc('total')
                ->orderBy('dimension_value')
                ->get()
                ->map(function (Ga4DailyMetric $row): array {
                    $total = $row->getAttribute('total');

                    return [
                        'label' => (string) $row->dimension_value,
                        'total' => (int) ($total ?? 0),
                    ];
                });

            $topRows = $rows->take(5);
            $othersTotal = $rows->slice(5)->sum('total');

            $labels = $topRows->pluck('label')->all();
            $detail = $topRows->pluck('total')->all();

            if ($othersTotal > 0) {
                $labels[] = '其他';
                $detail[] = $othersTotal;
            }

            $result[$key] = [
                'total'  => array_sum($detail),
                'detail' => $detail,
                'labels' => $labels,
            ];
        }

        return $result;
    }

    private function normalizeReadingPercentage(mixed $value): float
    {
        $percentage = is_numeric($value) ? (float) $value : 0.0;

        if ($percentage <= 1) {
            $percentage *= 100;
        }

        return max(0, min(100, $percentage));
    }

    private function resolveReadingProgressBucket(float $percentage): int
    {
        return match (true) {
            $percentage <= 0  => 0,
            $percentage <= 25 => 1,
            $percentage <= 50 => 2,
            $percentage <= 75 => 3,
            default           => 4,
        };
    }

    private function parseReadingTimeUpdatedAt(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy()->startOfDay();
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeIsbnKeyword(string $keyword): string
    {
        $normalized = strtr($keyword, [
            '０' => '0',
            '１' => '1',
            '２' => '2',
            '３' => '3',
            '４' => '4',
            '５' => '5',
            '６' => '6',
            '７' => '7',
            '８' => '8',
            '９' => '9',
        ]);

        $digits = preg_replace('/\D+/', '', $normalized);

        return is_string($digits) ? $digits : '';
    }

    /**
     * @param array<string, array{start: Carbon, end: Carbon, group: string, count: int}> $periods
     * @param array<int, string> $orderedValues
     * @return array<string, array{total:int, detail: array<int, int>}>
     */
    private function buildEmptyInsight(array $periods, array $orderedValues): array
    {
        $detail = array_fill(0, count($orderedValues), 0);
        $result = [];

        foreach ($periods as $key => $period) {
            $result[$key] = [
                'total'  => 0,
                'detail' => $detail,
            ];
        }

        return $result;
    }

    private function resolveProductPagePath(Product $product): string
    {
        try {
            return (string) route('platform.book.show', ['product' => $product->getKey()], false);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @return array<string, array{start: Carbon, end: Carbon, group: string, count: int}>
     */
    private function bookProfilePeriodRanges(?Carbon $anchorDate = null): array
    {
        return $this->insightPeriodRanges($anchorDate);
    }

    private function dateExpression(string $column): string
    {
        $driver = DB::connection()->getDriverName();

        return $driver === 'sqlite'
            ? "date({$column})"
            : "DATE({$column})";
    }

    /**
     * @return array<string, array{start: Carbon, end: Carbon, group: string, count: int}>
     */
    private function insightPeriodRanges(?Carbon $anchorDate = null): array
    {
        $today = $anchorDate?->copy() ?? Carbon::today();
        $thisMonthStart = $today->copy()->startOfMonth();

        return [
            'thisMonth' => [
                'start' => $thisMonthStart,
                'end'   => $today,
                'group' => 'week',
                'count' => 4,
            ],
            'lastThreeMonths' => [
                'start' => $thisMonthStart->copy()->subMonths(2),
                'end'   => $today,
                'group' => 'month',
                'count' => 3,
            ],
            'lastTwelveMonths' => [
                'start' => $thisMonthStart->copy()->subMonths(11),
                'end'   => $today,
                'group' => 'month',
                'count' => 12,
            ],
        ];
    }

    /**
     * @return array{date: string, value: int}|null
     */
    private function resolveDateValueRow(mixed $row): ?array
    {
        $date = null;
        $value = null;

        if ($row instanceof Model) {
            $date = $row->getAttribute('date');
            $value = $row->getAttribute('value');
        } elseif (is_array($row)) {
            $date = $row['date'] ?? null;
            $value = $row['value'] ?? null;
        } elseif (is_object($row)) {
            $date = $row->date ?? null;
            $value = $row->value ?? null;
        }

        if ($date instanceof Carbon) {
            $date = $date->toDateString();
        }

        if (! is_string($date) || $date === '') {
            return null;
        }

        return [
            'date'  => $date,
            'value' => (int) ($value ?? 0),
        ];
    }

    /**
     * @param iterable<mixed> $rows
     * @return array<int, int>
     */
    private function groupByWeek(iterable $rows): array
    {
        $buckets = [0, 0, 0, 0];

        foreach ($rows as $row) {
            $data = $this->resolveDateValueRow($row);
            if (! $data) {
                continue;
            }

            $day = Carbon::parse($data['date'])->day;
            $index = match (true) {
                $day <= 7  => 0,
                $day <= 14 => 1,
                $day <= 21 => 2,
                default    => 3,
            };

            $buckets[$index] += $data['value'];
        }

        return $buckets;
    }

    /**
     * @param iterable<mixed> $rows
     * @return array<int, int>
     */
    private function groupByMonth(iterable $rows, Carbon $start, int $count): array
    {
        $monthKeys = [];
        for ($i = 0; $i < $count; $i++) {
            $monthKeys[] = $start->copy()->addMonths($i)->format('Y-m');
        }

        $totals = array_fill_keys($monthKeys, 0);

        foreach ($rows as $row) {
            $data = $this->resolveDateValueRow($row);
            if (! $data) {
                continue;
            }

            $monthKey = Carbon::parse($data['date'])->format('Y-m');
            if (! array_key_exists($monthKey, $totals)) {
                continue;
            }

            $totals[$monthKey] += $data['value'];
        }

        return array_values($totals);
    }

    private function resolveCompanyId(): ?int
    {
        if ($this->summaryCompanyId !== null) {
            return (int) $this->summaryCompanyId;
        }

        $user = auth()->user();

        if (! $user?->company_id) {
            return null;
        }

        if (! $user->is_platform_staff) {
            return (int) $user->company_id;
        }

        if ($this->companyId) {
            return (int) $this->companyId;
        }

        return (int) $user->company_id;
    }

    private function resolveBookProfileCompanyId(): ?int
    {
        if ($this->summaryCompanyId !== null) {
            return (int) $this->summaryCompanyId;
        }

        $user = auth()->user();

        if (! $user?->company_id) {
            return null;
        }

        return $user->is_platform_staff ? null : (int) $user->company_id;
    }

    /**
     * @return array<int, string>
     */
    private function resolveCompanyOptions(): array
    {
        return Company::query()
            ->valid()
            ->whereNotNull('ga_property_id')
            ->where('ga_property_id', '!=', '')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(int) $id => (string) $name])
            ->all();
    }

    private function canSelectCompany(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->is_platform_staff);
    }
}
