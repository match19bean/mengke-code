<?php

it('scopes epub reader nav drawer spacing styles to chapter bookmark and highlight panels', function (): void {
    $mainComponent = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $packageComponent = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));
    $mainScss = file_get_contents(resource_path('scss/element-plus.scss'));
    $packageScss = file_get_contents(base_path('epub-reader/resources/scss/element-plus.scss'));

    expect($mainComponent)
        ->toContain('const isDrawerNavPanelActive = computed(')
        ->and($mainComponent)->toContain("'epub-reader-nav-drawer': isDrawerNavPanelActive")
        ->and($mainComponent)->toContain('v-if="isDrawerNavPanelActive"')
        ->and($mainComponent)->toContain('epub-reader-nav-shell')
        ->and($mainComponent)->toContain('epub-reader-nav-tabs')
        ->and($mainComponent)->toContain('epub-reader-nav-panel')
        ->and($mainComponent)->toContain('epub-reader-nav-scroll')
        ->and($mainComponent)->toContain('v-else class="epub-reader-nav-scroll w-full space-y-2"')
        ->and($packageComponent)->toContain('const isDrawerNavPanelActive = computed(')
        ->and($packageComponent)->toContain("'epub-reader-nav-drawer': isDrawerNavPanelActive")
        ->and($packageComponent)->toContain('v-if="isDrawerNavPanelActive"')
        ->and($packageComponent)->toContain('epub-reader-nav-shell')
        ->and($packageComponent)->toContain('epub-reader-nav-tabs')
        ->and($packageComponent)->toContain('epub-reader-nav-panel')
        ->and($packageComponent)->toContain('epub-reader-nav-scroll')
        ->and($packageComponent)->toContain('v-else class="epub-reader-nav-scroll w-full space-y-2"')
        ->and($mainScss)->toContain('.epub-reader-nav-drawer {')
        ->and($mainScss)->toContain('.el-drawer__header {')
        ->and($mainScss)->toContain('margin-bottom: 0 !important;')
        ->and($mainScss)->toContain('.epub-reader-nav-scroll')
        ->and($mainScss)->toContain('.epub-reader-night-drawer.epub-reader-nav-drawer')
        ->and($packageScss)->toContain('.epub-reader-nav-drawer {')
        ->and($packageScss)->toContain('.el-drawer__header {')
        ->and($packageScss)->toContain('margin-bottom: 0 !important;')
        ->and($packageScss)->toContain('.epub-reader-nav-scroll')
        ->and($packageScss)->toContain('.epub-reader-night-drawer.epub-reader-nav-drawer');
});
