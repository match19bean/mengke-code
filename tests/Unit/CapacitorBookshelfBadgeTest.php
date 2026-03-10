<?php

test('capacitor bookshelf offline badge overlays cover', function () {
    $html = file_get_contents(resource_path('capacitor/index.html'));
    $script = file_get_contents(resource_path('capacitor/main.js'));

    expect($html)->toContain('.book-cover-wrap')
        ->and($html)->toContain('.offline-badge')
        ->and($html)->toContain('.book-offline-state')
        ->and($html)->toContain('.book-offline-meta')
        ->and($html)->toContain('.book-download-action')
        ->and($script)->toContain('book-cover-wrap')
        ->and($script)->toContain('offline-badge')
        ->and($script)->toContain('resolveOfflineBookStatus')
        ->and($script)->toContain('removeOfflineArtifacts')
        ->and($script)->toContain('book-offline-action')
        ->and($script)->toContain('book-download-action')
        ->and($script)->toContain('downloadOffline')
        ->and($script)->toContain('retryOfflineDownload');
});

test('capacitor bookshelf exposes reading-entry home sections and local controls', function () {
    $html = file_get_contents(resource_path('capacitor/index.html'));
    $script = file_get_contents(resource_path('capacitor/main.js'));

    expect($html)->toContain('id="continue-reading"')
        ->and($html)->toContain('id="bookshelf-recent-list"')
        ->and($html)->toContain('id="bookshelf-search"')
        ->and($html)->toContain('id="bookshelf-scope"')
        ->and($html)->toContain('id="bookshelf-sort"')
        ->and($html)->toContain('id="bookshelf-offline-summary"')
        ->and($html)->toContain('id="bookshelf-refresh-button"')
        ->and($script)->toContain('const computeBookshelfSections = () =>')
        ->and($script)->toContain('const renderBookshelfHero = (sections) =>')
        ->and($script)->toContain('const renderBookshelfRecent = (sections) =>')
        ->and($script)->toContain('const renderBookshelfLibrary = (sections) =>')
        ->and($script)->toContain('state.bookshelfQuery')
        ->and($script)->toContain('state.bookshelfScope')
        ->and($script)->toContain('state.bookshelfSort')
        ->and($script)->toContain('bookshelfSearch?.addEventListener(\'input\'')
        ->and($script)->toContain('bookshelfScope?.addEventListener(\'change\'')
        ->and($script)->toContain('bookshelfSort?.addEventListener(\'change\'');
});

test('capacitor bookshelf renders cached data first and refreshes online state', function () {
    $script = file_get_contents(resource_path('capacitor/main.js'));

    expect($script)->toContain('const cachedBookshelf = loadCachedBookshelf();')
        ->and($script)->toContain('await renderBookshelf(cachedBookshelf);')
        ->and($script)->toContain('updateAppStatus(`${userLabel}（同步中）`);')
        ->and($script)->toContain('saveCachedBookshelf(payload.books, payload.summary);');
});

test('capacitor app shell exposes hidden diagnostics panel for reader support', function () {
    $html = file_get_contents(resource_path('capacitor/index.html'));
    $script = file_get_contents(resource_path('capacitor/main.js'));

    expect($html)->toContain('id="diagnostics-panel"')
        ->and($html)->toContain('id="diagnostics-content"')
        ->and($script)->toContain('const diagnosticsState =')
        ->and($script)->toContain('longPressMs: 900')
        ->and($script)->toContain('bindDiagnosticsPanel')
        ->and($script)->toContain('renderDiagnosticsPanel')
        ->and($script)->toContain('transportMode')
        ->and($script)->toContain('selection suppression');
});

test('capacitor app reader view removes shell padding for full bleed reader layout', function () {
    $html = file_get_contents(resource_path('capacitor/index.html'));

    expect($html)->toContain('body.app-reader-view .shell')
        ->and($html)->toContain('max-width: none;')
        ->and($html)->toContain('padding: 0;')
        ->and($html)->toContain('body.app-reader-view #view-reader');
});
