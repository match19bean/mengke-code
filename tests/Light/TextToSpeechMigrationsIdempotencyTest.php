<?php

use Illuminate\Support\Facades\Schema;

it('can rerun text-to-speech migrations safely when tables already exist', function (): void {
    $migrationPaths = [
        base_path('text-to-speech/database/migrations/2026_02_03_000000_create_text_to_speech_requests_table.php'),
        base_path('text-to-speech/database/migrations/2026_02_04_000000_create_text_to_speech_daily_metrics_table.php'),
        base_path('text-to-speech/database/migrations/2026_02_04_000001_add_retry_columns_to_text_to_speech_requests_table.php'),
        base_path('text-to-speech/database/migrations/2026_02_04_000002_add_retry_metrics_to_text_to_speech_daily_metrics_table.php'),
        base_path('text-to-speech/database/migrations/2026_02_04_000003_create_text_to_speech_monthly_metrics_table.php'),
    ];

    foreach ($migrationPaths as $path) {
        $migration = require $path;
        $migration->up();
    }

    expect(Schema::hasTable('text_to_speech_requests'))->toBeTrue()
        ->and(Schema::hasTable('text_to_speech_daily_metrics'))->toBeTrue()
        ->and(Schema::hasTable('text_to_speech_monthly_metrics'))->toBeTrue()
        ->and(Schema::hasColumn('text_to_speech_requests', 'retry_count'))->toBeTrue()
        ->and(Schema::hasColumn('text_to_speech_requests', 'last_error_code'))->toBeTrue()
        ->and(Schema::hasColumn('text_to_speech_requests', 'cache_hit'))->toBeTrue()
        ->and(Schema::hasColumn('text_to_speech_daily_metrics', 'retry_requests_count'))->toBeTrue()
        ->and(Schema::hasColumn('text_to_speech_daily_metrics', 'retry_count_sum'))->toBeTrue()
        ->and(Schema::hasColumn('text_to_speech_daily_metrics', 'cache_hit_count'))->toBeTrue();
});
