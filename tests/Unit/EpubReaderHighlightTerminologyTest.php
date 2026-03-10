<?php

it('uses 劃線 terminology consistently across reader sources and built assets', function (): void {
    $mainReaderSource = file_get_contents(base_path('resources/js/Components/ElEpubReader.ce.vue'));
    $packageReaderSource = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));
    $trialReaderSource = file_get_contents(base_path('resources/js/Components/ElEpubReaderTrial.vue'));
    $packageEsBuild = file_get_contents(base_path('epub-reader/public/build/epub-reader.es.js'));
    $packageUmdBuild = file_get_contents(base_path('epub-reader/public/build/epub-reader.umd.js'));

    expect($mainReaderSource)
        ->toContain('新增劃線')
        ->and($mainReaderSource)->toContain('劃線顏色：')
        ->and($mainReaderSource)->not->toContain('劃記');

    expect($packageReaderSource)
        ->toContain('新增劃線')
        ->and($packageReaderSource)->toContain('劃線顏色：')
        ->and($packageReaderSource)->not->toContain('劃記');

    expect($trialReaderSource)
        ->toContain('新增劃線')
        ->and($trialReaderSource)->toContain('劃線顏色：')
        ->and($trialReaderSource)->not->toContain('劃記');

    expect($packageEsBuild)
        ->toContain('新增劃線')
        ->and($packageEsBuild)->toContain('劃線顏色：')
        ->and($packageEsBuild)->not->toContain('劃記');

    expect($packageUmdBuild)
        ->toContain('新增劃線')
        ->and($packageUmdBuild)->toContain('劃線顏色：')
        ->and($packageUmdBuild)->not->toContain('劃記');
});
