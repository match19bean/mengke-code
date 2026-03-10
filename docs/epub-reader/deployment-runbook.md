# EPUB 部署操作手冊（Runbook）

狀態：current

本手冊整併舊 deployment 文件，保留可重跑 SOP 與必要排查步驟。

## 適用範圍
- EPUB Reader 套件與主專案部署
- EPUB 檔案狀態修復流程（`ensure/rebuild/verify`）
- 排程上線後的日常巡檢

## 前置檢查
### 1. 版本與分支
- 確認部署分支、tag、commit hash
- 確認 `epub-reader` submodule pointer 已對齊

### 2. Sail 與依賴
```bash
./vendor/bin/sail artisan --version
./vendor/bin/sail composer --version
./vendor/bin/sail pnpm --version
```

### 3. EPUB 指令可用性
```bash
./vendor/bin/sail artisan list | rg "app:ensure-ebook-chunks|app:rebuild-incomplete-ebooks|app:verify-ebook-chunks"
```

## 部署流程
### 1) 伺服器更新
```bash
# 依你的部署流程進入專案目錄後
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan config:cache
./vendor/bin/sail artisan route:cache
./vendor/bin/sail artisan queue:restart
```

### 2) 排程確認
```bash
./vendor/bin/sail artisan schedule:list | rg "ensure-ebook-chunks|rebuild-incomplete-ebooks|verify-ebook-chunks"
```

預期至少包含：
- `app:ensure-ebook-chunks`（02:30）
- `app:rebuild-incomplete-ebooks --force`（03:00）
- `app:verify-ebook-chunks --limit=50 --force-rebuild-on-fail`（03:40）

## ebook 檔案狀態修復流程
### A. 先預覽（不改動）
```bash
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --dry-run
```

### B. 小量驗證（建議）
```bash
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --limit=1
```

### C. 全量強制執行
```bash
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --force
```

### D. 輔助指令
```bash
./vendor/bin/sail artisan app:ensure-ebook-chunks --dry-run
./vendor/bin/sail artisan app:verify-ebook-chunks --limit=50 --force-rebuild-on-fail
./vendor/bin/sail artisan horizon:status
```

## 資料一致性檢查（S3）
以單本書籍為例，確認以下檔案存在：
- `{base}/{eisbn}/{eisbn}.pkg.json`
- `{base}/{eisbn}/{eisbn}.manifest.json`
- `{base}/{eisbn}/{eisbn}.dek`
- `{base}/{eisbn}/chunks/*`

若缺少任一檔案，優先執行：
1. `app:rebuild-incomplete-ebooks --dry-run`
2. `app:rebuild-incomplete-ebooks --force`
3. 追蹤 Horizon 失敗任務與應用 log

## 故障排查
### 指令不存在
```bash
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan list | rg rebuild-incomplete-ebooks
```

### 排程未執行
```bash
./vendor/bin/sail artisan schedule:list
./vendor/bin/sail artisan schedule:run
```

### 任務失敗或未產生檔案
```bash
./vendor/bin/sail artisan horizon:status
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --limit=1 --force
```

## 回滾流程
1. 回到前一個穩定版本（code + submodule pointer）。
2. 清快取並重建：
```bash
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan config:cache
./vendor/bin/sail artisan route:cache
```
3. 重新驗證舊版排程與 reader 基本流程。

## 附錄：歷史紀錄（精簡）
- 2026-01-30：首次引入 `app:rebuild-incomplete-ebooks`，補齊新上架 EPUB 缺檔自動修復。
- 2026-01-30：排程補上 03:00 `rebuild-incomplete-ebooks --force`，與 02:30 `ensure`、03:40 `verify` 形成修復鏈。
- 2026-03-04：部署文件整併進 `docs/epub-reader`，舊 deployment 目錄文件下線。

## 相關文件
- [deployment-verification.md](./deployment-verification.md)
- [operations.md](./operations.md)
- [testing.md](./testing.md)
