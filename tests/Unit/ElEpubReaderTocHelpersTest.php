<?php

it('provides the ebook toc helpers', function () {
    $helpers = file_get_contents(resource_path('js/Libs/ebook_toc.js'));

    expect($helpers)
        ->toContain('resolveTocHref')
        ->and($helpers)->toContain('normalizeTocEntries');
});
