<?php

it('hides tts actions and drawer sections behind feature flags in both reader component sources', function (): void {
    $mainComponent = file_get_contents(resource_path('js/Components/ElEpubReader.ce.vue'));
    $packageComponent = file_get_contents(base_path('epub-reader/resources/js/Components/ElEpubReader.ce.vue'));
    $ttsComposable = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubTts.js'));
    $readerContainer = file_get_contents(base_path('epub-reader/resources/js/Composables/useEpubReaderContainerImpl.js'));

    expect($mainComponent)
        ->toContain('v-if="ttsFeatureEnabled"')
        ->and($mainComponent)->toContain('v-if="ttsFeatureEnabled && canUseTts"')
        ->and($mainComponent)->toContain('語音朗讀')
        ->and($mainComponent)->toContain('語速')
        ->and($packageComponent)->toContain('v-if="ttsFeatureEnabled"')
        ->and($packageComponent)->toContain('v-if="ttsFeatureEnabled && canUseTts"')
        ->and($packageComponent)->toContain('語音朗讀')
        ->and($packageComponent)->toContain('語速')
        ->and($ttsComposable)->toContain('const ttsFeatureEnabled = computed(() => Boolean(actualProp?.value?.ttsEnabled !== false));')
        ->and($ttsComposable)->toContain('ttsFeatureEnabled.value &&')
        ->and($readerContainer)->toContain('ttsFeatureEnabled,');
});
