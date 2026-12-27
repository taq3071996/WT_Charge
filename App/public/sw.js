/* Lưu khung giao diện để App mở được khi mất mạng. Dữ liệu (API) luôn lấy từ mạng, không lưu lại. */
const CACHE = 'wtc-app-v2';
const SHELL = [
  '/', '/app.css', '/manifest.webmanifest', '/icons/icon.svg', '/icons/icon-180.png', '/icons/icon-192.png',
  '/js/main.js', '/js/lib.js', '/js/auth.js', '/js/home.js', '/js/scan.js', '/js/charging.js', '/js/stations.js',
  '/js/shop.js', '/js/trips.js', '/js/account.js', '/js/install.js',
  '/vendor/jsQR.js', '/vendor/leaflet/leaflet.js', '/vendor/leaflet/leaflet.css',
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys()
    .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== location.origin || !SHELL.includes(url.pathname)) return;
  // Mạng trước để luôn có bản mới; mất mạng thì dùng bản đã lưu.
  e.respondWith((async () => {
    const cache = await caches.open(CACHE);
    try {
      const res = await fetch(e.request);
      if (res.ok) await cache.put(url.pathname, res.clone());
      return res;
    } catch (err) {
      const saved = await cache.match(url.pathname);
      if (saved) return saved;
      throw err;
    }
  })());
});
