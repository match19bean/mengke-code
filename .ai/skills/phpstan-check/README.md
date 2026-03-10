# PHPStan Check Skill - Quick Reference

## 🚀 快速啟動

### 使用時機

當使用者說：

- "請幫我 commit"
- "提交程式碼"
- "檢查程式碼品質"
- "run phpstan"

### 執行流程

```bash
# 1. 格式化
vendor/bin/pint --dirty

# 2. 分析變更的檔案
vendor/bin/phpstan analyse app/YourFile.php --level=8

# 3. 如果通過，才允許 commit
git add .
git commit -m "..."
```

---

## 📝 常見使用範例

### 範例 1：提交前檢查

**使用者**："請幫我 commit 剛剛修改的檔案"

**AI 執行**：

```bash
# 1. 查看變更
git status --short | grep "\.php$"

# 2. 格式化
vendor/bin/pint --dirty

# 3. 檢查
vendor/bin/phpstan analyse app/Services/NewService.php --level=8

# 4. 如果通過
git add .
git commit -m "feat: add new service"
```

### 範例 2：修正錯誤

**PHPStan 輸出**：

```
------ ---------------------------------------------
 Line   app/Services/EbookService.php
------ ---------------------------------------------
 42     Parameter #1 $user expects User, mixed given
 58     Method process() has no return type specified
------ ---------------------------------------------
```

**修正方式**：

```php
// Before (line 42)
public function process($user)

// After
public function process(User $user): void
```

---

## 🎯 整合到 Git Workflow

### 與 git-master skill 協作

1. **git-master** 負責：

   - 分析變更內容
   - 產生 commit message
   - 執行 git 操作

2. **phpstan-check** 負責：
   - 程式碼品質檢查
   - 型別安全驗證
   - 阻擋有問題的 commit

### 執行順序

```
使用者要求 commit
    ↓
Pint 格式化
    ↓
PHPStan 檢查
    ↓
通過？ ──No──→ 報告錯誤，等待修正
    ↓
   Yes
    ↓
Git commit
```

---

## ⚠️ 重要規則

1. **永遠先執行 Pint，再執行 PHPStan**
2. **Level 8 不可降級**（除非使用者明確要求）
3. **有 PHPStan 錯誤就不允許 commit**
4. **只分析變更的檔案**（除非使用者要求全專案檢查）
5. **報告錯誤時要提供修正建議**

---

## 📚 詳細文件

完整的 skill 文件請參考：`.ai/skills/phpstan-check/SKILL.md`
