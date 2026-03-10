# 📚 Markdown 文件重組執行指南

> 本指南說明如何執行專案 Markdown 文件的統一整理與重組。
> 執行日期：2026-01-30
> 預計執行時間：15-20 分鐘

**狀態**：✅ 準備就緒
**備份策略**：自動備份至 `docs/.backup-{timestamp}/`
**影響範圍**：`/docs/` 與 `/epub-reader/docs/` 下的 .md 文件

---

## 📋 目錄

- [背景說明](#背景說明)
- [執行前檢查](#執行前檢查)
- [執行步驟](#執行步驟)
- [驗證結果](#驗證結果)
- [回滾方案](#回滾方案)
- [常見問題](#常見問題)

---

## 背景說明

### 問題現況

專案目前的 Markdown 文件存在以下問題：

1. **檔名風格混亂** - 大小寫不一致（`README.md` vs `readme.md`）
2. **命名規則不統一** - `phase1-` vs `phase-a-` vs `phase-e-` 混用
3. **重複文件** - `optimization-roadmap.md` 與 `README.md` 內容 95% 相同
4. **修復報告分散** - `phase1-fix-completion-report.md` 應為主報告的附錄
5. **工作流程混淆** - 兩個 `development-workflow.md` 用途不同但命名相同
6. **過時文件未標記** - 已完成的計畫文件沒有明確標示

**文件健康度評分**：當前 6/10 → 目標 9/10

### 整理目標

1. ✅ 統一檔名為 `kebab-case`（全小寫連字符）
2. ✅ 移除重複文件
3. ✅ 合併修復報告為主報告的附錄
4. ✅ 區分不同用途的 development-workflow
5. ✅ 標記過時文件
6. ✅ 更新主索引連結
7. ✅ 建立文件風格指南

---

## 執行前檢查

### 系統需求

- [x] Git 已安裝且配置完成
- [x] 有專案的寫入權限
- [x] 工作目錄乾淨（`git status` 無未提交變更）

### 備份確認

執行腳本會自動建立備份，位置：
```
docs/.backup-{YYYYMMDD-HHMMSS}/
├── epub-reader/        ← docs/epub-reader/ 的所有 .md 文件
└── root-level/         ← docs/ 根目錄的 epub*.md 文件
```

### 預期變更清單

#### 將被刪除的文件（2 個）
```
✗ docs/epub-reader/README.md                          (重複)
✗ docs/epub-reader/roadmap.md            (重複)
✗ docs/epub-reader/roadmap.md    (合併)
✗ docs/epub-reader/roadmap.md (合併)
```

#### 將被重命名的文件（9+ 個）
```
docs/epub-reader/
├── phase1-completion-report.md          → phase-a-service-report.md
├── phase2-completion-report.md          → phase-b-controller-report.md
├── phase3-completion-report.md          → phase-c-frontend-report.md
├── phase-progress-...completion-report.md → phase-d-progress-report.md
├── phase-e-completion-summary.md        → phase-e-performance-report.md
├── phase-t3-completion-report.md        → phase-t3-testing-report.md
├── changelog.md                         → CHANGELOG.md
├── development-workflow.md              → development-workflow-local.md
└── ...

epub-reader/docs/
└── development-workflow.md              → development-workflow-vcs.md

docs/
└── epub-reader-setup-guild.md           → epub-reader-setup-guide.md
```

#### 將被修改的文件（4+ 個）
```
✎ docs/epub-reader/roadmap.md         (附加修復報告)
✎ docs/epub-reader/roadmap.md        (附加修復報告)
✎ docs/epub-reader/roadmap.md       (添加過時標記)
✎ docs/epub-reader-refactor-plan.md                  (添加過時標記)
✎ docs/epub-reader/testing.md  (添加關聯標記)
✎ docs/epub-reader/README.md                         (更新連結)
```

#### 將被新增的文件（1 個）
```
+ .github/DOCUMENTATION_STYLE_GUIDE.md               (文件風格指南)
```

---

## 執行步驟

### Step 1: 執行重組腳本

```bash
# 1. 切換到專案根目錄
cd /home/cptw/aitehub

# 2. 賦予腳本執行權限
chmod +x docs/markdown-reorganization-script.sh

# 3. 執行重組（自動備份）
./docs/markdown-reorganization-script.sh
```

**預期輸出：**
```
════════════════════════════════════════════════════════
  Markdown 文件重組腳本 - Phase 1: 備份與準備
════════════════════════════════════════════════════════

專案根目錄: /home/cptw/aitehub

[Phase 1/5] 建立備份目錄...
→ 備份 docs/epub-reader/ 文件...
→ 備份 docs/ 根目錄文件...
✓ 備份完成: /home/cptw/aitehub/docs/.backup-20260130-123456

[Phase 2/5] 刪除重複文件...
→ 刪除重複: readme.md
  ✓ 已刪除 readme.md（保留 README.md）
→ 刪除重複: optimization-roadmap.md
  ✓ 已刪除 optimization-roadmap.md（保留 README.md）
✓ Phase 2 完成: 刪除了 2 個重複文件

[Phase 3/5] 統一檔名規範...
→ 重命名: phase1-completion-report.md → phase-a-service-report.md
... (更多重命名操作)
✓ Phase 3 完成: 重命名了 9 個文件

[Phase 4/5] 合併修復報告為附錄...
→ 合併 Phase A 修復報告...
  ✓ Phase A 修復報告已合併為附錄
→ 合併 Phase C 修復報告...
  ✓ Phase C 修復報告已合併為附錄
✓ Phase 4 完成: 合併了 2 個修復報告

[Phase 5/5] 標記過時文件...
→ 標記過時: reading-progress-optimization-plan.md
  ✓ 已添加過時標記
... (更多標記操作)
✓ Phase 5 完成: 已標記過時文件

════════════════════════════════════════════════════════
  重組完成！
════════════════════════════════════════════════════════

執行摘要：
  • 刪除重複文件: 2 個
  • 重命名文件: 9 個
  • 合併修復報告: 2 個
  • 標記過時文件: 3 個

備份位置: /home/cptw/aitehub/docs/.backup-20260130-123456
```

### Step 2: 手動替換主索引

腳本執行後，需要手動替換主索引文件：

```bash
# 替換主索引 README.md
mv docs/epub-reader/README.md docs/epub-reader/README.md
```

### Step 3: 檢查 Git 狀態

```bash
git status
```

**預期輸出：**
```
On branch master
Changes not staged for commit:
  (use "git add <file>..." to update what will be committed)
  (use "git restore <file>..." to discard changes in working directory)

        deleted:    docs/epub-reader/README.md
        deleted:    docs/epub-reader/roadmap.md
        renamed:    docs/epub-reader/roadmap.md -> docs/epub-reader/roadmap.md
        renamed:    docs/epub-reader/roadmap.md -> docs/epub-reader/roadmap.md
        ...
        modified:   docs/epub-reader/README.md
        new file:   .github/DOCUMENTATION_STYLE_GUIDE.md
```

---

## 驗證結果

### Step 4: 執行驗證腳本

```bash
# 賦予執行權限
chmod +x docs/verify-reorganization.sh

# 執行驗證
./docs/verify-reorganization.sh
```

**預期輸出：**
```
════════════════════════════════════════════════════════
  Markdown 文件重組驗證
════════════════════════════════════════════════════════

[驗證 1/6] 檢查重命名後的檔案是否存在...

✓ Phase A Service 報告存在
✓ Phase B Controller 報告存在
✓ Phase C Frontend 報告存在
... (更多檢查)

[驗證 2/6] 確認已刪除的檔案...

✓ readme.md (小寫) 已正確刪除
✓ optimization-roadmap.md 已正確刪除
... (更多檢查)

[驗證 3/6] 檢查修復報告是否已合併為附錄...

✓ Phase A 包含架構調整附錄
✓ Phase A 附錄包含組合模式討論
✓ Phase C 包含路由修復附錄
✓ Phase C 附錄包含 Adapter Pattern 說明

[驗證 4/6] 檢查過時文件標記...

✓ reading-progress-optimization-plan.md 已標記為完成
✓ epub-reader-refactor-plan.md 已標記為部分完成
✓ frontend-validation-test-plan.md 已標記關聯文件

[驗證 5/6] 檢查主索引 README.md 是否已更新...

✓ 主索引包含新的 Phase A 連結
✓ 主索引區分本地開發工作流程
✓ 主索引區分 VCS 發布工作流程

[驗證 6/6] 檢查內部連結完整性...

✓ 主索引 README.md 的所有連結 - 所有連結有效
✓ Phase A 報告的所有連結 - 所有連結有效
✓ Phase C 報告的所有連結 - 所有連結有效

════════════════════════════════════════════════════════
  驗證完成！
════════════════════════════════════════════════════════

驗證摘要：
  總檢查項目: 30
  ✓ 通過: 30
  ✗ 失敗: 0
  ⚠ 警告: 0

  成功率: 100.0%

✅ 所有檢查通過！文件重組完全成功。
```

### Step 5: 手動驗證關鍵連結

在編輯器或瀏覽器中測試以下連結：

1. **主索引導航**
   - 打開 [`docs/epub-reader/README.md`](./epub-reader/README.md)
   - 點擊「Phase A - Service 層清理」連結
   - 確認能正確跳轉到 `phase-a-service-report.md`

2. **修復報告附錄**
   - 打開 `docs/epub-reader/roadmap.md`
   - 滾動到文件底部
   - 確認存在「附錄：後續架構調整」章節

3. **開發工作流程區分**
   - 打開 `docs/epub-reader/README.md`
   - 確認有兩個明確區分的 development-workflow 連結
   - 分別點擊驗證能正確跳轉

---

## 提交變更

### Step 6: Git 提交

```bash
# 1. 查看變更
git status

# 2. 添加所有變更
git add .

# 3. 提交變更
git commit -m "docs: 統一 Markdown 文件命名與結構

- 採用 kebab-case 命名規範
- 刪除重複文件（readme.md, optimization-roadmap.md）
- 統一 Phase 報告命名為 phase-{letter}-{topic}-report.md
- 合併修復報告為主報告的附錄章節
- 區分 development-workflow-local 與 development-workflow-vcs
- 修正拼寫：epub-reader-setup-guild.md → epub-reader-setup-guide.md
- 標記過時文件（reading-progress-optimization-plan 等）
- 更新主索引 README.md 導航結構
- 新增文件風格指南 (.github/DOCUMENTATION_STYLE_GUIDE.md)

變更統計：
- 刪除重複文件: 4 個
- 重命名文件: 9 個
- 合併修復報告: 2 個
- 標記過時文件: 3 個
- 新增文件: 1 個

文件健康度：6/10 → 9/10"

# 4. 推送到遠端
git push origin master
```

---

## 回滾方案

### 如果需要回滾

#### 方案 1：使用自動備份

```bash
# 1. 找到最新的備份目錄
ls -lt docs/.backup-* | head -1

# 2. 還原檔案
BACKUP_DIR="docs/.backup-20260130-123456"  # 替換為實際時間戳

cp -r "${BACKUP_DIR}/epub-reader/"* docs/epub-reader/
cp "${BACKUP_DIR}/root-level/"* docs/

# 3. 重置 Git 變更
git reset --hard HEAD
git clean -fd
```

#### 方案 2：使用 Git Reset

```bash
# 如果已提交但尚未推送
git reset --hard HEAD~1

# 如果已推送到遠端（需要強制推送）
git reset --hard HEAD~1
git push --force origin master  # ⚠️ 謹慎使用
```

---

## 常見問題

### Q1: 執行腳本時出現 "Permission denied"

**A:** 需要賦予執行權限：
```bash
chmod +x docs/markdown-reorganization-script.sh
```

### Q2: 驗證腳本報告斷裂連結

**A:** 手動檢查並修復：
1. 打開報告的檔案
2. 搜尋失效的連結
3. 更新為正確的相對路徑
4. 重新執行驗證腳本

### Q3: 合併後的報告過長難以閱讀

**A:** 這是預期行為。合併後的報告：
- Phase A: ~600-700 行（原 100 行 + 352 行修復報告）
- Phase C: ~450-550 行（原 100 行 + 373 行修復報告）

仍在可接受範圍（<1000 行）。使用編輯器的大綱功能可快速導航。

### Q4: Git 提示有未追蹤的備份目錄

**A:** 備份目錄已在 `.gitignore` 中排除。如果仍提示：
```bash
# 檢查 .gitignore
grep "\.backup" .gitignore

# 如果沒有，添加規則
echo "docs/.backup-*/" >> .gitignore
```

### Q5: 執行後發現遺漏某些文件

**A:** 檢查備份目錄：
```bash
# 列出備份內容
ls -la docs/.backup-*/epub-reader/

# 還原特定文件
cp docs/.backup-*/epub-reader/missing-file.md docs/epub-reader/
```

### Q6: 如何確認重組沒有破壞任何內容？

**A:** 執行完整驗證流程：
1. ✅ 執行 `verify-reorganization.sh`（自動化檢查）
2. ✅ 手動點擊主索引的 5-10 個連結
3. ✅ 在編輯器中搜尋 `phase-a`、`phase-b` 等關鍵字
4. ✅ 使用 `git diff` 檢查修改內容
5. ✅ 檢視合併後的附錄章節是否完整

---

## 相關資源

### 文件連結

- [文件風格指南](../.github/DOCUMENTATION_STYLE_GUIDE.md) - 未來維護規範
- [主索引 README](./epub-reader/README.md) - 更新後的主索引
- [Phase A 報告](./epub-reader/phase-a-service-report.md) - 含架構調整附錄
- [Phase C 報告](./epub-reader/phase-c-frontend-report.md) - 含路由修復附錄

### 執行腳本

- [`markdown-reorganization-script.sh`](./markdown-reorganization-script.sh) - 主執行腳本
- [`verify-reorganization.sh`](./verify-reorganization.sh) - 驗證腳本

---

## 執行檢查清單

執行前：
- [ ] 工作目錄乾淨（`git status` 無變更）
- [ ] 已了解變更範圍
- [ ] 已閱讀回滾方案

執行中：
- [ ] 執行 `markdown-reorganization-script.sh`
- [ ] 手動替換 `README-updated.md`
- [ ] 執行 `verify-reorganization.sh`
- [ ] 手動測試關鍵連結

執行後：
- [ ] 所有驗證通過（30/30）
- [ ] Git commit 訊息清晰
- [ ] 已推送到遠端
- [ ] 備份目錄已確認位置

---

**指南版本**：v1.0
**最後更新**：2026-01-30
**預估執行時間**：15-20 分鐘
**風險等級**：🟢 低風險（有完整備份與回滾方案）

---

**準備就緒！** 🚀

執行命令：
```bash
cd /home/cptw/aitehub
chmod +x docs/markdown-reorganization-script.sh
./docs/markdown-reorganization-script.sh
```
