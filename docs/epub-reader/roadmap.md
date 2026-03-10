# EPUB Reader 路線圖

狀態：current

本文件只保留「目前未落地」的後續項目；已完成項目僅列於現況摘要，不再放入 future backlog。

## 現況摘要（截至 2026-03-04）
已落地：
- `captureProtection` payload 串接（後端 -> Web/App）
- ReaderShield plugin（Android/iOS）與 reader-only 啟停
- Capacitor starter 發布 tag：`epub-reader-capacitor-stubs`
- `docs/epub-reader` 完整 IA 整併（含 deployment runbook / verification）

主要風險：
- iOS 截圖不可阻止（僅能提示）
- native-stubs 仍需人工套用
- 無 `web_component.js` 專案仍需手動採 direct bundle 模式

## 分階段路線圖
### Phase 0：穩定性與回歸節奏
對應程式現況：
- 已有 payload/bridge 測試，但裝置手測紀錄仍分散

待辦：
- 建立固定 release 前 Android/iOS 手測節奏與紀錄範本

可驗收條件：
- 每次 ReaderShield 相關改動都附手測記錄（裝置、版本、結果）
- `testing.md` 的最小測試組合可在單次流程跑完

### Phase 1：Capacitor starter 開發者體驗
對應程式現況：
- `epub-reader:install --capacitor-stubs` 已可發布 starter
- `web_component.js` 有來源說明，但 direct bundle 仍需手動調整

待辦：
- 提供 starter 的 direct bundle 預設範本（不依賴 `web_component.js`）
- 降低 native-stubs 手動合併成本

可驗收條件：
- 新專案不複製 `resources/js/Libs/web_component.js` 也可啟動 reader
- starter 文件與實際命令完全一致

### Phase 2：防護觀測與診斷
對應程式現況：
- Reader-only 防護已落地
- 尚未提供事件觀測鏈路

待辦：
- 加入可選事件上報（截圖/錄影偵測統計）
- 建立開發環境診斷頁（顯示保護啟用狀態）

可驗收條件：
- 事件上報不影響閱讀主流程與效能
- 可定位「保護未啟用」的具體原因（payload、view、plugin）

### Phase 3：長期產品化
對應程式現況：
- 核心流程可用，文件與部署 SOP 已整併

待辦：
- 補強 Accessibility（ARIA 與操作性）
- 強化大檔/弱網路效能回歸
- 標準化 App 回歸測試流程

可驗收條件：
- 大檔、弱網路、離線重連情境可重現且可追溯
- 版本釋出前有固定回歸清單與結果留存

## 里程碑指標
- 授權正確率
- App Reader 保護啟用成功率
- 離線同步成功率
- 發布前測試綠燈率

## 相關文件
- [architecture.md](./architecture.md)
- [operations.md](./operations.md)
- [testing.md](./testing.md)
- [deployment-runbook.md](./deployment-runbook.md)
- [deployment-verification.md](./deployment-verification.md)
