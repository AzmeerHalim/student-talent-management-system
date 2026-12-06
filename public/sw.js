const CACHE_NAME = 'talentsys-cache-v4';
const OFFLINE_URL = '/offline.html';

const PRECACHE_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/icons/icon.svg',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/apple-touch-icon.png'
];

// Install: pre-cache critical offline shell
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch((err) => {
                console.warn('[TalentSys SW] Pre-cache non-fatal error:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

// Activate: clean up old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch: Strategy
// 1. Navigation requests (HTML): Network first with fallback to cache or offline.html
// 2. Static assets (images, fonts, scripts): Stale-while-revalidate / cache-first
self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Skip non-GET requests or browser extension schemes
    if (request.method !== 'GET' || !request.url.startsWith(self.location.origin)) {
        return;
    }

    const pathname = new URL(request.url).pathname;
    if (pathname.startsWith('/profile/photo/') || pathname.includes('/programme-reports/') || pathname.endsWith('/approved-paperwork')) {
        return;
    }

    // HTML Navigation requests
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                const cached = await cache.match(request);
                return cached || cache.match(OFFLINE_URL);
            })
        );
        return;
    }

    // Static assets (CSS, JS, images, fonts)
    if (
        request.destination === 'style' ||
        request.destination === 'script' ||
        request.destination === 'image' ||
        request.destination === 'font'
    ) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const fetchPromise = fetch(request)
                    .then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200) {
                            const responseClone = networkResponse.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
                        }
                        return networkResponse;
                    })
                    .catch(() => cachedResponse);

                return cachedResponse || fetchPromise;
            })
        );
    }
});
