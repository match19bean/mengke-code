<?php

it('provides the ebook reader ui state composable', function () {
    $composable = file_get_contents(base_path('epub-reader/resources/js/Composables/useReaderUiState.js'));

    expect($composable)
        ->toContain('useReaderUiState')
        ->and($composable)->toContain('toggleUiVisible')
        ->and($composable)->toContain('nightModeStatus');
})->skip('Composables moved to package, covered by package tests');
