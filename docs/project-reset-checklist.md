# 專案重置（Reset）盤點清單

> 目標：保留「使用者＋權限管理」等基礎能力，將其餘業務功能先標記、分批檢討、再刪除。
> 
> 目前狀態：**已開始分批刪除（B1/B2/B4/B7 進行中）**。

## A. 明確保留（Core Baseline）

- [ ] 保留登入/註冊/重設密碼流程（`routes/auth.php`、`app/Http/Controllers/Auth/`）
- [ ] 保留使用者模型與帳號基礎（`app/Models/User.php`、`database/migrations/0001_01_01_000000_create_users_table.php`）
- [ ] 保留角色與權限（`app/Models/Role.php`、`app/Models/Permission.php`、`database/migrations/2024_05_27_170325_create_permission_tables.php`）
- [ ] 保留 Filament 後台入口與認證（`app/Providers/Filament/AdminPanelProvider.php`、`app/Filament/Resources/Users/`）
- [ ] 保留基礎系統表（cache/jobs/sessions/tokens：`0001_01_01_000001_create_cache_table.php`、`0001_01_01_000002_create_jobs_table.php`、`2024_06_03_154526_create_personal_access_tokens_table.php`）

## B. 優先評估刪除（業務功能群組）

### B1. 公司子網域/客製站台（jenny/yunwu/news/team/static pages）

- [x] 移除路由入口：`routes/web.php`（`company.*`、`jenny.*`、`yunwu.*`）
- [x] 刪除控制器：`app/Http/Controllers/WebsiteController.php`、`app/Http/Controllers/JennyClinicController.php`、`app/Http/Controllers/YunwuController.php`
- [ ] 內容後台待下一批檢討：`app/Filament/Resources/News*/`、`app/Filament/Resources/Posts*/`

### B2. 商城/購物車/訂單/優惠券/發票

- [x] 移除主要路由入口：`routes/web.php` 停止載入 `routes/platform.php`
- [x] 移除 API 入口（付款/訂閱）：`routes/api.php`
- [x] 刪除後台資源：`app/Filament/Resources/Orders/`、`app/Filament/Resources/OrderDetails/`、`app/Filament/Resources/Coupons/`、`app/Filament/Resources/InvoiceDonations/`
- [x] 刪除前台頁：`resources/js/Pages/Shop/`、`resources/js/Pages/Cart/`、`resources/js/Pages/Checkout/`
- [x] 刪除資料表 migration（orders/coupons/invoice/payment/cart 相關）

### B3. 課程/音訊/講師

- [ ] 標記前台頁：`resources/js/Pages/Course/`、`resources/js/Pages/Audio/`
- [ ] 標記後台資源：`app/Filament/Resources/Courses/`、`app/Filament/Resources/CourseCategories/`、`app/Filament/Resources/AudioBooks/`、`app/Filament/Resources/Teachers/`
- [ ] 標記資料表 migration（courses/course_chapters/course_histories/videos/audio 相關）

### B4. EPUB / 閱讀器 / 書櫃

- [x] 移除主要路由入口：`routes/web.php` 停止載入 `routes/platform.php`
- [x] 移除 API App Demo 入口：`routes/api.php`
- [x] 刪除後台頁：`app/Filament/Pages/EpubChecker.php`
- [x] 刪除前台頁：`resources/js/Pages/Ebook/`、`resources/js/Pages/Book/`
- [ ] 子模組待下一批清理：`epub-reader/`
- [x] 刪除資料表 migration（ebooks/ebook_reading_progress/ebook_reading_daily_metrics 相關）

### B5. 連載/章節（Serial/Section）

- [ ] 標記前台頁：`resources/js/Pages/Serial/`、`resources/js/Pages/Section/`
- [ ] 標記後台資源：`app/Filament/Resources/Serial*/`
- [ ] 標記資料表 migration（serials/serial_units/serial_categories/serial_chapters/sections 相關）

### B6. Merchant Widget API / 相似推薦 / 向量搜尋

- [ ] 標記 API 路由：`routes/api.php`（`widget/v1`）
- [ ] 標記後台資源：`app/Filament/Resources/Merchant*/`
- [ ] 標記資料表 migration（merchants/merchant_products/merchant_api_keys/merchant_api_logs/subscriptions/embedding 相關）

### B7. Campaign 行銷活動

- [x] 移除路由：`routes/web.php` 中 `/campaign/*`
- [x] 刪除後台資源：`app/Filament/Resources/Campaigns/`
- [x] 刪除資料表 migration（campaigns/campaign_product）

### B8. 積分/訂閱/報表/流量分析

- [ ] 標記後台資源：`app/Filament/Resources/Points/`、`app/Filament/Resources/SubscriptionPlan/`、`app/Filament/Resources/Reports/`、`app/Filament/Resources/Visit/`
- [ ] 標記後台頁：`app/Filament/Pages/SalesChart.php`
- [ ] 標記資料表 migration（points/subscription_plans/merchant_subscriptions/sales_chart/ga4/visits/product_*_metrics 相關）

## C. 先保留但可延後檢討（Infra / 開發工具）

- [ ] Telescope/Horizon 是否保留（`app/Providers/TelescopeServiceProvider.php`、`app/Providers/HorizonServiceProvider.php`）
- [ ] 測試相關 heavy 套件是否保留（Browser test、Epub 測試）
- [ ] 外部整合是否保留（ECPay、Vimeo、Qdrant、CampaignKit、TextToSpeech）

## D. 分批刪除建議順序（安全）

- [x] 第 1 批：先關閉路由入口（避免對外可達）
- [x] 第 2 批：移除前台頁與後台資源（UI 層）
- [ ] 第 3 批：移除服務/工作/事件與排程（Domain 層）
- [x] 第 4 批：刪除 B1/B2/B4/B7 相關 migration（Data 層）
- [x] 第 5 批：清理 B1/B2/B4/B7 對應測試（核心回歸測試待補）

## E. 每批作業檢查清單

- [ ] `./vendor/bin/sail artisan route:list` 確認無殘留路由
- [ ] `./vendor/bin/sail artisan test --compact --filter=Auth`
- [ ] `./vendor/bin/sail artisan test --compact --filter=User`
- [ ] `./vendor/bin/sail artisan test --compact --filter=Permission`
- [ ] `./vendor/bin/sail pnpm run build`

## F. 下一步（建議）

- [ ] 先從 **B1 公司子站** 與 **B7 Campaign** 開始（通常對核心帳號權限耦合較低）
- [ ] 完成一批後再進行下一批，避免一次刪太多難回溯
