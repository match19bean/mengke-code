<?php

it('provides chunk asset replacement helpers', function (): void {
    $mainChunks = file_get_contents(resource_path('js/Composables/useEpubChunks.js'));
    $packageChunks = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunks.js'));
    $mainChunkAssetPipeline = file_get_contents(resource_path('js/Composables/useEpubChunkAssetPipeline.js'));
    $packageChunkAssetPipeline = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubChunkAssetPipeline.js')
    );
    $packageChunkCore = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunkCoreImpl.js'));

    foreach ([$mainChunks, $packageChunks] as $source) {
        expect($source)
            ->toContain("useEpubChunks");
    }

    expect($packageChunkCore)
        ->toContain('applyChunkAssetsToContents')
        ->and($mainChunkAssetPipeline)->toContain("export { useEpubChunkAssetPipeline } from '@epub-reader/Composables/useEpubChunkAssetPipeline';")
        ->and($packageChunkAssetPipeline)->toContain('const replaceDocumentAssets = async')
        ->and($packageChunkAssetPipeline)->toContain('applyChunkAssetsToContents');
});
