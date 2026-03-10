(function () {
  'use strict';

  const API_BASE = __WIDGET_API_BASE__;
  const params = new URLSearchParams(window.location.search);
  const publicKey = params.get('pk');
  const productId = params.get('pid');
  const origin = params.get('origin');
  const theme = {
    primary: params.get('tc_p') || '#3B82F6',
    background: params.get('tc_b') || '#FFFFFF',
    text: params.get('tc_t') || '#1F2937',
  };

  let token = null;

  // 通知 parent iframe 高度
  function notifyHeight() {
    const height = document.body.scrollHeight;
    window.parent.postMessage({ type: 'unlocking-rec-resize', height }, '*');
  }

  // 顯示載入骨架
  function showLoading() {
    document.body.innerHTML = `
      <div style="padding:16px;background:${theme.background};color:${theme.text};font-family:system-ui,-apple-system,sans-serif;">
        <div style="animation:pulse 1.5s ease-in-out infinite;background:#e5e7eb;height:24px;border-radius:4px;margin-bottom:12px;"></div>
        <div style="animation:pulse 1.5s ease-in-out 0.2s infinite;background:#e5e7eb;height:100px;border-radius:8px;"></div>
      </div>
      <style>
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { margin: 0; }
      </style>
    `;
    notifyHeight();
  }

  // 顯示錯誤
  function showError(message) {
    document.body.innerHTML = `
      <div style="padding:16px;background:${theme.background};color:#EF4444;font-family:system-ui,-apple-system,sans-serif;text-align:center;">
        <p style="font-size:14px;">${message}</p>
      </div>
    `;
    notifyHeight();
  }

  // 交換 token
  async function exchangeToken() {
    try {
      const response = await fetch(API_BASE + '/auth/token', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Origin: origin,
        },
        body: JSON.stringify({ public_key: publicKey }),
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || 'Token 交換失敗');
      }

      return data.token;
    } catch (error) {
      throw new Error('無法連接推薦服務: ' + error.message);
    }
  }

  // 取得相似商品
  async function fetchSimilarProducts() {
    try {
      const response = await fetch(API_BASE + '/similar', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: 'Bearer ' + token,
        },
        body: JSON.stringify({ product_id: productId, limit: 5 }),
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || '無法取得推薦商品');
      }

      return data.data.products;
    } catch (error) {
      throw new Error('無法載入推薦: ' + error.message);
    }
  }

  // 渲染商品卡片
  function renderProducts(products) {
    if (products.length === 0) {
      document.body.innerHTML = `
        <div style="padding:16px;background:${theme.background};color:${theme.text};font-family:system-ui,-apple-system,sans-serif;text-align:center;">
          <p style="font-size:14px;color:#9CA3AF;">目前沒有相關推薦商品</p>
        </div>
      `;
      notifyHeight();
      return;
    }

    const cards = products
      .map(
        (product) => `
      <a href="${product.url}" target="_blank" rel="noopener noreferrer"
         style="display:flex;flex-direction:column;gap:8px;padding:12px;border:1px solid #E5E7EB;border-radius:10px;text-decoration:none;color:inherit;background:#FFFFFF;transition:all 0.2s;min-width:0;"
         onmouseover="this.style.boxShadow='0 4px 6px -1px rgba(0,0,0,0.1)';this.style.borderColor='${theme.primary}';"
         onmouseout="this.style.boxShadow='';this.style.borderColor='#E5E7EB';">
        <div style="width:100%;height:200px;background:#F3F4F6;border-radius:8px;overflow:hidden;display:flex;align-items:center;justify-content:center;">
          ${
            product.image_url
              ? `<img src="${product.image_url}" alt="${product.title}"
                   style="width:100%;height:100%;object-fit:fill;display:block;background:#FFFFFF;"
                   onerror="this.style.display='none';">`
              : `<svg width="32" height="32" fill="#D1D5DB"><rect width="32" height="32" rx="2"/></svg>`
          }
        </div>
        <div style="display:flex;flex-direction:column;gap:4px;min-width:0;">
          <h3 style="font-size:15px;font-weight:700;line-height:1.35;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:40px;">${product.title}</h3>
          ${product.price ? `<p style="font-size:20px;color:${theme.primary};font-weight:700;margin:0;">NT$ ${Math.round(product.price).toLocaleString()}</p>` : ''}
        </div>
      </a>
    `,
      )
      .join('');

    document.body.innerHTML = `
      <div style="padding:16px;background:${theme.background};color:${theme.text};font-family:system-ui,-apple-system,sans-serif;">
        <h2 style="font-size:30px;font-weight:800;margin:0 0 16px 0;">推薦商品</h2>
        <div style="display:grid;grid-auto-flow:column;grid-auto-columns:minmax(170px, 220px);gap:14px;overflow-x:auto;padding-bottom:6px;">
          ${cards}
        </div>
      </div>
      <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { margin: 0; }
        a { color: inherit; }
      </style>
    `;

    // 使用 ResizeObserver 監聽高度變化
    const observer = new ResizeObserver(() => notifyHeight());
    observer.observe(document.body);

    notifyHeight();
  }

  // 主流程
  async function main() {
    if (!publicKey || !productId || !origin) {
      showError('設定錯誤：缺少必要參數');
      return;
    }

    showLoading();

    try {
      token = await exchangeToken();
      const products = await fetchSimilarProducts();
      renderProducts(products);
    } catch (error) {
      showError(error.message);
    }
  }

  // 頁面載入完成後執行
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', main);
  } else {
    main();
  }
})();
