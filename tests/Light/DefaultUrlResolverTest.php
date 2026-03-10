<?php

use Lalalili\TextToSpeech\Support\DefaultUrlResolver;

it('falls back to url when temporary url is not supported', function () {
    config()->set('filesystems.disks.local', [
        'driver'     => 'local',
        'root'       => storage_path('app'),
        'url'        => 'http://localhost/storage',
        'visibility' => 'private',
        'throw'      => false,
    ]);

    config()->set('text-to-speech.storage.visibility', null);
    config()->set('text-to-speech.storage.temporary_url_ttl_minutes', 15);

    $resolver = new DefaultUrlResolver();

    $url = $resolver::resolve('local', 'tts/example.mp3', 15);

    expect($url)->toBe('http://localhost/storage/tts/example.mp3');
});
