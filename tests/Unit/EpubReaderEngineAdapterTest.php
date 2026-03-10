<?php

it('defines epub engine adapter contract and telemetry payload for cfi failures', function (): void {
    $adapterSource = file_get_contents(base_path('epub-reader/resources/js/Libs/epub_engine_adapter.js'));

    expect($adapterSource)
        ->toContain("const EPUB_CFI_TELEMETRY_EVENT = 'epub-reader:cfi-display-failed';")
        ->and($adapterSource)->toContain('createEpubEngineAdapter')
        ->and($adapterSource)->toContain('open')
        ->and($adapterSource)->toContain('display')
        ->and($adapterSource)->toContain('currentLocation')
        ->and($adapterSource)->toContain('cfiFromRange')
        ->and($adapterSource)->toContain('locationFromCfi')
        ->and($adapterSource)->toContain('onRelocated')
        ->and($adapterSource)->toContain('reportCfiFailure')
        ->and($adapterSource)->toContain('ebookId')
        ->and($adapterSource)->toContain('layoutMode')
        ->and($adapterSource)->toContain('fallbackPath')
        ->and($adapterSource)->toContain('errorName');
});

it('wires epub engine adapter across setup chain and display fallbacks', function (): void {
    $containerSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'));
    $featureSetupSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContentFeatureSetup.js'));
    $searchSetupSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubSearchSetup.js'));
    $pageNavigationSetupSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubPageNavigationSetup.js'));
    $pageNavigationSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubPageNavigation.js'));
    $fixedPageNavigationSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubFixedPageNavigation.js'));
    $restoreSetupSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useReadingProgressRestoreSetup.js'));
    $renditionSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubRendition.js'));
    $restoreSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useReadingProgressRestore.js'));
    $bookmarkSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubBookmarks.js'));
    $searchSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubSearch.js'));

    expect($containerSource)
        ->toContain('createEpubEngineAdapter')
        ->and($containerSource)->toContain('epubEngineAdapter');

    expect($featureSetupSource)
        ->toContain('runtime.epubEngineAdapter')
        ->and($searchSetupSource)->toContain('epubEngineAdapter')
        ->and($pageNavigationSetupSource)->toContain('epubEngineAdapter')
        ->and($pageNavigationSource)->toContain('chunk-limit:last-allowed-cfi')
        ->and($fixedPageNavigationSource)->toContain('fixedPageNavigation.goToTargetFixedPage')
        ->and($restoreSetupSource)->toContain('epubEngineAdapter');

    expect($renditionSource)
        ->toContain('resolvePageIndexFromLocation')
        ->and($renditionSource)->toContain('頁碼計算失敗，跳過更新')
        ->and($renditionSource)->toContain('fallbackPath');

    expect($restoreSource)
        ->toContain('CFI_RESTORE_FALLBACK_PATH')
        ->and($restoreSource)->toContain('fallbackPath');

    expect($bookmarkSource)
        ->toContain('bookmark:cfi->chapter->page')
        ->and($searchSource)->toContain('search:cfi->href')
        ->and($searchSource)->toContain('onRelocated');
});

it('keeps main and package epub reader custom element macro imports aligned', function (): void {
    $mainSource = file_get_contents(base_path('resources/js/Components/ElEpubReader.ce.vue'));
    $packageSource = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));

    expect($mainSource)
        ->toContain("import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';")
        ->and($mainSource)->not->toContain('defineEmits, defineProps');

    expect($packageSource)
        ->toContain("import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';")
        ->and($packageSource)->not->toContain('defineEmits, defineProps');
});

it('records cfi telemetry event into post read payload in container', function (): void {
    $containerSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'));

    expect($containerSource)
        ->toContain("const CFI_DISPLAY_FAILED_EVENT = 'epub-reader:cfi-display-failed';")
        ->and($containerSource)->toContain('handleCfiDisplayFailedEvent')
        ->and($containerSource)->toContain('postReadData.value.cfiTelemetry = telemetry')
        ->and($containerSource)->toContain('window.addEventListener(CFI_DISPLAY_FAILED_EVENT, handleCfiDisplayFailedEvent)')
        ->and($containerSource)->toContain('window.removeEventListener(CFI_DISPLAY_FAILED_EVENT, handleCfiDisplayFailedEvent)');
});

it('allows bookmarks in app mode reader shell while keeping preview restricted', function (): void {
    $bookmarkSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubBookmarks.js'));
    $containerSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'));

    expect($bookmarkSource)
        ->toContain('isAppMode = () => false')
        ->and($bookmarkSource)->toContain("const allowByRoute = routeSegment === 'reader' || Boolean(isAppMode?.());")
        ->and($bookmarkSource)->toContain('const allowByPurchase = typeof hasPurchased === \'boolean\' ? hasPurchased : true;')
        ->and($bookmarkSource)->toContain('!Boolean(actualProp?.value?.isPreview)');

    expect($containerSource)
        ->toContain('isAppMode,')
        ->and($containerSource)->toContain('} = useEpubBookmarks({');
});

it('pins epubjs dependency to forked release tag tarball', function (): void {
    $rootPackage = file_get_contents(base_path('package.json'));
    $rootLock = file_get_contents(base_path('pnpm-lock.yaml'));
    $submodulePackage = file_get_contents(base_path('epub-reader/package.json'));
    $submoduleLock = file_get_contents(base_path('epub-reader/pnpm-lock.yaml'));
    $patchlog = file_get_contents(base_path('docs/epub-reader/PATCHLOG.md'));

    $expectedTarball = 'https://codeload.github.com/lalalili/epub.js/tar.gz/v0.3.93';
    $releaseLink = 'https://github.com/lalalili/epub.js/releases/tag/v0.3.93';

    expect($rootPackage)
        ->toContain($expectedTarball)
        ->and($rootLock)->toContain($expectedTarball)
        ->and($submodulePackage)->toContain($expectedTarball)
        ->and($submoduleLock)->toContain($expectedTarball)
        ->and($patchlog)->toContain($releaseLink);
});
