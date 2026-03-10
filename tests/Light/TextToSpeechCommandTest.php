<?php

use Illuminate\Support\Facades\Bus;
use Lalalili\TextToSpeech\Contracts\TextToSpeechServiceInterface;
use Lalalili\TextToSpeech\Jobs\GenerateTextToSpeechAudioJob;
use Lalalili\TextToSpeech\Services\TextToSpeechService;
use Lalalili\TextToSpeech\Support\DefaultCharacterCounter;
use Lalalili\TextToSpeech\Support\TextToSpeechHasher;
use Lalalili\TextToSpeech\TextToSpeechManager;

it('dispatches tts job from command', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    config()->set('text-to-speech.storage.disk', 'local');
    config()->set('filesystems.disks.local.url', 'http://localhost/storage');

    Bus::fake();

    $this->artisan('tts:synthesize', [
        'text'       => '測試文字',
        '--driver'   => 'azure',
        '--voice'    => 'zh-TW-HsiaoChenNeural',
        '--language' => 'zh-TW',
    ])->assertSuccessful();

    Bus::assertDispatched(GenerateTextToSpeechAudioJob::class);
});
