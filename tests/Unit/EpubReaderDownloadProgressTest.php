<?php

test('epub reader shows download progress labels', function () {
    $component = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $chunks = file_get_contents(resource_path('js/Composables/useEpubChunks.js'));
    $chunkCore = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunkCoreImpl.js'));

    expect($component)
        ->toContain('離線下載進度')
        ->and($component)->toContain('完整下載進度')
        ->and($chunks)->toContain("export { useEpubChunks } from '@epub-reader/Composables/useEpubChunks'")
        ->and($chunkCore)->toContain('章節資料校驗失敗，請重新載入');
});
