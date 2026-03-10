<?php

use App\Enums\CompanyTypeEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\NewsCategories\Pages\CreateNewsCategory;
use App\Filament\Resources\NewsCategories\Pages\EditNewsCategory;
use App\Filament\Resources\NewsCategories\Pages\ListNewsCategories;
use App\Models\Company;
use App\Models\NewsCategory;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::EDITOR->value, 'web');

    $this->defaultCompanyId = Company::query()
        ->where('type', CompanyTypeEnum::WEBSITE)
        ->orWhere('slug', 'unlocking')
        ->valid()
        ->value('id');

    if ($this->defaultCompanyId === null) {
        $this->defaultCompanyId = Company::factory()->create([
            'type'   => CompanyTypeEnum::WEBSITE,
            'slug'   => 'unlocking-'.Str::random(8),
            'active' => true,
        ])->id;
    }

    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first()
        ?? User::factory()->create([
            'email'             => 'admin@aitehub.test',
            'company_id'        => $this->defaultCompanyId,
            'email_verified_at' => now(),
        ]);
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);

    $this->manager = User::query()->where('email', 'manager@test.test')->first()
        ?? User::factory()->create([
            'email'             => 'manager@test.test',
            'company_id'        => $this->defaultCompanyId,
            'email_verified_at' => now(),
        ]);
    $this->manager->assignRole(RolesEnum::ADMIN);

    $this->editor = User::query()->where('email', 'editor@test.test')->first()
        ?? User::factory()->create([
            'email'             => 'editor@test.test',
            'company_id'        => $this->defaultCompanyId,
            'email_verified_at' => now(),
        ]);
    $this->editor->assignRole(RolesEnum::EDITOR);

    $this->newsCategory = NewsCategory::query()->first()
        ?? NewsCategory::query()->create([
            'name'       => 'default-news-category',
            'sort'       => 1,
            'active'     => true,
            'company_id' => $this->defaultCompanyId,
            'created_by' => $this->superAdmin->id,
        ]);
    $this->managerNewsCategory = NewsCategory::query()
        ->where('company_id', $this->manager->company_id)
        ->first()
        ?? NewsCategory::query()->create([
            'name'       => 'manager-news-category',
            'sort'       => 1,
            'active'     => true,
            'company_id' => $this->manager->company_id,
            'created_by' => $this->manager->id,
        ]);
});

test('super admin can view list', function () {
    $count = NewsCategory::query()
        ->where('company_id', $this->defaultCompanyId)
        ->count();

    $this->actingAs($this->superAdmin)
        ->livewire(ListNewsCategories::class)
        ->assertSuccessful()
        ->assertCountTableRecords($count);
});

test('manager can not view list', function () {
    $this->actingAs($this->manager)
        ->livewire(ListNewsCategories::class)
        ->assertForbidden();
});

test('editor can not view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListNewsCategories::class)
        ->assertForbidden();
});

test('super admin can create', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(CreateNewsCategory::class)
        ->assertSuccessful();
});

test('manager can not create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateNewsCategory::class)
        ->assertForbidden();
});

test('editor can not create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateNewsCategory::class)
        ->assertForbidden();
});

test('super admin can create new category', function () {
    $this->actingAs($this->superAdmin);
    $count = NewsCategory::query()
        ->where('company_id', $this->defaultCompanyId)
        ->count();

    $this->actingAs($this->superAdmin)
        ->livewire(CreateNewsCategory::class)
        ->fillForm([
            'company_id' => $this->defaultCompanyId,
            'name'       => 'test',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->actingAs($this->superAdmin)
        ->livewire(ListNewsCategories::class)
        ->assertSuccessful()
        ->assertCountTableRecords($count + 1);
});

test('super admin can edit', function () {
    $newsCategory = $this->newsCategory ?? NewsCategory::query()->firstOrFail();

    $this->actingAs($this->superAdmin)
        ->livewire(EditNewsCategory::class, ['record' => $newsCategory->getKey()])
        ->assertSuccessful();
});

test('super admin can delete', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListNewsCategories::class)
        ->assertTableBulkActionExists('delete');
});

test('manager can not edit', function () {
    $newsCategory = $this->managerNewsCategory ?? NewsCategory::query()
        ->where('company_id', $this->manager->company_id)
        ->firstOrFail();

    $this->actingAs($this->manager)
        ->livewire(EditNewsCategory::class, ['record' => $newsCategory->getKey()])
        ->assertForbidden();
});
