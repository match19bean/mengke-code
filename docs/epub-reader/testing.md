# EPUB Reader 測試與驗收

狀態：current

本文件定義 EPUB Reader（Web + Capacitor App）與 EPUB 部署流程的可重跑測試矩陣。

## 測試目標
- 授權邊界正確（`EbookAuthorizerContract`）
- Reader payload 契約穩定
- App Shell 與 ReaderShield bridge 正常
- starter 發布行為與文件一致
- EPUB 檔案修復指令/排程可驗證

## 自動化測試矩陣
### App / Reader payload
- `tests/Unit/Epub/ReaderPageDataServiceTest.php`
- `tests/Unit/EpubReaderEndpointJoinTest.php`
- `tests/Unit/Capacitor/ReaderShieldIntegrationTest.php`
- `tests/Unit/Capacitor/ReaderShieldNativeBridgeTest.php`
- `tests/Feature/Platform/EpubAuthorizationTest.php`
- `tests/Feature/Platform/EpubReaderAssetEndpointsTest.php`

### EPUB 檔案修復流程
- `tests/Feature/EnsureEbookChunksCommandTest.php`
- `tests/Feature/VerifyEbookChunksCommandTest.php`

### 套件（`epub-reader/`）starter 發布
- `epub-reader/tests/Feature/InstallEpubReaderCommandTest.php`
- `epub-reader/tests/Feature/CapacitorStarterPublishTest.php`

## 可重跑指令（Sail-first）
### 主專案：payload + bridge
```bash
./vendor/bin/sail artisan test --compact \
  tests/Unit/Epub/ReaderPageDataServiceTest.php \
  tests/Unit/EpubReaderEndpointJoinTest.php \
  tests/Unit/Capacitor/ReaderShieldIntegrationTest.php \
  tests/Unit/Capacitor/ReaderShieldNativeBridgeTest.php
```

### 主專案：EPUB 修復指令
```bash
./vendor/bin/sail artisan test --compact \
  tests/Feature/EnsureEbookChunksCommandTest.php \
  tests/Feature/VerifyEbookChunksCommandTest.php
```

### 套件：install + starter publish
```bash
./vendor/bin/sail bash -lc 'cd epub-reader && vendor/bin/pest \
  tests/Feature/InstallEpubReaderCommandTest.php \
  tests/Feature/CapacitorStarterPublishTest.php --compact'
```

### Build 檢查
```bash
./vendor/bin/sail pnpm run build
```

## 手動裝置驗收（Reader-only 防護）
### Android
- [ ] reader 畫面截圖受阻（`FLAG_SECURE`）
- [ ] reader 畫面錄影受阻或內容不可見
- [ ] 非 reader 畫面可正常截圖

### iOS
- [ ] 錄影中 reader 顯示遮罩
- [ ] 停止錄影後恢復內容
- [ ] 截圖觸發提示
- [ ] 非 reader 畫面不顯示保護遮罩

## 手動部署驗收（EPUB 檔案狀態修復）
```bash
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --dry-run
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --limit=1
./vendor/bin/sail artisan schedule:list | rg "ensure-ebook-chunks|rebuild-incomplete-ebooks|verify-ebook-chunks"
```

## 驗收指標
- 自動化測試綠燈
- `captureProtection`、`ReaderShield` 事件契約一致
- `epub-reader:install --capacitor-stubs` 可發布完整 starter
- 文件命令可直接重跑，且維持 Sail-first

## 已知限制
- iOS 無法阻止截圖，只能偵測並提示
- 外部裝置拍攝不在防護範圍
- `app:rebuild-incomplete-ebooks` 目前以手動/排程驗證為主

## 相關文件
- [app-spec.md](./app-spec.md)
- [app-verification-report.md](./app-verification-report.md)
- [deployment-verification.md](./deployment-verification.md)
