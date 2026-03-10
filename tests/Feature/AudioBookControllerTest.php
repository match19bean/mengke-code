<?php

use App\Enums\CourseTypeEnum;
use App\Models\Course;
use App\Models\Teacher;

use function Pest\Laravel\get;

it('returns 404 when audiobook product is missing', function () {
    Teacher::factory()->create();

    $course = Course::factory()->create([
        'type'       => CourseTypeEnum::AUDIO_BOOK,
        'company_id' => 4,
    ]);

    $course->product()->delete();

    // 確認當商品資料不存在時會回傳 404
    get(route('platform.audios.show', $course->ulid))->assertNotFound();
});

it('shows audiobook detail page when data is complete', function () {
    Teacher::factory()->create();

    $course = Course::factory()->create([
        'type'       => CourseTypeEnum::AUDIO_BOOK,
        'company_id' => 4,
    ]);

    // 確認頁面可正常載入
    get(route('platform.audios.show', $course->ulid))->assertOk();
});
