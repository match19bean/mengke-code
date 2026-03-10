<?php

it('renders overview cards and summary labels', function (): void {
    $template = file_get_contents(resource_path('js/Templates/ReaderOverview.vue'));

    expect($template)
        ->toContain('總銷售額')
        ->and($template)->toContain('總銷售量')
        ->and($template)->toContain('總閱讀時數')
        ->and($template)->toContain('平均完讀率')
        ->and($template)->toContain('銷售與閱讀趨勢')
        ->and($template)->toContain('Top5 熱銷書籍');
});

it('renders book profile total reading label', function (): void {
    $template = file_get_contents(resource_path('js/Templates/BookProfile.vue'));

    expect($template)
        ->toContain('總閱讀時數')
        ->and($template)->toContain('65+')
        ->and($template)->toContain('搜尋中...')
        ->and($template)->toContain('讀者性別佔比')
        ->and($template)->toContain('讀者年齡層分布')
        ->and($template)->toContain('資料不足，暫無法顯示')
        ->and($template)->toContain('資料來源為 Google 分析');
});

it('renders reader insight device labels', function (): void {
    $template = file_get_contents(resource_path('js/Templates/ReaderInsight.vue'));

    expect($template)
        ->toContain('讀者使用裝置佔比')
        ->and($template)->toContain('造訪國家/地區佔比')
        ->and($template)->toContain('65+')
        ->and($template)->toContain('平板')
        ->and($template)->toContain('資料來源為 Google 分析')
        ->and($template)->toContain('資料不足，暫無法顯示');
});

it('mounts sales chart homepage on load', function (): void {
    $script = file_get_contents(resource_path('js/filament/components/sales-chart-homepage.js'));

    expect($script)
        ->toContain('scheduleMount();')
        ->and($script)->toContain('const overviewData = parseDataset(el.dataset.overviewData, {});')
        ->and($script)->toContain('const analysisData = parseDataset(el.dataset.analysisData, {});')
        ->and($script)->toContain('const behaviorData = parseDataset(el.dataset.behaviorData, {});');
});

it('uses real mode datasets directly in sales chart homepage', function (): void {
    $template = file_get_contents(resource_path('js/Templates/SalesChartHomepage.vue'));

    expect($template)
        ->toContain('overviewData')
        ->and($template)->toContain('analysisData')
        ->and($template)->toContain('behaviorData')
        ->and($template)->toContain('if (props.useRealData)')
        ->and($template)->toContain('readerOverviewData.value = cloneData(props.overviewData, {});')
        ->and($template)->toContain('salesAnalysisData.value = cloneData(props.analysisData, {});')
        ->and($template)->toContain('readerBehaviorData.value = cloneData(props.behaviorData, {});')
        ->and($template)->toContain('bookProfileData.value.profile = resolvedBookProfile ? [resolvedBookProfile] : [];')
        ->and($template)->not->toContain('applyRealOverviewTotals');
});

it('renders dark mode classes for main cards and table', function (): void {
    $overviewTemplate = file_get_contents(resource_path('js/Templates/ReaderOverview.vue'));
    $analysisTemplate = file_get_contents(resource_path('js/Templates/SalesAnalysis.vue'));

    expect($overviewTemplate)
        ->toContain('dark:bg-gray-900/70')
        ->and($overviewTemplate)->toContain('dark:text-gray-100')
        ->and($overviewTemplate)->toContain('dark:bg-gray-900')
        ->and($analysisTemplate)->toContain('dark:border-gray-700')
        ->and($analysisTemplate)->toContain('dark:bg-gray-900/70');
});

it('blade exposes overview analysis behavior datasets', function (): void {
    $bladeTemplate = file_get_contents(resource_path('views/vendor/filament-panels/filament/pages/sales-chart.blade.php'));

    expect($bladeTemplate)
        ->toContain('data-overview-data')
        ->and($bladeTemplate)->toContain('data-analysis-data')
        ->and($bladeTemplate)->toContain('data-behavior-data');
});

it('lazy loads sales chart tabs and mock data payload', function (): void {
    $template = file_get_contents(resource_path('js/Templates/SalesChartHomepage.vue'));

    expect($template)
        ->toContain('defineAsyncComponent(() => import(\'@/Templates/ReaderOverview.vue\'))')
        ->and($template)->toContain('defineAsyncComponent(() => import(\'@/Templates/SalesAnalysis.vue\'))')
        ->and($template)->toContain('import(\'@/../../public/public-doc\')');
});
