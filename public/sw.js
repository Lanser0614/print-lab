const CACHE_NAME = 'printlab-pwa-v2';
const STATIC_ASSETS = [
  '/manifest.webmanifest',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/apple-touch-icon.png',
  '/mockups/tshirts/white-front.png',
  '/mockups/tshirts/black-front.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS))
      .catch(() => undefined)
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(
      keys.filter((key) => key.startsWith('printlab-pwa-') && key !== CACHE_NAME).map((key) => caches.delete(key))
    ))
  );
  self.clients.claim();
});

function isUnsafeRequest(request) {
  const url = new URL(request.url);

  return !['http:', 'https:'].includes(url.protocol)
    || url.origin !== self.location.origin
    || request.method !== 'GET'
    || url.pathname.startsWith('/api/')
    || request.mode === 'navigate'
    || url.pathname.includes('/mini-app')
    || url.pathname.includes('/account')
    || url.pathname.includes('/login')
    || url.pathname.includes('/auth/')
    || url.pathname.includes('/order-requests')
    || url.pathname.includes('/constructor/')
    || url.pathname.includes('/ai-studio/');
}

async function networkFirst(request) {
  const cache = await caches.open(CACHE_NAME);

  try {
    const response = await fetch(request);

    if (response.ok && request.method === 'GET') {
      await cache.put(request, response.clone()).catch(() => undefined);
    }

    return response;
  } catch (error) {
    const cached = await cache.match(request);

    if (cached) {
      return cached;
    }

    return new Response('', {
      status: 504,
      statusText: 'Gateway Timeout',
    });
  }
}

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (isUnsafeRequest(request)) {
    return;
  }

  // Never cache HTML or authenticated responses. Only known public static files.
  const path = new URL(request.url).pathname;
  if (!STATIC_ASSETS.includes(path) && !path.startsWith('/build/assets/')) return;

  event.respondWith(
    caches.match(request).then((cached) => cached || networkFirst(request))
  );
});
