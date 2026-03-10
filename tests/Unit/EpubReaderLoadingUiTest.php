<?php

it('adds loading ui props for epub reader', function (): void {
    $mainLoading = file_get_contents(base_path('resources/js/Components/ElInfoLoading.vue'));
    $packageLoading = file_get_contents(base_path('epub-reader/resources/js/Components/ElInfoLoading.vue'));

    foreach ([$mainLoading, $packageLoading] as $source) {
        expect($source)
            ->toContain('stageLabel')
            ->and($source)->toContain('progress')
            ->and($source)->toContain('retry');
    }
});

it('passes loading ui state from epub reader', function (): void {
    $mainReader = file_get_contents(base_path('resources/js/Components/ElEpubReader.ce.vue'));
    $packageReader = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));
    $mainContainer = file_get_contents(base_path('resources/js/Composables/useEpubReaderContainer.js'));
    $packageContainer = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js')
    );
    $packageLocationData = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubLocationData.js')
    );

    foreach ([$mainReader, $packageReader] as $source) {
        expect($source)
            ->toContain('loadStageLabel')
            ->and($source)->toContain('loadProgressValue')
            ->and($source)->toContain('loadEtaSeconds')
            ->and($source)->toContain('retryLoadEpub')
            ->and($source)->toContain('navLoading')
            ->and($source)->toContain('blockingNotice')
            ->and($source)->toContain('navigate-start');
    }

    expect($mainContainer)
        ->toContain("export { useEpubReaderContainer } from '@epub-reader/Composables/useEpubReaderContainer';")
        ->and($packageContainer)->toContain('prefetchFirstSpineChunk')
        ->and($packageContainer)->toContain('restoreThresholdMs')
        ->and($packageLocationData)->toContain('const buildLocationCacheKey = () => {');
});

it('uses a dedicated blocking notice instead of isLoading in pending flow', function (): void {
    $mainReader = file_get_contents(base_path('resources/js/Components/ElEpubReader.ce.vue'));
    $packageReader = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));
    $mainLoadingUi = file_get_contents(base_path('resources/js/Composables/useEpubLoadingUi.js'));
    $packageLoadingUi = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubLoadingUi.js'));

    foreach ([$mainReader, $packageReader] as $source) {
        expect($source)
            ->and($source)->toContain('v-if="blockingNotice.visible && !isLoading && !navLoading"')
            ->and($source)->not->toContain('const pending = async (second) => {'."\n".'  isLoading.value = true;');
    }

    expect($mainLoadingUi)
        ->toContain("export { useEpubLoadingUi } from '@epub-reader/Composables/useEpubLoadingUi';")
        ->and($packageLoadingUi)->toContain('const showBlockingNotice')
        ->and($packageLoadingUi)->toContain("message: message || '處理中'");
});
