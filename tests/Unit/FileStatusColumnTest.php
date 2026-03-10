<?php

use App\Enums\ProductTypeEnum;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseChapter;
use App\Models\Product;
use App\Models\Teacher;

it('shows ebook file size in file status column', function () {
    $product = Product::factory()->create([
        'type' => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $product->ebook()->create([
        'total_pages'          => 12,
        'location'             => 'epubcfi(/6/2)',
        'epub_file_size_bytes' => 1048576,
    ]);

    $html = view('filament.tables.columns.file-status', [
        'getRecord' => fn () => $product,
    ])->render();

    expect($html)->toContain('檔案大小');
    expect($html)->toContain('1.00 MB');
});

it('shows chapter and unit counts for course in file status column', function () {
    Teacher::factory()->create();
    CourseCategory::factory()->create();

    $course = Course::factory()->create();

    $chapter = CourseChapter::factory()->chapter()->create([
        'course_id' => $course->id,
    ]);

    CourseChapter::factory()->unit($chapter->id)->create([
        'course_id' => $course->id,
    ]);

    CourseChapter::factory()->unit($chapter->id)->create([
        'course_id' => $course->id,
    ]);

    $product = Product::query()
        ->where('number', $course->id)
        ->where('type', ProductTypeEnum::COURSE)
        ->firstOrFail();

    $course->loadCount(['chapters', 'units']);
    $product->setRelation('course', $course);

    $html = view('filament.tables.columns.file-status', [
        'getRecord' => fn () => $product,
    ])->render();

    expect($html)->toContain('章節: 1');
    expect($html)->toContain('單元: 2');
});
