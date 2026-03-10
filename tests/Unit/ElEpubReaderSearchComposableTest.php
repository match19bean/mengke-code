<?php

it('provides the epub search composable', function () {
    $composable = file_get_contents(resource_path('js/Composables/useEpubSearch.js'));

    expect($composable)
        ->toContain('useEpubSearch')
        ->and($composable)->toContain('searchInBook')
        ->and($composable)->toContain('goToSearchResult')
        ->and($composable)->toContain('findCfiFromRenderedContents');
});
