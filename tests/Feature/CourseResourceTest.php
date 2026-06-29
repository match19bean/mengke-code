<?php

use App\Enums\RolesEnum;
use App\Enums\CourseCategoryEnum;
use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Filament\Resources\ClubCourses\Pages\CreateClubCourse;
use App\Filament\Resources\ClubCourses\Pages\ListClubCourses;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\CourseChapter;
use App\Models\CourseUnit;
use App\Models\Course;
use App\Models\User;
use App\Models\UserStudent;
use App\Models\UserTeacher;
use Spatie\Permission\Models\Role;

function resolveCourseAdminUser(): User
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

it('管理員可以進入課程列表', function () {
    $admin = resolveCourseAdminUser();

    $this->actingAs($admin)
        ->livewire(ListCourses::class)
        ->assertSuccessful();
});

it('管理員可以建立與編輯課程', function () {
    $admin = resolveCourseAdminUser();
    $teacher = UserTeacher::factory()->create();
    $studentOne = UserStudent::factory()->create();
    $studentTwo = UserStudent::factory()->create();

    $this->actingAs($admin)
        ->livewire(CreateCourse::class)
        ->fillForm([
            'title'                    => 'N5 綜合養成班',
            'subtitle'                 => '每週三上午班',
            'meeting_url'              => 'https://zoom.us/j/1234567890',
            'user_teacher_id'          => $teacher->id,
            'students'                 => [$studentOne->id, $studentTwo->id],
            'language'                 => CourseLanguageEnum::Ja->value,
            'category'                 => CourseCategoryEnum::Intensive->value,
            'difficulty'               => CourseDifficultyEnum::A1A2->value,
            'primary_tags'             => ['listening', 'speaking'],
            'schedule_days'            => ['wed'],
            'schedule_text'            => '每週三 上午10:00 - 12:30',
            'max_students'             => 20,
            'is_limited_time'          => true,
            'limited_until'            => now()->addMonth()->toDateTimeString(),
            'allow_repeat_enrollment'  => true,
            'repeat_enrollment_limit'  => 2,
            'requires_homework_review' => true,
            'goal'                     => [
                'content' => '建立日文 N5 會話與聽力基礎。',
            ],
            'status' => CourseStatusEnum::Draft->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $course = Course::query()->where('title', 'N5 綜合養成班')->firstOrFail();

    $this->actingAs($admin)
        ->livewire(EditCourse::class, ['record' => $course->id])
        ->fillForm([
            'title'        => 'N5 綜合養成班（已更新）',
            'status'       => CourseStatusEnum::Published->value,
            'published_at' => now()->toDateTimeString(),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $course->refresh();

    expect($course->title)->toBe('N5 綜合養成班（已更新）')
        ->and($course->type?->value)->toBe(CourseTypeEnum::FlippedLearning->value)
        ->and($course->status?->value)->toBe(CourseStatusEnum::Published->value)
        ->and($course->students()->count())->toBe(2);
});

it('反轉學習與俱樂部後台列表依課程類型分流', function () {
    $admin = resolveCourseAdminUser();
    $flippedCourse = Course::factory()->create([
        'title' => '反轉學習課程',
        'type'  => CourseTypeEnum::FlippedLearning->value,
    ]);
    $clubCourse = Course::factory()->create([
        'title' => '俱樂部課程',
        'type'  => CourseTypeEnum::Club->value,
    ]);

    $this->actingAs($admin)
        ->livewire(ListCourses::class)
        ->assertCanSeeTableRecords([$flippedCourse])
        ->assertCanNotSeeTableRecords([$clubCourse]);

    $this->actingAs($admin)
        ->livewire(ListClubCourses::class)
        ->assertCanSeeTableRecords([$clubCourse])
        ->assertCanNotSeeTableRecords([$flippedCourse]);
});

it('管理員建立俱樂部課程時會自動標記課程類型', function () {
    $admin = resolveCourseAdminUser();
    $teacher = UserTeacher::factory()->create();

    $this->actingAs($admin)
        ->livewire(CreateClubCourse::class)
        ->fillForm([
            'title'           => 'N5 俱樂部',
            'meeting_url'     => 'https://zoom.us/j/1234567890',
            'user_teacher_id' => $teacher->id,
            'language'        => CourseLanguageEnum::Ja->value,
            'category'        => CourseCategoryEnum::Club->value,
            'difficulty'      => CourseDifficultyEnum::A1A2->value,
            'schedule_days'   => ['wed'],
            'schedule_text'   => '每週三 上午10:00 - 12:30',
            'max_students'    => 20,
            'goal'            => [
                'content' => '透過即時視訊練習日文會話。',
            ],
            'status' => CourseStatusEnum::Draft->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $course = Course::query()->where('title', 'N5 俱樂部')->firstOrFail();

    expect($course->type?->value)->toBe(CourseTypeEnum::Club->value);
});

it('課程可透過章節與單元關聯保存課綱', function () {
    $course = Course::factory()->create();

    $chapter = CourseChapter::query()->create([
        'course_id'     => $course->id,
        'chapter_title' => '第一章：發音基礎',
        'sort_order'    => 1,
    ]);

    CourseUnit::query()->create([
        'course_id'         => $course->id,
        'course_chapter_id' => $chapter->id,
        'title'             => '五十音與發音',
        'video_url'         => 'https://example.com/material-1',
        'is_free'           => true,
        'sort_order'        => 1,
    ]);

    expect($course->chapters()->count())->toBe(1)
        ->and($course->units()->count())->toBe(1)
        ->and($chapter->units()->count())->toBe(1)
        ->and($chapter->units()->first()?->is_free)->toBeTrue();
});
