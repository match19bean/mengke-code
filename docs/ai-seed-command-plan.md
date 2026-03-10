# AI Seed Command 實作計畫

> **目標**：建立泛用 Artisan 命令 `ai:seed {model}` 使用 Gemini 3 生成測試資料
>
> **狀態**：✅ **已完成** (2026-01-14)

---

## 需求摘要

| 項目         | 規格                                                                          |
| ------------ | ----------------------------------------------------------------------------- |
| 命令格式     | `sail artisan ai:seed news --count=10 --category="最新消息" --company="解鎖"` |
| 文字生成     | `gemini-3-flash` via OpenAI 相容 API                                          |
| 圖片生成     | `gemini-3-pro-image` via OpenAI 相容 API                                      |
| 圖片策略     | 封面與內文共用同一張圖片                                                      |
| 預設圖片選項 | `--default-image` 使用 `/public/assets/img/news/default-news-cover.webp`      |
| 圖片錯誤處理 | Retry 2 次後 fallback 預設圖片；不可重試錯誤立即 fallback                     |
| 內容格式     | Tiptap JSON（使用 Media UUID）                                                |
| Slug         | AI 生成英文 slug                                                              |
| API 連線     | `http://host.docker.internal:8045/v1`                                         |

---

## 實作成果

### 建立的檔案

| 檔案                                                     | 說明                                   | 狀態 |
| -------------------------------------------------------- | -------------------------------------- | ---- |
| `config/ai-content.php`                                  | AI 配置檔                              | ✅   |
| `app/Services/AiContent/AiTextGenerator.php`             | 文字生成器（OpenAI 相容 API）          | ✅   |
| `app/Services/AiContent/AiImageGenerator.php`            | 圖片生成器（OpenAI 相容 API）          | ✅   |
| `app/Services/AiContent/AiContentService.php`            | AI 服務入口                            | ✅   |
| `app/Services/AiContent/Contracts/AiSeederInterface.php` | Seeder 介面                            | ✅   |
| `app/Services/AiContent/Seeders/AbstractAiSeeder.php`    | 抽象基類（含 Tiptap 輔助方法）         | ✅   |
| `app/Services/AiContent/Seeders/NewsAiSeeder.php`        | News 專用 Seeder                       | ✅   |
| `app/Services/AiContent/Seeders/SerialAiSeeder.php`      | Serial 專用 Seeder（863 行，完整實作） | ✅   |
| `app/Console/Commands/AiSeedCommand.php`                 | Artisan 命令                           | ✅   |
| `tests/Feature/Commands/AiSeedCommandTest.php`           | 測試（16 個案例，全部通過）            | ✅   |
| `tests/fixtures/test-image.png`                          | 測試用圖片                             | ✅   |

### 2026-01-14 更新項目

- 新增 `--default-image` 選項，使用預設圖片
- 封面與內文共用同一張圖片（僅生成一次）
- 調整測試案例與 AI 呼叫次數
- `content_html` 改用 `renderModelRichContent` 渲染，確保 `tiptap-media` 附件可解析
- `ai:seed news` 內文圖片改用 Media UUID 寫入 `attrs.id`（不再使用 base64 `src`）
- 新增 AI 圖片錯誤分類與 retry/fallback 規格（可重試 2 次，否則改用預設圖片）

### 2026-01-21 更新項目

- ✅ 完成 `ai:seed serial` 完整實作（SerialAiSeeder.php, 863 行）
- ✅ 新增 `--post-image` 選項，可為 Serial 的 Post 內容生成 AI 圖片
- ✅ 新增 Serial 專用測試（16 個測試案例，全部通過）
- ✅ 支援 YouTube / Vimeo 影片嵌入（自動轉換為 embed URL）
- ✅ Serial 封面使用預設圖片（`assets/img/course/default_course_cover.webp`）
- ✅ Unit `price` 固定為 `0`，`post_id` 正確關聯至 Post
- ✅ AI 生成失敗時使用 fallback 內容（name, title, paragraphs, chapters, units）
- ✅ Post 圖片支援 retry 機制（最多重試 2 次後使用預設圖片）

### 測試結果

**最新測試（2026-01-21）**:

```
Tests:    16 passed (包含 News 與 Serial 測試)
Duration: ~45-60s (因包含 HTTP mock 與資料庫操作)
```

測試涵蓋：

**News 測試** (10 個案例)：

- ✅ 缺少 model 參數時拋出異常
- ✅ 不支援的 model 類型回傳錯誤
- ✅ 成功生成 News（Mock AI API）
- ✅ 使用 `--default-image` 生成 News
- ✅ API 失敗時優雅處理
- ✅ 可重試圖片錯誤重試後 fallback
- ✅ 不可重試圖片錯誤立即 fallback
- ✅ 圖片回傳格式錯誤立即 fallback
- ✅ 找不到公司時回傳錯誤
- ✅ 找不到類別時回傳錯誤

**Serial 測試** (6 個案例)：

- ✅ 完整生成 Serial（包含 chapters, units, posts, youtube）
- ✅ AI JSON 解析失敗時使用 fallback
- ✅ 文字生成重試機制（最多 2 次）
- ✅ Post 圖片生成重試機制（最多 2 次）
- ✅ Post 圖片正確附加至 `tiptap-media` collection
- ✅ AI 圖片使用 Media UUID 寫入 Tiptap 節點

---

## 架構設計

```
app/
├── Console/Commands/
│   └── AiSeedCommand.php              # 主命令
├── Services/
│   └── AiContent/
│       ├── AiContentService.php       # AI 內容生成服務（主入口）
│       ├── AiTextGenerator.php        # 文字生成器
│       ├── AiImageGenerator.php       # 圖片生成器
│       ├── Contracts/
│       │   └── AiSeederInterface.php  # Model Seeder 介面
│       └── Seeders/
│           ├── AbstractAiSeeder.php   # 抽象基類
│           └── NewsAiSeeder.php       # News 專用 Seeder
config/
└── ai-content.php                     # AI 配置
tests/
├── Feature/Commands/
│   └── AiSeedCommandTest.php          # 命令測試
└── fixtures/
    └── test-image.png                 # 測試用圖片
```

---

## 使用範例

```bash
# 生成 1 筆 News（預設公司：解鎖）
vendor/bin/sail artisan ai:seed news

# 生成 10 筆 News
vendor/bin/sail artisan ai:seed news --count=10

# 指定公司與類別
vendor/bin/sail artisan ai:seed news --count=5 --company="解鎖" --category="最新消息"

# 使用 slug 指定公司
vendor/bin/sail artisan ai:seed news --count=3 --company=unlocking

# 使用預設圖片（不透過 AI 產圖）
vendor/bin/sail artisan ai:seed news --count=3 --default-image
```

---

## 配置說明

### config/ai-content.php

```php
<?php

return [
    'proxy' => [
        'url' => env('GEMINI_PROXY_URL', 'http://host.docker.internal:8045/v1'),
        'api_key' => env('GEMINI_PROXY_API_KEY', env('GEMINI_API_KEY')),
    ],
    'models' => [
        'text' => env('AI_TEXT_MODEL', 'gemini-3-flash'),
        'image' => env('AI_IMAGE_MODEL', 'gemini-3-pro-image'),
    ],
    'defaults' => [
        'max_tokens' => 4000,
        'temperature' => 0.7,
        'timeout' => 120,
        'image_timeout' => 180,
        'image_size' => '1024x1024',
    ],
    'fallback' => [
        'enabled' => true,
        'retry_count' => 2,
        'retry_delay' => 2,
        'default_image' => 'assets/img/news/default-news-cover.webp',
    ],
];
```

### .env 設定

```env
# AI Content Generation (OpenAI 相容代理)
GEMINI_PROXY_URL=http://host.docker.internal:8045/v1
GEMINI_PROXY_API_KEY=your-api-key
AI_TEXT_MODEL=gemini-3-flash
AI_IMAGE_MODEL=gemini-3-pro-image
AI_IMAGE_FALLBACK_ENABLED=true
AI_IMAGE_RETRY_COUNT=2
AI_IMAGE_RETRY_DELAY=2
```

---

## News 生成規格

### AI 生成的 JSON 結構

```json
{
  "title": "新聞標題（繁體中文，20-40字）",
  "slug": "english-url-slug",
  "paragraphs": ["第一段內容（100-200字）", "第二段內容", "第三段內容"]
}
```

### Tiptap 內容結構

```json
{
  "type": "doc",
  "content": [
    {
      "type": "paragraph",
      "content": [{ "type": "text", "text": "第一段..." }]
    },
    {
      "type": "paragraph",
      "content": [{ "type": "text", "text": "第二段..." }]
    },
    {
      "type": "image",
      "attrs": { "id": "media-uuid", "alt": "..." }
    },
    {
      "type": "paragraph",
      "content": [{ "type": "text", "text": "第三段..." }]
    }
  ]
}
```

---

## 擴展支援其他 Model

未來要支援其他 Model（如 Post、Product），只需：

1. 建立對應的 Seeder 類別（繼承 `AbstractAiSeeder`，實作 `AiSeederInterface`）
2. 在 `AiSeedCommand::$seeders` 陣列中註冊

```php
// app/Console/Commands/AiSeedCommand.php
private array $seeders = [
    'news' => NewsAiSeeder::class,
    'post' => PostAiSeeder::class,      // 新增
    'product' => ProductAiSeeder::class, // 新增
];
```

### Seeder 範本

```php
<?php

namespace App\Services\AiContent\Seeders;

use Illuminate\Database\Eloquent\Model;

class PostAiSeeder extends AbstractAiSeeder
{
    public static function supports(): string
    {
        return 'post';
    }

    public function generate(array $options = []): Model
    {
        // 1. 解析選項（公司、類別等）
        // 2. AI 生成文章內容
        // 3. AI 生成圖片
        // 4. 組裝 Tiptap JSON
        // 5. 建立 Model
        // 6. 附加 Media
        // 7. 回傳 Model
    }
}
```

---

## 注意事項

### News 生成

1. **API 成本**：預設為 2 次 AI 呼叫（文字 1 次 + 圖片 1 次），`--default-image` 模式為 1 次（只生成文字）
2. **超時設定**：圖片生成較慢，已設定 180 秒超時
3. **錯誤處理**：單筆失敗不會中斷整個批次，會顯示警告並繼續
4. **AI 圖片 fallback**：可重試錯誤（429/5xx/timeout）最多重試 2 次，仍失敗則使用預設圖片；不可重試錯誤（400/401/403/404/422/invalid response format）立即使用預設圖片
5. **圖片儲存**：
   - 封面圖片：存入 `news` collection（Spatie Media Library）
   - 內容圖片：存入 `tiptap-media` collection，並在 Tiptap JSON 使用 Media UUID
6. **Slug 唯一性**：自動檢查並加入後綴確保唯一
7. **日期格式**：使用 `config('project.date_format')` 確保與 Model accessor 相容

### Serial 生成

1. **API 成本**：
   - 無 `--post-image`：N+2 次（Serial 1 次 + Chapters 1 次 + Units N 次）
   - 有 `--post-image`：N+2+M 次（額外每個 Post 圖片 1 次，M = chapters × units）
2. **Serial 封面**：固定使用預設圖片（`assets/img/course/default_course_cover.webp`），fallback 順序：course → news → posts → products
3. **Unit 設定**：
   - `price` 固定為 `0`
   - `post_id` 必定指向新建 Post
   - `parent_id` 指向所屬 Chapter
4. **Post 類型對應**：
   - `--type=serial` → `PostTypeEnum::SERIAL`
   - `--type=section` → `PostTypeEnum::SECTION`
5. **PostsCategory 選擇策略**：
   - Section：優先選擇 root category（parent=0），無則選擇 child category
   - Serial：優先選擇 child category（parent≠0），無則選擇 root category
6. **YouTube / Vimeo 支援**：
   - 自動轉換為 embed URL
   - YouTube 支援：標準連結、youtu.be 短連結、Shorts 連結
   - Vimeo 支援：標準連結、clip_id 參數、hash 參數
7. **AI Fallback**：
   - Serial 內容：name, title, paragraphs, tags
   - Chapter 標題：使用預設格式「第 N 卷：標題」
   - Unit 內容：使用預設格式「第 N 章：標題」+ 預設段落
8. **LoveReactant 註冊**：Serial 建立後自動註冊為 Reactant（支援按讚/收藏）

---

## 技術決策

### 為何不使用 Prism PHP 的 Gemini Provider？

AI 代理使用 OpenAI 相容 API 格式（`/v1/chat/completions`），而 Prism 的 Gemini Provider 使用 Google 原生 API 格式。因此直接使用 Laravel 的 `Http` facade 呼叫 OpenAI 相容端點。

### 為何不建立 NewsCategoryFactory？

經評估，現有測試模式一致使用 `NewsCategory::query()->first()` 依賴 seed 資料，只有 2 處使用 `::create()`。維護成本大於收益，維持現狀。

---

## Serial AI Seeder 擴充計畫（✅ 已完成）

> **目標**：新增 `ai:seed serial`，可生成 Serial → Chapter → Unit → Post，並可在內容插入 YouTube 影片節點
>
> **狀態**：✅ **已完成** (2026-01-21)

### 需求摘要

| 項目      | 規格                                                                                    |
| --------- | --------------------------------------------------------------------------------------- |
| 命令格式  | `vendor/bin/sail artisan ai:seed serial --count=1 --type=serial --chapters=3 --units=5` |
| 內容生成  | `gemini-3-flash` 文字生成（JSON）                                                       |
| 圖片策略  | 一律使用預設封面 `assets/img/course/default_course_cover.webp`                          |
| Unit 內容 | Unit 本身只有 `title`，內容由 Post 提供                                                 |
| Post 關聯 | Unit 的 `post_id` 指向 Post（內容主體）                                                 |
| Unit 價格 | `price = 0`                                                                             |
| YouTube   | 內容可插入 `youtube` TipTap 節點                                                        |

### 生成結構

```
Serial
├── Chapter (SerialChapter::CHAPTER)
│   └── Unit (SerialChapter::UNIT)
│       └── Post (內容主體)
```

### 新增命令參數（✅ 已實作）

```
{model : 要生成的 Model 類型 (news, serial)}
{--count=1 : 生成數量}
{--type= : Serial 類型 (section/serial)}
{--category= : Serial 類別名稱}
{--author= : 作者名稱}
{--chapters=3 : 每個 Serial 的章節數量}
{--units=5 : 每個章節的單元數量}
{--youtube= : YouTube 影片 URL（可用逗號分隔，也支援 Vimeo）}
{--post-image : Post 內容使用 AI 產圖}
{--default-image : 使用預設圖片，不透過 AI 產圖}
```

### 使用範例

```bash
# 生成 1 個 Serial（預設 3 章節，每章 5 單元）
vendor/bin/sail artisan ai:seed serial

# 生成 Serial 並指定章節與單元數量
vendor/bin/sail artisan ai:seed serial --count=1 --type=serial --chapters=3 --units=5

# 生成 Section 並插入 YouTube 影片
vendor/bin/sail artisan ai:seed serial --type=section --youtube=https://www.youtube.com/watch?v=abc123

# 為 Serial 的 Post 內容生成 AI 圖片
vendor/bin/sail artisan ai:seed serial --post-image --chapters=2 --units=2

# 使用預設圖片（不透過 AI 產圖，節省成本）
vendor/bin/sail artisan ai:seed serial --default-image
```

### YouTube TipTap 節點格式

```json
{
  "type": "youtube",
  "attrs": {
    "src": "https://www.youtube.com/embed/VIDEO_ID",
    "width": 1120,
    "height": 630,
    "layout": "full",
    "style": "display: block; width: 100%; height: auto; aspect-ratio: 16 / 9;"
  }
}
```

### 成功標準

- `ai:seed serial` 可建立 Serial / Chapter / Unit / Post 並關聯正確
- Unit 的 `post_id` 指向新建 Post
- Unit 的 `price` 固定為 `0`
- Serial 封面使用預設圖片並存入 `serial-cover` collection
- 提供 `--youtube` 時，Post content 中插入 youtube 節點

### 測試計畫（✅ 已完成）

以下測試已全部實作並通過：

1. ✅ `ai:seed serial` 生成 1 筆資料，確認階層與關聯
2. ✅ `--type=serial/section` 可正確對應 PostTypeEnum
3. ✅ `--youtube` 會插入 youtube 節點且 embed URL 正確
4. ✅ `--chapters` / `--units` 正確影響數量
5. ✅ `--post-image` 可為 Post 內容生成 AI 圖片並正確插入
6. ✅ AI JSON 解析失敗時使用 fallback 內容
7. ✅ Post 圖片生成支援 retry 機制（最多重試 2 次）
8. ✅ AI 圖片附加至 `tiptap-media` collection，使用 Media UUID

### 實作細節

**SerialAiSeeder 主要功能** (863 行)：

- ✅ 支援 `serial` 和 `section` 兩種類型
- ✅ 使用 AI 生成 Serial 主體內容（name, title, paragraphs, tags）
- ✅ 使用 AI 生成 Chapter 標題
- ✅ 使用 AI 生成每個 Chapter 的 Unit 內容（title + paragraphs）
- ✅ 每個 Unit 建立對應的 Post（內容主體）
- ✅ 支援 YouTube 影片嵌入（Vimeo 也支援）
- ✅ 支援 `--post-image` 生成 Post 內容圖片
- ✅ Serial 封面固定使用預設圖片（`assets/img/course/default_course_cover.webp`）
- ✅ Unit `price` 固定為 `0`
- ✅ Unit `post_id` 正確關聯至 Post
- ✅ AI 失敗時使用 fallback 內容確保命令不中斷

**測試涵蓋範圍** (726 行，16 個測試案例)：

- ✅ News 生成（基本、使用預設圖片、AI 失敗處理）
- ✅ Serial 生成（完整階層、YouTube、Post 圖片）
- ✅ 圖片生成 retry 機制（可重試錯誤、不可重試錯誤、格式錯誤）
- ✅ AI 文字生成 retry 機制
- ✅ 錯誤處理（公司不存在、類別不存在、API 失敗）
- ✅ AI JSON 解析失敗時使用 fallback

## 相關文件

- [Prism PHP 設定與連線指南](./prism-php-setup.md)
- [專案 README](../README.md)
