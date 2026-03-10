# EPUB Reader Development Skill - Quick Reference

## 使用時機

當使用者說：
- "修改電子書閱讀器"
- "書籤/劃線功能調整"
- "epub reader 有 bug"
- 任何涉及 `epub-reader/` 子模組的工作

## 核心知識

### 檔案修改規則

1. **Composables**（`epub-reader/resources/js/Composables/`）→ 直接修改，Vite 透過 `@epub-reader` alias 引用
2. **一般 Libs**（`epub-reader/resources/js/Libs/*.js`，不含 `web_component.js`）→ 直接修改即可（主專案會透過 `@epub-reader` 吃到）
3. **ElEpubReader.ce.vue**（`epub-reader/resources/js/Components/ElEpubReader.ce.vue`）→ 修改後執行 `./vendor/bin/sail composer epub:sync-component`
4. **web_component.js**（`epub-reader/resources/js/Libs/web_component.js`）→ 修改後執行 `./vendor/bin/sail composer epub:sync-web-component-lib`
5. **PHP 後端**（`epub-reader/src/`）→ 直接修改；若要讓主專案立即吃到更新，執行 `./vendor/bin/sail composer epub:sync-package`
6. **新增功能**（跨 composable / container / component）→ 完成後執行 `./vendor/bin/sail composer epub:sync-all`

### 同步規則（固定）

- `composer.json` 使用 `path repository + symlink:false`，所以 `vendor/cptw-and-yunwu/epub-reader` 不會自動反映子模組未安裝的變更。
- 主專案實際打包的是 `resources/js/Components/ElEpubReader.ce.vue`，不是子模組內同名檔案。
- 主專案實際入口也使用 `resources/js/Libs/web_component.js`，不是子模組內同名檔案。
- `epub:sync-component` 會：
  - 複製子模組 `.ce.vue` 到主專案
  - 自動移除主專案版本中的 `defineProps/defineEmits` import
- `epub:sync-web-component-lib` 會複製子模組 `web_component.js` 到主專案入口檔。
- `epub:sync-package` 會把 `epub-reader/` 同步到 `vendor/cptw-and-yunwu/epub-reader/`（排除 `.git`、`vendor`、`node_modules`、`public/build`）

### 開發 SOP（每次修改都走）

1. 在 `epub-reader/` 子模組完成功能修改。
2. 若有改 `.ce.vue`，先執行：`./vendor/bin/sail composer epub:sync-component`。
3. 若有改 `web_component.js`，執行：`./vendor/bin/sail composer epub:sync-web-component-lib`。
4. 若有改 PHP 或需同步套件原始碼到 `vendor/`，執行：`./vendor/bin/sail composer epub:sync-package`（或直接 `epub:sync-all`）。
5. 若需要更新 UMD fallback（`public/vendor/epub-reader/*`），執行：`./vendor/bin/sail composer epub:build-and-sync-package-assets`（會先清空目標目錄再同步）。
6. 主專案前端驗證前執行：`./vendor/bin/sail pnpm run build`。
7. 提交順序：
   - 先在子模組 repo commit + push
   - 再回主專案 commit（包含 submodule pointer 與主專案必要同步檔）

### 新方法暴露路徑

```
useEpubXxx.js (定義)
  → useEpubReaderContentFeatureSetup.js (解構+回傳)
  → useEpubReaderFeatureSetup.js (解構+回傳)
  → useEpubReaderContainerImpl.js (解構+回傳)
  → ElEpubReader.ce.vue (使用)
```

### 章節名稱解析

使用 `resolveChapterInfo(book, cfiOrHref)` — 透過**檔名比對**匹配 spine item 和 TOC entry。不需要傳入 `bookRootPath`。

### 瀏覽器偵錯

```javascript
// 存取 Vue 狀態
var vm = document.querySelector('epub-reader')._instance.setupState;

// 開啟書籤 drawer
vm.bookmarkListStatus = true;
vm.sideMenuStatus = true;
vm.drawerActiveTab = 'bookmark';
```

## 完整文件

詳見：`.ai/skills/epub-reader-development/SKILL.md`
