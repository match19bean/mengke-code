# EPUB Reader 維運手冊

狀態：current

本文件涵蓋安裝、同步、Capacitor 導入、部署與排查流程。

## 快速任務索引
- 套件安裝：看 [安裝與本地設定](#安裝與本地設定)
- Capacitor starter：看 [Capacitor starter 與 native-stubs 流程](#capacitor-starter-與-native-stubs-流程)
- Android 自測重發布：看 [capacitor-starter.md](./capacitor-starter.md)
- `web_component.js` 來源：看 [web_component.js 來源與新專案可用條件](#web_componentjs-來源與新專案可用條件)
- 無 `web_component.js` 方案：看 [無 web_component.js 時的 direct bundle 方案](#無-web_componentjs-時的-direct-bundle-方案)
- EPUB 部署：看 [deployment-runbook.md](./deployment-runbook.md)

## 安裝與本地設定
```bash
./vendor/bin/sail composer install
./vendor/bin/sail artisan epub-reader:install --no-interaction
./vendor/bin/sail artisan migrate --no-interaction
./vendor/bin/sail artisan route:list | rg epub-reader
```

## 設定重點
- `config/epub-reader.php`
- 必填：`authorizer`、`ebookable_model`（或 `ebookable_query`）
- 保護設定：
  - `reader.copy_protection.*`
  - `reader.capture_protection.*`
- 建議旗標：
  - `epub-reader.security.enforce_authorizer=true`
  - `epub-reader.cache.dek_v2=true`
  - `epub-reader.cache.safe_invalidation=true`

## Capacitor starter 與 native-stubs 流程
### 1) 發布 starter
```bash
./vendor/bin/sail artisan epub-reader:install --capacitor-stubs --no-interaction
# 或單獨發布
./vendor/bin/sail artisan vendor:publish --tag=epub-reader-capacitor-stubs
```

### 2) 基本建置與同步
主專案既有環境（推薦）：

```bash
./vendor/bin/sail pnpm install
./vendor/bin/sail bash -lc 'pnpm run build'
./vendor/bin/sail npx cap sync android
```

初次導入 Capacitor（新專案）：

```bash
./vendor/bin/sail pnpm add @capacitor/core @capacitor/cli @capacitor/android @capacitor/ios
./vendor/bin/sail bash -lc 'pnpm run build'
./vendor/bin/sail npx cap add android
./vendor/bin/sail npx cap add ios
./vendor/bin/sail npx cap sync
```

### 3) 套用 native-stubs（手動）
- `resources/capacitor/native-stubs/android/main/*` -> `android/app/src/main/*`
- `resources/capacitor/native-stubs/android/debug/*` -> `android/app/src/debug/*`
- `resources/capacitor/native-stubs/ios/App/*` -> iOS App target 對應檔案

### 4) ReaderShield 相關檔案
- JS wrapper：`resources/capacitor/reader-shield.js`
- App 控制器：`resources/capacitor/main.js`
- Android plugin：`android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java`
- iOS plugin：`ios/App/App/Plugins/ReaderShieldPlugin.swift`

### 5) 主專案 Android 自測重發布
主專案腳本：
- `scripts/app-unlocking-dev.sh`
- `scripts/capacitor-copy-index.mjs`

執行：

```bash
bash scripts/app-unlocking-dev.sh
```

> `scripts/app-android-debug.sh`、`scripts/app-ios-debug.sh` 是 starter stub 發布內容，不是主專案既有腳本。主專案請使用 `scripts/app-unlocking-dev.sh`。

## web_component.js 來源與新專案可用條件
`web_component.js` 不是 Capacitor 內建檔案，來源是 EPUB Reader 前端原始碼：
- 套件來源：`epub-reader/resources/js/Libs/web_component.js`
- 主專案常見路徑：`resources/js/Libs/web_component.js`

新專案只有在保留 Vue 原始碼整合時才會有此檔（例如發布 `epub-reader-vue` 並納入 host frontend source）。
若新專案僅使用 `public/vendor/epub-reader/*` 預編譯資產，通常不會有 `resources/js/Libs/web_component.js`。

## 無 web_component.js 時的 direct bundle 方案
當專案沒有 `resources/js/Libs/web_component.js`，可改用預編譯 bundle：
1. 在 Capacitor entry（如 `resources/capacitor/main.js`）移除 `import '@/Libs/web_component.js';`
2. 改為載入 `public/vendor/epub-reader/epub-reader.es.js`（優先）或 UMD fallback
3. 保持 `<epub-reader>` payload 與 `endpoints` 契約不變
4. 仍可搭配 `ReaderShield` 與 `captureProtection`

## 套件與主專案同步流程
### 為什麼要同步
- 本專案 `composer.json` 對 `epub-reader` 使用 path repository + `symlink:false`
- 子模組變更不會自動反映到 `vendor/cptw-and-yunwu/epub-reader/`

### 修改類型對應動作
- 改 `epub-reader/src/`、`epub-reader/routes/`、`epub-reader/config/`：
  - `./vendor/bin/sail composer epub:sync-package`
- 改 `epub-reader/resources/js/Components/ElEpubReader.ce.vue`：
  - `./vendor/bin/sail composer epub:sync-component`
- 改 `epub-reader/resources/js/Libs/web_component.js`：
  - `./vendor/bin/sail composer epub:sync-web-component-lib`
- 一次同步常用路徑：
  - `./vendor/bin/sail composer epub:sync-all`

### UMD fallback 資產同步
```bash
./vendor/bin/sail composer epub:build-package
./vendor/bin/sail composer epub:sync-package-assets
# 或
./vendor/bin/sail composer epub:build-and-sync-package-assets
```

### 提交順序（重要）
1. 先提交 `epub-reader` 子模組並 push
2. 再提交主專案（submodule pointer + 同步檔）

## 部署與環境檢查
```bash
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan config:cache
./vendor/bin/sail artisan route:cache
./vendor/bin/sail artisan queue:restart
```

EPUB 檔案狀態修復相關 SOP 請直接使用：
- [deployment-runbook.md](./deployment-runbook.md)
- [deployment-verification.md](./deployment-verification.md)

## 故障排查
- 授權 403：檢查 `authorizer` 實作與購買狀態
- Reader payload 欄位缺失：檢查 `ReaderPageDataService`/`EBookController` 是否同版本
- App 無法啟用擷取防護：檢查 ReaderShield plugin 註冊與 JS bridge 事件
- iOS 截圖仍可發生：屬平台限制，預期行為是事件提示，不是阻斷
- 離線同步異常：檢查 `app_sync_queue`、`epub-pkg:*`、`epub-key:*` IndexedDB 資料
