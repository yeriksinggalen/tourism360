const VERSION = '2026-11-public-pages-1';
const STATIC_CACHE = `tourism360-static-${VERSION}`;
const PAGE_CACHE = `tourism360-pages-${VERSION}`;
const STATE_CACHE = `tourism360-state-${VERSION}`;
const CACHE_NAMES = [STATIC_CACHE, PAGE_CACHE, STATE_CACHE];
const STATE_URL = new URL('/__tourism360_offline_state__', self.location.origin).href;
const OFFLINE_ASSETS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/icons/tourism-192.svg',
    '/icons/tourism-512.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(OFFLINE_ASSETS)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(Promise.all([
        caches.keys().then((names) => Promise.all(names
            .filter((name) => name.startsWith('tourism360-') && !CACHE_NAMES.includes(name))
            .map((name) => caches.delete(name)))),
        self.clients.claim(),
    ]));
});

function isPublicPage(url) {
    if (url.origin !== self.location.origin || url.search !== '') {
        return false;
    }

    return url.pathname === '/'
        || url.pathname === '/destinasi'
        || /^\/destinasi\/[a-z0-9-]+$/.test(url.pathname);
}

function localizedCacheKey(url, locale) {
    const key = new URL(url.href);
    key.searchParams.set('__tourism360_locale', locale === 'en' ? 'en' : 'id');

    return key.href;
}

async function readState() {
    const cache = await caches.open(STATE_CACHE);
    const response = await cache.match(STATE_URL);

    if (!response) {
        return { authenticated: true, locale: 'id' };
    }

    try {
        return await response.json();
    } catch {
        return { authenticated: true, locale: 'id' };
    }
}

async function saveState(authenticated, locale) {
    const cache = await caches.open(STATE_CACHE);
    await cache.put(STATE_URL, new Response(JSON.stringify({ authenticated, locale })));
}

async function cachePublicPage(url, response, locale) {
    const pageCache = await caches.open(PAGE_CACHE);
    await pageCache.put(localizedCacheKey(url, locale), response.clone());
    const pageKeys = await pageCache.keys();
    await Promise.all(pageKeys.slice(0, Math.max(0, pageKeys.length - 40)).map((key) => pageCache.delete(key)));
}

async function cacheStaticAsset(url) {
    if (url.origin !== self.location.origin
        || !(url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/tourism/'))) {
        return;
    }

    try {
        const request = new Request(url.href, { credentials: 'same-origin' });
        const response = await fetch(request);
        if (response.ok) {
            await (await caches.open(STATIC_CACHE)).put(request, response.clone());
        }
    } catch {
        // Assets can be cached the next time they are requested online.
    }
}

async function offlineResponse(request, state) {
    if (!state.authenticated && isPublicPage(new URL(request.url))) {
        const pageCache = await caches.open(PAGE_CACHE);
        const cached = await pageCache.match(localizedCacheKey(new URL(request.url), state.locale));
        if (cached) {
            return cached;
        }
    }

    return (await caches.open(STATIC_CACHE)).match('/offline.html');
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate' && request.method === 'GET') {
        event.respondWith((async () => {
            try {
                const response = await fetch(request);
                const authenticatedHeader = response.headers.get('X-Tourism-Authenticated');
                const localeHeader = response.headers.get('X-Tourism-Locale');
                let state = await readState();

                if (authenticatedHeader !== null) {
                    state = {
                        authenticated: authenticatedHeader === 'true',
                        locale: localeHeader === 'en' ? 'en' : 'id',
                    };
                    await saveState(state.authenticated, state.locale);
                    if (state.authenticated) {
                        await caches.delete(PAGE_CACHE);
                    }
                }

                const cacheableResponse = response.ok
                    && response.headers.get('X-Tourism-Authenticated') === 'false'
                    && response.headers.get('Cache-Control')?.includes('no-store') !== true;

                if (cacheableResponse && isPublicPage(url)) {
                    await cachePublicPage(url, response, state.locale);
                }

                return response;
            } catch {
                return offlineResponse(request, await readState());
            }
        })());

        return;
    }

    if (request.method === 'GET' && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/tourism/'))) {
        event.respondWith((async () => {
            const cache = await caches.open(STATIC_CACHE);
            const cached = await cache.match(request);
            if (cached) {
                return cached;
            }

            const response = await fetch(request);
            if (response.ok) {
                await cache.put(request, response.clone());
            }

            return response;
        })());
    }
});

self.addEventListener('message', (event) => {
    const data = event.data;
    if (data?.type !== 'prime-public-page' || typeof data.url !== 'string') {
        return;
    }

    event.waitUntil((async () => {
        const url = new URL(data.url, self.location.origin);
        if (!isPublicPage(url)) {
            return;
        }

        try {
            const response = await fetch(new Request(url.href, { credentials: 'same-origin' }));
            const authenticatedHeader = response.headers.get('X-Tourism-Authenticated');
            const localeHeader = response.headers.get('X-Tourism-Locale');
            if (authenticatedHeader === null) {
                return;
            }

            const state = {
                authenticated: authenticatedHeader === 'true',
                locale: localeHeader === 'en' ? 'en' : 'id',
            };
            await saveState(state.authenticated, state.locale);

            if (state.authenticated) {
                await caches.delete(PAGE_CACHE);
                return;
            }

            if (!response.ok || response.headers.get('Cache-Control')?.includes('no-store') === true) {
                return;
            }

            await cachePublicPage(url, response, state.locale);
            if (Array.isArray(data.assets)) {
                const assets = data.assets.slice(0, 60).map((asset) => new URL(asset, self.location.origin));
                await Promise.all(assets.map(cacheStaticAsset));
            }
        } catch {
            // The offline page remains available if priming cannot reach the site.
        }
    })());
});
