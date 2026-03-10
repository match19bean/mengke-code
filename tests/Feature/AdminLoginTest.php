<?php

use App\Filament\Pages\Auth\Login as AdminLoginPage;
use App\Enums\RolesEnum;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

function ensureMfaColumnsExist(): void
{
    $tables = ['user', 'users'];

    foreach ($tables as $table) {
        if (! Schema::hasTable($table)) {
            continue;
        }

        if (! Schema::hasColumn($table, 'app_authentication_secret')) {
            Schema::table($table, function (Blueprint $table): void {
                $table->text('app_authentication_secret')->nullable();
                $table->text('app_authentication_recovery_codes')->nullable();
            });
        }
    }
}

beforeEach(function (): void {
    foreach (RolesEnum::cases() as $role) {
        Role::query()->firstOrCreate(
            ['name' => $role->value, 'guard_name' => 'web'],
            []
        );
    }
});

it('停用帳號無法登入後台並顯示中文提示', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()
        ->create([
            'email'  => 'admin-disabled@example.com',
            'active' => false,
        ]);

    $user->syncRoles(RolesEnum::ADMIN->value);

    $user->refresh();

    expect((int) $user->active)->toBe(0);

    Livewire::test(AdminLoginPage::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasErrors([
            'data.email' => __('auth.disable'),
        ]);

    expect(auth()->check())->toBeFalse();
});

it('前台標記 MFA 未通過時進入後台會跳轉至 MFA 驗證頁', function (): void {
    config()->set('project.mfa_required', true);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    ensureMfaColumnsExist();

    $user = User::factory()
        ->create([
            'email' => 'mfa-redirect@example.com',
        ]);

    $user->syncRoles(RolesEnum::ADMIN->value);

    $appAuthentication = app(AppAuthentication::class);
    $secret = $appAuthentication->generateSecret();
    $appAuthentication->saveSecret($user, $secret);

    $response = $this
        ->actingAs($user)
        ->withSession([
            'filament_admin_mfa_passed' => false,
        ])
        ->get('/admin');

    $response->assertRedirectContains('/admin/login');
    $response->assertRedirectContains('mfa=1');
    $this->assertGuest();
});

it('必填 MFA 但尚未設定會導向 MFA 設定頁', function (): void {
    config()->set('project.mfa_required', true);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    ensureMfaColumnsExist();

    $user = User::factory()
        ->create([
            'email' => 'mfa-setup-required@example.com',
        ]);

    $user->syncRoles(RolesEnum::ADMIN->value);

    $response = $this
        ->actingAs($user)
        ->get('/admin');

    $panel = Filament::getCurrentPanel();
    $prefix = $panel?->getMultiFactorAuthenticationRoutePrefix() ?? 'multi-factor-authentication';
    $expectedUrl = rtrim((string) Filament::getUrl(), '/') . '/' . ltrim($prefix, '/') . '/set-up-required';

    $response->assertRedirect($expectedUrl);
    $this->assertAuthenticatedAs($user);
});

it('登入成功後清除累積的登入失敗次數', function (): void {
    $originalMaxAttempts = config('project.login_max_attempts');
    config()->set('project.login_max_attempts', 2);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $user = User::factory()->create([
        'email' => 'rate-limit-reset@example.com',
    ]);
    $user->syncRoles(RolesEnum::ADMIN->value);

    $keyHelper = new class () {
        use \App\Traits\WithRateLimiting {
            getRateLimitKey as public exposedGetRateLimitKey;
        }
    };

    $key = $keyHelper->exposedGetRateLimitKey('authenticate', \App\Filament\Pages\Auth\Login::class);
    RateLimiter::clear($key);
    RateLimiter::hit($key, 60);

    expect(RateLimiter::remaining($key, 2))->toBe(1);

    Livewire::test(AdminLoginPage::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertRedirect(Filament::getUrl());

    expect(RateLimiter::remaining($key, 2))->toBe(2);
    $this->assertAuthenticatedAs($user);

    config()->set('project.login_max_attempts', $originalMaxAttempts);
});

it('使用復原碼完成 MFA 後可登入並清除未通過標記', function (): void {
    config()->set('project.mfa_required', true);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    ensureMfaColumnsExist();

    $user = User::factory()
        ->create([
            'email' => 'mfa-recovery@example.com',
        ]);

    $user->syncRoles(RolesEnum::ADMIN->value);

    $appAuthentication = app(AppAuthentication::class);
    $secret = $appAuthentication->generateSecret();
    $appAuthentication->saveSecret($user, $secret);

    $recoveryCode = 'RECOVERYCODE-123';
    $appAuthentication->saveRecoveryCodes($user, [$recoveryCode]);

    Livewire::test(AdminLoginPage::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->set('data.multiFactor.app.useRecoveryCode', true)
        ->set('data.multiFactor.app.recoveryCode', $recoveryCode)
        ->call('authenticate')
        ->assertRedirect(Filament::getUrl());

    expect(session()->get('filament_admin_mfa_passed'))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});
