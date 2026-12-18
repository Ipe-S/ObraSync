/**
 * SGR - Service Worker (app instalable / PWA).
 *
 * Política de seguridad: NUNCA se guarda en caché nada que pase por la API ni
 * HTML con datos. Todas las peticiones van a la red tal cual (los datos de SGR
 * son sensibles y dependen del RBAC del usuario). Lo único cacheado es una
 * página "sin conexión" estática y los íconos, para mostrar algo digno si el
 * servidor no responde al abrir la app.
 *
 * Debe servirse desde la raíz (/sw.js) para que su alcance cubra toda la app.
 */
'use strict';

const CACHE = 'sgr-shell-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [
    OFFLINE_URL,
    '/assets/img/pwa/icon-192.png',
    '/favicon.ico',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    // Solo se intercepta la navegación (abrir/recargar la app) y solo para
    // mostrar la página sin conexión si la red falla. Todo lo demás (API,
    // scripts, estilos, descargas) no se toca: va directo a la red.
    if (req.mode !== 'navigate') {
        return;
    }
    event.respondWith(
        fetch(req).catch(() => caches.match(OFFLINE_URL))
    );
});
