# 語意推薦服務流程指南

> **文件定位**：整合業務視角與技術視角流程，避免雙文件重複。  
> **資料日期**：2026-02-11（流程與階段定義）

---

## 1. 業務視角流程

### 1.1 三步驟導入

```mermaid
flowchart TD
    A[步驟 1: 註冊並上傳商品] --> B[步驟 2: 設定網域與樣式]
    B --> C[步驟 3: 貼上嵌入代碼上線]
    C --> D[開始顯示相似商品推薦]
```

### 1.2 客戶價值主張

- 以語義相似度推薦，降低人工規則維護
- 支援繁中/簡中/英文場景
- 以嵌入碼快速整合到現有商品頁

---

## 2. 技術視角流程

### 2.1 系統架構概覽

```mermaid
flowchart LR
    Merchant[商家後台] --> Upload[XLSX 匯入]
    Upload --> Queue[Embedding Queue]
    Queue --> OpenAI[OpenAI Embedding API]
    OpenAI --> Qdrant[(Qdrant)]

    Store[商家網站] --> Widget[Widget / API Client]
    Widget --> SimilarAPI[Similar Products API]
    SimilarAPI --> Qdrant
    SimilarAPI --> Widget
```

### 2.2 商品匯入與 Embedding

```mermaid
sequenceDiagram
    participant M as Merchant
    participant P as Portal
    participant Q as Queue/Horizon
    participant E as EmbeddingService
    participant V as Qdrant

    M->>P: 上傳 XLSX
    P->>P: 驗證格式與筆數
    P->>Q: Dispatch EmbedProductJob
    Q->>E: 逐筆生成 embedding
    E->>V: Upsert 向量與 payload
    E->>P: 更新 embedded_at
```

### 2.3 推薦查詢

```mermaid
sequenceDiagram
    participant U as End User
    participant W as Widget
    participant A as Similar API
    participant V as Qdrant

    U->>W: 開啟商品頁
    W->>A: 送出 product_id
    A->>V: 以商品向量做 cosine search
    V-->>A: 回傳相似商品 + score
    A-->>W: 回傳推薦清單
    W-->>U: 顯示推薦商品
```

---

## 3. 共用 FAQ

### Q1：為什麼 Phase 1 用 XLSX，不是即時 API 同步？

Phase 1 先優先確保上線速度與可控性；即時增量同步屬後續階段。

### Q2：推薦查詢延遲大概多少？

以既有測試紀錄為目標，維持毫秒級查詢（常見 p50 < 200ms）。

### Q3：跨語言推薦是否可用？

可用。依 2026-02-07 測試，繁簡中英有可用語義對齊；品質會受商品文本品質影響。

### Q4：商家是否可不用 Widget，直接調 API？

可以，支援 token 交換後直接呼叫推薦 API（詳見歷史主檔 API 章節）。

---

## 4. 相關文件

- [embedding-foundations-guide.md](./embedding-foundations-guide.md)
- [embedding-cost-and-api-guide.md](./embedding-cost-and-api-guide.md)
- [similarity-score-guide.md](./similarity-score-guide.md)
- [semantic-recommendation-widget.md](./semantic-recommendation-widget.md)
