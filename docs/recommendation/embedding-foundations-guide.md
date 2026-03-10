# Embedding 基礎與向量流程指南

> **文件定位**：說明 Embedding 的核心概念、1536 維向量、Qdrant 儲存結構與推薦基礎流程。  
> **資料日期**：2026-02-09（規格與示例數據）

---

## 1. Embedding 是什麼

Embedding 是把一段文字轉成數字向量，讓系統能用「語義距離」比較商品內容是否相近。

- 模型：`text-embedding-3-small`
- 輸出：1536 維浮點數向量
- 典型用途：相似商品推薦、語義搜尋、跨語言語義比對

---

## 2. 1536 維向量的直覺

維度可以理解成「描述語義位置需要多少個座標」。

- 2D：`(x, y)`
- 3D：`(x, y, z)`
- 1536D：`[v1, v2, ..., v1536]`

```text
A: "Apple MacBook Pro 14吋 M3 晶片"
   → [0.0217, 0.0270, -0.0043, ..., -0.0001]

B: "Apple MacBook Air 13吋 M2 晶片"
   → [0.0183, 0.0251, -0.0039, ..., -0.0002]

C: "義美巧克力夾心酥"
   → [-0.0311, 0.1021, 0.0451, ..., 0.0089]
```

同類商品向量通常更接近，不同類別則距離較遠。

---

## 3. Qdrant 儲存格式

每個商品在 Qdrant 會是一個 point，包含 ID、向量與 payload。

```json
{
  "id": 1001,
  "vector": [0.02172924, 0.027001776, -0.004291425],
  "payload": {
    "merchant_id": 1,
    "external_id": "PRODUCT_SKU_001",
    "title": "Apple MacBook Pro 14吋 M3 晶片",
    "url": "https://example.com/products/sku-001",
    "image_url": "https://cdn.example.com/images/sku-001.jpg",
    "price": 1299
  }
}
```

- collection 命名：`merchant_{id}`
- distance metric：Cosine
- embedding 維度：1536（需與模型一致）

---

## 4. 推薦基礎流程

```mermaid
flowchart TD
    A[商品文字資料] --> B[EmbeddingService]
    B --> C[OpenAI text-embedding-3-small]
    C --> D[1536 維向量]
    D --> E[Qdrant upsert]

    F[查詢商品] --> G[Qdrant 取 query 向量]
    G --> H[Qdrant cosine search]
    H --> I[相似商品與 score]
```

---

## 5. 基礎 FAQ

### Q1：Embedding 會產生什麼？

產生 1536 維浮點數陣列，可供向量搜尋引擎計算語義相似度。

### Q2：為什麼能跨語言推薦？

同語義內容在多語言下通常仍會落在相近向量區域。依 2026-02-07 研究，繁簡中英間具有可用對齊能力。

### Q3：Qdrant 只存向量嗎？

不是，還會存 payload（商品標題、連結、價格等），回傳結果可直接渲染 UI。

### Q4：向量資料量大嗎？

依 2026-02-09 估算，1,678 筆商品向量（不含額外 metadata）約 10.5 MB 級別。

---

## 6. 相關文件

- [embedding-cost-and-api-guide.md](./embedding-cost-and-api-guide.md) - 限制、成本與 API 決策
- [similarity-score-guide.md](./similarity-score-guide.md) - 相似度分數計算與解讀
- [qdrant-getting-started.md](./qdrant-getting-started.md) - Qdrant 啟動與實作入口
- [recommendation-service-flow-guide.md](./recommendation-service-flow-guide.md) - 業務與技術流程總覽
