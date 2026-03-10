<?php

use App\Filament\Resources\Ads\Pages\CreateAd;
use App\Filament\Resources\Ads\Pages\EditAd;
use App\Filament\Resources\Ads\Pages\ListAds;
use App\Models\Ad;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->manager = User::query()->where('email', 'manager@platform.test')->first();
    $this->editor = User::query()->where('email', 'editor@platform.test')->first();
    $this->nonPlatformEditor = User::query()->where('email', 'editor@cptw.test')->first();
});

test('manager can view list', closure: function () {
    $this->actingAs($this->manager)
        ->livewire(ListAds::class)
        ->assertSuccessful()
        ->assertTableColumnExists('company.name');
});

test('editor can view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListAds::class)
        ->assertSuccessful()
        ->assertTableColumnExists('company.name');
});

test('manager can create', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateAd::class)
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateAd::class)
        ->assertSuccessful();
});

test('editor can create new ad', function () {
    Storage::fake('public');
    $imagePath = public_path('assets/img/course/default_course_cover.webp');
    $image = UploadedFile::fake()->createWithContent(
        'ad-cover.webp',
        File::get($imagePath)
    );

    $this->actingAs($this->editor)
        ->livewire(CreateAd::class)
        ->fillForm([
            'area'       => \App\Enums\AdAreaEnum::SLIDE_SHOW->value,
            'type'       => \App\Enums\AdTypeEnum::DEFAULT->value,
            'title'      => fake()->text(100),
            'img'        => [$image],
            'start_date' => now()->toDatetimeString(),
            'active'     => true,
            'sort'       => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('editor can edit owned ad', function () {
    $ownedAd = Ad::factory()->company(2)->create();
    $this->actingAs($this->manager)
        ->livewire(EditAd::class, ['record' => $ownedAd->id])
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can not edit not owned ad', function () {
    $notOwnedNews = Ad::factory()->company(1)->create();
    $this->actingAs($this->nonPlatformEditor)
        ->livewire(EditAd::class, ['record' => $notOwnedNews->id]);
})->throws(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

test('manager can not delete', function () {
    $ad = Ad::factory()->company(1)->create();

    $this->actingAs($this->manager)
        ->livewire(EditAd::class, [
            'record' => $ad->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);
});
