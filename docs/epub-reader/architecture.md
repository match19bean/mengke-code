# EPUB Reader 架構與資料流

狀態：current

本文件描述目前 `epub-reader`（套件）與 Host App（主專案）在 Web 與 Capacitor App 的實際整合架構。

## 系統邊界
- Host App：會員、購買、產品資料、App 專用 API（`/api/v1/app/*`）
- `epub-reader` 套件：閱讀器 API、內容供應、閱讀進度、快取與授權
- Capacitor Shell：登入/書櫃/閱讀器容器、離線快取與同步佇列
- 基礎設施：S3、KMS、CloudFront、Redis

## 核心元件
- Controller
  - 套件：`epub-reader/src/Http/Controllers/EpubReaderController.php`
  - 主專案：`app/Http/Controllers/Platform/EBookController.php`
- Service
  - `epub-reader/src/Services/ReaderPageDataService.php`
  - `epub-reader/src/Services/ReaderManifestService.php`
  - `epub-reader/src/Services/ChunkCacheService.php`
  - `epub-reader/src/Services/DekCacheService.php`
- 前端
  - `resources/js/Pages/Ebook/Reader.vue`
  - `resources/capacitor/main.js`
  - `resources/js/Libs/web_component.js`

## 路由與契約
### Web/API 路由
- Web：`/epub-reader/*`
- API：`/api/v1/epub-reader/*`
- App API：`/api/v1/app/login`、`/api/v1/app/bookshelf`、`/api/v1/app/reader/{id}`

### Authorizer 契約
- `authorizer` 必須實作 `EbookAuthorizerContract`
- 授權入口包含 `canAccess` 與 `canDownload`

## Reader payload 契約（現行重點）
`ReaderPageDataService::build()` 與 `EBookController` 輸出 payload 需保持一致，關鍵欄位如下：
- `copyProtection`
- `captureProtection`
- `chunkRetryPolicy`
- `restoreProgress`
- `prefetch`
- `readerProfile`
- `endpoints`

## Capacitor Shell 與 payload 串接資料流
1. App 進入書籍：`GET /api/v1/app/reader/{productId}`
2. 後端回傳 payload（含 `captureProtection`、`endpoints`）
3. `resources/capacitor/main.js` 將 payload 綁到 `<epub-reader>`
4. Reader 依 `endpoints.apiPaths` 執行 `manifest/chunk/reading/location/highlights`
5. App 透過 `app_sync_queue`/IndexedDB 執行離線回補

## 前端載入策略邊界
1. Vue source 模式：載入 `resources/js/Libs/web_component.js`
2. 預編譯資產模式：直接載入 `public/vendor/epub-reader/epub-reader.es.js` 或 UMD fallback
3. `web_component.js` 不是 Capacitor 內建檔，是否存在取決於是否保留 Vue 原始碼整合

## App Native 防護架構（ReaderShield）
### Android（可實際阻擋）
- Plugin：`android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java`
- 核心：`WindowManager.LayoutParams.FLAG_SECURE`
- 行為：reader view 啟用，離開 reader view 停用

### iOS（偵測與遮罩）
- Plugin：`ios/App/App/Plugins/ReaderShieldPlugin.swift`
- 監聽
  - `UIScreen.capturedDidChangeNotification`
  - `UIApplication.userDidTakeScreenshotNotification`
- 行為
  - 錄影中顯示全螢幕遮罩
  - 截圖觸發提示事件
- 限制：無法阻止截圖動作本身

### JS bridge 事件
- `captureStateChanged`：`{ isCaptured, platform }`
- `screenshotTaken`：`{ platform, ts }`

## 資料模型要點
- `ebooks`：電子書封裝與索引資料
- `ebook_reading_progress`：位置、百分比、設定、劃線
- chunk/dek 快取：Redis + S3 組合策略

## 相關文件
- [operations.md](./operations.md)
- [app-spec.md](./app-spec.md)
- [deployment-runbook.md](./deployment-runbook.md)
