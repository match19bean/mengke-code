<?php

it('normalizes toc hrefs against spine items', function () {
    $toc = file_get_contents(resource_path('js/Composables/useEpubToc.js'));
    $lib = file_get_contents(resource_path('js/Libs/ebook_toc.js'));

    expect($toc)
        ->toContain('normalizeTocWithSpine')
        ->and($lib)->toContain('resolveTocHref');
});
