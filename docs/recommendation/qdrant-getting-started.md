# Qdrant 向量資料庫快速入門

> **文件定位**：本機啟動 Qdrant、驗證連線、使用 `QdrantService` 進行基本操作。  
> **更新日期**：2026-02-11

---

## 1. 前置條件

- 已完成 [../development-workflow-guide.md](../development-workflow-guide.md)
- Sail 可正常啟動
- `.env` 已配置 Qdrant 連線資訊

建議變數：

```bash
QDRANT_HOST=http://qdrant:6333
QDRANT_API_KEY=
FORWARD_QDRANT_PORT=36333
```

---

## 2. 啟動與健康檢查

```bash
./vendor/bin/sail up -d
curl -s http://localhost:36333/collections | jq .
```

預期包含：`"status": "ok"`

---

## 3. 專案配置位置

| 項目           | 位置                             | 說明                                 |
| -------------- | -------------------------------- | ------------------------------------ |
| Qdrant 服務    | `docker-compose.yml`             | 本機容器與 port mapping              |
| Qdrant 連線    | 套件配置 `qdrant-laravel`        | host、api_key                        |
| Embedding 維度 | `config/services.php`            | `qdrant.embedding_dimensions = 1536` |
| 實作入口       | `app/Services/QdrantService.php` | 向量操作封裝                         |

---

## 4. 常用操作

### 4.1 建立 Collection

```php
$service->createCollection('merchant_1', 1536);
```

### 4.2 Upsert Points

```php
$service->upsertPoints('merchant_1', [
    ['id' => 1, 'vector' => [...], 'payload' => ['title' => 'A']],
]);
```

### 4.3 相似度搜尋

```php
$service->search('merchant_1', $queryVector, limit: 5);
```

### 4.4 刪除資料

```php
$service->deletePoints('merchant_1', [1, 2]);
$service->deleteCollection('merchant_1');
```

> Qdrant 寫入後可能有短暫索引延遲（常見 ~500ms）。

---

## 5. 測試

```bash
./vendor/bin/sail artisan test --compact --filter=Qdrant
```

---

## 6. Snapshot 匯出/匯入

### 匯出

```bash
./vendor/bin/sail artisan qdrant:snapshot:export merchant_1
```

### 匯入

```bash
./vendor/bin/sail artisan qdrant:snapshot:import merchant_1 /var/www/html/storage/app/qdrant-snapshots/merchant_1.snapshot
```

可選參數依實際命令為準（例如 `--target`、`--host`）。

---

## 7. 常見問題

### Q1：在容器內能連，宿主機不行？

容器內用 `qdrant:6333`；宿主機用 `localhost:36333`。

### Q2：測試時找不到 Qdrant？

確認 Sail 已啟動，且 `.env` 的 `QDRANT_HOST` 指向容器服務名。

### Q3：為什麼搜尋剛寫入資料偶爾找不到？

通常是索引延遲，重試或短暫等待後再查詢。

---

## 8. 相關文件

- [embedding-foundations-guide.md](./embedding-foundations-guide.md)
- [merchant-migration-guide.md](./merchant-migration-guide.md)
- [semantic-recommendation-widget.md](./semantic-recommendation-widget.md)
- [../prism-php-setup.md](../prism-php-setup.md)
