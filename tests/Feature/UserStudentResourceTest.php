<?php

use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\RolesEnum;
use App\Enums\StudentGenderEnum;
use App\Filament\Resources\UserStudents\Pages\CreateUserStudent;
use App\Filament\Resources\UserStudents\Pages\EditUserStudent;
use App\Filament\Resources\UserStudents\Pages\ListUserStudents;
use App\Models\CourseBundle;
use App\Models\Course;
use App\Models\User;
use App\Models\UserStudent;
use App\Models\UserTeacher;
use Spatie\Permission\Models\Role;

function resolveStudentAdminUser(): User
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

it('管理員可以進入學員列表', function () {
    $admin = resolveStudentAdminUser();

    $this->actingAs($admin)
        ->livewire(ListUserStudents::class)
        ->assertSuccessful();
});

it('管理員可以建立與編輯學員資料', function () {
    $admin = resolveStudentAdminUser();
    $member = User::factory()->create();
    $otherMember = User::factory()->create();
    $advisor = UserTeacher::factory()->create();
    $directCourse = Course::factory()->create();
    $extraCourse = Course::factory()->create();
    $bundleOnlyCourse = Course::factory()->create();

    $courseBundle = CourseBundle::factory()->create();
    $courseBundle->courses()->sync([$directCourse->id, $bundleOnlyCourse->id]);

    $this->actingAs($admin)
        ->livewire(CreateUserStudent::class)
        ->fillForm([
            'user_id'            => $member->id,
            'student_no'         => '2017010001',
            'display_name'       => '姜小文',
            'gender'             => StudentGenderEnum::Female->value,
            'target_language'    => CourseLanguageEnum::Ja->value,
            'current_level'      => CourseDifficultyEnum::A1A2->value,
            'goal_level'         => CourseDifficultyEnum::B1B2->value,
            'advisor_teacher_id' => $advisor->id,
            'courses'            => [$directCourse->id, $extraCourse->id],
            'course_bundle_ids'  => [$courseBundle->id],
            'notes'              => '初始學員建檔',
            'active'             => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $student = UserStudent::query()->where('student_no', '2017010001')->firstOrFail();

    $this->actingAs($admin)
        ->livewire(EditUserStudent::class, ['record' => $student->id])
        ->fillForm([
            'user_id'      => $otherMember->id,
            'display_name' => '姜小文（更新）',
            'goal_level'   => CourseDifficultyEnum::C1Plus->value,
            'notes'        => '調整學習目標',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $student->refresh();

    expect($student->display_name)->toBe('姜小文（更新）')
        ->and($student->user_id)->toBe($member->id)
        ->and($student->goal_level?->value)->toBe(CourseDifficultyEnum::C1Plus->value)
        ->and($student->courses()->count())->toBe(3)
        ->and($student->courses()->pluck('courses.id')->all())
        ->toContain($directCourse->id, $extraCourse->id, $bundleOnlyCourse->id);
});
