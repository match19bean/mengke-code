<?php

it('renders reader watermark overlay in both reader components', function (): void {
    $mainReader = file_get_contents(base_path('resources/js/Components/ElEpubReader.ce.vue'));
    $packageReader = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));

    foreach ([$mainReader, $packageReader] as $source) {
        expect($source)
            ->toContain('shouldShowReaderWatermark')
            ->and($source)->toContain('watermarkOverlayStyle')
            ->and($source)->toContain('watermarkMarks')
            ->and($source)->toContain('reader-watermark-overlay')
            ->and($source)->toContain('reader-watermark-grid')
            ->and($source)->toContain('reader-watermark-mark')
            ->and($source)->toContain('grid-cols-2 md:grid-cols-3')
            ->and($source)->toContain('whitespace-normal break-all')
            ->and($source)->not->toContain('reader-watermark-mark select-none whitespace-nowrap');
    }
});

it('wires watermark protection through reader feature setup chain', function (): void {
    $contentSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContentFeatureSetup.js')
    );
    $featureSetup = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderFeatureSetup.js')
    );
    $container = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js')
    );
    $watermarkComposable = file_get_contents(
        base_path('epub-reader/resources/js/Composables/useEpubWatermarkProtection.js')
    );

    expect($contentSetup)
        ->toContain('useEpubWatermarkProtection')
        ->and($contentSetup)->toContain('shouldShowReaderWatermark')
        ->and($contentSetup)->toContain('watermarkMarks')
        ->and($contentSetup)->toContain('watermarkOverlayStyle')
        ->and($featureSetup)->toContain('shouldShowReaderWatermark: contentFeatures.shouldShowReaderWatermark')
        ->and($featureSetup)->toContain('watermarkMarks: contentFeatures.watermarkMarks')
        ->and($featureSetup)->toContain('watermarkOverlayStyle: contentFeatures.watermarkOverlayStyle')
        ->and($container)->toContain('shouldShowReaderWatermark')
        ->and($container)->toContain('watermarkMarks')
        ->and($container)->toContain('watermarkOverlayStyle')
        ->and($watermarkComposable)->toContain('useEpubWatermarkProtection')
        ->and($watermarkComposable)->toContain('resolveWatermarkText')
        ->and($watermarkComposable)->toContain('watermarkAngles');
});
