# Recommendation 文件總覽

> `docs/recommendation` 已重整為單一主題主檔，避免重複內容。  
> **更新日期**：2026-03-02

---

## API 端點總覽

### 1. 相似商品推薦（Product-to-Product）

- **端點**：`POST /api/widget/v1/similar`
- **用途**：給定商品 ID，回傳語意相似商品
- **權杖**：`widget_read`（`widget:read` scope）

### 2. 文字搜尋推薦（Query-to-Product）

- **端點**：`POST /api/widget/v1/search`
- **用途**：給定搜尋文字，回傳語意最相關商品
- **權杖**：`widget_read`（`widget:read` scope）

### 3. 商品寫入與向量建立（Catalog Write + Embedding）✨ NEW

- **Server Token 端點**：`POST /api/widget/v1/auth/server-token`
- **單筆 Upsert**：`POST /api/widget/v1/products/upsert`
- **批次 Upsert**：`POST /api/widget/v1/products/batch-upsert`
- **Embedding 狀態查詢**：`GET /api/widget/v1/products/{external_id}/embedding-status`
- **權杖**：`server_write`（`catalog:write` scope）

### 4. API 呼叫記錄

- **資料表**：`merchant_api_logs`
- **記錄範圍**：所有 Widget API（`auth/token`、`auth/server-token` 除外）

---

## 商品寫入 API 規格（NEW）

### 認證流程

1. 先呼叫 `POST /api/widget/v1/auth/server-token` 取得 `server_write` token。
2. 帶 `Authorization: Bearer <token>` 呼叫商品寫入端點。
3. 寫入後用 `embedding-status` 輪詢狀態，待 `completed` 後可被 `similar/search` 查詢。

---

### A. 取得伺服器寫入 Token

`POST /api/widget/v1/auth/server-token`

#### Request

```json
{
  "public_key": "pk_xxxxxxxxxxxxx",
  "secret_key": "sk_xxxxxxxxxxxxx"
}
```

#### Success Response

```json
{
  "success": true,
  "token": "<jwt>",
  "expires_in": 3600,
  "meta": {
    "request_id": "9c1a9a8d-8bf0-4b6c-8a5e-0e8c8d7d72d5"
  }
}
```

#### Error Codes

- `invalid_key`
- `invalid_secret`
- `key_expired`
- `key_scope_forbidden`
- `validation_failed`

---

### B. 單筆商品 Upsert

`POST /api/widget/v1/products/upsert`

#### Request

```json
{
  "external_id": "SKU_1001",
  "title": "智慧手錶",
  "description": "旗艦款式",
  "url": "https://merchant.example.com/products/sku-1001",
  "image_url": "https://cdn.merchant.example.com/sku-1001.jpg",
  "price": 12900,
  "category": "wearables",
  "attributes": {
    "color": "black",
    "size": "M"
  }
}
```

#### 欄位限制

- `external_id`：required, string, max 255
- `title`：required, string, max 255
- `description`：nullable, string, max 5000
- `url`：required, valid URL, max 2083
- `image_url`：nullable, valid URL, max 2083
- `price`：nullable, integer, min 0
- `category`：nullable, string, max 255
- `attributes`：nullable, JSON object

#### Success Response（固定 `202 Accepted`）

```json
{
  "success": true,
  "data": {
    "external_id": "SKU_1001",
    "embedding_status": "pending"
  },
  "meta": {
    "accepted": 1,
    "request_id": "9c1a9a8d-8bf0-4b6c-8a5e-0e8c8d7d72d5"
  }
}
```

#### Error Codes

- `validation_failed`
- `product_limit_exceeded`
- `embedding_enqueue_failed`
- `quota_exceeded`

---

### C. 批次商品 Upsert

`POST /api/widget/v1/products/batch-upsert`

#### Request

```json
{
  "items": [
    {
      "external_id": "SKU_1001",
      "title": "智慧手錶",
      "url": "https://merchant.example.com/products/sku-1001"
    },
    {
      "external_id": "SKU_1002",
      "url": "https://merchant.example.com/products/sku-1002"
    }
  ]
}
```

#### 限制

- `items`：1~100 筆
- 採 **部分成功**：單筆驗證失敗不會阻擋其他合法資料入列

#### Success Response（固定 `202 Accepted`）

```json
{
  "success": true,
  "data": {
    "accepted": [
      {
        "index": 0,
        "external_id": "SKU_1001",
        "embedding_status": "pending"
      }
    ],
    "failed": [
      {
        "index": 1,
        "error": "validation_failed",
        "errors": {
          "title": ["The title field is required."]
        }
      }
    ]
  },
  "meta": {
    "summary": {
      "total": 2,
      "accepted": 1,
      "failed": 1
    },
    "request_id": "9c1a9a8d-8bf0-4b6c-8a5e-0e8c8d7d72d5"
  }
}
```

#### Error Codes

- `validation_failed`（例如 `items` > 100）
- `quota_exceeded`

---

### D. Embedding 狀態查詢（Polling）

`GET /api/widget/v1/products/{external_id}/embedding-status`

#### Success Response

```json
{
  "success": true,
  "data": {
    "external_id": "SKU_1001",
    "embedding_status": "completed",
    "embedding_requested_at": "2026-03-02T15:40:00+00:00",
    "embedded_at": "2026-03-02T15:40:02+00:00",
    "embedding_failed_at": null,
    "embedding_error": null
  },
  "meta": {
    "request_id": "9c1a9a8d-8bf0-4b6c-8a5e-0e8c8d7d72d5"
  }
}
```

#### `embedding_status` 值

- `pending`
- `processing`
- `completed`
- `failed`

#### Error Codes

- `product_not_found`
- `quota_exceeded`

---

## 實作行為與預設

- 寫入模式：`upsert`（同 `merchant_id + external_id` 更新）
- 向量建立：非同步 Queue（`redis-long-running` / `long-running-queue`）
- 向量文字來源固定：`title + description + category`
- 每次 upsert 會重排 embedding：狀態先進入 `pending`
- 本階段只提供 polling，不提供 webhook
- 寫入 API 會消耗既有 monthly API quota
- `auth/server-token` 使用獨立 rate limiter（`widget-server-token`）
- 每次請求都會回傳 `X-Request-ID`，且寫入 API 會在 `meta.request_id` 回傳追蹤碼

---

## 文件地圖

1. [embedding-foundations-guide.md](./embedding-foundations-guide.md)
2. [embedding-cost-and-api-guide.md](./embedding-cost-and-api-guide.md)
3. [similarity-score-guide.md](./similarity-score-guide.md)
4. [text-search-recommendation-guide.md](./text-search-recommendation-guide.md)
5. [merchant-migration-guide.md](./merchant-migration-guide.md)
6. [qdrant-getting-started.md](./qdrant-getting-started.md)
7. [recommendation-service-flow-guide.md](./recommendation-service-flow-guide.md)
8. [semantic-recommendation-widget.md](./semantic-recommendation-widget.md)
9. [subscription-plan-guide.md](./subscription-plan-guide.md)
