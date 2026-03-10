<?php

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Lalalili\TextToSpeech\Contracts\TextToSpeechServiceInterface;
use Lalalili\TextToSpeech\Jobs\GenerateTextToSpeechAudioJob;
use Lalalili\TextToSpeech\Services\TextToSpeechService;
use Lalalili\TextToSpeech\Support\DefaultCharacterCounter;
use Lalalili\TextToSpeech\Support\TextToSpeechHasher;
use Lalalili\TextToSpeech\Support\TextToSpeechOptions;
use Lalalili\TextToSpeech\TextToSpeechManager;

it('dispatches text to speech generation job', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    config()->set('text-to-speech.storage.disk', 'local');
    config()->set('filesystems.disks.local.url', 'http://localhost/storage');

    Storage::fake('local');
    Bus::fake();

    $service = app(TextToSpeechServiceInterface::class);
    $options = TextToSpeechOptions::fromConfig();

    $service->queue('測試文字', $options);

    Bus::assertDispatched(GenerateTextToSpeechAudioJob::class, function (GenerateTextToSpeechAudioJob $job): bool {
        return $job->tries === 3
            && $job->backoff === [30, 120, 300];
    });
});

it('stores input for retry in meta', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    config()->set('text-to-speech.storage.disk', 'local');
    config()->set('filesystems.disks.local.url', 'http://localhost/storage');

    Storage::fake('local');
    Bus::fake();

    $service = app(TextToSpeechServiceInterface::class);
    $options = TextToSpeechOptions::fromConfig();

    $request = $service->queue('可重試內容', $options);

    expect($request->meta['input'] ?? null)->toBe('可重試內容');
});

it('wraps google driver errors with runtime exception', function () {
    $driver = new class () implements \Lalalili\TextToSpeech\Contracts\TextToSpeechDriverInterface {
        public function synthesize(string $input, TextToSpeechOptions $options): string
        {
            throw new RuntimeException('Google Text-to-Speech request failed: boom');
        }
    };

    $service = new TextToSpeechService(
        new class ($driver) extends TextToSpeechManager {
            public function __construct(private \Lalalili\TextToSpeech\Contracts\TextToSpeechDriverInterface $driver)
            {
            }

            public function driver($name = null)
            {
                return $this->driver;
            }
        },
        new DefaultCharacterCounter(),
        new TextToSpeechHasher(),
    );

    $options = TextToSpeechOptions::fromConfig();

    $service->synthesizeSync('測試文字', $options);
})->throws(RuntimeException::class, 'Google Text-to-Speech request failed: boom');
