const CACHE = 'winner-lottery-v1';
const OFFLINE = '/offline.html';
const PRECACHE = [
    OFFLINE,
    '/manifest.webmanifest',
    '/assets/icons/icon-192.png',
    '/assets/icons/icon-512.png',
    '/assets/icons/apple-touch-icon.png',
    '/assets/images/winner-lottery-logo.png',
    '/assets/images/winner-lottery-mark.png',
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE).then(function (cache) {
            return cache.addAll(PRECACHE);
        }).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.filter(function (key) {
                return key !== CACHE;
            }).map(function (key) {
                return caches.delete(key);
            }));
        }).then(function () {
            return self.clients.claim();
        })
    );
});

function isPrivatePath(pathname) {
    return pathname.indexOf('/admin') === 0
        || pathname.indexOf('/account') === 0
        || /\/numbers\/\d+/.test(pathname);
}

self.addEventListener('fetch', function (event) {
    var request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    var url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(function () {
                return caches.match(OFFLINE);
            })
        );
        return;
    }

    if (isPrivatePath(url.pathname)) {
        return;
    }

    if (url.pathname.indexOf('/assets/') === 0 || url.pathname === '/manifest.webmanifest' || url.pathname === '/offline.html') {
        event.respondWith(
            caches.match(request).then(function (cached) {
                var fetched = fetch(request).then(function (response) {
                    if (response && response.ok) {
                        var copy = response.clone();
                        caches.open(CACHE).then(function (cache) {
                            cache.put(request, copy);
                        });
                    }
                    return response;
                }).catch(function () {
                    return cached;
                });

                return cached || fetched;
            })
        );
    }
});
