<?php

namespace Tests\Unit;

use App\Filament\Plugins\YoutubeRichContentPlugin;
use App\Services\Tiptap\TiptapPreviewService;
use App\Services\Tiptap\TiptapService;
use Filament\Forms\Components\RichEditor\FileAttachmentProviders\Contracts\FileAttachmentProvider;
use Filament\Forms\Components\RichEditor\RichContentAttribute;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use ReflectionMethod;

class TiptapServiceTest extends \Tests\TestCase
{
    public function test_renders_image_src_via_file_attachment_provider(): void
    {
        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type'  => 'image',
                            'attrs' => [
                                'id'  => 'f818fb21-12a8-4c66-8b95-8bd9d9788cdb',
                                'alt' => '123',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $service = new TiptapService();

        $html = $service->toHtml($content, [], new FakeFileAttachmentProvider());

        $this->assertStringContainsString('src="https://example.com/f818fb21-12a8-4c66-8b95-8bd9d9788cdb.jpg"', $html);
        $this->assertStringContainsString('alt="123"', $html);
    }

    public function test_render_rich_content_applies_attribute_settings(): void
    {
        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type'  => 'image',
                            'attrs' => [
                                'id'  => 'attachment-1',
                                'alt' => 'from-rich-attr',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $model = new FakeRichContentModel();
        $model->setAttribute('content', $content);

        $richContent = RichContentAttribute::make($model, 'content')
            ->fileAttachmentProvider(new FakeFileAttachmentProvider('https://cdn.test'));

        $service = new TiptapService();

        $html = $service->renderRichContent(
            $model->getAttribute('content'),
            $richContent,
        );

        $this->assertStringContainsString('src="https://cdn.test/attachment-1.jpg"', $html);
        $this->assertStringContainsString('alt="from-rich-attr"', $html);
    }

    public function test_render_model_rich_content_uses_model_attribute(): void
    {
        $model = new FakeRichContentModel();

        $model->setAttribute('content', [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type'  => 'image',
                            'attrs' => [
                                'id'  => 'model-attachment',
                                'alt' => 'from-model',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $service = new TiptapService();

        $html = $service->renderModelRichContent($model, 'content');

        $this->assertStringContainsString('src="https://cdn.test/model-attachment.jpg"', $html);
        $this->assertStringContainsString('alt="from-model"', $html);
    }

    public function test_extracts_first_video_url_from_attribute(): void
    {
        $document = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '前言',
                        ],
                    ],
                ],
                [
                    'type'  => 'youtube',
                    'attrs' => [
                        'src' => 'https://www.youtube.com/embed/abc123',
                    ],
                ],
                [
                    'type'  => 'youtube',
                    'attrs' => [
                        'src' => 'https://www.youtube.com/embed/def456',
                    ],
                ],
            ],
        ];

        $model = new FakeRichContentModel();
        $model->setAttribute('content', json_encode($document));

        $service = new TiptapService();

        $this->assertSame('https://www.youtube.com/embed/abc123', $service->extractFirstVideoUrlFromAttribute($model, 'content'));
    }

    public function test_returns_null_when_no_video_url_exists(): void
    {
        $document = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '只有文字沒有影片',
                        ],
                    ],
                ],
            ],
        ];

        $this->assertNull(TiptapService::extractFirstVideoUrl($document));
    }

    public function test_normalizes_iframe_sizing_when_processing_html(): void
    {
        $html = '<div class="lead"><iframe src="https://player.vimeo.com/video/1" width="1600" height="900" style="aspect-ratio:16/9"></iframe></div>';

        $method = new ReflectionMethod(TiptapService::class, 'normalizeIframeSizing');
        $method->setAccessible(true);

        /** @var string $normalized */
        $normalized = $method->invoke(null, $html);

        $this->assertStringNotContainsString('width="1600"', $normalized);
        $this->assertStringNotContainsString('height="900"', $normalized);
        $this->assertStringContainsString('aspect-ratio: 16/9', $normalized);
        $this->assertStringContainsString('width: 100%', $normalized);
        $this->assertStringContainsString('height: auto', $normalized);
    }

    public function test_converts_vimeo_iframe_into_youtube_node_without_oversized_dimensions(): void
    {
        $html = '<div data-vimeo-video="true" class="responsive"><iframe src="https://player.vimeo.com/video/1048426175?autoplay=0&amp;loop=0&amp;title=0&amp;byline=0&amp;portrait=0" width="1600" height="900" allowfullscreen="true" allow="autoplay; fullscreen; picture-in-picture" style="aspect-ratio:1600/900; width: 100%; height: auto;"></iframe></div>';

        $json = TiptapService::convertHtmlToJson($html, [YoutubeRichContentPlugin::make()]);

        $this->assertNotNull($json);
        $this->assertSame('youtube', $json['content'][0]['type'] ?? null);
        $this->assertArrayHasKey('src', $json['content'][0]['attrs'] ?? []);
        $this->assertArrayNotHasKey('width', $json['content'][0]['attrs'] ?? []);
        $this->assertArrayNotHasKey('height', $json['content'][0]['attrs'] ?? []);
    }

    public function test_renders_youtube_iframe_as_full_width_block_with_aspect_ratio(): void
    {
        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'  => 'youtube',
                    'attrs' => [
                        'src' => 'https://player.vimeo.com/video/1048428874',
                    ],
                ],
            ],
        ];

        $service = new TiptapService();

        $html = $service->toHtml($content, [YoutubeRichContentPlugin::make()]);

        $this->assertStringContainsString('style="display: block; width: 100%; height: auto; aspect-ratio: 16 / 9;"', $html);
    }

    public function test_preserves_utf8_text_while_styling_youtube_iframe(): void
    {
        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '繁體中文測試',
                        ],
                    ],
                ],
                [
                    'type'  => 'youtube',
                    'attrs' => [
                        'src' => 'https://player.vimeo.com/video/1048428874',
                    ],
                ],
            ],
        ];

        $service = new TiptapService();

        $html = $service->toHtml($content, [YoutubeRichContentPlugin::make()]);

        $this->assertStringContainsString('繁體中文測試', $html);
        $this->assertStringContainsString('style="display: block; width: 100%; height: auto; aspect-ratio: 16 / 9;"', $html);
    }

    public function test_converts_vimeo_nodes_in_json_content_to_youtube_nodes(): void
    {
        $document = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'  => 'vimeo',
                    'attrs' => [
                        'src'    => 'https://player.vimeo.com/video/999',
                        'width'  => 1600,
                        'height' => 900,
                    ],
                ],
            ],
        ];

        $convert = new ReflectionMethod(TiptapService::class, 'convertVimeoToYoutubeContent');
        $normalize = new ReflectionMethod(TiptapService::class, 'normalizeYoutubeContent');
        $convert->setAccessible(true);
        $normalize->setAccessible(true);

        /** @var array<string, mixed> $converted */
        $converted = $convert->invoke(null, $document);
        /** @var array<string, mixed> $normalized */
        $normalized = $normalize->invoke(null, $converted);

        $this->assertSame('youtube', $normalized['content'][0]['type'] ?? null);
        $this->assertArrayNotHasKey('width', $normalized['content'][0]['attrs'] ?? []);
        $this->assertArrayNotHasKey('height', $normalized['content'][0]['attrs'] ?? []);
    }

    public function test_keeps_external_image_src_even_when_id_is_present(): void
    {
        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type'  => 'image',
                            'attrs' => [
                                'id'  => 'some-uuid',
                                'src' => 'https://example.com/image.jpg',
                                'alt' => 'Alt 文字',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $service = new TiptapService();

        $html = $service->toHtml($content, []);

        $this->assertStringContainsString('src="https://example.com/image.jpg"', $html);
    }

    public function test_uses_character_limit_when_preview_content_is_plain_text(): void
    {
        config()->set('project.tiptap_preview.node_limit', 1);

        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'First',
                        ],
                    ],
                ],
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Second',
                        ],
                    ],
                ],
            ],
        ];

        $previewService = new TiptapPreviewService();

        $preview = $previewService->buildPreviewDocument($content, 8);

        $this->assertCount(2, $preview['document']['content'] ?? []);

        $text = collect($preview['document']['content'] ?? [])
            ->pluck('content')
            ->flatten(1)
            ->pluck('text')
            ->implode('');

        $this->assertSame('FirstSec', $text);
        $this->assertTrue($preview['wasTruncated']);
    }

    public function test_applies_node_limit_only_to_non_text_nodes(): void
    {
        config()->set('project.tiptap_preview.node_limit', 2);

        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'  => 'image',
                    'attrs' => [
                        'src' => 'https://example.com/image-1.jpg',
                    ],
                ],
                [
                    'type'  => 'image',
                    'attrs' => [
                        'src' => 'https://example.com/image-2.jpg',
                    ],
                ],
                [
                    'type'  => 'video',
                    'attrs' => [
                        'src' => 'https://example.com/video.mp4',
                    ],
                ],
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '文字不受 node 限制',
                        ],
                    ],
                ],
            ],
        ];

        $previewService = new TiptapPreviewService();

        $preview = $previewService->buildPreviewDocument($content, 200);
        $previewContent = $preview['document']['content'] ?? [];

        $this->assertCount(2, $previewContent);
        $this->assertSame('image', $previewContent[0]['type'] ?? null);
        $this->assertSame('image', $previewContent[1]['type'] ?? null);
        $this->assertTrue($preview['wasTruncated']);
    }

    public function test_stops_adding_text_when_non_text_node_limit_reached(): void
    {
        config()->set('project.tiptap_preview.node_limit', 1);

        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'  => 'image',
                    'attrs' => [
                        'src' => 'https://example.com/image-1.jpg',
                    ],
                ],
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '這段文字應該被截斷',
                        ],
                    ],
                ],
            ],
        ];

        $previewService = new TiptapPreviewService();

        $preview = $previewService->buildPreviewDocument($content, 1000);
        $previewContent = $preview['document']['content'] ?? [];

        $this->assertCount(1, $previewContent);
        $this->assertSame('image', $previewContent[0]['type'] ?? null);
        $this->assertTrue($preview['wasTruncated']);
    }

    public function test_includes_images_even_when_character_limit_reached(): void
    {
        config()->set('project.tiptap_preview.node_limit', 2);

        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '很長的文字內容應該會被截斷',
                        ],
                    ],
                ],
                [
                    'type'  => 'image',
                    'attrs' => [
                        'src' => 'https://example.com/image-after-text.jpg',
                    ],
                ],
            ],
        ];

        $previewService = new TiptapPreviewService();

        $preview = $previewService->buildPreviewDocument($content, 2);
        $previewContent = $preview['document']['content'] ?? [];

        $this->assertCount(1, $previewContent);
        $this->assertSame('paragraph', $previewContent[0]['type'] ?? null);
        $this->assertTrue($preview['wasTruncated']);
    }

    public function test_keeps_heading_nodes_in_preview(): void
    {
        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'  => 'heading',
                    'attrs' => [
                        'level' => 2,
                    ],
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '標題',
                        ],
                    ],
                ],
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '正文',
                        ],
                    ],
                ],
            ],
        ];

        $previewService = new TiptapPreviewService();

        $preview = $previewService->buildPreviewDocument($content, 10);
        $previewContent = $preview['document']['content'] ?? [];

        $this->assertCount(2, $previewContent);
        $this->assertSame('heading', $previewContent[0]['type'] ?? null);
        $this->assertSame('paragraph', $previewContent[1]['type'] ?? null);
    }

    public function test_preview_truncates_nodes_after_limit(): void
    {
        config()->set('project.tiptap_preview.node_limit', 1);

        $content = [
            'type'    => 'doc',
            'content' => [
                [
                    'type'  => 'heading',
                    'attrs' => [
                        'level' => 2,
                    ],
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '標題',
                        ],
                    ],
                ],
                [
                    'type'    => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => '正文',
                        ],
                    ],
                ],
            ],
        ];

        $previewService = new TiptapPreviewService();

        $preview = $previewService->buildPreviewDocument($content, 10);
        $previewContent = $preview['document']['content'] ?? [];

        // node_limit=1 時，保留第一個非文字節點（heading），文字段落仍可存在
        $this->assertCount(2, $previewContent);
        $this->assertSame('heading', $previewContent[0]['type'] ?? null);
        $this->assertSame('paragraph', $previewContent[1]['type'] ?? null);
        $this->assertFalse($preview['wasTruncated']);
    }
}

class FakeFileAttachmentProvider implements FileAttachmentProvider
{
    public function __construct(private readonly string $baseUrl = 'https://example.com')
    {
    }

    public function attribute(RichContentAttribute $attribute): static
    {
        return $this;
    }

    public function getFileAttachmentUrl(mixed $file): ?string
    {
        return "{$this->baseUrl}/{$file}.jpg";
    }

    public function saveUploadedFileAttachment(TemporaryUploadedFile $file): mixed
    {
        return null;
    }

    public function getDefaultFileAttachmentVisibility(): ?string
    {
        return 'public';
    }

    public function isExistingRecordRequiredToSaveNewFileAttachments(): bool
    {
        return false;
    }

    public function cleanUpFileAttachments(array $exceptIds): void
    {
    }
}

class FakeRichContentModel extends Model implements HasRichContent
{
    use InteractsWithRichContent;

    protected $guarded = [];

    public $timestamps = false;

    protected function setUpRichContent(): void
    {
        $this->registerRichContent('content')
            ->fileAttachmentProvider(new FakeFileAttachmentProvider('https://cdn.test'));
    }
}
