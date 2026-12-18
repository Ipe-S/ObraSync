/**
 * SGR - App instalable (PWA).
 *
 * - Registra el service worker (/sw.js), que NO cachea datos (ver sw.js).
 * - Muestra el botón "Instalar app" en el menú lateral cuando el navegador
 *   (Edge/Chrome) indica que SGR se puede instalar, y lo oculta una vez
 *   instalada o cuando ya se está usando como app.
 *
 * Requisito del navegador: HTTPS (o http://localhost). Sobre http:// a una IP
 * de red el service worker no se registra y el botón no aparece — es esperado.
 */
(function () {
    'use strict';

    if (!('serviceWorker' in navigator) || !window.isSecureContext) {
        return;
    }

    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function (err) {
            console.warn('SGR: no se pudo registrar el service worker', err);
        });
    });

    var deferredPrompt = null;

    function boton() {
        return document.getElementById('btn-instalar-app');
    }

    function esApp() {
        return window.matchMedia('(display-mode: standalone)').matches ||
               window.matchMedia('(display-mode: window-controls-overlay)').matches;
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        var b = boton();
        if (b && !esApp()) {
            b.hidden = false;
        }
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        var b = boton();
        if (b) {
            b.hidden = true;
        }
    });

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('#btn-instalar-app');
        if (!b || !deferredPrompt) {
            return;
        }
        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
            deferredPrompt = null;
            b.hidden = true;
        });
    });
})();
