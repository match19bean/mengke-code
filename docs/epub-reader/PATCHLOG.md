# EPUB Reader Patchlog

狀態：current

## 2026-03-04

### Patch: ReaderShield（Android/iOS）與 Reader-only captureProtection 串接
- 範圍：
  - `resources/capacitor/main.js`
  - `resources/capacitor/reader-shield.js`
  - `resources/capacitor/index.html`
  - `android/app/src/main/java/today/unlocking/ebook/MainActivity.java`
  - `android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java`
  - `ios/App/App/AppBridgeViewController.swift`
  - `ios/App/App/Plugins/ReaderShieldPlugin.swift`
- 目的：
  - reader view 啟用防護，離開 reader view 關閉防護（reader-only）
  - Android 啟用 `FLAG_SECURE` 阻擋擷取
  - iOS 監聽錄影/截圖事件並更新前端提示/遮罩
- 驗證：
  - `./vendor/bin/sail artisan test --compact tests/Unit/Capacitor/ReaderShieldIntegrationTest.php tests/Unit/Capacitor/ReaderShieldNativeBridgeTest.php`
- 回滾：
  1. 還原上述 JS/Android/iOS 檔案。
  2. 移除 ReaderShield plugin 註冊。
  3. 重跑相關測試確認舊行為。

### Patch: Capacitor starter 升級（含 `reader-shield.js`）
- 範圍：
  - `epub-reader/stubs/capacitor-starter/resources/capacitor/*`
  - `epub-reader/src/EpubReaderServiceProvider.php`
  - `epub-reader/tests/Feature/CapacitorStarterPublishTest.php`
  - `epub-reader/stubs/capacitor-starter/docs/capacitor-starter.md`
- 目的：
  - `epub-reader-capacitor-stubs` 發布後可直接取得 ReaderShield wrapper 與遮罩 UI
  - 明確要求 native-stubs 手動套用
- 驗證：
  - `./vendor/bin/sail bash -lc 'cd epub-reader && vendor/bin/pest tests/Feature/InstallEpubReaderCommandTest.php tests/Feature/CapacitorStarterPublishTest.php --compact'`
- 回滾：
  1. 還原 stub 與 service provider publish mapping。
  2. 還原 package 測試與文件。

### Patch: 文件 IA 全域整併（app/deployment 全數收斂）
- 範圍：
  - `docs/README.md`
  - `docs/epub-reader/*.md`
  - 刪除舊版 App 規格與驗證報告檔
  - 刪除舊版 deployment 目錄下的 md 檔
- 目的：
  - EPUB 與部署文件統一到 `docs/epub-reader`
  - 新增 `deployment-runbook.md`、`deployment-verification.md`
  - 移除舊路徑與錯鏈，降低雙份維護風險
- 驗證：
  - `docs/epub-reader` 應為 11 份 md（既有 9 + 新增 2）
  - 全 repo 不殘留舊版 App 規格/驗證與 deployment 舊路徑連結
- 回滾：
  1. 還原 `docs/` 變更與刪除檔案。
  2. 恢復舊路徑入口。

## 2026-03-03

### Patch: Engine Adapter + CFI Fallback 統一化
- 範圍：
  - `epub-reader/resources/js/Libs/epub_engine_adapter.js`
  - `epub-reader/resources/js/Composables/useEpubRendition.js`
  - `epub-reader/resources/js/Composables/useReadingProgressRestore.js`
  - `epub-reader/resources/js/Composables/useEpubBookmarks.js`
  - `epub-reader/resources/js/Composables/useEpubSearch.js`
- 參考：
  - `epubjs` release `v0.3.93`：https://github.com/lalalili/epub.js/releases/tag/v0.3.93
- 目的：
  - 建立 `EpubEngineAdapter` 抽象介面
  - 將 CFI 失敗 fallback 統一進 telemetry
- 驗證：
  - 執行 EPUB 相關測試組合
- 回滾：
  1. 還原上述檔案。
  2. 移除 `epub_engine_adapter.js`。

### Patch: `updatePaginatedPage` NaN Guard
- 範圍：`epub-reader/resources/js/Composables/useEpubRendition.js`
- 目的：修復 `start.cfi` 缺失時 `pageNumber` 可能 NaN 的情境
- 驗證：單元測試檢查 guard 關鍵碼存在
- 回滾：還原 `useEpubRendition.js`
