<?php

it('registers reader shield plugin in android main activity', function (): void {
    $mainActivity = file_get_contents(base_path('android/app/src/main/java/today/unlocking/ebook/MainActivity.java'));
    $webView = file_get_contents(base_path('android/app/src/main/java/today/unlocking/ebook/ReaderCapacitorWebView.java'));
    $suppressedActionMode = file_get_contents(base_path('android/app/src/main/java/today/unlocking/ebook/ReaderSuppressedActionMode.java'));
    $layout = file_get_contents(base_path('android/app/src/main/res/layout/capacitor_bridge_layout_main.xml'));

    expect($mainActivity)
        ->toContain('registerPlugin(ReaderShieldPlugin.class)')
        ->and($mainActivity)->toContain('extends BridgeActivity')
        ->and($mainActivity)->toContain('public boolean dispatchTouchEvent(MotionEvent event)')
        ->and($mainActivity)->toContain('onActionModeStarted(ActionMode mode)')
        ->and($mainActivity)->toContain('ReaderSelectionActionModeController.isSelectionMenuSuppressed()')
        ->and($mainActivity)->toContain('public void setSelectionMenuSuppressed(boolean enabled)')
        ->and($mainActivity)->toContain('window.__EPUB_APP_SELECTION_WINDOW_TOUCH_ACTIVE__ = ')
        ->and($mainActivity)->not->toContain('mode.hide(ACTION_MODE_HIDE_DURATION_MS)');

    expect($webView)
        ->toContain('class ReaderCapacitorWebView extends CapacitorWebView')
        ->and($webView)->toContain('public boolean onTouchEvent(MotionEvent event)')
        ->and($webView)->toContain('public ActionMode startActionMode(ActionMode.Callback callback)')
        ->and($webView)->toContain('public ActionMode startActionMode(ActionMode.Callback callback, int type)')
        ->and($webView)->toContain('window.__EPUB_APP_SELECTION_TOUCH_ACTIVE__ = ')
        ->and($webView)->toContain('ReaderSuppressedActionMode.create(getContext(), callback, type)');

    expect($suppressedActionMode)
        ->toContain('class ReaderSuppressedActionMode extends ActionMode')
        ->and($suppressedActionMode)->toContain('callback.onCreateActionMode(actionMode, actionMode.menu)')
        ->and($suppressedActionMode)->toContain('callback.onPrepareActionMode(actionMode, actionMode.menu)')
        ->and($suppressedActionMode)->toContain('callback.onDestroyActionMode(this)');

    expect($layout)
        ->toContain('<today.unlocking.ebook.ReaderCapacitorWebView')
        ->and($layout)->toContain('android:id="@+id/webview"');
});

it('implements android reader shield plugin bridge methods', function (): void {
    $plugin = file_get_contents(base_path('android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java'));
    $controller = file_get_contents(base_path('android/app/src/main/java/today/unlocking/ebook/ReaderSelectionActionModeController.java'));

    expect($plugin)
        ->toContain('@CapacitorPlugin(name = "ReaderShield")')
        ->and($plugin)->toContain('public void setProtectionEnabled(PluginCall call)')
        ->and($plugin)->toContain('public void setSelectionMenuSuppressed(PluginCall call)')
        ->and($plugin)->toContain('public void getProtectionState(PluginCall call)')
        ->and($plugin)->toContain('notifyListeners("captureStateChanged"')
        ->and($plugin)->toContain('payload.put("enabled", enabled)')
        ->and($plugin)->toContain('payload.put("isCaptured"');

    expect($controller)
        ->toContain('class ReaderSelectionActionModeController')
        ->and($controller)->toContain('setSelectionMenuSuppressed')
        ->and($controller)->toContain('isSelectionMenuSuppressed');
});

it('registers ios bridge view controller and reader shield plugin', function (): void {
    $bridgeController = file_get_contents(base_path('ios/App/App/AppBridgeViewController.swift'));
    $storyboard = file_get_contents(base_path('ios/App/App/Base.lproj/Main.storyboard'));
    $pbxproj = file_get_contents(base_path('ios/App/App.xcodeproj/project.pbxproj'));

    expect($bridgeController)
        ->toContain('class AppBridgeViewController: CAPBridgeViewController')
        ->and($bridgeController)->toContain('registerPluginInstance(ReaderShieldPlugin())')
        ->and($storyboard)->toContain('customClass="AppBridgeViewController"')
        ->and($pbxproj)->toContain('AppBridgeViewController.swift in Sources')
        ->and($pbxproj)->toContain('ReaderShieldPlugin.swift in Sources');
});

it('implements ios reader shield plugin bridge methods and events', function (): void {
    $plugin = file_get_contents(base_path('ios/App/App/Plugins/ReaderShieldPlugin.swift'));

    expect($plugin)
        ->toContain('public let jsName = "ReaderShield"')
        ->and($plugin)->toContain('setProtectionEnabled')
        ->and($plugin)->toContain('getProtectionState')
        ->and($plugin)->toContain('UIScreen.capturedDidChangeNotification')
        ->and($plugin)->toContain('UIApplication.userDidTakeScreenshotNotification')
        ->and($plugin)->toContain('notifyListeners("captureStateChanged"')
        ->and($plugin)->toContain('notifyListeners("screenshotTaken"');
});
