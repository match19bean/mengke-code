<?php

it('provides the ebook rendition composable', function () {
    $composable = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubRendition.js'));

    expect($composable)
        ->toContain('useEpubRendition')
        ->and($composable)->toContain('updatePaginatedPage')
        ->and($composable)->toContain('goTargetPart');
})->skip('Composables moved to package, covered by package tests');
