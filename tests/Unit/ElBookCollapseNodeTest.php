<?php

it('renders collapsible toc nodes', function () {
    $component = file_get_contents(resource_path('js/Components/ElBookCollapseNode.vue'));

    expect($component)
        ->toContain('collapse-enter-active')
        ->and($component)->toContain('epub-toc-toggle')
        ->and($component)->toContain('M12 5v14')
        ->and($component)->toContain('ElBookCollapseNode');
});
