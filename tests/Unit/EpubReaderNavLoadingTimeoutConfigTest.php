<?php

test('epub reader nav loading timeout config uses expected env keys', function () {
    $configSource = file_get_contents(config_path('epub-reader.php'));

    expect($configSource)
        ->toContain("env('EPUB_READER_NAV_LOADING_TIMEOUT_MS', 3000)")
        ->and($configSource)->toContain("env('EPUB_READER_NAV_LOADING_CONTENT_READY_TIMEOUT_MS', 1000)");
});

test('epub reader chapter navigation loading uses configurable timeout flow', function () {
    $mainLoadingUi = file_get_contents(resource_path('js/Composables/useEpubLoadingUi.js'));
    $packageLoadingUi = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubLoadingUi.js'));
    $packagePageNavigation = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubPageNavigation.js'));

    expect($mainLoadingUi)
        ->toContain("export { useEpubLoadingUi } from '@epub-reader/Composables/useEpubLoadingUi';")
        ->and($packageLoadingUi)->toContain('navLoadingForceTimer')
        ->and($packageLoadingUi)->toContain('resolveNavLoadingTimeoutMs')
        ->and($packageLoadingUi)->toContain('resolveNavLoadingContentReadyTimeoutMs')
        ->and($packageLoadingUi)->toContain('quickReadyTimeoutMs')
        ->and($packageLoadingUi)->toContain('Math.max(120, Math.min(contentReadyTimeoutMs, 250))')
        ->and($packagePageNavigation)->toContain('const handleChapterNavigateEnd = async () => {')
        ->and($packagePageNavigation)->toContain('waitForRenderedContentReady(quickReadyTimeoutMs)')
        ->and($packageLoadingUi)->not->toContain('waitForRenderedContentReady(6000)');
});
