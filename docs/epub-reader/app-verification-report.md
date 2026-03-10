# EPUB App 驗證報告（Current）

狀態：current
驗證日期：2026-03-04
範圍：Reader payload、Capacitor shell、ReaderShield bridge、starter 發布流程

## 1. 執行摘要
- 自動化驗證：通過
- 建置驗證：通過
- 裝置手測：需人工執行（Android/iOS）

## 2. 驗證環境
- 專案：`/home/cptw/aitehub`
- 執行方式：Sail-first
- 主要模組：
  - `resources/capacitor/main.js`
  - `resources/capacitor/reader-shield.js`
  - `android/.../ReaderShieldPlugin.java`
  - `ios/.../ReaderShieldPlugin.swift`
  - `epub-reader` starter stubs

## 3. 已執行命令與結果
### 3.1 主專案測試
```bash
./vendor/bin/sail artisan test --compact \
  tests/Unit/Epub/ReaderPageDataServiceTest.php \
  tests/Unit/EpubReaderEndpointJoinTest.php \
  tests/Unit/Capacitor/ReaderShieldIntegrationTest.php \
  tests/Unit/Capacitor/ReaderShieldNativeBridgeTest.php
```
結果：`14 passed (98 assertions)`

### 3.2 套件測試（starter 發布）
```bash
./vendor/bin/sail bash -lc 'cd epub-reader && vendor/bin/pest \
  tests/Feature/InstallEpubReaderCommandTest.php \
  tests/Feature/CapacitorStarterPublishTest.php --compact'
```
結果：`6 passed (28 assertions)`

### 3.3 Build 驗證
```bash
./vendor/bin/sail pnpm run build
```
結果：成功（含 postbuild `scripts/capacitor-copy-index.mjs`）

## 4. 驗證覆蓋項目
- `captureProtection` payload 欄位存在且 shape 正確
- Reader endpoint 組裝包含 `endpoints` + `apiPaths`
- App shell 含 ReaderShield 控制器與事件處理
- `#capture-shield` 節點存在
- Android/iOS plugin bridge 方法與事件名稱正確
- `epub-reader-capacitor-stubs` 可發布完整 starter 檔案

## 5. 手動裝置驗證清單（待執行）
### Android
- [ ] reader 畫面截圖受阻
- [ ] reader 畫面錄影受阻或內容不可見
- [ ] 非 reader 畫面可正常截圖

### iOS
- [ ] 錄影中 reader 顯示遮罩
- [ ] 停止錄影後恢復內容
- [ ] 截圖觸發提示
- [ ] 非 reader 畫面不顯示保護遮罩

## 6. 已知限制與判定
1. iOS 無法阻止截圖行為：屬平台限制，非實作缺陷。
2. 外部相機拍攝不可防：屬防護邊界外。
3. reader-only 依賴 view 切換：離開 reader 路徑需持續回歸。

## 7. 回歸建議（每次 release 前）
1. 先跑第 3 節命令。
2. 再跑裝置手測清單。
3. 若改動 starter，再補跑 package 測試。
4. 若涉及排程/修復流程，同步跑 [deployment-verification.md](./deployment-verification.md) 驗證矩陣。

## 8. 相關文件
- [app-spec.md](./app-spec.md)
- [testing.md](./testing.md)
- [operations.md](./operations.md)
- [deployment-verification.md](./deployment-verification.md)
