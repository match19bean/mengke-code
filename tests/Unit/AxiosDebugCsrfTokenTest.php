<?php

it('asserts axios_debug.js injects X-CSRF-TOKEN from meta tag', function () {
    $content = file_get_contents(resource_path('js/Libs/axios_core.js'));

    expect($content)
        ->toContain('meta[name="csrf-token"]')
        ->toContain('X-CSRF-TOKEN')
        ->toContain("headers['X-CSRF-TOKEN'] || getCsrfToken()");
});
