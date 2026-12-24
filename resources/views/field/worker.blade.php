/* Keeps the field app opening with no connection. What the supervisor writes is kept by the page, not here. */
const CACHE = 'field-{{ $version }}';
const SHELL = '/field/app';
const ASSETS = @json($assets, JSON_UNESCAPED_SLASHES);

// A redirect here is the sign-in page. Kept as the app, it would lock the
// supervisor out of their own reports.
const usable = (response) => response.ok && !response.redirected;

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE);
        await cache.addAll(ASSETS);
        const shell = await fetch(SHELL, { cache: 'reload' });
        if (usable(shell)) await cache.put(SHELL, shell);
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        for (const name of await caches.keys()) {
            if (name.startsWith('field-') && name !== CACHE) await caches.delete(name);
        }
        await self.clients.claim();
    })());
});

async function page(request) {
    const cache = await caches.open(CACHE);
    const fresh = fetch(request).then(async (response) => {
        if (usable(response)) await cache.put(SHELL, response.clone());
        return response;
    });
    const kept = await cache.match(SHELL);
    if (!kept) return fresh;
    // One bar of signal is worse than none: it hangs. Four seconds, then the copy.
    const slow = new Promise((resolve) => setTimeout(() => resolve(kept), 4000));
    return Promise.race([fresh.catch(() => kept), slow]);
}

async function asset(request) {
    const kept = await caches.match(request);
    if (kept) return kept;
    const response = await fetch(request);
    if (response.ok) await (await caches.open(CACHE)).put(request, response.clone());
    return response;
}

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);
    if (event.request.method !== 'GET' || url.origin !== self.location.origin) return;
    if (event.request.mode === 'navigate' && url.pathname === SHELL) event.respondWith(page(event.request));
    else if (/^\/(build|fonts|icons)\//.test(url.pathname)) event.respondWith(asset(event.request));
});
