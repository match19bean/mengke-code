<?php

use App\Enums\RolesEnum;
use App\Filament\Pages\BindStudentCourses;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\User;
use App\Models\UserStudent;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

function resolveBindStudentCoursesAdminUser(): User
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

it('管理員可以進入批次選課綁定頁', function () {
    $admin = resolveBindStudentCoursesAdminUser();

    $this->actingAs($admin);

    livewire(BindStudentCourses::class)
        ->assertSuccessful();
});

it('可將單課與課程包拆包課程綁定到多位學員', function () {
    $admin = resolveBindStudentCoursesAdminUser();
    $directCourse = Course::factory()->create();
    $bundleCourseOne = Course::factory()->create();
    $bundleCourseTwo = Course::factory()->create();

    $bundle = CourseBundle::factory()->create();
    $bundle->courses()->sync([$directCourse->id, $bundleCourseOne->id, $bundleCourseTwo->id]);

    $studentOne = UserStudent::factory()->create();
    $studentTwo = UserStudent::factory()->create();

    $this->actingAs($admin);

    livewire(BindStudentCourses::class)
        ->call('bindCoursesFromClient', [$directCourse->id], [$bundle->id], [$studentOne->id, $studentTwo->id])
        ->assertHasNoErrors();

    expect($studentOne->courses()->pluck('courses.id')->all())
        ->toEqualCanonicalizing([$directCourse->id, $bundleCourseOne->id, $bundleCourseTwo->id]);

    expect($studentTwo->courses()->pluck('courses.id')->all())
        ->toEqualCanonicalizing([$directCourse->id, $bundleCourseOne->id, $bundleCourseTwo->id]);
});
