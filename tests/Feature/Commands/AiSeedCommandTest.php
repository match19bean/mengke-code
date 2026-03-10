<?php

use App\Enums\PostTypeEnum;
use App\Enums\SerialChapterTypeEnum;
use App\Models\Author;
use App\Models\Company;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Post;
use App\Models\PostsCategory;
use App\Models\Serial;
use App\Models\SerialCategory;
use App\Models\SerialChapter;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

function aiSeedFixtureImageBase64(): string
{
    static $cached = null;

    if ($cached !== null) {
        return $cached;
    }

    $cached = base64_encode((string) file_get_contents(base_path('tests/fixtures/test-image.png')));

    return $cached;
}

beforeEach(function () {
    Queue::fake();

    config([
        'ai-content.proxy.url'     => 'http://test-api.local/v1',
        'ai-content.proxy.api_key' => 'test-key',
        'ai-content.models.text'   => 'test-text-model',
        'ai-content.models.image'  => 'test-image-model',
    ]);

    $this->user = User::factory()->create();

    $this->company = Company::factory()->create([
        'name' => '解鎖',
        'slug' => 'unlocking',
    ]);

    $this->category = NewsCategory::create([
        'name'       => '最新消息',
        'company_id' => $this->company->id,
        'active'     => true,
        'created_by' => $this->user->id,
    ]);

    $this->postsCategory = PostsCategory::factory()->create([
        'parent'     => 0,
        'active'     => true,
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $this->serialCategory = SerialCategory::factory()->serial()->create([
        'active'     => true,
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $this->author = Author::factory()->create([
        'active'     => true,
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);
});

it('requires a model argument', function () {
    $this->expectException(\Symfony\Component\Console\Exception\RuntimeException::class);
    $this->artisan('ai:seed');
});

it('rejects unsupported model types', function () {
    $this->artisan('ai:seed', ['model' => 'invalid'])
        ->expectsOutput('不支援的 Model 類型: invalid')
        ->assertFailed();
});

it('generates news with mocked AI responses', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*' => Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title'      => '測試新聞標題',
                            'slug'       => 'test-news-slug',
                            'paragraphs' => [
                                '第一段測試內容，這是一段測試文字。',
                                '第二段測試內容，這是另一段測試文字。',
                                '第三段測試內容，這是最後一段測試文字。',
                            ],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'data' => [[
                    'b64_json' => aiSeedFixtureImageBase64(),
                ]],
            ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'      => 'news',
        '--count'    => 1,
        '--company'  => 'unlocking',
        '--category' => '最新消息',
    ])
        ->expectsOutputToContain('開始使用 AI 生成')
        ->expectsOutputToContain('成功建立 News')
        ->assertSuccessful();

    $news = News::query()->where('title', '測試新聞標題')->first();

    expect($news)->not->toBeNull();
    expect($news->getMedia('news'))->toHaveCount(1);
    expect($news->getMedia('tiptap-media'))->toHaveCount(1);
});

it('uses the default image when the option is enabled', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title'      => '使用預設圖片的新聞',
                        'slug'       => 'news-with-default-image',
                        'paragraphs' => [
                            '第一段測試內容。',
                            '第二段測試內容。',
                            '第三段測試內容。',
                        ],
                    ]),
                ],
            ]],
        ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'news',
        '--count'         => 1,
        '--company'       => 'unlocking',
        '--category'      => '最新消息',
        '--default-image' => true,
    ])
        ->expectsOutputToContain('使用預設圖片')
        ->assertSuccessful();

    $news = News::query()->where('title', '使用預設圖片的新聞')->first();

    expect($news)->not->toBeNull();
    expect($news->getMedia('news'))->toHaveCount(1);
    expect($news->getMedia('tiptap-media'))->toHaveCount(1);
});

it('falls back to default image after retryable image failures', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title'      => '可重試錯誤的新聞',
                        'slug'       => 'retryable-error-news',
                        'paragraphs' => [
                            '第一段測試內容。',
                            '第二段測試內容。',
                            '第三段測試內容。',
                        ],
                    ]),
                ],
            ]],
        ], 200),
        '*/images/generations' => Http::sequence()
            ->push(['error' => ['message' => 'Upstream error']], 502)
            ->push(['error' => ['message' => 'Upstream error']], 502)
            ->push(['error' => ['message' => 'Upstream error']], 502),
    ]);

    config([
        'ai-content.fallback.enabled'     => true,
        'ai-content.fallback.retry_count' => 2,
        'ai-content.fallback.retry_delay' => 0,
    ]);

    $this->artisan('ai:seed', [
        'model'      => 'news',
        '--count'    => 1,
        '--company'  => 'unlocking',
        '--category' => '最新消息',
    ])
        ->expectsOutputToContain('使用預設圖片')
        ->assertSuccessful();

    $news = News::query()->where('title', '可重試錯誤的新聞')->first();

    expect($news)->not->toBeNull();
    expect($news->getMedia('news'))->toHaveCount(1);
    expect($news->getMedia('tiptap-media'))->toHaveCount(1);
});

it('falls back immediately on non-retryable image errors', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title'      => '不可重試錯誤的新聞',
                        'slug'       => 'non-retryable-error-news',
                        'paragraphs' => [
                            '第一段測試內容。',
                            '第二段測試內容。',
                            '第三段測試內容。',
                        ],
                    ]),
                ],
            ]],
        ], 200),
        '*/images/generations' => Http::response([
            'error' => ['message' => 'Content policy violation'],
        ], 422),
    ]);

    config([
        'ai-content.fallback.enabled'     => true,
        'ai-content.fallback.retry_count' => 2,
        'ai-content.fallback.retry_delay' => 0,
    ]);

    $this->artisan('ai:seed', [
        'model'      => 'news',
        '--count'    => 1,
        '--company'  => 'unlocking',
        '--category' => '最新消息',
    ])
        ->expectsOutputToContain('不可重試')
        ->expectsOutputToContain('使用預設圖片')
        ->assertSuccessful();

    Http::assertSentCount(2);

    $news = News::query()->where('title', '不可重試錯誤的新聞')->first();

    expect($news)->not->toBeNull();
    expect($news->getMedia('news'))->toHaveCount(1);
    expect($news->getMedia('tiptap-media'))->toHaveCount(1);
});

it('falls back when image response format is invalid', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'title'      => '圖片格式錯誤的新聞',
                        'slug'       => 'invalid-image-response-news',
                        'paragraphs' => [
                            '第一段測試內容。',
                            '第二段測試內容。',
                            '第三段測試內容。',
                        ],
                    ]),
                ],
            ]],
        ], 200),
        '*/images/generations' => Http::response([
            'data' => [[]],
        ], 200),
    ]);

    config([
        'ai-content.fallback.enabled'     => true,
        'ai-content.fallback.retry_count' => 2,
        'ai-content.fallback.retry_delay' => 0,
    ]);

    $this->artisan('ai:seed', [
        'model'      => 'news',
        '--count'    => 1,
        '--company'  => 'unlocking',
        '--category' => '最新消息',
    ])
        ->expectsOutputToContain('不可重試')
        ->expectsOutputToContain('使用預設圖片')
        ->assertSuccessful();

    Http::assertSentCount(2);

    $news = News::query()->where('title', '圖片格式錯誤的新聞')->first();

    expect($news)->not->toBeNull();
    expect($news->getMedia('news'))->toHaveCount(1);
    expect($news->getMedia('tiptap-media'))->toHaveCount(1);
});

it('handles AI API failures gracefully', function () {
    Http::fake([
        '*/chat/completions' => Http::response(['error' => 'API Error'], 500),
    ]);

    $this->artisan('ai:seed', [
        'model'      => 'news',
        '--count'    => 1,
        '--company'  => 'unlocking',
        '--category' => '最新消息',
    ])
        ->expectsOutputToContain('生成失敗')
        ->assertFailed();
});

it('fails when company or category is not found', function () {
    Http::fake();

    $cases = [
        [
            'options' => [
                'model'     => 'news',
                '--count'   => 1,
                '--company' => 'nonexistent-company',
            ],
            'expected' => '找不到公司',
        ],
        [
            'options' => [
                'model'      => 'news',
                '--count'    => 1,
                '--company'  => 'unlocking',
                '--category' => 'nonexistent-category',
            ],
            'expected' => '找不到類別',
        ],
    ];

    foreach ($cases as $case) {
        $this->artisan('ai:seed', $case['options'])
            ->expectsOutputToContain($case['expected'])
            ->assertFailed();
    }
});

it('generates serial with chapters units posts and youtube', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'name'       => '測試連載',
                            'title'      => '測試副標題',
                            'paragraphs' => [
                                '連載第一段內容。',
                                '連載第二段內容。',
                                '連載第三段內容。',
                            ],
                            'tags' => ['#測試', '#連載'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'chapters' => ['第一卷：起點', '第二卷：回聲'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'units' => [
                                [
                                    'title'      => '第一章：開端',
                                    'paragraphs' => ['章節一段落', '章節一段落二', '章節一段落三'],
                                ],
                                [
                                    'title'      => '第二章：轉折',
                                    'paragraphs' => ['章節二段落', '章節二段落二', '章節二段落三'],
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'units' => [
                                [
                                    'title'      => '第三章：回響',
                                    'paragraphs' => ['章節三段落', '章節三段落二', '章節三段落三'],
                                ],
                                [
                                    'title'      => '第四章：尾聲',
                                    'paragraphs' => ['章節四段落', '章節四段落二', '章節四段落三'],
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        '*/images/generations' => Http::response([
            'data' => [[
                'b64_json' => aiSeedFixtureImageBase64(),
            ]],
        ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'serial',
        '--count'         => 1,
        '--type'          => 'serial',
        '--category'      => $this->serialCategory->name,
        '--author'        => $this->author->name,
        '--chapters'      => 2,
        '--units'         => 2,
        '--youtube'       => 'https://www.youtube.com/watch?v=abc123',
        '--post-image'    => true,
        '--default-image' => true,
    ])
        ->assertSuccessful();

    $serial = Serial::query()->first();

    expect($serial)->not->toBeNull();
    expect($serial->getMedia('serial-cover'))->toHaveCount(1);
    expect(SerialChapter::query()->where('type', SerialChapterTypeEnum::CHAPTER)->count())->toBe(2);
    expect(SerialChapter::query()->where('type', SerialChapterTypeEnum::UNIT)->count())->toBe(4);
    expect(Post::query()->count())->toBe(4);

    $post = Post::query()->first();

    expect($post)->not->toBeNull();
    expect($post->type)->toBe(PostTypeEnum::SERIAL);

    $contentNodes = collect($post->content['content'] ?? []);
    $youtubeNode = $contentNodes->firstWhere('type', 'youtube');
    $imageNode = $contentNodes->firstWhere('type', 'image');

    expect($youtubeNode)->not->toBeNull();
    expect(data_get($youtubeNode, 'attrs.src'))->toBe('https://www.youtube.com/embed/abc123');
    expect($imageNode)->not->toBeNull();
    expect($post->getMedia('tiptap-media'))->toHaveCount(1);

    expect(SerialChapter::query()->where('type', SerialChapterTypeEnum::UNIT)->whereNull('post_id')->count())->toBe(0);
    expect(SerialChapter::query()->where('type', SerialChapterTypeEnum::UNIT)->where('price', '!=', 0)->count())->toBe(0);
});

it('falls back when serial AI JSON is invalid', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => 'not-json',
                ],
            ]],
        ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'serial',
        '--count'         => 1,
        '--type'          => 'section',
        '--chapters'      => 1,
        '--units'         => 1,
        '--default-image' => true,
    ])
        ->assertSuccessful();

    expect(Serial::query()->count())->toBe(1);
    expect(SerialChapter::query()->where('type', SerialChapterTypeEnum::CHAPTER)->count())->toBe(1);
    expect(SerialChapter::query()->where('type', SerialChapterTypeEnum::UNIT)->count())->toBe(1);
    expect(Post::query()->count())->toBe(1);
});

it('retries news text generation twice before success', function () {
    Http::preventStrayRequests();

    config([
        'ai-content.fallback.retry_delay' => 0,
    ]);

    Http::fake([
        '*/chat/completions' => Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => 'not-json',
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => 'not-json',
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title'      => '重試成功新聞',
                            'slug'       => 'retry-success-news',
                            'paragraphs' => [
                                '第一段內容。',
                                '第二段內容。',
                                '第三段內容。',
                            ],
                        ]),
                    ],
                ]],
            ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'news',
        '--count'         => 1,
        '--company'       => 'unlocking',
        '--category'      => '最新消息',
        '--default-image' => true,
    ])
        ->assertSuccessful();

    Http::assertSentCount(3);
    expect(News::query()->where('title', '重試成功新聞')->exists())->toBeTrue();
});

it('retries post image generation twice before success', function () {
    Http::preventStrayRequests();

    config([
        'ai-content.fallback.retry_delay' => 0,
    ]);

    Http::fake([
        '*/chat/completions' => Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'name'       => '圖文連載',
                            'title'      => '圖文副標題',
                            'paragraphs' => [
                                '段落一',
                                '段落二',
                                '段落三',
                            ],
                            'tags' => ['#測試'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'chapters' => ['第一卷：起點'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'units' => [
                                [
                                    'title'      => '第一章：圖文',
                                    'paragraphs' => ['段落一', '段落二', '段落三'],
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        '*/images/generations' => Http::sequence()
            ->push(['error' => 'fail'], 500)
            ->push(['error' => 'fail'], 500)
            ->push([
                'data' => [[
                    'b64_json' => aiSeedFixtureImageBase64(),
                ]],
            ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'serial',
        '--count'         => 1,
        '--type'          => 'serial',
        '--category'      => $this->serialCategory->name,
        '--author'        => $this->author->name,
        '--chapters'      => 1,
        '--units'         => 1,
        '--post-image'    => true,
        '--default-image' => true,
    ])
        ->assertSuccessful();

    $post = Post::query()->first();

    expect($post)->not->toBeNull();
    expect($post->getMedia('tiptap-media'))->toHaveCount(1);
    expect(collect($post->content['content'] ?? [])->firstWhere('type', 'image'))
        ->not->toBeNull();
});

it('adds AI image to serial post content', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'name'       => '測試連載',
                            'title'      => '測試副標題',
                            'paragraphs' => ['第一段', '第二段'],
                            'tags'       => ['#測試'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'chapters' => ['第一卷：起點'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'units' => [
                                [
                                    'title'      => '第一章：開端',
                                    'paragraphs' => ['段落一', '段落二'],
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        '*/images/generations' => Http::response([
            'data' => [[
                'b64_json' => aiSeedFixtureImageBase64(),
            ]],
        ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'serial',
        '--count'         => 1,
        '--type'          => 'serial',
        '--category'      => $this->serialCategory->name,
        '--author'        => $this->author->name,
        '--chapters'      => 1,
        '--units'         => 1,
        '--post-image'    => true,
        '--default-image' => true,
    ])
        ->assertSuccessful();

    $post = Post::query()->first();

    expect($post)->not->toBeNull();
    expect($post->getMedia('tiptap-media'))->toHaveCount(1);

    $mediaUuid = $post->getMedia('tiptap-media')->first()?->uuid;
    $imageNode = collect($post->content['content'] ?? [])->firstWhere('type', 'image');

    expect($mediaUuid)->not->toBeNull();
    expect($imageNode)->not->toBeNull();
    expect(data_get($imageNode, 'attrs.id'))->toBe($mediaUuid);
});

it('retries news AI generation twice before success', function () {
    Http::preventStrayRequests();

    Http::fake([
        '*/chat/completions' => Http::sequence()
            ->push(['error' => 'fail'], 500)
            ->push(['error' => 'fail'], 500)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title'      => '重試成功新聞',
                            'slug'       => 'retry-news',
                            'paragraphs' => ['第一段', '第二段', '第三段'],
                        ]),
                    ],
                ]],
            ], 200),
    ]);

    $this->artisan('ai:seed', [
        'model'           => 'news',
        '--count'         => 1,
        '--company'       => 'unlocking',
        '--category'      => '最新消息',
        '--default-image' => true,
    ])
        ->assertSuccessful();

    Http::assertSentCount(3);
    expect(News::query()->where('title', '重試成功新聞')->exists())->toBeTrue();
});
