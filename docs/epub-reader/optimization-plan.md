# EPUB Reader Optimization Plan

狀態：archived

> Last reviewed: 2026-03-04
> 本文件僅保留歷史背景，不作為現行執行基準。

## Archived Notice
本檔是歷史封存。現行請看：
- [roadmap.md](./roadmap.md)
- [app-spec.md](./app-spec.md)
- [app-verification-report.md](./app-verification-report.md)
- [deployment-runbook.md](./deployment-runbook.md)
- [deployment-verification.md](./deployment-verification.md)

## Historical Context
原始優化波次聚焦：
- Reader payload/API 穩定化
- chunk/dek 快取成本優化
- 前端渲染與同步穩定性
- 離線佇列正確性

## Completed Summary
### P0（Critical）
- Reader dead code cleanup
- 生產 log 清理
- Shadow DOM CSS 載荷縮減
- Sync queue race condition 修復
- Redis stats 寫入放大降低

### P1（Significant）
- DEK + key version 查詢優化
- IndexedDB sync queue update path 優化
- Chunk cache indexing 簡化
- Atomic counter metrics
- one-time key TTL 調整

### P2（Enhancements）
- SW 離線策略確認
- prefetch map cap / queue cap
- manifest cache-control 可配置
- Accessibility backlog 轉移至 `roadmap.md`

## Why Keep This File
- 保存架構決策脈絡
- 保留成本/效能討論參照
- 提供歷史回滾上下文

## Current Guidance
1. 先在 [roadmap.md](./roadmap.md) 確認當前範圍。
2. 執行步驟以 [operations.md](./operations.md) 與 [deployment-runbook.md](./deployment-runbook.md) 為準。
3. 驗證結果以 [app-verification-report.md](./app-verification-report.md) 與 [deployment-verification.md](./deployment-verification.md) 為準。
