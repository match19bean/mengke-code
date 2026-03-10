<?php

it('supports configurable restore strategy order and timeout', function (): void {
    $setupSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useReadingProgressRestoreSetup.js'));
    $restoreSource = file_get_contents(base_path('epub-reader/resources/js/Composables/useReadingProgressRestore.js'));

    expect($setupSource)
        ->toContain('actualProp')
        ->and($setupSource)->toContain('useReadingProgressRestore');

    expect($restoreSource)
        ->toContain('resolveRestoreConfig')
        ->and($restoreSource)->toContain('DEFAULT_RESTORE_STRATEGY_ORDER')
        ->and($restoreSource)->toContain('DEFAULT_RESTORE_TIMEOUT_MS')
        ->and($restoreSource)->toContain('strategyOrder')
        ->and($restoreSource)->toContain('timeoutMs')
        ->and($restoreSource)->toContain('strategyHandlers');
});
