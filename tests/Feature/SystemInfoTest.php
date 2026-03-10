<?php

use App\Enums\RolesEnum;
use App\Models\User;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('returns system info with opcache config for super admin', function (): void {
    Role::firstOrCreate([
        'name'       => RolesEnum::SUPER_ADMIN->value,
        'guard_name' => 'web',
    ]);

    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $user->assignRole(RolesEnum::SUPER_ADMIN->value);

    actingAs($user);

    get('/internal/sys-info')
        ->assertOk()
        ->assertJsonStructure([
            'meta' => [
                'timestamp',
                'app_name',
                'app_env',
                'ip',
            ],
            'runtime' => [
                'php_version',
                'laravel',
            ],
            'deployment' => [
                'instance_id',
                'git_version',
            ],
            'opcache' => [
                'config',
            ],
        ]);
});
