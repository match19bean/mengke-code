# 測試優化路線圖（全專案 + EPUB 專章）

狀態：current

本文件定義全專案測試優化的基線、優先順序、分階段策略與驗收門檻，並補充 EPUB Reader 專章，作為持續維護的工程指南。

## TL;DR
- 目標：維持 M3（`<=120s`）並消除平行 flaky，同時把 Browser/Integration 納入本機標準流程。
- 現況：2026-02-24 最新量測顯示 `ptest:fast` 可通過（Unit `89.29s` / Light `15.80s` / Feature smoke `37.48s`）。
- 風險：單次全量 JUnit 出現 `945 tests / 14 errors / 7 failures / 7 skipped`，失敗集中在 `SyncCourseProductsCommandTest`、`CouponTest`、`MerchantResourceTest`。
- 策略：先修測試隔離（去除 seeded admin/company 硬依賴）與核心命令分層，再持續壓縮 Top 慢檔。

## 階段進度（滾動）
- Phase 1（量測治理）：`completed`（2026-02-10）
  - 完成 3-run 全量基線量測（report：`tmp/test-baseline-20260210-020003.txt`）。
  - run1 `255.83s` / run2 `200.02s` / run3 `204.41s`，中位數 `204.41s`。
  - 修正 `scripts/ptest-baseline.sh` 在 Sail 環境的可攜性問題（`printf` 與 `time` 相依）。
- Phase 2（DB-heavy 優化）：`completed`（2026-02-10）
  - `tests/Feature/PostTest.php` 改為 seeded 既有資料直取，移除重複初始化（公司/角色/權限/分類/reaction type）。
  - 對檔案上傳與轉換相關情境加入 `Queue::fake()`，降低 conversion job 對測試時長影響。
  - `PostTest` 單檔時間由約 `151.81s` 降至 `121.63s`（同環境量測）。
- Phase 3（時間權重分片）：`completed`（2026-02-10）
  - shard A `126.85s` / shard B `137.87s`，分片差距已由約 `35.5s` 降至 `11.0s`。
  - 前台路由矩陣改為「非購物車情境」巡檢，購物車差異由專項測試承接，3-run 中位數下降至 `136.66s`。
- Phase 4（守門與趨勢化）：`completed`（2026-02-10）
  - 前台路由矩陣測試改為「單一 test 內 scenario 迴圈」，避免 dataset 重建 heavy fixture。
  - `FrontendRouteStatus*` 兩檔再合併為單一 test（保留原斷言語義），單檔量測合計由 `103.71s` 降至 `48.73s`。
  - `SearchServiceTest` 再優化：改用 `RefreshDatabaseWithoutSeed` + 輕量 `Post` 建立，單檔由 `44.24s` 降至 `6.96s`。
  - `NewsControllerTest` 移除 `FrontFixtures::create()`，改最小必要資料，單檔由 `24.38s` 降至 `1.33s`。
  - 全量 3-run：`112.38s` / `115.02s` / `126.26s`，中位數 `115.02s`（達成 M3）。
  - `tests/Feature/Platform/SerialShowTest.php` 合併 serial/section 斷言為單一 test，共用 setup（`37.19s -> 29.94s`，單檔量測）。
  - 最新全量單次：`100.31s`（`866 passed`, `7 skipped`）。

## 目標與成功指標
- 主目標：`./vendor/bin/sail artisan test --compact --parallel --processes=14` 中位數逐步下降。
- 階段目標：
  - M1：`<=190s`
  - M2：`<=150s`
  - M3：`<=120s`
- 穩定性目標：
  - 無新增 flaky 類型錯誤。
  - 關鍵高頻命令（`ptest:fast`）可重複成功。
  - 分片任務不出現明顯單邊長尾失衡。

## 現況基線（截至 2026-02-24）
- `ptest:fast`：`./vendor/bin/sail composer ptest:fast`
  - Unit `89.29s`（`139 passed`, `4 skipped`）
  - Light `15.80s`（`18 passed`）
  - Feature smoke `37.48s`（`45 passed`）
- 單次全量 JUnit：`./vendor/bin/sail artisan test --compact --parallel --processes=14 --log-junit=tmp/ptest-junit-latest.xml`
  - `945 tests / 3913 assertions / 14 errors / 7 failures / 7 skipped`
  - 失敗集中於 3 檔（`SyncCourseProductsCommandTest`、`CouponTest`、`MerchantResourceTest`）
- 3 檔單檔重跑（`--parallel --processes=14`）皆可通過，屬平行資料隔離 flaky。
- 最新 Feature 權重檔：`tmp/ptest-feature-durations.tsv`（由 `tmp/ptest-junit-latest.xml` 生成）。
- 關鍵結論：時間目標仍可維持，但需先優先清除 flaky，再做長尾壓縮。

## 已完成調整（已落地）
- 測試命令分層（2026-02-24）：
  - `scripts/ptest-run.sh` 預設改為分階段執行 `Unit -> UnitDb -> Feature -> Light`。
  - `composer ptest` 對應核心分層流程，不再依賴單次全混跑。
  - 新增 `composer ptest:web`（Browser smoke + Integration）。
  - 新增 `composer ptest:web:core`（Browser core + smoke + Integration，排除 heavy）。
  - 新增 `composer ptest:web:full`（Browser full，含 `browser-heavy` + Integration）。
  - 新增 `composer ptest:all-local`（核心 + web）。
- 基線量測命令對齊（2026-02-24）：
  - `scripts/ptest-baseline.sh` 改以 `scripts/ptest-run.sh` 為量測命令。
  - `passed/skipped/failed` 改為彙總分層輸出，避免只取第一段結果。
- Browser preflight（2026-02-24）：
  - 新增 `scripts/ptest-web.sh`。
  - 先檢查 Playwright CLI，再執行 Browser 與 Integration。
  - Browser 預設排除 `browser-core` 與 `browser-heavy`，降低本機守門長尾干擾。
  - 可用 `PTEST_BROWSER_INCLUDE_CORE=1` 或 `composer ptest:web:core` 納入 core。
  - 可用 `PTEST_BROWSER_INCLUDE_HEAVY=1` 或 `composer ptest:web:full` 跑 full browser。
  - 遇到 Playwright 過舊時輸出固定修復指令。
- Top 5 慢檔首輪降載（2026-02-24）：
  - `tests/Feature/Platform/EpubAuthorizationRouteMatrixTest.php`
    - 將 dataset 多案例拆分改為單測試迴圈，減少重複 fixture 初始化。
    - 單檔重跑：`206.49s -> 7.18s`（targeted run）。
  - `tests/Feature/PostTest.php`
    - 合併 manager/editor 重複情境並移除不必要檔案讀取（改 fake image）。
    - 單檔重跑：`198.89s -> 138.61s`（targeted run）。
  - `tests/Feature/PostsCategoryTest.php`
    - 合併 super admin/manager 重複情境（列表與建立）。
    - 單檔重跑：`128.80s -> 61.92s`（targeted run）。
  - `tests/Feature/Commands/EbookBenchmarkCacheCommandTest.php`
    - 將 4 個 invalid option 驗證合併為單測試迴圈，減少重複資料初始化。
    - 單檔重跑：`130.85s -> 50.18s`（targeted run）。
  - `tests/Feature/Commands/AiSeedCommandTest.php`
    - 圖片 fixture base64 改為測試程序內快取，降低重複檔案 I/O。
    - 單檔重跑：`117.53s -> 74.43s`（targeted run）。
- Top 5 慢檔第二輪降載（2026-02-24）：
  - `tests/Feature/PostTest.php`
    - 合併「like/bookmark 切換」與「留言免特殊權限」重複案例，測試數 `14 -> 12`。
    - 單檔重跑：`155.82s`（單次 targeted；較上一輪 `138.61s` 有波動，需以 3-run 中位數判讀）。
  - `tests/Feature/PostsCategoryTest.php`
    - 合併 edit 權限角色驗證（super admin/manager/editor），guest 保持獨立檢查，測試數 `23 -> 21`。
    - 單檔重跑：`69.73s`（單次 targeted；較上一輪 `61.92s` 有波動，需以 3-run 中位數判讀）。
  - `tests/Feature/Commands/AiSeedCommandTest.php`
    - 合併 company/category not found 為單測試迴圈，測試數 `16 -> 15`。
    - 單檔重跑：`74.51s`（與上一輪 `74.43s` 近似）。
  - `tests/Feature/Commands/EbookBenchmarkCacheCommandTest.php`
    - 合併「product not found」與「early exit lock release」驗證，測試數 `20 -> 19`。
    - 單檔重跑：`50.18s -> 49.42s`（targeted run）。
- 平行 flaky 修正 commit：`33e16e86`
  - 測試資料隔離。
  - 唯一 `slug/eisbn`。
  - 防禦性斷言補強。
- `ptest` 分片與變更映射修正 commit：`1d1a0d7d`
  - 完整類別名稱 `filter`。
  - 忽略 `__tmp_*`。
  - `ptest:changed` 改逐檔執行。
- 基線量測腳本修正：`scripts/ptest-baseline.sh`
  - 修正 `printf` 參數處理。
  - 移除 `/usr/bin/time` 依賴，改用 `date` 計時。
- 新增 Feature 權重工具：`scripts/ptest-feature-build-weights.sh`
- 前台路由測試拆分：
  - `tests/Feature/FrontRouteStatusSupport.php`
  - `tests/Feature/FrontendRouteStatusShard1Test.php`
  - `tests/Feature/FrontendRouteStatusTest.php`
- 前台路由矩陣降時（本輪）：
  - `FrontendRouteStatusTest` / `FrontendRouteStatusShard1Test` 改為單一 test 內 scenario 迴圈，減少 fixture 重建次數。
  - guest/auth 矩陣改為只驗證必要路由（auth-required 或有明確 override）。
  - `FrontRouteCollector` 新增內容頁細節路由排除（由對應專項 feature tests 承接）。
- `tests/Unit/SearchServiceTest.php` 重構：
  - 將 13 個測試案例整併為 5 個主題案例，保留原語義斷言。
  - 降低每檔 RefreshDatabase + seeded setup 次數，縮短單檔耗時。
  - 移除 `Unit/SearchServiceTest.php` 的全域 seeded DB 套用，改為檔案級 `RefreshDatabaseWithoutSeed`。
  - 將文章查詢案例的 heavy `Post::factory()` 建資料改為最小欄位建立，避免 media 與 AI 內容生成成本。
- Post 測試優化（Phase 2）：
  - `tests/Feature/PostTest.php` 移除重複資料初始化，改用 seeded 測試資料。
  - `tests/Feature/PostTest.php` 對 conversion 相關流程加入 queue fake。
  - 修正測試目錄權限污染（`storage/framework/testing/disks`）以降低平行 flaky。
- 新增測試輔助 trait：
  - `tests/Support/RefreshDatabaseWithoutSeed.php`（保留 RefreshDatabase 但關閉預設 seeding）。
- 其他慢測試優化：
  - `tests/Feature/CelebritiesTest.php` 移除不必要 `artisan migrate` 與重複初始化，單檔降至約 `22.95s`。
  - `tests/Feature/CelebritiesTest.php` 進一步改為輕量資料建立（不走 heavy factory media/tag 流程），單檔由 `27.57s` 再降至 `1.50s`。
  - `tests/Feature/FrontendRouteStatusTest.php` / `tests/Feature/FrontendRouteStatusShard1Test.php` 各自合併成單一測試，避免同檔重複建立 heavy fixture（`49.82s -> 23.26s`、`53.89s -> 25.47s`）。
  - `tests/Feature/Platform/SerialShowTest.php` 合併 serial/section 驗證為單一測試，共用 setup（`37.19s -> 29.94s`）。
  - `tests/Feature/Commands/AiSeedCommandTest.php` 加入 queue fake，單檔約 `27.19s`。
  - `tests/Feature/Commands/SyncCourseProductsCommandTest.php` 加入 queue fake，單檔約 `4.07s`。
  - `tests/Feature/Platform/NewsControllerTest.php` 改用最小必要資料，移除 `FrontFixtures::create()` 重型初始化（`24.38s -> 1.33s`）。
  - 前台路由矩陣測試改為 scenario 先套用一次，並將 cart/checkout 三路徑移至專項測試。
  - 前台路由一般巡檢改為「空車情境」；購物車情境保留在 cart-sensitive 專項測試（總通過數由 `881` 調整為 `879`）。

## 主要瓶頸判讀
- 慢檔排行（`tmp/ptest-feature-durations.tsv`）目前前 10：
  - `209.22s` `tests/Feature/PostTest.php`
  - `207.38s` `tests/Feature/Platform/EpubAuthorizationRouteMatrixTest.php`
  - `136.06s` `tests/Feature/PostsCategoryTest.php`
  - `133.77s` `tests/Feature/Commands/EbookBenchmarkCacheCommandTest.php`
  - `118.62s` `tests/Feature/Commands/AiSeedCommandTest.php`
  - `116.03s` `tests/Feature/MerchantModelTest.php`
  - `111.92s` `tests/Feature/NewsTest.php`
  - `109.71s` `tests/Feature/ProductContributorTest.php`
  - `109.64s` `tests/Feature/ProductTest.php`
  - `88.84s` `tests/Feature/CourseTest.php`
- 目前最優先風險不是長尾而是 flaky：
  - `tests/Feature/Commands/SyncCourseProductsCommandTest.php`：`Attempt to read property "id" on null`
  - `tests/Feature/CouponTest.php`：`actingAs(): ... null given`
  - `tests/Feature/MerchantResourceTest.php`：`Admin 使用者不存在`
- 上述 3 檔已確認為 seeded 資料依賴造成的平行不穩定，需先改成測試內自建資料。
- 分片權重目前可做到估算平衡（dry-run 約 `2174.83s` vs `2174.30s`），但實測仍受 flaky 與 I/O 變異影響。

## 全專案分階段調整方向
### Phase 1：量測治理與資料化
- 固定量測命令與環境欄位（CPU/記憶體/冷熱啟）。
- 每次量測跑 3 次，採中位數。
- 輸出慢測試檔 Top20 作為下一階段輸入。

### Phase 2：DB-heavy 優化
- 優先收斂 DB-heavy Unit（factory 體量、種子資料、重複 setup）。
- 精準套用 `RefreshDatabase`，避免不必要 DB lifecycle。
- 對外部依賴統一 fake（queue/event/notification/storage）。

### Phase 3：時間權重分片
- 由 checksum 奇偶分片升級為「歷史耗時加權」分片。
- 目標：A/B 分片耗時差距縮小，降低單 worker 長尾。
- 以週期性 profile 資料調整分片邊界。

### Phase 4：守門與趨勢化
- 本機與 CI 設定時間門檻與趨勢追蹤。
- 當中位數回升超過門檻時觸發警示。
- 將指標回饋至 roadmap 週期更新。

## EPUB Reader 專章
### EPUB 相關慢測試優先清單
- `tests/Feature/Platform/EpubReaderTest.php`
- `tests/Feature/Platform/EpubAuthorizationTest.php`
- `tests/Feature/EnsureEbookChunksCommandTest.php`
- `tests/Unit/EBookServiceTest.php`
- `tests/Unit/EBookChunkEnsureTest.php`
- `tests/Unit/EBookChunkPackagingTest.php`
- `tests/Unit/EBookTocFallbackTest.php`

### EPUB 專屬優化手法
- I/O fake：降低測試中 S3/檔案系統實際寫讀比例。
- chunk fixture 縮減：只保留最小必要章節與 payload。
- 授權矩陣去重：合併重複情境，保留核心授權邊界測試。
- cache path 隔離：每測試唯一 key/path，減少平行衝突。

### EPUB 驗收
- 功能驗收：授權、閱讀、chunk 相關情境 `0` 回歸。
- 穩定驗收：平行執行不再出現共享路徑與鎖衝突。
- 效能驗收：EPUB 相關慢測試群組時間持續下降，且不犧牲語義覆蓋。

## 執行命令矩陣（Sail First）
```bash
./vendor/bin/sail composer ptest
./vendor/bin/sail composer ptest:baseline
./vendor/bin/sail composer ptest:fast
./vendor/bin/sail composer ptest:web
./vendor/bin/sail composer ptest:web:core
./vendor/bin/sail composer ptest:web:full
./vendor/bin/sail composer ptest:all-local
./vendor/bin/sail composer ptest:unit
./vendor/bin/sail composer ptest:unit:db
./vendor/bin/sail composer ptest:feature:shard-a
./vendor/bin/sail composer ptest:feature:shard-b
BASE_REF=HEAD ./vendor/bin/sail composer ptest:changed
```

## 驗收門檻與回歸策略
- 每個里程碑至少做一次全量並行驗證。
- 週期量測採 3-run 中位數，避免單次波動誤判。
- 每次優化後至少回歸：
  - 受影響測試檔。
  - `ptest:fast`。
  - 全量或分片抽樣。
- 新增失敗優先修正，不以時間目標覆蓋正確性。

## 風險、對策與回滾準則
- 風險：測試重構造成語義偏移。  
  對策：小批次提交、受影響範圍回歸、必要時保留舊測試對照。
- 風險：分片調整後單邊長尾惡化。  
  對策：改用耗時資料重平衡，不以檔案數平均為目標。
- 風險：環境波動影響量測可信度。  
  對策：固定量測條件、保留原始輸出與中位數紀錄。
- 回滾準則：若出現新增 flaky 或核心情境回歸，立即回退最近分片/重構批次，先恢復穩定再繼續優化。

## 階段結案摘要（2026-02-10）
- 本階段目標（M3 `<=120s`）已達成，且最新全量單次已降至 `100.31s`。
- 本階段關鍵 commit：
  - `e156a29c`：SearchService / NewsController 重構，壓低 heavy setup。
  - `0ac38830`：Celebrities 測試改為輕量資料建立，顯著降低單檔耗時。
  - `0e3c84da`：前台路由矩陣兩檔合併與精簡，降低重複 fixture 成本。
  - `d5e0cdc2`：SerialShow 合併 serial/section 驗證，共用 setup。
- 目前穩定驗證結果：
  - `./vendor/bin/sail artisan test --compact --parallel --processes=14`：`100.31s`（`866 passed`, `7 skipped`）。
  - `./vendor/bin/sail composer ptest:fast`：可重複通過（Unit / Light / Feature smoke）。
- 目前已知限制：
  - A/B 分片仍有反向失衡現象，代表單次 JUnit 權重不足以穩定反映平行 worker 成本。
  - 長尾仍集中於少數 Feature（`FrontendRouteStatus*`、`SerialShowTest`）。

## 下一步建議（下一輪優先序）
1. Top 5 慢檔第二輪效果驗收（3-run 中位數）
   - 目標檔：`PostTest`、`PostsCategoryTest`、`AiSeedCommandTest`、`EbookBenchmarkCacheCommandTest`。
   - 方向：以同一台機器連跑 3 次 targeted，改用中位數判讀，排除單次平行波動。
   - 驗收：至少 2 檔中位數續降，且其餘檔案不出現語義回歸。
2. 分片權重模型改為「多輪中位數」
   - 方向：改採最近 N 輪（建議 5 輪）中位數生成 `tmp/ptest-feature-durations.tsv`。
   - 驗收：`ptest:feature:shard-a/b` 實測差距長期維持 `<=20s`。
3. Browser 測試穩定化
   - 方向：將 Playwright 版本檢查固定納入開發者日常，避免 `PlaywrightOutdatedException` 重複出現。
   - 驗收：`composer ptest:web` 在本機環境可重複通過或可預期失敗且有固定修復指引。
4. 建立週期性基線節點（每日或每次大改後）
   - 方向：固定跑 `ptest:baseline` 並將結果回填本文件。
   - 驗收：指標可追蹤、回歸可定位。

## 維護規則（文件更新節點）
- 以下情境必須更新本文件：
  - 新增或調整 `ptest:*` 命令。
  - 分片策略變更（checksum -> time-weighted）。
  - 里程碑數值變更（M1/M2/M3）。
  - 基線資料有明顯更新（建議每週或每次里程碑後）。
- 每次更新至少同步：
  - 現況基線。
  - 已完成調整（commit）。
  - 下一階段優先項。
