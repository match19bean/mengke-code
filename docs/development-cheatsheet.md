# 開發操作小抄（Development Cheatsheet）

> 承接根目錄 `README.md` 的操作型筆記，提供團隊日常開發與維護速查。

**最後更新**：2026-03-04  
**適用對象**：既有團隊成員（Laravel + Filament + 前端整合）

## Filament 常用命令

### 建立 Resource

```bash
./vendor/bin/sail artisan make:filament-resource User --generate --soft-deletes
```

- `--generate`：自動產生 forms / tables
- `--view`：產生 View page
- `--soft-deletes`：處理軟刪除
- `--model --migration --factory`：同時產生 model / migration / factory

### 產生權限（Shield）

```bash
./vendor/bin/sail artisan shield:generate --resource=TeamResource
```

用途：產生 Model Policy，並在 permissions 建立對應權限。

## 前端整合備忘

### Tiptap 圖片功能

- 在 `Filament\Resource\Pages\CreateModel` 加入 trait：

```php
use CreateWithSpatieMediaUpload;
```

- 在 Model 加入 trait：

```php
use DefaultMediaConversion;
```

### Google Fonts

- 設定檔：`config/google-fonts`
- Blade 使用方式：

```blade
@googlefonts
```

### Tiptap 內容顯示

```blade
@stack('styles')
<x-tiptap :content="$news->content"/>
```

### Flowbite

- 文件：[Flowbite](https://flowbite.com/docs/getting-started/introduction/)

## 權限與套件小抄

### 權限檢查

```php
$user->can('ViewAny:Ad');
```

### Filament Plugins

- [Impersonate](https://filamentphp.com/plugins/joseph-szobody-impersonate#4-profit)
- [Spatie Media Library](https://filamentphp.com/plugins/filament-spatie-media-library)
- [Google Analytics](https://filamentphp.com/plugins/bezhansalleh-google-analytics)

Google Analytics 權限設定提醒：  
需在資源存取管理加入 `service@aitehub.iam.gserviceaccount.com`。

### 其他常用套件

- [spatie/laravel-permission](https://spatie.be/docs/laravel-permission/v6/introduction)
- [spatie/laravel-google-fonts](https://github.com/spatie/laravel-google-fonts)
- [spatie/laravel-horizon-watcher](https://github.com/spatie/laravel-horizon-watcher)
- [spatie/schema-org](https://github.com/spatie/schema-org)

Horizon watcher：

```bash
./vendor/bin/sail artisan horizon:watch
```

## 訪問紀錄實作小抄（shetabit/visitor）

- Model：套用 `App\Traits\VisitsWithRealIp`（內含 Shetabit `Visitable`），會自動使用 `ToolService::getRealIpAddr()` 取得真實 IP 後再寫入。已用在 `Product`、`Course`、`Post`、`Serial`。
- Controller：在顯示頁呼叫 `$model->createVisitLog(auth()->user());`（使用者可為 `null`），即可將當前頁面寫入 `shetabit_visits`。
- 後台檢視：`/admin/visits`（Filament `VisitResource`）可查看 method/url/ip、visitable/visitor 類型與 ID，`request`、`headers` 陣列欄位已轉成 JSON 便於閱讀。

## 按讚/收藏實作小抄（cybercog/laravel-love）

- Model 端：可被反應的模型需實作 `Cog\Contracts\Love\Reactable\Models\Reactable` 並使用 `Cog\Laravel\Love\Reactable\Models\Traits\Reactable`；建議在建立後或首次使用前呼叫 `$model->registerAsLoveReactant()`（`ReactionController` 會在缺少時自動補註冊）。
- User 端：`User` 已實作 `Cog\Contracts\Love\Reacterable\Models\Reacterable` 並使用 `Cog\Laravel\Love\Reacterable\Models\Traits\Reacterable`，需要時執行 `$user->registerAsLoveReacter()`。
- Controller：`App\Http\Controllers\Platform\Components\ReactionController` 處理前台 `/like`、`/bookmark` 路由。`showReaction()` 依路由前綴組合 ReactionType 並回傳 `count` 與 `isReacted`；`toggleReaction()` 會確保模型與使用者已註冊 Reactant / Reacter，再透過 `$user->viaLoveReacter()->reactTo()` / `unreactTo()` 切換。
- 路由：`routes/platform.php` 註冊 GET `/like/{model}/{id}`、`/bookmark/{model}/{id}` 查詢狀態；POST `/like/{model}/{id}/toggle`、`/bookmark/{model}/{id}/toggle` 切換狀態。
- 統計：可用 `$model->load('loveReactant.reactionCounters')->viaLoveReactant()->getReactionCounterOfType('Like')->getCount()`。

### 新增可按讚/收藏 Model（以 News 為例）

1. 新增 migration，對 `news` 表加入 `love_reactant_id` 外鍵到 `love_reactants`。
2. 在 `App\Models\News`：
   - `implements Cog\Contracts\Love\Reactable\Models\Reactable`
   - `use Cog\Laravel\Love\Reactable\Models\Traits\Reactable;`
   - 建立後或首次使用前呼叫 `$news->registerAsLoveReactant()`。
3. 確保使用者模型已 `use Reacterable`（本專案 `User` 已設定）。
4. 使用既有 `ReactionController` 與 `/like`、`/bookmark` 路由。
5. 測試或 Seeder 若需初始讚數，先 `registerAsLoveReactant()`，再用 `$user->viaLoveReacter()->reactTo($news, 'Like')` 建立反應。

## 測試命令矩陣（Sail First）

### 1) 核心整合（建議日常使用）

```bash
./vendor/bin/sail composer ptest
```

此命令會依序跑 `Unit`、`UnitDb`、`Feature`、`Light`，避免跨 suite 污染。

### 2) 單一測試重跑（範例：MerchantDemoPageTest）

```bash
./vendor/bin/sail artisan test --compact --parallel --processes=14 tests/Feature/MerchantDemoPageTest.php
```

或用 filter：

```bash
./vendor/bin/sail artisan test --compact --parallel --processes=14 --filter='^Tests\\Feature\\MerchantDemoPageTest(\\b|::)'
```

### 3) Browser + Integration（本機 web 測試）

```bash
./vendor/bin/sail composer ptest:web
```

`ptest:web` 預設僅跑 Browser smoke（排除 `browser-core` 與 `browser-heavy`），再跑 Integration。

若 Playwright preflight 失敗，先執行：

```bash
./vendor/bin/sail pnpm add -D playwright@latest
./vendor/bin/sail pnpm exec playwright install
```

若 Browser 測試需要較長時間，可調整 timeout（秒）：

```bash
PTEST_BROWSER_TIMEOUT_SECONDS=1200 bash scripts/ptest-web.sh
```

若要包含 Browser core（仍排除 heavy）：

```bash
./vendor/bin/sail composer ptest:web:core
```

若要包含 Browser heavy（例如 EPUB 翻頁可視內容檢查）：

```bash
./vendor/bin/sail composer ptest:web:full
```

### 4) 本機完整整合（核心 + web）

```bash
./vendor/bin/sail composer ptest:all-local
```

### 5) 包含 EPUB Reader 套件測試

```bash
./vendor/bin/sail run sh -lc 'cd epub-reader && EPUB_CHUNK_CACHE_DRIVER=array php vendor/bin/pest --compact tests'
```

## EPUB 浮水印判讀與反查

### 畫面浮水印格式（以目前預設模板）

畫面上會看到類似：

```text
UID:0B14A65B4943 SID:6180127F T:19695921 PID:01K84ZAYTNF2240CC2N8BY31KM · BB14J6 · #9
```

各欄位意義：

- `UID`：使用者識別雜湊（`sha256(user_model|auth_identifier|app_key)` 取前 12 碼）。用來反查帳號。
- `SID`：工作階段片段雜湊（優先 `auth key`，否則 `session id`，再否則 `userId|productId`，取 `sha256` 前 8 碼）。用來交叉驗證當下會話來源。
- `T`：時間桶（timestamp bucket，`floor(now / rotation_seconds)`）。用來縮小事件時間窗。
- `PID`：產品/書籍 ID（通常是 ULID）。
- `· BB14J6`：前端每輪旋轉計算出的 marker（用於增加每個浮水印塊可辨識性）。
- `· #9`：當前浮水印塊序號（1..16 循環）。

### 查詢指令（Sail First）

基本反查（先找 UID 對應帳號）：

```bash
./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943
```

帶完整線索（UID + SID + T + PID）：

```bash
./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943 \
  --sid=6180127F \
  --bucket=19695921 \
  --rotation=90 \
  --pid=01K84ZAYTNF2240CC2N8BY31KM
```

驗證 SID 是否與原始 token/session 相符（二選一）：

```bash
./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943 \
  --sid=6180127F \
  --auth-key='原始 bearer token'
```

```bash
./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943 \
  --sid=6180127F \
  --session-id='原始 session id'
```

輸出 JSON（方便貼到事件工單或後續比對）：

```bash
./vendor/bin/sail artisan epub-reader:watermark:lookup 0B14A65B4943 --json
```

### 判讀結果重點

- `matchCount = 1`：通常可唯一定位帳號。
- `matchCount > 1`：需再用 `SID/T/PID` 與 access log 交叉比對。
- `bucketWindow`：指令會換算 `T` 對應的 UTC 與 Asia/Taipei 時間區間。
- `SID 驗證 matched`：表示你提供的 `--auth-key` 或 `--session-id` 與浮水印 SID 一致。

### 常見誤解

- `UID` 不是 email 雜湊；它依賴 `User model class + auth id + APP_KEY`，所以跨環境（例如不同 `.env`）算出來會不同。
- `T` 是時間桶，不是 Unix timestamp；需要搭配 `--rotation` 才能還原時間窗。

## 相關文件

- [文件索引](./README.md)
- [團隊開發與部署流程](./development-workflow-guide.md)
- [EPUB Reader 文件入口](./epub-reader/README.md)
- [測試優化路線圖](./test-optimization-roadmap.md)
