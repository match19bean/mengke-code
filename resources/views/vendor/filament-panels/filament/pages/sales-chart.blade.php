<x-filament-panels::page>
    {{-- 載入這個頁面專用的 Vue bundle --}}
    @vite('resources/js/filament/components/sales-chart-homepage.js')

    @php
        $salesChartConfig ??= [
            'useRealData' => false,
            'totalReadingHours' => 0,
            'topBooks' => [],
            'bookReadingTotals' => [],
            'overviewData' => [],
            'analysisData' => [],
            'behaviorData' => [],
            'readerInsight' => [],
            'bookProfile' => [],
            'overviewTotals' => [],
        ];
        $canSelectCompany ??= false;
        $companyOptions ??= [];
        $companyId ??= null;
        $topBooksJson = json_encode($salesChartConfig['topBooks'] ?? []);
        $bookReadingTotalsJson = json_encode($salesChartConfig['bookReadingTotals'] ?? []);
        $overviewDataJson = json_encode($salesChartConfig['overviewData'] ?? []);
        $analysisDataJson = json_encode($salesChartConfig['analysisData'] ?? []);
        $behaviorDataJson = json_encode($salesChartConfig['behaviorData'] ?? []);
        $readerInsightJson = json_encode($salesChartConfig['readerInsight'] ?? []);
        $bookProfileJson = json_encode($salesChartConfig['bookProfile'] ?? []);
        $overviewTotalsJson = json_encode($salesChartConfig['overviewTotals'] ?? []);
        $companyOptionsJson = json_encode($companyOptions ?? []);
    @endphp

    <div
            id="sales-chart-homepage"
            class="w-full"
            data-use-real-data="{{ $salesChartConfig['useRealData'] ? '1' : '0' }}"
            data-total-reading-hours="{{ $salesChartConfig['totalReadingHours'] }}"
            data-top-books="{{ $topBooksJson }}"
            data-book-reading-totals="{{ $bookReadingTotalsJson }}"
            data-overview-data="{{ $overviewDataJson }}"
            data-analysis-data="{{ $analysisDataJson }}"
            data-behavior-data="{{ $behaviorDataJson }}"
            data-reader-insight="{{ $readerInsightJson }}"
            data-book-profile="{{ $bookProfileJson }}"
            data-overview-totals="{{ $overviewTotalsJson }}"
            data-can-select-company="{{ $canSelectCompany ? '1' : '0' }}"
            data-company-options="{{ $companyOptionsJson }}"
            data-company-id="{{ $companyId }}"
            data-livewire-id="{{ $this->getId() }}"
    ></div>
</x-filament-panels::page>
