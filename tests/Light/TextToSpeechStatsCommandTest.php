<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Lalalili\TextToSpeech\Models\TextToSpeechDailyMetric;
use Lalalili\TextToSpeech\Models\TextToSpeechMonthlyMetric;

it('shows daily and monthly stats', function () {
    TextToSpeechDailyMetric::query()->create([
        'date'                      => CarbonImmutable::parse('2026-02-04')->toDateString(),
        'driver'                    => 'azure',
        'requests_count'            => 2,
        'success_count'             => 1,
        'failed_count'              => 1,
        'retry_requests_count'      => 1,
        'retry_count_sum'           => 1,
        'cache_hit_count'           => 1,
        'character_count_sum'       => 200,
        'estimated_cost_micros_sum' => 400,
    ]);

    TextToSpeechMonthlyMetric::query()->create([
        'month'                     => CarbonImmutable::parse('2026-02-01')->toDateString(),
        'driver'                    => 'azure',
        'requests_count'            => 2,
        'success_count'             => 1,
        'failed_count'              => 1,
        'retry_requests_count'      => 1,
        'retry_count_sum'           => 1,
        'cache_hit_count'           => 1,
        'character_count_sum'       => 200,
        'estimated_cost_micros_sum' => 400,
    ]);

    $exitCode = Artisan::call('tts:stats', ['--date' => '2026-02-04']);

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Daily metrics (2026-02-04):');

    $exitCode = Artisan::call('tts:stats', ['--month' => '2026-02']);

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Monthly metrics (2026-02):');
});
