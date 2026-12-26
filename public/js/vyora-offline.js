/* Vyora Smart Offline Store & Sync Queue (IndexedDB) — Zero External Dependencies */
(function () {
  const DB_NAME = 'vyora_offline_v1';
  const DB_VERSION = 1;
  const LAST_SYNC_KEY = 'vyora_last_synced_at';

  function openDb() {
    return new Promise((resolve, reject) => {
      if (!('indexedDB' in window)) return reject(new Error('IndexedDB unavailable'));
      const req = indexedDB.open(DB_NAME, DB_VERSION);
      req.onupgradeneeded = (e) => {
        const db = e.target.result;
        if (!db.objectStoreNames.contains('snapshots')) {
          db.createObjectStore('snapshots', { keyPath: 'key' });
        }
        if (!db.objectStoreNames.contains('action_queue')) {
          db.createObjectStore('action_queue', { keyPath: 'id' });
        }
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
  }

  async function saveSnapshot(key, data) {
    try {
      const db = await openDb();
      const tx = db.transaction('snapshots', 'readwrite');
      tx.objectStore('snapshots').put({ key, data, savedAt: Date.now() });
      localStorage.setItem(LAST_SYNC_KEY, new Date().toISOString());
    } catch (_) {}
  }

  async function getSnapshot(key) {
    try {
      const db = await openDb();
      return await new Promise((resolve) => {
        const tx = db.transaction('snapshots', 'readonly');
        const req = tx.objectStore('snapshots').get(key);
        req.onsuccess = () => resolve(req.result || null);
        req.onerror = () => resolve(null);
      });
    } catch (_) {
      return null;
    }
  }

  function makeId() {
    return (crypto.randomUUID ? crypto.randomUUID() : ('act-' + Date.now() + '-' + Math.random().toString(16).slice(2)));
  }

  async function queueAction(url, method, body, meta) {
    const item = {
      id: makeId(),
      url,
      method: method || 'POST',
      body: body || {},
      meta: meta || {},
      createdAt: Date.now(),
    };
    const db = await openDb();
    await new Promise((resolve, reject) => {
      const tx = db.transaction('action_queue', 'readwrite');
      tx.objectStore('action_queue').put(item);
      tx.oncomplete = resolve;
      tx.onerror = () => reject(tx.error);
    });
    return item;
  }

  async function flushQueue() {
    if (!navigator.onLine) return { synced: 0, remaining: null };
    try {
      const db = await openDb();
      const items = await new Promise((resolve) => {
        const tx = db.transaction('action_queue', 'readonly');
        const req = tx.objectStore('action_queue').getAll();
        req.onsuccess = () => resolve((req.result || []).sort((a, b) => a.createdAt - b.createdAt));
        req.onerror = () => resolve([]);
      });

      let synced = 0;
      for (const item of items) {
        try {
          const headers = Object.assign(
            { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Idempotency-Key': item.id },
            window.getAuthHeader ? window.getAuthHeader() : {}
          );
          const res = await fetch(item.url, { method: item.method, headers, body: JSON.stringify(item.body) });
          if (res.ok || (res.status >= 400 && res.status < 500)) {
            const delTx = db.transaction('action_queue', 'readwrite');
            delTx.objectStore('action_queue').delete(item.id);
            if (res.ok) synced++;
          }
        } catch (_) {
          break; // Stop FIFO flush until connection returns
        }
      }

      if (synced > 0) {
        localStorage.setItem(LAST_SYNC_KEY, new Date().toISOString());
        if (window.showToast) window.showToast(`Synced ${synced} queued offline action(s).`);
      }
      return { synced, remaining: Math.max(0, items.length - synced) };
    } catch (_) {
      return { synced: 0, remaining: null };
    }
  }

  function updateOfflineBanner() {
    let banner = document.getElementById('vyora-offline-banner');
    if (!navigator.onLine) {
      if (!banner) {
        banner = document.createElement('div');
        banner.id = 'vyora-offline-banner';
        banner.style.cssText = 'position:fixed;bottom:12px;left:50%;transform:translateX(-50%);z-index:9999;background:#7c2d12;color:#fff;padding:8px 16px;border-radius:999px;font-size:12px;font-weight:700;box-shadow:0 6px 20px rgba(0,0,0,.25);';
        banner.textContent = 'Offline Mode — Changes are queued and will auto-sync';
        document.body.appendChild(banner);
      }
    } else if (banner) {
      banner.remove();
    }
  }

  window.VyoraOffline = {
    saveSnapshot,
    getSnapshot,
    queueAction,
    flushQueue,
    getLastSynced: () => localStorage.getItem(LAST_SYNC_KEY),
  };

  window.addEventListener('online', () => { updateOfflineBanner(); flushQueue(); });
  window.addEventListener('offline', updateOfflineBanner);
  document.addEventListener('DOMContentLoaded', () => { updateOfflineBanner(); if (navigator.onLine) flushQueue(); });
})();
