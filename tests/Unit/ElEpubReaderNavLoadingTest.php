<?php

test('epub reader nav loading flow stays wired and returns action result', function () {
    $mainReader = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $packageReader = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));
    $mainLoadingUi = file_get_contents(resource_path('js/Composables/useEpubLoadingUi.js'));
    $packageLoadingUi = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubLoadingUi.js')
    );

    expect($mainReader)
        ->toContain('useEpubReaderContainer')
        ->and($packageReader)->toContain('useEpubReaderContainer')
        ->and($mainReader)->toContain('@navigate-start="startNavLoading"')
        ->and($packageReader)->toContain('@navigate-start="startNavLoading"')
        ->and($mainReader)->toContain('@navigate-end="handleChapterNavigateEnd"')
        ->and($packageReader)->toContain('@navigate-end="handleChapterNavigateEnd"')
        ->and($mainReader)->toContain('v-if="navLoading && !isLoading"')
        ->and($packageReader)->toContain('v-if="navLoading && !isLoading"')
        ->and($mainLoadingUi)->toContain("export { useEpubLoadingUi } from '@epub-reader/Composables/useEpubLoadingUi';")
        ->and($packageLoadingUi)->toContain('const withNavLoading = async (action, options = {}) => {')
        ->and($packageLoadingUi)->toContain('const result = await action()')
        ->and($packageLoadingUi)->toContain('return result;')
        ->and($packageLoadingUi)->toContain('startNavLoading();')
        ->and($packageLoadingUi)->toContain('stopNavLoading();');
});
