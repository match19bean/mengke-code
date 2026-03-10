<?php

use App\Enums\RolesEnum;
use App\Filament\Pages\Auth\Login as AdminLoginPage;
use App\Filament\Resources\RateLimiter\Pages\ListRateLimiters;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function seedRateLimit(string $email, string $ip, int $maxAttempts, int $decaySeconds): string
{
    $component = AdminLoginPage::class;
    $method = 'authenticate';
    $key = 'livewire-rate-limiter:' . sha1($component . '|' . $method . '|' . $ip);

    RateLimiter::clear($key);

    for ($i = 0; $i < $maxAttempts; $i++) {
        RateLimiter::hit($key, $decaySeconds);
    }

    Cache::put($key . ':metadata', [
        'ip'        => $ip,
        'email'     => $email,
        'component' => $component,
        'method'    => $method,
        'failed_at' => now()->toDateTimeString(),
        'attempts'  => $maxAttempts,
    ], $decaySeconds);

    app(\App\Services\RateLimiterService::class)->registerKey($key, $decaySeconds);

    return $key;
}

beforeEach(function (): void {
    foreach (RolesEnum::cases() as $role) {
        Role::query()->firstOrCreate(
            ['name' => $role->value, 'guard_name' => 'web'],
            []
        );
    }
});

it('manages locked ips and allows login after unlock', function (): void {
    $maxAttempts = 3;
    $decaySeconds = 3600;

    config()->set('project.company_ip', '');
    config()->set('project.login_max_attempts', $maxAttempts);
    config()->set('project.login_decay_seconds', $decaySeconds);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();

    $superAdmin = User::factory()->create();
    $superAdmin->syncRoles(RolesEnum::SUPER_ADMIN->value);

    $userA = User::factory()->create(['email' => 'locked-a@example.com']);
    $userA->syncRoles(RolesEnum::ADMIN->value);

    $userB = User::factory()->create(['email' => 'locked-b@example.com']);
    $userB->syncRoles(RolesEnum::ADMIN->value);

    $ipA = '203.0.113.10';
    $ipB = '203.0.113.11';

    $_SERVER['HTTP_CF_CONNECTING_IP'] = $ipA;
    request()->headers->set('cf-connecting-ip', $ipA);

    $keyA = seedRateLimit($userA->email, $ipA, $maxAttempts, $decaySeconds);
    $keyB = seedRateLimit($userB->email, $ipB, $maxAttempts, $decaySeconds);

    $this->actingAs($superAdmin)
        ->livewire(ListRateLimiters::class)
        ->assertSee($userA->email)
        ->assertSee($ipA)
        ->assertSee($userB->email)
        ->assertSee($ipB);

    $this->actingAs($superAdmin)
        ->livewire(ListRateLimiters::class)
        ->callAction('unlock_by_email', ['email' => $userA->email]);

    $lockedEmails = app(\App\Services\RateLimiterService::class)
        ->getLockedIps()
        ->pluck('email')
        ->values()
        ->all();

    expect($lockedEmails)->toBe([$userB->email]);

    $this->actingAs($superAdmin)
        ->livewire(ListRateLimiters::class)
        ->callTableAction('unlock', $keyB);

    expect(app(\App\Services\RateLimiterService::class)->getLockedIps())->toHaveCount(0);

    auth()->logout();
    session()->invalidate();
    session()->regenerateToken();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();

    Livewire::test(AdminLoginPage::class)
        ->set('data.email', $userA->email)
        ->set('data.password', 'password')
        ->call('authenticate');

    $this->assertAuthenticatedAs($userA);

    $this->actingAs($superAdmin)
        ->livewire(ListRateLimiters::class)
        ->callAction('refresh')
        ->assertDontSee($userA->email)
        ->assertDontSee($userB->email);

    RateLimiter::clear($keyA);
    RateLimiter::clear($keyB);
    Cache::forget($keyA . ':metadata');
    Cache::forget($keyB . ':metadata');
});
