/* Finjan PWA service worker.
 * Increment CACHE_NAME (finjan-pwa-v2 → v3) after changing precached PWA assets.
 * Production requires HTTPS. localhost is a valid secure context for development.
 *
 * HTML pages are never cached: they may contain CSRF tokens or member data.
 */
const CACHE_NAME = 'finjan-pwa-v3';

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

// ─── Web Push ────────────────────────────────────────────────────────────────
// Payload (JSON): { title, body, url, tag, lang, dir }. Only `title` is required.
const PUSH_DEFAULT_URL = '/member';

// Never let a payload open another origin or a non-http(s) scheme.
function safeSameOriginUrl(value) {
    try {
        const url = new URL(value || PUSH_DEFAULT_URL, self.location.origin);
        return url.origin === self.location.origin ? url.href : new URL(PUSH_DEFAULT_URL, self.location.origin).href;
    } catch (error) {
        return new URL(PUSH_DEFAULT_URL, self.location.origin).href;
    }
}

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (error) {
        data = {};
    }

    const title = typeof data.title === 'string' && data.title ? data.title : 'Finjan';

    event.waitUntil(self.registration.showNotification(title, {
        body: typeof data.body === 'string' ? data.body : '',
        icon: '/icons/icon-192.png',
        // Android draws the badge from its alpha channel only: it must be a white shape on transparency.
        badge: '/icons/badge-96.png',
        image: '/images/brand/push-banner.jpg',
        tag: typeof data.tag === 'string' ? data.tag : undefined,
        lang: data.lang === 'ar' || data.lang === 'en' ? data.lang : undefined,
        dir: data.dir === 'rtl' || data.dir === 'ltr' ? data.dir : 'auto',
        data: { url: safeSameOriginUrl(data.url) },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = safeSameOriginUrl(event.notification.data && event.notification.data.url);

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const existing = windows.find((client) => client.url === target);
        if (existing) {
            return existing.focus();
        }
        return self.clients.openWindow(target);
    })());
});
