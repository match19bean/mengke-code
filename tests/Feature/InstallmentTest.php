<?php

use App\Enums\CompanyTypeEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\Installments\InstallmentResource;
use App\Filament\Resources\Installments\Pages\CreateInstallment;
use App\Filament\Resources\Installments\Pages\EditInstallment;
use App\Filament\Resources\Installments\Pages\ListInstallments;
use App\Models\Company;
use App\Models\Installment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Filament\Actions\DeleteAction;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $companyEc = Company::query()->updateOrCreate(
        ['id' => 5],
        ['name' => 'Aitehub', 'slug' => 'ec-5', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    Company::query()->updateOrCreate(
        ['id' => 6],
        ['name' => 'OtherCo', 'slug' => 'ec-6', 'type' => CompanyTypeEnum::EC, 'active' => true]
    );

    collect([
        'ViewAny:Installment',
        'View:Installment',
        'Create:Installment',
        'Update:Installment',
        'Delete:Installment',
    ])->each(fn (string $name) => Permission::findOrCreate($name));

    $this->superAdmin = User::factory()->company($companyEc->id)->create();
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);
    $this->superAdmin->givePermissionTo([
        'ViewAny:Installment',
        'View:Installment',
        'Create:Installment',
        'Update:Installment',
        'Delete:Installment',
    ]);

    $this->manager = User::factory()->company($companyEc->id)->create();
    $this->manager->assignRole(RolesEnum::ADMIN);
    $this->manager->givePermissionTo([
        'ViewAny:Installment',
        'View:Installment',
        'Update:Installment',
    ]);

    $this->editor = User::factory()->company($companyEc->id)->create();
    $this->editor->assignRole(RolesEnum::EDITOR);
    $this->editor->givePermissionTo([
        'ViewAny:Installment',
        'View:Installment',
    ]);
});

it('can render page acting as super admin', function () {
    $this
        ->actingAs($this->superAdmin)
        ->get(InstallmentResource::getUrl('index'))
        ->assertSuccessful();
});

it('can render page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(InstallmentResource::getUrl('index'))
        ->assertSuccessful();
});

it('can render create page acting as super admin', function () {
    $this
        ->actingAs($this->superAdmin)
        ->get(InstallmentResource::getUrl('create'))
        ->assertSuccessful();
});

it('can create', function () {
    $products = Product::factory()->course()->count(2)->create();

    $this->actingAs($this->superAdmin)
        ->livewire(CreateInstallment::class)
        ->fillForm([
            'company_id' => 5,
            'name'       => 'Test Installment',
            'products'   => $products->pluck('id')->toArray(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('can render edit page acting as super admin', function () {
    $this
        ->actingAs($this->superAdmin)
        ->get(
            InstallmentResource::getUrl('edit', [
                'record' => Installment::factory()->company(5)->create(),
            ])
        )->assertSuccessful();
});

it('can render edit page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(
            InstallmentResource::getUrl('edit', [
                'record' => Installment::factory()->company(5)->create(),
            ])
        )->assertSuccessful();
});

it('can render owned date only', function () {
    Installment::factory()->company(5)->count(2)->create();
    Installment::factory()->company(6)->count(3)->create();
    $this->actingAs($this->editor)
        ->livewire(ListInstallments::class)
        ->assertCountTableRecords(2);
});

it('can edit owned date only', function () {
    $model = Installment::factory()->company(6)->create();
    $this
        ->actingAs($this->manager)
        ->get(
            InstallmentResource::getUrl('edit', [
                'record' => $model->id,
            ])
        )->assertNotFound();
});

test('manager & editor can not delete', function () {
    $model = Installment::factory()->company(5)->create();

    $this->actingAs($this->manager)
        ->livewire(EditInstallment::class, [
            'record' => $model->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);

    $this->actingAs($this->editor)
        ->livewire(EditInstallment::class, [
            'record' => $model->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);
});
