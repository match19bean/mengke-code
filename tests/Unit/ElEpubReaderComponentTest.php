<?php

it('wires reader composables for gestures, search, and prefetch', function () {
    $component = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $container = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'));
    $location = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubLocationData.js'));
    $navigation = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubPageNavigation.js'));
    $renderLifecycle = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubRenderLifecycle.js'));
    $coverAssetsProxy = file_get_contents(resource_path('js/Composables/useEpubCoverAssets.js'));
    $coverAssets = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubCoverAssets.js'));
    $uiControlsProxy = file_get_contents(resource_path('js/Composables/useEpubUiControls.js'));
    $uiControls = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubUiControls.js'));
    $readingModesProxy = file_get_contents(resource_path('js/Composables/useEpubReadingModes.js'));
    $readingModes = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReadingModes.js'));
    $bootstrapFlowProxy = file_get_contents(resource_path('js/Composables/useEpubBootstrapFlow.js'));
    $bootstrapFlow = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubBootstrapFlow.js'));
    $lifecycleCleanupProxy = file_get_contents(resource_path('js/Composables/useEpubLifecycleCleanup.js'));
    $lifecycleCleanup = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubLifecycleCleanup.js'));
    $propWatchersProxy = file_get_contents(resource_path('js/Composables/useEpubPropWatchers.js'));
    $propWatchers = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubPropWatchers.js'));
    $runtimeWatchersProxy = file_get_contents(resource_path('js/Composables/useEpubRuntimeWatchers.js'));
    $runtimeWatchers = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubRuntimeWatchers.js'));
    $stateWatchersProxy = file_get_contents(resource_path('js/Composables/useEpubStateWatchers.js'));
    $stateWatchers = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubStateWatchers.js'));
    $featureSetup = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderFeatureSetup.js'));
    $contentFeatureSetup = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContentFeatureSetup.js'));
    $loadingOrchestratorProxy = file_get_contents(resource_path('js/Composables/useEpubLoadingOrchestrator.js'));
    $loadingOrchestrator = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubLoadingOrchestrator.js'));

    expect($component)
        ->toContain('useEpubReaderContainer')
        ->and($container)->toContain('useEpubPrefetch')
        ->and($contentFeatureSetup)->toContain('useEpubRendition')
        ->and($contentFeatureSetup)->toContain('useEpubSearchSetup')
        ->and($contentFeatureSetup)->toContain('useReaderGestures')
        ->and($contentFeatureSetup)->toContain('cleanupIframeCopyProtection')
        ->and($contentFeatureSetup)->toContain('resolveLocationList')
        ->and($contentFeatureSetup)->toContain('resolveLocationCfi')
        ->and($container)->toContain('readingTimeSeconds')
        ->and($container)->toContain('readingTimeUpdatedAt')
        ->and($container)->toContain("chapterLabel: ''")
        ->and($container)->not->toContain('const adjustLocation')
        ->and($container)->not->toContain('handleTouchStart')
        ->and($container)->not->toContain('handleTouchEnd')
        ->and($container)->not->toContain('findCfiFromRenderedContents')
        ->and($container)->not->toContain('searchInChunks')
        ->and($container)->toContain('useEpubChapterLimits')
        ->and($container)->toContain('const { calculateChapterLimits } = useEpubChapterLimits')
        ->and($container)->toContain('useEpubReaderFeatureSetup')
        ->and($contentFeatureSetup)->toContain('useEpubCoverAssets')
        ->and($contentFeatureSetup)->toContain('useEpubPageNavigationSetup')
        ->and($featureSetup)->toContain('useEpubReaderUiFeatureSetup')
        ->and($featureSetup)->toContain('useEpubReaderModeBootstrapSetup')
        ->and($featureSetup)->toContain('cleanupIframeCopyProtection: contentFeatures.cleanupIframeCopyProtection')
        ->and($container)->toContain('useEpubLifecycleCleanup')
        ->and($container)->toContain('useEpubPropWatchers')
        ->and($container)->toContain('useEpubRuntimeWatchers')
        ->and($contentFeatureSetup)->toContain('useEpubStateWatchers')
        ->and($container)->toContain('useEpubLoadingOrchestratorSetup')
        ->and($container)->not->toContain('coverChunkAssetRetryToken += 1;')
        ->and($container)->not->toContain('const toggleFullscreen = () =>')
        ->and($container)->not->toContain('const paginatedMode = async () =>')
        ->and($container)->not->toContain('const scrollMode = async (percentageFromPaginated = null) =>')
        ->and($container)->not->toContain('const newVal = actualProp.value')
        ->and($container)->not->toContain('window.removeEventListener(\'pagehide\', handlePageHide);')
        ->and($container)->toContain('cleanupIframeCopyProtection();')
        ->and($container)->not->toContain('閱讀器傳入invalid JSON')
        ->and($container)->not->toContain('watch([currentPage, currentPercentage], () =>')
        ->and($container)->not->toContain('watch(isLoading, (value) =>')
        ->and($container)->not->toContain('async function loadEpub(productId, epubUrl, options = {})')
        ->and($navigation)->toContain('const handleChunkLimit')
        ->and($navigation)->toContain('resolveNextPagePrefetchOptions')
        ->and($navigation)->toContain('resolveChapterJumpPrefetchOptions')
        ->and($renderLifecycle)->toContain('const waitForBookReady')
        ->and($renderLifecycle)->toContain('const waitWithTimeout')
        ->and($coverAssetsProxy)->toContain('export { useEpubCoverAssets }')
        ->and($coverAssets)->toContain('const scheduleCoverChunkAssetRetries')
        ->and($coverAssets)->toContain('const bumpCoverRetryToken')
        ->and($uiControlsProxy)->toContain('export { useEpubUiControls }')
        ->and($uiControls)->toContain('const toggleFullscreen = () =>')
        ->and($uiControls)->toContain('const handleFontSize = async (value) =>')
        ->and($readingModesProxy)->toContain('export { useEpubReadingModes }')
        ->and($readingModes)->toContain('const paginatedMode = async () =>')
        ->and($readingModes)->toContain('const scrollMode = async (percentageFromPaginated = null) =>')
        ->and($readingModes)->toContain('const resolveViewerRenderWidth = () => {')
        ->and($readingModes)->toContain('const viewerRenderWidth = resolveViewerRenderWidth();')
        ->and($readingModes)->toContain('width: viewerRenderWidth,')
        ->and($readingModes)->toContain('resolveRelocatedPrefetchWindow')
        ->and($bootstrapFlowProxy)->toContain('export { useEpubBootstrapFlow }')
        ->and($bootstrapFlow)->toContain('const initializeReader = async () =>')
        ->and($bootstrapFlow)->toContain('const newVal = actualProp.value')
        ->and($lifecycleCleanupProxy)->toContain('export { useEpubLifecycleCleanup }')
        ->and($lifecycleCleanup)->toContain('const cleanupReaderLifecycle = () =>')
        ->and($lifecycleCleanup)->toContain('window.removeEventListener(\'pagehide\', handlePageHide);')
        ->and($propWatchersProxy)->toContain('export { useEpubPropWatchers }')
        ->and($propWatchers)->toContain('export const useEpubPropWatchers = ({')
        ->and($propWatchers)->toContain('() => props.epubReaderProp')
        ->and($propWatchers)->toContain('閱讀器傳入invalid JSON')
        ->and($runtimeWatchersProxy)->toContain('export { useEpubRuntimeWatchers }')
        ->and($runtimeWatchers)->toContain('export const useEpubRuntimeWatchers = ({')
        ->and($runtimeWatchers)->toContain('watch([currentPage, currentPercentage], () =>')
        ->and($stateWatchersProxy)->toContain('export { useEpubStateWatchers }')
        ->and($stateWatchers)->toContain('export const useEpubStateWatchers = ({')
        ->and($stateWatchers)->toContain('watch(isLoading, (value) =>')
        ->and($loadingOrchestratorProxy)->toContain('export { useEpubLoadingOrchestrator }')
        ->and($loadingOrchestrator)->toContain('export const useEpubLoadingOrchestrator = ({')
        ->and($loadingOrchestrator)->toContain('const loadEpub = async (productId, epubUrl, options = {}) =>')
        ->and($loadingOrchestrator)->toContain('const chunkBootstrapFallbackSessions = new Set();')
        ->and($loadingOrchestrator)->toContain('const shouldUseChunkRenderer = hasChunks && !forcePackage;')
        ->and($loadingOrchestrator)->toContain('const isDomExceptionError = (error) => {')
        ->and($loadingOrchestrator)->toContain('const canFallbackToPackageRenderer = ({ productId, packageSizeBytes }) => {')
        ->and($loadingOrchestrator)->toContain('packageSizeBytes > CHUNK_BOOTSTRAP_PKG_FALLBACK_MAX_BYTES')
        ->and($loadingOrchestrator)->toContain('chunkBootstrapFallbackSessions.add(productId);')
        ->and($loadingOrchestrator)->toContain('chunkRenderer:bootstrap:fallbackToPkgOnce')
        ->and($loadingOrchestrator)->not->toContain('const shouldUseChunkRenderer = hasChunks && !forcePackage && !isAppMode();')
        ->and($loadingOrchestrator)->not->toContain('[Recovery] app mode skips chunk renderer and uses pkg renderer')
        ->and($loadingOrchestrator)->not->toContain("setForcePackageFlag(productId, 'chunk_renderer_dom_exception');")
        ->and($loadingOrchestrator)->toContain('window.__EPUB_LAST_TRANSPORT_CONTEXT__ = context;')
        ->and($bootstrapFlow)->toContain("logBootstrapEvent('waitForBookReady:start', newVal.productId);")
        ->and($bootstrapFlow)->toContain("logBootstrapEvent('initialDisplay:start', newVal.productId, {")
        ->and($renderLifecycle)->not->toContain('chapterLabel')
        ->and($location)->toContain('const resolveFirstSpineHref')
        ->and($renderLifecycle)->toContain('const waitForRenditionRendered')
        ->and($renderLifecycle)->toContain('displayerror');
});

it('exposes annotation center for bookmarks and highlights in both reader components', function () {
    $component = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $submoduleComponent = file_get_contents(
        base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'),
    );
    $uiControls = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubUiControls.js'),
    );

    expect($component)
        ->toContain("const annotationActiveTab = ref('bookmark');")
        ->and($component)->toContain("drawerActiveTab.value = 'annotation';")
        ->and($component)->toContain("title=\"註記\"")
        ->and($component)->toContain("{ key: 'annotation', label: '註記' }")
        ->and($component)->toContain('劃線與筆記')
        ->and($submoduleComponent)->toContain("const annotationActiveTab = ref('bookmark');")
        ->and($submoduleComponent)->toContain("drawerActiveTab.value = 'annotation';")
        ->and($submoduleComponent)->toContain("title=\"註記\"")
        ->and($submoduleComponent)->toContain("{ key: 'annotation', label: '註記' }")
        ->and($submoduleComponent)->toContain('劃線與筆記')
        ->and($uiControls)->toContain('annotation:')
        ->and($uiControls)->toContain('viewBox="0 0 24 24"');
});

it('supports reading presets and app shell offline download actions', function () {
    $component = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $submoduleComponent = file_get_contents(
        base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'),
    );
    $container = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'),
    );
    $featureSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderFeatureSetup.js'),
    );
    $contentFeatureSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContentFeatureSetup.js'),
    );
    $uiFeatureSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderUiFeatureSetup.js'),
    );
    $modeBootstrapSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderModeBootstrapSetup.js'),
    );
    $readingModesSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReadingModesSetup.js'),
    );
    $readingModes = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReadingModes.js'),
    );
    $themeSettings = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubThemeSettings.js'),
    );
    $rendition = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubRendition.js'),
    );
    $drawerStyles = file_get_contents(resource_path('scss/element-plus.scss'));
    $submoduleDrawerStyles = file_get_contents(
        base_path('epub-reader/resources/scss/element-plus.scss'),
    );
    $readerChromeStyles = file_get_contents(resource_path('scss/basic-format.scss'));
    $submoduleReaderChromeStyles = file_get_contents(
        base_path('epub-reader/resources/scss/basic-format.scss'),
    );

    expect($component)
        ->toContain('閱讀預設')
        ->and($component)->not->toContain('夜間模式')
        ->and($component)->toContain("source: 'drawerFooter'")
        ->and($component)->toContain('返回書櫃')
        ->and($component)->toContain('drawerThemeKey')
        ->and($component)->toContain('selectedReadingPresetKey.value === presetKey')
        ->and($component)->toContain('@click="applyReadingPreset(preset.key)"')
        ->and($component)->toContain('v-if="ttsFeatureEnabled && canUseTts"')
        ->and($component)->toContain('v-if="!isAppMode()"')
        ->and($component)->toContain("const appChromeRailWidthClass = 'mx-auto w-full max-w-none';")
        ->and($component)->toContain("const appContentRailWidthClass = 'mx-auto w-[calc(100%-24px)] max-w-none';")
        ->and($component)->toContain('const appChromeRailStyle = computed(() =>')
        ->and($component)->toContain('const appContentRailStyle = computed(() =>')
        ->and($component)->toContain("width: 'calc(100% - 24px)'")
        ->and($component)->toContain('const sharedReaderRailClass = computed(() =>')
        ->and($component)->toContain('const readerContentRailClass = computed(() =>')
        ->and($component)->toContain('const showAppEdgePageHotzones = computed(')
        ->and($component)->toContain('const showChromePageButtons = computed(')
        ->and($component)->toContain(':class="readerContentRailClass"')
        ->and($component)->toContain(':style="appContentRailStyle"')
        ->and($component)->toContain(':style="appChromeRailStyle"')
        ->and($component)->toContain('class="relative flex min-h-0 h-full w-full flex-col overflow-hidden"')
        ->and($component)->toContain('class="slow-blur-transition min-h-0 w-full overflow-hidden"')
        ->and($component)->toContain(':style="appEdgeHotzoneStyle"')
        ->and($component)->toContain('aria-label="上一頁熱區"')
        ->and($component)->toContain('aria-label="下一頁熱區"')
        ->and($component)->toContain('v-if="showLegacyFloatingPageButtons"')
        ->and($component)->toContain('v-if="showChromePageButtons"')
        ->and($component)->toContain('class="flex items-start justify-between gap-3"')
        ->and($component)->toContain('class="min-w-0 flex-1"')
        ->and($component)->toContain('class="shrink-0 whitespace-nowrap text-sm font-semibold tabular-nums"')
        ->and($submoduleComponent)->toContain("source: 'drawerFooter'")
        ->and($submoduleComponent)->toContain('返回書櫃')
        ->and($submoduleComponent)->not->toContain('夜間模式')
        ->and($submoduleComponent)->toContain('v-if="ttsFeatureEnabled && canUseTts"')
        ->and($submoduleComponent)->toContain('v-if="!isAppMode()"')
        ->and($submoduleComponent)->toContain("const appChromeRailWidthClass = 'mx-auto w-full max-w-none';")
        ->and($submoduleComponent)->toContain("const appContentRailWidthClass = 'mx-auto w-[calc(100%-24px)] max-w-none';")
        ->and($submoduleComponent)->toContain('const appChromeRailStyle = computed(() =>')
        ->and($submoduleComponent)->toContain('const appContentRailStyle = computed(() =>')
        ->and($submoduleComponent)->toContain('const sharedReaderRailClass = computed(() =>')
        ->and($submoduleComponent)->toContain('const showAppEdgePageHotzones = computed(')
        ->and($submoduleComponent)->toContain('const showChromePageButtons = computed(')
        ->and($submoduleComponent)->toContain(':style="appContentRailStyle"')
        ->and($submoduleComponent)->toContain(':style="appChromeRailStyle"')
        ->and($submoduleComponent)->toContain('class="relative flex min-h-0 h-full w-full flex-col overflow-hidden"')
        ->and($submoduleComponent)->toContain(':class="readerContentRailClass"')
        ->and($submoduleComponent)->toContain('class="slow-blur-transition min-h-0 w-full overflow-hidden"')
        ->and($submoduleComponent)->toContain('aria-label="上一頁熱區"')
        ->and($submoduleComponent)->toContain('aria-label="下一頁熱區"')
        ->and($submoduleComponent)->toContain('v-if="showChromePageButtons"')
        ->and($submoduleComponent)->toContain('class="flex items-start justify-between gap-3"')
        ->and($submoduleComponent)->toContain('class="min-w-0 flex-1"')
        ->and($submoduleComponent)->toContain('class="shrink-0 whitespace-nowrap text-sm font-semibold tabular-nums"')
        ->and($container)->toContain('const selectedReadingPresetKey = computed(() => resolveSelectedReadingPresetKey());')
        ->and($container)->toContain('const handleAppShellReaderAction = async () => {')
        ->and($container)->toContain("actionType === 'downloadOffline' || actionType === 'retryOfflineDownload'")
        ->and($featureSetup)->toContain('readingPresets: contentFeatures.readingPresets')
        ->and($featureSetup)->toContain('applyReadingPreset: contentFeatures.applyReadingPreset')
        ->and($contentFeatureSetup)->toContain('viewer: state.viewer')
        ->and($contentFeatureSetup)->toContain('isAppMode: runtime.isAppMode')
        ->and($modeBootstrapSetup)->toContain('isAppMode: runtime.isAppMode')
        ->and($readingModesSetup)->toContain('isAppMode,')
        ->and($readingModes)->toContain('const shouldUseAppZeroGap =')
        ->and($readingModes)->toContain("...(shouldUseAppZeroGap ? { gap: 0 } : {}),")
        ->and($contentFeatureSetup)->toContain('resolveSelectedReadingPresetKey')
        ->and($uiFeatureSetup)->toContain('themeModeValue: uiState.themeModeValue')
        ->and($themeSettings)->toContain('SEPIA_BACKGROUND')
        ->and($themeSettings)->toContain("label: '柔和'")
        ->and($themeSettings)->toContain('themeMode: 3')
        ->and($themeSettings)->toContain('const shouldUseAppReaderSpacing = isAppMode?.() && !isVertical;')
        ->and($themeSettings)->toContain('const appContentFlowStyle = shouldUseAppReaderSpacing')
        ->and($themeSettings)->toContain("margin: '0'")
        ->and($themeSettings)->toContain("'body > *': appContentFlowStyle")
        ->and($themeSettings)->toContain("'section, article, main, div.chapter': appContentFlowStyle")
        ->and($themeSettings)->toContain('const syncViewerThemeSurface = (surfaceColor) => {')
        ->and($themeSettings)->toContain('viewer?.value?.querySelectorAll?.(\'iframe\')?.forEach')
        ->and($rendition)->toContain('resolveChapterInfo')
        ->and($rendition)->toContain('const resolveRelocatedChapterLabel = (location) =>')
        ->and($rendition)->toContain('postReadData.value.chapterLabel = resolveRelocatedChapterLabel')
        ->and($drawerStyles)->toContain('.epub-reader-soft-drawer')
        ->and($drawerStyles)->toContain('.epub-reader-soft-overlay')
        ->and($drawerStyles)->toContain('.epub-reader-drawer-footer')
        ->and($submoduleDrawerStyles)->toContain('.epub-reader-soft-drawer')
        ->and($readerChromeStyles)->toContain('padding-left: max(12px, env(safe-area-inset-left, 0px));')
        ->and($readerChromeStyles)->toContain('padding-right: max(12px, env(safe-area-inset-right, 0px));')
        ->and($submoduleReaderChromeStyles)->toContain('padding-left: max(12px, env(safe-area-inset-left, 0px));')
        ->and($submoduleReaderChromeStyles)->toContain('padding-right: max(12px, env(safe-area-inset-right, 0px));');
});
