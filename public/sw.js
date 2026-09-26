/* Finjan PWA service worker.
 * Increment CACHE_NAME (finjan-pwa-v2 → v3) after changing precached PWA assets.
 * Production requires HTTPS. localhost is a valid secure context for development.
 *
 * HTML pages are never cached: they may contain CSRF tokens or member data.
 */
const CACHE_NAME = 'finjan-pwa-v2';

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
    '/api',
];

function isPrivatePath(pathname) {
    return PRIVATE_PREFIXES.some((prefix) => (
        pathname === prefix || pathname.startsWith(prefix + '/')
    ));
}

function isSameOriginStatic(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    if (isPrivatePath(url.pathname) || url.pathname.startsWith('/storage/')) {
        return false;
    }

    return /\.(?:css|js|woff2?|ttf|otf|png|jpe?g|svg|ico|webp|avif)$/.test(url.pathname);
}

// Vite build files are content-hashed and icons are versioned via CACHE_NAME.
function isImmutableAsset(url) {
    return url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/');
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

async function putInCache(request, response) {
    if (response.ok && response.type === 'basic') {
        const cache = await caches.open(CACHE_NAME);
        await cache.put(request, response.clone());
    }

    return response;
}

async function networkFirstNavigation(request) {
    try {
        return await fetch(request);
    } catch (error) {
        const offline = await caches.match('/offline.html');
        return offline || Response.error();
    }
}

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }

    return putInCache(request, await fetch(request));
}

async function staleWhileRevalidate(event) {
    const { request } = event;
    const cached = await caches.match(request);

    const refresh = fetch(request)
        .then((response) => putInCache(request, response))
        .catch(() => cached || Response.error());

    if (cached) {
        event.waitUntil(refresh.catch(() => {}));
        return cached;
    }

    return refresh;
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

    if (!isSameOriginStatic(url)) {
        return;
    }

    event.respondWith(isImmutableAsset(url) ? cacheFirst(request) : staleWhileRevalidate(event));
});
