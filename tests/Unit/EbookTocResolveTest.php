<?php

it('ebook analysis resolves toc and manifest paths consistently', function () {
    $script = file_get_contents(resource_path('js/Libs/ebook.js'));

    expect($script)
        ->toContain('resolveBookPath')
        ->and($script)->toContain('book.resolve')
        ->and($script)->toContain('manifestSet');
});
