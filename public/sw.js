// Lightweight PWA Service Worker for Lifeup Fitness
// Enables native "Add to Home Screen / Install App" without stale-caching authenticated HTML.
self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    // Always use network so realtime data, CSRF, and auth sessions stay fresh
    if (event.request.method !== 'GET') return;
    event.respondWith(fetch(event.request));
});
