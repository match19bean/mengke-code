# 解鎖市集搜尋功能優化計畫

## 目標

- 搜尋涵蓋：電子書、有聲書、課程、點數卡
- 維持既有 SQL LIKE + 繁簡轉換（OpenCC/Transliterator）
- 以「傳統提交」方式觸發搜尋
- 搜尋結果頁提供類型 Tabs 與空結果提示

## 需求確認

- 課程路由沿用既有邏輯（`platform.courses.show`）
- 點數卡顯示樣式沿用 `ElCategoryCardList`
- 課程搜尋需包含教師名稱
- 空結果提示：「此類型無符合結果，但其他類型有 X 筆」

## 影響檔案

- `app/Services/Search/SearchService.php`
- `app/Http/Controllers/Platform/ShopController.php`
- `resources/js/Pages/Shop/Search.vue`
- `resources/js/Components/ElCategoryCardList.vue`
- `tests/Unit/SearchServiceTest.php`
- `tests/Feature/SearchServiceTest.php`

## 後端調整

### SearchService

- `searchProducts()` 新增 `types` 參數
- 依 `types` 篩選 `ProductTypeEnum`
- 關鍵字查詢新增課程教師名稱（`course.teacher`）
- 增加 `typeCounts`（各類型結果數量）回傳
- 修正 `typeCounts` 統計查詢的 `GROUP BY`（避免帶入原本 select 欄位）
- 修正關鍵字 `OR` 條件分組，確保類型篩選能正確生效

### ShopController

- 解析 `?type=` query（`all/ebook/audio/course/point`）
- 對應至 `ProductTypeEnum` 陣列
- 回傳 `activeType` 與 `typeCounts` 至前端

## 前端調整

### Search.vue

- 類型 Tabs（全部/電子書/有聲書/課程/點數卡）
- Tabs 顯示筆數（使用 `typeCounts`）
- 目前類型為 0 筆時，顯示「其他類型有 X 筆」提示
- 結果資料轉換支援課程與點數卡

### ElCategoryCardList.vue

- 顯示課程與點數卡類型標籤
- 課程卡片顯示教師名稱

## 測試

- 更新 `tests/Unit/SearchServiceTest.php` 與 `tests/Feature/SearchServiceTest.php`
- 覆蓋：空關鍵字、教師名稱搜尋、繁簡轉換、`typeCounts`、類型篩選條件

## 驗收條件

- 搜尋結果涵蓋四種類型
- Tabs 切換正確篩選與顯示筆數
- 空結果提示如預期顯示
- 課程卡片顯示教師名稱
- 測試通過（`vendor/bin/sail artisan test --compact tests/Unit/SearchServiceTest.php tests/Feature/SearchServiceTest.php`）
- Pint 格式化完成（`vendor/bin/sail bin pint --dirty`）
