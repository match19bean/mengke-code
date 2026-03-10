<?php

use Illuminate\Support\Facades\Bus;
use Lalalili\TextToSpeech\Contracts\TextToSpeechServiceInterface;
use Lalalili\TextToSpeech\Services\TextToSpeechService;
use Lalalili\TextToSpeech\Support\DefaultCharacterCounter;
use Lalalili\TextToSpeech\Support\TextToSpeechHasher;
use Lalalili\TextToSpeech\Support\TextToSpeechOptions;
use Lalalili\TextToSpeech\TextToSpeechManager;

it('rejects ssml input when not allowed', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    config()->set('text-to-speech.security.allow_ssml', false);

    $options = TextToSpeechOptions::fromConfig();
    $options->inputType = 'ssml';

    Bus::fake();

    $service = app(TextToSpeechServiceInterface::class);

    $service->queue('<speak>Test</speak>', $options);
})->throws(InvalidArgumentException::class, 'SSML input is not allowed.');

it('rejects voice not in allow list', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    config()->set('text-to-speech.drivers.azure.allowed_voices', ['zh-TW-HsiaoChenNeural']);

    $options = TextToSpeechOptions::fromConfig('azure');
    $options->voice = 'zh-TW-YunJheNeural';
    $options->driver = 'azure';

    Bus::fake();

    $service = app(TextToSpeechServiceInterface::class);

    $service->queue('測試文字', $options);
})->throws(InvalidArgumentException::class, 'Unsupported voice.');

it('requires voice and language', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    $options = TextToSpeechOptions::fromConfig('azure');
    $options->voice = '';
    $options->languageCode = '';
    $options->driver = 'azure';

    $service = app(TextToSpeechServiceInterface::class);

    $service->queue('測試文字', $options);
})->throws(InvalidArgumentException::class, 'Voice is required.');

it('rejects disallowed ssml tags', function () {
    app()->bind(TextToSpeechServiceInterface::class, function ($app) {
        return new TextToSpeechService(
            $app->make(TextToSpeechManager::class),
            $app->make(DefaultCharacterCounter::class),
            $app->make(TextToSpeechHasher::class),
        );
    });

    config()->set('text-to-speech.security.allow_ssml', true);
    config()->set('text-to-speech.security.ssml_allowed_tags', 'speak,voice');
    config()->set('text-to-speech.security.ssml_disallowed_tags', 'audio');

    $options = TextToSpeechOptions::fromConfig();
    $options->inputType = 'ssml';

    $service = app(TextToSpeechServiceInterface::class);

    $service->queue('<speak><audio src="x"/></speak>', $options);
})->throws(InvalidArgumentException::class, 'SSML tag "audio" is not allowed.');
