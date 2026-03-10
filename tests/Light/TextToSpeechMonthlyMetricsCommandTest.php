<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Lalalili\TextToSpeech\Models\TextToSpeechMonthlyMetric;
use Lalalili\TextToSpeech\Models\TextToSpeechRequest;

it('aggregates monthly metrics by driver', function () {
    $date = CarbonImmutable::parse('2026-02-15 10:00:00');
    $otherDate = CarbonImmutable::parse('2026-03-02 10:00:00');

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-month-one',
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
        'retry_count'           => 1,
        'cache_hit'             => true,
        'status'                => TextToSpeechRequest::STATUS_READY,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-month-one.mp3',
        'url'                   => null,
        'error_message'         => null,
        'last_error_code'       => null,
        'meta'                  => [],
        'created_at'            => $date,
        'updated_at'            => $date,
    ]);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-month-two',
        'driver'                => 'azure',
        'input_type'            => 'text',
        'voice'                 => 'zh-TW-HsiaoChenNeural',
        'language_code'         => 'zh-TW',
        'speaking_rate'         => 1.0,
        'pitch'                 => 0.0,
        'audio_format'          => 'mp3',
        'sample_rate_hertz'     => null,
        'effects_profile_id'    => null,
        'character_count'       => 80,
        'estimated_cost_micros' => 160,
        'limit_exceeded'        => false,
        'retry_count'           => 0,
        'cache_hit'             => false,
        'status'                => TextToSpeechRequest::STATUS_FAILED,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-month-two.mp3',
        'url'                   => null,
        'error_message'         => 'failed',
        'last_error_code'       => '500',
        'meta'                  => [],
        'created_at'            => $date,
        'updated_at'            => $date,
    ]);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-month-three',
        'driver'                => 'google',
        'input_type'            => 'text',
        'voice'                 => 'cmn-TW-Wavenet-A',
        'language_code'         => 'cmn-TW',
        'speaking_rate'         => 1.0,
        'pitch'                 => 0.0,
        'audio_format'          => 'mp3',
        'sample_rate_hertz'     => null,
        'effects_profile_id'    => null,
        'character_count'       => 50,
        'estimated_cost_micros' => 100,
        'limit_exceeded'        => false,
        'retry_count'           => 2,
        'cache_hit'             => true,
        'status'                => TextToSpeechRequest::STATUS_READY,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-month-three.mp3',
        'url'                   => null,
        'error_message'         => null,
        'last_error_code'       => null,
        'meta'                  => [],
        'created_at'            => $date,
        'updated_at'            => $date,
    ]);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-month-four',
        'driver'                => 'azure',
        'input_type'            => 'text',
        'voice'                 => 'zh-TW-HsiaoChenNeural',
        'language_code'         => 'zh-TW',
        'speaking_rate'         => 1.0,
        'pitch'                 => 0.0,
        'audio_format'          => 'mp3',
        'sample_rate_hertz'     => null,
        'effects_profile_id'    => null,
        'character_count'       => 40,
        'estimated_cost_micros' => 80,
        'limit_exceeded'        => false,
        'retry_count'           => 0,
        'cache_hit'             => false,
        'status'                => TextToSpeechRequest::STATUS_READY,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-month-four.mp3',
        'url'                   => null,
        'error_message'         => null,
        'last_error_code'       => null,
        'meta'                  => [],
        'created_at'            => $otherDate,
        'updated_at'            => $otherDate,
    ]);

    $exitCode = Artisan::call('tts:aggregate-monthly', ['--month' => '2026-02']);

    expect($exitCode)->toBe(0);

    $azureMetric = TextToSpeechMonthlyMetric::query()
        ->whereDate('month', '2026-02-01')
        ->where('driver', 'azure')
        ->first();

    expect($azureMetric)->not->toBeNull()
        ->and($azureMetric->requests_count)->toBe(2)
        ->and($azureMetric->success_count)->toBe(1)
        ->and($azureMetric->failed_count)->toBe(1)
        ->and($azureMetric->retry_requests_count)->toBe(1)
        ->and($azureMetric->retry_count_sum)->toBe(1)
        ->and($azureMetric->cache_hit_count)->toBe(1)
        ->and($azureMetric->character_count_sum)->toBe(180)
        ->and($azureMetric->estimated_cost_micros_sum)->toBe(360);

    $googleMetric = TextToSpeechMonthlyMetric::query()
        ->whereDate('month', '2026-02-01')
        ->where('driver', 'google')
        ->first();

    expect($googleMetric)->not->toBeNull()
        ->and($googleMetric->requests_count)->toBe(1)
        ->and($googleMetric->success_count)->toBe(1)
        ->and($googleMetric->failed_count)->toBe(0)
        ->and($googleMetric->retry_requests_count)->toBe(1)
        ->and($googleMetric->retry_count_sum)->toBe(2)
        ->and($googleMetric->cache_hit_count)->toBe(1)
        ->and($googleMetric->character_count_sum)->toBe(50)
        ->and($googleMetric->estimated_cost_micros_sum)->toBe(100);
});
