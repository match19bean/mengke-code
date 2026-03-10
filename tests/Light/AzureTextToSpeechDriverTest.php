<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Lalalili\TextToSpeech\Drivers\AzureTextToSpeechDriver;
use Lalalili\TextToSpeech\Support\TextToSpeechOptions;

it('sends azure tts request with ssml and output format', function () {
    config()->set('text-to-speech.drivers.azure.key', 'test-key');
    config()->set('text-to-speech.drivers.azure.region', 'eastus');
    config()->set('text-to-speech.drivers.azure.user_agent', 'tts-test');
    config()->set('text-to-speech.drivers.azure.output_format', null);

    $options = new TextToSpeechOptions(
        inputType: 'text',
        voice: 'zh-TW-HsiaoChenNeural',
        languageCode: 'zh-TW',
        speakingRate: 1.0,
        pitch: 0.0,
        audioFormat: 'mp3',
    );

    Http::fake(function (Request $request) {
        expect($request->method())->toBe('POST');
        expect($request->url())->toBe('https://eastus.tts.speech.microsoft.com/cognitiveservices/v1');
        expect($request->header('Ocp-Apim-Subscription-Key')[0])->toBe('test-key');
        expect($request->header('X-Microsoft-OutputFormat')[0])->toBe('audio-16khz-128kbitrate-mono-mp3');
        expect($request->header('User-Agent')[0])->toBe('tts-test');
        expect($request->body())->toContain('<speak');
        expect($request->body())->toContain('zh-TW-HsiaoChenNeural');

        return Http::response('audio-bytes', 200);
    });

    $driver = new AzureTextToSpeechDriver();

    $result = $driver->synthesize('測試文字', $options);

    expect($result)->toBe('audio-bytes');
});

it('retries on configured status codes', function () {
    config()->set('text-to-speech.drivers.azure.key', 'test-key');
    config()->set('text-to-speech.drivers.azure.region', 'eastus');
    config()->set('text-to-speech.drivers.azure.retry_times', 2);
    config()->set('text-to-speech.drivers.azure.retry_sleep_ms', 0);
    config()->set('text-to-speech.drivers.azure.retry_on_statuses', [500]);

    $options = new TextToSpeechOptions(
        inputType: 'text',
        voice: 'zh-TW-HsiaoChenNeural',
        languageCode: 'zh-TW',
        speakingRate: 1.0,
        pitch: 0.0,
        audioFormat: 'mp3',
    );

    Http::fakeSequence()
        ->push('error', 500, ['Content-Type' => 'application/json'])
        ->push('audio-bytes', 200, ['Content-Type' => 'audio/mpeg']);

    $driver = new AzureTextToSpeechDriver();

    $result = $driver->synthesize('測試文字', $options);

    expect($result)->toBe('audio-bytes');
});

it('throws when azure key is missing', function () {
    config()->set('text-to-speech.drivers.azure.key', null);
    config()->set('text-to-speech.drivers.azure.region', 'eastus');

    $options = new TextToSpeechOptions(
        inputType: 'text',
        voice: 'zh-TW-HsiaoChenNeural',
        languageCode: 'zh-TW',
        speakingRate: 1.0,
        pitch: 0.0,
        audioFormat: 'mp3',
    );

    $driver = new AzureTextToSpeechDriver();

    $driver->synthesize('測試文字', $options);
})->throws(RuntimeException::class, 'Azure Text-to-Speech key is not configured.');
