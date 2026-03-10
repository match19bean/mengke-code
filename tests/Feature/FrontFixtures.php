<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CampaignTypeEnum;
use App\Enums\CourseChapterTypeEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\PaymentTypeEnum;
use App\Enums\PostStatusEnum;
use App\Enums\PostTypeEnum;
use App\Enums\ProductTypeEnum;
use App\Enums\ReportStatusEnum;
use App\Enums\SerialStatusEnum;
use App\Enums\SerialTypeEnum;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Celebrities;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseChapter;
use App\Models\News;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Post;
use App\Models\PostsCategory;
use App\Models\NewsCategory;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductUser;
use App\Models\Report;
use App\Models\Serial;
use App\Models\SerialCategory;
use App\Models\SerialChapter;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Carts\CartService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Parallax\FilamentComments\Models\FilamentComment;
use Vimeo\Laravel\Facades\Vimeo;

final class FrontFixtures
{
    public readonly User $member;

    public readonly Product $product;

    public readonly Course $course;

    public readonly Post $post;

    public readonly Category $shopCategory;

    public readonly PostsCategory $postsCategory;

    public readonly CourseCategory $courseCategory;

    public readonly SerialCategory $serialCategory;

    public readonly SerialCategory $sectionCategory;

    public readonly Teacher $teacher;

    public readonly Celebrities $celebrity;

    public readonly Serial $section;

    public readonly Serial $serial;

    public readonly SerialChapter $sectionUnit;

    public readonly SerialChapter $serialUnit;

    public readonly Report $report;

    public readonly Campaign $campaign;

    public readonly string $orderNumber;

    public readonly Course $audioCourse;

    public readonly NewsCategory $newsCategory;

    public readonly News $news;

    /**
     * 建立支援多種路由所需的測試資料並回傳自身。
     */
    public static function create(): self
    {
        $instance = new self();
        $instance->member = User::query()->where('email', 'member@platform.test')->first()
            ?? User::factory()->create([
                'email'             => 'member@platform.test',
                'password'          => bcrypt('1qazXSW@'),
                'email_verified_at' => now(),
                'company_id'        => 4,
            ]);
        $instance->member->forceFill([
            'company_id' => 4,
        ])->save();

        $instance->newsCategory = NewsCategory::query()->where('company_id', 4)->first()
            ?? NewsCategory::query()->create([
                'name'       => '最新消息',
                'sort'       => 1,
                'active'     => true,
                'company_id' => 4,
                'created_by' => $instance->member->id,
            ]);

        $instance->news = News::query()->valid()->first()
            ?? News::factory()->create([
                'company_id'       => 4,
                'news_category_id' => $instance->newsCategory->id,
                'title'            => '平台最新消息',
                'slug'             => 'platform-news-slug',
                'content'          => ['type' => 'doc', 'content' => []],
                'start_date'       => now()->toDateString(),
                'active'           => true,
                'sort'             => 1,
                'created_by'       => $instance->member->id,
            ]);

        $instance->shopCategory = Category::query()->where('active', true)->where('parent_id', '!=', 0)->first()
            ?? Category::create([
                'parent_id'  => 1,
                'name'       => '測試分類',
                'sort'       => 1,
                'active'     => true,
                'created_by' => 1,
            ]);

        $instance->postsCategory = PostsCategory::query()->first()
            ?? PostsCategory::factory()->create([
                'name'       => '測試文章分類',
                'sort'       => 1,
                'active'     => true,
                'created_by' => 1,
            ]);

        $instance->courseCategory = CourseCategory::query()->first()
            ?? CourseCategory::factory()->create([
                'name'       => '測試課程分類',
                'created_by' => 1,
            ]);

        $instance->teacher = Teacher::query()->first() ?? Teacher::factory()->create();

        $instance->serialCategory = SerialCategory::query()->serial()->valid()->first()
            ?? SerialCategory::factory()->serial()->create([
                'created_by' => $instance->member->id,
                'updated_by' => $instance->member->id,
            ]);

        $instance->sectionCategory = SerialCategory::query()->section()->valid()->first()
            ?? SerialCategory::factory()->section()->create([
                'created_by' => $instance->member->id,
                'updated_by' => $instance->member->id,
            ]);

        $instance->celebrity = Celebrities::query()->valid()->first()
            ?? Celebrities::factory()->create([
                'start_date' => now()->subDays(5)->format((string) config('project.date_format', 'Y-m-d')),
                'end_date'   => now()->addMonths(3)->format((string) config('project.date_format', 'Y-m-d')),
                'active'     => true,
                'created_by' => $instance->member->id,
                'updated_by' => $instance->member->id,
            ]);

        $instance->product = Product::factory()->create([
            'company_id' => 4,
            'start_date' => now(),
            'end_date'   => null,
            'active'     => true,
        ]);

        $instance->product->categories()->sync([
            $instance->shopCategory->getKey() => [
                'sort'       => 1,
                'created_by' => $instance->member->id,
            ],
        ]);

        ProductDetail::factory()->create([
            'product_id' => $instance->product->id,
            'created_by' => $instance->member->id,
            'updated_by' => $instance->member->id,
        ]);

        $audioCourse = Course::audioBooks()->valid()->with('product')->first();

        if ($audioCourse === null) {
            $audioCourse = Course::factory()->audiobook()->create([
                'category_id'  => $instance->courseCategory->getKey(),
                'teacher_id'   => $instance->teacher->getKey(),
                'company_id'   => $instance->member->company_id,
                'created_by'   => $instance->member->id,
                'start_date'   => now()->subDays(1)->toDateString(),
                'publish_date' => now()->subDays(2)->toDateString(),
                'status'       => CourseStatusEnum::PUBLISHED,
                'type'         => CourseTypeEnum::AUDIO_BOOK,
            ]);

            $audioCourse->load('product');

            if ($audioProduct = $audioCourse->product) {
                $audioProduct->update([
                    'company_id' => $instance->member->company_id,
                    'type'       => ProductTypeEnum::AUDIO_BOOK,
                    'title'      => $audioCourse->name.'|'.$audioCourse->title,
                    'list_price' => $audioProduct->list_price ?? 0,
                    'active'     => true,
                ]);

                ProductUser::query()->create([
                    'product_id'   => $audioProduct->id,
                    'product_type' => ProductTypeEnum::AUDIO_BOOK->value,
                    'user_id'      => $instance->member->id,
                    'order_number' => 'TEST-AUDIO',
                    'created_by'   => $instance->member->id,
                    'created_at'   => now(),
                ]);
            }

            $audioChapter = CourseChapter::query()->create([
                'course_id'  => $audioCourse->id,
                'title'      => 'Audio 章節',
                'type'       => CourseChapterTypeEnum::CHAPTER,
                'sort'       => 1,
                'created_by' => $instance->member->id,
            ]);

            CourseChapter::query()->create([
                'course_id'  => $audioCourse->id,
                'parent_id'  => $audioChapter->id,
                'title'      => 'Audio 單元',
                'type'       => CourseChapterTypeEnum::UNIT,
                'sort'       => 1,
                'duration'   => 600,
                'isFree'     => true,
                'url'        => 'https://vimeo.com/987654321',
                'created_by' => $instance->member->id,
            ]);
        } else {
            $audioCourse->loadMissing('product');
            if ($audioProduct = $audioCourse->product) {
                ProductUser::query()->firstOrCreate([
                    'product_id' => $audioProduct->id,
                    'user_id'    => $instance->member->id,
                ], [
                    'product_type' => $audioProduct->type?->value ?? ProductTypeEnum::AUDIO_BOOK->value,
                    'order_number' => 'SEEDED-AUDIO',
                    'created_by'   => $instance->member->id,
                    'created_at'   => now(),
                ]);
            }
        }

        $instance->audioCourse = $audioCourse;

        $orderNumber = 'TST0000001';
        $order = Order::query()->create([
            'number'                 => $orderNumber,
            'user_id'                => $instance->member->id,
            'total_discount_amt'     => 0,
            'total_sales_price'      => $instance->product->list_price,
            'payment_type'           => PaymentTypeEnum::CC->value,
            'payment_status'         => PaymentStatusEnum::COMPLETE->value,
            'payment_status_message' => '測試付款完成',
            'payment_time'           => now(),
            'invoice_type'           => InvoiceTypeEnum::TRIPLICATE->value,
            'invoice_code'           => ['title' => '測試公司'],
            'status'                 => OrderStatusEnum::COMPLETE->value,
            'created_by'             => $instance->member->id,
            'updated_by'             => $instance->member->id,
        ]);

        OrderDetail::query()->create([
            'order_id'     => $order->id,
            'order_number' => $orderNumber,
            'product_id'   => $instance->product->id,
            'product_type' => $instance->product->type?->value ?? ProductTypeEnum::EPUB_FLOATING->value,
            'company_id'   => $instance->product->company_id,
            'title'        => $instance->product->title,
            'qty'          => 1,
            'list_price'   => $instance->product->list_price,
            'sales_price'  => $instance->product->list_price,
            'status'       => OrderStatusEnum::COMPLETE->value,
            'created_by'   => $instance->member->id,
            'updated_by'   => $instance->member->id,
        ]);

        $instance->orderNumber = $orderNumber;

        ProductUser::query()->create([
            'product_id'   => $instance->product->id,
            'product_type' => $instance->product->type?->value ?? ProductTypeEnum::EPUB_FLOATING->value,
            'user_id'      => $instance->member->id,
            'order_number' => 'TEST-ORDER-PRODUCT',
            'settings'     => null,
            'created_by'   => $instance->member->id,
            'created_at'   => now(),
        ]);

        $instance->post = Post::factory()->create([
            'posts_category_id' => $instance->postsCategory->getKey(),
            'created_by'        => $instance->member->id,
            'company_id'        => $instance->member->company_id,
            'active'            => PostStatusEnum::PUBLISHED,
            'type'              => PostTypeEnum::NORMAL,
            'start_date'        => '2000-01-01',
            'end_date'          => '2099-12-31',
        ]);

        FilamentComment::query()->create([
            'user_id'      => $instance->member->id,
            'subject_type' => $instance->post->getMorphClass(),
            'subject_id'   => $instance->post->getKey(),
            'comment'      => '測試留言',
        ]);

        $instance->course = Course::factory()->create([
            'category_id'  => $instance->courseCategory->getKey(),
            'teacher_id'   => $instance->teacher->getKey(),
            'created_by'   => $instance->member->id,
            'company_id'   => 4,
            'start_date'   => now()->subDay(),
            'publish_date' => now()->subDays(2),
        ]);

        $instance->course->load('product');

        $chapter = CourseChapter::query()->create([
            'course_id'  => $instance->course->id,
            'title'      => '測試章節',
            'type'       => CourseChapterTypeEnum::CHAPTER,
            'sort'       => 1,
            'created_by' => $instance->member->id,
        ]);

        CourseChapter::query()->create([
            'course_id'  => $instance->course->id,
            'parent_id'  => $chapter->id,
            'title'      => '測試單元',
            'type'       => CourseChapterTypeEnum::UNIT,
            'sort'       => 1,
            'duration'   => 600,
            'isFree'     => true,
            'url'        => 'https://vimeo.com/123456789',
            'created_by' => $instance->member->id,
        ]);

        $instance->section = Serial::factory()->create([
            'type'         => SerialTypeEnum::SECTION,
            'status'       => SerialStatusEnum::PUBLISHED,
            'category_id'  => $instance->sectionCategory->getKey(),
            'publish_date' => now()->subDays(3)->toDateString(),
            'start_date'   => now()->subDays(5)->toDateString(),
            'end_date'     => now()->addMonths(2)->toDateString(),
            'created_by'   => $instance->member->id,
            'updated_by'   => $instance->member->id,
        ]);

        $sectionChapter = SerialChapter::factory()->chapter()->create([
            'serial_id'  => $instance->section->getKey(),
            'sort'       => 1,
            'created_by' => $instance->member->id,
            'updated_by' => $instance->member->id,
        ]);

        $sectionUnitPost = Post::factory()->create([
            'posts_category_id' => $instance->postsCategory->getKey(),
            'created_by'        => $instance->member->id,
            'company_id'        => $instance->member->company_id,
            'active'            => PostStatusEnum::PUBLISHED,
            'type'              => PostTypeEnum::NORMAL,
            'start_date'        => '2000-01-01',
            'end_date'          => '2099-12-31',
        ]);

        $instance->sectionUnit = SerialChapter::factory()->unit()->create([
            'serial_id'  => $instance->section->getKey(),
            'parent_id'  => $sectionChapter->getKey(),
            'post_id'    => $sectionUnitPost->getKey(),
            'sort'       => 1,
            'created_by' => $instance->member->id,
            'updated_by' => $instance->member->id,
        ]);

        $instance->serial = Serial::factory()->create([
            'type'         => SerialTypeEnum::SERIAL,
            'status'       => SerialStatusEnum::PUBLISHED,
            'category_id'  => $instance->serialCategory->getKey(),
            'publish_date' => now()->subDays(3)->toDateString(),
            'start_date'   => now()->subDays(5)->toDateString(),
            'end_date'     => now()->addMonths(2)->toDateString(),
            'created_by'   => $instance->member->id,
            'updated_by'   => $instance->member->id,
        ]);

        $serialChapter = SerialChapter::factory()->chapter()->create([
            'serial_id'  => $instance->serial->getKey(),
            'sort'       => 1,
            'created_by' => $instance->member->id,
            'updated_by' => $instance->member->id,
        ]);

        $serialUnitPost = Post::factory()->create([
            'posts_category_id' => $instance->postsCategory->getKey(),
            'created_by'        => $instance->member->id,
            'company_id'        => $instance->member->company_id,
            'active'            => PostStatusEnum::PUBLISHED,
            'type'              => PostTypeEnum::NORMAL,
            'start_date'        => '2000-01-01',
            'end_date'          => '2099-12-31',
        ]);

        $instance->serialUnit = SerialChapter::factory()->unit()->create([
            'serial_id'  => $instance->serial->getKey(),
            'parent_id'  => $serialChapter->getKey(),
            'post_id'    => $serialUnitPost->getKey(),
            'sort'       => 1,
            'created_by' => $instance->member->id,
            'updated_by' => $instance->member->id,
        ]);

        if ($instance->course->product) {
            ProductUser::query()->create([
                'product_id'   => $instance->course->product->id,
                'product_type' => $instance->course->product->type?->value ?? ProductTypeEnum::COURSE->value,
                'user_id'      => $instance->member->id,
                'order_number' => 'TEST-ORDER-'.now()->timestamp,
                'created_by'   => $instance->member->id,
                'created_at'   => now(),
            ]);
        }

        $instance->campaign = Campaign::query()->create([
            'campaign_title'   => '測試活動',
            'primary_title'    => '主區塊',
            'secondary_title'  => '副區塊',
            'additional_title' => '額外區塊',
            'primary_intro'    => '介紹',
            'secondary_intro'  => '介紹',
            'additional_intro' => '介紹',
            'url_slug'         => 'demo-slug',
            'start_date'       => now()->subDay(),
            'end_date'         => now()->addDay(),
            'active'           => true,
            'type'             => CampaignTypeEnum::DEFAULT->value,
            'created_by'       => (string) $instance->member->id,
            'updated_by'       => (string) $instance->member->id,
        ]);

        $reportPath = 'reports/demo-report.csv';
        $reportDisk = config('project.report_disk', 'public');
        Storage::fake($reportDisk);
        Storage::disk($reportDisk)->put($reportPath, 'report-content');

        $instance->report = Report::query()->create([
            'user_id'     => $instance->member->id,
            'type'        => 'demo',
            'params'      => [],
            'status'      => ReportStatusEnum::FINISHED,
            'progress'    => 100,
            'file_path'   => $reportPath,
            'count'       => 1,
            'started_at'  => now()->subMinute(),
            'finished_at' => now(),
        ]);

        Vimeo::shouldReceive('request')->andReturn([
            'status' => 200,
            'body'   => ['data' => []],
        ]);

        return $instance;
    }

    /**
     * @param  array<int, string>  $parameters
     * @return array<string, string|int>
     */
    public function resolveRouteParameters(string $routeName, array $parameters): array
    {
        return collect($parameters)
            ->mapWithKeys(function (string $parameter) use ($routeName) {
                return [$parameter => $this->resolveParameter($routeName, $parameter)];
            })
            ->all();
    }

    public function seedCartItems(bool $authenticated): void
    {
        $cartService = new CartService();

        $cartService->saveToUserCart([
            'id'       => (string) $this->product->id,
            'quantity' => 1,
            'model'    => 'Product',
        ], $this->product);

        $cartContent = (new CartService())->cartContent;

        if ($authenticated) {
            (new CartService(isCheckout: true))->updateFromCart($cartContent);
        }
    }

    private function resolveParameter(string $routeName, string $parameter): string|int
    {
        return match (true) {
            in_array($parameter, ['product', 'productId'], true)                                                  => $this->product->id,
            $routeName === 'platform.bookmark.show' && $parameter === 'model'                                     => 'post',
            $routeName === 'platform.bookmark.show' && $parameter === 'id'                                        => $this->post->getKey(),
            $routeName === 'platform.comment.index' && $parameter === 'model'                                     => 'post',
            $routeName === 'platform.comment.index' && $parameter === 'id'                                        => $this->post->getKey(),
            Str::startsWith($routeName, 'platform.like.') && $parameter === 'model'                               => 'post',
            Str::startsWith($routeName, 'platform.like.') && $parameter === 'id'                                  => $this->post->getKey(),
            $routeName === 'platform.demo.components' && $parameter === 'model'                                   => 'user',
            $routeName === 'platform.demo.components' && $parameter === 'id'                                      => $this->member->getKey(),
            $routeName === 'platform.posts.show' && $parameter === 'post'                                         => $this->post->getKey(),
            in_array($routeName, ['platform.product.show', 'platform.products.show', 'platform.book.show'], true) => $this->product->id,
            $routeName === 'platform.shop.category'                                                               => $this->shopCategory->getKey(),
            Str::contains($routeName, 'posts.category')                                                           => $this->postsCategory->getKey(),
            Str::contains($routeName, 'courses.category')                                                         => $this->courseCategory->getKey(),
            $routeName === 'platform.serials.searchCategory'                                                      => $this->serialCategory->name,
            Str::contains($routeName, 'news.category')                                                            => $this->newsCategory->getKey(),
            $routeName === 'platform.news.show.id' && $parameter === 'news'                                       => $this->news->getKey(),
            $routeName === 'platform.news.show.slug' && $parameter === 'slug'                                     => $this->news->slug ?? 'platform-news-slug',
            Str::contains($routeName, '.search')                                                                  => '測試',
            $routeName === 'campaign.show.slug'                                                                   => $this->campaign->url_slug,
            $routeName === 'campaign.show.id'                                                                     => $this->campaign->getKey(),
            $routeName === 'platform.ratings' && $parameter === 'type'                                            => 'course',
            $routeName === 'platform.ratings' && $parameter === 'id'                                              => $this->course->getKey(),
            $routeName === 'platform.audios.show'                                                                 => $this->course->product?->getKey() ?? $this->product->getKey(),
            $routeName === 'platform.courses.auditorium'                                                          => $this->audioCourse->ulid,
            Str::contains($routeName, 'courses.class')                                                            => $this->course->ulid,
            Str::contains($routeName, 'courses.show')                                                             => $this->course->ulid,
            $routeName === 'platform.celebrities.show' && $parameter === 'celebrity'                              => $this->celebrity->getKey(),
            $routeName === 'platform.sections.show' && $parameter === 'section'                                   => $this->section->ulid,
            $routeName === 'platform.sections.showUnit' && $parameter === 'sectionUlid'                           => $this->section->ulid,
            $routeName === 'platform.sections.showUnit' && $parameter === 'unitId'                                => $this->sectionUnit->getKey(),
            $routeName === 'platform.serials.show' && $parameter === 'serial'                                     => $this->serial->ulid,
            $routeName === 'platform.serials.showUnit' && $parameter === 'serialUlid'                             => $this->serial->ulid,
            $routeName === 'platform.serials.showUnit' && $parameter === 'unitId'                                 => $this->serialUnit->getKey(),
            $routeName === 'platform.teachers.show'                                                               => $this->teacher->getKey(),
            $routeName === 'platform.ebook.fetch-key'                                                             => $this->prepareEbookKeyToken(),
            $parameter === 'report'                                                                               => $this->report->getKey(),
            default                                                                                               => $this->fallbackParameter($parameter),
        };
    }

    private function fallbackParameter(string $parameter): string
    {
        return match ($parameter) {
            'id', 'campaignId', 'categoryId', 'teacher', 'celebrity', 'section', 'serial', 'unitId' => '999',
            'model' => 'post',
            'slug'  => 'demo-slug',
            'ulid', 'serialUlid', 'sectionUlid' => Str::ulid()->toString(),
            default => '999',
        };
    }

    private function prepareEbookKeyToken(): string
    {
        $token = bin2hex(random_bytes(16));
        Cache::put("{$this->member->id}-onekey:{$token}", random_bytes(32), now()->addMinute());

        return $token;
    }
}

/**
 * Centralises expected status codes for the various scenarios.
 */
