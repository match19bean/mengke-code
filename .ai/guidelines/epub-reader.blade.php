## EPUB Reader 開發規則

### 子模組與主專案

- EPUB Reader 是 `epub-reader/` git submodule
- **Composables** (`epub-reader/resources/js/Composables/`) — 直接修改即可，透過 `@epub-reader` Vite alias 引用
- **ElEpubReader.ce.vue** — 有兩份：
  - `epub-reader/resources/js/Components/ElEpubReader.ce.vue`（子模組原始碼）
  - `resources/js/Components/ElEpubReader.ce.vue`（主專案，**Vite 實際使用此份**）
  - 修改 `.ce.vue` 時必須同步兩份，否則變更不會生效
- `defineProps` / `defineEmits` 是 Vue 編譯器巨集，主專案 `.ce.vue` 不可顯式 import

### Composable 串接鏈

新增方法必須經過完整串接：
`useEpubXxx` → `useEpubReaderContentFeatureSetup` → `useEpubReaderFeatureSetup` → `useEpubReaderContainerImpl` → `ElEpubReader.ce.vue`

### 章節名稱解析

- 使用 `resolveChapterInfo(book, cfiOrHref)` — 基於**檔名比對**（非 DOM 路徑）
- 不要使用 `document.createElement('a')` 做 EPUB 內部 href 正規化
- `book.value` 載入完成後，`postReadData` 的 CFI/href 可能仍是空的（`relocated` 事件尚未觸發），需 fallback 到 `rendition.value.location.start`

### 後端

- 書籤/劃線新欄位需更新 `ReadingProgressSettingsService::normalizeBookmarks()`
- 書籤欄位：id, page, totalPages, currentLocationCfi, chapterHref, overallPercentage, createdAt, chapterLabel, note, color

### 建置與部署

```bash
./vendor/bin/sail pnpm run build
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan config:cache
./vendor/bin/sail artisan route:cache
./vendor/bin/sail artisan queue:restart
```

### 測試

```bash
./vendor/bin/sail artisan test --compact --filter=Epub
```

### 瀏覽器偵錯

Web component 渲染在 shadow DOM 中，`agent-browser snapshot` 無法看到內部元素。
透過 JS 存取 Vue 狀態：`document.querySelector('epub-reader')._instance.setupState`

### 詳細 Skill 文件

完整開發指南見 `.ai/skills/epub-reader-development/SKILL.md`
