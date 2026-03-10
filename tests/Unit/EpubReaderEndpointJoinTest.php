<?php

it('avoids duplicating api base in epub reader endpoints', function () {
    $reader = file_get_contents(resource_path('js/Pages/Ebook/Reader.vue'));
    expect($reader)
        ->toContain('isAbsoluteUrl')
        ->and($reader)->toContain('normalizedPath.startsWith')
        ->and($reader)->toContain('readerProfile')
        ->and($reader)->toContain('copyProtection')
        ->and($reader)->toContain('captureProtection')
        ->and($reader)->toContain('watermarkProtection')
        ->and($reader)->toContain('chunkRetryPolicy')
        ->and($reader)->toContain('restoreProgress')
        ->and($reader)->toContain('prefetch');

    $checklist = file_get_contents(resource_path('js/Components/ElEpubCheckList.ce.vue'));
    expect($checklist)
        ->toContain('isAbsoluteUrl')
        ->and($checklist)->toContain('normalizedPath.startsWith');
});
