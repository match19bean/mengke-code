# Merchant 資料遷移指南

> **文件定位**：將 Merchant 資料（MySQL + Qdrant）從來源環境遷移到目標環境。  
> **資料日期**：2026-02-09（流程與示例數值）

---

## 1. 遷移範圍

遷移工具會處理以下資料：

- `merchants`
- `merchant_products`（含 `qdrant_point_id`）
- `merchant_api_keys`
- Qdrant collection（`merchant_{id}`）

---

## 2. 標準流程（4 步驟）

### 步驟 1：來源環境匯出

```bash
./vendor/bin/sail artisan merchant:export
./vendor/bin/sail artisan merchant:export 1
./vendor/bin/sail artisan merchant:export --output=cptw-production
```

輸出位置：`storage/app/exports/merchant-export-{timestamp}.json`

### 步驟 2：傳輸匯出檔

```bash
# 範例：SCP
scp merchant-export-*.json user@prod-server:/path/to/laravel/storage/app/exports/
```

### 步驟 3：目標環境匯入

先做 DRY RUN：

```bash
./vendor/bin/sail artisan merchant:import merchant-export-20260209182631.json --dry-run
```

再做正式匯入：

```bash
./vendor/bin/sail artisan merchant:import merchant-export-20260209182631.json
# 或跳過既有
./vendor/bin/sail artisan merchant:import merchant-export-20260209182631.json --skip-existing
```

### 步驟 4：驗證

```bash
./vendor/bin/sail artisan merchant:verify
./vendor/bin/sail artisan merchant:verify 1
```

---

## 3. 注意事項

1. 匯入時不保留來源資料庫主鍵 ID。
2. `qdrant_point_id` 會在匯入流程中重建映射。
3. 覆蓋模式下，既有同 slug 商家資料會被替換。
4. 若中途中斷，先執行驗證再決定是否清理重跑。

---

## 4. 快速操作附錄（Cheatsheet）

### 4.1 一次看完的最短指令流

```bash
# 來源
./vendor/bin/sail artisan merchant:export 1

# 目標（預覽）
./vendor/bin/sail artisan merchant:import merchant-export-*.json --dry-run

# 目標（正式）
./vendor/bin/sail artisan merchant:import merchant-export-*.json

# 驗證
./vendor/bin/sail artisan merchant:verify 1
```

### 4.2 常用維修指令

```bash
# 重建 MySQL ↔ Qdrant 關聯
./vendor/bin/sail artisan merchant:repair-qdrant-links 1
```

### 4.3 快速除錯

```bash
# 檢查匯出檔
ls -lh storage/app/exports/
jq '.merchants[0].merchant.name' storage/app/exports/merchant-export-*.json

# 檢查 Qdrant collection（容器內網路）
curl http://qdrant:6333/collections | jq '.result.collections[].name'

# 檢查資料一致性
./vendor/bin/sail artisan tinker --execute="App\\Models\\MerchantProduct::whereNull('qdrant_point_id')->count();"
```

---

## 5. 緊急修復

### 場景 1：匯入後發現商家資料錯誤

```bash
./vendor/bin/sail artisan tinker --execute="App\\Models\\Merchant::where('slug', 'cptw')->delete();"
./vendor/bin/sail artisan tinker --execute="app(App\\Services\\QdrantService::class)->deleteCollection('merchant_1');"
./vendor/bin/sail artisan merchant:import file.json
```

### 場景 2：Qdrant points 與 MySQL 不一致

```bash
./vendor/bin/sail artisan merchant:repair-qdrant-links 1
./vendor/bin/sail artisan merchant:verify 1
```

### 場景 3：匯入卡住或中斷

1. 先用 `merchant:verify` 盤點已完成部分。
2. 清理不完整商家資料後再重跑匯入。

---

## 6. FAQ

### Q1：匯出檔案很大正常嗎？

正常，因為包含完整向量資料（1536 維）。

### Q2：可做增量匯入嗎？

目前流程以整體匯入與重建為主，未提供完整增量模式。

### Q3：如何快速確認遷移成功？

至少確認三件事：

1. `merchant:verify` 無錯誤
2. 目標商家商品數正確
3. Qdrant collection points 數量對齊

---

## 7. 相關文件

- [qdrant-getting-started.md](./qdrant-getting-started.md)
- [recommendation-service-flow-guide.md](./recommendation-service-flow-guide.md)
- [semantic-recommendation-widget.md](./semantic-recommendation-widget.md)
