# EPUB 部署驗證報告（Current）

狀態：current
驗證日期：2026-03-04
範圍：EPUB 修復指令、排程、資料一致性與部署後可運行性

## 驗證環境
- 專案：`/home/cptw/aitehub`
- 執行方式：Sail-first
- 主要關注項：
  - `app:ensure-ebook-chunks`
  - `app:rebuild-incomplete-ebooks`
  - `app:verify-ebook-chunks`
  - `routes/console.php` 排程鏈

## 執行命令（可重跑）
```bash
./vendor/bin/sail artisan list | rg "app:ensure-ebook-chunks|app:rebuild-incomplete-ebooks|app:verify-ebook-chunks"
./vendor/bin/sail artisan schedule:list | rg "ensure-ebook-chunks|rebuild-incomplete-ebooks|verify-ebook-chunks"
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --dry-run
./vendor/bin/sail artisan app:rebuild-incomplete-ebooks --limit=1
./vendor/bin/sail artisan horizon:status
```

## 結果矩陣
| 項目 | 驗證方式 | 結果 | 備註 |
| --- | --- | --- | --- |
| 指令註冊 | `./vendor/bin/sail artisan list` | 通過 | 三個指令可被列出 |
| 排程註冊 | `./vendor/bin/sail artisan schedule:list` | 通過 | 02:30 / 03:00 / 03:40 皆存在 |
| 乾跑掃描 | `--dry-run` | 待環境驗證 | 需實際資料庫與 S3 狀態 |
| 小量重建 | `--limit=1` | 待環境驗證 | 建議在 staging 先跑 |
| 任務監控 | `horizon:status` | 待環境驗證 | 需佇列服務正常 |

## 資料一致性檢查矩陣
| 檢查點 | 必要條件 | 驗證方法 |
| --- | --- | --- |
| pkg 檔存在 | `{eisbn}.pkg.json` | S3 檔案存在檢查 |
| manifest 檔存在 | `{eisbn}.manifest.json` | S3 檔案存在檢查 |
| dek 檔存在 | `{eisbn}.dek` | S3 檔案存在檢查 |
| chunks 存在 | `chunks/*` | 目錄與檔案數量檢查 |

## 已知限制
1. 本報告不替代裝置端 ReaderShield 驗證（請看 `app-verification-report.md`）。
2. `app:rebuild-incomplete-ebooks` 缺少專屬 Feature test，目前以手動/排程驗證為主。
3. S3 權限或網路異常會直接影響檢查結果。

## 風險與對策
- 風險：排程存在但 cron 未觸發
  - 對策：手動執行 `./vendor/bin/sail artisan schedule:run` 驗證
- 風險：重建任務派送成功但 worker 停止
  - 對策：檢查 `horizon:status` 與 queue 服務
- 風險：只修復 chunks 未修復 pkg/manifest/dek
  - 對策：`ensure` + `rebuild` + `verify` 三段都跑

## 附錄：歷史紀錄（精簡）
- 2026-01-30：完成首次部署驗證報告（後續已整併為主線文件）。
- 2026-03-04：轉為可重跑格式並內收至 `docs/epub-reader/deployment-verification.md`。

## 相關文件
- [deployment-runbook.md](./deployment-runbook.md)
- [testing.md](./testing.md)
- [app-verification-report.md](./app-verification-report.md)
