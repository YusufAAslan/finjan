/* Finjan PWA service worker.
 * Increment CACHE_NAME (finjan-pwa-v1 → v2) after changing static PWA assets.
 * Production requires HTTPS. localhost is a valid secure context for development.
 */
const CACHE_NAME = 'finjan-pwa-v1';

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-512-maskable.png',
];

const PRIVATE_PREFIXES = [
    '/admin',
    '/member',
    '/login',
    '/register',
    '/logout',
    '/checkout',
    '/payment',
    '/payments',
    '/api',
];

function isPrivatePath(pathname) {
    return PRIVATE_PREFIXES.some((prefix) => (
        pathname === prefix || pathname.startsWith(prefix + '/')
    ));
}

function isCacheableStaticAsset(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    if (isPrivatePath(url.pathname) || url.pathname.startsWith('/storage/')) {
        return false;
    }

    return url.pathname.startsWith('/icons/')
        || url.pathname.startsWith('/build/')
        || /\.(?:css|js|woff2?|ttf|otf|png|svg|ico|webp)$/.test(url.pathname);
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter((key) => key !== CACHE_NAME)
                .map((key) => caches.delete(key))
        );
        await self.clients.claim();
    })());
});

async function networkFirstNavigation(request) {
    try {
        return await fetch(request);
    } catch (error) {
        const offline = await caches.match('/offline.html');
        return offline || Response.error();
    }
}

async function cacheFirstStatic(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok && response.type === 'basic') {
        const cache = await caches.open(CACHE_NAME);
        cache.put(request, response.clone());
    }

    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(networkFirstNavigation(request));
        return;
    }

    if (isCacheableStaticAsset(url)) {
        event.respondWith(cacheFirstStatic(request));
    }
});
