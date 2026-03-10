<?php

it('provides the ebook chunk composable', function () {
    $composable = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunks.js'));

    expect($composable)
        ->toContain('useEpubChunks')
        ->and($composable)->toContain('downloadOfflineEpub')
        ->and($composable)->toContain('createChunkRequest')
        ->and($composable)->toContain('decryptChunkPayloadWithRetry')
        ->and($composable)->toContain('getChunkPlainBuffer')
        ->and($composable)->toContain('fetchManifestData');
})->skip('Composables moved to package, covered by package tests');
