<?php

use App\Enums\ProductTypeEnum;
use App\Models\Course;
use App\Models\CourseChapter;
use App\Models\CourseHistory;
use App\Models\ProductUser;
use App\Models\Teacher;
use App\Models\User;
use App\Services\course\CourseService;
use Illuminate\Support\Str;

it('returns the first incomplete paid unit for purchased users', function () {
    $user = User::factory()->create();
    auth()->login($user);

    $teacher = Teacher::factory()->create();

    $course = Course::factory()->create([
        'teacher_id' => $teacher->id,
    ])->fresh();
    $course->load('product');

    $chapter = CourseChapter::factory()->chapter()->create([
        'course_id' => $course->id,
        'sort'      => 1,
    ]);

    $unitOne = CourseChapter::factory()->unit($chapter->id)->create([
        'course_id' => $course->id,
        'sort'      => 1,
        'isFree'    => false,
    ]);

    $unitTwo = CourseChapter::factory()->unit($chapter->id)->create([
        'course_id' => $course->id,
        'sort'      => 2,
        'isFree'    => false,
    ]);

    CourseHistory::create([
        'user_id'         => $user->id,
        'course_id'       => $course->id,
        'chapter_id'      => $chapter->id,
        'unit_id'         => $unitOne->id,
        'progress'        => 100,
        'last_watched_at' => now(),
        'completed'       => true,
    ]);

    ProductUser::create([
        'product_id'   => $course->product->id,
        'product_type' => ProductTypeEnum::COURSE->value,
        'user_id'      => $user->id,
        'order_number' => Str::upper(Str::random(10)),
        'pages_read'   => 0,
        'bookmarks'    => null,
        'highlights'   => null,
        'created_by'   => $user->id,
        'created_at'   => now(),
    ]);

    $service = new CourseService();

    $chapters = $course->chapters()->with('units')->get();
    $histories = $course->histories()->get();

    $currentUnit = $service->initializeUnit($course->fresh('product'), $chapters, $histories);

    expect($currentUnit?->id)->toBe($unitTwo->id)
        ->and(CourseHistory::where('unit_id', $unitTwo->id)->exists())->toBeTrue();
});

it('defaults to the first unit when the user cannot access paid content', function () {
    $user = User::factory()->create();
    auth()->login($user);

    $teacher = Teacher::factory()->create();

    $course = Course::factory()->create([
        'teacher_id' => $teacher->id,
    ])->fresh();
    $course->load('product');

    $chapter = CourseChapter::factory()->chapter()->create([
        'course_id' => $course->id,
        'sort'      => 1,
    ]);

    $firstPaidUnit = CourseChapter::factory()->unit($chapter->id)->create([
        'course_id' => $course->id,
        'sort'      => 1,
        'isFree'    => false,
    ]);

    $service = new CourseService();

    $chapters = $course->chapters()->with('units')->get();
    $histories = $course->histories()->get();

    $currentUnit = $service->initializeUnit($course->fresh('product'), $chapters, $histories);

    expect($currentUnit?->id)->toBe($firstPaidUnit->id)
        ->and(CourseHistory::count())->toBe(0);
});
