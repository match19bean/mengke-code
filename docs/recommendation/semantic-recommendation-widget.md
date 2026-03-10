# Semantic Product Recommendation Widget (SaaS)

> **文件狀態**：歷史決策 / 開發進度檔（保留原始脈絡）。  
> **更新日期**：2026-02-11  
> **先讀新版主文件**：
>
> - [README.md](./README.md)
> - [embedding-foundations-guide.md](./embedding-foundations-guide.md)
> - [embedding-cost-and-api-guide.md](./embedding-cost-and-api-guide.md)
> - [similarity-score-guide.md](./similarity-score-guide.md)
> - [recommendation-service-flow-guide.md](./recommendation-service-flow-guide.md)
> - [merchant-migration-guide.md](./merchant-migration-guide.md)
> - [qdrant-getting-started.md](./qdrant-getting-started.md)

## 近期實作對齊（2026-02-11）

- Widget JS 全域物件改為 `unlockingRec`（舊名稱 `aitehubRec` 已淘汰）。
- iframe 高度通訊事件改為 `unlocking-rec-resize`，需與 `loader.js` / `bundle.js` 一致。
- Demo 頁 `GET /widget/demo` 採上下區塊：
  A. `loader.js + bundle.js` iframe 預覽
  B. 直接呼叫 API（僅顯示回傳 JSON）。
- Widget 卡片改為橫向卷軸佈局，封面圖統一高度（200px，`object-fit: fill`），並移除「相似度」文案顯示。

## TL;DR

> **Quick Summary**: 建立一個 SaaS 模式的語意產品推薦外掛，使用向量資料庫 (Qdrant) 為中型電商提供「相似商品推薦」功能。商家透過
> XLSX (Excel) 上傳商品，在網頁嵌入 JS Widget 即可運作。
>
> **Deliverables**:
>
> - Qdrant 向量資料庫整合 (開發 + 正式環境)
> - 商品 Embedding 生成服務 (Prism + OpenAI)
> - 相似商品推薦 API
> - 可嵌入的 JS Widget (iframe 隔離)
> - 商家後台管理 (Filament)
> - 商家註冊與 XLSX 商品匯入流程
>
> **Estimated Effort**: Large (3-4 weeks)
> **Parallel Execution**: YES - 3 waves
> **Critical Path**: Qdrant Setup → Embedding Service → API → Widget

---

## Context

### Original Request

建立一個「基於語意理解」的產品推薦外掛，可嵌入任何電商網站 (Shopify/WooCommerce/Shopline)。需要：

- 向量資料庫支援 (全站搜尋規劃)
- Google Sheet 或後台管理商品
- 多語言支援 (繁/簡/英)
- 簡單的安裝方式

### Interview Summary

**Key Discussions**:

- 使用場景: 先自用 (aitehub) + SaaS 給其他商家
- 商品規模: 中型 (1,000 - 10,000 SKU)
- Phase 1 功能: 相似商品推薦 (優先於搜尋框)
- 資料來源: 後台管理 + XLSX 上傳 (非 Google Sheet)
- 部署環境: Sail (開發) + AWS EC2 (正式)
- Embedding: OpenAI text-embedding-3 via Prism
- 計費: 訂閱制，平台吃 API 費用

### Architecture Decision: MerchantProduct vs Product

**決定**: 建立獨立的 `MerchantProduct` 模型，不使用現有 `Product`。

**理由**:

1. **業務領域不同**: `Product` 是平台自銷的電子書/課程；`MerchantProduct` 是外部商家的商品
2. **資料模型不兼容**: `Product` 有 isbn, eisbn, word_count 等電子書專用欄位
3. **關聯複雜度**: `Product` 綁定 Event, Campaign, Ebook 等平台業務邏輯
4. **隔離需求**: SaaS 需要嚴格的 Merchant 間資料隔離
5. **Embedding 專用**: 需要 `qdrant_point_id`, `embedded_at` 等向量專用欄位

### POC Alignment: code/ Directory Analysis

規劃已參考 `code/main.py` 和 `code/plugin.js` 的 POC 設計，並進行以下優化：

| POC 設計           | 規劃優化                  |
|------------------|-----------------------|
| Google Sheet 資料源 | XLSX 上傳 + Filament 管理 |
| 記憶體向量 (sklearn)  | Qdrant 向量資料庫          |
| 無認證              | Token + 網域限制          |
| 純 JS 注入          | iframe 隔離 + 兩段載入      |
| 硬編碼 client_id    | Merchant 模型 + API Key |

**Research Findings**:

- MariaDB 不支援 pgvector → 需外部向量 DB
- Qdrant Cloud 提供 1GB 免費額度，適合 Phase 1
- Prism 支援 OpenAI embeddings API
- Qdrant PHP client: `qdrant/qdrant-php` 可用

### Metis Review

**Identified Gaps** (addressed):

- 商品匯入方式未定義 → XLSX 上傳
- 每商家商品上限未設 → 5,000 個
- Token 認證流程未定 → 客戶端 + 網域限制
- Widget 功能不明確 → 相似商品推薦優先

---

## Work Objectives

### Core Objective

為中型電商提供「基於語意理解」的相似商品推薦 SaaS 服務，商家只需貼上一段代碼即可使用。

### Concrete Deliverables

1. **Qdrant Integration**: Sail 整合 + Qdrant Cloud 配置
2. **Merchant Model & API Keys**: 商家、商品、API Key 模型
3. **Embedding Service**: 商品 → 向量生成 + 儲存
4. **Similarity API**: 相似商品查詢端點
5. **JS Widget**: 可嵌入的相似推薦 Widget
6. **Filament Admin**: 商家管理後台
7. **Merchant Portal**: 商家自助入口

### Definition of Done

- [ ] `php artisan test --filter=Semantic` → 所有測試通過
- [ ] 商家可透過 XLSX 上傳商品並生成 embeddings
- [ ] Widget 可在測試網頁正確顯示相似商品
- [ ] API 響應時間 p50 < 200ms

### Must Have

- Qdrant 開發/正式環境配置
- Prism + OpenAI embedding 整合
- 商家 API Key 認證 + 網域限制
- XLSX 商品匯入 (5,000 上限)
- 相似商品推薦 API
- 可嵌入 JS Widget
- Filament 商家管理

### Must NOT Have (Guardrails)

- ❌ 語意搜尋框 (Phase 2)
- ❌ 即時 Webhook 同步 (只做 XLSX 匯入)
- ❌ 商家分析儀表板
- ❌ 個人化推薦 (基於用戶歷史)
- ❌ A/B 測試框架
- ❌ GraphQL API (只做 REST)
- ❌ Widget 完全自訂 CSS
- ❌ Shopify/WooCommerce 原生 App
- ❌ Real-time WebSocket 功能

---

## Verification Strategy (MANDATORY)

### Test Decision

- **Infrastructure exists**: YES (Pest 4)
- **User wants tests**: TDD
- **Framework**: Pest 4

### TDD Approach

每個 TODO 遵循 RED-GREEN-REFACTOR:

1. **RED**: 先寫失敗測試
2. **GREEN**: 實作最小代碼讓測試通過
3. **REFACTOR**: 重構保持綠燈

### Automated Verification

| 類型     | 驗證工具                   | 執行方式                      |
|--------|------------------------|---------------------------|
| API    | curl / Pest HTTP tests | `php artisan test`        |
| Widget | Playwright             | `visit()` + `assertSee()` |
| Admin  | Livewire::test         | Filament 測試模式             |

---

## Execution Strategy

### Parallel Execution Waves

```
Wave 1 (Start Immediately):
├── Task 1: Qdrant 開發環境設置 (Sail)
├── Task 2: 資料模型建立 (Merchant, MerchantProduct, ApiKey)
└── Task 3: Qdrant PHP Client 整合

Wave 2 (After Wave 1):
├── Task 4: Embedding Service (Prism + OpenAI)
├── Task 5: XLSX 商品匯入功能
└── Task 6: Filament 商家管理 Resource

Wave 3 (After Wave 2):
├── Task 7: 相似商品推薦 API
├── Task 8: Widget Loader & Bundle
└── Task 9: Token 認證與網域限制

Wave 4 (After Wave 3):
├── Task 10: Merchant Portal (自助入口)
├── Task 11: Qdrant Cloud 正式環境
└── Task 12: 整合測試與文件

Critical Path: Task 1 → Task 3 → Task 4 → Task 7 → Task 8
```

### Dependency Matrix

| Task | Depends On | Blocks  | Parallel With |
|------|------------|---------|---------------|
| 1    | None       | 3, 4    | 2             |
| 2    | None       | 4, 5, 6 | 1, 3          |
| 3    | 1          | 4, 7    | 2             |
| 4    | 2, 3       | 7       | 5, 6          |
| 5    | 2          | 10      | 4, 6          |
| 6    | 2          | 10      | 4, 5          |
| 7    | 4          | 8       | None          |
| 8    | 7          | 10      | 9             |
| 9    | 7          | 10      | 8             |
| 10   | 5, 6, 8, 9 | 12      | 11            |
| 11   | 4          | 12      | 10            |
| 12   | 10, 11     | None    | None          |

---

## TODOs

### Task 1: Qdrant 開發環境設置 (Sail)

**What to do**:

- 在 `docker-compose.yml` 加入 Qdrant service
- 設定環境變數 `QDRANT_HOST`, `QDRANT_PORT`
- 驗證 Qdrant 可連線

**Must NOT do**:

- 不要修改 Sail 核心設定
- 不要加入 Qdrant Cloud 配置 (Task 11)

**Recommended Agent Profile**:

- **Category**: `quick`
- **Skills**: [`developing-with-prism`]
    - 雖然此任務不直接使用 Prism，但了解 AI 服務配置模式有幫助

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 1 (with Tasks 2, 3)
- **Blocks**: Task 3, Task 4
- **Blocked By**: None

**References**:

- `docker-compose.yml` - 現有 Sail 服務定義
- Qdrant Docker Hub: `qdrant/qdrant` - 官方映像
- `.env.example` - 環境變數範例

**Acceptance Criteria**:

```bash
# 啟動 Sail
sail up -d

# 驗證 Qdrant 運行
curl -s http://localhost:6333/collections | jq '.result'
# Assert: 回傳 {"collections": []}

# 驗證健康檢查
curl -s http://localhost:6333/healthz
# Assert: 回傳 200 OK
```

**Commit**: YES

- Message: `feat(qdrant): add Qdrant to Sail development environment`
- Files: `docker-compose.yml`, `.env.example`

---

### Task 2: 資料模型建立

**What to do**:

- 建立 `Merchant` 模型 (商家)
- 建立 `MerchantProduct` 模型 (商家商品，與向量同步)
- 建立 `MerchantApiKey` 模型 (API Key 管理)
- 建立對應的 migrations, factories, seeders

**Must NOT do**:

- 不要修改現有 `Product` 模型
- 不要建立 relationship 到 aitehub 內部模型
- 不要加入 billing/subscription 欄位

**Recommended Agent Profile**:

- **Category**: `unspecified-low`
- **Skills**: [`pest-testing`]
    - 需要建立 factories 和基本 model tests

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 1 (with Tasks 1, 3)
- **Blocks**: Tasks 4, 5, 6
- **Blocked By**: None

**References**:

- `app/Models/Product.php` - 現有產品模型結構參考
- `app/Models/User.php` - 現有用戶模型參考
- `database/migrations/` - migration 命名規範

**Acceptance Criteria**:

```bash
# 執行 migration
php artisan migrate --no-interaction

# 驗證表格存在
php artisan tinker --execute="Schema::hasTable('merchants')"
# Assert: true

php artisan tinker --execute="Schema::hasTable('merchant_products')"
# Assert: true

php artisan tinker --execute="Schema::hasTable('merchant_api_keys')"
# Assert: true

# 驗證 factory 可用
php artisan tinker --execute="App\\Models\\Merchant::factory()->make()->toArray()"
# Assert: 回傳有效的商家陣列

# 執行模型測試
php artisan test --filter=MerchantTest
# Assert: 所有測試通過
```

**Model Schema**:

```php
// merchants
Schema::create('merchants', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
    $table->string('email')->unique();
    $table->string('website')->nullable();
    $table->json('allowed_domains')->nullable(); // 允許的嵌入網域
    $table->json('theme_config')->nullable(); // {primary_color, bg_color, text_color}
    $table->unsignedInteger('product_limit')->default(5000);
    $table->enum('status', ['pending', 'active', 'suspended'])->default('pending');
    $table->timestamps();
    $table->softDeletes();
});

// merchant_products
Schema::create('merchant_products', function (Blueprint $table) {
    $table->id();
    $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
    $table->string('external_id'); // 商家的原始 product ID
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('url');
    $table->string('image_url')->nullable();
    $table->decimal('price', 10, 2)->nullable();
    $table->string('category')->nullable();
    $table->json('attributes')->nullable(); // 額外屬性
    $table->string('qdrant_point_id')->nullable(); // Qdrant 中的 point ID
    $table->timestamp('embedded_at')->nullable(); // embedding 完成時間
    $table->timestamps();

    $table->unique(['merchant_id', 'external_id']);
});

// merchant_api_keys
Schema::create('merchant_api_keys', function (Blueprint $table) {
    $table->id();
    $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('public_key')->unique(); // 公開金鑰，用於 Widget
    $table->string('secret_key_hash'); // 私密金鑰的 hash，用於 API
    $table->timestamp('last_used_at')->nullable();
    $table->timestamp('expires_at')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

**Commit**: YES

- Message: `feat(models): add Merchant, MerchantProduct, MerchantApiKey models`
- Files: `app/Models/Merchant*.php`, `database/migrations/*`, `database/factories/*`

---

### Task 3: Qdrant PHP Client 整合

**What to do**:

- 安裝 `qdrant/qdrant-php` 套件
- 建立 `QdrantService` 封裝常用操作
- 設定 Collection 命名規範: `merchant_{id}`
- 實作 CRUD 操作: createCollection, upsertPoints, search

**Must NOT do**:

- 不要實作 embedding 生成 (Task 4)
- 不要實作業務邏輯 (只做底層封裝)
- 不要連接 Qdrant Cloud (使用本機)

**Recommended Agent Profile**:

- **Category**: `unspecified-high`
- **Skills**: [`pest-testing`]
    - 需要整合測試驗證 Qdrant 操作

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 1 (with Tasks 1, 2)
- **Blocks**: Task 4, Task 7
- **Blocked By**: Task 1 (Qdrant 需要運行)

**References**:

- Qdrant PHP docs: https://github.com/qdrant/qdrant-php
- `config/services.php` - 服務配置模式
- `app/Services/` - 現有 Service 結構

**Acceptance Criteria**:

```bash
# 安裝套件
composer require qdrant/qdrant-php

# 測試 Service
php artisan test --filter=QdrantServiceTest
# Assert: 所有測試通過

# 驗證可建立 collection
php artisan tinker --execute="app(App\\Services\\QdrantService::class)->createCollection('test_collection', 1536)"
# Assert: 無錯誤，回傳成功

# 驗證可刪除 collection
php artisan tinker --execute="app(App\\Services\\QdrantService::class)->deleteCollection('test_collection')"
# Assert: 無錯誤
```

**Service Interface**:

```php
interface QdrantServiceInterface
{
    public function createCollection(string $name, int $dimensions): bool;
    public function deleteCollection(string $name): bool;
    public function upsertPoints(string $collection, array $points): bool;
    public function search(string $collection, array $vector, int $limit = 10, array $filter = []): array;
    public function deletePoints(string $collection, array $pointIds): bool;
}
```

**Commit**: YES

- Message: `feat(qdrant): add QdrantService for vector operations`
- Files: `app/Services/QdrantService.php`, `config/services.php`, `tests/Feature/QdrantServiceTest.php`

---

### Task 4: Embedding Service (Prism + OpenAI)

**What to do**:

- 建立 `EmbeddingService` 使用 Prism
- 實作 `generateEmbedding(string $text): array`
- 實作 `embedProduct(MerchantProduct $product): void`
- 建立 `EmbedProductJob` 佇列任務
- 處理 embedding 欄位組合: `{title} | {description} | {category}`

**Must NOT do**:

- 不要處理 CSV 匯入邏輯 (Task 5)
- 不要實作批次處理優化 (Phase 2)
- 不要使用 text-embedding-3-large (成本控制)

**Recommended Agent Profile**:

- **Category**: `unspecified-high`
- **Skills**: [`developing-with-prism`, `pest-testing`]
    - Prism embedding API 使用
    - 佇列任務測試

**Parallelization**:

- **Can Run In Parallel**: NO
- **Parallel Group**: Wave 2 (sequential after Wave 1)
- **Blocks**: Task 7
- **Blocked By**: Tasks 2, 3

**References**:

- Prism embedding docs: `Prism::embeddings()->using(Provider::OpenAI, 'text-embedding-3-small')`
- `app/Services/AiContent/AiContentService.php` - 現有 AI 服務模式
- `app/Jobs/` - 現有 Job 結構
- `config/prism.php` - Prism 配置

**Acceptance Criteria**:

```bash
# 測試 embedding 生成
php artisan test --filter=EmbeddingServiceTest
# Assert: 所有測試通過

# 驗證可生成 embedding
php artisan tinker --execute="app(App\\Services\\EmbeddingService::class)->generateEmbedding('test product')"
# Assert: 回傳 1536 維陣列

# 驗證 Job 可執行
php artisan tinker --execute="dispatch(new App\\Jobs\\EmbedProductJob(App\\Models\\MerchantProduct::first()))"
# Assert: Job 加入佇列

# 執行 Job 並驗證結果
php artisan queue:work --once
# Assert: MerchantProduct.embedded_at 已更新
# Assert: MerchantProduct.qdrant_point_id 已設定
```

**Commit**: YES

- Message: `feat(embedding): add EmbeddingService with Prism OpenAI integration`
- Files: `app/Services/EmbeddingService.php`, `app/Jobs/EmbedProductJob.php`, `tests/Feature/EmbeddingServiceTest.php`

---

### Task 5: XLSX 商品匯入功能

**What to do**:

- 建立 `ImportMerchantProductsAction`
- 安裝 `maatwebsite/excel` 套件處理 XLSX 檔案
- 支援 XLSX 格式欄位: `external_id, title, description, url, image_url, price, category`
- 實作驗證規則 (必填欄位、URL 格式、商品數量限制)
- 匯入後自動觸發 embedding jobs
- 建立 Filament Import 整合

**Must NOT do**:

- 不要支援 CSV 格式 (只做 XLSX)
- 不要支援 API 匯入 (Phase 2)
- 不要支援增量更新 (全量替換)

**Recommended Agent Profile**:

- **Category**: `unspecified-high`
- **Skills**: [`pest-testing`]
    - 匯入功能需要完整測試

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 2 (with Tasks 4, 6)
- **Blocks**: Task 10
- **Blocked By**: Task 2

**References**:

- `app/Filament/Imports/` - 現有 Filament Import 模式 (如有)
- Filament Import docs: `search-docs` 查詢 "filament import"
- Laravel Excel docs: `maatwebsite/excel` 官方文件
- `database/seeders/` - 資料驗證模式

**Acceptance Criteria**:

```bash
# 安裝 Laravel Excel 套件
composer require maatwebsite/excel

# 測試 XLSX 匯入
php artisan test --filter=ImportMerchantProductsTest
# Assert: 所有測試通過

# 建立測試 XLSX 檔案 (透過 tinker)
php artisan tinker --execute="
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

\$spreadsheet = new Spreadsheet();
\$sheet = \$spreadsheet->getActiveSheet();
\$sheet->fromArray([
    ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
    ['SKU001', 'Test Product', 'Description here', 'https://example.com/p1', 'https://example.com/img1.jpg', '99.99', 'Electronics']
], null, 'A1');
\$writer = new Xlsx(\$spreadsheet);
\$writer->save(storage_path('app/test.xlsx'));
echo 'Created test.xlsx';
"

# 驗證匯入成功 (透過 tinker 模擬)
php artisan tinker --execute="
\$merchant = App\\Models\\Merchant::factory()->create();
\$action = new App\\Actions\\ImportMerchantProductsAction();
\$result = \$action->execute(\$merchant, storage_path('app/test.xlsx'));
echo \$result['imported_count'];
"
# Assert: 輸出 1

# 驗證 embedding job 已排程
php artisan tinker --execute="Queue::size('default')"
# Assert: > 0
```

**XLSX Schema**:

| 欄位          | 必填 | 說明              |
|-------------|----|-----------------|
| external_id | ✅  | 商家的原始 SKU/ID    |
| title       | ✅  | 商品名稱 (max 255)  |
| description | ❌  | 商品描述 (max 5000) |
| url         | ✅  | 商品頁面 URL        |
| image_url   | ❌  | 商品圖片 URL        |
| price       | ❌  | 價格 (數字)         |
| category    | ❌  | 類別路徑            |

**Commit**: YES

- Message: `feat(import): add XLSX product import with validation`
- Files: `app/Actions/ImportMerchantProductsAction.php`, `app/Imports/MerchantProductsImport.php`,
  `tests/Feature/ImportMerchantProductsTest.php`

---

### Task 6: Filament 商家管理 Resource

**What to do**:

- 建立 `MerchantResource` (CRUD)
- 建立 `MerchantProductResource` (查看/刪除，無直接編輯)
- 建立 `MerchantApiKeyResource` (管理 API Keys)
- 實作 XLSX 匯入 Action
- 顯示 embedding 狀態 (pending/completed/failed)

**Must NOT do**:

- 不要加入使用量統計 (Phase 2)
- 不要加入 billing 功能
- 不要允許直接編輯商品 (只能重新匯入)

**Recommended Agent Profile**:

- **Category**: `visual-engineering`
- **Skills**: [`pest-testing`]
    - Filament Resource 測試

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 2 (with Tasks 4, 5)
- **Blocks**: Task 10
- **Blocked By**: Task 2

**References**:

- `app/Filament/Resources/` - 現有 Resource 結構
- `search-docs` 查詢 "filament resource", "filament action"
- `app/Filament/Admin/` - Admin panel 結構

**Acceptance Criteria**:

```bash
# 測試 Filament Resource
php artisan test --filter=MerchantResourceTest
# Assert: 所有測試通過

# 驗證 Resource 存在
php artisan route:list | grep merchants
# Assert: 顯示 merchants 相關路由

# Playwright 驗證 (由測試執行):
# 1. 登入 admin panel
# 2. 導航到 Merchants
# 3. 建立新商家
# 4. 上傳 XLSX
# 5. 驗證商品列表
# 6. 驗證 API Key 生成
```

**Commit**: YES

- Message: `feat(filament): add Merchant management resources`
- Files: `app/Filament/Admin/Resources/Merchant*.php`, `tests/Feature/Filament/MerchantResourceTest.php`

---

### Task 7: 相似商品推薦 API

**What to do**:

- 建立 API 路由: `POST /api/widget/v1/similar`
- 實作 `SimilarProductsController`
- 輸入: `product_id` (商家的 external_id)
- 輸出: 相似商品列表 (id, title, url, image_url, price, score)
- 加入 rate limiting

**Must NOT do**:

- 不要實作搜尋 API (Phase 2)
- 不要實作個人化推薦
- 不要加入 analytics 追蹤

**Recommended Agent Profile**:

- **Category**: `unspecified-high`
- **Skills**: [`pest-testing`]
    - API 整合測試

**Parallelization**:

- **Can Run In Parallel**: NO
- **Parallel Group**: Wave 3 (sequential)
- **Blocks**: Task 8
- **Blocked By**: Task 4

**References**:

- `routes/api.php` - 現有 API 路由結構
- `app/Http/Controllers/Api/` - 現有 API Controller 結構
- `app/Http/Requests/` - Form Request 模式

**Acceptance Criteria**:

```bash
# 測試 API
php artisan test --filter=SimilarProductsApiTest
# Assert: 所有測試通過

# 驗證 API 端點 (需要有效 token)
curl -X POST http://localhost/api/widget/v1/similar \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{"product_id": "SKU001", "limit": 5}'
# Assert: 200 OK
# Assert: Response 包含 products 陣列
# Assert: 每個 product 有 id, title, url, image_url, price, score

# 驗證 rate limiting
for i in {1..100}; do curl -s ...; done
# Assert: 後續請求回傳 429
```

**API Response Schema**:

```json
{
  "success": true,
  "data": {
    "products": [
      {
        "id": "SKU002",
        "title": "Similar Product",
        "url": "https://example.com/p2",
        "image_url": "https://example.com/img2.jpg",
        "price": 89.99,
        "score": 0.92
      }
    ]
  },
  "meta": {
    "query_time_ms": 45
  }
}
```

**Commit**: YES

- Message: `feat(api): add similar products recommendation API`
- Files: `app/Http/Controllers/Api/Merchant/SimilarProductsController.php`, `routes/api.php`,
  `tests/Feature/Api/SimilarProductsApiTest.php`

---

### Task 8: Widget Loader & Bundle

**What to do**:

- 建立 Widget loader script (< 2KB)
- 建立 Widget bundle (< 50KB gzipped)
- 實作 iframe 隔離架構
- 支援主題色配置 (3 色: primary, background, text)
- 實作 postMessage 通訊

**Must NOT do**:

- 不要加入搜尋功能 (Phase 2)
- 不要支援完全自訂 CSS
- 不要加入 analytics 追蹤

**Recommended Agent Profile**:

- **Category**: `visual-engineering`
- **Skills**: [`frontend-ui-ux`, `tailwindcss-development`]
    - Widget UI 設計
    - Tailwind 樣式

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 3 (with Task 9)
- **Blocks**: Task 10
- **Blocked By**: Task 7

**References**:

- PostHog/Typeform embed patterns (研究結果)
- `resources/js/` - 現有 JS 結構
- `vite.config.js` - 建置配置

**Acceptance Criteria**:

```bash
# 建置 Widget
pnpm run build:widget
# Assert: 產生 public/widget/v1/loader.js
# Assert: 產生 public/widget/v1/bundle.js

# 驗證 loader 大小
wc -c public/widget/v1/loader.js
# Assert: < 2048 bytes

# 驗證 bundle 大小 (gzipped)
gzip -c public/widget/v1/bundle.js | wc -c
# Assert: < 51200 bytes

# Playwright 驗證:
# 1. 建立測試頁面嵌入 Widget
# 2. 驗證 Widget 載入
# 3. 驗證顯示相似商品
# 4. 驗證主題色套用
```

**Widget Embed Code**:

```html
<script>
  (function (w, d, s, o, f, js, fjs) {
    w['UnlockingRec'] = o;
    w[o] =
      w[o] ||
      function () {
        (w[o].q = w[o].q || []).push(arguments);
      };
    js = d.createElement(s);
    fjs = d.getElementsByTagName(s)[0];
    js.id = o;
    js.src = f;
    js.async = 1;
    fjs.parentNode.insertBefore(js, fjs);
  })(
    window,
    document,
    'script',
    'unlockingRec',
    'https://widget.unlocking.com/widget/v1/loader.js',
  );

  unlockingRec('init', {
    publicKey: 'pk_xxxxx',
    productId: 'CURRENT_PRODUCT_SKU',
    container: '#recommendation-widget',
    theme: {
      primaryColor: '#3B82F6',
      backgroundColor: '#FFFFFF',
      textColor: '#1F2937',
    },
  });
</script>
<div id="recommendation-widget"></div>
```

**Commit**: YES

- Message: `feat(widget): add embeddable recommendation widget`
- Files: `resources/widget/`, `vite.config.widget.js`, `public/widget/`

---

### Task 9: Token 認證與網域限制

**What to do**:

- 實作 token 交換端點: `POST /api/widget/v1/auth/token`
- 輸入: public_key + origin domain
- 輸出: 短效 JWT token (TTL: 1 hour)
- 驗證 origin 在 `allowed_domains` 中
- 實作 token 驗證 middleware

**Must NOT do**:

- 不要實作 OAuth 流程
- 不要儲存 token (stateless JWT)
- 不要允許無網域限制的 key

**Recommended Agent Profile**:

- **Category**: `unspecified-high`
- **Skills**: [`pest-testing`]
    - 安全相關測試

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 3 (with Task 8)
- **Blocks**: Task 10
- **Blocked By**: Task 7

**References**:

- `app/Http/Middleware/` - 現有 middleware 結構
- Laravel Sanctum docs - token 模式參考
- `config/auth.php` - 認證配置

**Acceptance Criteria**:

```bash
# 測試 token 認證
php artisan test --filter=WidgetAuthTest
# Assert: 所有測試通過

# 驗證 token 交換
curl -X POST http://localhost/api/widget/v1/auth/token \
  -H "Content-Type: application/json" \
  -H "Origin: https://allowed-domain.com" \
  -d '{"public_key": "pk_xxxxx"}'
# Assert: 200 OK
# Assert: Response 包含 token, expires_in

# 驗證網域限制
curl -X POST http://localhost/api/widget/v1/auth/token \
  -H "Content-Type: application/json" \
  -H "Origin: https://not-allowed.com" \
  -d '{"public_key": "pk_xxxxx"}'
# Assert: 403 Forbidden
# Assert: Error message 說明網域不允許

# 驗證 token 可用於 API
curl -X POST http://localhost/api/widget/v1/similar \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{"product_id": "SKU001"}'
# Assert: 200 OK
```

**Commit**: YES

- Message: `feat(auth): add widget token exchange with domain restriction`
- Files: `app/Http/Controllers/Api/Merchant/AuthController.php`, `app/Http/Middleware/ValidateWidgetToken.php`,
  `tests/Feature/Api/WidgetAuthTest.php`

---

### Task 10: Merchant Portal (自助入口)

**What to do**:

- 建立獨立的 Filament Panel: `merchant`
- 實作商家登入/註冊
- 顯示 embed code snippet
- 管理 API Keys (生成/撤銷)
- 設定主題色
- XLSX 商品上傳

**Must NOT do**:

- 不要加入 billing/訂閱管理
- 不要顯示使用量統計
- 不要允許商品直接編輯

**Recommended Agent Profile**:

- **Category**: `visual-engineering`
- **Skills**: [`pest-testing`, `tailwindcss-development`]
    - Filament Panel 建置
    - UI 設計

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 4 (with Task 11)
- **Blocks**: Task 12
- **Blocked By**: Tasks 5, 6, 8, 9

**References**:

- `app/Filament/Member/` - 現有 Member panel (如有)
- Filament Multi-Panel docs
- `config/filament.php` - Panel 配置

**Acceptance Criteria**:

```bash
# 測試 Merchant Portal
php artisan test --filter=MerchantPortalTest
# Assert: 所有測試通過

# 驗證路由
php artisan route:list | grep merchant
# Assert: 顯示 /merchant 相關路由

# Playwright 驗證:
# 1. 訪問 /merchant/login
# 2. 註冊新商家
# 3. 上傳 CSV
# 4. 生成 API Key
# 5. 複製 embed code
# 6. 設定主題色
```

**Commit**: YES

- Message: `feat(portal): add merchant self-service portal`
- Files: `app/Filament/Merchant/`, `app/Providers/Filament/MerchantPanelProvider.php`

---

### Task 11: Qdrant Cloud 正式環境

**What to do**:

- 註冊 Qdrant Cloud 帳號
- 配置正式環境 cluster
- 設定環境變數 `QDRANT_API_KEY`, `QDRANT_URL`
- 更新 `QdrantService` 支援 Cloud 連線
- 驗證資料遷移流程

**Must NOT do**:

- 不要修改開發環境配置
- 不要硬編碼 API Key

**Recommended Agent Profile**:

- **Category**: `quick`
- **Skills**: [`developing-with-prism`]
    - 雲端服務配置

**Parallelization**:

- **Can Run In Parallel**: YES
- **Parallel Group**: Wave 4 (with Task 10)
- **Blocks**: Task 12
- **Blocked By**: Task 4

**References**:

- Qdrant Cloud docs: https://qdrant.tech/documentation/cloud/
- `.env.production` - 正式環境變數
- `config/services.php` - 服務配置

**Acceptance Criteria**:

```bash
# 驗證配置
php artisan tinker --execute="config('services.qdrant.url')"
# Assert: 回傳 Qdrant Cloud URL

# 驗證連線 (正式環境)
QDRANT_URL=https://xxx.qdrant.io QDRANT_API_KEY=xxx php artisan tinker --execute="
app(App\\Services\\QdrantService::class)->listCollections()
"
# Assert: 成功回傳 collections 列表
```

**Commit**: YES

- Message: `feat(qdrant): add Qdrant Cloud production configuration`
- Files: `.env.example`, `config/services.php`, `app/Services/QdrantService.php`

---

### Task 12: 整合測試與文件

**What to do**:

- 建立端到端整合測試
- 撰寫商家整合文件 (embed code, 常見問題)
- 驗證完整流程: 註冊 → CSV → Embedding → Widget → 推薦

**Must NOT do**:

- 不要撰寫完整的 API 文件 (Phase 2)
- 不要撰寫技術架構文件

**Recommended Agent Profile**:

- **Category**: `writing`
- **Skills**: [`pest-testing`, `playwright`]
    - 整合測試
    - 文件撰寫

**Parallelization**:

- **Can Run In Parallel**: NO
- **Parallel Group**: Wave 4 (final)
- **Blocks**: None
- **Blocked By**: Tasks 10, 11

**References**:

- `tests/Feature/` - 現有測試結構
- `docs/` - 文件目錄 (如有)

**Acceptance Criteria**:

```bash
# 執行完整測試套件
php artisan test --filter=Semantic
# Assert: 所有測試通過

# Playwright 端到端測試:
# 1. 商家註冊
# 2. 上傳 XLSX (10 商品)
# 3. 等待 embedding 完成
# 4. 在測試頁面嵌入 Widget
# 5. 驗證相似商品顯示
# 6. 點擊推薦商品
# 7. 驗證跳轉正確
```

**Commit**: YES

- Message: `test: add end-to-end integration tests for semantic recommendation`
- Files: `tests/Feature/SemanticRecommendationE2ETest.php`

---

## Commit Strategy

| After Task | Message                                   | Files                    | Verification                          |
|------------|-------------------------------------------|--------------------------|---------------------------------------|
| 1          | `feat(qdrant): add Qdrant to Sail`        | docker-compose.yml       | `sail up -d && curl localhost:6333`   |
| 2          | `feat(models): add Merchant models`       | app/Models/, database/   | `php artisan migrate`                 |
| 3          | `feat(qdrant): add QdrantService`         | app/Services/            | `php artisan test --filter=Qdrant`    |
| 4          | `feat(embedding): add EmbeddingService`   | app/Services/, app/Jobs/ | `php artisan test --filter=Embedding` |
| 5          | `feat(import): add XLSX import`           | app/Actions/             | `php artisan test --filter=Import`    |
| 6          | `feat(filament): add Merchant resources`  | app/Filament/            | `php artisan test --filter=Merchant`  |
| 7          | `feat(api): add similar products API`     | app/Http/Controllers/    | `php artisan test --filter=Similar`   |
| 8          | `feat(widget): add recommendation widget` | resources/widget/        | `pnpm run build:widget`               |
| 9          | `feat(auth): add widget token auth`       | app/Http/Middleware/     | `php artisan test --filter=Auth`      |
| 10         | `feat(portal): add merchant portal`       | app/Filament/Merchant/   | Browser test                          |
| 11         | `feat(qdrant): add Cloud config`          | config/                  | Manual verify                         |
| 12         | `test: add E2E tests`                     | tests/Feature/           | `php artisan test`                    |

---

## Success Criteria

### Verification Commands

```bash
# 完整測試套件
php artisan test --filter=Semantic
# Expected: 所有測試通過

# API 健康檢查
curl -s http://localhost/api/widget/v1/health | jq
# Expected: {"status": "ok"}

# Widget 載入測試
curl -s http://localhost/widget/v1/loader.js | head -1
# Expected: 有效的 JavaScript
```

### Final Checklist

- [x] Qdrant 開發環境可連線
- [ ] Qdrant 正式環境可連線
- [ ] 商家可註冊並上傳 XLSX
- [ ] Embedding 自動生成並儲存
- [ ] Widget 可在外部網頁正確顯示
- [ ] API 響應時間符合要求
- [ ] 所有測試通過
- [ ] 無 "Must NOT Have" 功能被實作

---

## Development Progress

> 記錄時間：2026-02-04

### Wave 1 — 完成 ✅

| Task                  | 狀態 | Commit                  | 測試            |
|-----------------------|----|-------------------------|---------------|
| Task 1: Qdrant 開發環境   | ✅  | `edcfc618`              | 手動驗證 healthz  |
| Task 2: 資料模型          | ✅  | `9fa656be`              | 19 tests pass |
| Task 3: QdrantService | ✅  | `6e0a1d8e` → `7e110fe5` | 9 tests pass  |

### Wave 2 — 完成 ✅

| Task                       | 狀態 | Commit | 測試                                        |
|----------------------------|----|--------|-------------------------------------------|
| Task 4: Embedding Service  | ✅  | 已完成    | EmbedProductJob 運作正常                      |
| Task 5: XLSX Import        | ✅  | 已完成    | ImportMerchantProductsAction 可用           |
| Task 6: Filament Resources | ✅  | 已完成    | MerchantResource, MerchantProductResource |

### Wave 3 — 完成 ✅

| Task                           | 狀態 | 說明                                           |
|--------------------------------|----|----------------------------------------------|
| Task 9: Token 認證與網域限制          | ✅  | JWT + 動態 CORS + Rate Limiting                |
| Task 7: 相似商品推薦 API             | ✅  | POST /api/widget/v1/similar                  |
| Task 8: Widget Loader & Bundle | ✅  | loader.js 0.63KB gzip, bundle.js 1.82KB gzip |

**實作內容**：

- ✅ JWT-based 認證系統 (WidgetJwtService)
- ✅ Token 交換端點 (POST /api/widget/v1/auth/token)
- ✅ 相似商品 API (POST /api/widget/v1/similar)
- ✅ 動態 CORS middleware (WidgetCors)
- ✅ JWT 驗證 middleware (ValidateWidgetToken)
- ✅ Rate limiting (token: 30/min per IP, similar: 60/min per merchant)
- ✅ 原生 JS Widget (無框架依賴)
- ✅ Iframe 隔離架構
- ✅ 主題色配置支援
- ✅ ResizeObserver 自動高度調整

**Widget 檔案大小**：

- `loader.js`: 1.06 KB (gzipped: 0.63 KB) ✅ 遠低於 2KB 限制
- `bundle.js`: 4.47 KB (gzipped: 1.82 KB) ✅ 遠低於 50KB 限制

### Wave 4 — 待開始

| Task                     | 說明                      | 狀態    |
|--------------------------|-------------------------|-------|
| Task 10: Merchant Portal | 商家自助入口 (Filament Panel) | ⏳ 待開始 |
| Task 11: Qdrant Cloud    | 正式環境配置                  | ⏳ 待開始 |
| Task 12: 整合測試與文件         | E2E 測試與商家整合文件           | ⏳ 待開始 |

**規劃說明**：

- Task 10 需要 Tasks 5, 6, 8, 9 完成後才能開始
- Task 11 可與 Task 10 並行進行
- Task 12 需要所有其他任務完成後進行

---

## 商家 API 使用指南（自行開發前端）

> **使用情境**：第一階段推廣場景，商家想在自己的電商網站商品頁上顯示推薦商品，但希望自行開發前端頁面呈現，不使用我們提供的
> Widget。

### 概述

商家可以直接呼叫我們的 API 端點獲取相似商品推薦，然後用自己的前端框架進行渲染。這個方式提供更大的彈性，讓商家完全掌控推薦商品的呈現樣式。

### 兩步驟流程

```
1. Token 交換: public_key → JWT token (有效期 1 小時)
2. 獲取推薦: JWT token + product_id → 相似商品列表
```

### 步驟 1: Token 交換

**端點**: `POST /api/widget/v1/auth/token`

**請求 Headers**:

```http
Content-Type: application/json
Origin: https://your-domain.com
```

**請求 Body**:

```json
{
  "public_key": "pk_xxxxxxxxxxxxx"
}
```

**成功回應** (200 OK):

```json
{
  "success": true,
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "expires_in": 3600
}
```

**錯誤回應**:

- `400`: 缺少必要參數
- `401`: API Key 無效或已過期
- `403`: 來源網域不在允許清單中

**注意事項**:

- `Origin` header 必須與您在後台設定的 `allowed_domains` 相符
- Token 有效期為 1 小時，建議快取並在過期前 5 分鐘重新取得
- 支援萬用字元網域: `*.example.com` 可匹配所有子網域

### 步驟 2: 獲取相似商品

**端點**: `POST /api/widget/v1/similar`

**請求 Headers**:

```http
Authorization: Bearer {token}
Content-Type: application/json
```

**請求 Body**:

```json
{
  "product_id": "PRODUCT_SKU_001",
  "limit": 5
}
```

**參數說明**:

- `product_id` (必填): 您的商品 SKU / external_id
- `limit` (選填): 返回數量，預設 5，最大 20

**成功回應** (200 OK):

```json
{
  "success": true,
  "data": {
    "products": [
      {
        "id": "PRODUCT_SKU_002",
        "title": "相似商品名稱",
        "url": "https://your-store.com/products/sku-002",
        "image_url": "https://your-cdn.com/images/sku-002.jpg",
        "price": 1299.0,
        "score": 0.94
      },
      {
        "id": "PRODUCT_SKU_003",
        "title": "另一個相似商品",
        "url": "https://your-store.com/products/sku-003",
        "image_url": "https://your-cdn.com/images/sku-003.jpg",
        "price": 1499.0,
        "score": 0.89
      }
    ]
  },
  "meta": {
    "query_time_ms": 42
  }
}
```

**欄位說明**:

- `id`: 商品的 external_id
- `title`: 商品名稱
- `url`: 商品頁面連結
- `image_url`: 商品圖片 URL (可能為 null)
- `price`: 商品價格 (可能為 null)
- `score`: 相似度分數 (0-1，越高越相似)

**錯誤回應**:

- `401`: Token 無效或過期
- `404`: 找不到指定的商品
- `422`: 商品尚未完成 embedding 處理
- `429`: 超過 rate limit (60 次/分鐘/商家)
- `503`: Qdrant 服務暫時無法使用

### 完整範例

#### Vanilla JavaScript

```html
<!DOCTYPE html>
<html lang="zh-TW">
  <head>
    <meta charset="UTF-8" />
    <title>相似商品推薦</title>
    <style>
      .recommendation-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 16px;
        padding: 16px;
      }
      .product-card {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 12px;
        text-decoration: none;
        color: inherit;
        transition: box-shadow 0.2s;
      }
      .product-card:hover {
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      }
      .product-image {
        width: 100%;
        height: 200px;
        object-fit: cover;
        border-radius: 6px;
      }
      .product-title {
        margin-top: 8px;
        font-weight: 600;
        font-size: 14px;
      }
      .product-price {
        margin-top: 4px;
        color: #3b82f6;
        font-weight: 600;
      }
      .product-score {
        margin-top: 4px;
        color: #9ca3af;
        font-size: 12px;
      }
    </style>
  </head>
  <body>
    <div id="recommendations">載入中...</div>

    <script>
      const API_BASE = 'https://unlocking.test/api/widget/v1';
      const PUBLIC_KEY = 'pk_xxxxxxxxxxxxx';
      const CURRENT_PRODUCT_ID = 'PRODUCT_SKU_001';

      let cachedToken = null;
      let tokenExpiry = null;

      async function getToken() {
        // 檢查快取的 token 是否仍有效 (提前 5 分鐘更新)
        if (cachedToken && tokenExpiry && Date.now() < tokenExpiry - 300000) {
          return cachedToken;
        }

        const response = await fetch(`${API_BASE}/auth/token`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Origin: window.location.origin,
          },
          body: JSON.stringify({ public_key: PUBLIC_KEY }),
        });

        if (!response.ok) {
          const error = await response.json();
          throw new Error(error.message || 'Token 交換失敗');
        }

        const data = await response.json();
        cachedToken = data.token;
        tokenExpiry = Date.now() + data.expires_in * 1000;

        return cachedToken;
      }

      async function fetchSimilarProducts(productId, limit = 5) {
        const token = await getToken();

        const response = await fetch(`${API_BASE}/similar`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({ product_id: productId, limit }),
        });

        if (!response.ok) {
          const error = await response.json();
          throw new Error(error.message || '無法取得推薦商品');
        }

        const data = await response.json();
        return data.data.products;
      }

      function renderProducts(products) {
        const container = document.getElementById('recommendations');

        if (products.length === 0) {
          container.innerHTML = '<p>目前沒有相關推薦商品</p>';
          return;
        }

        container.innerHTML = '<h2>相關推薦商品</h2>';
        const grid = document.createElement('div');
        grid.className = 'recommendation-container';

        products.forEach((product) => {
          const card = document.createElement('a');
          card.className = 'product-card';
          card.href = product.url;
          card.target = '_blank';
          card.rel = 'noopener noreferrer';

          card.innerHTML = `
          ${
            product.image_url
              ? `<img src="${product.image_url}" alt="${product.title}" class="product-image" onerror="this.style.display='none'">`
              : '<div class="product-image" style="background:#f3f4f6;"></div>'
          }
          <div class="product-title">${product.title}</div>
          ${product.price ? `<div class="product-price">NT$ ${product.price.toLocaleString()}</div>` : ''}
          <div class="product-score">相似度 ${Math.round(product.score * 100)}%</div>
        `;

          grid.appendChild(card);
        });

        container.appendChild(grid);
      }

      async function init() {
        try {
          const products = await fetchSimilarProducts(CURRENT_PRODUCT_ID);
          renderProducts(products);
        } catch (error) {
          document.getElementById('recommendations').innerHTML =
            `<p style="color:#EF4444;">載入推薦失敗: ${error.message}</p>`;
        }
      }

      // 頁面載入完成後執行
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
      } else {
        init();
      }
    </script>
  </body>
</html>
```

#### Vue 3 範例

```vue
<template>
  <div class="recommendations">
    <div v-if="loading" class="loading">載入中...</div>
    <div v-else-if="error" class="error">{{ error }}</div>
    <div v-else-if="products.length === 0" class="empty">目前沒有相關推薦商品</div>
    <div v-else>
      <h2>相關推薦商品</h2>
      <div class="product-grid">
        <a
          v-for="product in products"
          :key="product.id"
          :href="product.url"
          class="product-card"
          target="_blank"
          rel="noopener noreferrer"
        >
          <img
            v-if="product.image_url"
            :src="product.image_url"
            :alt="product.title"
            class="product-image"
            @error="handleImageError"
          />
          <div v-else class="product-image placeholder"></div>
          <div class="product-title">{{ product.title }}</div>
          <div v-if="product.price" class="product-price">
            NT$ {{ product.price.toLocaleString() }}
          </div>
          <div class="product-score">相似度 {{ Math.round(product.score * 100) }}%</div>
        </a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const API_BASE = 'https://unlocking.test/api/widget/v1';
const PUBLIC_KEY = 'pk_xxxxxxxxxxxxx';

const props = defineProps({
  productId: {
    type: String,
    required: true,
  },
  limit: {
    type: Number,
    default: 5,
  },
});

const products = ref([]);
const loading = ref(true);
const error = ref(null);
let cachedToken = null;
let tokenExpiry = null;

async function getToken() {
  if (cachedToken && tokenExpiry && Date.now() < tokenExpiry - 300000) {
    return cachedToken;
  }

  const response = await fetch(`${API_BASE}/auth/token`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Origin: window.location.origin,
    },
    body: JSON.stringify({ public_key: PUBLIC_KEY }),
  });

  if (!response.ok) {
    const data = await response.json();
    throw new Error(data.message || 'Token 交換失敗');
  }

  const data = await response.json();
  cachedToken = data.token;
  tokenExpiry = Date.now() + data.expires_in * 1000;

  return cachedToken;
}

async function fetchSimilarProducts() {
  try {
    loading.value = true;
    error.value = null;

    const token = await getToken();

    const response = await fetch(`${API_BASE}/similar`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Authorization: `Bearer ${token}`,
      },
      body: JSON.stringify({
        product_id: props.productId,
        limit: props.limit,
      }),
    });

    if (!response.ok) {
      const data = await response.json();
      throw new Error(data.message || '無法取得推薦商品');
    }

    const data = await response.json();
    products.value = data.data.products;
  } catch (err) {
    error.value = err.message;
  } finally {
    loading.value = false;
  }
}

function handleImageError(event) {
  event.target.style.display = 'none';
}

onMounted(() => {
  fetchSimilarProducts();
});
</script>

<style scoped>
.recommendations {
  padding: 16px;
}

.product-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
  margin-top: 12px;
}

.product-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px;
  text-decoration: none;
  color: inherit;
  transition: box-shadow 0.2s;
}

.product-card:hover {
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.product-image {
  width: 100%;
  height: 200px;
  object-fit: cover;
  border-radius: 6px;
}

.product-image.placeholder {
  background: #f3f4f6;
}

.product-title {
  margin-top: 8px;
  font-weight: 600;
  font-size: 14px;
}

.product-price {
  margin-top: 4px;
  color: #3b82f6;
  font-weight: 600;
}

.product-score {
  margin-top: 4px;
  color: #9ca3af;
  font-size: 12px;
}

.loading,
.error,
.empty {
  text-align: center;
  padding: 32px;
  color: #9ca3af;
}

.error {
  color: #ef4444;
}
</style>
```

**使用方式**:

```vue
<template>
  <div>
    <h1>{{ currentProduct.title }}</h1>
    <!-- 商品詳細資訊 -->

    <ProductRecommendations :product-id="currentProduct.sku" :limit="5" />
  </div>
</template>

<script setup>
import ProductRecommendations from './ProductRecommendations.vue';

const currentProduct = {
  title: '商品名稱',
  sku: 'PRODUCT_SKU_001',
};
</script>
```

### 錯誤處理

建議實作完整的錯誤處理機制:

```javascript
async function fetchWithRetry(url, options, retries = 3) {
  for (let i = 0; i < retries; i++) {
    try {
      const response = await fetch(url, options);

      // 處理 rate limit
      if (response.status === 429) {
        const retryAfter = response.headers.get('Retry-After') || 60;
        await new Promise((resolve) => setTimeout(resolve, retryAfter * 1000));
        continue;
      }

      return response;
    } catch (error) {
      if (i === retries - 1) throw error;
      await new Promise((resolve) => setTimeout(resolve, 1000 * Math.pow(2, i)));
    }
  }
}
```

### 效能優化建議

1. **Token 快取**: Token 有效期為 1 小時，建議快取在記憶體或 localStorage 中
2. **請求合併**: 同一頁面多次呼叫時，可以合併為單一請求
3. **延遲載入**: 對於頁面下方的推薦區塊，可使用 Intersection Observer 延遲載入
4. **錯誤重試**: 實作指數退避重試機制處理暫時性錯誤
5. **CDN 圖片**: 確保 `image_url` 使用 CDN 加速

### Rate Limit 限制

- **Token 交換**: 30 次/分鐘/IP
- **相似商品 API**: 60 次/分鐘/商家

建議在前端實作 rate limit 追蹤，避免超過限制。

### 安全注意事項

1. **Public Key**: 可安全地暴露在前端代碼中
2. **Token**: 應在前端快取，但不要持久化儲存 (如 localStorage)
3. **CORS**: 確保您的網域已在後台 `allowed_domains` 中設定
4. **HTTPS**: 正式環境必須使用 HTTPS

---

### Architectural Decisions (開發中決定)

以下是規劃階段未定義、開發過程中實際決定的項目：

**1. Merchant 認證**

- 決定：`Merchant` 模型帶 `user_id` FK，綁定現有 `User`。
- 理由：重用 Laravel Breeze + Filament 已有的認證流程，避免獨立認證系統的維護負擔。
- 影響：Task 10 Merchant Portal 不需要獨立的登入系統，直接透過 User 模型進入對應 panel。

**2. Widget Bundle 技術**

- 決定：原生 JS（不用 Vue）。
- 理由：Vue runtime 約 40KB gzip，加上組件本身無法滿足 < 50KB 的 bundle 約束。
- 影響：Task 8 Widget 開發時直接寫原生 JS，不經過 Vite Vue 打包。

**3. CORS 策略**

- 決定：動態設定 `Access-Control-Allow-Origin`，根據請求的 `Origin` header 對照該商家的 `allowed_domains`。
- 理由：每個商家嵌入網域不同，無法用靜態清單。
- 影響：Task 9 Token 認證的 middleware 同時處理 CORS preflight。

**4. Qdrant 部署**

- 決定：開發用 Docker self-hosted（Sail），正式環境待評估（Task 11）。

**5. 跨語言語義相似度**

- 研究：驗證 OpenAI text-embedding-3-small 對繁體中文、簡體中文、英文的跨語言語義對齊能力。
- 結論：跨語言推薦基本可行，繁簡互推可靠性極高（90%+ 相似度）。
- 影響：當前 70% 相似度閾值已能涵蓋大部分跨語言場景。

---

## 跨語言語義相似度研究

> **研究日期**: 2026-02-07
> **Embedding 模型**: OpenAI text-embedding-3-small (1536 維)
> **測試目的**: 驗證同一商品在不同語言描述下的向量相似度，評估跨語言推薦可行性

### 實驗方法

對相同商品的繁體中文、簡體中文、英文描述生成 embedding，使用餘弦相似度 (cosine similarity) 計算向量間的相似程度。

**餘弦相似度公式**：

```
cos(θ) = (A · B) / (||A|| × ||B||)
```

範圍為 0-1，越接近 1 表示越相似。

### 核心發現

| 語言組合              | 平均相似度      | 範圍     | 評級         |
|-------------------|------------|--------|------------|
| 🇹🇼 繁體 ↔ 🇨🇳 簡體 | **90.75%** | 87-96% | 非常相似 ⭐⭐⭐⭐⭐ |
| 🇹🇼 繁體 ↔ 🇬🇧 英文 | **70.01%** | 55-82% | 相當相似 ⭐⭐⭐⭐  |
| 🇨🇳 簡體 ↔ 🇬🇧 英文 | **72.68%** | 58-85% | 相當相似 ⭐⭐⭐⭐  |

**關鍵洞察**：

- 繁簡中文版本間相似度比跨語言高出 **20.74%**
- OpenAI 模型的多語言語義對齊能力超出預期
- 國際品牌（含型號）跨語言相似度更高

### 詳細測試案例

#### 案例 1: 3C 產品 - MacBook Pro

**測試文本**：

- 繁體：`Apple MacBook Pro 14吋 M3 晶片 筆記型電腦 太空黑`
- 簡體：`Apple MacBook Pro 14英寸 M3 芯片 笔记本电脑 太空黑`
- 英文：`Apple MacBook Pro 14-inch M3 chip Laptop Space Black`

**相似度**：

- 繁 ↔ 簡: **93.99%** ✨
- 繁 ↔ 英: **82.73%**
- 簡 ↔ 英: **85.34%**

**分析**：品牌名 (Apple)、產品型號 (MacBook Pro M3) 作為跨語言錨點，即使描述性詞彙不同，語義仍高度對齊。

#### 案例 2: 3C 產品 - Sony 耳機

**測試文本**：

- 繁體：`Sony WH-1000XM5 無線降噪耳機 黑色`
- 簡體：`Sony WH-1000XM5 无线降噪耳机 黑色`
- 英文：`Sony WH-1000XM5 Wireless Noise Cancelling Headphones Black`

**相似度**：

- 繁 ↔ 簡: **95.82%** ✨ (最高)
- 繁 ↔ 英: **81.02%**
- 簡 ↔ 英: **84.56%**

**分析**：型號碼 (WH-1000XM5) 提供強特徵信號，繁簡相似度超過 95%，接近同語言水準。

#### 案例 3: 服飾 - Uniqlo T恤

**測試文本**：

- 繁體：`Uniqlo 男裝 純棉圓領T恤 白色 L號`
- 簡體：`Uniqlo 男装 纯棉圆领T恤 白色 L码`
- 英文：`Uniqlo Men Pure Cotton Crew Neck T-Shirt White Size L`

**相似度**：

- 繁 ↔ 簡: **89.35%**
- 繁 ↔ 英: **73.77%**
- 簡 ↔ 英: **75.36%**

**分析**：通用商品類別，繁簡仍保持近 90% 相似度，但中英差距開始擴大（描述性詞彙比重增加）。

#### 案例 4: 食品 - 義美夾心酥 ⚠️

**測試文本**：

- 繁體：`義美 巧克力夾心酥 經典原味 200公克`
- 簡體：`义美 巧克力夹心酥 经典原味 200克`
- 英文：`I-Mei Chocolate Sandwich Cookies Classic Original 200g`

**相似度**：

- 繁 ↔ 簡: **87.07%**
- 繁 ↔ 英: **55.23%** ⚠️ (最低)
- 簡 ↔ 英: **58.11%**

**分析**：

- 本土品牌「義美」音譯為「I-Mei」，語義連結較弱
- 「夾心酥」vs「Sandwich Cookies」概念對應不完全
- 文化特定商品的翻譯語義損失較大

### 影響與建議

#### 對推薦系統的影響

| 場景       | 相似度範圍  | 推薦可靠度    | 建議       |
|----------|--------|----------|----------|
| 繁簡互推     | 87-96% | ⭐⭐⭐⭐⭐ 極高 | 可視為同語言處理 |
| 國際品牌中英互推 | 80-85% | ⭐⭐⭐⭐⭐ 極高 | 品牌型號是強錨點 |
| 通用商品中英互推 | 70-75% | ⭐⭐⭐⭐ 高   | 當前閾值可涵蓋  |
| 本土品牌中英互推 | 55-65% | ⭐⭐⭐ 中等   | 需降低閾值或標註 |

#### 當前系統閾值驗證

查看相似度判讀標準 ([related-products.blade.php:55-61](resources/views/filament/resources/merchant-product-resource/related-products.blade.php#L55-L61))：

```php
$scoreColor = match(true) {
    $score >= 80 => 'emerald',  // 非常相似 (繁簡互推會在這)
    $score >= 70 => 'blue',     // 相當相似 (中英互推會在這) ✅
    $score >= 60 => 'amber',    // 有關聯   (文化特定商品)
    $score >= 50 => 'orange',   // 弱關聯
    default => 'gray',          // 相關性低
};
```

**結論**：✅ **當前 70% 閾值設計合理**，已能涵蓋大部分跨語言推薦場景。

#### 商家使用建議

**1. 單語言優先 (推薦) ✅**

```
商家 A (繁中站) → 所有商品使用繁體中文
商家 B (英文站) → 所有商品使用英文
```

- 優點：推薦品質最佳（90%+ 相似度）
- 適用：單一市場、單一語言的電商

**2. 多語言分離管理**

```
商家 A - 繁中站 (merchant_id: 1) → merchant_1 collection
商家 A - 英文站 (merchant_id: 2) → merchant_2 collection
```

- 優點：各語言獨立推薦，品質高
- 適用：跨市場經營、語言版本分離的大型電商

**3. 混合語言 (需調整)**

```
同一商家混用繁中 + 英文商品 → 需降低推薦閾值至 0.6
```

- 優點：彈性高，適合過渡期
- 缺點：推薦相關性略降
- 適用：多語言混合目錄（如國際購物平台）

#### 技術優化方向

若未來需支援跨語言推薦增強：

```php
// app/Services/QdrantService.php
public function searchByPointId(string $collection, int $pointId, int $limit = 10): array
{
    $results = Qdrant::collection($collection)
        ->searchByPointId($pointId)
        ->withPayload()
        ->limit($limit)
        ->scoreThreshold(0.6)  // ← 可根據商家語言策略調整
        ->get()
        ->toArray();

    // 可選：標記跨語言推薦
    return array_map(function ($item) {
        if ($item['score'] < 0.7 && $item['score'] >= 0.6) {
            $item['meta']['is_cross_language_match'] = true;
        }
        return $item;
    }, $results);
}
```

### 研究結論

| 結論          | 說明                    |
|-------------|-----------------------|
| ✅ 繁簡互推高度可靠  | 90%+ 相似度，可視為同語言商品     |
| ✅ 國際品牌跨語言優異 | 品牌型號作為錨點，中英可達 80%+    |
| ✅ 通用商品跨語言可行 | 70%+ 相似度，符合當前「相當相似」標準 |
| ⚠️ 本土品牌需注意  | 文化特定商品相似度可能降至 55-65%  |
| 💡 當前閾值設計合理 | 70% 閾值已能涵蓋主流跨語言場景     |
| 🎯 建議統一語言   | 單一商家單一語言可獲最佳推薦品質      |

**OpenAI text-embedding-3-small 的跨語言語義對齊能力超出預期**，為多語言商品推薦提供了堅實的技術基礎。

---

### Package: lalalili/qdrant-laravel Fork

原計畫使用 `qdrant/qdrant-php`，該套件實際不存在。替代套件 `mcpuishor/qdrant-laravel` 功能完整但維護不活跃（v0.1.0，上游幾乎不動），且含有數個
bug。

**決定：Fork + 自行維護。**

Fork 位置：`https://github.com/lalalili/qdrant-laravel`

#### Fork 修改歷史

| 版本                 | 內容                                                                                                                                                                 |
|--------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| v0.1.0 (upstream)  | 原始版本                                                                                                                                                               |
| `fec4eca`          | **Bug fix** — `Schema::create()` 傳入 Vector DTO 後直接被當 array 存取炸出；`QdrantTransport::delete/patch` 將 `$response->json()`（已是 array）再包入 `json_decode`                   |
| v0.2.0 (`586f98b`) | **Cleanup + Feature** — 移除 `Response()` 建立式裡5處多餘的 `true` 參數；`Search::raw()` 自動展平 query API 的 `{ points: [...] }` 巢套結構（`groupBy` 模式不動）；`composer.json` 補 PHP `^8.4` |

#### Composer 接入方式

```json
// composer.json
"repositories": [
{"type": "git", "url": "https://github.com/lalalili/qdrant-laravel.git"}
],
"require": {
"mcpuishor/qdrant-laravel": "^0.2.0"
}
```

- 套件名稱保持 `mcpuishor/qdrant-laravel`（namespace 不變，所有 import 不需修動）。
- 新增功能或修 bug → 直接在 fork 上開分支、打 tag → 主項目 `composer update` 即可。
- 上游幾乎不活跃，目前不需要定期 sync。

#### 後續開發注意事項

- **`groupBy` 搜尋模式**：`Search::raw()` 裡只展平了非 groupBy 路徑。若後續需要 groupBy，`{ groups: [...] }` 的回傳格式需要另外處理（或在
  fork 裡補）。
- **Filter API**：該套件沒有 `where()` 方法。正確用法是 `->must($field, FilterConditions::MATCH, $value)`（equality match），
  `->should()` 做 OR，`->mustNot()` 做排除。見 `HasFilters` trait。
- **索引時間**：Qdrant 插入點後需要約 500ms 才能被搜尋命中。測試中用 `usleep(500_000)` 避免 race
  condition。生產環境不受影響（用戶不會在插入后立即搜尋同筆數據）。

---

### Plan vs Reality — 修正記錄

以下是規劃文件內容與實際開發中發現的偏差：

| 規劃內容                                          | 實際情況                                        | 修正說明                                                         |
|-----------------------------------------------|---------------------------------------------|--------------------------------------------------------------|
| Task 3 安裝 `qdrant/qdrant-php`                 | 該套件不存在，改用 `mcpuishor/qdrant-laravel` (fork) | 見 Fork 章節                                                    |
| Task 3 建立 `QdrantServiceInterface`            | 未建立介面                                       | 目前僅一個實作，YAGNI。若後續需要 mock 或替換 (如 Qdrant Cloud vs local)，再提取介面 |
| Task 2 `merchants` 表無 `user_id`               | Migration 加入了 `user_id` FK → `users`        | 配合「Merchant 認證」決定，商家登入透過 User 模型                             |
| Task 1 `.env` 用 `QDRANT_HOST` + `QDRANT_PORT` | 改為單一 `QDRANT_HOST=http://qdrant:6333`       | `mcpuishor/qdrant-laravel` 期待完整 URL，不接受分開的 host + port       |

---

### Wave 2 Preparation Notes

開始 Task 4–6 前，以下是開發中發現的必須了解的內容：

**Task 4 (EmbeddingService)**

- Prism embedding API 已安裝（`prism-php/prism ^0.99.11`）。
- 參考 `config/prism.php` 的 provider 設定，`OPENAI_API_KEY` 需設定。
- `config/services.php` 已有 `qdrant.embedding_dimensions = 1536`，對應 `text-embedding-3-small` 的輸出維度。
- `EmbedProductJob` 應該放進 Horizon 已有的 `supervisor-long-running` queue（高耗時任務）。

**Task 5 (XLSX Import)**

- `eightynine/filament-excel-import` 已安裝，可直接在 Filament Resource 裡用，不需另外裝 `maatwebsite/excel`
  。先確認它的能力範圍再決定是否要獨立開 `ImportMerchantProductsAction`。
- 全量替換策略意味著重新匯入時需要清除該商家在 Qdrant 裡的 points（collection 或 point-level），需要確認清理時序。

**Task 6 (Filament Resources)**

- 項目使用 Filament v4。`Grid`、`Section`、`Fieldset` 預設不再全滿寬，需要手動加 `span('full')`。
- Embedding 狀態（pending / completed / failed）建議用計算 column：`embedded_at` 為 null → pending，非 null →
  completed。failed 狀態目前模型裡沒有欄位，可能需要在 Task 4 時補充。
