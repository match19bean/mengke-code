<?php

it('builds toc tree from anchors', function () {
    $component = file_get_contents(resource_path('js/Components/ElBookCollapse.vue'));

    expect($component)
        ->toContain('groupTocByHrefAnchor')
        ->and($component)->toContain('buildTocTree')
        ->and($component)->toContain('hasNestedItems')
        ->and($component)->toContain('displayHref');
});
