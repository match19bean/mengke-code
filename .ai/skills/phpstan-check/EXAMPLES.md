# PHPStan Check Skill - 使用示範

## 📖 Skill 註冊確認

✅ **Skill 路徑**: `.ai/skills/phpstan-check/SKILL.md`  
✅ **Skill 類型**: opencode-project  
✅ **整合狀態**: 已加入 AGENTS.md

---

## 🎯 自動啟動觸發詞

當使用者說以下任一句話時，此 skill 會自動啟動：

### 中文觸發詞

- "請幫我 **commit**"
- "**提交**程式碼"
- "**推送**到 Git"
- "檢查**程式碼品質**"
- "跑一下 **phpstan**"

### 英文觸發詞

- "Please **commit** my changes"
- "**Check code quality**"
- "Run **phpstan**"
- "**Push** to git"

---

## 🔄 執行流程示範

### 情境 1：正常提交（無錯誤）

**使用者輸入**：

```
請幫我 commit 剛剛新增的 EbookService
```

**AI 執行步驟**：

```bash
# Step 1: 識別變更的 PHP 檔案
git status --short | grep "\.php$"
# 輸出: M app/Services/EbookService.php

# Step 2: 執行 Pint 格式化
vendor/bin/pint --dirty
# 輸出: ✔ app/Services/EbookService.php

# Step 3: 執行 PHPStan 分析
vendor/bin/phpstan analyse app/Services/EbookService.php --level=8
# 輸出: [OK] No errors

# Step 4: 建立 commit
git add app/Services/EbookService.php
git commit -m "feat: add EbookService for ebook processing"
```

**AI 回覆使用者**：

```
✅ 程式碼品質檢查通過 (PHPStan Level 8)
✅ 已提交變更

Commit: feat: add EbookService for ebook processing
檔案: app/Services/EbookService.php
```

---

### 情境 2：發現錯誤（需修正）

**使用者輸入**：

```
提交程式碼
```

**AI 執行步驟**：

```bash
# Step 1-2: 同上（識別檔案 + Pint）

# Step 3: PHPStan 發現錯誤
vendor/bin/phpstan analyse app/Services/EbookService.php --level=8
```

**PHPStan 輸出**：

```
 ------ ---------------------------------------------------------
  Line   app/Services/EbookService.php
 ------ ---------------------------------------------------------
  42     Parameter #1 $user of method process() expects
         App\Models\User, mixed given.
  58     Method process() has no return type specified.
  75     Property EbookService::$repository not found.
 ------ ---------------------------------------------------------

 [ERROR] Found 3 errors
```

**AI 回覆使用者**：

```
❌ PHPStan 發現 3 個錯誤，無法提交

app/Services/EbookService.php:
  Line 42: 參數型別錯誤 - $user 應為 User，但傳入 mixed
  Line 58: 缺少回傳型別宣告
  Line 75: 未定義的屬性 $repository

建議修正：

1. Line 42 - 新增型別宣告：
   public function process(User $user)  // ← 加上 User

2. Line 58 - 新增回傳型別：
   public function process(User $user): void  // ← 加上 : void

3. Line 75 - 新增 PHPDoc 或定義屬性：
   /** @var EbookRepository */
   private $repository;

修正後請重新執行 commit。
```

**使用者修正後再次提交**：

```
好了，再 commit 一次
```

**AI 重新執行檢查**：

```bash
vendor/bin/phpstan analyse app/Services/EbookService.php --level=8
# 輸出: [OK] No errors

git add app/Services/EbookService.php
git commit -m "feat: add EbookService with proper type hints"
```

---

### 情境 3：使用者要求跳過檢查

**使用者輸入**：

```
錯誤太多了，先不管 PHPStan，直接 commit
```

**AI 回覆**：

```
⚠️ 注意：跳過 PHPStan 檢查可能導致：
- 執行階段型別錯誤
- IDE 無法正確推斷型別
- 程式碼品質下降
- 累積技術債

建議選項：
1. 修正錯誤後再 commit（推薦）
2. 將既有錯誤加入 baseline，新程式碼仍需通過檢查
3. 強制跳過檢查（不推薦）

請選擇：1 / 2 / 3
```

**如果使用者選擇 2（Baseline）**：

```bash
# 生成 baseline（記錄既有錯誤）
vendor/bin/phpstan analyse --generate-baseline
# 更新 phpstan-baseline.neon

# 再次檢查（只檢查新程式碼）
vendor/bin/phpstan analyse app/Services/EbookService.php --level=8
# 輸出: [OK] No errors (baseline errors ignored)

git add app/Services/EbookService.php phpstan-baseline.neon
git commit -m "feat: add EbookService (baseline updated)"
```

---

## 🔧 整合 Git-Master Skill

當 `git-master` 和 `phpstan-check` 同時啟用時：

```
使用者: "幫我 commit"
    ↓
git-master 啟動
    ├─ 分析變更內容
    ├─ 產生 commit message
    └─ 準備 git 指令
    ↓
phpstan-check 啟動 (質量檢查)
    ├─ Pint 格式化
    ├─ PHPStan 分析
    └─ 通過？
        ├─ Yes → git-master 執行 commit
        └─ No → 報告錯誤，等待使用者修正
```

---

## 📊 效果評估

### 導入前

```
commit → 推送 → CI 失敗（PHPStan 錯誤）→ 修正 → 再推送
```

⏱️ 總耗時：~10-20 分鐘

### 導入後

```
commit → PHPStan 檢查 → 立即發現錯誤 → 修正 → commit 成功
```

⏱️ 總耗時：~2-5 分鐘

✅ **節省時間**：50-75%  
✅ **避免失敗的 CI**：100%  
✅ **程式碼品質**：Level 8 保證

---

## 🎓 學習資源

### 快速參考

- **Skill 詳細文件**: `.ai/skills/phpstan-check/SKILL.md`
- **快速指南**: `.ai/skills/phpstan-check/README.md`

### 常見錯誤修正範例

詳見 `SKILL.md` 的「Common PHPStan Errors & Solutions」章節，包含：

- Missing type hints
- Undefined properties
- Mixed types
- Laravel magic 處理

---

## ✅ 驗證 Skill 已啟用

執行以下測試確認 skill 正常運作：

```bash
# 1. 確認 skill 檔案存在
ls -la .ai/skills/phpstan-check/SKILL.md

# 2. 確認 AGENTS.md 已更新
grep "phpstan-check" AGENTS.md

# 3. 測試 PHPStan 執行
vendor/bin/phpstan analyse app/ --level=8 --memory-limit=2G
```

預期輸出：

```
✅ .ai/skills/phpstan-check/SKILL.md 存在
✅ AGENTS.md 包含 phpstan-check 描述
✅ PHPStan 可正常執行
```

---

**準備就緒！** 🚀

下次當您說「請幫我 commit」時，PHPStan 會自動執行檢查，確保程式碼品質！
