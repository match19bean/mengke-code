## 測試憑證（Testing Credentials）

當使用 agent-browser 或手動測試應用程式時，使用以下憑證：

- **測試帳號**：demo@aitehub.com
- **測試密碼**：03561906
- **應用網址**：https://unlocking.test
- **Filament 後台**：https://unlocking.test/admin

## Agent Browser 配置

- 由於使用自簽憑證，所有 HTTPS 請求必須加上 `--ignore-https-errors` 參數
- 應用程式透過 Nginx Proxy Manager 代理，域名解析到 127.0.0.1
- 前端資源已建置（`./vendor/bin/sail pnpm run build`），無需 Vite dev server

## 指令執行規則（Sail First）

- 本專案所有 PHP/Node/Composer/Artisan/NPM/PNPM 指令，預設一律透過 `./vendor/bin/sail` 執行。
- 禁止直接使用 `php artisan`、`composer`、`pnpm`、`npm`（除非使用者明確要求）。
- 常用範例：
  - `./vendor/bin/sail artisan test`
  - `./vendor/bin/sail artisan migrate`
  - `./vendor/bin/sail pnpm run dev`
  - `./vendor/bin/sail pnpm run build`
  - `./vendor/bin/sail composer install`

## 常用測試指令範例

- 測試登入：`請使用測試帳號登入`
- 測試後台：`請開啟 Filament 後台並截圖`
- 測試功能：`請測試 [功能名稱] 並回報結果`
- EPUB Reader Browser Test（未購買預設 0% + 封面顯示）：
  `./vendor/bin/sail artisan test tests/Browser/EpubReaderUnpurchasedBookTest.php`
