const CACHE_NAME = 'ud-upkp-public-v5';
const PUBLIC_SHELL = ['/offline.html', '/images/logo-kabupaten-sorong.png', '/images/kantor-bkdd-kabupaten-sorong.jpeg', '/manifest.webmanifest', '/icons/app-192.png', '/icons/app-512.png', '/icons/app-maskable-512.png', '/icons/apple-touch-icon.png'];
const PUBLIC_PAGES = { '/': '/pwa/beranda', '/privasi': '/pwa/privasi' };

// Fetch purpose-built guest views, never the current user's page or session.
async function refreshPublicPage(path) {
    const response = await fetch(path, { credentials: 'omit', cache: 'no-store' });
    if (!response.ok || response.redirected || response.headers.get('X-PWA-Public') !== '1') return;
    const html = await response.clone().text();
    const cache = await caches.open(CACHE_NAME);
    const assets = [...html.matchAll(/(?:src|href)=["']([^"']+)["']/g)]
        .map((match) => new URL(match[1], self.location.origin))
        .filter((url) => url.origin === self.location.origin && url.pathname.startsWith('/build/assets/'));
    // Cache the matching build before publishing the page for offline use.
    await Promise.all([...new Set(assets.map((url) => url.href))].map(async (url) => {
        const asset = await fetch(url, { credentials: 'omit' });
        if (!cacheableAsset(asset)) throw new Error('Offline asset unavailable');
        await cache.put(url, asset);
    }));
    await cache.put(path, response);
}

function cacheableAsset(response) {
    return response.ok && !response.redirected
        && !/private|no-store/i.test(response.headers.get('Cache-Control') || '')
        && !/text\/html/i.test(response.headers.get('Content-Type') || '');
}

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(PUBLIC_SHELL))
        .then(() => Promise.all(Object.values(PUBLIC_PAGES).map(refreshPublicPage)))
        .then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys()
        .then((keys) => Promise.all(keys.filter((key) => key.startsWith('ud-upkp-public-') && key !== CACHE_NAME).map((key) => caches.delete(key))))
        .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        const publicPage = !url.search && Object.hasOwn(PUBLIC_PAGES, url.pathname) ? PUBLIC_PAGES[url.pathname] : null;
        if (publicPage) event.waitUntil(refreshPublicPage(publicPage).catch(() => {}));
        event.respondWith(fetch(request).catch(async () => {
            const cache = await caches.open(CACHE_NAME);
            return (publicPage && await cache.match(publicPage)) || await cache.match('/offline.html')
                || new Response('Layanan sedang luring. Periksa koneksi internet Anda.', {
                    status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
        }));
        return;
    }

    const staticAsset = PUBLIC_SHELL.includes(url.pathname)
        || (url.pathname.startsWith('/build/assets/') && /\.(css|js|woff2?|png|svg|jpe?g|webp)$/.test(url.pathname));
    if (!staticAsset || url.search) return;

    event.respondWith(caches.open(CACHE_NAME).then(async (cache) => {
        const cached = await cache.match(request);
        if (cached) return cached;
        const response = await fetch(request);
        if (cacheableAsset(response)) await cache.put(request, response.clone()).catch(() => {});
        return response;
    }));
});
