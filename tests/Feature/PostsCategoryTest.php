<?php

use App\Enums\RolesEnum;
use App\Enums\CompanyTypeEnum;
use App\Filament\Resources\PostsCategories\Pages\CreatePostsCategory;
use App\Filament\Resources\PostsCategories\Pages\EditPostsCategory;
use App\Filament\Resources\PostsCategories\Pages\ListPostsCategories;
use App\Models\Company;
use App\Models\PostsCategory;
use App\Models\User;
use App\Policies\PostsCategoryPolicy;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::EDITOR->value, 'web');

    $company = Company::query()->updateOrCreate(
        ['slug' => 'platform'],
        ['name' => 'Platform', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    $this->superAdmin = User::factory()->company($company->id)->create();
    $this->manager = User::factory()->company($company->id)->create();
    $this->editor = User::factory()->company($company->id)->create();
    $this->count = PostsCategory::query()->count();

    collect([
        'ViewAny:PostsCategory',
        'View:PostsCategory',
        'Create:PostsCategory',
        'Update:PostsCategory',
        'Delete:PostsCategory',
        'Create:FilamentComment',
    ])->each(fn (string $name) => Permission::findOrCreate($name));

    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);
    $this->superAdmin->givePermissionTo([
        'ViewAny:PostsCategory',
        'View:PostsCategory',
        'Create:PostsCategory',
        'Update:PostsCategory',
        'Delete:PostsCategory',
    ]);

    $this->manager->assignRole(RolesEnum::ADMIN);
    $this->manager->givePermissionTo([
        'ViewAny:PostsCategory',
        'View:PostsCategory',
        'Create:PostsCategory',
        'Update:PostsCategory',
    ]);
});

test('super admin and manager can view list', function () {
    foreach ([$this->superAdmin, $this->manager] as $user) {
        $this->actingAs($user)
            ->livewire(ListPostsCategories::class)
            ->assertSuccessful()
            ->assertCountTableRecords($this->count);
    }
});

test('editor can not view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListPostsCategories::class)
        ->assertForbidden();
});

test('guest can not view list', function () {
    $this->livewire(ListPostsCategories::class)
        ->assertForbidden();
});

test('super admin and manager can create new category', function () {
    $expectedCount = $this->count;

    foreach ([$this->superAdmin, $this->manager] as $user) {
        $name = fake()->unique()->word();

        $this->actingAs($user)
            ->livewire(CreatePostsCategory::class)
            ->fillForm([
                'name'   => $name,
                'sort'   => 1,
                'active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(PostsCategory::class, [
            'name' => $name,
        ]);

        $expectedCount++;

        $this->actingAs($user)
            ->livewire(ListPostsCategories::class)
            ->assertCountTableRecords($expectedCount);
    }
});

test('editor can not create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreatePostsCategory::class)
        ->assertForbidden();
});

test('guest can not create', function () {
    $this->livewire(CreatePostsCategory::class)
        ->assertForbidden();
});

test('edit access follows role permissions', function () {
    $cases = [
        'super-admin' => ['user' => $this->superAdmin, 'expected' => 'success'],
        'manager'     => ['user' => $this->manager, 'expected' => 'success'],
        'editor'      => ['user' => $this->editor, 'expected' => 'forbidden'],
    ];

    foreach ($cases as $caseName => $case) {
        $postsCategory = PostsCategory::factory()->create();
        $url = \App\Filament\Resources\PostsCategories\PostsCategoryResource::getUrl('edit', [
            'record' => $postsCategory->id,
        ]);

        $response = $this->actingAs($case['user'])->get($url);

        if ($case['expected'] === 'success') {
            $response->assertSuccessful();

            continue;
        }

        if ($case['expected'] === 'forbidden') {
            $response->assertForbidden(sprintf('case [%s] should be forbidden', $caseName));

            continue;
        }

        $response->assertRedirect('/admin/login');
    }
});

test('guest can not edit', function () {
    $postsCategory = PostsCategory::factory()->create();
    $this
        ->get(
            \App\Filament\Resources\PostsCategories\PostsCategoryResource::getUrl('edit', [
                'record' => $postsCategory->id,
            ])
        )->assertRedirect('/admin/login');
});

test('super admin can delete', function () {
    $postsCategory = PostsCategory::factory()->create();

    $this->actingAs($this->superAdmin)
        ->livewire(EditPostsCategory::class, [
            'record' => $postsCategory->getRouteKey(),
        ])
        ->callAction('delete');

    $this->assertSoftDeleted($postsCategory);
});

test('manager can not delete', function () {
    $postsCategory = PostsCategory::factory()->create();

    $this->actingAs($this->manager)
        ->livewire(EditPostsCategory::class, [
            'record' => $postsCategory->getRouteKey(),
        ])
        ->assertActionHidden('delete');
});

test('super admin can Bulk delete', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListPostsCategories::class)
        ->assertTableBulkActionExists('delete');
});

dataset('postsCategoryPolicyActions', [
    'view any' => ['viewAny', 'ViewAny:PostsCategory', false],
    'view one' => ['view', 'View:PostsCategory', true],
    'create'   => ['create', 'Create:PostsCategory', false],
    'update'   => ['update', 'Update:PostsCategory', true],
    'delete'   => ['delete', 'Delete:PostsCategory', true],
]);

it('allows user with permission to manage posts categories', function (string $method, string $permission, bool $requiresModel) {
    $user = User::factory()->create();
    $user->assignRole(RolesEnum::SUPER_ADMIN);
    $user->givePermissionTo($permission);
    $policy = new PostsCategoryPolicy();
    $arguments = [$user];

    if ($requiresModel) {
        $arguments[] = PostsCategory::factory()->create();
    }

    expect($policy->{$method}(...$arguments))->toBeTrue();
})->with('postsCategoryPolicyActions');

it('denies user without permission from managing posts categories', function (string $method, string $permission, bool $requiresModel) {
    $user = User::factory()->create();
    $policy = new PostsCategoryPolicy();
    $arguments = [$user];

    if ($requiresModel) {
        $arguments[] = PostsCategory::factory()->create();
    }

    expect($policy->{$method}(...$arguments))->toBeFalse();
})->with('postsCategoryPolicyActions');
