<?php

use App\Console\Commands\RestoreProdBackup;
use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

use function Pest\Laravel\artisan;

beforeEach(function () {
    $this->originalEnv = app()['env'];
    $this->originalAppName = config('app.name');
    $this->originalBackupDisks = config('backup.backup.destination.disks');
});

afterEach(function () {
    app()['env'] = $this->originalEnv;
    config([
        'app.name'                        => $this->originalAppName,
        'backup.backup.destination.disks' => $this->originalBackupDisks,
    ]);

    File::deleteDirectory(storage_path('app/restore'));
});

it('拒絕在非允許環境執行指令', function () {
    app()['env'] = 'production';
    config(['app.name' => '正式系統']);

    artisan('backup:restore-prod')
        ->expectsOutput('僅允許在本機或 APP_NAME 含「測試」的環境還原資料庫。')
        ->assertFailed();
});

it('在允許環境但未設定備份磁碟時回報錯誤', function () {
    app()['env'] = 'local';
    config(['backup.backup.destination.disks' => []]);

    artisan('backup:restore-prod')
        ->expectsOutput('尚未設定備份磁碟 (config/backup.php)。')
        ->assertFailed();
});

it('匯入成功後會刪除暫存檔案與資料夾', function () {
    $command = app(RestoreProdBackup::class);
    $command->setOutput(new OutputStyle(new ArrayInput([]), new NullOutput()));

    $tempFile = storage_path('app/restore/temp.sql');
    File::ensureDirectoryExists(dirname($tempFile));
    File::put($tempFile, 'select 1;');

    $tempDirectory = storage_path('app/restore/temp-dir');
    File::ensureDirectoryExists($tempDirectory);
    File::put($tempDirectory.'/dummy.sql', 'select 1;');

    $cleanupInvoker = function () use ($tempFile, $tempDirectory) {
        $this->trackTemporaryFile($tempFile);
        $this->trackTemporaryDirectory($tempDirectory);
        $this->cleanupTemporaryPaths();
    };

    $cleanupInvoker->bindTo($command, $command)();

    expect(File::exists($tempFile))->toBeFalse()
        ->and(File::exists($tempDirectory))->toBeFalse();
});

it('當備份檔案存在且大小符合時認定為完整', function () {
    $command = app(RestoreProdBackup::class);
    $command->setOutput(new OutputStyle(new ArrayInput([]), new NullOutput()));

    $localPath = storage_path('app/restore/existing.zip');
    File::ensureDirectoryExists(dirname($localPath));
    File::put($localPath, str_repeat('a', 1024));

    $hasValidBackup = function (string $path, int $size): bool {
        return $this->hasValidLocalBackup($path, $size);
    };

    $result = $hasValidBackup->bindTo($command, $command)($localPath, 1024);

    expect($result)->toBeTrue();

    File::delete($localPath);
});

it('當備份檔案大小不符時會要求重新下載', function () {
    $command = app(RestoreProdBackup::class);
    $command->setOutput(new OutputStyle(new ArrayInput([]), new NullOutput()));

    $localPath = storage_path('app/restore/incomplete.zip');
    File::ensureDirectoryExists(dirname($localPath));
    File::put($localPath, str_repeat('a', 512));

    $hasValidBackup = function (string $path, int $size): bool {
        return $this->hasValidLocalBackup($path, $size);
    };

    $result = $hasValidBackup->bindTo($command, $command)($localPath, 1024);

    expect($result)->toBeFalse();

    File::delete($localPath);
});

it('清除指令在非允許環境時會被阻擋', function () {
    app()['env'] = 'production';
    config(['app.name' => '正式系統']);

    artisan('backup:restore-clean')
        ->expectsOutput('僅允許在本機或 APP_NAME 含「測試」的環境執行清除。')
        ->assertFailed();
});

it('清除指令會刪除 restore 資料夾', function () {
    app()['env'] = 'local';

    $restorePath = storage_path('app/restore');
    File::ensureDirectoryExists($restorePath);
    File::put($restorePath.'/dummy.zip', '123');

    artisan('backup:restore-clean')
        ->expectsOutput('已刪除本機備份檔案。')
        ->assertSuccessful();

    expect(File::exists($restorePath))->toBeFalse();
});

it('清除指令在沒有檔案時給予提示', function () {
    app()['env'] = 'local';

    artisan('backup:restore-clean')
        ->expectsOutput('本機沒有備份檔可清除。')
        ->assertSuccessful();
});
