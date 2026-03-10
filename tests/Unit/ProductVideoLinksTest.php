<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('允許影片連結為空值', function (): void {
    $product = Product::factory()->create([
        'video_links' => null,
    ]);

    expect($product->video_links)->toBeNull();
});

it('以陣列保存影片連結並維持順序', function (): void {
    $links = [
        'https://example.com/video/first',
        'https://example.com/video/second',
        'https://example.com/video/third',
    ];

    $product = Product::factory()->create([
        'video_links' => $links,
    ]);

    expect($product->video_links)->toBe($links);
});
