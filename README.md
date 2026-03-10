# CuteCLass 專案開發入口

> 本文件提供既有團隊成員快速啟動與定位資訊；進階操作請走 `docs/` 分流文件。

## 專案簡介

本專案基於 Laravel 12，整合 Filament 4 後台、Inertia.js v2 + Vue 3 前台。  
開發與測試環境採用 Laravel Sail，PHP / Composer / Artisan / Node 指令預設都透過 `./vendor/bin/sail` 執行。

## 快速啟動（Sail First）

```bash
./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail pnpm install
./vendor/bin/sail pnpm run build
```

## 常用指令（核心）

```bash
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail composer ptest
./vendor/bin/sail composer ptest:web
./vendor/bin/sail composer ptest:web:core
./vendor/bin/sail composer ptest:web:full
./vendor/bin/sail artisan test --compact tests/Feature/UpdateEBookFileAndCacheJobTest.php
```

更多測試矩陣（parallel / Browser / Integration）請見：  
[docs/development-cheatsheet.md#測試命令矩陣sail-first](./docs/development-cheatsheet.md#測試命令矩陣sail-first)

## 文件導覽

- 文件總索引：[docs/README.md](./docs/README.md)
- 開發操作小抄：[docs/development-cheatsheet.md](./docs/development-cheatsheet.md)
- 團隊開發流程：[docs/development-workflow-guide.md](./docs/development-workflow-guide.md)

## 測試與驗證入口

- 核心整合驗證：`./vendor/bin/sail composer ptest`
- Browser / Integration（smoke）：`./vendor/bin/sail composer ptest:web`
- Browser / Integration（core）：`./vendor/bin/sail composer ptest:web:core`
- Browser / Integration（full，含 heavy）：`./vendor/bin/sail composer ptest:web:full`
- 本機完整整合：`./vendor/bin/sail composer ptest:all-local`
- 單檔測試：`./vendor/bin/sail artisan test --compact {測試檔路徑}`
- Browser / Integration / 子套件測試矩陣：  
  [docs/development-cheatsheet.md#測試命令矩陣sail-first](./docs/development-cheatsheet.md#測試命令矩陣sail-first)

## 安全與敏感資訊

- 本 README 不放測試帳密與金鑰。  
- 憑證、測試帳號、環境密鑰請依團隊受控流程取得。  
- `.env` 使用 `.env.example` 為模板，不將真實敏感值提交版本控制。

## 故障排查快速連結

- 開發與部署流程：[docs/development-workflow-guide.md](./docs/development-workflow-guide.md)
- 測試優化與常見瓶頸：[docs/test-optimization-roadmap.md](./docs/test-optimization-roadmap.md)
