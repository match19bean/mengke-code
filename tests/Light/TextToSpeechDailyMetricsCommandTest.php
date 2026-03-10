<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Lalalili\TextToSpeech\Models\TextToSpeechDailyMetric;
use Lalalili\TextToSpeech\Models\TextToSpeechRequest;

it('aggregates daily metrics by driver', function () {
    $date = CarbonImmutable::parse('2026-02-04 10:00:00');

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-one',
        'driver'                => 'azure',
        'input_type'            => 'text',
        'voice'                 => 'zh-TW-HsiaoChenNeural',
        'language_code'         => 'zh-TW',
        'speaking_rate'         => 1.0,
        'pitch'                 => 0.0,
        'audio_format'          => 'mp3',
        'sample_rate_hertz'     => null,
        'effects_profile_id'    => null,
        'character_count'       => 120,
        'estimated_cost_micros' => 240,
        'limit_exceeded'        => false,
        'retry_count'           => 1,
        'cache_hit'             => true,
        'status'                => TextToSpeechRequest::STATUS_READY,
        'disk'                  => 'local',
        'path'                  => 'tts/hash-one.mp3',
        'url'                   => null,
        'error_message'         => null,
        'meta'                  => [],
        'created_at'            => $date,
        'updated_at'            => $date,
    ]);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-two',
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
        'path'                  => 'tts/hash-two.mp3',
        'url'                   => null,
        'error_message'         => 'failed',
        'meta'                  => [],
        'created_at'            => $date,
        'updated_at'            => $date,
    ]);

    TextToSpeechRequest::query()->create([
        'hash'                  => 'hash-three',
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
        'path'                  => 'tts/hash-three.mp3',
        'url'                   => null,
        'error_message'         => null,
        'meta'                  => [],
        'created_at'            => $date,
        'updated_at'            => $date,
    ]);

    expect(TextToSpeechRequest::query()->count())->toBe(3);
    expect(TextToSpeechRequest::query()
        ->whereBetween('created_at', ['2026-02-04 00:00:00', '2026-02-04 23:59:59'])
        ->count())->toBe(3);

    $rows = TextToSpeechRequest::query()
        ->selectRaw(
            'driver,
            count(*) as requests_count,
            sum(case when status = ? then 1 else 0 end) as success_count,
            sum(case when status = ? then 1 else 0 end) as failed_count,
            sum(case when retry_count > 0 then 1 else 0 end) as retry_requests_count,
            coalesce(sum(retry_count), 0) as retry_count_sum,
            sum(case when cache_hit = 1 then 1 else 0 end) as cache_hit_count,
            coalesce(sum(character_count), 0) as character_count_sum,
            coalesce(sum(estimated_cost_micros), 0) as estimated_cost_micros_sum',
            [TextToSpeechRequest::STATUS_READY, TextToSpeechRequest::STATUS_FAILED],
        )
        ->whereBetween('created_at', ['2026-02-04 00:00:00', '2026-02-04 23:59:59'])
        ->groupBy('driver')
        ->get();

    expect($rows)->not->toBeEmpty()
        ->and($rows->pluck('driver')->all())->toContain('azure', 'google');

    $exitCode = Artisan::call('tts:aggregate-daily', ['--date' => '2026-02-04']);

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Aggregated TTS metrics for 2026-02-04.');

    $anyMetric = TextToSpeechDailyMetric::query()->first();
    expect($anyMetric)->not->toBeNull();

    $azureMetric = TextToSpeechDailyMetric::query()
        ->whereDate('date', '2026-02-04')
        ->where('driver', 'azure')
        ->first();

    expect($azureMetric)->not->toBeNull()
        ->and($azureMetric->requests_count)->toBe(2)
        ->and($azureMetric->success_count)->toBe(1)
        ->and($azureMetric->failed_count)->toBe(1)
        ->and($azureMetric->retry_requests_count)->toBe(1)
        ->and($azureMetric->retry_count_sum)->toBe(1)
        ->and($azureMetric->cache_hit_count)->toBe(1)
        ->and($azureMetric->character_count_sum)->toBe(200)
        ->and($azureMetric->estimated_cost_micros_sum)->toBe(400);

    $googleMetric = TextToSpeechDailyMetric::query()
        ->whereDate('date', '2026-02-04')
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
