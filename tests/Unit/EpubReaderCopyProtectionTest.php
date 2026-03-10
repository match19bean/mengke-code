<?php

it('keeps app long press selection available while preserving copy protection hooks', function (): void {
    $copyProtectionSource = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubCopyProtection.js'),
    );
    $contentFeatureSource = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContentFeatureSetup.js'),
    );
    $highlightsSource = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubHighlights.js'),
    );
    $mainComponentSource = file_get_contents(
        resource_path('js/Components/ElEpubReader.ce.vue'),
    );
    $packageComponentSource = file_get_contents(
        base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'),
    );

    expect($copyProtectionSource)
        ->toContain('isAppMode = () => false')
        ->and($copyProtectionSource)->toContain("getAppSelectionPhase = () => 'idle'")
        ->and($copyProtectionSource)->toContain('const shouldBlockContextMenu = !isAppMode?.();')
        ->and($copyProtectionSource)->toContain("? ['contextmenu', 'copy', 'cut', 'paste']")
        ->and($copyProtectionSource)->toContain(": ['copy', 'cut', 'paste'];")
        ->and($copyProtectionSource)->toContain('if (shouldBlockContextMenu) {')
        ->and($copyProtectionSource)->toContain("return getAppSelectionPhase?.() !== 'selecting';")
        ->and($copyProtectionSource)->toContain('if (shouldNotifyBlockedAction()) {');

    expect($contentFeatureSource)
        ->toContain('isAppMode: runtime.isAppMode')
        ->and($contentFeatureSource)->toContain('getAppSelectionPhase: () => uiState.appSelectionPhase.value')
        ->and($contentFeatureSource)->toContain('appSelectionPhase: uiState.appSelectionPhase')
        ->and($contentFeatureSource)->toContain('appSelectionActionVisible: uiState.appSelectionActionVisible')
        ->and($contentFeatureSource)->toContain('openPendingHighlightDialog')
        ->and($contentFeatureSource)->toContain('clearPendingHighlightSelection');

    expect($highlightsSource)
        ->toContain('const APP_SELECTION_SETTLE_MS = 500;')
        ->and($highlightsSource)->toContain('const isNativeAppSelectionTouchActive = () => {')
        ->and($highlightsSource)->toContain('window.__EPUB_APP_SELECTION_WINDOW_TOUCH_ACTIVE__ === true')
        ->and($highlightsSource)->toContain('window.__EPUB_APP_SELECTION_TOUCH_ACTIVE__ === true')
        ->and($highlightsSource)->toContain('scheduleAppSelectionReady')
        ->and($highlightsSource)->toContain('binding.touchActive = true;')
        ->and($highlightsSource)->toContain('binding.touchActive = false;')
        ->and($highlightsSource)->toContain("doc.addEventListener('touchstart', binding.touchStartHandler, { passive: true });")
        ->and($highlightsSource)->toContain("doc.addEventListener('touchend', binding.touchEndHandler, { passive: true });")
        ->and($highlightsSource)->toContain('if (binding.touchActive || isNativeAppSelectionTouchActive()) {')
        ->and($highlightsSource)->toContain("setAppSelectionState('dialog');")
        ->and($highlightsSource)->toContain('clearTrackedDomSelections();')
        ->and($highlightsSource)->toContain('showDialog.value = true;')
        ->and($highlightsSource)->toContain('cleanupHighlightSelectionSession')
        ->and($highlightsSource)->toContain("if (appSelectionPhase?.value === 'dialog') {");

    expect($mainComponentSource)
        ->toContain('const shouldShowReaderChrome = computed(')
        ->and($mainComponentSource)->toContain('clearPendingHighlightSelection')
        ->and($mainComponentSource)->not->toContain('shouldShowSelectionActionBar');

    expect($packageComponentSource)
        ->toContain('const shouldShowReaderChrome = computed(')
        ->and($packageComponentSource)->toContain('clearPendingHighlightSelection')
        ->and($packageComponentSource)->not->toContain('shouldShowSelectionActionBar');
});
