<?php

use App\Enums\CourseStatusEnum;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Teacher;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->teacher = Teacher::factory()->count(1)->create();
    $this->category = CourseCategory::factory()->count(1)->create();
});

it('updates status from VERIFIED to WAITING when publish_date is due', function () {
    $course = Course::factory()->create([
        'status'       => CourseStatusEnum::VERIFIED,
        'publish_date' => now()->subDay(),
        'start_date'   => now()->addDays(45),
    ]);

    Artisan::call('app:check-courses-status');

    $course->refresh();
    expect($course->status)->toBe(CourseStatusEnum::WAITING);
});

it('updates status from WAITING to COMING when start_date is within a month', function () {
    $course = Course::factory()->create([
        'status'     => CourseStatusEnum::WAITING,
        'start_date' => now()->addDays(15),
    ]);

    Artisan::call('app:check-courses-status');

    $course->refresh();
    expect($course->status)->toBe(CourseStatusEnum::COMING);
});

it('updates status from COMING to PUBLISHED when start_date is due', function () {
    $course = Course::factory()->create([
        'status'     => CourseStatusEnum::COMING,
        'start_date' => now()->subDay(),
    ]);

    Artisan::call('app:check-courses-status');

    $course->refresh();
    expect($course->status)->toBe(CourseStatusEnum::PUBLISHED);
});

it('updates status to ARCHIVE when end_date is due for ONSALE or PUBLISHED', function () {
    $course = Course::factory()->create([
        'status'   => CourseStatusEnum::ONSALE,
        'end_date' => now()->subDay(),
    ]);

    Artisan::call('app:check-courses-status');

    $course->refresh();
    expect($course->status)->toBe(CourseStatusEnum::ARCHIVE);
});

it('does not update status if conditions are not met', function () {
    $course = Course::factory()->create([
        'status'       => CourseStatusEnum::VERIFIED,
        'publish_date' => now()->addDay(),
        'start_date'   => now()->addDays(90),
        'end_date'     => now()->addDays(120),
    ]);

    Artisan::call('app:check-courses-status');

    $course->refresh();
    expect($course->status)->toBe(CourseStatusEnum::VERIFIED);
});
