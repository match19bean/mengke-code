<?php

it('guards homepage news menu access', function (): void {
    $template = file_get_contents(resource_path('js/Templates/HomeHomepage.vue'));

    expect($template)
        ->toContain('generateInitData')
        ->and($template)->toContain('homeHomepageProp?.news')
        ->and($template)->toContain('firstNewsItem')
        ->and($template)->toContain('firstNewsId');
});
