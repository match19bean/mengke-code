<?php

use App\Enums\LangEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\RolesEnum;
use App\Enums\ProductTerritoryEnum;
use App\Enums\ProductTypeEnum;
use App\Enums\ProductStyleEnum;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\ProductContributors\Pages\EditProductContributor;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\RelationManagers\ProductContributorsRelationManager;
use App\Jobs\UpdateEBookFileAndCacheJob;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['project.epub_validation.active_gate_enabled' => false]);

    $companyPlatform = Company::query()->updateOrCreate(
        ['id' => 4],
        ['name' => 'Platform', 'slug' => 'ec-4', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    $companyEc = Company::query()->updateOrCreate(
        ['id' => 5],
        ['name' => 'Aitehub', 'slug' => 'ec-5', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    Company::query()->updateOrCreate(
        ['id' => 6],
        ['name' => 'OtherCo', 'slug' => 'ec-6', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    collect([
        'ViewAny:Product',
        'View:Product',
        'Create:Product',
        'Update:Product',
        'Delete:Product',
        'ViewAny:Category',
    ])->each(fn (string $name) => Permission::findOrCreate($name));

    $this->superAdmin = User::factory()->company($companyEc->id)->create();
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);
    $this->superAdmin->givePermissionTo([
        'ViewAny:Product',
        'View:Product',
        'Create:Product',
        'Update:Product',
        'Delete:Product',
        'ViewAny:Category',
    ]);

    $this->manager = User::factory()->company($companyEc->id)->create();
    $this->manager->assignRole(RolesEnum::ADMIN);
    $this->manager->givePermissionTo([
        'ViewAny:Product',
        'View:Product',
        'Create:Product',
        'Update:Product',
        'Delete:Product',
        'ViewAny:Category',
    ]);

    $this->editor = User::factory()->company($companyEc->id)->create();
    $this->editor->assignRole(RolesEnum::EDITOR);
    $this->editor->givePermissionTo([
        'ViewAny:Product',
        'View:Product',
        'Create:Product',
        'Update:Product',
        'Delete:Product',
        'ViewAny:Category',
    ]);
});

test('manager can view list', function () {
    $this->actingAs($this->manager)
        ->livewire(ListProducts::class)
        ->assertSuccessful()
        ->assertTableColumnHidden('company.name');
});

test('editor can view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListProducts::class)
        ->assertSuccessful()
        ->assertTableColumnHidden('company.name');
});

test('manager can view create page', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateProduct::class)
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can view create page', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateProduct::class)
        ->assertSuccessful();
});

test('manager can create', function () {
    $initialCount1 = Product::query()->where('company_id', 5)->count();

    $this->actingAs($this->manager)
        ->livewire(CreateProduct::class)
        ->fillForm([
            'type'                      => ProductTypeEnum::EPUB_FLOATING->value,
            'title'                     => fake()->text(255),
            'eisbn'                     => fake()->text(15),
            'number'                    => fake()->text(50),
            'publish_date'              => now()->toDateString(),
            'lang'                      => LangEnum::ZH_TW->value,
            'list_price'                => fake()->numberBetween(100, 1000),
            'paper_list_price'          => fake()->numberBetween(200, 2000),
            'territory'                 => ProductTerritoryEnum::WORLD->value,
            'preview'                   => 5,
            'style'                     => ProductStyleEnum::HORIZONTAL->value,
            'tax'                       => 0,
            'active'                    => true,
            'productDetail.intro'       => fake()->text(255),
            'productDetail.description' => fake()->text(255),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertCount($initialCount1 + 1, Product::query()->where('company_id', 5)->get());
});

test('manager can create with ordered video links', function () {
    $title = 'Video Links Product '.fake()->unique()->word();
    $videoLinks = [
        ['url' => 'https://example.com/videos/first'],
        ['url' => 'https://example.com/videos/second'],
    ];

    $this->actingAs($this->manager)
        ->livewire(CreateProduct::class)
        ->fillForm([
            'type'                      => ProductTypeEnum::EPUB_FLOATING->value,
            'title'                     => $title,
            'eisbn'                     => fake()->text(15),
            'number'                    => fake()->text(50),
            'publish_date'              => now()->toDateString(),
            'lang'                      => LangEnum::ZH_TW->value,
            'list_price'                => fake()->numberBetween(100, 1000),
            'paper_list_price'          => fake()->numberBetween(200, 2000),
            'territory'                 => ProductTerritoryEnum::WORLD->value,
            'preview'                   => 5,
            'style'                     => ProductStyleEnum::HORIZONTAL->value,
            'tax'                       => 0,
            'active'                    => true,
            'video_links'               => $videoLinks,
            'productDetail.intro'       => fake()->text(255),
            'productDetail.description' => fake()->text(255),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::query()->where('title', $title)->firstOrFail();

    expect($product->video_links)->toBe([
        'https://example.com/videos/first',
        'https://example.com/videos/second',
    ]);
});

test('editor can create', function () {
    // 取得目前資料庫中的 Post 數量
    $initialCount2 = Product::query()->where('company_id', 5)->count();
    //    dd($initialCount2);
    $this->actingAs($this->editor)
        ->livewire(CreateProduct::class)
        ->fillForm([
            'type'                      => ProductTypeEnum::EPUB_FLOATING->value,
            'title'                     => fake()->text(255),
            'eisbn'                     => fake()->text(15),
            'number'                    => fake()->text(50),
            'publish_date'              => now()->toDateString(),
            'lang'                      => LangEnum::ZH_TW->value,
            'list_price'                => fake()->numberBetween(100, 1000),
            'paper_list_price'          => fake()->numberBetween(200, 2000),
            'territory'                 => ProductTerritoryEnum::WORLD->value,
            'preview'                   => 5,
            'style'                     => ProductStyleEnum::HORIZONTAL->value,
            'tax'                       => 0,
            'active'                    => true,
            'productDetail.intro'       => fake()->text(255),
            'productDetail.description' => fake()->text(255),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertCount($initialCount2 + 1, Product::query()->where('company_id', 5)->get());
});

test('manager can edit same company', function () {
    $ownedData = Product::factory()->company(5)->create();
    $this->actingAs($this->manager)
        ->livewire(EditProduct::class, ['record' => $ownedData->id])
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can edit same company item', function () {
    $ownedData = Product::factory()->company(5)->create();
    $this->actingAs($this->editor)
        ->livewire(EditProduct::class, ['record' => $ownedData->id])
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('manager can not edit other company item', function () {
    $notOwnedData = Product::factory()->company(6)->create();
    $this->actingAs($this->manager)
        ->livewire(EditProduct::class, ['record' => $notOwnedData->id]);
})->throws(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

test('editor can not edit other company item', function () {
    $notOwnedData = Product::factory()->company(6)->create();
    $this->actingAs($this->editor)
        ->livewire(EditProduct::class, ['record' => $notOwnedData->id]);
})->throws(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

test('manager can delete', function () {
    $this->actingAs($this->manager)
        ->livewire(ListProducts::class)
        ->assertTableBulkActionExists('delete');
});

test('editor can delete', function () {
    $this->actingAs($this->editor)
        ->livewire(ListProducts::class)
        ->assertTableBulkActionExists('delete');
});

test('manager & editor can view list product category', function () {
    $this->actingAs($this->manager)
        ->livewire(ListCategories::class)
        ->assertSuccessful();


    $this->actingAs($this->editor)
        ->livewire(ListCategories::class)
        ->assertSuccessful();
});

test('manager & editor can render view', function () {
    $ownedData = Product::factory()->company(5)->create();
    $this->actingAs($this->manager)
        ->livewire(ViewProduct::class, ['record' => $ownedData->id])
        ->assertSuccessful();

    $this->actingAs($this->editor)
        ->livewire(ViewProduct::class, ['record' => $ownedData->id])
        ->assertSuccessful();
});

test('manager & editor can render relation manager', function () {
    $product = \App\Models\Product::factory()
        ->has(\App\Models\ProductContributor::factory()->company(5)->count(2))
        ->company(5)
        ->create();
    $this->actingAs($this->manager)
        ->livewire(ProductContributorsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass'   => EditProductContributor::class,
        ])
        ->assertSuccessful()
        ->assertCanSeeTableRecords($product->productContributors);

    $this->actingAs($this->editor)
        ->livewire(ProductContributorsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass'   => EditProductContributor::class,
        ])
        ->assertSuccessful()
        ->assertCanSeeTableRecords($product->productContributors);
});

test('平台人員可排程更新電子書快取', function () {
    $company = Company::factory()->create([
        'name'   => 'Aitehub',
        'slug'   => 'aitehub',
        'type'   => CompanyTypeEnum::EC,
        'active' => true,
    ]);

    $user = User::factory()->company($company->id)->create();
    $user->assignRole(RolesEnum::SUPER_ADMIN);
    $user->givePermissionTo([
        'ViewAny:Product',
        'View:Product',
        'Update:Product',
    ]);

    $product = Product::factory()->company($company->id)->create([
        'type' => ProductTypeEnum::EPUB_FLOATING,
    ]);

    Bus::fake();

    $this->actingAs($user)
        ->livewire(ListProducts::class)
        ->callTableAction('reset-cache', $product, data: [
            'force_rebuild' => false,
        ])
        ->assertNotified();

    $this->assertDatabaseHas('ebooks', [
        'ebookable_type' => Product::class,
        'ebookable_id'   => (string) $product->id,
        'location'       => null,
        'total_pages'    => null,
    ]);

    Bus::assertDispatched(
        UpdateEBookFileAndCacheJob::class,
        fn (UpdateEBookFileAndCacheJob $job): bool => $job->prodId === (string) $product->id
            && $job->isDailyCheck === true
            && $job->forceRebuild === false
            && $job->connection === 'redis-long-running'
            && $job->queue === 'long-running-queue'
    );
});

test('平台人員可勾選強制重新產生並排程更新電子書快取', function () {
    $company = Company::factory()->create([
        'name'   => 'Aitehub',
        'slug'   => 'aitehub',
        'type'   => CompanyTypeEnum::EC,
        'active' => true,
    ]);

    $user = User::factory()->company($company->id)->create();
    $user->assignRole(RolesEnum::SUPER_ADMIN);
    $user->givePermissionTo([
        'ViewAny:Product',
        'View:Product',
        'Update:Product',
    ]);

    $product = Product::factory()->company($company->id)->create([
        'type' => ProductTypeEnum::EPUB_FLOATING,
    ]);

    Bus::fake();

    $this->actingAs($user)
        ->livewire(ListProducts::class)
        ->callTableAction('reset-cache', $product, data: [
            'force_rebuild' => true,
        ])
        ->assertNotified();

    $this->assertDatabaseHas('ebooks', [
        'ebookable_type' => Product::class,
        'ebookable_id'   => (string) $product->id,
        'location'       => null,
        'total_pages'    => null,
    ]);

    Bus::assertDispatched(
        UpdateEBookFileAndCacheJob::class,
        fn (UpdateEBookFileAndCacheJob $job): bool => $job->prodId === (string) $product->id
            && $job->isDailyCheck === true
            && $job->forceRebuild === true
            && $job->connection === 'redis-long-running'
            && $job->queue === 'long-running-queue'
    );
});
