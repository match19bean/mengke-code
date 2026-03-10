# 📝 文件風格指南

> 本指南規範專案中所有 Markdown 文件的命名、結構與維護原則。
> 適用於：開發文件、技術報告、API 文檔、使用手冊等。

**版本**：v1.0
**最後更新**：2026-01-30
**適用範圍**：`/docs/` 與 `/epub-reader/docs/` 下的所有 .md 文件

---

## 📋 目錄

- [命名規範](#命名規範)
- [文件結構](#文件結構)
- [寫作風格](#寫作風格)
- [維護原則](#維護原則)
- [檢查清單](#檢查清單)

---

## 命名規範

### 基本規則

#### ✅ 採用 kebab-case（全小寫連字符）

```
✅ 正確示例：
- database-schema.md
- api-integration-guide.md
- phase-a-service-report.md

❌ 錯誤示例：
- DatabaseSchema.md          (PascalCase)
- API_Integration_Guide.md   (底線分隔)
- Phase-A-Service-Report.md  (混合大小寫)
```

#### 例外情況：標準檔名保持大寫

以下檔名遵循業界慣例，保持全大寫：

```
README.md          ← GitHub 標準
CHANGELOG.md       ← Keep a Changelog 標準
LICENSE.md         ← 授權文件標準
CONTRIBUTING.md    ← 貢獻指南標準
CODE_OF_CONDUCT.md ← 行為準則標準
```

### 專案特定檔名

```
CLAUDE.md          ← AI 提示指令（專案特定）
GEMINI.md          ← AI 提示指令（專案特定）
AGENTS.md          ← AI Agent 配置
```

---

### 標準命名模式

#### 1. 指南文件

```
{主題}-guide.md
```

**示例：**
- `installation-guide.md` - 安裝指南
- `deployment-guide.md` - 部署指南
- `troubleshooting-guide.md` - 故障排查指南

#### 2. 技術報告

```
{階段}-{主題}-report.md
```

**示例：**
- `phase-a-service-report.md` - Phase A Service 層報告
- `phase-b-controller-report.md` - Phase B Controller 報告
- `q1-performance-report.md` - Q1 效能報告

#### 3. 規劃文件

```
{主題}-plan.md
```

**示例：**
- `optimization-plan.md` - 優化計畫
- `migration-plan.md` - 遷移計畫
- `testing-plan.md` - 測試計畫

#### 4. 技術規格

```
{主題}-spec.md
{主題}-specification.md
```

**示例：**
- `api-spec.md` - API 規格
- `database-spec.md` - 資料庫規格

#### 5. 歸檔文件

```
{原檔名}-archive-{YYYYMMDD}.md
```

**示例：**
- `optimization-roadmap-archive-20260124.md`
- `api-spec-archive-20251215.md`

**原則：**
- 使用 ISO 8601 日期格式（YYYYMMDD）
- 日期為歸檔當日
- 保留原檔名以便追溯

#### 6. 階段完成報告

```
phase-{letter}-{主題}-report.md
```

**示例：**
- `phase-a-service-report.md`
- `phase-b-controller-report.md`
- `phase-t3-testing-report.md` ← T 代表 Technical/Testing

**避免使用：**
```
❌ phase1-report.md           (使用數字)
❌ phase-a-completion-report.md (冗長)
❌ PhaseA-Service-Report.md   (大小寫混亂)
```

---

### 命名最佳實踐

#### ✅ 應該做的

1. **使用完整單字**
   ```
   ✅ database-configuration.md
   ❌ db-config.md
   ```

2. **保持簡潔但清晰**
   ```
   ✅ api-integration.md
   ❌ api-integration-with-third-party-services-and-authentication.md
   ```

3. **使用業界標準術語**
   ```
   ✅ api-reference.md
   ✅ troubleshooting.md
   ✅ changelog.md
   ```

4. **反映文件內容**
   ```
   ✅ database-migration-guide.md    (清楚說明內容)
   ❌ guide-1.md                     (無法理解內容)
   ```

#### ❌ 應該避免的

1. **避免縮寫（除非是業界標準）**
   ```
   ❌ cfg.md       → ✅ configuration.md
   ❌ db.md        → ✅ database.md

   ✅ api.md       (業界標準縮寫)
   ✅ aws.md       (業界標準縮寫)
   ✅ cfi.md       (領域特定標準)
   ```

2. **避免版本號作為檔名**
   ```
   ❌ api-spec-v2.md              (版本應記錄在文件內)
   ✅ api-spec.md                 (版本號放在文件 frontmatter)
   ✅ api-spec-archive-20260130.md (封存例外)
   ```

3. **避免特殊字元**
   ```
   ❌ api&services.md
   ❌ file(new).md
   ❌ test#1.md
   ```

4. **避免過長檔名**
   ```
   ❌ complete-guide-to-epub-reader-integration-and-deployment.md
   ✅ epub-reader-integration.md
   ```

---

## 文件結構

### 標準文件模板

#### 技術指南

```markdown
# {標題}

> {簡短描述 - 1-2 句話說明文件用途}

**版本**：v1.0
**最後更新**：YYYY-MM-DD
**維護者**：@username

---

## 目錄

- [概述](#概述)
- [前置需求](#前置需求)
- [安裝步驟](#安裝步驟)
- [配置說明](#配置說明)
- [常見問題](#常見問題)

---

## 概述

[內容...]

## 前置需求

[內容...]

---

## 相關資源

- [相關文件 1](./link1.md)
- [相關文件 2](./link2.md)

---

**最後更新**：YYYY-MM-DD
```

#### 技術報告

```markdown
# {階段/專案名稱} - 完成報告

**完成日期**：YYYY-MM-DD
**執行者**：Team/Person
**狀態**：✅ 已完成 / 🔄 進行中 / ⏸️ 暫停

---

## 📊 執行摘要

- 目標 1: ✅ 達成
- 目標 2: ✅ 達成
- 目標 3: ⚠️ 部分達成

**總體成果**：[簡短描述]

---

## 🎯 完成項目清單

### 1. [項目名稱]

[詳細說明]

---

## 📈 指標與成效

| 指標       | 目標 | 實際達成 | 達成率 |
| ---------- | ---- | -------- | ------ |
| 程式碼削減 | 1000 | 1250     | 125%   |

---

## 💡 經驗總結

### 成功要素

1. [要素 1]
2. [要素 2]

### 遭遇挑戰

1. [挑戰 1]
2. [挑戰 2]

---

## 📝 後續建議

### 短期（本週）
- [ ] 行動項 1
- [ ] 行動項 2

### 長期（本月/下季）
- [ ] 行動項 1
- [ ] 行動項 2

---

**報告完成時間**：YYYY-MM-DD HH:MM UTC+8
```

---

## 寫作風格

### 語言與語氣

#### 繁體中文優先

- 一律使用**繁體中文（zh-Hant/zh-TW）**
- 技術術語保留英文（如 API, Service, Controller）
- 程式碼、指令、錯誤訊息保留原文

#### 語氣規範

```
✅ 使用：主動式、陳述句、專業但親和
✅ 示例：「執行以下命令安裝套件」
❌ 避免：被動式、過於口語
❌ 示例：「套件可以被安裝通過執行命令」
```

### 格式規範

#### 標題層級

```markdown
# H1 - 文件標題（每個文件只有一個）

## H2 - 主要章節

### H3 - 次要章節

#### H4 - 細節說明
```

**規則：**
- H1 只用於文件標題
- 避免跳級（H2 → H4）
- 最多使用到 H4

#### 列表格式

**無序列表：**
```markdown
- 第一項
- 第二項
  - 子項目 2.1
  - 子項目 2.2
- 第三項
```

**有序列表：**
```markdown
1. 第一步驟
2. 第二步驟
   1. 子步驟 2.1
   2. 子步驟 2.2
3. 第三步驟
```

#### 程式碼區塊

````markdown
```bash
# 指定語言以獲得語法高亮
npm install
```

```php
// PHP 範例
class Example {
    //...
}
```
````

#### 表格格式

```markdown
| 欄位 1   | 欄位 2 | 欄位 3   |
| -------- | ------ | -------- |
| 內容 1.1 | 內容 1.2 | 內容 1.3 |
| 內容 2.1 | 內容 2.2 | 內容 2.3 |
```

**對齊規則：**
- 標題列使用 `|` 分隔
- 使用連字符 `-` 作為分隔線
- 內容左對齊

#### Emoji 使用

```markdown
✅ 適當使用：章節標題、狀態標記
- 📊 執行摘要
- ✅ 已完成
- 🔄 進行中
- ❌ 失敗

❌ 避免濫用：正文內容、專業報告
```

**標準 Emoji 參考：**

| 用途         | Emoji | 使用情境               |
| ------------ | ----- | ---------------------- |
| 完成/成功    | ✅    | 任務狀態、測試通過     |
| 進行中       | 🔄    | 任務狀態               |
| 待處理       | ⏳    | 任務狀態               |
| 失敗/錯誤    | ❌    | 測試失敗、問題         |
| 警告/注意    | ⚠️    | 重要提醒               |
| 資訊/說明    | ℹ️    | 補充資訊               |
| 文件         | 📄    | 文件連結               |
| 資料夾       | 📂    | 目錄結構               |
| 設定/工具    | ⚙️    | 配置說明               |
| 測試         | 🧪    | 測試相關               |
| 效能/速度    | ⚡    | 效能優化               |
| 安全/鎖定    | 🔒    | 安全性相關             |
| 火箭/部署    | 🚀    | 部署、發布             |
| 錯誤/除錯    | 🐛    | Bug 修復               |
| 想法/創新    | 💡    | 設計決策、建議         |
| 圖表/統計    | 📊    | 數據分析               |
| 目標         | 🎯    | 目標設定               |
| 時程/日曆    | 🗓️    | 時程規劃               |
| 檢查/核取    | ☑️    | 檢查清單               |
| 星號/重要    | ⭐    | 重點標記               |

---

### 內容組織

#### 由上而下原則

```
1. 摘要（執行摘要）
2. 目標與背景
3. 詳細內容
4. 結論與後續行動
```

#### 一個主題一個段落

```markdown
✅ 好的組織：
## 安裝步驟

### 1. 環境準備
[內容...]

### 2. 下載套件
[內容...]

### 3. 配置設定
[內容...]

❌ 不好的組織：
## 安裝與配置
[混雜安裝、配置、測試的內容...]
```

---

## 維護原則

### 文件生命週期

#### 1. 新增文件

**步驟：**
1. 確認文件不存在重複
2. 選擇適當的命名格式
3. 使用標準模板
4. 在主索引（README.md）中添加連結
5. 提交 Git commit

**Commit 訊息格式：**
```bash
docs: add {主題} guide

# 或
docs(epub-reader): add CFI implementation guide
```

#### 2. 更新文件

**更新時機：**
- 功能變更導致文件過時
- 發現錯誤或不清楚的描述
- 補充遺漏的資訊

**更新步驟：**
1. 更新 `最後更新` 日期
2. 若有重大變更，更新版本號
3. 在文件底部添加變更說明（可選）
4. 提交清晰的 commit 訊息

**Commit 訊息格式：**
```bash
docs: update {主題} - {變更摘要}

# 示例
docs: update installation guide - add Docker setup
```

#### 3. 歸檔文件

**歸檔時機：**
- 文件內容已完全被新版本取代
- 保留歷史記錄價值但不再適用

**歸檔步驟：**
```bash
# 1. 重命名文件
git mv old-guide.md old-guide-archive-20260130.md

# 2. 在新文件頂部添加說明
> ⚠️ **已封存文件**
> 本文件於 2026-01-30 封存。
> 詳見最新版本：[新版指南](./new-guide.md)

# 3. 更新主索引連結
```

#### 4. 刪除文件

**刪除前檢查：**
- [ ] 確認沒有其他文件連結到此文件
- [ ] 確認 Git 歷史已足夠（可追溯）
- [ ] 考慮是否應歸檔而非刪除

**刪除步驟：**
```bash
# 使用 git rm 保留歷史記錄
git rm docs/obsolete-file.md

git commit -m "docs: remove obsolete {主題} (replaced by {新文件})"
```

---

### 過時標記規範

#### 完全過時文件

```markdown
> ⚠️ **已完成計畫**
> 本計畫於 YYYY-MM-DD 完成實施。
> 詳見：[完成報告](./completion-report.md)

[原內容...]
```

#### 部分過時文件

```markdown
> ⚠️ **部分過時**
> 本文件的以下部分已過時：
> - ~~章節 2：安裝流程~~ → 詳見 [新版安裝指南](./new-installation.md)
> - ~~章節 4：API 規格~~ → 詳見 [API v2 規格](./api-v2-spec.md)

[原內容...]
```

#### 關聯文件標記

```markdown
> ℹ️ **相關文件**
> 此文件與以下文件相關：
> - [測試策略](./testing-strategy.md) - 完整測試方法論
> - [部署指南](./deployment.md) - 生產環境部署

[原內容...]
```

---

### 連結管理

#### 內部連結格式

```markdown
✅ 使用相對路徑：
[設定指南](./configuration.md)
[主專案 README](../../README.md)

❌ 避免絕對路徑：
[設定指南](/home/user/project/docs/configuration.md)
```

#### 錨點連結

```markdown
✅ 連結到特定章節：
[Phase A 架構調整](./phase-a-service-report.md#附錄後續架構調整)

✅ 同文件內跳轉：
[跳至結論](#結論)
```

#### 外部連結

```markdown
✅ 包含描述性文字：
詳見 [Laravel 12 官方文件](https://laravel.com/docs/12.x)

❌ 避免裸露 URL：
詳見 https://laravel.com/docs/12.x
```

---

### 版本控制

#### 文件版本號

使用語意化版本號：`v{major}.{minor}`

```
v1.0 - 初版發布
v1.1 - 小幅更新（新增章節、修正錯誤）
v2.0 - 重大改版（結構變更、內容重寫）
```

#### Frontmatter 範例

```markdown
---
title: EPUB Reader 安裝指南
version: v2.1
last_updated: 2026-01-30
author: Development Team
tags: [epub, installation, guide]
status: active
---

# EPUB Reader 安裝指南

[內容...]
```

---

## 檢查清單

### 新增文件前檢查

- [ ] 確認沒有重複或類似文件存在
- [ ] 檔名符合 kebab-case 規範
- [ ] 選擇了適當的文件模板
- [ ] 包含必要的 frontmatter
- [ ] 在主索引中添加連結
- [ ] Commit 訊息清晰

### 更新文件前檢查

- [ ] 更新 `最後更新` 日期
- [ ] 檢查所有內部連結是否有效
- [ ] 確認範例程式碼可執行
- [ ] 校對繁體中文用語
- [ ] 檢查 Emoji 使用是否適當

### 定期維護檢查（每月）

- [ ] 是否有過時內容需要標記？
- [ ] 是否有新功能需要補充文件？
- [ ] 內部連結是否都有效？
- [ ] 是否有重複內容可以合併？
- [ ] 是否有應該歸檔的舊文件？

### 文件審查標準

#### 內容品質

- [ ] 資訊準確無誤
- [ ] 步驟清晰可執行
- [ ] 範例程式碼可運行
- [ ] 無拼寫或語法錯誤
- [ ] 術語使用一致

#### 結構組織

- [ ] 標題層級正確
- [ ] 章節邏輯清晰
- [ ] 由上而下組織
- [ ] 包含目錄（長文件）
- [ ] 包含相關資源連結

#### 可讀性

- [ ] 段落長度適中（<5 行）
- [ ] 使用列表與表格
- [ ] 程式碼區塊有語法高亮
- [ ] 適當使用 Emoji 標記
- [ ] 避免專業術語堆砌

---

## 範例參考

### 優秀文件範例

專案內參考：

- [epub-reader/README.md](../../epub-reader/README.md) - 套件主文件
- [docs/epub-reader/configuration.md](../epub-reader/configuration.md) - 配置指南
- [docs/epub-reader/phase-a-service-report.md](../epub-reader/phase-a-service-report.md) - 技術報告

### 外部參考

- [Keep a Changelog](https://keepachangelog.com/zh-TW/1.0.0/) - CHANGELOG 標準
- [Google 技術寫作指南](https://developers.google.com/tech-writing)
- [GitLab 文件風格指南](https://docs.gitlab.com/ee/development/documentation/styleguide/)

---

## 附錄：常見問題

### Q1: 何時使用大寫檔名（如 README.md）？

**A:** 只在以下情況使用：
- 業界標準慣例（README, CHANGELOG, LICENSE 等）
- 專案特定配置（CLAUDE.md, GEMINI.md）

其他所有情況使用 kebab-case。

### Q2: 如何處理重複內容？

**A:** 遵循 DRY 原則：
1. 保留最完整的版本
2. 其他版本改為連結指向主版本
3. 或考慮合併為單一文件

### Q3: 是否應該翻譯所有英文術語？

**A:** 不需要。以下情況保留英文：
- 業界標準術語（API, Service, Controller）
- 專有名詞（Laravel, Vue, Redis）
- 程式碼相關（function, class, method）

### Q4: 文件應該多詳細？

**A:** 遵循原則：
- 指南文件：步驟可複現
- 技術報告：量化指標、決策原因
- API 文檔：所有參數與回傳值
- 一般原則：足以讓新人理解

---

**本指南版本**：v1.0
**最後更新**：2026-01-30
**維護者**：Development Team

---

## 變更歷史

- **v1.0** (2026-01-30) - 初版發布
  - 建立完整的命名規範
  - 定義文件結構標準
  - 制定維護原則
