<?php

use App\Models\Celebrities;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

if (! function_exists('createValidCelebrity')) {
    function createValidCelebrity(array $attributes = []): Celebrities
    {
        $dateFormat = config('project.date_format', 'Y-m-d');

        return Celebrities::query()->create(array_merge([
            'name'       => '測試名人 '.Str::random(8),
            'position'   => '測試職稱',
            'profile'    => '測試 profile',
            'biography'  => '測試 biography',
            'title'      => '測試標題',
            'content'    => '測試內容',
            'slug'       => 'celebrity-'.Str::uuid(),
            'sort'       => 1,
            'created_by' => 1,
            'updated_by' => null,
            'start_date' => now()->subDay()->format($dateFormat),
            'end_date'   => now()->addDay()->format($dateFormat),
            'active'     => true,
        ], $attributes));
    }
}

test('displays a list of celebrities', function () {
    createValidCelebrity();

    $response = $this->get(route('platform.celebrities.index'));

    $response->assertSuccessful();
});

test('displays a single celebrity', function () {
    $celebrities = createValidCelebrity();

    $response = $this->get(route('platform.celebrities.show', $celebrities->id));

    $response->assertStatus(200);
});

test('returns 404 if the celebrity does not exist', function () {
    $response = $this->get(route('platform.celebrities.show', 999));

    $response->assertStatus(404);
});

test('displays a celebrity without images', function () {
    $celebrity = createValidCelebrity();

    $this->get(route('platform.celebrities.show', $celebrity->id))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($celebrity) {
            $page
            ->component('Celebrity/show')
            ->where('celebrities.id', $celebrity->id)
            ->where('mediaUrl', asset('assets/img/celebrities/blank.png'));
        });
});

test('displays a celebrity with images', function () {
    config()->set('media-library.disk_name', 'public');
    Queue::fake();
    Storage::fake('public');
    $celebrity = createValidCelebrity();

    $image = UploadedFile::fake()->image('celebrity.jpg');
    $celebrity->addMedia($image->getPathname())->toMediaCollection('celebrities');

    $this->get(route('platform.celebrities.show', $celebrity->id))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($celebrity) {
            $page
                ->component('Celebrity/show')
                ->where('celebrities.id', $celebrity->id)
                ->where('mediaUrl', fn ($url) => str_contains($url, '/storage/'));
        });
});

test('displays a list of other celebrities images', function () {
    config()->set('media-library.disk_name', 'public');
    Queue::fake();
    Storage::fake('public');
    $celebrity = createValidCelebrity();

    foreach (range(1, 10) as $index) {
        $item = createValidCelebrity([
            'title' => "推廣名人 {$index}",
        ]);

        $image = UploadedFile::fake()->image("celebrity-{$index}.jpg");
        $item->addMedia($image->getPathname())->toMediaCollection('celebrities');
    }

    $this->get(route('platform.celebrities.show', $celebrity->id))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($celebrity) {
            $page
                ->component('Celebrity/show')
                ->where('celebrities.id', $celebrity->id)
                ->where('promotes', function ($promotes) use ($celebrity) {
                    return ! collect($promotes)->contains('id', $celebrity->id);
                });
        });
});
