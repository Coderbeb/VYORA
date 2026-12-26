/* Vyora PWA Service Worker — v1.0.3 */
const CACHE_NAME = 'vyora-pwa-v5';
const PRECACHE_URLS = [
  '/offline.html',
  '/manifest.webmanifest',
  '/js/vyora-offline.js',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/badge-96.png',
  '/icons/apple-touch-icon.png',
  '/audio/vyora-order-chime.wav',
  '/audio/vyora-service-bell.wav',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key.startsWith('vyora-pwa-') && key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (!event.data) return;
  if (event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Never cache live API, auth, Pusher, uploads, or customer QR ordering endpoints
  if (
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/auth/') ||
    url.pathname.startsWith('/order/') ||
    url.pathname.startsWith('/room/') ||
    url.pathname.startsWith('/takeaway/')
  ) {
    return;
  }

  // HTML page navigations: network-first, offline.html fallback only when offline
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match('/offline.html'))
    );
    return;
  }

  // Static assets: stale-while-revalidate for fast loads + fresh updates
  if (
    url.pathname.startsWith('/build/assets/') ||
    url.pathname.startsWith('/icons/') ||
    url.pathname.startsWith('/audio/') ||
    url.pathname.startsWith('/images/') ||
    url.pathname === '/offline.html' ||
    url.pathname === '/manifest.webmanifest'
  ) {
    event.respondWith(
      caches.open(CACHE_NAME).then(async (cache) => {
        const cached = await cache.match(req);
        const networkPromise = fetch(req)
          .then((res) => {
            if (res && res.ok && res.type === 'basic') {
              cache.put(req, res.clone());
            }
            return res;
          })
          .catch(() => cached);
        return cached || networkPromise;
      })
    );
  }
});

self.addEventListener('push', (event) => {
  let payload = {};
  try {
    payload = event.data ? event.data.json() : {};
  } catch (e) {
    const text = event.data ? event.data.text() : '';
    payload = { title: 'Vyora Alert', body: text || 'New activity received.' };
  }

  const title = payload.title || 'Vyora Alert';
  const data = payload.data || {};
  const isTest = data.event === 'test';

  const options = {
    body: payload.body || 'Tap to open your Vyora workspace.',
    icon: payload.icon || '/icons/icon-192.png',
    badge: payload.badge || '/icons/badge-96.png',
    tag: payload.tag || ('vyora-' + Date.now()),
    renotify: payload.renotify !== false,
    requireInteraction: payload.requireInteraction !== undefined ? Boolean(payload.requireInteraction) : !isTest,
    silent: false,
    vibrate: Array.isArray(payload.vibrate) ? payload.vibrate : [220, 100, 220],
    actions: Array.isArray(payload.actions) ? payload.actions : [{ action: 'open', title: 'Open Vyora' }],
    data: {
      url: data.url || '/dashboard/orders',
      event: data.event || 'order:new',
      variant: data.variant || 'order',
      id: data.id || null,
      title,
      body: payload.body || '',
    },
  };

  event.waitUntil((async () => {
    const clientList = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    let hasFocusedClient = false;

    for (const client of clientList) {
      if (client.url.startsWith(self.location.origin)) {
        if (client.focused && client.visibilityState === 'visible') {
          hasFocusedClient = true;
        }
        client.postMessage({
          type: 'VYORA_PUSH_RECEIVED',
          payload: options.data,
        });
      }
    }

    // Always display OS notification when app is closed, unfocused, or for explicit test alerts
    if (!hasFocusedClient || isTest) {
      await self.registration.showNotification(title, options);
    }
  })());
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = (event.notification.data && event.notification.data.url) || '/dashboard/orders';

  event.waitUntil((async () => {
    const absoluteTarget = new URL(targetUrl, self.location.origin).href;
    const clientList = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

    for (const client of clientList) {
      if (client.url.startsWith(self.location.origin) && 'focus' in client) {
        await client.focus();
        if (client.url !== absoluteTarget && 'navigate' in client) {
          try {
            await client.navigate(absoluteTarget);
          } catch (e) {}
        }
        return;
      }
    }

    if (self.clients.openWindow) {
      await self.clients.openWindow(absoluteTarget);
    }
  })());
});

self.addEventListener('pushsubscriptionchange', (event) => {
  event.waitUntil((async () => {
    try {
      const clientList = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
      for (const client of clientList) {
        client.postMessage({ type: 'VYORA_PUSH_RESUBSCRIBE' });
      }
    } catch (e) {}
  })());
});
