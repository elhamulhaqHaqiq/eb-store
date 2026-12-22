/* EB Sales Center service worker — app-shell caching for the installable (PWA) experience. */
const VERSION = 'eb-v1';
const STATIC = VERSION + '-static';
const PAGES = VERSION + '-pages';
const SCOPE = self.registration.scope; // directory that contains sw.js
const PRECACHE = ['assets/css/app.css', 'assets/js/app.js', 'assets/img/logo.svg', 'assets/img/placeholder.svg', 'offline'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(STATIC).then((c) => Promise.allSettled(PRECACHE.map((p) => c.add(new Request(SCOPE + p, { credentials: 'same-origin' }))))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;                       // fonts etc. → network
  const rel = url.pathname.slice(new URL(SCOPE).pathname.length);
  if (rel.startsWith('api/') || rel.startsWith('cart') || rel.startsWith('checkout') || rel.startsWith('account') ||
      rel.startsWith('login') || rel.startsWith('logout') || rel.startsWith('register') || rel.startsWith('lang/') ||
      rel.startsWith('currency/') || rel.startsWith('search/') || rel.startsWith('install')) return;   // never cache personal/dynamic routes
  if (/^assets\/|^uploads\//.test(rel)) {                           // static: stale-while-revalidate
    e.respondWith(caches.open(STATIC).then(async (cache) => {
      const hit = await cache.match(req);
      const net = fetch(req).then((res) => { if (res.ok) cache.put(req, res.clone()); return res; }).catch(() => hit);
      return hit || net;
    }));
    return;
  }
  if (req.mode === 'navigate') {                                    // pages: network first, cached copy, then offline page
    e.respondWith(fetch(req).then((res) => {
      if (res.ok && res.headers.get('content-type')?.includes('text/html') && !/admin|manage|panel/i.test(url.pathname)) {
        const copy = res.clone(); caches.open(PAGES).then((c) => c.put(req, copy));
      }
      return res;
    }).catch(async () => (await caches.match(req)) || (await caches.match(SCOPE + 'offline')) || Response.error()));
  }
});
