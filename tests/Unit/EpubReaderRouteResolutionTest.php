<?php

it('epub reader resolves routes with parameters', function () {
    $component = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $container = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'));
    $endpoints = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderEndpoints.js'));

    expect($component)
        ->toContain('useEpubReaderContainer')
        ->and($container)->toContain('resolveWebRoute')
        ->and($container)->toContain('resolveEndpoint')
        ->and($endpoints)->toContain('resolveWebRoute')
        ->and($endpoints)->toContain('route(name, params)')
        ->and($endpoints)->toContain("route 解析失敗，改用 fallback")
        ->and($endpoints)->toContain('epub-reader.manifest')
        ->and($endpoints)->toContain('epub-reader.chunk');
});
