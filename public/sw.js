// Service worker sederhana: simpan file tampilan supaya aplikasi cepat dibuka.
// Data absen selalu diambil dari server (tidak disimpan di cache).
var CACHE = 'absensi-v1';
var ASSETS = ['/css/app.css?v=1', '/js/absen.js?v=1', '/icons/icon-192.png', '/manifest.webmanifest'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(CACHE).then(function (c) { return c.addAll(ASSETS); }));
  self.skipWaiting();
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }));
  self.clients.claim();
});

self.addEventListener('fetch', function (e) {
  if (e.request.method !== 'GET') return;
  var url = new URL(e.request.url);
  if (ASSETS.indexOf(url.pathname + url.search) !== -1) {
    e.respondWith(caches.match(e.request).then(function (r) { return r || fetch(e.request); }));
  }
});
