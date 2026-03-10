# EPUB Reader 文件入口

狀態：current

本目錄為 EPUB Reader 與 App（Capacitor）整合的唯一主線文件，內容已對齊目前程式實作。

## 文件總覽（12 份）
### Current（9）
- [architecture.md](./architecture.md) - 架構、資料流、API 與 payload 契約
- [operations.md](./operations.md) - 安裝、同步、Capacitor 導入與維運 SOP
- [capacitor-starter.md](./capacitor-starter.md) - 主專案 Capacitor/Android 自測重發布 SOP
- [testing.md](./testing.md) - 測試矩陣、可重跑指令與驗收基準
- [roadmap.md](./roadmap.md) - 現況、分階段待辦與驗收條件
- [app-spec.md](./app-spec.md) - EPUB App 現行規格（可執行版）
- [app-verification-report.md](./app-verification-report.md) - EPUB App 驗證報告（可重跑）
- [deployment-runbook.md](./deployment-runbook.md) - EPUB 部署操作手冊（可重跑）
- [deployment-verification.md](./deployment-verification.md) - EPUB 部署驗證報告（可重跑）

### Reference（2）
- [PATCHLOG.md](./PATCHLOG.md) - Patch 變更紀錄與回滾參考
- [optimization-plan.md](./optimization-plan.md) - 歷史優化封存（archived）

### Index（1）
- `README.md`（本檔）

## 快速導覽
### 核心維運
1. [operations.md#快速任務索引](./operations.md#快速任務索引)
2. [operations.md#安裝與本地設定](./operations.md#安裝與本地設定)
3. [capacitor-starter.md](./capacitor-starter.md)
4. [operations.md#capacitor-starter-與-native-stubs-流程](./operations.md#capacitor-starter-與-native-stubs-流程)
5. [operations.md#web_componentjs-來源與新專案可用條件](./operations.md#web_componentjs-來源與新專案可用條件)
6. [operations.md#無-web_componentjs-時的-direct-bundle-方案](./operations.md#無-web_componentjs-時的-direct-bundle-方案)

### App / Capacitor
1. [app-spec.md#reader-only-防截圖錄影行為規格](./app-spec.md#reader-only-防截圖錄影行為規格)
2. [app-spec.md#readershield-plugin-介面契約](./app-spec.md#readershield-plugin-介面契約)
3. [capacitor-starter.md#android-自測版重發布模擬器](./capacitor-starter.md#android-自測版重發布模擬器)
4. [app-verification-report.md](./app-verification-report.md)
5. [testing.md#手動裝置驗收reader-only-防護](./testing.md#手動裝置驗收reader-only-防護)

### EPUB 部署
1. [deployment-runbook.md](./deployment-runbook.md)
2. [deployment-runbook.md#ebook-檔案狀態修復流程](./deployment-runbook.md#ebook-檔案狀態修復流程)
3. [deployment-verification.md](./deployment-verification.md)
4. [deployment-verification.md#資料一致性檢查矩陣](./deployment-verification.md#資料一致性檢查矩陣)

### 產品規劃
1. [roadmap.md](./roadmap.md)
2. [roadmap.md#分階段路線圖](./roadmap.md#分階段路線圖)

## 對外推廣：內容保護與安全機制（主管/銷售版）
### A. 商務價值摘要
1. 平台內建複製防護（右鍵/快捷鍵攔截）與閱讀資料加密鏈路。
2. App 可在閱讀器畫面啟用擷取保護，降低一般截圖錄影外流風險。
3. 保護策略可由後端 payload 下發（可配置、可灰度）。

### B. 防盜版實作項目（商務摘要 + 技術對照）
1. Web copy 防護（`copyProtection`）：
   - 攔截 `contextmenu`、`copy/cut/paste`、`Ctrl/Cmd + C/X/V`
   - 可配置節流提示：`EPUB_READER_COPY_PROTECTION_NOTIFY_THROTTLE_MS`
2. App capture 防護（`captureProtection`）：
   - Android：`FLAG_SECURE` 阻擋截圖/錄影
   - iOS：錄影偵測遮罩、截圖事件提示（無法阻止截圖行為本身）
3. 動態可追溯浮水印（`watermarkProtection`）：
   - 預設格式：`UID:{userHash} SID:{sessionFragment} T:{timestampBucket} PID:{productId} · {marker} · #{n}`
   - 可在「沒有原始 token 或 session id」時，先用 `UID` 反查帳號，再用 `T + PID` 對 access log 縮小事件範圍
4. 截圖追查範例（僅有浮水印字串）：
   - 範例：`UID:0B14A65B4943 SID:6180127F T:19695921 PID:01K84ZAYTNF2240CC2N8BY31KM`
   - 先反查帳號：
     - `./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943`
   - 再還原時間窗（90 秒 bucket）：
     - `./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943 --bucket=19695921 --rotation=90 --pid=01K84ZAYTNF2240CC2N8BY31KM`
   - 最後查 access log：
     - `./vendor/bin/sail logs --since="2026-03-04T14:01:00Z" --until="2026-03-04T14:03:30Z" nginx | rg "01K84ZAYTNF2240CC2N8BY31KM|/epub-reader/"`
5. 對照程式：
   - `epub-reader/src/Services/ReaderPageDataService.php`
   - `app/Console/Commands/EpubReaderWatermarkLookupCommand.php`
   - `epub-reader/resources/js/Pages/Ebook/Reader.vue`
   - `resources/capacitor/main.js`
   - `resources/capacitor/reader-shield.js`
   - `android/app/src/main/java/today/unlocking/ebook/plugins/ReaderShieldPlugin.java`
   - `ios/App/App/Plugins/ReaderShieldPlugin.swift`
6. 詳細操作小抄：`docs/development-cheatsheet.md` 的「EPUB 浮水印判讀與反查」章節

### C. 電子書加解密機制（商務摘要 + 技術對照）
1. 內容封裝採 `AES-256-GCM`。
2. KMS data key + one-time key 流程降低金鑰暴露風險。
3. 內容供應以 manifest/chunk 為主，支援授權與快取控制。
4. 對照程式：
   - `epub-reader/src/Services/EpubEncryptor.php`
   - `epub-reader/src/Services/ReaderAccessTokenService.php`
   - `epub-reader/src/Http/Controllers/EpubReaderController.php`

### D. 風險邊界
1. 防護目標是「提高外流成本」，不是絕對防護。
2. 無法防止外部相機拍攝。
3. iOS 無法阻止截圖行為，只能偵測後提示。

## 更新依據
- 已對齊截至 2026-03-04 的程式狀態（含 ReaderShield、captureProtection、Capacitor starter、EPUB 部署 runbook 整併）。
