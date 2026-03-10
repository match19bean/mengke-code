<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\NullHandler;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Indicates whether the default seeder should run before each test.
     *
     * 使用測試環境的完整 seeder 確保所有測試能正常運行
     * 效能優化主要通過並行執行（ptest）來達成
     *
     * @var bool
     */
    protected $seed = true;

    protected function beforeRefreshingDatabase()
    {
        $this->ensureTestingEnvironment();
        $this->forceSqliteTestingConnection(':memory:');
        config()->set('telescope.enabled', false);
        config()->set('filament-email-2fa.code_table', 'filament_email_2fa_codes');
        config()->set('filament-email-2fa.verify_table', 'filament_email_2fa_verifies');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureTestingEnvironment();
        $this->forceSqliteTestingConnection();
        $this->ensureSafeTestingDatabase();

        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        config()->set('project.enable_2fa', false);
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
    }

    protected function ensureTestingEnvironment(): void
    {
        if (! app()->environment('testing')) {
            throw new RuntimeException('Unsafe test environment detected. Tests must run with APP_ENV=testing.');
        }
    }

    protected function ensureSafeTestingDatabase(): void
    {
        $defaultConnection = (string) config('database.default');
        $sqliteDatabase = (string) config('database.connections.sqlite.database');

        $isSafeSqlite = $defaultConnection === 'sqlite'
            && ($sqliteDatabase === ':memory:' || str_contains($sqliteDatabase, 'testing'));

        if (! $isSafeSqlite) {
            throw new RuntimeException(
                "Unsafe test database detected. Connection [{$defaultConnection}] with sqlite database [{$sqliteDatabase}] is not allowed."
            );
        }
    }

    protected function forceSqliteTestingConnection(?string $database = null): void
    {
        $sqliteDatabase = $database ?? (string) config('database.connections.sqlite.database');

        if ($sqliteDatabase === '' || $sqliteDatabase === database_path('database.sqlite')) {
            $sqliteDatabase = ':memory:';
        }

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $sqliteDatabase);

        DB::setDefaultConnection('sqlite');
    }
}
