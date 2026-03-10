<?php

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseChapter;
use App\Models\CourseHistory;
use App\Models\Event;
use App\Models\Post;
use App\Models\PostsCategory;
use App\Models\Product;
use App\Models\Serial;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['services.openai.key' => null]);
    putenv('OPENAI_API_KEY=');
});

it('salesPrice does not requery events when preloaded', function (): void {
    $user = User::factory()->create();

    $product = Product::factory()->create([
        'created_by' => $user->id,
        'company_id' => $user->company_id,
    ]);

    $event = Event::factory()->create([
        'created_by' => $user->id,
        'start_date' => now()->subDay(),
    ]);

    $product->events()->attach($event->id, [
        'sort'       => 1,
        'created_by' => $user->id,
    ]);

    $product->load('events');

    DB::enableQueryLog();
    DB::flushQueryLog();

    $product->getSalesPriceAttribute();

    expect(DB::getQueryLog())->toBeEmpty();
});

it('course likesCount does not requery when preloaded', function (): void {
    $user = User::factory()->create();
    $teacher = Teacher::factory()->create();
    $category = CourseCategory::factory()->create(['active' => true]);

    $course = Course::factory()->create([
        'teacher_id'  => $teacher->id,
        'category_id' => $category->id,
        'created_by'  => $user->id,
        'company_id'  => $user->company_id,
    ]);

    $reacter = $user->viaLoveReacter();
    if ($reacter->hasReactedTo($course, 'Like')) {
        $reacter->unreactTo($course, 'Like');
    }
    $reacter->reactTo($course, 'Like');

    $course->load('loveReactant.reactionCounters');

    DB::enableQueryLog();
    DB::flushQueryLog();

    $course->getLikesCountAttribute();

    expect(DB::getQueryLog())->toBeEmpty();
});

it('post likes does not requery when preloaded', function (): void {
    $user = User::factory()->create();
    $category = PostsCategory::factory()->create(['active' => true]);

    $post = Post::factory()->create([
        'posts_category_id' => $category->id,
        'created_by'        => $user->id,
        'company_id'        => $user->company_id,
    ]);

    $user->viaLoveReacter()->reactTo($post, 'Like');

    $post->load('loveReactant.reactionCounters');

    DB::enableQueryLog();
    DB::flushQueryLog();

    $post->getLikesAttribute();

    expect(DB::getQueryLog())->toBeEmpty();
});

it('serial likes does not requery when preloaded', function (): void {
    $user = User::factory()->create();

    $serial = Serial::factory()->create([
        'created_by' => $user->id,
    ]);

    $user->viaLoveReacter()->reactTo($serial, 'Like');

    $serial->load('loveReactant.reactionCounters');

    DB::enableQueryLog();
    DB::flushQueryLog();

    $serial->getLikesAttribute();

    expect(DB::getQueryLog())->toBeEmpty();
});

it('course progress does not requery when preloaded', function (): void {
    $user = User::factory()->create();
    $teacher = Teacher::factory()->create();
    $category = CourseCategory::factory()->create(['active' => true]);

    $course = Course::factory()->create([
        'teacher_id'  => $teacher->id,
        'category_id' => $category->id,
        'created_by'  => $user->id,
        'company_id'  => $user->company_id,
    ]);

    $chapter = CourseChapter::factory()->create([
        'course_id'  => $course->id,
        'created_by' => $user->id,
    ]);

    $unit = CourseChapter::factory()->unit($chapter->id)->create([
        'course_id'  => $course->id,
        'parent_id'  => $chapter->id,
        'created_by' => $user->id,
    ]);

    CourseHistory::query()->create([
        'user_id'         => $user->id,
        'course_id'       => $course->id,
        'chapter_id'      => $chapter->id,
        'unit_id'         => $unit->id,
        'progress'        => 100,
        'last_watched_at' => now(),
        'completed'       => true,
    ]);

    actingAs($user);

    $course->load('chapters.units', 'histories');

    DB::enableQueryLog();
    DB::flushQueryLog();

    $course->getCourseProgress();

    expect(DB::getQueryLog())->toBeEmpty();
});
