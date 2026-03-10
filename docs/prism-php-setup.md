# Prism PHP 設定與連線指南

> 本文件說明如何在 Laravel 專案中設定 prism-php/prism 套件，並連接 AI 代理服務。
>
> **更新**：本專案已實作 AI Seed 命令，詳見 [ai-seed-command-plan.md](./ai-seed-command-plan.md)

---

## 目錄

1. [套件安裝](#套件安裝)
2. [基本配置](#基本配置)
3. [WSL + Docker 連線設定](#wsl--docker-連線設定)
4. [OpenAI 相容 API 代理](#openai-相容-api-代理)
5. [使用範例](#使用範例)
6. [實際應用：AI Seed 命令](#實際應用ai-seed-命令)
7. [常見問題](#常見問題)

---

## 套件安裝

```bash
composer require prism-php/prism
```

安裝後會自動產生配置檔：`config/prism.php`

---

## 基本配置

### config/prism.php

```php
<?php

return [
    'prism_server' => [
        'middleware' => [],
        'enabled'    => env('PRISM_SERVER_ENABLED', false),
    ],
    'providers' => [
        'openai' => [
            'url'          => env('OPENAI_URL', 'https://api.openai.com/v1'),
            'api_key'      => env('OPENAI_API_KEY', ''),
            'organization' => env('OPENAI_ORGANIZATION', null),
            'project'      => env('OPENAI_PROJECT', null),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY', ''),
            'url'     => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/models'),
        ],
        // ... 其他 providers
    ],
];
```

### .env 設定

```env
# Google Gemini 官方 API
GEMINI_API_KEY=your-google-api-key
GEMINI_URL=https://generativelanguage.googleapis.com/v1beta/models

# OpenAI 官方 API
OPENAI_API_KEY=your-openai-api-key
OPENAI_URL=https://api.openai.com/v1
```

---

## WSL + Docker 連線設定

當專案運行在 WSL 的 Docker 容器中（如 Laravel Sail），而 AI 代理服務運行在 Windows 主機時，需要特別設定連線方式。

### 網路架構

```
┌─────────────────────────────────────────────────────────┐
│                      Windows Host                        │
│  ┌─────────────────┐                                    │
│  │  AI Proxy       │ ◄── 監聽 0.0.0.0:8045              │
│  │  (port 8045)    │                                    │
│  └─────────────────┘                                    │
│           ▲                                              │
│           │ 可透過以下方式連接：                          │
│           │ • host.docker.internal:8045                  │
│           │ • 192.168.x.x:8045 (Windows IP)              │
│           │ • 172.x.x.1:8045 (WSL Gateway)               │
└───────────┼─────────────────────────────────────────────┘
            │
┌───────────┼─────────────────────────────────────────────┐
│   WSL 2   │                                              │
│  ┌────────┴────────┐                                    │
│  │  Docker         │                                    │
│  │  (Laravel Sail) │                                    │
│  │                 │                                    │
│  │  PHP Container  │ ──► 需連接到 Windows 主機的 8045    │
│  └─────────────────┘                                    │
└─────────────────────────────────────────────────────────┘
```

### 推薦連線方式

**使用 `host.docker.internal`**（Docker 官方提供的主機名）：

```env
# .env
GEMINI_PROXY_URL=http://host.docker.internal:8045/v1
```

### 驗證連線

```bash
# 從 Docker 容器內測試連線
sail shell
curl http://host.docker.internal:8045/v1/models
```

### 其他可用的連線方式

| 方式                   | 說明                      | 範例                               |
| ---------------------- | ------------------------- | ---------------------------------- |
| `host.docker.internal` | Docker 官方主機名（推薦） | `http://host.docker.internal:8045` |
| Windows IP             | 區域網路 IP               | `http://192.168.0.145:8045`        |
| WSL Gateway            | WSL 預設閘道              | `http://172.27.16.1:8045`          |

---

## OpenAI 相容 API 代理

許多 AI 代理服務（如 LiteLLM、OpenRouter、本地代理）提供 OpenAI 相容的 API 格式。

### 判斷 API 格式

```bash
# 測試是否為 OpenAI 相容格式
curl http://your-proxy:port/v1/models

# 如果回傳類似以下格式，則為 OpenAI 相容：
# {"data": [{"id": "gemini-3-flash", "object": "model", ...}]}
```

### 配置 OpenAI 相容代理

由於 Prism 的 Gemini Provider 使用 Google 原生 API 格式，若代理使用 OpenAI 相容格式，應改用 HTTP Client：

#### 方案：直接使用 HTTP Client（本專案採用）

```php
use Illuminate\Support\Facades\Http;

$response = Http::timeout(120)
    ->withHeaders([
        'Authorization' => 'Bearer ' . config('ai-content.proxy.api_key'),
        'Content-Type' => 'application/json',
    ])
    ->post(config('ai-content.proxy.url') . '/chat/completions', [
        'model' => 'gemini-3-flash',
        'messages' => [
            ['role' => 'user', 'content' => '你好'],
        ],
        'max_tokens' => 1000,
    ]);

$text = data_get($response->json(), 'choices.0.message.content');
```

### 自訂配置檔

本專案使用 `config/ai-content.php`：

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
];
```

對應的 `.env`：

```env
# AI Content Generation (OpenAI 相容代理)
GEMINI_PROXY_URL=http://host.docker.internal:8045/v1
GEMINI_PROXY_API_KEY=your-proxy-api-key
AI_TEXT_MODEL=gemini-3-flash
AI_IMAGE_MODEL=gemini-3-pro-image
```

---

## 使用範例

### 文字生成

本專案實作了 `AiTextGenerator` 類別：

```php
use App\Services\AiContent\AiContentService;

$aiService = app(AiContentService::class);

// 簡單文字生成
$text = $aiService->text()->generate('請寫一段關於台灣美食的介紹');

// 帶 system prompt
$text = $aiService->text()->generate(
    prompt: '請寫一段關於台灣美食的介紹',
    systemPrompt: '你是一位專業的美食評論家'
);

// JSON 結構化輸出
$data = $aiService->text()->generateJson(
    prompt: '請列出三種台灣小吃，包含名稱和描述',
    systemPrompt: '回傳 JSON 陣列格式'
);
// 回傳：['珍珠奶茶' => ['name' => '珍珠奶茶', 'description' => '...'], ...]
```

### 圖片生成

```php
use App\Services\AiContent\AiContentService;

$aiService = app(AiContentService::class);

// 生成圖片，回傳暫存檔路徑
$imagePath = $aiService->image()->generate(
    prompt: 'A beautiful sunset over Taipei 101',
    size: '1024x1024'
);

// 可用於 Spatie Media Library
$model->addMedia($imagePath)->toMediaCollection('images');
```

---

## 實際應用：AI Seed 命令

本專案已實作 `ai:seed` 命令，使用上述 AI 服務生成測試資料：

```bash
# 生成 1 筆 News
vendor/bin/sail artisan ai:seed news

# 生成 10 筆 News，指定公司和類別
vendor/bin/sail artisan ai:seed news --count=10 --company="解鎖" --category="最新消息"
```

詳細說明請參考 [AI Seed Command 實作計畫](./ai-seed-command-plan.md)。

### 架構

```
app/Services/AiContent/
├── AiContentService.php        # AI 服務入口
├── AiTextGenerator.php         # 文字生成（OpenAI 相容 API）
├── AiImageGenerator.php        # 圖片生成（OpenAI 相容 API）
├── Contracts/
│   └── AiSeederInterface.php   # Seeder 介面
└── Seeders/
    ├── AbstractAiSeeder.php    # 抽象基類（含 Tiptap 輔助方法）
    └── NewsAiSeeder.php        # News 專用實作
```

---

## 常見問題

### Q1: 連線失敗 (Connection refused)

**原因**：Docker 容器無法連接到 Windows 主機的服務。

**解決方案**：

1. 確認 AI 代理服務正在運行
2. 確認服務監聽 `0.0.0.0` 而非 `127.0.0.1`
3. 檢查 Windows 防火牆設定
4. 使用正確的主機名/IP

```bash
# 測試連線
sail shell
curl -v http://host.docker.internal:8045/v1/models
```

### Q2: 404 Not Found

**原因**：API 路徑格式不匹配。

**解決方案**：

1. 確認代理使用的 API 格式（OpenAI 相容 vs Google 原生）
2. 確認 URL 結尾是否需要 `/v1`

### Q3: 圖片生成超時

**原因**：圖片生成需要較長時間。

**解決方案**：增加超時設定

```php
Http::timeout(180)->post(...);
```

### Q4: Prism Provider 錯誤

**原因**：使用錯誤的 Provider 類型。

**解決方案**：

- Google 原生 API → 使用 `Provider::Gemini`
- OpenAI 相容 API → 使用 `Provider::OpenAI` 或直接使用 HTTP Client（本專案採用）

---

## 可用模型列表（範例）

以下為常見的 OpenAI 相容代理可能支援的模型：

| 類型 | 模型名稱                | 用途                  |
| ---- | ----------------------- | --------------------- |
| 文字 | `gemini-3-flash`        | 快速文字生成          |
| 文字 | `gemini-3-pro`          | 高品質文字生成        |
| 文字 | `gemini-2.5-pro`        | 進階推理              |
| 圖片 | `gemini-3-pro-image`    | 圖片生成（1024x1024） |
| 圖片 | `gemini-3-pro-image-2k` | 高解析度圖片          |

查詢可用模型：

```bash
curl http://your-proxy:port/v1/models | jq '.data[].id'
```

---

## 參考資源

- [prism-php/prism GitHub](https://github.com/prism-php/prism)
- [Prism 官方文件](https://prismphp.com)
- [OpenAI API 文件](https://platform.openai.com/docs/api-reference)
- [Google Gemini API 文件](https://ai.google.dev/docs)
- [AI Seed Command 實作計畫](./ai-seed-command-plan.md)
