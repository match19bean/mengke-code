<?php

it('wires reader shield controller in capacitor app shell', function () {
    $main = file_get_contents(resource_path('capacitor/main.js'));

    expect($main)
        ->toContain('ReaderShield')
        ->and($main)->toContain("setProtectionEnabled({ enabled")
        ->and($main)->toContain("setSelectionMenuSuppressed({ enabled")
        ->and($main)->toContain("addListener('captureStateChanged'")
        ->and($main)->toContain("addListener('screenshotTaken'")
        ->and($main)->toContain('syncReaderShieldForView')
        ->and($main)->toContain('syncReaderSelectionMenuForView')
        ->and($main)->toContain("const resolveShouldSuppressSelectionMenu = (viewName = state.currentView) => viewName === 'reader';")
        ->and($main)->toContain("state.captureProtection = normalizeCaptureProtectionConfig(payload)")
        ->and($main)->toContain("state.watermarkProtection = normalizeWatermarkProtectionConfig(payload)")
        ->and($main)->toContain('syncReaderWatermarkForView')
        ->and($main)->toContain('reader-watermark');
});

it('renders capture shield container in capacitor app shell html', function () {
    $html = file_get_contents(resource_path('capacitor/index.html'));

    expect($html)
        ->toContain('id="capture-shield"')
        ->and($html)->toContain('capture-shield-card')
        ->and($html)->toContain('capture-shield-message')
        ->and($html)->toContain('id="reader-watermark"')
        ->and($html)->toContain('id="reader-watermark-grid"');
});

it('provides reader shield plugin wrapper', function () {
    $wrapper = file_get_contents(resource_path('capacitor/reader-shield.js'));

    expect($wrapper)
        ->toContain("registerPlugin('ReaderShield')")
        ->and($wrapper)->toContain('setProtectionEnabled')
        ->and($wrapper)->toContain('setSelectionMenuSuppressed')
        ->and($wrapper)->toContain('getProtectionState')
        ->and($wrapper)->toContain('addListener');
});

it('keeps app package strategy scoped to small fast-network payloads', function () {
    $main = file_get_contents(resource_path('capacitor/main.js'));

    expect($main)
        ->toContain('const readerPackageStrategy = {')
        ->and($main)->toContain('maxPackageBytes: 30 * 1024 * 1024')
        ->and($main)->toContain('minDownlinkMbps: 8')
        ->and($main)->toContain('maxRttMs: 250')
        ->and($main)->toContain("blockedNetworkTypes: ['slow-2g', '2g', '3g']")
        ->and($main)->toContain('const shouldUseForcePackage = (payload) => {')
        ->and($main)->toContain('if (packageSizeBytes > readerPackageStrategy.maxPackageBytes) {')
        ->and($main)->toContain('payload.forcePackage = Boolean(payload.forcePackage) || shouldUseForcePackage(payload);');
});
