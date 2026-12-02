/* Album service worker.
 * Private app: pages, JSON and photos are NEVER cached here. Only the app's own build files, fonts and an offline page. */
const VERSION = 'album-pwa-v2';
const STATIC = `${VERSION}-static`;
const FONTS = `${VERSION}-fonts`;
const OFFLINE = '/offline.html';

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(STATIC).then((c) => c.addAll([OFFLINE, '/icons/icon-192.png'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

async function cacheFirst(req, name) {
    const cache = await caches.open(name);
    const hit = await cache.match(req);
    if (hit) return hit;
    const res = await fetch(req);
    if (res.ok) cache.put(req, res.clone());
    return res;
}
async function staleWhileRevalidate(req, name) {
    const cache = await caches.open(name);
    const hit = await cache.match(req);
    const fresh = fetch(req).then((res) => { if (res.ok || res.type === 'opaque') cache.put(req, res.clone()); return res; }).catch(() => hit);
    return hit || fresh;
}

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin === self.location.origin) {
        if (url.pathname.startsWith('/build/assets/')) return e.respondWith(cacheFirst(req, STATIC));   // hashed files: never change
        if (req.mode === 'navigate') return e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));  // offline: friendly page
        return;                                                                                          // everything else: straight to the network
    }
    if (url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com') e.respondWith(staleWhileRevalidate(req, FONTS));
});
