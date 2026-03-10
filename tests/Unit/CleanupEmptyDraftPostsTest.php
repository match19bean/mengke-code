<?php

use App\Enums\PostStatusEnum;
use App\Enums\PostTypeEnum;
use App\Enums\SerialChapterTypeEnum;
use App\Models\Post;
use App\Models\SerialChapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('s3-storage-unlocking-dev');
    Storage::fake('public');
});

it('deletes stale empty draft posts older than 24 hours', function (): void {
    $staleTimestamp = Carbon::now()->subDays(2);

    $post = Post::create([
        // 空白草稿，符合刪除條件
        'title'             => '',
        'content'           => null,
        'type'              => PostTypeEnum::SERIAL,
        'active'            => PostStatusEnum::DRAFT,
        'posts_category_id' => 1,
        'company_id'        => 1,
        'start_date'        => now()->format(config('project.date_format')),
        'created_by'        => 1,
    ]);

    Post::whereKey($post->id)->update([
        'created_at' => $staleTimestamp,
        'updated_at' => $staleTimestamp,
    ]);

    artisan('app:cleanup-empty-draft-posts');

    expect($post->fresh()?->trashed())->toBeTrue();
    assertDatabaseMissing('posts', ['id' => $post->id, 'deleted_at' => null]);
});

it('keeps drafts that are not empty', function (): void {
    $recentTimestamp = Carbon::now()->subHours(2);

    $post = Post::create([
        // 有內容的草稿，不應被清除
        'title'             => 'Draft title',
        'content'           => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => []]]],
        'type'              => PostTypeEnum::SERIAL,
        'active'            => PostStatusEnum::DRAFT,
        'posts_category_id' => 1,
        'company_id'        => 1,
        'start_date'        => now()->format(config('project.date_format')),
        'created_by'        => 1,
    ]);

    Post::whereKey($post->id)->update([
        'created_at' => $recentTimestamp,
        'updated_at' => $recentTimestamp,
    ]);

    artisan('app:cleanup-empty-draft-posts');

    assertDatabaseHas('posts', ['id' => $post->id]);
});

it('deletes stale drafts already linked to a serial unit and removes the unit', function (): void {
    $staleTimestamp = Carbon::now()->subDays(2);

    $post = Post::create([
        // 空白草稿且已過期
        'title'             => '',
        'content'           => null,
        'type'              => PostTypeEnum::SERIAL,
        'active'            => PostStatusEnum::DRAFT,
        'posts_category_id' => 1,
        'company_id'        => 1,
        'start_date'        => now()->format(config('project.date_format')),
        'created_by'        => 1,
    ]);

    Post::whereKey($post->id)->update([
        'created_at' => $staleTimestamp,
        'updated_at' => $staleTimestamp,
    ]);

    $unit = SerialChapter::create([
        // 已連結的連載單元
        'title'     => 'Unit placeholder',
        'type'      => SerialChapterTypeEnum::UNIT,
        'post_id'   => $post->id,
        'serial_id' => null,
        'sort'      => 1,
    ]);

    artisan('app:cleanup-empty-draft-posts');

    expect($post->fresh()?->trashed())->toBeTrue();
    assertDatabaseMissing('serial_chapters', ['id' => $unit->id]);
});

it('keeps recent linked empty drafts (less than 24 hours)', function (): void {
    $recentTimestamp = Carbon::now()->subHours(2);

    $post = Post::create([
        // 仍在 24 小時內的空白草稿，應保留
        'title'             => '',
        'content'           => null,
        'type'              => PostTypeEnum::SERIAL,
        'active'            => PostStatusEnum::DRAFT,
        'posts_category_id' => 1,
        'company_id'        => 1,
        'start_date'        => now()->format(config('project.date_format')),
        'created_by'        => 1,
    ]);

    Post::whereKey($post->id)->update([
        'created_at' => $recentTimestamp,
        'updated_at' => $recentTimestamp,
    ]);

    $unit = SerialChapter::create([
        'title'     => 'Recent unit',
        'type'      => SerialChapterTypeEnum::UNIT,
        'post_id'   => $post->id,
        'serial_id' => null,
        'sort'      => 1,
    ]);

    artisan('app:cleanup-empty-draft-posts');

    assertDatabaseHas('posts', ['id' => $post->id]);
    assertDatabaseHas('serial_chapters', ['id' => $unit->id]);
});
