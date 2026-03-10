<?php

use App\Filament\Plugins\YoutubeRichContentPlugin;

it('shorts 連結會轉成 embed', function (): void {
    $plugin = new YoutubeRichContentPlugin();
    $method = new ReflectionMethod($plugin, 'convertToEmbedUrl');
    $method->setAccessible(true);

    $url = 'https://youtube.com/shorts/x8bNNPSfcww?si=4EjBH-CkQ7Nt9IET';

    expect($method->invoke($plugin, $url))
        ->toBe('https://www.youtube.com/embed/x8bNNPSfcww');
});

it('shorts 網址包含 www 也可轉換', function (): void {
    $plugin = new YoutubeRichContentPlugin();
    $method = new ReflectionMethod($plugin, 'convertToEmbedUrl');
    $method->setAccessible(true);

    $url = 'https://www.youtube.com/shorts/x8bNNPSfcww';

    expect($method->invoke($plugin, $url))
        ->toBe('https://www.youtube.com/embed/x8bNNPSfcww');
});
