<?php

use App\Enums\CompanyTypeEnum;
use App\Enums\ProductTypeEnum;
use CptwAndYunwu\EpubReader\Jobs\UpdateEbookFileAndCacheJob;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use CptwAndYunwu\EpubReader\Models\ReadingProgress;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

it('returns token for app login', function () {
    $user = User::factory()->create(['active' => true]);

    $response = $this->postJson('/api/v1/app/login', [
        'email'    => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonStructure([
            'data' => [
                'token',
                'user' => ['id', 'name', 'email'],
            ],
        ]);
});

it('returns bookshelf list for app', function () {
    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);
    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $product = Product::factory()->create([
        'company_id' => $company->id,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00001',
        'created_by'   => $user->id,
        'settings'     => json_encode([
            'readPercentage' => 0.4,
            'currentPage'    => 12,
            'totalPages'     => 80,
            'chapterLabel'   => '第一章',
        ]),
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/app/bookshelf');

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.ebooks.0.id', $product->id)
        ->assertJsonPath('data.ebooks.0.readPercentage', 0.4)
        ->assertJsonPath('data.ebooks.0.currentPage', 12)
        ->assertJsonPath('data.ebooks.0.totalPages', 80)
        ->assertJsonPath('data.ebooks.0.chapterLabel', '第一章')
        ->assertJsonPath('data.ebooks.0.isCompleted', false)
        ->assertJsonPath('data.summary.totalBooks', 1)
        ->assertJsonPath('data.summary.inProgressCount', 1)
        ->assertJsonPath('data.summary.completedCount', 0)
        ->assertJsonPath('data.summary.lastOpenedBookId', $product->id);
});

it('normalizes legacy percentage format for app bookshelf progress', function () {
    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);
    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $product = Product::factory()->create([
        'company_id' => $company->id,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00001-LEGACY',
        'created_by'   => $user->id,
        'settings'     => json_encode([
            'readPercentage' => 40,
        ]),
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/app/bookshelf');

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.ebooks.0.id', $product->id)
        ->assertJsonPath('data.ebooks.0.readPercentage', 0.4);
});

it('prioritizes reading progress table for app bookshelf progress', function () {
    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);
    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $product = Product::factory()->create([
        'company_id' => $company->id,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00001-RP',
        'created_by'   => $user->id,
        'settings'     => json_encode([
            'readPercentage' => 0,
        ]),
    ]);

    ReadingProgress::query()->create([
        'ebookable_type' => Product::class,
        'ebookable_id'   => (string) $product->id,
        'user_id'        => $user->id,
        'settings'       => [
            'readPercentage' => 0.11,
            'currentPage'    => 9,
            'totalPages'     => 64,
            'chapterLabel'   => '最近閱讀章節',
        ],
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/app/bookshelf');

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.ebooks.0.id', $product->id)
        ->assertJsonPath('data.ebooks.0.readPercentage', 0.11)
        ->assertJsonPath('data.ebooks.0.currentPage', 9)
        ->assertJsonPath('data.ebooks.0.totalPages', 64)
        ->assertJsonPath('data.ebooks.0.chapterLabel', '最近閱讀章節')
        ->assertJsonPath('data.ebooks.0.isCompleted', false);
});

it('marks completed books and exposes last opened timestamp metadata for app bookshelf', function () {
    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);
    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $product = Product::factory()->create([
        'company_id' => $company->id,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00001-DONE',
        'created_by'   => $user->id,
        'settings'     => json_encode([
            'readPercentage' => 1,
            'currentPage'    => 20,
            'totalPages'     => 20,
        ]),
    ]);

    $progress = ReadingProgress::query()->create([
        'ebookable_type' => Product::class,
        'ebookable_id'   => (string) $product->id,
        'user_id'        => $user->id,
        'settings'       => [
            'readPercentage' => 1,
            'currentPage'    => 20,
            'totalPages'     => 20,
        ],
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/app/bookshelf');

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.ebooks.0.isCompleted', true)
        ->assertJsonPath('data.summary.inProgressCount', 0)
        ->assertJsonPath('data.summary.completedCount', 1)
        ->assertJsonPath('data.summary.lastOpenedBookId', $product->id);

    expect($response->json('data.ebooks.0.lastOpenedAt'))
        ->not->toBeNull()
        ->and($progress->updated_at)->not->toBeNull();
});

it('returns reader payload for app', function () {
    Storage::fake('s3-ebook-unlocking');
    $slug = 'demo-'.strtolower(bin2hex(random_bytes(4)));
    $eisbn = '978'.str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT);

    $company = Company::factory()->create([
        'slug' => $slug,
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => $eisbn,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    Cache::forget("epub:pkg:exists:{$product->id}");

    $path = "{$company->slug}/{$product->eisbn}/";
    Storage::disk('s3-ebook-unlocking')->deleteDirectory($path);
    $pkgContent = json_encode(['iv_b64' => '', 'tag_b64' => '', 'cipher_b64' => '']);
    Storage::disk('s3-ebook-unlocking')->put(
        $path . $product->eisbn . '.pkg.json',
        $pkgContent
    );

    $product->ebook()->create([
        'total_pages' => 10,
        'location'    => 'epubcfi(/6/2[chapter])',
    ]);

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
        'created_by'   => $user->id,
    ]);

    ReadingProgress::query()->create([
        'ebookable_type' => Product::class,
        'ebookable_id'   => (string) $product->id,
        'user_id'        => $user->id,
        'settings'       => ['readPercentage' => 0.2],
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/app/reader/{$product->id}");

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.reader.productId', (string) $product->id)
        ->assertJsonPath('data.reader.totalPages', 10)
        ->assertJsonPath('data.reader.location', 'epubcfi(/6/2[chapter])')
        ->assertJsonPath('data.reader.packageSizeBytes', strlen((string) $pkgContent))
        ->assertJsonPath('data.reader.forcePackage', false)
        ->assertJsonPath('data.reader.status', 'success')
        ->assertJsonStructure([
            'data' => [
                'reader' => [
                    'productId',
                    'title',
                    'epubUrl',
                    'packageSizeBytes',
                    'status',
                    'style',
                    'endpoints'        => ['webBase', 'apiBase', 'webPaths', 'apiPaths'],
                    'chunkRetryPolicy' => ['maxRetries', 'baseDelayMs', 'maxDelayMs', 'jitterRatio'],
                    'restoreProgress'  => ['timeoutMs', 'strategyOrder'],
                    'prefetch'         => ['relocatedWindow', 'pageNavigation'],
                    'settings',
                ],
            ],
        ]);
});

it('queues package build when app reader pkg is missing', function () {
    Storage::fake('s3-ebook-unlocking');
    Bus::fake();

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570537185',
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    Cache::forget("epub:pkg:exists:{$product->id}");

    // No .pkg.json written — triggers error status from ReaderPageDataService

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/app/reader/{$product->id}");

    $response
        ->assertNotFound()
        ->assertJsonPath('message', '電子書準備中')
        ->assertJsonPath('status', false);

    Bus::assertDispatched(UpdateEbookFileAndCacheJob::class, function (UpdateEbookFileAndCacheJob $job) use ($product): bool {
        return $job->ebookableId === (string) $product->id
            && $job->isDailyCheck === false;
    });
});

it('merges reading progress restore fields into app reader settings', function () {
    Storage::fake('s3-ebook-unlocking');

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570537185',
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    Cache::forget("epub:pkg:exists:{$product->id}");

    $path = "{$company->slug}/{$product->eisbn}/";
    Storage::disk('s3-ebook-unlocking')->put(
        $path . $product->eisbn . '.pkg.json',
        json_encode(['iv_b64' => '', 'tag_b64' => '', 'cipher_b64' => ''])
    );

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER-PROGRESS',
        'created_by'   => $user->id,
    ]);

    ReadingProgress::query()->create([
        'ebookable_type'       => Product::class,
        'ebookable_id'         => (string) $product->id,
        'user_id'              => $user->id,
        'current_location_cfi' => 'epubcfi(/6/4!/4/2/1:0)',
        'chapter_href'         => 'OEBPS/chapter2.xhtml',
        'scroll_percentage'    => 0.35,
        'overall_percentage'   => 0.42,
        'settings'             => [
            'fontSize'          => 20,
            'readPercentage'    => 0.42,
            'currentPercentage' => 0.42,
        ],
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/app/reader/{$product->id}");

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.reader.settings.fontSize', 20)
        ->assertJsonPath('data.reader.settings.currentLocationCfi', 'epubcfi(/6/4!/4/2/1:0)')
        ->assertJsonPath('data.reader.settings.chapterHref', 'OEBPS/chapter2.xhtml')
        ->assertJsonPath('data.reader.settings.scrollPercentage', 0.35)
        ->assertJsonPath('data.reader.settings.overallPercentage', 0.42);
});

it('returns ebook package for app', function () {
    Storage::fake('s3-ebook-unlocking');

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570537185',
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $payload = [
        'iv_b64'     => 'iv',
        'tag_b64'    => 'tag',
        'cipher_b64' => 'cipher',
    ];

    $path = "/{$company->slug}/{$product->eisbn}/";
    Storage::disk('s3-ebook-unlocking')->put(
        $path . $product->eisbn . '.pkg.json',
        json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    );

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00003',
        'created_by'   => $user->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/epub-reader/package/{$product->id}");

    $response
        ->assertSuccessful()
        ->assertJson($payload);
});

it('returns ebook manifest for app', function () {
    Storage::fake('s3-ebook-unlocking');

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570537185',
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $payload = [
        'version'      => 1,
        'content_type' => 'application/epub+zip',
        'metadata'     => ['title' => $product->title],
        'readingOrder' => [['id' => 'chap1', 'href' => 'OEBPS/chapter1.xhtml']],
        'spine'        => [['id' => 'chap1', 'href' => 'OEBPS/chapter1.xhtml']],
        'toc'          => [['label' => 'Chapter 1', 'href' => 'OEBPS/chapter1.xhtml']],
        'resources'    => [
            [
                'id'         => 'chap1',
                'href'       => 'OEBPS/chapter1.xhtml',
                'type'       => 'application/xhtml+xml',
                'properties' => null,
            ],
        ],
        'files' => [
            [
                'id'         => 'chap1',
                'path'       => 'OEBPS/chapter1.xhtml',
                'media_type' => 'application/xhtml+xml',
                'size'       => 100,
                'properties' => null,
                'role'       => 'chapter',
                'priority'   => 2,
                'chunk_id'   => sha1('OEBPS/chapter1.xhtml'),
                'sha256'     => hash('sha256', 'dummy'),
            ],
        ],
        'start_pack' => ['OEBPS/chapter1.xhtml'],
    ];

    $path = "/{$company->slug}/{$product->eisbn}/";
    Storage::disk('s3-ebook-unlocking')->put(
        $path . $product->eisbn . '.manifest.json',
        json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    );

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00004',
        'created_by'   => $user->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/epub-reader/manifest/{$product->id}");

    $response
        ->assertSuccessful()
        ->assertJson($payload);
});

it('returns ebook chunk for app', function () {
    Storage::fake('s3-ebook-unlocking');

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570537185',
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $chunkId = sha1('OEBPS/chapter1.xhtml');
    $payload = [
        'version'      => 1,
        'content_type' => 'application/xhtml+xml',
        'iv_b64'       => 'iv',
        'tag_b64'      => 'tag',
        'cipher_b64'   => 'cipher',
    ];

    $path = "/{$company->slug}/{$product->eisbn}/chunks/";
    Storage::disk('s3-ebook-unlocking')->put($path . $chunkId . '.json', json_encode($payload));

    $user = User::factory()->create([
        'company_id' => $company->id,
    ]);
    $user->products()->attach($product->id, [
        'product_type' => $product->type->value,
        'order_number' => 'ORDER00004',
        'created_by'   => $user->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/epub-reader/chunk/{$product->id}/{$chunkId}");

    $response
        ->assertSuccessful()
        ->assertJson($payload);
});
