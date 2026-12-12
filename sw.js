const CACHE_NAME = 'villas-turin-v3';

const STATIC_ASSETS = [
  './css/index.css',
  './images/icono_logo.png',
  './images/logo.ico'
];

self.addEventListener('install', event => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      return cache.addAll(STATIC_ASSETS).catch(() => {});
    })
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => {
      return Promise.all(
        keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
      );
    }).then(() => {
      if (self.registration && self.registration.active) {
        return self.clients.claim();
      }
    }).catch(() => {})
  );
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET' || !req.url.startsWith('http')) return;

  const url = new URL(req.url);

  if (url.pathname.endsWith('.php') || url.pathname.includes('api_chat')) {
    event.respondWith(
      fetch(req).catch(() => {
        if (req.mode === 'navigate') {
          return new Response(
            `<!DOCTYPE html>
              <html lang="es">
              <head>
                  <meta charset="UTF-8">
                  <meta name="viewport" content="width=device-width, initial-scale=1.0">
                  <title>Sin conexión - Villas Turín</title>
                  <link rel="stylesheet" href="css/index.css">
              </head>
              <body>
                  <div class="card">
                  <h2>Sin conexión a Internet</h2>
                  <p>No pudimos conectar con el servidor de <strong>Villas Turín</strong>. Verifica tus datos móviles o Wi-Fi.</p>
                  </div>
              </body>
              </html>`,
            { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
          );
        }
      })
    );
    return;
  }

  event.respondWith(
    fetch(req)
      .then(networkRes => {
        if (networkRes && networkRes.status === 200) {
          const copy = networkRes.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(req, copy));
        }
        return networkRes;
      })
      .catch(() => caches.match(req))
  );
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientList => {
      for (const client of clientList) {
        if ('focus' in client) return client.focus();
      }
      if (clients.openWindow) return clients.openWindow('./');
    })
  );
});
