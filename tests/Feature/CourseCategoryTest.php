<?php

use App\Filament\Resources\CourseCategories\Pages\CreateCourseCategory;
use App\Filament\Resources\CourseCategories\Pages\EditCourseCategory;
use App\Filament\Resources\CourseCategories\Pages\ListCourseCategories;
use App\Models\CourseCategory;
use App\Models\User;

beforeEach(function () {
    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first();
    $this->manager = User::query()->where('email', 'manager@platform.test')->first();
    $this->editor = User::query()->where('email', 'editor@platform.test')->first();
});

test('admin can view course category list', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListCourseCategories::class)
        ->assertSuccessful();
});

test('admin can create course category', function () {
    // 取得目前資料庫中的 Post 數量
    $initialCount = CourseCategory::count();

    $this->actingAs($this->superAdmin)
        ->livewire(CreateCourseCategory::class)
        ->fillForm([
            'name'   => fake()->text(10),
            'active' => true,
            'sort'   => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // 驗證表中的資料筆數是否增加 1
    $this->assertCount($initialCount + 1, CourseCategory::all());

});

test('manager can manage course categories', function () {
    $initialCount = CourseCategory::count();

    $this->actingAs($this->manager)
        ->livewire(ListCourseCategories::class)
        ->assertSuccessful();

    $this->actingAs($this->manager)
        ->livewire(CreateCourseCategory::class)
        ->fillForm([
            'name'   => fake()->text(10),
            'active' => true,
            'sort'   => 2,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertCount($initialCount + 1, CourseCategory::all());

    $category = CourseCategory::latest('id')->first();

    $this->actingAs($this->manager)
        ->livewire(EditCourseCategory::class, ['record' => $category->id])
        ->assertSuccessful();
});

test('editor can not manage course categories', function () {
    $this->actingAs($this->editor)
        ->livewire(ListCourseCategories::class)
        ->assertForbidden();

    $this->actingAs($this->editor)
        ->livewire(CreateCourseCategory::class)
        ->assertForbidden();

    $this->actingAs($this->editor)
        ->livewire(EditCourseCategory::class, ['record' => 1])
        ->assertForbidden();
});

test('super admin can edit', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(EditCourseCategory::class, ['record' => 1])
        ->assertSuccessful();
});

test('super admin can delete', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListCourseCategories::class)
        ->assertTableBulkActionExists('delete');
});
