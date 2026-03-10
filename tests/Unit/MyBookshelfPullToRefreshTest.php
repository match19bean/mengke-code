<?php

it('adds pull to refresh handlers for the app bookshelf', function () {
    $component = file_get_contents(resource_path('js/Pages/Account/MyBookshelf.vue'));

    expect($component)
        ->toContain('handlePullStart')
        ->and($component)->toContain('handlePullMove')
        ->and($component)->toContain('handlePullEnd')
        ->and($component)->toContain('pullRefreshThreshold')
        ->and($component)->toContain('window.location.reload');
});
