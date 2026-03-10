<?php

it('guards service worker registration in insecure contexts', function (): void {
    $source = file_get_contents(base_path('resources/js/app.js'));

    expect($source)
        ->toContain('serviceWorker')
        ->and($source)->toContain('isSecureContext')
        ->and($source)->toContain('Service worker registration failed');
});

it('configures service worker caches for epub assets', function (): void {
    $source = file_get_contents(base_path('public/service-worker.js'));

    expect($source)
        ->toContain('EPUB_CACHE')
        ->and($source)->toContain('/epub-reader/')
        ->and($source)->toContain('/api/v1/epub-reader/')
        ->and($source)->toContain('staleWhileRevalidateEpub')
        ->and($source)->toContain('onekey');
});
