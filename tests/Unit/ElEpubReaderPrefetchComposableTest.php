<?php

it('provides the epub prefetch composable', function () {
    $composable = file_get_contents(resource_path('js/Composables/useEpubPrefetch.js'));

    expect($composable)
        ->toContain('useEpubPrefetch')
        ->and($composable)->toContain('prefetchNextChapterChunk')
        ->and($composable)->toContain('normalizeWindowConfig')
        ->and($composable)->toContain('behindDepth')
        ->and($composable)->toContain('buildChunkPathCandidates')
        ->and($composable)->toContain('resolveResourceUrl');
});
