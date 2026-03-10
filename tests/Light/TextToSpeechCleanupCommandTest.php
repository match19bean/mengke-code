<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Lalalili\TextToSpeech\Models\TextToSpeechRequest;

it('cleans up old text-to-speech files and records', function () {
    Storage::fake('local');

    $oldDate = CarbonImmutable::now()->subDays(40);
    $freshDate = CarbonImmutable::now()->subDays(5);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-old',
        'driver'                => 'azure',
        'input_type'            => 'text',
        'voice'                 => 'zh-TW-HsiaoChenNeural',
        'language_code'         => 'zh-TW',
        'speaking_rate'         => 1.0,
        'pitch'                 => 0.0,
        'audio_format'          => 'mp3',
        'sample_rate_hertz'     => null,
        'effects_profile_id'    => null,
        'character_count'       => 100,
        'estimated_cost_micros' => 200,
        'limit_exceeded'        => false,
        'retry_count'           => 0,
        'cache_hit'             => false,
        'status'                => TextToSpeechRequest::STATUS_READY,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-old.mp3',
        'url'                   => null,
        'error_message'         => null,
        'last_error_code'       => null,
        'meta'                  => [],
        'created_at'            => $oldDate,
        'updated_at'            => $oldDate,
    ]);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-fresh',
        'driver'                => 'azure',
        'input_type'            => 'text',
        'voice'                 => 'zh-TW-HsiaoChenNeural',
        'language_code'         => 'zh-TW',
        'speaking_rate'         => 1.0,
        'pitch'                 => 0.0,
        'audio_format'          => 'mp3',
        'sample_rate_hertz'     => null,
        'effects_profile_id'    => null,
        'character_count'       => 100,
        'estimated_cost_micros' => 200,
        'limit_exceeded'        => false,
        'retry_count'           => 0,
        'cache_hit'             => false,
        'status'                => TextToSpeechRequest::STATUS_READY,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-fresh.mp3',
        'url'                   => null,
        'error_message'         => null,
        'last_error_code'       => null,
        'meta'                  => [],
        'created_at'            => $freshDate,
        'updated_at'            => $freshDate,
    ]);

    Storage::disk('local')->put('tts/hash-old.mp3', 'old-audio');
    Storage::disk('local')->put('tts/hash-fresh.mp3', 'fresh-audio');

    $exitCode = Artisan::call('tts:cleanup', ['--days' => 30, '--dry-run' => false]);

    expect($exitCode)->toBe(0);
    expect(TextToSpeechRequest::query()->where('hash', 'hash-old')->exists())->toBeFalse();
    expect(TextToSpeechRequest::query()->where('hash', 'hash-fresh')->exists())->toBeTrue();
    expect(Storage::disk('local')->exists('tts/hash-old.mp3'))->toBeFalse();
    expect(Storage::disk('local')->exists('tts/hash-fresh.mp3'))->toBeTrue();
});
