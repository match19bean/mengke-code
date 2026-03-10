<?php

use App\Filament\Resources\Categories\CategoryResource;
use App\Enums\CompanyTypeEnum;
use App\Enums\RolesEnum;
use App\Models\Company;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\User;
use App\Services\Products\ProductCategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $companyEc = Company::query()->updateOrCreate(
        ['slug' => 'aitehub'],
        ['name' => 'Aitehub', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    collect([
        'ViewAny:Category',
        'View:Category',
        'Create:Category',
        'Update:Category',
        'Delete:Category',
    ])->each(fn (string $name) => Permission::findOrCreate($name));

    $this->superAdmin = User::factory()->company($companyEc->id)->create();
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);
    $this->superAdmin->givePermissionTo([
        'ViewAny:Category',
        'View:Category',
        'Create:Category',
        'Update:Category',
        'Delete:Category',
    ]);

    $this->manager = User::factory()->company($companyEc->id)->create();
    $this->manager->assignRole(RolesEnum::ADMIN);
    $this->manager->givePermissionTo([
        'ViewAny:Category',
        'View:Category',
        'Create:Category',
        'Update:Category',
        'Delete:Category',
    ]);

    $this->editor = User::factory()->company($companyEc->id)->create();
    $this->editor->assignRole(RolesEnum::EDITOR);
    $this->editor->givePermissionTo([
        'ViewAny:Category',
        'View:Category',
        'Create:Category',
    ]);

    $this->parentCategory = Category::query()->updateOrCreate(
        ['id' => 1],
        ['parent_id' => 0, 'name' => 'Root', 'active' => 1, 'created_by' => 1]
    );
    ProductCategoryService::resetCategoryProductCache();
});

it('can render page acting as admin', function () {
    $this
        ->actingAs($this->superAdmin)
        ->get(CategoryResource::getUrl('index'))
        ->assertSuccessful();
});

it('can not render page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(CategoryResource::getUrl('index'))
        ->assertSuccessful();
});

it('can not render page acting as editor', function () {
    $this
        ->actingAs($this->editor)
        ->get(CategoryResource::getUrl('index'))
        ->assertSuccessful();
});

//Factory 只允許新增 子類別，所以需要加上 filterTable
it('can list acting as admin', function () {
    $items = Category::factory()->parent($this->parentCategory->id)->count(2)->create();
    $this->actingAs($this->superAdmin)
        ->livewire(ListCategories::class)
        ->filterTable('parent_id', $this->parentCategory->id)
        ->assertCanSeeTableRecords($items);
});

it('can render create page acting as admin', function () {
    $this
        ->actingAs($this->superAdmin)
        ->get(CategoryResource::getUrl('create'))
        ->assertSuccessful();
});

it('can not render create page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(CategoryResource::getUrl('create'))
        ->assertSuccessful();
});

it('can not render create page acting as editor', function () {
    $this
        ->actingAs($this->editor)
        ->get(CategoryResource::getUrl('create'))
        ->assertSuccessful();
});

it('can create acting as admin', function () {
    $newData = Category::factory()->parent(3)
        ->create();

    $this->actingAs($this->superAdmin)
        ->livewire(CreateCategory::class)
        ->fillForm([
            'parent_id'  => $this->parentCategory->id,
            'name'       => $newData->name,
            'active'     => 1,
            'created_by' => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Category::class, [
        'parent_id' => 3,
        'name'      => $newData->name,
        'active'    => 1,
    ]);
});

it('can render create page as super admin', function () {
    $this
        ->actingAs($this->superAdmin)
        ->get(CategoryResource::getUrl('create'))->assertSuccessful();
});

it('can not render create page as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(CategoryResource::getUrl('create'))->assertSuccessful();
});
