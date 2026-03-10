(function(){const s="https://unlocking.test/api/widget/v1",n=new URLSearchParams(window.location.search),a=n.get("pk"),d=n.get("pid"),l=n.get("origin"),t={primary:n.get("tc_p")||"#3B82F6",background:n.get("tc_b")||"#FFFFFF",text:n.get("tc_t")||"#1F2937"};let c=null;function r(){const e=document.body.scrollHeight;window.parent.postMessage({type:"unlocking-rec-resize",height:e},"*")}function y(){document.body.innerHTML=`
      <div style="padding:16px;background:${t.background};color:${t.text};font-family:system-ui,-apple-system,sans-serif;">
        <div style="animation:pulse 1.5s ease-in-out infinite;background:#e5e7eb;height:24px;border-radius:4px;margin-bottom:12px;"></div>
        <div style="animation:pulse 1.5s ease-in-out 0.2s infinite;background:#e5e7eb;height:100px;border-radius:8px;"></div>
      </div>
      <style>
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { margin: 0; }
      </style>
    `,r()}function p(e){document.body.innerHTML=`
      <div style="padding:16px;background:${t.background};color:#EF4444;font-family:system-ui,-apple-system,sans-serif;text-align:center;">
        <p style="font-size:14px;">${e}</p>
      </div>
    `,r()}async function h(){try{const e=await fetch(s+"/auth/token",{method:"POST",headers:{"Content-Type":"application/json",Origin:l},body:JSON.stringify({public_key:a})}),i=await e.json();if(!e.ok||!i.success)throw new Error(i.message||"Token 交換失敗");return i.token}catch(e){throw new Error("無法連接推薦服務: "+e.message)}}async function u(){try{const e=await fetch(s+"/similar",{method:"POST",headers:{"Content-Type":"application/json",Authorization:"Bearer "+c},body:JSON.stringify({product_id:d,limit:5})}),i=await e.json();if(!e.ok||!i.success)throw new Error(i.message||"無法取得推薦商品");return i.data.products}catch(e){throw new Error("無法載入推薦: "+e.message)}}function m(e){if(e.length===0){document.body.innerHTML=`
        <div style="padding:16px;background:${t.background};color:${t.text};font-family:system-ui,-apple-system,sans-serif;text-align:center;">
          <p style="font-size:14px;color:#9CA3AF;">目前沒有相關推薦商品</p>
        </div>
      `,r();return}const i=e.map(o=>`
      <a href="${o.url}" target="_blank" rel="noopener noreferrer"
         style="display:flex;flex-direction:column;gap:8px;padding:12px;border:1px solid #E5E7EB;border-radius:10px;text-decoration:none;color:inherit;background:#FFFFFF;transition:all 0.2s;min-width:0;"
         onmouseover="this.style.boxShadow='0 4px 6px -1px rgba(0,0,0,0.1)';this.style.borderColor='${t.primary}';"
         onmouseout="this.style.boxShadow='';this.style.borderColor='#E5E7EB';">
        <div style="width:100%;height:200px;background:#F3F4F6;border-radius:8px;overflow:hidden;display:flex;align-items:center;justify-content:center;">
          ${o.image_url?`<img src="${o.image_url}" alt="${o.title}"
                   style="width:100%;height:100%;object-fit:fill;display:block;background:#FFFFFF;"
                   onerror="this.style.display='none';">`:'<svg width="32" height="32" fill="#D1D5DB"><rect width="32" height="32" rx="2"/></svg>'}
        </div>
        <div style="display:flex;flex-direction:column;gap:4px;min-width:0;">
          <h3 style="font-size:15px;font-weight:700;line-height:1.35;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:40px;">${o.title}</h3>
          ${o.price?`<p style="font-size:20px;color:${t.primary};font-weight:700;margin:0;">NT$ ${Math.round(o.price).toLocaleString()}</p>`:""}
        </div>
      </a>
    `).join("");document.body.innerHTML=`
      <div style="padding:16px;background:${t.background};color:${t.text};font-family:system-ui,-apple-system,sans-serif;">
        <h2 style="font-size:30px;font-weight:800;margin:0 0 16px 0;">推薦商品</h2>
        <div style="display:grid;grid-auto-flow:column;grid-auto-columns:minmax(170px, 220px);gap:14px;overflow-x:auto;padding-bottom:6px;">
          ${i}
        </div>
      </div>
      <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { margin: 0; }
        a { color: inherit; }
      </style>
    `,new ResizeObserver(()=>r()).observe(document.body),r()}async function g(){if(!a||!d||!l){p("設定錯誤：缺少必要參數");return}y();try{c=await h();const e=await u();m(e)}catch(e){p(e.message)}}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",g):g()})();
