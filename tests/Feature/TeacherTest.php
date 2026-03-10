<?php

use App\Filament\Resources\Teachers\Pages\CreateTeacher;
use App\Filament\Resources\Teachers\Pages\EditTeacher;
use App\Filament\Resources\Teachers\Pages\ListTeachers;
use App\Models\Teacher;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first();
    $this->manager = User::query()->where('email', 'manager@platform.test')->first();
    $this->editor = User::query()->where('email', 'editor@platform.test')->first();
});

test('admin、manager、editor can view teacher list', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListTeachers::class)
        ->assertSuccessful();

    $this->actingAs($this->manager)
        ->livewire(ListTeachers::class)
        ->assertSuccessful();

    $this->actingAs($this->editor)
        ->livewire(ListTeachers::class)
        ->assertSuccessful();
});

test('admin、manager、editor can create teacher', function () {
    // 取得目前資料庫中的 Post 數量
    $initialCount = Teacher::count();
    // 建立一個模擬的圖片檔案
    Storage::fake('public'); // 使用 'public' disk
    $photo = UploadedFile::fake()->image('teacher-photo.jpg');

    $this->actingAs($this->superAdmin)
        ->livewire(CreateTeacher::class)
        ->fillForm([
            'name'     => fake()->firstName,
            'nickname' => fake()->lastName,
            'title'    => fake()->jobTitle,
            'profile'  => fake()->paragraph,
            'active'   => 1,
            'img'      => $photo,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->actingAs($this->manager)
        ->livewire(CreateTeacher::class)
        ->fillForm([
            'name'     => fake()->firstName,
            'nickname' => fake()->lastName,
            'title'    => fake()->jobTitle,
            'profile'  => fake()->paragraph,
            'active'   => 1,
            'img'      => $photo,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->actingAs($this->editor)
        ->livewire(CreateTeacher::class)
        ->fillForm([
            'name'     => fake()->firstName,
            'nickname' => fake()->lastName,
            'title'    => fake()->jobTitle,
            'profile'  => fake()->paragraph,
            'active'   => 1,
            'img'      => $photo,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // 驗證表中的資料筆數是否增加 1
    $this->assertCount($initialCount + 3, Teacher::all());
});

test('admin、manager、editor can edit teacher', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($this->superAdmin)
        ->livewire(EditTeacher::class, ['record' => $teacher->id])
        ->assertSuccessful();

    $this->actingAs($this->manager)
        ->livewire(EditTeacher::class, ['record' => $teacher->id])
        ->assertSuccessful();

    $this->actingAs($this->editor)
        ->livewire(EditTeacher::class, ['record' => $teacher->id])
        ->assertSuccessful();
});

test('manager can not delete', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($this->manager)
        ->livewire(EditTeacher::class, [
            'record' => $teacher->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);
});
