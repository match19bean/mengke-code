# EPUB Reader Development Skill

**Skill Type**: opencode-project
**Version**: 1.0.0
**Last Updated**: 2026-02-24

## Activation Triggers

This skill MUST activate when:

- Working on any file under `epub-reader/` submodule
- Modifying `resources/js/Components/ElEpubReader.ce.vue`
- Touching composables in `epub-reader/resources/js/Composables/`
- Working with reading progress, bookmarks, highlights, or TTS features
- User mentions "epub", "電子書閱讀器", "書籤", "劃線", "閱讀器"

---

## Architecture Overview

### Dual File System (CRITICAL)

The EPUB reader is a **git submodule** at `epub-reader/`, but the main project has its own copy of the web component:

| Location | Purpose | Vite Alias |
|----------|---------|------------|
| `epub-reader/resources/js/` | Submodule source (composables, libs) | `@epub-reader` |
| `resources/js/Components/ElEpubReader.ce.vue` | **Main project copy** (what Vite builds) | `@` |
| `epub-reader/resources/js/Components/ElEpubReader.ce.vue` | Submodule copy (reference only) | — |

**CRITICAL**: `resources/js/Libs/web_component.js` imports from `@/Components/ElEpubReader.ce.vue` (main project). Changes to the submodule's `.ce.vue` file will NOT take effect unless also copied to the main project.

**Composables** (in `epub-reader/resources/js/Composables/`) are imported via `@epub-reader` alias and work directly — no copy needed.

### Web Component (Custom Element)

`ElEpubReader.ce.vue` is compiled as a Vue Custom Element via `defineCustomElement`. It renders inside shadow DOM as `<epub-reader>`.

Key implications:
- `agent-browser snapshot` cannot see elements inside shadow DOM
- Access Vue state via: `document.querySelector('epub-reader')._instance.setupState`
- Open drawer programmatically: set `sideMenuStatus = true` and one of `chapterListStatus/bookmarkListStatus/highlightListStatus = true`
- CSS scoping is handled by shadow DOM, not `<style scoped>`

### Composable Chain

```
useEpubBookmarks / useEpubHighlights
    ↓
useEpubReaderContentFeatureSetup
    ↓
useEpubReaderFeatureSetup
    ↓
useEpubReaderContainerImpl    ← main orchestrator
    ↓
ElEpubReader.ce.vue           ← UI layer
```

Any new method exposed from a composable must be threaded through this entire chain.

---

## Key Composables

### useEpubBookmarks.js
- `normalizeBookmark()` — validates & normalizes a bookmark object (id, page, totalPages, currentLocationCfi, chapterHref, chapterLabel, note, color)
- `resolveCurrentBookmark()` — creates bookmark from current reading position; falls back to `rendition.value.location` when `postReadData` CFI/href is empty
- `enrichBookmarksWithChapterInfo()` — enriches existing bookmarks with chapter names (called via `watch(book)`)
- `updateBookmark(id, { note, color })` — updates bookmark fields

### useEpubHighlights.js
- Highlights are **encrypted** in IndexedDB (AES via `authKey`)
- `enrichHighlightWithChapterInfo()` — adds chapter name to highlight via `resolveChapterInfo`
- `updateHighlight(cfiRange, { note, color })` — decrypts from IndexedDB, updates, re-encrypts

### useEpubChapterResolver.js
- **Shared** chapter resolution logic for both bookmarks and highlights
- `resolveChapterInfo(book, cfiOrHref)` — matches CFI or href to TOC entry
- Uses **filename comparison** (not full path) to match spine items to TOC entries
- Does NOT depend on DOM-based path normalization or `bookRootPath`

### useEpubReaderContainerImpl.js
- Main orchestrator — wires all composables together
- `book` ref is set by `useEpubBootstrapFlow` after EPUB loads
- `postReadData` is updated by `useEpubRendition` on `relocated` event

---

## Common Pitfalls

### 1. Path normalization in web component context
`document.createElement('a').href = relPath` resolves relative to the current page URL (`/epub-reader/reader/...`), which produces unexpected paths inside the reader. **Never use DOM-based path normalization for EPUB internal href matching.** Use filename extraction instead.

### 2. Timing: book vs postReadData
- `book.value` is set when EPUB finishes loading
- `postReadData.currentLocationCfi` and `.chapterHref` are set on `relocated` event (first page render)
- There is a gap where `book.value` exists but CFI/href are still empty strings
- Always provide fallback to `rendition.value.location.start` when needed

### 3. `defineProps` / `defineEmits` in `.ce.vue`
These are **compiler macros** — do NOT explicitly import them from `vue`. The submodule version may import them; the main project copy must remove those imports.

### 4. Settings JSON round-trip
Backend `ReadingProgressSettingsService::normalizeBookmarks()` preserves: `id`, `page`, `totalPages`, `currentLocationCfi`, `chapterHref`, `overallPercentage`, `createdAt`, `chapterLabel`, `note`, `color`. When adding new bookmark/highlight fields, update the backend normalize method too.

---

## Build & Deploy

### Build
```bash
./vendor/bin/sail pnpm run build
```

### Deploy (per docs/epub-reader/operations.md)
```bash
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan config:cache
./vendor/bin/sail artisan route:cache
./vendor/bin/sail artisan queue:restart
```

### Testing
```bash
./vendor/bin/sail artisan test --compact --filter=Epub
```
- Pre-existing failure: `EpubReaderUmdImportsTest` (missing `axios_vue.js`) — unrelated
- epub-reader submodule changes need **separate commit**

---

## Browser Testing the Reader

### Headless browser access
```bash
agent-browser open "https://unlocking.test/epub-reader/reader/{PRODUCT_ID}" --ignore-https-errors
```

### Accessing shadow DOM state
```javascript
// Get Vue instance
var vm = document.querySelector('epub-reader')._instance.setupState;

// Open bookmark drawer
vm.bookmarkListStatus = true;
vm.sideMenuStatus = true;
vm.drawerActiveTab = 'bookmark';

// Check bookmarks data
vm.bookmarks; // array of bookmark objects
```

### Reading browser logs
Use `browser-logs` tool from Laravel Boost — the EPUB reader logs debug info (settings changes, loading events) to the browser console, which is forwarded to Laravel log.

---

## Data Structures

### Bookmark
```javascript
{
  id: string,           // hash or "{cfi}-{page}"
  page: number,
  totalPages: number,
  currentLocationCfi: ?string,  // epubcfi(...)
  chapterHref: ?string,         // e.g. "OEBPS/Text/Section0001.xhtml"
  overallPercentage: ?number,   // 0.0 - 1.0
  createdAt: string,            // ISO 8601
  chapterLabel: string,         // e.g. "成語八十一：斷壁殘垣"
  note: string,
  color: string,                // hex, default "#bbffff"
}
```

### Highlight
```javascript
{
  cfiRange: string,      // epubcfi range
  text: string,          // highlighted text
  note: string,
  color: string,         // hex
  createdAt: string,
  chapterLabel: string,  // enriched after load
  chapterIndex: number,
}
```
