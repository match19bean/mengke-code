<?php

use App\Enums\CourseStatusEnum;
use App\Enums\LangEnum;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first();
    $this->manager = User::query()->where('email', 'manager@platform.test')->first();
    $this->editor = User::query()->where('email', 'editor@platform.test')->first();
    $this->teacher = Teacher::factory()->count(1)->create();
    $this->category = CourseCategory::factory()->count(1)->create();
});

test('admin can view course category list', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListCourses::class)
        ->assertSuccessful();
});

test('admin can create course category', function () {
    // 取得目前資料庫中的 Post 數量
    $initialCount = Course::count();
    Storage::fake('public');
    $imagePath = public_path('assets/img/course/default_course_cover.webp');
    $image = UploadedFile::fake()->createWithContent(
        'course-cover.webp',
        File::get($imagePath)
    );

    $this->actingAs($this->superAdmin)
        ->livewire(CreateCourse::class)
        ->fillForm([
            'name'         => fake()->text(20),
            'title'        => fake()->text(20),
            'description'  => fake()->text(100),
            'status'       => CourseStatusEnum::DRAFT,
            'teacher_id'   => Teacher::first()->id,
            'category_id'  => CourseCategory::first()->id,
            'lang'         => LangEnum::ZH_TW,
            'list_price'   => 100000,
            'sales_price'  => 10000,
            'start_date'   => now()->toDatetimeString(),
            'publish_date' => now()->toDatetimeString(),
            'img'          => [$image],
            'detail'       => [
                'description' => [
                    'type'    => 'doc',
                    'content' => [
                        [
                            'type'    => 'paragraph',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => '課程介紹',
                                ],
                            ],
                        ],
                    ],
                ],
                'faq' => [],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // 驗證表中的資料筆數是否增加 1
    $this->assertCount($initialCount + 1, Course::all());
});

test('manager and editor can view course list', function () {
    $this->actingAs($this->manager)
        ->livewire(ListCourses::class)
        ->assertSuccessful();

    $this->actingAs($this->editor)
        ->livewire(ListCourses::class)
        ->assertSuccessful();
});

test('manager and editor can create course', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateCourse::class)
        ->assertSuccessful();

    $this->actingAs($this->editor)
        ->livewire(CreateCourse::class)
        ->assertSuccessful();
});

test('admin and manager and editor can edit course', function () {

    $course = Course::factory()->create();

    $this->actingAs($this->superAdmin)
        ->livewire(EditCourse::class, ['record' => $course->id])
        ->assertSuccessful();

    $this->actingAs($this->manager)
        ->livewire(EditCourse::class, ['record' => $course->id])
        ->assertSuccessful();

    $this->actingAs($this->editor)
        ->livewire(EditCourse::class, ['record' => $course->id])
        ->assertSuccessful();
});

test('Guest Can Show the Course', function () {
    // 建立必要資料
    $course = Course::factory()->create();

    // act：模擬 GET 請求
    $response = $this->get(route('platform.courses.show', $course->ulid));

    // assert：檢查 HTTP 回傳成功、Inertia 頁面正確
    $response->assertOk()
        ->assertInertia(
            fn ($page) => $page
            ->component('Course/show')
            ->has('course')
            ->has('cartContent')
        );
});

test('Can not find Course Return 404', function () {
    // 無效課程 ID
    $this->get(route('platform.courses.show', 'non-existent-ulid'))
        ->assertNotFound();
});

test('Login User Can Fast Checkout And Show Purchased', function () {

    $course = Course::factory()->free()->create();

    // 執行 fastCheckout（模擬購買）
    $this->actingAs($this->editor, 'web')
        ->post(route('platform.shop.checkout.fast'), [
            'course_id' => $course->id,
        ])->assertOk()->assertJson(['message' => '快速結帳成功！']);

    // 確認再次造訪課程頁面時，purchased 為 true
    $this->actingAs($this->editor)
        ->get(route('platform.courses.show', $course->ulid))
        ->assertOk()
        ->assertInertia(
            fn ($page) => $page
                ->where('course.purchased', true)
        );
});
