<?php

use App\Enums\SerialStatusEnum;
use App\Enums\SerialTypeEnum;
use App\Models\Serial;
use App\Models\SerialCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Serial::query()->forceDelete();
    SerialCategory::query()->forceDelete();
});

it('returns serial category data with serial items only', function (): void {
    $serialCategory = SerialCategory::factory()->serial()->create([
        'name' => '連載專欄分類',
        'sort' => 2,
    ]);

    $sectionCategory = SerialCategory::factory()->section()->create([
        'name' => '專欄分類',
        'sort' => 1,
    ]);

    $inactiveCategory = SerialCategory::factory()->serial()->inactive()->create([
        'name' => '停用分類',
        'sort' => 3,
    ]);

    $serial = Serial::factory()->create([
        'type'        => SerialTypeEnum::SERIAL,
        'category_id' => $serialCategory->id,
        'status'      => SerialStatusEnum::PUBLISHED,
    ]);

    Serial::factory()->create([
        'type'        => SerialTypeEnum::SECTION,
        'category_id' => $sectionCategory->id,
        'status'      => SerialStatusEnum::PUBLISHED,
    ]);

    $response = $this->getJson(route('platform.serials.categories'));

    $response->assertOk();

    $payload = collect($response->json('data'));
    $target = $payload->firstWhere('category_id', $serialCategory->id);

    expect($payload->pluck('category_id'))->not()->toContain($inactiveCategory->id);
    expect($payload->pluck('category_id'))->not()->toContain($sectionCategory->id);
    expect($target)->not->toBeNull();

    $items = collect(data_get($target, 'items', []));
    expect($items)->toHaveCount(1);
    expect($items->firstWhere('id', $serial->id))->not->toBeNull();
    expect($items->first()['category_id'])->toBe($serialCategory->id);
});

it('returns section category data with section items only', function (): void {
    $sectionCategory = SerialCategory::factory()->section()->create([
        'name' => '專欄分類',
        'sort' => 1,
    ]);

    $serialCategory = SerialCategory::factory()->serial()->create([
        'name' => '連載專欄分類',
        'sort' => 2,
    ]);

    SerialCategory::factory()->section()->inactive()->create([
        'name' => '停用專欄',
        'sort' => 3,
    ]);

    $section = Serial::factory()->create([
        'type'        => SerialTypeEnum::SECTION,
        'category_id' => $sectionCategory->id,
        'status'      => SerialStatusEnum::PUBLISHED,
    ]);

    Serial::factory()->create([
        'type'        => SerialTypeEnum::SERIAL,
        'category_id' => $serialCategory->id,
        'status'      => SerialStatusEnum::PUBLISHED,
    ]);

    $response = $this->getJson(route('platform.sections.categories'));

    $response->assertOk();

    $payload = collect($response->json('data'));
    $target = $payload->firstWhere('category_id', $sectionCategory->id);

    expect($payload->pluck('category_id'))->not()->toContain($serialCategory->id);
    expect($target)->not->toBeNull();

    $items = collect(data_get($target, 'items', []));
    expect($items)->toHaveCount(1);
    expect($items->firstWhere('id', $section->id))->not->toBeNull();
    expect($items->first()['category_id'])->toBe($sectionCategory->id);
});
