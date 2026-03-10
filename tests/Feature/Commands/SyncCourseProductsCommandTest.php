<?php

use App\Enums\CourseTypeEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\ProductTypeEnum;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseDetail;
use App\Models\Teacher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CreatesTestUsers;

use function Pest\Laravel\artisan;

uses(CreatesTestUsers::class);

beforeEach(function () {
    Queue::fake();
    $this->company = $this->createTestingCompany();
    $this->author = $this->createCompanyUser($this->company);
    $this->teacher = Teacher::factory()->create([
        'company_id' => $this->company->id,
    ]);
    $this->courseCategory = CourseCategory::factory()->create([
        'created_by' => $this->author->id,
    ]);
});

it('creates product for regular course when missing', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::COURSE,
        'company_id'  => $this->company->id,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => '課程商品描述',
        'slogan'       => '課程標語',
    ]);

    $course->product()->delete();

    artisan('app:sync-course-products')->assertSuccessful();

    $course->refresh();

    expect($course->product)->not->toBeNull()
        ->and($course->product->type)->toBe(ProductTypeEnum::COURSE)
        ->and($course->product->title)->toBe($course->name.'|'.$course->title)
        ->and($course->product->productDetail->description)->toBe('課程商品描述')
        ->and($course->product->productDetail->intro)->toBe('課程標語');
});

it('creates audiobook product with correct type', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::AUDIO_BOOK,
        'company_id'  => $this->company->id,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => '有聲書描述',
        'slogan'       => '有聲書標語',
    ]);

    $course->product()->delete();

    artisan('app:sync-course-products')->assertSuccessful();

    $course->refresh();

    expect($course->product)->not->toBeNull()
        ->and($course->product->type)->toBe(ProductTypeEnum::AUDIO_BOOK);
});

it('activates product when course status is published', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::COURSE,
        'status'      => CourseStatusEnum::PUBLISHED,
        'company_id'  => $this->company->id,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => '上架課程描述',
        'slogan'       => '上架課程標語',
    ]);

    $course->product()->delete();

    artisan('app:sync-course-products')->assertSuccessful();

    $course->refresh();

    expect($course->product)->not->toBeNull()
        ->and($course->product->active)->toBe(1);
});

it('enables existing product when published course is inactive', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::COURSE,
        'status'      => CourseStatusEnum::PUBLISHED,
        'company_id'  => $this->company->id,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => '既有課程描述',
        'slogan'       => '既有課程標語',
    ]);

    $product = $course->product;
    $product->active = 0;
    $product->save();

    artisan('app:sync-course-products')->assertSuccessful();

    $course->refresh();

    expect($course->product->active)->toBe(1);
});

it('disables active product when course is not published', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::COURSE,
        'status'      => CourseStatusEnum::WAITING,
        'company_id'  => $this->company->id,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => '尚未上架描述',
        'slogan'       => '尚未上架標語',
    ]);

    $product = $course->product;
    $product->active = 1;
    $product->save();

    artisan('app:sync-course-products')->assertSuccessful();

    $course->refresh();

    expect($course->product->active)->toBe(0);
});

it('syncs product list price when course list price changes', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::COURSE,
        'status'      => CourseStatusEnum::WAITING,
        'company_id'  => $this->company->id,
        'list_price'  => 1000,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => '定價同步描述',
        'slogan'       => '定價同步標語',
    ]);

    $product = $course->product;
    $product->list_price = 5000;
    $product->save();

    $course->list_price = 2000;
    $course->save();

    artisan('app:sync-course-products')->assertSuccessful();

    $course->refresh();

    expect($course->product->list_price)->toBe(2000);
});

it('supports dry run without creating products', function () {
    $course = Course::factory()->create([
        'type'        => CourseTypeEnum::COURSE,
        'company_id'  => $this->company->id,
        'created_by'  => $this->author->id,
        'teacher_id'  => $this->teacher->id,
        'category_id' => $this->courseCategory->id,
    ]);

    CourseDetail::factory()->create([
        'course_id'    => $course->id,
        'product_desc' => 'Dry Run 描述',
        'slogan'       => 'Dry Run 標語',
    ]);

    $course->product()->delete();

    artisan('app:sync-course-products', ['--dry-run' => true])->assertSuccessful();

    $course->refresh();

    expect($course->product()->exists())->toBeFalse();
});
