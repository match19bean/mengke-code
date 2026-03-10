<?php

use App\Enums\ProductContributorTypeEnum;
use App\Filament\Resources\ProductContributors\ProductContributorResource;
use App\Filament\Resources\ProductContributors\Pages\CreateProductContributor;
use App\Filament\Resources\ProductContributors\Pages\ListProductContributors;
use App\Filament\Resources\ProductContributors\Pages\EditProductContributor;
use App\Models\Product;
use App\Models\ProductContributor;
use App\Models\User;
use Filament\Actions\DeleteAction;

beforeEach(function () {
    $this->manager = User::query()->where('email', 'manager@cptw.test')->first();
    $this->editor = User::query()->where('email', 'editor@cptw.test')->first();
});

dataset('productContributorUsers', [
    'manager' => 'manager',
    'editor'  => 'editor',
]);

test('company users can view product contributor index', function (string $userKey) {
    $this
        ->actingAs($this->{$userKey})
        ->get(ProductContributorResource::getUrl('index'))
        ->assertSuccessful();
})->with('productContributorUsers');

test('company users can list product contributors', function (string $userKey) {
    $items = ProductContributor::factory()->company(5)->count(2)->create();

    $this->actingAs($this->{$userKey})
        ->livewire(ListProductContributors::class)
        ->assertCanSeeTableRecords($items);
})->with('productContributorUsers');

test('company users can view create page', function (string $userKey) {
    $this
        ->actingAs($this->{$userKey})
        ->get(ProductContributorResource::getUrl('create'))
        ->assertSuccessful();
})->with('productContributorUsers');

test('company users can create product contributors', function (string $userKey) {
    $productFactory = Product::factory()->company(5);

    if ($userKey === 'editor') {
        $productFactory = $productFactory->has(ProductContributor::factory()->company(5)->count(2));
    }

    $product = $productFactory->create();
    $name = fake()->userName();
    $intro = fake()->text();

    $this->actingAs($this->{$userKey})
        ->livewire(CreateProductContributor::class)
        ->fillForm([
            'type'       => ProductContributorTypeEnum::AUTHOR,
            'product_id' => $product->id,
            'name'       => $name,
            'intro'      => $intro,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(ProductContributor::class, [
        'type'       => ProductContributorTypeEnum::AUTHOR,
        'product_id' => $product->id,
        'name'       => $name,
        'company_id' => 5,
    ]);
})->with('productContributorUsers');

test('company users can view edit page', function (string $userKey) {
    $record = ProductContributor::factory()->company(5)->create();

    $this
        ->actingAs($this->{$userKey})
        ->get(ProductContributorResource::getUrl('edit', [
            'record' => $record,
        ]))
        ->assertSuccessful();
})->with('productContributorUsers');

test('company users can only see contributors from their company', function (string $userKey) {
    ProductContributor::factory()->company(5)->count(2)->create();
    ProductContributor::factory()->company(6)->count(3)->create();

    $this->actingAs($this->{$userKey})
        ->livewire(ListProductContributors::class)
        ->assertCountTableRecords(2);
})->with('productContributorUsers');

test('manager cannot edit contributors from another company', function () {
    $model = ProductContributor::factory()->company(6)->create();

    $this
        ->actingAs($this->manager)
        ->get(ProductContributorResource::getUrl('edit', [
            'record' => $model->id,
        ]))
        ->assertNotFound();
});

test('manager can delete product contributors', function () {
    $model = ProductContributor::factory()->company(5)->create();

    $this->actingAs($this->manager)
        ->livewire(EditProductContributor::class, [
            'record' => $model->getRouteKey(),
        ])
        ->callAction(DeleteAction::class)
        ->assertSuccessful();

    $this->assertModelMissing($model);
});

test('manager can update contributor without enum to int conversion error', function () {
    $product = Product::factory()->company(5)->create();

    $contributor = ProductContributor::factory()->company(5)->create([
        'product_id' => $product->id,
        'type'       => ProductContributorTypeEnum::AUTHOR,
        'name'       => 'Test Author',
        'intro'      => fake()->text(),
    ]);

    $this->actingAs($this->manager)
        ->livewire(EditProductContributor::class, [
            'record' => $contributor->getRouteKey(),
        ])
        ->fillForm([
            'type' => ProductContributorTypeEnum::AUTHOR,
            'name' => 'Test Author',
        ])
        ->call('save')
        ->assertHasNoFormErrors();
});

test('editor cannot delete product contributors', function () {
    $model = ProductContributor::factory()->company(5)->create();

    $this->actingAs($this->editor)
        ->livewire(EditProductContributor::class, [
            'record' => $model->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);
});
