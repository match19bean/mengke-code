<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

abstract class LightDatabaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        config()->set('database.default', 'sqlite');

        $databasePath = $this->resolveParallelSqliteDatabasePath();

        if (file_exists($databasePath)) {
            unlink($databasePath);
        }

        touch($databasePath);
        chmod($databasePath, 0666);

        config()->set('database.connections.sqlite.database', $databasePath);
        config()->set('project.enable_2fa', false);
        config()->set('telescope.enabled', false);
        config()->set('filament-email-2fa.code_table', 'filament_email_2fa_codes');
        config()->set('filament-email-2fa.verify_table', 'filament_email_2fa_verifies');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        if (config('database.default') === 'sqlite') {
            config()->set('database.connections.sqlite.foreign_key_constraints', false);
            DB::connection()->getPdo()->exec('PRAGMA foreign_keys = OFF');
        }

        foreach (['slack', 'slack_outside_api', 'slack_job_upload_ebook'] as $channel) {
            config()->set("logging.channels.{$channel}", [
                'driver'  => 'monolog',
                'handler' => NullHandler::class,
            ]);
        }

        Storage::fake('s3-storage-unlocking');
        Storage::fake('s3-ebook-unlocking');

        $this->refreshTextToSpeechTables();
    }

    protected function resolveParallelSqliteDatabasePath(): string
    {
        $token = (string) env('TEST_TOKEN', '');
        $normalizedToken = preg_replace('/[^A-Za-z0-9_-]/', '', $token) ?: '';

        if ($normalizedToken === '') {
            return database_path('testing.sqlite');
        }

        return database_path("testing-{$normalizedToken}.sqlite");
    }

    protected function refreshTextToSpeechTables(): void
    {
        Schema::dropIfExists('text_to_speech_monthly_metrics');
        Schema::dropIfExists('text_to_speech_daily_metrics');
        Schema::dropIfExists('text_to_speech_requests');

        $migration = require base_path('vendor/lalalili/text-to-speech/database/migrations/2026_02_03_000000_create_text_to_speech_requests_table.php');

        $migration->up();

        $retryMigration = require base_path('vendor/lalalili/text-to-speech/database/migrations/2026_02_04_000001_add_retry_columns_to_text_to_speech_requests_table.php');

        $retryMigration->up();

        $dailyMetricMigration = require base_path('vendor/lalalili/text-to-speech/database/migrations/2026_02_04_000000_create_text_to_speech_daily_metrics_table.php');

        $dailyMetricMigration->up();

        $dailyMetricRetryMigration = require base_path('vendor/lalalili/text-to-speech/database/migrations/2026_02_04_000002_add_retry_metrics_to_text_to_speech_daily_metrics_table.php');

        $dailyMetricRetryMigration->up();

        $monthlyMetricMigration = require base_path('vendor/lalalili/text-to-speech/database/migrations/2026_02_04_000003_create_text_to_speech_monthly_metrics_table.php');

        $monthlyMetricMigration->up();
    }
}
