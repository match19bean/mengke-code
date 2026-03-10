<?php

it('matches chunk files with encoded and decoded paths', function () {
    $paths = file_get_contents(resource_path('js/Libs/ebook_paths.js'));

    expect($paths)
        ->toContain('buildChunkPathCandidates')
        ->and($paths)->toContain('encodeURIComponent')
        ->and($paths)->toContain('decodeURIComponent');
});
