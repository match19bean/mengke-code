<?php

it('uses redirect-aware auth expiry handling for epub reader', function (): void {
    $mainAxios = file_get_contents(resource_path('js/Libs/axios_debug.js'));
    $packageAxios = file_get_contents(base_path('epub-reader/resources/js/Libs/axios_debug.js'));
    $loadingOrchestrator = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubLoadingOrchestrator.js')
    );
    $chunkCore = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunkCoreImpl.js'));
    $mainComponent = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $packageComponent = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));

    expect($mainAxios)
        ->toContain('__EPUB_AUTH_REDIRECT_LOCK__')
        ->and($mainAxios)->toContain('/login?redirect=')
        ->and($mainAxios)->toContain('window.location.pathname.startsWith(\'/login\')')
        ->and($mainAxios)->toContain('helpers.forwardRoute(loginUrl)')
        ->and($packageAxios)->toContain('__EPUB_AUTH_REDIRECT_LOCK__')
        ->and($packageAxios)->toContain('/login?redirect=')
        ->and($packageAxios)->toContain('window.location.pathname.startsWith(\'/login\')')
        ->and($packageAxios)->toContain('helpers.forwardRoute(loginUrl)')
        ->and($loadingOrchestrator)->toContain('登入已逾時，2 秒後將跳轉登入頁面')
        ->and($loadingOrchestrator)->toContain('scheduleLoginRedirect')
        ->and($loadingOrchestrator)->toContain('window.location.assign(loginUrl);')
        ->and($chunkCore)->toContain('登入已逾時，2 秒後將跳轉登入頁面')
        ->and($chunkCore)->toContain('scheduleLoginRedirect')
        ->and($chunkCore)->toContain('window.location.assign(loginUrl);')
        ->and($mainComponent)->toContain('isAuthExpiredError')
        ->and($mainComponent)->toContain('立即登入')
        ->and($mainComponent)->toContain('resolveLoginRedirectUrl')
        ->and($packageComponent)->toContain('isAuthExpiredError')
        ->and($packageComponent)->toContain('立即登入')
        ->and($packageComponent)->toContain('resolveLoginRedirectUrl');
});
