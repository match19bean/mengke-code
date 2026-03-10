<?php

use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Enums\PostStatusEnum;
use App\Enums\PostTypeEnum;
use App\Enums\ProductTypeEnum;
use App\Enums\SerialStatusEnum;
use App\Enums\SerialTypeEnum;
use App\Models\Company;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Post;
use App\Models\PostsCategory;
use App\Models\Product;
use App\Models\Serial;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Search\SearchService;
use Cog\Laravel\Love\ReactionType\Models\ReactionType;
use Tests\Support\RefreshDatabaseWithoutSeed;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithoutSeed::class);

beforeEach(function (): void {
    config(['services.openai.key' => null]);
    putenv('OPENAI_API_KEY=');

    $this->primaryCompany = Company::factory()->create(['name' => 'Primary Company']);
    $this->alternateCompany = Company::factory()->create(['name' => 'Alternate Company']);

    $this->primaryUser = User::factory()->create([
        'company_id' => $this->primaryCompany->id,
    ]);

    $this->alternateUser = User::factory()->create([
        'company_id' => $this->alternateCompany->id,
        'created_by' => $this->primaryUser->id,
    ]);

    actingAs($this->primaryUser);

    ReactionType::query()->firstOrCreate(
        ['name' => 'Like'],
        ['mass' => 1]
    );
});

it('會先將簡體中文搜尋字詞轉為繁體再回傳', function (): void {
    $result = app(SearchService::class)->searchPosts('汉字');

    expect($result['keyword'])->toBe('漢字');
});

it('支援商品空查詢、多字詞搜尋與教師名稱搜尋', function (): void {
    $blank = app(SearchService::class)->searchProducts('  ');

    expect($blank['keyword'])->toBe('')
        ->and($blank['products']->total())->toBe(0)
        ->and($blank['audioUlid'])->toBeNull()
        ->and($blank['typeCounts'])->toBe([
            'ebook'  => 0,
            'audio'  => 0,
            'course' => 0,
            'point'  => 0,
        ]);

    actingAs($this->alternateUser);

    $audioCategory = CourseCategory::factory()->create(['name' => '音頻分類', 'active' => true]);
    $audioTeacher = Teacher::factory()->create();

    $audioCourse = Course::factory()->make([
        'name'         => '音頻課程',
        'title'        => '音頻課程標題',
        'category_id'  => $audioCategory->id,
        'teacher_id'   => $audioTeacher->id,
        'company_id'   => $this->alternateCompany->id,
        'created_by'   => $this->alternateUser->id,
        'status'       => CourseStatusEnum::PUBLISHED,
        'type'         => CourseTypeEnum::AUDIO_BOOK,
        'start_date'   => now()->subDays(5)->toDateString(),
        'publish_date' => now()->subDays(10)->toDateString(),
    ]);
    $audioCourse->save();

    $audioProduct = Product::factory()->create([
        'title'      => '音頻 課程 特輯',
        'subtitle'   => '音頻課程 精選',
        'number'     => (string) $audioCourse->id,
        'type'       => ProductTypeEnum::AUDIO_BOOK,
        'company_id' => $this->alternateCompany->id,
        'start_date' => now()->subDay(),
    ]);

    Product::factory()->create([
        'title'      => '不相關的商品',
        'subtitle'   => '其他內容',
        'number'     => 'UNRELATED-1',
        'company_id' => $this->alternateCompany->id,
        'start_date' => now()->subDay(),
    ]);

    $designCategory = CourseCategory::factory()->create(['name' => '設計分類', 'active' => true]);
    $designTeacher = Teacher::factory()->create(['name' => '王小明']);

    $designCourse = Course::factory()->make([
        'name'         => '設計工作坊',
        'title'        => '設計作品集',
        'category_id'  => $designCategory->id,
        'teacher_id'   => $designTeacher->id,
        'company_id'   => $this->alternateCompany->id,
        'created_by'   => $this->alternateUser->id,
        'status'       => CourseStatusEnum::PUBLISHED,
        'type'         => CourseTypeEnum::COURSE,
        'start_date'   => now()->subDays(2)->toDateString(),
        'publish_date' => now()->subDays(5)->toDateString(),
    ]);
    $designCourse->save();

    $courseProduct = Product::factory()->create([
        'title'      => '設計工作坊商品',
        'number'     => (string) $designCourse->id,
        'type'       => ProductTypeEnum::COURSE,
        'company_id' => $designCourse->company_id,
        'active'     => true,
        'start_date' => now()->subDay(),
    ]);

    actingAs($this->primaryUser);

    $multiKeyword = app(SearchService::class)->searchProducts('音頻 課程');
    $teacherKeyword = app(SearchService::class)->searchProducts('王小明');

    expect($multiKeyword['keyword'])->toBe('音頻 課程')
        ->and($multiKeyword['products']->total())->toBe(1)
        ->and(collect($multiKeyword['products']->items())->first()->is($audioProduct))->toBeTrue()
        ->and($multiKeyword['audioUlid'])->toBe($audioCourse->ulid);

    expect($courseProduct)->not->toBeNull()
        ->and($teacherKeyword['keyword'])->toBe('王小明')
        ->and($teacherKeyword['products']->total())->toBe(1)
        ->and(collect($teacherKeyword['products']->items())->first()->is($courseProduct))->toBeTrue();
});

it('支援課程空查詢、有結果查詢與無結果查詢', function (): void {
    actingAs($this->alternateUser);

    $category = CourseCategory::factory()->create(['name' => '資料分析', 'active' => true]);
    $teacher = Teacher::factory()->create();

    $course = Course::factory()->create([
        'name'         => 'Laravel 進階課程',
        'title'        => 'Laravel 進階技巧',
        'category_id'  => $category->id,
        'teacher_id'   => $teacher->id,
        'company_id'   => $this->alternateCompany->id,
        'created_by'   => $this->alternateUser->id,
        'status'       => CourseStatusEnum::PUBLISHED,
        'type'         => CourseTypeEnum::COURSE,
        'start_date'   => now()->subDays(2)->toDateString(),
        'publish_date' => now()->subWeek()->toDateString(),
    ]);

    Course::factory()->create([
        'name'         => '其他課程',
        'title'        => '無關的課程',
        'category_id'  => $category->id,
        'teacher_id'   => $teacher->id,
        'company_id'   => $this->alternateCompany->id,
        'status'       => CourseStatusEnum::PUBLISHED,
        'type'         => CourseTypeEnum::COURSE,
        'start_date'   => now()->subDays(2)->toDateString(),
        'publish_date' => now()->subWeek()->toDateString(),
    ]);

    actingAs($this->primaryUser);

    $blank = app(SearchService::class)->searchCourses('   ');
    $matched = app(SearchService::class)->searchCourses('Laravel');

    /** @var Course $matchedCourse */
    $matchedCourse = $matched['courses']->items()[0];

    expect($blank['keyword'])->toBe('')
        ->and($blank['courses']->total())->toBe(0);

    expect($matched['keyword'])->toBe('Laravel')
        ->and($matched['courses']->total())->toBe(1)
        ->and($matchedCourse->is($course))->toBeTrue()
        ->and($matchedCourse->relationLoaded('media'))->toBeTrue()
        ->and($matchedCourse->relationLoaded('loveReactant'))->toBeTrue()
        ->and($matchedCourse->loveReactant?->relationLoaded('reactionCounters'))->toBeTrue()
        ->and($matchedCourse->relationLoaded('product'))->toBeTrue();

    if ($matchedCourse->product) {
        expect($matchedCourse->product->relationLoaded('events'))->toBeTrue();
    }

});

it('支援文章一般查詢、無結果查詢與類型統計', function (): void {
    actingAs($this->alternateUser);

    $category = PostsCategory::factory()->create(['name' => '技術文章', 'active' => true]);

    $createPost = function (array $attributes) use ($category): Post {
        return Post::query()->create(array_merge([
            'posts_category_id' => $category->id,
            'title'             => '測試文章',
            'content'           => ['type' => 'doc', 'content' => []],
            'start_date'        => now()->subDay()->toDateString(),
            'active'            => PostStatusEnum::PUBLISHED,
            'type'              => PostTypeEnum::NORMAL,
            'company_id'        => $this->alternateCompany->id,
            'created_by'        => $this->alternateUser->id,
        ], $attributes));
    };

    $matchingPost = $createPost([
        'title'             => 'Laravel 搜尋技巧',
        'posts_category_id' => $category->id,
    ]);

    $createPost([
        'title'             => '其他主題',
        'posts_category_id' => $category->id,
    ]);

    $createPost([
        'title'             => '探索 測試文章',
        'type'              => PostTypeEnum::NORMAL,
        'posts_category_id' => $category->id,
    ]);

    $sectionPost = $createPost([
        'title'             => '探索 專欄文章',
        'type'              => PostTypeEnum::SECTION,
        'posts_category_id' => $category->id,
    ]);

    $createPost([
        'title'             => '探索 章節內容',
        'type'              => PostTypeEnum::SERIAL,
        'posts_category_id' => $category->id,
    ]);

    actingAs($this->primaryUser);

    $matched = app(SearchService::class)->searchPosts('Laravel');
    $filtered = app(SearchService::class)->searchPosts('探索', types: [PostTypeEnum::SECTION]);

    /** @var Post $matchedItem */
    $matchedItem = collect($matched['posts']->items())->sole();

    expect($matched['keyword'])->toBe('Laravel')
        ->and($matched['posts']->total())->toBe(1)
        ->and($matchedItem->is($matchingPost))->toBeTrue()
        ->and($matchedItem->relationLoaded('media'))->toBeTrue();

    expect($filtered['posts']->total())->toBe(1)
        ->and(collect($filtered['posts']->items())->sole()->is($sectionPost))->toBeTrue()
        ->and($filtered['typeCounts'])->toBe([
            'normal'  => 1,
            'section' => 1,
            'serial'  => 1,
        ]);
});

it('支援專欄一般查詢、無結果查詢與類型統計', function (): void {
    actingAs($this->alternateUser);

    $laravelSerial = Serial::factory()->create([
        'title'      => 'Laravel 專欄指南',
        'status'     => SerialStatusEnum::PUBLISHED,
        'created_by' => $this->alternateUser->id,
    ]);

    Serial::factory()->create([
        'title'  => '其他主題',
        'status' => SerialStatusEnum::PUBLISHED,
    ]);

    Serial::factory()->create([
        'title'  => '旅行日記',
        'status' => SerialStatusEnum::PUBLISHED,
    ]);

    $sectionSerial = Serial::factory()->create([
        'title'      => '探索 專欄',
        'status'     => SerialStatusEnum::PUBLISHED,
        'type'       => SerialTypeEnum::SECTION,
        'created_by' => $this->alternateUser->id,
    ]);

    Serial::factory()->create([
        'title'      => '探索 連載',
        'status'     => SerialStatusEnum::PUBLISHED,
        'type'       => SerialTypeEnum::SERIAL,
        'created_by' => $this->alternateUser->id,
    ]);

    actingAs($this->primaryUser);

    $matched = app(SearchService::class)->searchSerials('Laravel');
    $none = app(SearchService::class)->searchSerials('不存在的專欄');
    $typeCounted = app(SearchService::class)->searchSerials('探索');
    $filtered = app(SearchService::class)->searchSerials('探索', types: [SerialTypeEnum::SECTION]);

    expect($matched['keyword'])->toBe('Laravel')
        ->and($matched['serials']->total())->toBe(1)
        ->and($matched['serials']->items()[0]->is($laravelSerial))->toBeTrue()
        ->and($matched['serials']->items()[0]->relationLoaded('media'))->toBeTrue()
        ->and($matched['serials']->items()[0]->relationLoaded('loveReactant'))->toBeTrue()
        ->and($matched['serials']->items()[0]->loveReactant?->relationLoaded('reactionCounters'))->toBeTrue();

    expect($none['keyword'])->toBe('不存在的專欄')
        ->and($none['serials']->total())->toBe(0);

    expect($typeCounted['typeCounts'])->toBe([
        'section' => 1,
        'serial'  => 1,
    ])
        ->and($typeCounted['serials']->total())->toBe(2);

    expect($filtered['serials']->total())->toBe(1)
        ->and(collect($filtered['serials']->items())->sole()->is($sectionSerial))->toBeTrue()
        ->and($filtered['typeCounts'])->toBe([
            'section' => 1,
            'serial'  => 1,
        ]);
});
