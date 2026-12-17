/* CropAdvisory service worker.
   Static assets only: cache-first with a versioned cache.
   Page navigations (private HTML) are never cached — always network. */
var CACHE = 'cropadvisory-v6';
var ASSETS = [
  'app.css?v=12', 'app.js?v=12', 'assets/vendor/lucide.min.js', 'assets/fonts/fonts.css',
  'assets/fonts/plexsans.woff2', 'assets/fonts/plexmono-400.woff2', 'assets/fonts/plexmono-500.woff2',
  'assets/fonts/zillaslab-500.woff2', 'assets/fonts/zillaslab-600.woff2', 'assets/fonts/zillaslab-700.woff2',
  'assets/favicon.svg', 'assets/cursor.png', 'assets/cursor.svg', 'assets/farmer-field.jpg', 'assets/video/hero-1.jpg'
];

self.addEventListener('install', function (e) {
  e.waitUntil(
    caches.open(CACHE).then(function (c) { return c.addAll(ASSETS); })
      .then(function () { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function (e) {
  e.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (k) { return k !== CACHE; })
        .map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  // Private pages: network only, never stored.
  if (req.mode === 'navigate') return;
  e.respondWith(
    caches.match(req).then(function (hit) {
      if (hit) return hit;
      return fetch(req).then(function (res) {
        if (res.ok && ASSETS.indexOf(url.pathname.replace(/^\//, '') + url.search) !== -1) {
          var copy = res.clone();
          caches.open(CACHE).then(function (c) { c.put(req, copy); });
        }
        return res;
      });
    })
  );
});
