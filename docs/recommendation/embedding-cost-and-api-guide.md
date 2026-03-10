# Embedding 限制、成本與 API 決策指南

> **文件定位**：統一管理 token/字元限制、成本估算、Standard vs Batch API 決策。  
> **資料日期**：2026-02-09（成本與規模基準）

---

## 1. 模型限制與保護策略

### OpenAI 規格（`text-embedding-3-small`）

| 項目     | 值            |
| -------- | ------------- |
| 最大輸入 | 8,191 tokens  |
| 向量維度 | 1,536         |
| 建議編碼 | `cl100k_base` |

### 系統保護（目前設定）

- 應用層上限：`4,000` 字元
- 目的：以保守估算避免超過 token 上限
- 行為：超長文字自動截斷，不中斷流程

```php
$maxLength = config('services.embedding.max_input_length', 4000);

if (mb_strlen($text) > $maxLength) {
    $text = mb_substr($text, 0, $maxLength);
}
```

---

## 2. 當前規模成本（資料日期：2026-02-09）

### 基線資料

- 商品數：1,678
- 平均每商品：約 814 tokens
- 總 tokens：約 1,366,228（約 1.37M）

### 單次全量處理成本

| API 類型     | OpenAI 單價         | 單次成本（約） |
| ------------ | ------------------- | -------------- |
| Standard API | US$0.02 / 1M tokens | NT$0.87        |
| Batch API    | US$0.01 / 1M tokens | NT$0.44        |

> 以匯率 1 USD = 32 TWD 換算；實際依結帳帳單為準。

### 不同規模估算（同日基準）

| 商品數量 | Standard | Batch    | 差額     |
| -------- | -------- | -------- | -------- |
| 1,678    | NT$0.87  | NT$0.44  | NT$0.43  |
| 10,000   | NT$5.22  | NT$2.59  | NT$2.63  |
| 50,000   | NT$26.05 | NT$13.02 | NT$13.03 |
| 100,000  | NT$52.10 | NT$26.05 | NT$26.05 |

---

## 3. Standard vs Batch API 決策

### 現況結論

目前維持 **Standard API** 是正確選擇（資料日期：2026-02-09）。

### 決策依據

| 面向         | Standard API         | Batch API                  |
| ------------ | -------------------- | -------------------------- |
| 處理延遲     | 約 40 秒（1,678 筆） | 1~24 小時                  |
| 使用者體驗   | 上傳後可較快使用     | 等待時間長                 |
| 實作複雜度   | 低                   | 高（檔案管理、輪詢、重試） |
| 目前省下成本 | -                    | 約 NT$0.43/次              |

### 何時重評估 Batch API

符合下列任一條件再重評估：

1. 商品規模長期達 `50,000+`
2. 業務可接受小時級延遲
3. OpenAI 價格策略改變（折扣/漲價）

---

## 4. 建議執行策略

1. 預設採 Standard API（即時與低複雜度優先）
2. 維持字元上限與截斷保護
3. 定期記錄每批 tokens 與實際帳單
4. 每季重新檢視「規模 × 延遲容忍度 × 成本」

---

## 5. FAQ

### Q1：超長商品會不會失敗？

不會；目前會自動截斷後再送 API。

### Q2：Batch API 比較便宜，為什麼不改？

目前省下金額非常小，但會換來顯著延遲與更高維運複雜度。

### Q3：新增 1 筆商品成本大概多少？

以目前平均 token 估算，約 NT$0.0005 等級。

### Q4：這些數字會過期嗎？

會。請以文件標註日期（2026-02-09）與實際帳單/官方價格為準。

---

## 6. 相關文件

- [embedding-foundations-guide.md](./embedding-foundations-guide.md) - Embedding 與向量基礎
- [similarity-score-guide.md](./similarity-score-guide.md) - 相似度分數計算
- [semantic-recommendation-widget.md](./semantic-recommendation-widget.md) - 歷史決策與開發脈絡
