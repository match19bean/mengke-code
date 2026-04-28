<?php

use App\Enums\RolesEnum;
use App\Filament\Resources\CourseBundles\Pages\CreateCourseBundle;
use App\Filament\Resources\CourseBundles\Pages\EditCourseBundle;
use App\Filament\Resources\CourseBundles\Pages\ListCourseBundles;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\User;
use Spatie\Permission\Models\Role;

function resolveCourseBundleAdminUser(): User
{
    $admin = User::query()->where('email', 'admin@aitehub.test')->first();

    if ($admin === null) {
        $admin = User::factory()->create([
            'email'             => 'admin@aitehub.test',
            'email_verified_at' => now(),
        ]);
    }

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    $admin->assignRole(RolesEnum::SUPER_ADMIN);

    return $admin;
}

it('管理員可以進入課程包列表', function () {
    $admin = resolveCourseBundleAdminUser();

    $this->actingAs($admin)
        ->livewire(ListCourseBundles::class)
        ->assertSuccessful();
});

it('管理員可以建立與編輯課程包', function () {
    $admin = resolveCourseBundleAdminUser();
    $courseOne = Course::factory()->create();
    $courseTwo = Course::factory()->create();
    $courseThree = Course::factory()->create();

    $this->actingAs($admin)
        ->livewire(CreateCourseBundle::class)
        ->fillForm([
            'title'       => '日文入門全攻略',
            'description' => '把五十音與基礎會話整合為一包。',
            'is_active'   => true,
            'courses'     => [$courseOne->id, $courseTwo->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $bundle = CourseBundle::query()->where('title', '日文入門全攻略')->firstOrFail();

    $this->actingAs($admin)
        ->livewire(EditCourseBundle::class, ['record' => $bundle->id])
        ->fillForm([
            'title'     => '日文入門全攻略（更新）',
            'courses'   => [$courseTwo->id, $courseThree->id],
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $bundle->refresh();

    expect($bundle->title)->toBe('日文入門全攻略（更新）')
        ->and($bundle->is_active)->toBeFalse()
        ->and($bundle->courses()->pluck('courses.id')->all())
        ->toEqualCanonicalizing([$courseTwo->id, $courseThree->id]);
});
