<?php

use App\Enums\PostStatusEnum;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use App\Models\PostsCategory;
use App\Models\User;
use Cog\Laravel\Love\Reacter\Models\Reacter;
use Cog\Laravel\Love\Reactant\Models\Reactant;
use Cog\Laravel\Love\ReactionType\Models\ReactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function postTiptapDoc(string $text = '文章內容'): array
{
    return [
        'type'    => 'doc',
        'content' => [
            [
                'type'    => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $text,
                    ],
                ],
            ],
        ],
    ];
}

function postTiptapDocWithImage(string $id): array
{
    return [
        'type'    => 'doc',
        'content' => [
            [
                'type'    => 'paragraph',
                'content' => [
                    [
                        'type'  => 'image',
                        'attrs' => [
                            'id'     => $id,
                            'src'    => null,
                            'alt'    => null,
                            'title'  => null,
                            'width'  => null,
                            'height' => null,
                        ],
                    ],
                ],
            ],
        ],
    ];
}

function ensureLoveReacter(User $user): void
{
    if ($user->love_reacter_id !== null && DB::table('love_reacters')->where('id', $user->love_reacter_id)->exists()) {
        return;
    }

    $reacter = Reacter::query()->create(['type' => $user->getMorphClass()]);
    $user->forceFill(['love_reacter_id' => $reacter->getKey()])->save();
}

function ensureLoveReactant(Model $model): void
{
    if ($model->love_reactant_id !== null && DB::table('love_reactants')->where('id', $model->love_reactant_id)->exists()) {
        return;
    }

    $reactant = Reactant::query()->create(['type' => $model->getMorphClass()]);
    $model->forceFill(['love_reactant_id' => $reactant->getKey()])->save();
}

beforeEach(function () {
    Queue::fake();
    $this->manager = User::query()->where('email', 'manager@platform.test')->firstOrFail();
    $this->editor = User::query()->where('email', 'editor@platform.test')->firstOrFail();
    $this->postsCategory = PostsCategory::query()->findOrFail(1);
});

test('manager and editor can view list', function () {
    foreach ([$this->manager, $this->editor] as $user) {
        $this->actingAs($user)
            ->livewire(ListPosts::class)
            ->assertSuccessful()
            ->assertTableColumnHidden('company.name');
    }
});

test('manager and editor can open create form with company selector', function () {
    foreach ([$this->manager, $this->editor] as $user) {
        $this->actingAs($user)
            ->livewire(CreatePost::class)
            ->assertFormFieldIsVisible('company_id')
            ->assertSuccessful();
    }
});

test('manager and editor can create post', function () {
    $cases = [
        [
            'user'   => $this->manager,
            'active' => PostStatusEnum::DRAFT,
            'sort'   => 3,
        ],
        [
            'user'   => $this->editor,
            'active' => true,
            'sort'   => 1,
        ],
    ];

    foreach ($cases as $case) {
        $initialCount = Post::count();
        Storage::fake('public');
        $cover = UploadedFile::fake()->image('post-cover.webp');

        $this->actingAs($case['user'])
            ->livewire(CreatePost::class)
            ->fillForm([
                'company_id'     => $case['user']->company_id,
                'posts_category' => [
                    'posts_category_id' => $this->postsCategory->id,
                ],
                'title'      => fake()->text(50),
                'overview'   => fake()->text(100),
                'content'    => postTiptapDoc(),
                'start_date' => now()->toDatetimeString(),
                'active'     => $case['active'],
                'sort'       => $case['sort'],
                'layout'     => 1,
                'parent'     => 2,
                'cover'      => [$cover],
            ])
            ->set('data.posts_category_id', $this->postsCategory->id)
            ->set('data.posts_category.posts_category_id', $this->postsCategory->id)
            ->assertSet('data.posts_category_id', $this->postsCategory->id)
            ->set('data.parent', 0)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertCount($initialCount + 1, Post::all());
    }
});

test('rich editor image saves to s3 disk and fills src', function () {
    config()->set('filament.default_filesystem_disk', 's3-storage-unlocking');
    config()->set('media-library.disk_name', 's3-storage-unlocking');
    Storage::fake('s3-storage-unlocking');
    Storage::fake('public');

    $imageId = '0';
    $image = UploadedFile::fake()->image('cover.jpg');
    $cover = UploadedFile::fake()->create('post-cover.webp', 10);

    $this->actingAs($this->editor)
        ->livewire(CreatePost::class)
        ->set("componentFileAttachments.data.content.{$imageId}", $image)
        ->fillForm([
            'company_id'     => $this->editor->company_id,
            'posts_category' => [
                'posts_category_id' => $this->postsCategory->id,
            ],
            'title'      => fake()->text(50),
            'overview'   => fake()->text(100),
            'content'    => postTiptapDocWithImage($imageId),
            'start_date' => now()->toDatetimeString(),
            'active'     => true,
            'sort'       => 1,
            'layout'     => 1,
            'parent'     => 2,
            'cover'      => [$cover],
        ])
        ->set('data.posts_category_id', $this->postsCategory->id)
        ->set('data.posts_category.posts_category_id', $this->postsCategory->id)
        ->set('data.parent', 0)
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::latest()->first();
    $attrs = data_get($post->content, 'content.0.content.0.attrs');
    $media = $post->getMedia('tiptap-media')->first();

    expect($attrs['src'] ?? null)->not->toBeNull();
    expect($attrs['id'] ?? null)->toBe($media?->uuid);
    expect($attrs['src'])->toContain($media?->file_name);
    Storage::disk('s3-storage-unlocking')->assertExists($media->getPathRelativeToRoot());
});

test('manager and editor can edit posts', function () {
    foreach ([$this->manager, $this->editor] as $user) {
        $post = Post::factory()->postsCategory(1)->company(4)->create();

        $this->actingAs($user)
            ->livewire(EditPost::class, ['record' => $post->id])
            ->assertFormFieldIsVisible('company_id')
            ->assertSuccessful();
    }
});

test('manager and editor create form includes category section', function () {
    foreach ([$this->manager, $this->editor] as $user) {
        $this->actingAs($user)
            ->livewire(CreatePost::class)
            ->assertFormComponentExists('category-section');
    }
});

test('manager and editor can filter posts by category', function () {
    foreach ([$this->manager, $this->editor] as $user) {
        $posts = Post::factory()->company(4)->postsCategory(1)->count(2)->create();

        $this->actingAs($user)
            ->livewire(ListPosts::class)
            ->filterTable('postsCategory', 1)
            ->assertCanSeeTableRecords($posts);
    }
});

test('guest cannot like or bookmark a post', function () {
    $post = Post::factory()->company(4)->postsCategory(1)->create();

    $this->postJson(route('platform.like.toggle', ['model' => 'post', 'id' => $post->id]))
        ->assertUnauthorized();

    $this->postJson(route('platform.bookmark.toggle', ['model' => 'post', 'id' => $post->id]))
        ->assertUnauthorized();
});

test('authenticated user can view post detail', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $post = Post::factory()->company(4)->postsCategory(1)->create();

    $this->get(route('platform.posts.show', $post->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Post/show')
            ->where('data.post.id', $post->id));
});

test('user can toggle like and bookmark reactions on a post', function () {
    $user = User::factory()->create();
    ensureLoveReacter($user);

    $this->actingAs($user);
    $this->assertDatabaseHas('love_reacters', ['id' => $user->love_reacter_id]);

    $cases = [
        ['route' => 'platform.like.toggle', 'reaction' => 'Like'],
        ['route' => 'platform.bookmark.toggle', 'reaction' => 'Bookmark'],
    ];

    foreach ($cases as $case) {
        $reactionType = ReactionType::query()->where('name', $case['reaction'])->first();
        expect($reactionType)->not->toBeNull(sprintf('%s reaction type should exist from seeder', $case['reaction']));

        $post = Post::factory()->company(4)->postsCategory(1)->create();
        ensureLoveReactant($post);
        $this->assertDatabaseHas('love_reactants', ['id' => $post->love_reactant_id]);

        $this->postJson(route($case['route'], ['model' => 'post', 'id' => $post->id]))->assertOk();

        $this->assertDatabaseHas('love_reactions', [
            'reactant_id'      => $post->love_reactant_id,
            'reacter_id'       => $user->love_reacter_id,
            'reaction_type_id' => $reactionType->getKey(),
        ]);

        $this->postJson(route($case['route'], ['model' => 'post', 'id' => $post->id]))->assertOk();

        $this->assertDatabaseMissing('love_reactions', [
            'reactant_id'      => $post->love_reactant_id,
            'reacter_id'       => $user->love_reacter_id,
            'reaction_type_id' => $reactionType->getKey(),
        ]);
    }
});

test('guest is redirected when submitting a comment', function () {
    $post = Post::factory()->company(4)->postsCategory(1)->create();

    $this->post(route('platform.comment.submit', ['model' => 'post', 'id' => $post->id]), [
        'comment' => 'Guest comment',
    ])->assertRedirect(route('login'));
});

test('authenticated user can submit comment without special permission', function () {
    $comments = [
        'This is a user test comment.',
        'This is another comment.',
    ];

    foreach ($comments as $comment) {
        $user = User::factory()->create();
        $this->actingAs($user);

        $post = Post::factory()->company(4)->postsCategory(1)->create();

        $this->postJson(route('platform.comment.submit', ['model' => 'post', 'id' => $post->id]), [
            'comment' => $comment,
        ])->assertStatus(201);

        $this->assertDatabaseHas('filament_comments', [
            'subject_id' => $post->id,
            'user_id'    => $user->id,
            'comment'    => $comment,
        ]);
    }
});
