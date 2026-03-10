<?php

use App\Enums\RolesEnum;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::EDITOR->value, 'web');
    Role::findOrCreate(RolesEnum::MEMBER->value, 'web');

    $managerCompanyId = Company::query()->where('id', 2)->value('id')
        ?? Company::query()->where('slug', 'unlocking')->value('id')
        ?? Company::query()->value('id');

    if ($managerCompanyId === null) {
        $managerCompanyId = Company::factory()->create()->id;
    }

    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first()
        ?? User::factory()->create([
            'email'             => 'admin@aitehub.test',
            'company_id'        => $managerCompanyId,
            'email_verified_at' => now(),
        ]);
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);

    $this->manager = User::query()->where('email', 'manager@test.test')->first()
        ?? User::factory()->create([
            'email'             => 'manager@test.test',
            'company_id'        => $managerCompanyId,
            'email_verified_at' => now(),
        ]);
    $this->manager->assignRole(RolesEnum::ADMIN);

    $this->editor = User::query()->where('email', 'editor@test.test')->first()
        ?? User::factory()->create([
            'email'             => 'editor@test.test',
            'company_id'        => $managerCompanyId,
            'email_verified_at' => now(),
        ]);
    $this->editor->assignRole(RolesEnum::EDITOR);

    $this->memberRoleId = Role::query()
        ->where('name', RolesEnum::MEMBER->value)
        ->value('id');
});

test('manager can view list', function () {
    $initCount = User::query()->where('company_id', $this->manager->company_id)
        ->whereHas('roles', function (Builder $query) {
            $query->where('name', RolesEnum::MEMBER);
        })->count();
    $this->actingAs($this->manager)
        ->livewire(ListUsers::class)
        ->assertSuccessful()
        ->assertCountTableRecords($initCount)
        ->assertTableColumnHidden('company.name');
});

test('editor can not view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListUsers::class)
        ->assertForbidden();
});

test('manager can create', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateUser::class)
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can not create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateUser::class)
        ->assertForbidden();
});

test('manager can not create user with super admin role', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateUser::class)
        ->assertFormFieldExists('roles', function (Select $field): bool {
            return !\Illuminate\Support\Arr::exists($field->getOptions(), RolesEnum::SUPER_ADMIN->getLabel());
        });
});

test('manager can create new user', function () {
    $initCount = User::query()->where('company_id', $this->manager->company_id)
        ->whereHas('roles', function (Builder $query) {
            $query->where('name', RolesEnum::MEMBER);
        })->count();
    $this->actingAs($this->manager)
        ->livewire(CreateUser::class)
        ->fillForm([
            'name'                  => 'test',
            'email'                 => fake()->email,
            'password'              => 'password',
            'password_confirmation' => 'password',
            'roles'                 => [$this->memberRoleId],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->actingAs($this->manager)
        ->livewire(ListUsers::class)
        ->assertSuccessful()
        ->assertCountTableRecords($initCount + 1);
});

test('manager can edit', function () {
    $this->actingAs($this->manager)
        ->livewire(EditUser::class, ['record' => $this->editor->id])
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can not edit', function () {
    $this->actingAs($this->editor)
        ->livewire(EditUser::class, ['record' => $this->editor->id])
        ->assertForbidden();
});

test('manager can delete', function () {
    $this->actingAs($this->manager)
        ->livewire(ListUsers::class)
        ->assertTableBulkActionExists('delete');
});

test('impersonate redirects to admin root', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListUsers::class)
        ->callTableAction('impersonate', $this->manager)
        ->assertRedirect('/admin');
});
