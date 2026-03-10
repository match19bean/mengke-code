<?php

it('versions chunk manifest cache keys by manifest version', function (): void {
    $mainChunks = file_get_contents(resource_path('js/Composables/useEpubChunks.js'));
    $packageChunkCore = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunkCoreImpl.js'));

    expect($mainChunks)
        ->toContain("export { useEpubChunks } from '@epub-reader/Composables/useEpubChunks'")
        ->and($packageChunkCore)->toContain('resolveManifestKeyVersion')
        ->and($packageChunkCore)->toContain('getManifestVersionKey')
        ->and($packageChunkCore)->toContain('getOfflineManifestKey')
        ->and($packageChunkCore)->toContain('getOfflineChunkMetaKey')
        ->and($packageChunkCore)->toContain('getOfflineChunkKey')
        ->and($packageChunkCore)->toContain('hydrateStartPackMetaFromCache')
        ->and($packageChunkCore)->toContain('memoryChunkCache');
});
