# EPUB App 規格（Current）

狀態：current

本文件描述目前 `epub-reader + Capacitor` 可直接落地的實作規格，只保留已落地行為。

## 1. 目標與範圍
- 以同一套 EPUB Reader 核心支援 Web 與 App 閱讀流程。
- App shell 提供 `login`、`bookshelf`、`reader` 三頁流程。
- 支援離線快取、同步佇列、Reader-only 擷取防護。

不在本版範圍：
- 後端擷取事件上報 API
- iOS 截圖阻擋（平台限制不可行）

## 2. 主要程式對照
- App shell
  - `resources/capacitor/index.html`
  - `resources/capacitor/main.js`
  - `resources/capacitor/reader-shield.js`
- Reader 頁面
  - `resources/js/Pages/Ebook/Reader.vue`
- 後端 payload
  - `epub-reader/src/Services/ReaderPageDataService.php`
  - `app/Http/Controllers/Platform/EBookController.php`
- Native plugin
  - Android：`android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java`
  - iOS：`ios/App/App/Plugins/ReaderShieldPlugin.swift`

## 3. App 架構與資料流
### 3.1 三頁流程
1. `login`：帳密登入，取得 token
2. `bookshelf`：拉取書單，選書
3. `reader`：載入 reader payload 並掛載 `<epub-reader>`

### 3.2 API 流程
- App API：
  - `POST /api/v1/app/login`
  - `POST /api/v1/app/logout`
  - `GET /api/v1/app/bookshelf`
  - `GET /api/v1/app/reader/{productId}`
- Reader API（由 payload `endpoints.apiPaths` 驅動）：
  - `reading`
  - `location`
  - `highlights`
  - `manifest`
  - `chunk`

## 4. Reader payload 契約（關鍵欄位）
至少包含：
- `copyProtection`
- `captureProtection`
- `chunkRetryPolicy`
- `restoreProgress`
- `prefetch`
- `readerProfile`
- `endpoints`
- `settings`

### 4.1 `captureProtection` 結構
```json
{
  "enabled": true,
  "mode": "strict",
  "readerOnly": true
}
```

來源設定（後端）：
- `reader.capture_protection.enabled`
- `reader.capture_protection.mode`
- `reader.capture_protection.reader_only`

## 5. ReaderShield plugin 介面契約
### 5.1 方法
1. `setProtectionEnabled({ enabled: boolean })`
2. `getProtectionState()`

### 5.2 事件
1. `captureStateChanged`：`{ isCaptured: boolean, platform: "ios" | "android" }`
2. `screenshotTaken`：`{ platform: "ios", ts: number }`

### 5.3 JS wrapper
- `resources/capacitor/reader-shield.js`
- 非 native 平台回傳 fallback，避免 Web 開發流程中斷

## 6. Reader-only 防截圖/錄影行為規格
### 6.1 啟用條件
- 進入 `reader` view 且 `captureProtection.enabled=true`
- 若 `readerOnly=true`，僅 reader view 啟用；其餘 view 停用

### 6.2 Android 行為
- `ReaderShieldPlugin` 透過 `FLAG_SECURE` 啟停保護
- 預期：reader view 中截圖/錄影受阻

### 6.3 iOS 行為
- 錄影狀態改變 -> `captureStateChanged`
- 錄影中顯示全螢幕遮罩 `#capture-shield`
- 截圖事件 -> `screenshotTaken`，顯示警示
- 限制：無法阻止截圖動作

## 7. 離線與同步策略
### 7.1 本地資料
- `localStorage`：token、使用者、書櫃快取、reader 快取
- IndexedDB：`epub-pkg:*`、`epub-key:*`

### 7.2 同步佇列
- `app_sync_queue` 保存待送項目
- 線上時重送，失敗保留並回報狀態
- `online/offline` 事件觸發重送與 UI 更新

## 8. Capacitor starter 規格
- install 命令：`epub-reader:install --capacitor-stubs`
- publish tag：`epub-reader-capacitor-stubs`
- 發布內容包含：
  - `resources/capacitor/main.js`
  - `resources/capacitor/reader-shield.js`
  - `resources/capacitor/index.html`
  - `resources/capacitor/native-stubs/*`

## 9. web_component.js 來源與整合條件
`web_component.js` 非 Capacitor 內建，來源：
- 套件：`epub-reader/resources/js/Libs/web_component.js`
- Host：`resources/js/Libs/web_component.js`

若新專案只使用 `public/vendor/epub-reader/*` 預編譯資產，通常不會有 `resources/js/Libs/web_component.js`。
此情境需改為 direct bundle 載入策略。

## 10. 無 web_component.js 的 direct bundle 規格
1. 移除 `import '@/Libs/web_component.js';`
2. 直接載入 `/vendor/epub-reader/epub-reader.es.js`（或 UMD fallback）
3. 仍使用同一份 payload 契約與 `<epub-reader>` 事件
4. ReaderShield/captureProtection 行為不受影響

## 11. 建置與同步（Sail-first）
```bash
./vendor/bin/sail pnpm run build
./vendor/bin/sail npx cap sync
./vendor/bin/sail artisan epub-reader:install --capacitor-stubs --no-interaction
./vendor/bin/sail artisan vendor:publish --tag=epub-reader-capacitor-stubs
```

## 12. 已知限制
- iOS：截圖不可阻止，只能事件提示
- 外部設備拍攝無法防止
- Reader-only 依賴 view 切換邏輯

## 13. 對應驗證
- [app-verification-report.md](./app-verification-report.md)
- [testing.md](./testing.md)
- [deployment-runbook.md](./deployment-runbook.md)
