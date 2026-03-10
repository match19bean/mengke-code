(function (window, document) {
  'use strict';
  const API_BASE = __WIDGET_API_BASE__;
  const queue = window.unlockingRec?.q || [];
  window.unlockingRec = function () {
    window.unlockingRec.q.push(arguments);
  };
  window.unlockingRec.q = queue;

  function processQueue() {
    while (window.unlockingRec.q.length) {
      const args = window.unlockingRec.q.shift();
      if (args[0] === 'init') init(args[1]);
    }
  }

  function init(config) {
    const { publicKey, productId, container, theme } = config;
    const el = typeof container === 'string' ? document.querySelector(container) : container;
    if (!el) return;

    const iframe = document.createElement('iframe');
    iframe.style.cssText = 'width:100%;border:none;overflow:hidden;min-height:200px;';
    iframe.setAttribute('scrolling', 'no');
    iframe.setAttribute('title', 'Product Recommendations');
    el.appendChild(iframe);

    window.addEventListener('message', function (e) {
      if (e.source !== iframe.contentWindow) return;
      if (e.data?.type === 'unlocking-rec-resize') iframe.style.height = e.data.height + 'px';
    });

    const params = new URLSearchParams({
      pk: publicKey,
      pid: productId,
      origin: window.location.origin,
    });
    if (theme?.primaryColor) params.set('tc_p', theme.primaryColor);
    if (theme?.backgroundColor) params.set('tc_b', theme.backgroundColor);
    if (theme?.textColor) params.set('tc_t', theme.textColor);

    iframe.src = API_BASE + '/embed?' + params.toString();
  }

  document.readyState === 'loading'
    ? document.addEventListener('DOMContentLoaded', processQueue)
    : processQueue();
})(window, document);
