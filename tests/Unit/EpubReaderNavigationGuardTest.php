<?php

it('normalizes toc hrefs before chapter navigation', function (): void {
    $tocSource = file_get_contents(base_path('resources/js/Libs/ebook_toc.js'));
    $packageTocSource = file_get_contents(base_path('epub-reader/resources/js/Libs/ebook_toc.js'));
    $collapseSource = file_get_contents(base_path('resources/js/Components/ElBookCollapse.vue'));
    $packageCollapseSource = file_get_contents(base_path('epub-reader/resources/js/Components/ElBookCollapse.vue'));

    foreach ([$tocSource, $packageTocSource] as $source) {
        expect($source)
            ->toContain("replace(/^(\\.\\.\\/)+/,")
            ->and($source)->toContain("replace(/^\\.\\//,")
            ->and($source)->toContain("replace(/^\\/+/,");
    }

    foreach ([$collapseSource, $packageCollapseSource] as $source) {
        expect($source)->toContain('resolveTocHref');
    }
});

it('guards fixed layout navigation with bounds and fallbacks', function (): void {
    $contentFeatureSource = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContentFeatureSetup.js')
    );
    $fixedPageNavigationSource = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubFixedPageNavigation.js')
    );

    expect($contentFeatureSource)
        ->toContain('useEpubFixedPageNavigation')
        ->and($contentFeatureSource)->toContain('goToTargetFixedPage');

    expect($fixedPageNavigationSource)
        ->toContain('Math.min(Math.max')
        ->and($fixedPageNavigationSource)->toContain('rendition.value?.prev()')
        ->and($fixedPageNavigationSource)->toContain('rendition.value?.next()');
});
