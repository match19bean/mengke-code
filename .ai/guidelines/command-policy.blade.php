## Command Policy（Sail First）

- 本專案所有指令預設透過 `./vendor/bin/sail` 執行。
- 包含：`artisan`、`php`、`composer`、`npm`、`pnpm`、測試與建置流程。
- 除非使用者明確要求，避免直接執行主機版本指令。

### 常用範例

- `./vendor/bin/sail artisan test`
- `./vendor/bin/sail artisan optimize:clear`
- `./vendor/bin/sail composer install`
- `./vendor/bin/sail pnpm run dev`
- `./vendor/bin/sail pnpm run build`
