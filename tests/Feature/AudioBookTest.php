<?php

use App\Enums\CourseStatusEnum;
use App\Enums\LangEnum;
use App\Filament\Resources\AudioBooks\Pages\CreateAudioBook;
use App\Filament\Resources\AudioBooks\Pages\EditAudioBook;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first();
});

test('creating an audio book stores product identifiers', function () {
    Storage::fake('public');

    $name = 'AudioBook-' . Str::random(8);
    $title = 'AudioTitle-' . Str::random(8);
    $imagePath = public_path('assets/img/course/default_course_cover.webp');
    $image = UploadedFile::fake()->createWithContent('audio-cover.webp', File::get($imagePath));

    $expectedIsbn = '9789861234567';

    $this->actingAs($this->superAdmin)
        ->livewire(CreateAudioBook::class)
        ->fillForm([
            'company_id'   => $this->superAdmin->company_id,
            'name'         => $name,
            'title'        => $title,
            'lang'         => LangEnum::ZH_TW,
            'list_price'   => 1200,
            'publish_date' => now()->toDateString(),
            'start_date'   => now()->toDateString(),
            'img'          => [$image],
            'isbn'         => '  ' . $expectedIsbn . '  ',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $course = Course::query()->where('name', $name)->latest('id')->first();
    expect($course)->not->toBeNull();

    $course->load('product');

    expect($course->product)->not->toBeNull()
        ->and($course->product->isbn)->toBe($expectedIsbn);
});

test('editing an audio book updates product identifiers', function () {
    CourseCategory::factory()->create();
    Teacher::factory()->create();

    $course = Course::factory()->audiobook()->create([
        'status' => CourseStatusEnum::DRAFT,
    ]);

    $product = $course->product()->first();
    expect($product)->not->toBeNull();

    $product->update([
        'isbn' => 'INITIALISBN',
    ]);

    $newIsbn = '9789867654321';

    $this->actingAs($this->superAdmin)
        ->livewire(EditAudioBook::class, ['record' => $course->id])
        ->set('data.isbn', ' ' . $newIsbn . ' ')
        ->call('save')
        ->assertHasNoFormErrors();

    $course->refresh()->load('product');

    expect($course->product)->not->toBeNull()
        ->and($course->product->isbn)->toBe($newIsbn);
});
