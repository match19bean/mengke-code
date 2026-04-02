<?php

use App\Filament\Pages\Auth\Login as AdminLoginPage;
use App\Enums\RolesEnum;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;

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
