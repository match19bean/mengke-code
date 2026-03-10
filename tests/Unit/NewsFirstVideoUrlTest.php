<?php

use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('取得第一個影片連結', function (): void {
    $content = [
        'type'    => 'doc',
        'content' => [
            [
                'type'    => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'intro',
                    ],
                ],
            ],
            [
                'type'  => 'youtube',
                'attrs' => [
                    'src' => 'https://www.youtube.com/watch?v=first-video',
                ],
            ],
            [
                'type'  => 'vimeo',
                'attrs' => [
                    'src' => 'https://vimeo.com/second-video',
                ],
            ],
        ],
    ];

    $news = News::factory()->create([
        'content' => $content,
    ]);

    expect($news->first_video_url)->toBe('https://www.youtube.com/watch?v=first-video');
});

it('沒有影片時回傳空值', function (): void {
    $content = [
        'type'    => 'doc',
        'content' => [
            [
                'type'    => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'only text',
                    ],
                ],
            ],
        ],
    ];

    $news = News::factory()->create([
        'content' => $content,
    ]);

    expect($news->first_video_url)->toBeNull();
});
