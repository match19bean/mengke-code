<?php

it('mounts reader notifications inside shadow dom host when available', function (): void {
    $container = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js')
    );

    expect($container)
        ->toContain('const resolveNotificationAppendTo = () => {')
        ->and($container)->toContain('rootNode instanceof ShadowRoot')
        ->and($container)->toContain('appendTo,')
        ->and($container)->toContain('const readerNotification = {')
        ->and($container)->toContain('ElNotification: readerNotification');
});
