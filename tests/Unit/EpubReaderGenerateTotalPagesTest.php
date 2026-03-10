<?php

it('epub reader total pages generator guards missing book', function () {
    $mainPageMetrics = file_get_contents(resource_path('js/Composables/useEpubPageMetrics.js'));
    $packagePageMetrics = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubPageMetrics.js'));

    expect($mainPageMetrics)
        ->toContain("export { useEpubPageMetrics } from '@epub-reader/Composables/useEpubPageMetrics';")
        ->and($packagePageMetrics)->toContain('const generateTotalPages')
        ->and($packagePageMetrics)->toContain('if (!book.value) return;')
        ->and($packagePageMetrics)->toContain('ensureTotalPagesGenerated');
});
