# 書籍詳情

##  

- 書籍閱讀時數新增日彙總：ProductReadingDailyMetric + migration，並於 EBookController 寫入。
- GA4 明細新增 page_path 欄位，支援書籍詳情 pagePath 維度。
- 讀者洞察新增「造訪國別佔比」圓餅圖，GA4 同步 country 維度（Top5 + 其他）。
- 讀者洞察性別/年齡/年齡×性別改用 yearMonth 拉資料（避免日粒度門檻），寫入每月月初日期。
- 年齡標籤統一為 18-24、25-34、35-44、45-54、55-64、65+。
- age_gender 無資料時 fallback 使用 age 單一維度（不分男女）。
- 讀者洞察預設區間改為「近三個月」。

## 性別與年齡分布

- GA4 pagePath + userGender/userAgeBracket

### 重點結論

- GA4 沒有固定筆數門檻，顯示與否會受隱私門檻與信號品質影響。
- 單本書籍頁流量偏低時，性別/年齡資料很容易被門檻遮蔽或顯示為 0。
- 經驗上月活用戶若能達到數千以上，資料較容易穩定顯示（非官方硬門檻）。

### 步驟

1. 先確認影響顯示的關鍵：流量規模、Google Signals/同意狀態、維度拆分程度。
2. 估算資料穩定性：單書頁月活低於數百通常不穩定，數千以上較穩定。
3. 降低門檻遮蔽風險：合併維度（只拆 gender 或 age）、拉長期間（近一年）、或改用自訂事件/維度收斂流量。

# 讀者洞察

- 目前已實作：age_gender 無資料時自動改用 age 單一維度。
- 用 yearMonth 維度抓 gender/age/age_gender（避免 GA4 門檻），寫入每月月初日期。
- 造訪國別改用 yearMonth + country 維度，顯示 Top5 + 其他。
- 建立 ga4_daily_metrics 資料表後，確保各公司 ga_property_id 有設定，排程服務在主機上啟動。
- 需要回補歷史資料時，用 app:sync-ga4-reader-insights --start --end 進行區間同步。

### 命令

```
vendor/bin/sail artisan app:sync-ga4-reader-insights --start=2025-01-01 --end=2025-12-31
```

## 後端（GA4 彙總與讀者洞察）

新增 GA4 日彙總資料表與模型：2026_01_02_175046_create_ga4_daily_metrics_table.php、Ga4DailyMetric.php

新增 GA4 同步服務與命令：Ga4ReaderInsightService.php、SyncGa4ReaderInsights.php

新增排程：console.php（每日同步 GA4）

讀者洞察讀 DB 彙總資料：SalesChart.php

依公司篩選、忽略 unknown/other、裝置加入 tablet、activeUsers 作為人數

支援公司下拉選擇（platform staff）

## 公司篩選與頁面行為

公司選項只顯示有 ga_property_id 的公司：SalesChart.php

Livewire/Vue 的資料交接：sales-chart.blade.php

傳遞 company options、companyId、Livewire id

公司下拉移到「讀者洞察」分頁且位於「本月分析」左側：SalesChartHomepage.vue

切換公司後重新掛載 Vue，避免空白：sales-chart-homepage.js

切換公司後保持在讀者洞察分頁：SalesChartHomepage.vue（sessionStorage 保存分頁）

## 前端圖表/假資料

讀者洞察裝置加入「平板」：ReaderInsight.vue

demo 假資料同步更新（裝置三分類）：sales_example.js
