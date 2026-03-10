<?php

it('uses configurable retry backoff for chunk payload fetching', function (): void {
    $source = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubChunkPayloadCache.js'));

    expect($source)
        ->toContain('resolveChunkRetryPolicy')
        ->and($source)->toContain('calculateRetryDelayMs')
        ->and($source)->toContain('maxRetries')
        ->and($source)->toContain('jitterRatio')
        ->and($source)->toContain('helpers?.devConsole?.warn?.(\'[ChunkPayload] retry\'');
});
