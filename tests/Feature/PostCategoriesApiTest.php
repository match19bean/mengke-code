<?php

use App\Models\PostsCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns only active root categories with their active children', function () {
    PostsCategory::query()->forceDelete();

    $rootCategory = PostsCategory::factory()->create([
        'name'   => '主分類',
        'parent' => 0,
        'active' => true,
        'sort'   => 2,
    ]);

    $childCategory = PostsCategory::factory()->create([
        'name'   => '子分類',
        'parent' => $rootCategory->id,
        'active' => true,
        'sort'   => 3,
    ]);

    $inactiveRoot = PostsCategory::factory()->create([
        'parent' => 0,
        'active' => false,
        'sort'   => 1,
    ]);

    $inactiveChild = PostsCategory::factory()->create([
        'parent' => $rootCategory->id,
        'active' => false,
        'sort'   => 4,
    ]);

    $response = $this->getJson(route('platform.posts.categories'));

    $response->assertOk();

    $payload = collect($response->json('data'));

    $targetRoot = $payload->firstWhere('id', $rootCategory->id);

    expect($payload->pluck('id'))->not()->toContain($inactiveRoot->id);
    expect($targetRoot)->not->toBeNull();

    $children = data_get($targetRoot, 'children', []);

    expect($children)->toHaveCount(1);
    expect($children[0]['id'])->toBe($childCategory->id);
    expect(collect($children)->pluck('id'))->not()->toContain($inactiveChild->id);
    expect($children[0]['parent'])->toBe($rootCategory->id);
});
