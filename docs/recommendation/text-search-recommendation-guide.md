# 文字搜尋推薦功能指南

> **實作日期**：2026-02-13
> **狀態**：✅ 已完成並通過測試

---

## 概述

文字搜尋推薦功能允許使用者輸入關鍵字（如「智慧手錶」、「運動耳機」），系統將搜尋文字轉換為 1536 維向量，並在 Qdrant 中尋找語意最相關的商品。

**與相似商品推薦的差異：**

- **相似商品**：Product → Vector → Similar Products（需要商品 ID）
- **文字搜尋**：Query Text → Vector → Relevant Products（僅需關鍵字）

---

## API 規格

### 端點資訊

```
POST /api/widget/v1/search
```

### 認證方式

需要 JWT Bearer Token（透過 `/api/widget/v1/auth/token` 取得）

### Request Body

```json
{
  "query": "智慧手錶",
  "limit": 5
}
```

| 參數      | 類型      | 必填 | 說明     | 限制        |
|---------|---------|----|--------|-----------|
| `query` | string  | ✅  | 搜尋關鍵字  | 1-200 字元  |
| `limit` | integer | ❌  | 回傳商品數量 | 1-20，預設 5 |

### Response (Success)

```json
{
  "success": true,
  "data": {
    "products": [
      {
        "external_id": "PROD_001",
        "name": "Apple Watch Series 9",
        "description": "最新智慧手錶...",
        "price": 12900,
        "currency": "TWD",
        "image_url": "https://...",
        "product_url": "https://...",
        "similarity_score": 0.8765
      }
    ]
  },
  "meta": {
    "query": "智慧手錶",
    "total": 5,
    "limit": 5
  }
}
```

### Response (Error)

```json
{
  "success": false,
  "error": "search_failed",
  "message": "無法完成搜尋"
}
```

**HTTP 狀態碼：**

- `200` — 成功
- `401` — Token 無效或過期
- `422` — 驗證錯誤（query 為空或超過 200 字元）
- `503` — 服務暫時不可用（OpenAI API 或 Qdrant 錯誤）

---

## 技術架構

### 核心元件

1. **SearchProductsByTextRequest** — 驗證輸入
    - 檔案：`app/Http/Requests/Api/Merchant/SearchProductsByTextRequest.php`
    - 驗證規則：`query`（必填、1-200 字元）、`limit`（可選、1-20）

2. **SearchProductsByTextAction** — 核心業務邏輯
    - 檔案：`app/Actions/Merchants/SearchProductsByTextAction.php`
    - 依賴：`EmbeddingService`、`QdrantService`
    - 流程：
        1. `EmbeddingService::generateEmbedding($query)` → 1536 維向量
        2. `QdrantService::search("merchant_{$merchantId}", $vector, $limit)` → 結果

3. **SimilarProductsController::searchByText()** — API 控制器
    - 檔案：`app/Http/Controllers/Api/Merchant/SimilarProductsController.php`
    - 負責：JWT 驗證、呼叫 Action、格式化回應

### 資料流程

```
使用者輸入「智慧手錶」
    ↓
POST /api/widget/v1/search + JWT Token
    ↓
SearchProductsByTextRequest 驗證
    ↓
SearchProductsByTextAction::execute()
    ↓
EmbeddingService::generateEmbedding("智慧手錶")
    ↓ (呼叫 OpenAI text-embedding-3-small)
[0.123, -0.456, ..., 0.789] (1536 維)
    ↓
QdrantService::search("merchant_123", $vector, 5)
    ↓ (Cosine Similarity 搜尋)
回傳前 5 名最相關商品
    ↓
格式化為 JSON Response
```

---

## 成本與效能

### OpenAI Embedding 成本

- **模型**：`text-embedding-3-small`
- **維度**：1536
- **計價**：$0.020 / 1M tokens
- **單次搜尋成本**：約 $0.000004（假設 20 tokens）

### Rate Limiting

- **端點**：`throttle:widget-search`
- **限制**：30 次/分鐘（每 Merchant）
- **設定檔**：`config/widget.php` → `rate_limits.search`

### 效能指標

- **Embedding 延遲**：~50-200ms（OpenAI API）
- **Qdrant 搜尋**：~5-20ms
- **總回應時間**：~100-300ms

---

## 測試覆蓋

### 測試檔案

`tests/Feature/SearchProductsByTextTest.php`

### 測試案例（7 tests, 23 assertions）

1. ✅ 成功取得搜尋推薦商品
2. ✅ `query` 為空時回傳 422 驗證錯誤
3. ✅ `query` 超過 200 字元時回傳 422
4. ✅ 無 JWT token 時回傳 401
5. ✅ OpenAI API 失敗時回傳 503
6. ✅ 回傳結果包含 `meta.query` 而非 `meta.product_id`
7. ✅ `limit` 參數正確限制回傳數量

### 執行測試

```bash
./vendor/bin/sail artisan test --compact --filter=SearchProductsByText
```

---

## Widget Demo 整合

### Demo 頁面

**URL**：`GET /widget/demo`（需登入）

**新增功能：**

1. **API 模式選擇器** — 切換「相似商品推薦」/「文字搜尋推薦」
2. **搜尋文字輸入欄** — 輸入關鍵字（最多 200 字元）
3. **動態欄位切換** — 選擇文字搜尋時自動隱藏 Product ID 欄位
4. **Direct API 呼叫** — 支援兩種模式的 API 測試

### 使用限制

⚠️ **Widget iframe 嵌入僅支援相似商品模式**

**原因：**

- `loader.js` 和 `bundle.js` 目前只設計處理 `productId` 參數
- 需修改前端 Widget 才能支援 `searchQuery` 模式

**解決方案：**

- 文字搜尋僅透過「直接呼叫 API」按鈕測試
- Widget iframe 模式選擇文字搜尋時會提示錯誤訊息

---

## API 呼叫記錄

### 記錄機制

所有 `/api/widget/v1/search` 呼叫都會自動記錄到 `merchant_api_logs` 資料表。

### 記錄內容

| 欄位                    | 說明         |
|-----------------------|------------|
| `merchant_id`         | 商家 ID      |
| `merchant_api_key_id` | API Key ID |
| `endpoint`            | `search`   |
| `status_code`         | HTTP 狀態碼   |
| `response_time_ms`    | 回應時間（毫秒）   |
| `ip_address`          | 來源 IP      |
| `created_at`          | 呼叫時間       |

### Filament 後台查看

**路徑：** Merchant 資源 → 「API 呼叫次數」欄位

顯示該商家所有 Widget API 呼叫總次數（包含 auth/token、similar、search）。

---

## 使用範例

### JavaScript 範例

```javascript
// 1. 取得 JWT Token
const tokenResponse = await fetch('/api/widget/v1/auth/token', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ public_key: 'pk_xxxxx' }),
});
const { token } = await tokenResponse.json();

// 2. 呼叫文字搜尋 API
const searchResponse = await fetch('/api/widget/v1/search', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
    },
    body: JSON.stringify({
        query: '智慧手錶',
        limit: 5,
    }),
});

const data = await searchResponse.json();
console.log(data.data.products); // 推薦商品陣列
```

### PHP 範例（Tinker）

```php
use App\Models\Merchant;
use App\Actions\Merchants\SearchProductsByTextAction;

$merchant = Merchant::find(1);
$action = app(SearchProductsByTextAction::class);

$results = $action->execute($merchant, '智慧手錶', 5);
// 回傳 Qdrant 原始結果陣列
```

---

## 故障排除

### 常見問題

**Q: 回傳 503 "search_failed" 錯誤**

- 檢查 OpenAI API Key 是否有效（`.env` → `PRISM_PROVIDER_OPENAI_API_KEY`）
- 檢查 Qdrant 服務是否正常運行（`docker ps | grep qdrant`）
- 查看 Laravel logs：`./vendor/bin/sail artisan log:show`

**Q: 搜尋結果為空陣列**

- 確認 Merchant 的商品已經完成 embedding（`embedded_at` 不為 null）
- 檢查 Qdrant collection 是否存在：`merchant_{merchant_id}`
- 嘗試降低相似度門檻或增加 `limit` 值

**Q: Rate Limit 錯誤（429）**

- 預設限制 30 次/分鐘
- 可在 `config/widget.php` 調整 `rate_limits.search` 值
- 執行 `optimize:clear` 清除快取

---

## 未來擴充方向

### 1. Widget iframe 支援文字搜尋

**需修改：**

- `resources/widget/loader.js` — 接受 `searchQuery` 參數
- `resources/widget/bundle.js` — 判斷呼叫 `/search` 或 `/similar`

**範例架構：**

```javascript
// loader.js
const params = new URLSearchParams({
    pk: publicKey,
    mode: 'search', // or 'similar'
    q: searchQuery, // 新增
    pid: productId, // 可選
    // ...
});

// bundle.js
const mode = params.get('mode');
if (mode === 'search') {
    await fetchSearchProducts(params.get('q'));
} else {
    await fetchSimilarProducts(params.get('pid'));
}
```

### 2. 搜尋歷史與熱門關鍵字

- 記錄搜尋關鍵字到 `widget_search_queries` 表
- 後台顯示熱門搜尋詞
- 提供「搜尋建議」API

### 3. 個人化搜尋

- 結合使用者瀏覽/購買歷史
- 調整向量搜尋權重
- 實作 Hybrid Search（向量 + 關鍵字過濾）

---

## 相關文件

- [embedding-foundations-guide.md](./embedding-foundations-guide.md) — Embedding 基礎原理
- [similarity-score-guide.md](./similarity-score-guide.md) — 相似度分數說明
- [embedding-cost-and-api-guide.md](./embedding-cost-and-api-guide.md) — 成本分析

---

**文件維護者**：開發團隊
**最後更新**：2026-02-13
