<!DOCTYPE html>
<html lang="zh-Hant">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Widget Demo</title>
    <style>
      :root {
        color-scheme: light;
        --bg: #f5f7fb;
        --panel: #ffffff;
        --border: #dbe2ee;
        --text: #1f2937;
        --muted: #64748b;
        --accent: #0ea5e9;
        --danger: #dc2626;
      }

      * {
        box-sizing: border-box;
      }

      body {
        margin: 0;
        font-family: 'Noto Sans TC', 'Segoe UI', sans-serif;
        background: radial-gradient(circle at 15% 10%, #dbeafe 0%, transparent 35%),
          radial-gradient(circle at 85% 0%, #cffafe 0%, transparent 30%), var(--bg);
        color: var(--text);
      }

      .wrap {
        max-width: 1100px;
        margin: 0 auto;
        padding: 24px 16px 48px;
      }

      .title {
        margin: 0 0 8px;
        font-size: 28px;
        font-weight: 800;
        letter-spacing: 0.02em;
      }

      .subtitle {
        margin: 0 0 24px;
        color: var(--muted);
        font-size: 14px;
      }

      .grid {
        display: grid;
        gap: 16px;
        grid-template-columns: 1fr;
      }

      .panel {
        background: var(--panel);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 16px;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.06);
      }

      .panel-title {
        margin: 0 0 12px;
        font-size: 16px;
        font-weight: 700;
      }

      .form {
        display: grid;
        gap: 12px;
        grid-template-columns: 1fr;
      }

      .field label {
        display: block;
        font-size: 12px;
        color: var(--muted);
        margin-bottom: 6px;
        font-weight: 700;
      }

      .field input,
      .field select {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: 10px;
        font-size: 14px;
        padding: 10px 12px;
        color: var(--text);
        background: #fff;
      }

      .field-hidden {
        display: none;
      }

      .row {
        display: grid;
        gap: 12px;
        grid-template-columns: 1fr;
      }

      .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 4px;
      }

      .btn {
        border: 0;
        border-radius: 999px;
        padding: 10px 16px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
      }

      .btn.primary {
        color: #fff;
        background: linear-gradient(135deg, #0284c7, var(--accent));
      }

      .btn.ghost {
        color: #0f172a;
        background: #e2e8f0;
      }

      .status {
        margin-top: 10px;
        font-size: 13px;
        color: var(--muted);
      }

      .status.error {
        color: var(--danger);
      }

      .widget-zone {
        min-height: 260px;
        border: 1px dashed #94a3b8;
        border-radius: 12px;
        padding: 12px;
        background: #fff;
      }

      .preview-grid {
        display: grid;
        gap: 14px;
        grid-template-columns: 1fr;
      }

      .preview-title {
        margin: 0 0 8px;
        font-size: 13px;
        color: var(--muted);
        font-weight: 700;
        letter-spacing: 0.02em;
      }

      .preview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
      }

      .preview-header .preview-title {
        margin: 0;
      }

      .mini-btn {
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #eff6ff;
        color: #1e3a8a;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 12px;
        cursor: pointer;
      }

      .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.54);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 80;
      }

      .modal-backdrop.is-hidden {
        display: none;
      }

      .modal-card {
        width: min(900px, 100%);
        max-height: 90vh;
        overflow: auto;
        border-radius: 14px;
        background: #fff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35);
        padding: 16px;
      }

      .modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
      }

      .modal-title {
        margin: 0;
        font-size: 16px;
        font-weight: 800;
      }

      .modal-close {
        border: 0;
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        border-radius: 999px;
        padding: 6px 12px;
        cursor: pointer;
      }

      .modal-desc {
        margin: 0 0 10px;
        color: #64748b;
        font-size: 13px;
      }

      .code-block {
        margin-top: 12px;
        background: #0f172a;
        color: #dbeafe;
        border-radius: 8px;
        padding: 10px;
        font-size: 11px;
        overflow: auto;
        max-height: 420px;
        white-space: pre-wrap;
        word-break: break-word;
      }

      code {
        background: #e2e8f0;
        border-radius: 6px;
        padding: 2px 6px;
        font-size: 12px;
      }

      @media (min-width: 960px) {
        .row {
          grid-template-columns: 1fr 1fr;
        }
      }
    </style>
  </head>
  <body>
    <main class="wrap">
      <h1 class="title">Recommendation Demo</h1>
      <p class="subtitle">
        用這頁直接測試
        <code>/widget/v1/loader.js</code>
        的嵌入流程與主題色，並可一鍵切換範例/測試預設。
      </p>

      <div class="grid">
        <section class="panel">
          <h2 class="panel-title">Demo 設定</h2>
          <form id="widget-demo-form" class="form">
            <div class="field">
              <label for="publicKey">Public Key</label>
              <input
                id="publicKey"
                name="publicKey"
                value="{{ config('widget.demo.sample_public_key') }}"
                required
              />
            </div>
            <div class="field">
              <label for="apiMode">API 模式</label>
              <select id="apiMode" name="apiMode">
                <option value="similar">相似商品推薦（by Product ID）</option>
                <option value="search">文字搜尋推薦（by Query）</option>
              </select>
            </div>
            <div class="field" id="productId-field">
              <label for="productId">Product ID (external_id)</label>
              <input
                id="productId"
                name="productId"
                value="{{ config('widget.demo.sample_product_id') }}"
              />
            </div>
            <div class="field field-hidden" id="searchQuery-field">
              <label for="searchQuery">搜尋文字</label>
              <input
                id="searchQuery"
                name="searchQuery"
                placeholder="輸入關鍵字搜尋推薦商品..."
                maxlength="200"
              />
            </div>
            <div class="row">
              <div class="field">
                <label for="primaryColor">Primary Color</label>
                <input id="primaryColor" name="primaryColor" value="#3B82F6" />
              </div>
              <div class="field">
                <label for="backgroundColor">Background Color</label>
                <input id="backgroundColor" name="backgroundColor" value="#FFFFFF" />
              </div>
            </div>
            <div class="field">
              <label for="textColor">Text Color</label>
              <input id="textColor" name="textColor" value="#1F2937" />
            </div>
            <div class="actions">
              <button type="button" id="apply-sample-preset" class="btn ghost">套用範例預設</button>
              <button type="button" id="apply-real-preset" class="btn ghost">套用測試預設</button>
              <button type="submit" class="btn primary">載入 Widget</button>
              <button type="button" id="load-api" class="btn ghost">直接呼叫 API</button>
              <button type="button" id="reset-widget" class="btn ghost">清空 Widget</button>
            </div>
          </form>
          <p id="status" class="status">尚未載入 Widget。</p>
          <p id="api-status" class="status">尚未執行直接 API 模式。</p>
        </section>

        <section class="panel">
          <h2 class="panel-title">預覽區（上下顯示）</h2>
          <div class="preview-grid">
            <div>
              <div class="preview-header">
                <p class="preview-title">A. loader.js + bundle.js（iframe）</p>
                <button type="button" id="show-widget-sample" class="mini-btn">顯示範例程式</button>
              </div>
              <div id="recommendation-widget" class="widget-zone"></div>
            </div>
            <div>
              <p class="preview-title">B. 直接呼叫 API（僅顯示回傳 JSON）</p>
              <pre id="api-debug" class="code-block" aria-live="polite">尚未取得 API 回應。</pre>
            </div>
          </div>
        </section>
      </div>
    </main>

    <div id="widget-sample-modal" class="modal-backdrop is-hidden" aria-hidden="true">
      <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="widget-sample-title">
        <div class="modal-head">
          <h3 id="widget-sample-title" class="modal-title">Widget 嵌入範例</h3>
          <button type="button" id="close-widget-sample" class="modal-close">關閉</button>
        </div>
        <p class="modal-desc">此範例會套用你目前表單中的 Public Key、Product ID 與主題色。</p>
        <pre id="widget-sample-code" class="code-block"></pre>
      </div>
    </div>

    @php
      $widgetDemoPresets = [
        'sample' => [
          'publicKey' => config('widget.demo.sample_public_key'),
          'productId' => config('widget.demo.sample_product_id'),
        ],
        'real' => [
          'publicKey' => config('widget.demo.real_public_key'),
          'productId' => config('widget.demo.real_product_id'),
        ],
      ];
    @endphp

    <script>
      (function () {
        const statusEl = document.getElementById('status');
        const formEl = document.getElementById('widget-demo-form');
        const containerSelector = '#recommendation-widget';
        const containerEl = document.querySelector(containerSelector);
        const apiDebugEl = document.getElementById('api-debug');
        const apiStatusEl = document.getElementById('api-status');
        const sampleModalEl = document.getElementById('widget-sample-modal');
        const sampleCodeEl = document.getElementById('widget-sample-code');
        const loaderUrl = '/widget/v1/loader.js';
        const loaderScriptId = 'unlocking-widget-loader';
        const apiBase = '/api/widget/v1';
        const presets = @json($widgetDemoPresets);

        const apiModeEl = document.getElementById('apiMode');
        const productIdField = document.getElementById('productId-field');
        const searchQueryField = document.getElementById('searchQuery-field');

        function getApiMode() {
          return apiModeEl.value;
        }

        function toggleModeFields() {
          const mode = getApiMode();
          if (mode === 'search') {
            productIdField.classList.add('field-hidden');
            searchQueryField.classList.remove('field-hidden');
          } else {
            productIdField.classList.remove('field-hidden');
            searchQueryField.classList.add('field-hidden');
          }
        }

        apiModeEl.addEventListener('change', toggleModeFields);

        function setStatus(message, isError) {
          statusEl.textContent = message;
          statusEl.className = isError ? 'status error' : 'status';
        }

        function setApiStatus(message, isError) {
          apiStatusEl.textContent = message;
          apiStatusEl.className = isError ? 'status error' : 'status';
        }

        function clearWidget() {
          containerEl.innerHTML = '';
        }

        function clearApiPreview() {
          apiDebugEl.textContent = '尚未取得 API 回應。';
        }

        function buildWidgetEmbedSample(payload) {
          const loaderAbsoluteUrl = window.location.origin + '/widget/v1/loader.js';

          return `<script>
  (function (w, d, s, o, f, js, fjs) {
    w['UnlockingRec'] = o;
    w[o] =
      w[o] ||
      function () {
        (w[o].q = w[o].q || []).push(arguments);
      };
    js = d.createElement(s);
    fjs = d.getElementsByTagName(s)[0];
    js.id = o;
    js.src = f;
    js.async = 1;
    fjs.parentNode.insertBefore(js, fjs);
  })(window, document, 'script', 'unlockingRec', '${loaderAbsoluteUrl}');

  unlockingRec('init', {
    publicKey: '${payload.publicKey}',
    productId: '${payload.productId}',
    container: '#recommendation-widget',
    theme: {
      primaryColor: '${payload.theme.primaryColor}',
      backgroundColor: '${payload.theme.backgroundColor}',
      textColor: '${payload.theme.textColor}',
    },
  });
<\/script>
<div id="recommendation-widget"></div>`;
        }

        function openWidgetSampleModal() {
          const payload = buildPayload();
          sampleCodeEl.textContent = buildWidgetEmbedSample(payload);
          sampleModalEl.classList.remove('is-hidden');
          sampleModalEl.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
        }

        function closeWidgetSampleModal() {
          sampleModalEl.classList.add('is-hidden');
          sampleModalEl.setAttribute('aria-hidden', 'true');
          document.body.style.overflow = '';
        }

        function buildPayload() {
          const data = new FormData(formEl);

          return {
            publicKey: String(data.get('publicKey') || '').trim(),
            productId: String(data.get('productId') || '').trim(),
            searchQuery: String(data.get('searchQuery') || '').trim(),
            apiMode: getApiMode(),
            container: containerSelector,
            theme: {
              primaryColor: String(data.get('primaryColor') || '').trim(),
              backgroundColor: String(data.get('backgroundColor') || '').trim(),
              textColor: String(data.get('textColor') || '').trim(),
            },
          };
        }

        function applyPreset(presetType) {
          const preset = presets[presetType] || {};
          const publicKey = String(preset.publicKey || '').trim();
          const productId = String(preset.productId || '').trim();

          if (!publicKey || !productId) {
            if (presetType === 'real') {
              setStatus(
                '尚未設定測試預設。請先在 .env 設定 WIDGET_DEMO_REAL_PUBLIC_KEY / WIDGET_DEMO_REAL_PRODUCT_ID。',
                true,
              );
            } else {
              setStatus('範例預設不可用。', true);
            }
            return false;
          }

          formEl.querySelector('#publicKey').value = publicKey;
          formEl.querySelector('#productId').value = productId;
          setStatus('已套用' + (presetType === 'real' ? '測試' : '範例') + '預設。');

          return true;
        }

        function resetWidgetLoaderQueue() {
          const queue = [];
          window.unlockingRec = function () {
            window.unlockingRec.q.push(arguments);
          };
          window.unlockingRec.q = queue;
        }

        function loadLoaderScript(forceReload) {
          return new Promise((resolve, reject) => {
            const existingScript = document.getElementById(loaderScriptId);
            if (existingScript && forceReload !== true) {
              resolve();
              return;
            }

            if (existingScript) {
              existingScript.remove();
            }

            const script = document.createElement('script');
            script.id = loaderScriptId;
            script.src = loaderUrl;
            script.async = true;
            script.onload = resolve;
            script.onerror = function () {
              reject(new Error('無法載入 loader.js，請確認 /widget/v1/loader.js 可存取'));
            };
            document.head.appendChild(script);
          });
        }

        async function mountWidget(payload) {
          clearWidget();
          resetWidgetLoaderQueue();
          window.unlockingRec('init', payload);
          await loadLoaderScript(true);
        }

        async function parseJsonResponse(response) {
          const contentType = response.headers.get('content-type') || '';
          if (!contentType.includes('application/json')) {
            const bodyText = await response.text();
            const bodyPreview = bodyText.slice(0, 120).replace(/\s+/g, ' ');
            throw new Error('API 回應非 JSON（' + response.status + '）: ' + bodyPreview);
          }

          return response.json();
        }

        async function exchangeToken(publicKey) {
          const response = await fetch(apiBase + '/auth/token', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({ public_key: publicKey }),
          });

          const data = await parseJsonResponse(response);
          if (!response.ok || data.success !== true) {
            throw new Error(data.message || 'Token 交換失敗');
          }

          return data.token;
        }

        async function fetchSimilarProducts(token, productId) {
          const response = await fetch(apiBase + '/similar', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Authorization: 'Bearer ' + token,
            },
            body: JSON.stringify({ product_id: productId, limit: 5 }),
          });

          const data = await parseJsonResponse(response);
          if (!response.ok || data.success !== true) {
            throw new Error(data.message || '無法取得推薦商品');
          }

          return data;
        }

        async function fetchSearchProducts(token, query) {
          const response = await fetch(apiBase + '/search', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Authorization: 'Bearer ' + token,
            },
            body: JSON.stringify({ query: query, limit: 5 }),
          });

          const data = await parseJsonResponse(response);
          if (!response.ok || data.success !== true) {
            throw new Error(data.message || '無法取得搜尋結果');
          }

          return data;
        }

        async function runDirectApiDemo(payload) {
          const mode = payload.apiMode;
          const modeLabel = mode === 'search' ? '文字搜尋' : '相似商品';
          setApiStatus('Direct API 模式載入中（' + modeLabel + '）...');
          clearApiPreview();

          const token = await exchangeToken(payload.publicKey);

          let data;
          if (mode === 'search') {
            data = await fetchSearchProducts(token, payload.searchQuery);
          } else {
            data = await fetchSimilarProducts(token, payload.productId);
          }

          apiDebugEl.textContent = JSON.stringify(data, null, 2);
          setApiStatus('Direct API 模式完成（' + modeLabel + '）。');
        }

        function validatePayload(payload) {
          if (!payload.publicKey) {
            return '請先填寫 Public Key。';
          }
          if (payload.apiMode === 'search') {
            if (!payload.searchQuery) {
              return '請先填寫搜尋文字。';
            }
          } else {
            if (!payload.productId) {
              return '請先填寫 Product ID。';
            }
          }
          return null;
        }

        formEl.addEventListener('submit', async function (event) {
          event.preventDefault();

          const payload = buildPayload();
          const error = validatePayload(payload);

          if (error) {
            setStatus(error, true);
            return;
          }

          if (payload.apiMode === 'search') {
            setStatus('文字搜尋模式不支援 Widget iframe 載入，請使用「直接呼叫 API」。', true);
            return;
          }

          setStatus('載入中，請稍候...');
          try {
            await mountWidget(payload);
            setStatus('Widget 已初始化。若無資料，請確認 key、網域白名單、product_id。');
          } catch (error) {
            setStatus(error.message, true);
          }
        });

        document.getElementById('load-api').addEventListener('click', async function () {
          const payload = buildPayload();
          const error = validatePayload(payload);

          if (error) {
            setApiStatus(error, true);
            return;
          }

          try {
            await runDirectApiDemo(payload);
          } catch (error) {
            setApiStatus(error.message, true);
          }
        });

        document.getElementById('apply-sample-preset').addEventListener('click', function () {
          applyPreset('sample');
        });

        document.getElementById('apply-real-preset').addEventListener('click', function () {
          applyPreset('real');
        });

        document.getElementById('show-widget-sample').addEventListener('click', function () {
          openWidgetSampleModal();
        });

        document.getElementById('close-widget-sample').addEventListener('click', function () {
          closeWidgetSampleModal();
        });

        sampleModalEl.addEventListener('click', function (event) {
          if (event.target === sampleModalEl) {
            closeWidgetSampleModal();
          }
        });

        document.addEventListener('keydown', function (event) {
          if (event.key === 'Escape' && !sampleModalEl.classList.contains('is-hidden')) {
            closeWidgetSampleModal();
          }
        });

        document.getElementById('reset-widget').addEventListener('click', function () {
          clearWidget();
          clearApiPreview();
          setStatus('已清空預覽區。');
          setApiStatus('已清空 API 預覽區。');
        });
      })();
    </script>
  </body>
</html>
