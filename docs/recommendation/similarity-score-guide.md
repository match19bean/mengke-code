# 相似度分數計算指南

> **文件定位**：說明後台「相似 XX%」的來源、計算流程、判讀方式。  
> **資料日期**：2026-02-09（計算邏輯）

---

## 1. 快速答案

畫面上的「相似 60%」來自 Qdrant 回傳 `score`（0~1）後再乘以 100。

```php
$score = round(($product['score'] ?? 0) * 100);
```

---

## 2. 程式路徑

### 2.1 觸發入口

- Filament 商品列表動作（相關商品）
- 呼叫 `QdrantService::searchByPointId()`

### 2.2 向量查詢

`QdrantService` 主要步驟：

1. 先用 `point_id` 取出該商品向量
2. 以此向量做相似度搜尋
3. 回傳含 `score` 與 `payload` 的結果

### 2.3 距離度量

- Collection 設定為 **Cosine**
- `score` 越接近 `1`，語義越相似

---

## 3. 計算公式

Qdrant 使用餘弦相似度（cosine similarity）：

```text
cos(theta) = (A · B) / (||A|| * ||B||)
```

- A、B：兩個 1536 維向量
- 結果範圍：0 ~ 1（此場景）

UI 百分比顯示：

```text
顯示分數 = round(score * 100)
```

---

## 4. 分數區間解讀

| 百分比 | 解讀     |
| ------ | -------- |
| 80~100 | 非常相似 |
| 70~79  | 相當相似 |
| 60~69  | 有關聯   |
| 50~59  | 弱關聯   |
| < 50   | 相關性低 |

---

## 5. 為什麼選 Cosine

1. 適合文字語義向量比較
2. 對向量長度縮放較不敏感
3. 產業與向量資料庫常見標準做法

---

## 6. FAQ

### Q1：分數高就一定是同品項嗎？

不一定。它代表語義接近，不保證規格完全一致。

### Q2：為什麼偶爾會看到看似不相關商品？

可能是來源文字品質不足、描述過短，或品牌/類別訊號不明確。

### Q3：可以調整顯示門檻嗎？

可以，通常在 API 回傳後或 UI 層做 `score threshold` 過濾。

---

## 7. 相關文件

- [embedding-foundations-guide.md](./embedding-foundations-guide.md)
- [embedding-cost-and-api-guide.md](./embedding-cost-and-api-guide.md)
- [recommendation-service-flow-guide.md](./recommendation-service-flow-guide.md)
