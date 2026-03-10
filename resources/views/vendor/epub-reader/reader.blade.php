<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="epub-force-pkg" content="{{ request()->boolean('epub_force_pkg') ? '1' : '0' }}">
    <meta name="app-debug" content="{{ config('app.debug') ? '1' : '0' }}">
    <title>{{ $title ?? 'EPUB Reader' }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/epub-reader/epub-reader.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/epub-reader/aitehub/remixicon/remixicon.css') }}">
    <style>
        html,
        body.epub-reader-body {
            margin: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        body.epub-reader-body > epub-reader {
            display: block;
            width: 100%;
            height: 100%;
        }
    </style>
</head>
<body class="epub-reader-body">
    <epub-reader epub-reader-prop='@json($readerData)'></epub-reader>

    <!-- 同步狀態顯示 -->
    <div id="sync-status-container" style="display: none; position: fixed; top: 1rem; right: 1rem; z-index: 9999; border-radius: 0.375rem; background-color: rgba(0, 0, 0, 0.7); padding: 0.5rem 0.75rem; font-size: 0.75rem; line-height: 1rem; color: white; opacity: 0.8;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span id="sync-status-label">同步狀態：已同步</span>
            <span id="sync-queue-badge" style="display: none; min-width: 18px; align-items: center; justify-content: center; border-radius: 9999px; background-color: rgb(249 115 22); padding: 0 0.25rem; font-size: 10px; line-height: 14px; color: white;">0</span>
            <button id="sync-retry-btn" style="display: none; border-radius: 0.25rem; background-color: rgba(255, 255, 255, 0.2); padding: 0.125rem 0.5rem; color: white; border: none; cursor: pointer;">重試</button>
        </div>
        <div id="sync-error-message" style="display: none; margin-top: 0.25rem; font-size: 11px; color: rgb(254 202 202);"></div>
    </div>

    <script type="application/json" id="epub-reader-endpoints">
        @json($readerData['endpoints'] ?? [])
    </script>
    <script>
        const appDebugMeta = document
            .querySelector('meta[name="app-debug"]')
            ?.getAttribute('content');
        const APP_DEBUG = appDebugMeta === '1';
        const forcePkgMeta = document.querySelector('meta[name="epub-force-pkg"]')?.getAttribute('content');
        window.__EPUB_FORCE_PKG__ = forcePkgMeta === '1';
        const endpointsEl = document.getElementById("epub-reader-endpoints");
        if (endpointsEl) {
            try {
                window.__EPUB_READER_ENDPOINTS__ = JSON.parse(endpointsEl.textContent || "{}");

                // 加入主專案自訂的返回路徑配置
                if (!window.__EPUB_READER_ENDPOINTS__.webPaths) {
                    window.__EPUB_READER_ENDPOINTS__.webPaths = {};
                }
                window.__EPUB_READER_ENDPOINTS__.webPaths.backRoute = "{{ config('epub-reader.ui.back_route', '/member/bookshelf') }}";
                window.__EPUB_READER_ENDPOINTS__.webPaths.backTitle = "{{ config('epub-reader.ui.back_title', '返回我的書櫃') }}";

                if (APP_DEBUG) {
                    console.debug('[reader.blade.php] Injected backRoute:', window.__EPUB_READER_ENDPOINTS__.webPaths.backRoute);
                    console.debug('[reader.blade.php] Injected backTitle:', window.__EPUB_READER_ENDPOINTS__.webPaths.backTitle);
                }
            } catch (error) {
                console.error("Failed to parse endpoints", error);
            }
        }
    </script>
    <script>
        const readerElement = document.querySelector("epub-reader");
        const readerProp = JSON.parse(readerElement?.getAttribute("epub-reader-prop") || "{}");
        const hasPurchased = !!readerProp.hasPurchased;
        const ttsEnabled = readerProp.ttsEnabled !== false;
        const canSyncTts = hasPurchased && !readerProp.isPreview && ttsEnabled;
        const canSyncBookmarks = hasPurchased && !readerProp.isPreview;
        const isSyncDisabled = !!(readerProp.isPreview || !hasPurchased);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
        const endpoints = window.__EPUB_READER_ENDPOINTS__ || {};
        const webPaths = endpoints.webPaths || {};
        const readingSetUrl = webPaths.readingSet || "/epub-reader/reading";
        const locationUrl = webPaths.location || "/epub-reader/location";
        const highlightsUrl = webPaths.highlights || "/epub-reader/highlights";

        // 同步狀態管理
        let syncStatus = 'idle'; // idle, syncing, error, offline
        let syncQueueCount = 0;
        let lastSyncTime = 0;
        let syncErrorMsg = '';
        let hideStatusTimer = null;
        let lastSyncLogAt = 0;
        let lastSyncLogState = '';
        const SYNC_LOG_INTERVAL_MS = 5000;
        const SYNC_DEBOUNCE_MS = 1000;
        const HIDE_SUCCESS_DELAY_MS = 2000;

        const updateSyncUI = () => {
            const container = document.getElementById('sync-status-container');
            const label = document.getElementById('sync-status-label');
            const badge = document.getElementById('sync-queue-badge');
            const retryBtn = document.getElementById('sync-retry-btn');
            const errorMsg = document.getElementById('sync-error-message');

            if (!container || !label) return;

            let statusText = '';
            let shouldShow = false;

            // 清除之前的自動隱藏計時器
            if (hideStatusTimer) {
                clearTimeout(hideStatusTimer);
                hideStatusTimer = null;
            }

            if (syncStatus === 'error') {
                statusText = '同步狀態：同步失敗';
                shouldShow = true;
            } else if (syncStatus === 'offline') {
                statusText = syncQueueCount > 0 ? `同步狀態：離線（待同步 ${syncQueueCount}）` : '同步狀態：離線';
                shouldShow = true;
            } else if (syncStatus === 'syncing') {
                statusText = '同步狀態：同步中';
                shouldShow = true;
            } else if (syncQueueCount > 0) {
                statusText = `同步狀態：待同步 ${syncQueueCount}`;
                shouldShow = true;
            } else if (syncStatus === 'success') {
                statusText = '同步狀態：已同步';
                shouldShow = true;
                // 2 秒後自動隱藏
                hideStatusTimer = setTimeout(() => {
                    container.style.display = 'none';
                    syncStatus = 'idle';
                }, HIDE_SUCCESS_DELAY_MS);
            } else {
                statusText = '同步狀態：已同步';
                shouldShow = false; // idle 狀態時隱藏
            }

            label.textContent = statusText;
            container.style.display = shouldShow ? 'block' : 'none';

            const logState = `${syncStatus}:${syncQueueCount}:${shouldShow}:${statusText}`;
            const now = Date.now();
            if (APP_DEBUG && (logState !== lastSyncLogState || now - lastSyncLogAt >= SYNC_LOG_INTERVAL_MS)) {
                console.debug('[Sync UI]', {syncStatus, syncQueueCount, shouldShow, statusText});
                lastSyncLogState = logState;
                lastSyncLogAt = now;
            }

            // 顯示/隱藏待同步數量徽章
            if (!navigator.onLine && syncQueueCount > 0) {
                badge.textContent = syncQueueCount;
                badge.style.display = 'inline-flex';
            } else {
                badge.style.display = 'none';
            }

            // 顯示/隱藏重試按鈕
            if ((syncErrorMsg || syncQueueCount > 0) && navigator.onLine) {
                retryBtn.style.display = 'inline-block';
            } else {
                retryBtn.style.display = 'none';
            }

            // 顯示/隱藏錯誤訊息
            if (syncErrorMsg) {
                errorMsg.textContent = syncErrorMsg;
                errorMsg.style.display = 'block';
            } else {
                errorMsg.style.display = 'none';
            }
        };

        const shouldIgnoreSyncError = (error) => {
            if (!error) return false;
            const name = String(error.name || '');
            const isAbort = name === 'AbortError';
            return isAbort;
        };

        const postJson = (url, payload) => {
            if (!url) {
                syncStatus = 'error';
                syncErrorMsg = '同步失敗：URL 未設定';
                updateSyncUI();
                return Promise.resolve(null);
            }

            // 防抖：避免短時間內多次觸發同步狀態更新
            const now = Date.now();
            if (now - lastSyncTime < SYNC_DEBOUNCE_MS && syncStatus === 'syncing') {
                return Promise.resolve();
            }
            lastSyncTime = now;

            syncStatus = 'syncing';
            syncErrorMsg = '';
            updateSyncUI();

            return fetch(url, {
                method: "POST",
                credentials: "same-origin",
                keepalive: true,
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    ...(csrfToken ? { "X-CSRF-TOKEN": csrfToken } : {}),
                },
                body: JSON.stringify(payload),
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                syncStatus = 'success';
                syncErrorMsg = '';
                syncQueueCount = 0;
                updateSyncUI();
                return response;
            })
            .catch(error => {
                if (shouldIgnoreSyncError(error)) {
                    syncStatus = navigator.onLine ? 'idle' : 'offline';
                    updateSyncUI();
                    return null;
                }

                const message = String(error?.message || error || '');
                const isNetworkError = /Failed to fetch/i.test(message);

                if (isNetworkError) {
                    syncStatus = navigator.onLine ? 'idle' : 'offline';
                    if (!navigator.onLine) {
                        syncQueueCount++;
                    }
                    updateSyncUI();
                    return null;
                }

                if (!navigator.onLine) {
                    syncStatus = 'offline';
                    syncQueueCount++;
                    updateSyncUI();
                    return null;
                }

                console.error('[Sync Error]', error);
                syncStatus = 'error';
                syncErrorMsg = '同步失敗，請稍後重試';
                syncQueueCount++;
                updateSyncUI();
                return null;
            });
        };

        if (!isSyncDisabled) {
            // 監聽網路狀態變化
            window.addEventListener('online', () => {
                syncStatus = 'idle';
                syncErrorMsg = '';
                updateSyncUI();
            });

            window.addEventListener('offline', () => {
                syncStatus = 'offline';
                updateSyncUI();
            });

            // 重試按鈕
            document.getElementById('sync-retry-btn')?.addEventListener('click', () => {
                syncErrorMsg = '';
                syncQueueCount = 0;
                syncStatus = 'idle';
                updateSyncUI();
                // 觸發重新同步（可以在此加入重試邏輯）
            });
        }

        const getProductIdFromProps = () => readerProp.productId ?? null;

        if (readerElement && !isSyncDisabled) {
            readerElement.addEventListener("epub-reader-emit", (event) => {
                const detail = event?.detail?.[0] ?? event?.detail ?? {};
                const productId = detail.productId ?? getProductIdFromProps();
                const settingsData = {
                    fontSize: detail.fontSize,
                    lineHeight: detail.lineHeight,
                    themeMode: detail.themeMode,
                    location: detail.location,
                    totalPages: detail.totalPages,
                    currentPage: detail.currentPage,
                    currentPercentage: detail.currentPercentage,
                    readPercentage: detail.readPercentage,
                    rating: 0,
                    readingTimeSeconds: detail.readingTimeSeconds,
                    readingTimeUpdatedAt: detail.readingTimeUpdatedAt,
                    highlights: detail.highlights || [],
                    ...(canSyncBookmarks
                        ? {
                            bookmarks: detail.bookmarks || [],
                        }
                        : {}),
                    ...(canSyncTts
                        ? {
                            ttsRate: detail.ttsRate,
                        }
                        : {}),
                };
                const readingPayload = {
                    ebookable_id: productId,
                    settings: JSON.stringify(settingsData),
                };
                const locationPayload = {
                    ebookable_id: productId,
                    total_pages: detail.totalPages,
                    location: detail.location,
                };
                const highlightPayload = {
                    ebookable_id: productId,
                    highlights: JSON.stringify(settingsData.highlights),
                };

                postJson(readingSetUrl, readingPayload);
                postJson(locationUrl, locationPayload);

                if (detail.editHighlights) {
                    postJson(highlightsUrl, highlightPayload);
                }
            });
        }

        // 初始化同步狀態
        if (!navigator.onLine && !isSyncDisabled) {
            syncStatus = 'offline';
            updateSyncUI();
        }
    </script>
    @if(app()->environment('local') && file_exists(public_path('hot')))
        @vite('resources/js/Libs/web_component.js')
    @else
        @php
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
            $webComponentEntry = $manifest['resources/js/Libs/web_component.js'] ?? null;
            $webComponentPath = $webComponentEntry['file'] ?? null;
        @endphp
        @if($webComponentPath)
            <script type="module" src="{{ asset('build/' . $webComponentPath) }}"></script>
            @if(isset($webComponentEntry['css']))
                @foreach($webComponentEntry['css'] as $cssFile)
                    <link rel="stylesheet" href="{{ asset('build/' . $cssFile) }}">
                @endforeach
            @endif
        @else
            <script src="{{ asset('vendor/epub-reader/epub-reader.umd.js') }}"></script>
        @endif
    @endif
</body>
</html>
