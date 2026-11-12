self.addEventListener('install', e => {
  console.log('Service Worker instalado con éxito.');
});

self.addEventListener('activate', e => {
  console.log('Service Worker activo.');
});

self.addEventListener('fetch', e => {
});
