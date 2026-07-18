const CACHE = 'taimoor-pos-v2';
const ASSETS = [
  '/css/styles.css',
  '/js/api.js',
  '/js/data.js',
  '/js/app.js',
  '/js/pages.js',
  '/js/offline-sync.js',
];

const POS_PATHS = [
  '/login',
  '/dashboard',
  '/pos',
  '/products',
  '/customers',
  '/sales',
  '/inventory',
  '/reports',
  '/settings',
];

function isPosRoute(pathname) {
  return POS_PATHS.some(p => pathname === p || pathname.startsWith(`${p}/`));
}

function isCachedAsset(pathname) {
  return ASSETS.some(path => pathname === path);
}

async function networkFirstAsset(request) {
  const cache = await caches.open(CACHE);
  try {
    const response = await fetch(request);
    if (response.ok) {
      await cache.put(request, response.clone());
    }
    return response;
  } catch {
    return cache.match(request);
  }
}

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE)
      .then(cache => cache.addAll(ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin) return;

  if (isCachedAsset(url.pathname)) {
    event.respondWith(networkFirstAsset(event.request));
    return;
  }

  if (event.request.mode === 'navigate' && isPosRoute(url.pathname)) {
    event.respondWith(
      fetch(event.request)
        .then(response => {
          const copy = response.clone();
          caches.open(CACHE).then(cache => cache.put(event.request, copy));
          return response;
        })
        .catch(() => caches.match(event.request).then(cached => cached || caches.match('/pos')))
    );
  }
});
