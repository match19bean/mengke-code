<?php

it('provides the reader gesture composable', function () {
    $composable = file_get_contents(resource_path('js/Composables/useReaderGestures.js'));

    expect($composable)
        ->toContain('useReaderGestures')
        ->and($composable)->toContain('bindContentGestures')
        ->and($composable)->toContain('handleTouchStart')
        ->and($composable)->toContain('handleTouchEnd')
        ->and($composable)->toContain('appSelectionPhase')
        ->and($composable)->toContain("if (appSelectionPhase?.value !== 'idle') return;");
});
