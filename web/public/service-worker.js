/* FoodieFind PWA: cache only versioned public assets and the static offline shell. */
'use strict';

const CACHE_PREFIX = 'foodiefind-static-';
const CACHE_NAME = CACHE_PREFIX + 'v3';
const OFFLINE_URL = '/offline.html';
const CORE_ASSETS = [
  OFFLINE_URL,
  '/manifest.webmanifest',
  '/css/app.css',
  '/js/app.js',
  '/js/theme.js',
  '/js/pwa.js',
  '/vendor/bootstrap/bootstrap.min.css',
  '/vendor/bootstrap/bootstrap.bundle.min.js',
  '/vendor/bootstrap-icons/bootstrap-icons.min.css',
  '/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2',
  '/images/logo.svg',
  '/images/icon-192.png',
  '/images/icon-512.png',
];
const STATIC_ASSET = /\.(?:css|js|mjs|woff2?|ttf|otf|eot|png|jpe?g|webp|avif|svg|ico|webmanifest)$/i;

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_NAME);
    await Promise.all(CORE_ASSETS.map(async (asset) => {
      try {
        const response = await fetch(asset, { cache: 'reload' });
        if (response.ok && response.type === 'basic') {
          await cache.put(asset, response);
        }
      } catch (_) {
        // One optional asset must not prevent the offline shell from installing.
      }
    }));
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys
      .filter((key) => key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME)
      .map((key) => caches.delete(key)));
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);

  if (request.method !== 'GET' || url.origin !== self.location.origin) {
    return;
  }

  if (request.mode === 'navigate') {
    // Never persist rendered pages: they can contain authenticated or personalized data.
    event.respondWith(fetch(request).catch(async () => {
      const cache = await caches.open(CACHE_NAME);
      return (await cache.match(OFFLINE_URL)) || Response.error();
    }));
    return;
  }

  if (!STATIC_ASSET.test(url.pathname)) {
    // Laravel pages, fragments, and API requests stay network-only.
    return;
  }

  event.respondWith((async () => {
    const cache = await caches.open(CACHE_NAME);
    const cached = await cache.match(request);
    if (cached) {
      return cached;
    }

    try {
      const response = await fetch(request);
      if (response.ok && response.type === 'basic') {
        await cache.put(request, response.clone());
      }
      return response;
    } catch (error) {
      const cachedAsset = await cache.match(request, { ignoreSearch: true });
      if (cachedAsset) {
        return cachedAsset;
      }
      throw error;
    }
  })());
});
