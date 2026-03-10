<?php

use App\Enums\RolesEnum;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::EDITOR->value, 'web');

    collect([
        'ViewAny:Company',
        'View:Company',
        'Create:Company',
        'Update:Company',
        'Delete:Company',
    ])->each(fn (string $permissionName): Permission => Permission::findOrCreate($permissionName, 'web'));

    $companyId = Company::query()->where('slug', 'unlocking')->value('id')
        ?? Company::query()->where('slug', 'platform')->value('id')
        ?? Company::query()->value('id');

    if ($companyId === null) {
        $companyId = Company::factory()->create()->id;
    }

    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first()
        ?? User::factory()->create([
            'email'             => 'admin@aitehub.test',
            'company_id'        => $companyId,
            'email_verified_at' => now(),
        ]);
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);
    $this->superAdmin->givePermissionTo([
        'ViewAny:Company',
        'View:Company',
        'Create:Company',
        'Update:Company',
        'Delete:Company',
    ]);

    $this->manager = User::query()->where('email', 'manager@test.test')->first()
        ?? User::factory()->create([
            'email'             => 'manager@test.test',
            'company_id'        => $companyId,
            'email_verified_at' => now(),
        ]);
    $this->manager->assignRole(RolesEnum::ADMIN);

    $this->editor = User::query()->where('email', 'editor@test.test')->first()
        ?? User::factory()->create([
            'email'             => 'editor@test.test',
            'company_id'        => $companyId,
            'email_verified_at' => now(),
        ]);
    $this->editor->assignRole(RolesEnum::EDITOR);

    $this->count = \App\Models\Company::query()->count();
});

test('super admin can view list', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListCompanies::class)
        ->assertSuccessful()
        ->assertCountTableRecords($this->count);
});

test('manager can not view list', function () {
    $this->actingAs($this->manager)
        ->livewire(ListCompanies::class)
        ->assertForbidden();
});

test('editor can not view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListCompanies::class)
        ->assertForbidden();
});

test('super admin can create', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(CreateCompany::class)
        ->assertSuccessful();
});

test('manager can not create', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateCompany::class)
        ->assertForbidden();
});

test('editor can not create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateCompany::class)
        ->assertForbidden();
});

test('super admin can create new company', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(CreateCompany::class)
        ->fillForm([
            'name' => 'test',
            'slug' => 'test',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->actingAs($this->superAdmin)
        ->livewire(ListCompanies::class)
        ->assertSuccessful()
        ->assertCountTableRecords($this->count + 1);
});

test('super admin can edit', function () {
    $company = \App\Models\Company::factory()->create();
    $this->actingAs($this->superAdmin)
        ->livewire(EditCompany::class, ['record' => $company->id])
        ->assertSuccessful();
});

test('super admin can delete', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListCompanies::class)
        ->assertTableBulkActionExists('delete');
});

test('manager can not edit', function () {
    $this->actingAs($this->manager)
        ->livewire(EditCompany::class, ['record' => 2])
        ->assertForbidden();
});
