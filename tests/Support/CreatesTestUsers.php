<?php

namespace Tests\Support;

use App\Enums\CompanyTypeEnum;
use App\Enums\RolesEnum;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

trait CreatesTestUsers
{
    protected function createTestingCompany(array $attributes = []): Company
    {
        return Company::factory()->create(array_merge([
            'name'   => 'Testing Platform ' . Str::upper(Str::random(6)),
            'slug'   => 'testing-platform-' . Str::lower(Str::random(8)),
            'type'   => CompanyTypeEnum::EC,
            'active' => true,
        ], $attributes));
    }

    protected function createSuperAdminUser(?Company $company = null, array $attributes = []): User
    {
        $company ??= $this->createTestingCompany();

        Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');

        $user = User::factory()->create(array_merge([
            'name'              => 'test-super-admin',
            'email'             => fake()->unique()->safeEmail(),
            'company_id'        => $company->id,
            'email_verified_at' => now(),
        ], $attributes));

        $user->assignRole(RolesEnum::SUPER_ADMIN->value);

        return $user;
    }

    protected function createCompanyUser(?Company $company = null, array $attributes = []): User
    {
        $company ??= $this->createTestingCompany();

        return User::factory()->create(array_merge([
            'company_id'        => $company->id,
            'email_verified_at' => now(),
        ], $attributes));
    }
}
