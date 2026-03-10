<?php

use App\Enums\RolesEnum;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['epub-reader.inertia.enabled' => true]);
    Permission::findOrCreate('Update:Product');
});

it('identifies platform staff with update permission', function () {
    $platformCompany = Company::factory()->create(['slug' => 'aitehub']);
    $product = Product::factory()->create();

    $staff = User::factory()->create([
        'company_id' => $platformCompany->id,
    ]);
    $staff->assignRole(RolesEnum::ADMIN);
    $staff->givePermissionTo('Update:Product');

    expect($staff->is_platform_staff)->toBeTrue();

    $this->actingAs($staff)
        ->get(route('epub-reader.reader', ['ebookableId' => $product->id], absolute: false))
        ->assertInertia(
            fn (Assert $page) => $page
            ->component('Ebook/Reader')
            ->where('isPlatformStaff', true)
        );
});

it('identifies platform staff without update permission', function () {
    $platformCompany = Company::factory()->create(['slug' => 'aitehub']);
    $product = Product::factory()->create();

    $staff = User::factory()->create([
        'company_id' => $platformCompany->id,
    ]);
    $staff->assignRole(RolesEnum::ADMIN);
    $staff->roles->each(fn ($role) => $role->revokePermissionTo('Update:Product'));
    $staff->revokePermissionTo('Update:Product');

    expect($staff->is_platform_staff)->toBeTrue();
    expect($staff->can('Update:Product'))->toBeFalse();

    $this->actingAs($staff)
        ->get(route('epub-reader.reader', ['ebookableId' => $product->id], absolute: false))
        ->assertInertia(
            fn (Assert $page) => $page
            ->component('Ebook/Reader')
            ->where('isPlatformStaff', true)
        );
});

it('identifies non-staff with update permission as false', function () {
    $otherCompany = Company::factory()->create(['slug' => 'other']);
    $product = Product::factory()->create([
        'company_id' => $otherCompany->id,
    ]);

    $user = User::factory()->create([
        'company_id' => $otherCompany->id,
    ]);
    $user->assignRole(RolesEnum::ADMIN);
    $user->givePermissionTo('Update:Product');

    expect($user->is_platform_staff)->toBeFalse();
    expect($user->can('Update:Product'))->toBeTrue();

    $this->actingAs($user)
        ->get(route('epub-reader.reader', ['ebookableId' => $product->id], absolute: false))
        ->assertInertia(
            fn (Assert $page) => $page
            ->component('Ebook/Reader')
            ->where('isPlatformStaff', false)
        );
});

it('uses reader profile mapped by environment for package reader route', function () {
    config()->set('epub-reader.reader.profile', null);
    config()->set('epub-reader.reader.profile_by_env.testing', 'conservative');

    $company = Company::factory()->create(['slug' => 'aitehub']);
    $product = Product::factory()->create([
        'company_id' => $company->id,
    ]);

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);

    $this->actingAs($user)
        ->get(route('epub-reader.reader', ['ebookableId' => $product->id], absolute: false))
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('Ebook/Reader')
                ->where('readerProfile', 'conservative')
        );
});
