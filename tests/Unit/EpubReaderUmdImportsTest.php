<?php

it('imports ElNotification in epub reader bundle sources', function () {
    $utils = file_get_contents(base_path('epub-reader/resources/js/Libs/utils.js'));
    $axios = file_get_contents(base_path('resources/js/Libs/axios_vue.js'));

    expect($utils)
        ->toContain('ElNotification')
        ->and($utils)->toMatch('/from [\'"\"]element-plus[\'"\"]/');

    expect($axios)
        ->toContain('ElNotification')
        ->and($axios)->toMatch('/from [\'"\"]element-plus[\'"\"]/');
});
