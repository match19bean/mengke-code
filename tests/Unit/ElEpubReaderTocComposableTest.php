<?php

it('provides the ebook toc composable', function () {
    $composable = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubToc.js'));

    expect($composable)
        ->toContain('useEpubToc')
        ->and($composable)->toContain('setTocFromNavigation')
        ->and($composable)->toContain('normalizeTocWithSpine');
})->skip('Composables moved to package, covered by package tests');
