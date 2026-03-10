# EPUB Capacitor Starter（主專案執行版）

狀態：current

本文件是主專案 `aitehub` 的 Capacitor/Android 實作與自測重發布 SOP。  
若你是在維護 starter 模板內容，請改看：
- `epub-reader/stubs/capacitor-starter/docs/capacitor-starter.md`

## 適用範圍
- 主專案實際執行文件：`docs/epub-reader/capacitor-starter.md`（本檔）
- starter stub 來源文件：`epub-reader/stubs/capacitor-starter/docs/capacitor-starter.md`

主專案現況檔案：
- `scripts/app-unlocking-dev.sh`
- `scripts/capacitor-copy-index.mjs`
- `resources/capacitor/index.html`
- `resources/capacitor/main.js`
- `resources/capacitor/reader-shield.js`

注意：
- 主專案目前沒有 `scripts/app-android-debug.sh`、`scripts/app-ios-debug.sh`（這兩個是 starter stub 發布內容，不是主專案既有檔案）。

## 安裝與同步（Sail-first）
初次導入（尚未有 Capacitor）：

```bash
./vendor/bin/sail artisan epub-reader:install --capacitor-stubs --no-interaction
./vendor/bin/sail pnpm add @capacitor/core @capacitor/cli @capacitor/android @capacitor/ios
./vendor/bin/sail npx cap add android
./vendor/bin/sail npx cap add ios
```

既有主專案（本專案常態）：

```bash
./vendor/bin/sail pnpm install
./vendor/bin/sail bash -lc 'pnpm run build'
./vendor/bin/sail npx cap sync android
```

## Android 自測版重發布（模擬器）
### 方案 A（推薦，一鍵流程）

```bash
bash scripts/app-unlocking-dev.sh
```

此腳本會執行：
1. `vendor/bin/sail artisan optimize`
2. `vendor/bin/sail pnpm run build`
3. `vendor/bin/sail npx cap sync android`
4. `cd android && ./gradlew assembleDebug`
5. 安裝 `android/app/build/outputs/apk/debug/unlocking-dev.apk`

### 方案 B（手動）

```bash
./vendor/bin/sail pnpm install
./vendor/bin/sail bash -lc 'pnpm run build'
./vendor/bin/sail npx cap sync android
cd android && ./gradlew assembleDebug
adb install -r android/app/build/outputs/apk/debug/unlocking-dev.apk
```

## ReaderShield 與浮水印確認點
1. 進入 `reader` view：
- Android `FLAG_SECURE` 生效（ReaderShield）
- 浮水印顯示於閱讀畫面
2. 離開 `reader` view：
- 保護關閉
- 浮水印隱藏
3. 基本流程回歸：
- login -> bookshelf -> reader

對照程式：
- `android/app/src/main/java/today/unlocking/ebook/MainActivity.java`
- `android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java`
- `resources/capacitor/main.js`
- `resources/capacitor/reader-shield.js`

## 常見錯誤
### `vite: not found`（在 Sail 內執行 build）
先補齊容器內 Node 依賴：

```bash
./vendor/bin/sail pnpm install
./vendor/bin/sail bash -lc 'pnpm run build'
```

### `ADB_PATH not found`（使用 `scripts/app-unlocking-dev.sh`）
此腳本預設使用 Windows ADB：
- `/mnt/d/AndroidStudio/platform-tools/adb.exe`

可改用環境變數覆蓋：

```bash
ADB_PATH=/path/to/adb bash scripts/app-unlocking-dev.sh
```

## 未上架前限制
- 目前無 keystore，本版只做 debug 自測，不做 Play release signing。
- `android/app/build.gradle` 可先維持 `versionCode 1`、`versionName "1.0"`。

Play 上架前再補：
1. 正式 keystore
2. `signingConfigs.release`
3. `bundleRelease`（AAB）與版本號遞增策略
