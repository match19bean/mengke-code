<?php

use CptwAndYunwu\EpubReader\Models\ReadingProgress;
use CptwAndYunwu\EpubReader\Services\ReadingProgressSettingsService;

it('normalizes reading progress percentages and preserves invalid values', function (): void {
    $service = new ReadingProgressSettingsService();

    $settings = $service->normalizeProgressSettings([
        'readPercentage'    => 80,
        'currentPercentage' => 1.2,
        'overallPercentage' => 150,
        'scrollPercentage'  => 'abc',
    ]);

    expect($settings['readPercentage'])->toBe(0.8)
        ->and($settings['currentPercentage'])->toBe(1.0)
        ->and($settings['overallPercentage'])->toBe(1.0)
        ->and($settings['scrollPercentage'])->toBe('abc');
});

it('parses and merges progress record settings', function (): void {
    $service = new ReadingProgressSettingsService();
    $defaults = $service->defaultSettings();

    $progress = new ReadingProgress();
    $progress->settings = ['fontSize' => 22];
    $progress->current_location_cfi = 'epubcfi(/6/2)';
    $progress->chapter_href = 'chapter-1.xhtml';
    $progress->scroll_percentage = 0.45;
    $progress->overall_percentage = 0.67;
    $progress->highlights = [['id' => 'h1']];

    $merged = $service->mergeWithProgressRecord($progress->settings, $progress);

    expect($service->parse('{"fontSize":18}'))->toBe(['fontSize' => 18])
        ->and($service->parse('invalid-json'))->toBe([])
        ->and($defaults)->toHaveKey('readingTimeSeconds')
        ->and($merged['fontSize'])->toBe(22)
        ->and($merged['currentLocationCfi'])->toBe('epubcfi(/6/2)')
        ->and($merged['chapterHref'])->toBe('chapter-1.xhtml')
        ->and($merged['scrollPercentage'])->toBe(0.45)
        ->and($merged['overallPercentage'])->toBe(0.67)
        ->and($merged['highlights'])->toBe([['id' => 'h1']]);
});
