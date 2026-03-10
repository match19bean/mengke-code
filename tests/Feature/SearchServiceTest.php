<?php

use App\Enums\CourseTypeEnum;
use App\Enums\PostStatusEnum;
use App\Enums\ProductTypeEnum;
use App\Enums\SerialStatusEnum;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Post;
use App\Models\Product;
use App\Models\Serial;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Search\SearchService;

it('returns empty product result when keyword is blank', function (): void {
    $result = app(SearchService::class)->searchProducts('');

    expect($result['keyword'])->toBe('')
        ->and($result['products']->total())->toBe(0)
        ->and($result['audioUlid'])->toBeNull()
        ->and($result['typeCounts'])->toBe([
            'ebook'  => 0,
            'audio'  => 0,
            'course' => 0,
            'point'  => 0,
        ]);
});

it('searches products by keyword across fields', function (): void {
    $target = Product::factory()->create([
        'title' => 'Laravel 密技',
        'type'  => ProductTypeEnum::EPUB_FLOATING,
    ]);
    // 干擾資料
    Product::factory()->count(2)->create(['title' => '其他商品']);

    $result = app(SearchService::class)->searchProducts('Laravel');

    expect(collect($result['products']->items())->pluck('id'))->toContain($target->id);
});

it('returns empty posts when keyword is blank', function (): void {
    $result = app(SearchService::class)->searchPosts('');

    expect($result['keyword'])->toBe('')
        ->and($result['posts']->total())->toBe(0);
});

it('searches posts by title', function (): void {
    $post = Post::factory()->create([
        'title'  => '旅行札記',
        'active' => PostStatusEnum::PUBLISHED,
    ]);
    Post::factory()->create(['title' => '無關標題']);

    $result = app(SearchService::class)->searchPosts('旅行');

    expect($result['posts']->total())->toBe(1)
        ->and($result['posts']->first()?->id)->toBe($post->id);
});

it('searches courses by title and teacher', function (): void {
    $teacher = Teacher::factory()->create();
    $category = CourseCategory::factory()->create();
    $user = User::factory()->create();

    $course = Course::factory()->create([
        'title'       => 'PHP 入門課',
        'type'        => CourseTypeEnum::COURSE,
        'teacher_id'  => $teacher->id,
        'category_id' => $category->id,
        'created_by'  => $user->id,
        'company_id'  => $user->company_id,
    ]);

    $result = app(SearchService::class)->searchCourses('PHP');

    expect($result['courses']->total())->toBe(1)
        ->and($result['courses']->first()?->id)->toBe($course->id);
});

it('searches serials by name and author', function (): void {
    $serial = Serial::factory()->create([
        'name'   => '奇幻連載',
        'status' => SerialStatusEnum::PUBLISHED,
    ]);

    $result = app(SearchService::class)->searchSerials('奇幻');

    expect($result['serials']->total())->toBe(1)
        ->and($result['serials']->first()?->id)->toBe($serial->id);
});
