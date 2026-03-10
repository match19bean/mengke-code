const RUNTIME_CACHE = 'ebook-runtime-v3';
const EPUB_CACHE = 'ebook-epub-v2';

self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys
            .filter((key) => ![RUNTIME_CACHE, EPUB_CACHE].includes(key))
            .map((key) => caches.delete(key)),
        ),
      )
      .then(() => self.clients.claim()),
  );
});

const cacheFirst = async (request, cacheName = RUNTIME_CACHE) => {
  const cache = await caches.open(cacheName);
  const cached = await cache.match(request);
  if (cached) return cached;

  const response = await fetch(request);
  if (response && response.status === 200) {
    cache.put(request, response.clone());
  }
  return response;
};

const cacheFirstRuntime = async (request) => cacheFirst(request, RUNTIME_CACHE);

const cacheFirstEpub = async (request) => cacheFirst(request, EPUB_CACHE);

const staleWhileRevalidate = async (request, cacheName = RUNTIME_CACHE) => {
  const cache = await caches.open(cacheName);
  const cachedResponse = await cache.match(request);

  const fetchPromise = fetch(request).then((response) => {
    if (response && response.status === 200) {
      cache.put(request, response.clone());
    }
    return response;
  }).catch(() => cachedResponse);

  return cachedResponse || fetchPromise;
};

const staleWhileRevalidateEpub = async (request) => staleWhileRevalidate(request, EPUB_CACHE);

const networkFirst = async (request, cacheName = RUNTIME_CACHE) => {
  const cache = await caches.open(cacheName);
  try {
    const response = await fetch(request);
    if (response && response.status === 200) {
      cache.put(request, response.clone());
    }
    return response;
  } catch (error) {
    const cached = await cache.match(request);
    if (cached) return cached;
    throw error;
  }
};

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin) return;

  if (event.request.mode === 'navigate') {
    event.respondWith(networkFirst(event.request));
    return;
  }

  const destination = event.request.destination;
  const isBuildAsset = url.pathname.startsWith('/build/');
  const isEpubAsset =
    url.pathname.includes('/epub-reader/') ||
    url.pathname.includes('/api/v1/epub-reader/');
  const isEpubManifest = url.pathname.includes('/manifest/');
  const isEpubChunk = url.pathname.includes('/chunk/');
  const isEpubKey = url.pathname.includes('/onekey') || url.pathname.includes('/epub-key/');

  if (isEpubAsset && (isEpubManifest || isEpubChunk)) {
    event.respondWith(staleWhileRevalidateEpub(event.request));
    return;
  }

  if (isEpubAsset && isEpubKey) {
    event.respondWith(networkFirst(event.request, EPUB_CACHE));
    return;
  }

  if (['script', 'style', 'font', 'image'].includes(destination)) {
    if (isBuildAsset && destination === 'script') {
      event.respondWith(staleWhileRevalidate(event.request));
    } else {
      event.respondWith(cacheFirstRuntime(event.request));
    }
    return;
  }

  event.respondWith(networkFirst(event.request));
});
