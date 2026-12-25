/* Vyora PWA Install & Background Web Push Manager */
(function () {
  'use strict';

  const SW_URL = '/sw.js';
  const LS_INSTALL_DISMISSED = 'vyora_pwa_install_dismissed_at';

  let deferredInstallPrompt = null;
  let swRegistration = null;
  let vapidPublicKeyCache = null;
  let vapidConfigured = false;
  let pushBusy = false;

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  function isStandalone() {
    return (
      window.matchMedia('(display-mode: standalone)').matches ||
      window.navigator.standalone === true
    );
  }

  function isIos() {
    const ua = window.navigator.userAgent || '';
    const isAppleMobile = /iPad|iPhone|iPod/.test(ua);
    const isIpadOs = ua.includes('Macintosh') && 'ontouchend' in document;
    return isAppleMobile || isIpadOs;
  }

  function isPushSupported() {
    return (
      'serviceWorker' in navigator &&
      'PushManager' in window &&
      'Notification' in window &&
      window.isSecureContext
    );
  }

  function detectDeviceLabel() {
    const ua = navigator.userAgent || '';
    let os = 'Device';
    if (/iPhone/i.test(ua)) os = 'iPhone';
    else if (/iPad/i.test(ua)) os = 'iPad';
    else if (/Android/i.test(ua)) os = 'Android';
    else if (/Windows/i.test(ua)) os = 'Windows PC';
    else if (/Macintosh/i.test(ua)) os = 'Mac';
    else if (/Linux/i.test(ua)) os = 'Linux';

    let browser = 'Browser';
    if (/Edg\//i.test(ua)) browser = 'Edge';
    else if (/Chrome|CriOS/i.test(ua)) browser = 'Chrome';
    else if (/Firefox|FxiOS/i.test(ua)) browser = 'Firefox';
    else if (/Safari/i.test(ua)) browser = 'Safari';

    return `${browser} on ${os}`;
  }

  function getHeaders() {
    if (typeof window.getAuthHeader === 'function') {
      return window.getAuthHeader();
    }
    const token = localStorage.getItem('token') || localStorage.getItem('qrestro_token') || '';
    return {
      Authorization: 'Bearer ' + token,
      'Content-Type': 'application/json',
      Accept: 'application/json',
    };
  }

  function hasAuthToken() {
    const token = typeof window.getAuthToken === 'function'
      ? window.getAuthToken()
      : (localStorage.getItem('token') || localStorage.getItem('qrestro_token') || '');
    return Boolean(token);
  }

  function notify(msg, type = 'success') {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, type);
    }
  }

  function emitStateChange() {
    window.dispatchEvent(new CustomEvent('vyora:pwa:state'));
  }

  async function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) return null;
    if (swRegistration) return swRegistration;

    try {
      const reg = await navigator.serviceWorker.register(SW_URL, { scope: '/' });
      swRegistration = reg;

      // Prompt subtle refresh when an updated service worker is waiting
      reg.addEventListener('updatefound', () => {
        const newWorker = reg.installing;
        if (!newWorker) return;
        newWorker.addEventListener('statechange', () => {
          if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
            newWorker.postMessage({ type: 'SKIP_WAITING' });
          }
        });
      });

      emitStateChange();
      return reg;
    } catch (err) {
      console.warn('Vyora SW registration failed:', err);
      return null;
    }
  }

  async function fetchVapidConfig(force = false) {
    if (vapidPublicKeyCache && !force) {
      return { configured: vapidConfigured, vapidPublicKey: vapidPublicKeyCache };
    }
    if (!hasAuthToken()) {
      return { configured: false, vapidPublicKey: null };
    }
    try {
      const res = await fetch('/api/push/public-key', { headers: getHeaders() });
      if (!res.ok) return { configured: false, vapidPublicKey: null };
      const json = await res.json();
      if (json.success && json.data) {
        vapidConfigured = Boolean(json.data.configured);
        vapidPublicKeyCache = json.data.vapidPublicKey || null;
        return json.data;
      }
    } catch (e) {
      console.warn('Failed to load VAPID config:', e);
    }
    return { configured: false, vapidPublicKey: null };
  }

  async function getCurrentSubscription() {
    if (!isPushSupported()) return null;
    try {
      const reg = (await registerServiceWorker()) || (await navigator.serviceWorker.ready);
      if (!reg || !reg.pushManager) return null;
      return await reg.pushManager.getSubscription();
    } catch (e) {
      return null;
    }
  }

  async function syncSubscriptionWithServer(sub, extra = {}) {
    if (!sub || !hasAuthToken()) return null;
    const json = sub.toJSON();
    const res = await fetch('/api/push/subscribe', {
      method: 'POST',
      headers: getHeaders(),
      body: JSON.stringify({
        endpoint: json.endpoint,
        keys: json.keys,
        contentEncoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
        deviceLabel: extra.deviceLabel || detectDeviceLabel(),
        notifyOrders: extra.notifyOrders !== undefined ? extra.notifyOrders : (localStorage.getItem('vyora_push_orders') !== 'false'),
        notifyServices: extra.notifyServices !== undefined ? extra.notifyServices : (localStorage.getItem('vyora_push_services') !== 'false'),
      }),
    });
    return await res.json();
  }

  async function getState() {
    const sub = await getCurrentSubscription();
    const permission = ('Notification' in window) ? Notification.permission : 'unsupported';
    const vapid = hasAuthToken() ? await fetchVapidConfig() : { configured: vapidConfigured, vapidPublicKey: vapidPublicKeyCache };

    return {
      standalone: isStandalone(),
      ios: isIos(),
      canInstallPrompt: Boolean(deferredInstallPrompt),
      pushSupported: isPushSupported(),
      permission,
      subscribed: Boolean(sub),
      endpoint: sub ? sub.endpoint : null,
      configured: Boolean(vapid.configured),
      notifyOrders: localStorage.getItem('vyora_push_orders') !== 'false',
      notifyServices: localStorage.getItem('vyora_push_services') !== 'false',
      audioMuted: typeof window.isNotificationMuted === 'function' ? window.isNotificationMuted() : (localStorage.getItem('vyora_audio_muted') === 'true'),
      audioVolume: Number(localStorage.getItem('vyora_audio_volume') ?? '0.9'),
    };
  }

  async function promptInstall() {
    if (isStandalone()) {
      notify('Vyora is already installed on this device.', 'success');
      return { outcome: 'installed' };
    }

    if (deferredInstallPrompt) {
      deferredInstallPrompt.prompt();
      const choice = await deferredInstallPrompt.userChoice;
      deferredInstallPrompt = null;
      emitStateChange();
      if (choice && choice.outcome === 'accepted') {
        notify('Vyora app installed!', 'success');
      }
      return choice;
    }

    if (isIos()) {
      notify('Tap Share (□↑) then "Add to Home Screen" to install Vyora.', 'bell');
      return { outcome: 'ios_manual' };
    }

    notify('Use your browser menu (⋮) → "Install app" or "Add to Home Screen".', 'info');
    return { outcome: 'manual' };
  }

  async function subscribe(prefs = {}) {
    if (pushBusy) return { ok: false, message: 'Please wait…' };
    pushBusy = true;

    try {
      if (!isPushSupported()) {
        if (isIos() && !isStandalone()) {
          return {
            ok: false,
            message: 'On iPhone/iPad, tap Share → Add to Home Screen first, then open Vyora from your Home Screen to enable alerts.',
          };
        }
        return { ok: false, message: 'Background push notifications are not supported in this browser (HTTPS required on live sites).' };
      }

      const vapid = await fetchVapidConfig(true);
      if (!vapid.configured || !vapid.vapidPublicKey) {
        return { ok: false, message: 'Server push keys are not configured yet. Ask the admin to run php artisan webpush:vapid.' };
      }

      const permission = await Notification.requestPermission();
      if (permission !== 'granted') {
        emitStateChange();
        return {
          ok: false,
          message: permission === 'denied'
            ? 'Notifications are blocked in browser settings. Please allow notifications for this site.'
            : 'Notification permission was dismissed.',
        };
      }

      const reg = (await registerServiceWorker()) || (await navigator.serviceWorker.ready);
      let sub = await reg.pushManager.getSubscription();
      if (!sub) {
        sub = await reg.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: urlBase64ToUint8Array(vapid.vapidPublicKey),
        });
      }

      if (prefs.notifyOrders !== undefined) {
        localStorage.setItem('vyora_push_orders', prefs.notifyOrders ? 'true' : 'false');
      }
      if (prefs.notifyServices !== undefined) {
        localStorage.setItem('vyora_push_services', prefs.notifyServices ? 'true' : 'false');
      }

      const result = await syncSubscriptionWithServer(sub, prefs);
      if (!result || !result.success) {
        return { ok: false, message: result?.error?.message || 'Failed to save notification subscription.' };
      }

      // Unlock & preview smooth chime when user enables alerts
      if (typeof window.unlockNotificationAudio === 'function') window.unlockNotificationAudio();
      if (typeof window.playNotificationSound === 'function' && !prefs.silent) {
        window.playNotificationSound('order', true);
      }

      emitStateChange();
      return { ok: true, message: 'Background order & service alerts enabled on this device!' };
    } catch (err) {
      console.error('Push subscribe error:', err);
      return { ok: false, message: err?.message || 'Could not enable push notifications.' };
    } finally {
      pushBusy = false;
    }
  }

  async function unsubscribe() {
    if (pushBusy) return { ok: false, message: 'Please wait…' };
    pushBusy = true;

    try {
      const sub = await getCurrentSubscription();
      if (sub) {
        const endpoint = sub.endpoint;
        try {
          if (hasAuthToken()) {
            await fetch('/api/push/unsubscribe', {
              method: 'DELETE',
              headers: getHeaders(),
              body: JSON.stringify({ endpoint }),
            });
          }
        } catch (e) {}
        await sub.unsubscribe().catch(() => {});
      }
      emitStateChange();
      return { ok: true, message: 'Background alerts disabled on this device.' };
    } catch (err) {
      return { ok: false, message: err?.message || 'Failed to disable alerts.' };
    } finally {
      pushBusy = false;
    }
  }

  async function updatePrefs(prefs) {
    if (prefs.notifyOrders !== undefined) {
      localStorage.setItem('vyora_push_orders', prefs.notifyOrders ? 'true' : 'false');
    }
    if (prefs.notifyServices !== undefined) {
      localStorage.setItem('vyora_push_services', prefs.notifyServices ? 'true' : 'false');
    }
    const sub = await getCurrentSubscription();
    if (sub && hasAuthToken()) {
      await syncSubscriptionWithServer(sub, prefs);
    }
    emitStateChange();
  }

  async function sendTest() {
    const sub = await getCurrentSubscription();
    if (!sub) {
      return { ok: false, message: 'Enable background alerts on this device first.' };
    }
    try {
      const res = await fetch('/api/push/test', {
        method: 'POST',
        headers: getHeaders(),
        body: JSON.stringify({ endpoint: sub.endpoint }),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        if (json?.error?.code === 'SUBSCRIPTION_EXPIRED') {
          await sub.unsubscribe().catch(() => {});
          emitStateChange();
        }
        return { ok: false, message: json?.error?.message || 'Test notification failed.' };
      }
      return { ok: true, message: json.message || 'Test notification sent!' };
    } catch (err) {
      return { ok: false, message: 'Network error sending test notification.' };
    }
  }

  async function listDevices() {
    if (!hasAuthToken()) return [];
    try {
      const res = await fetch('/api/push/subscriptions', { headers: getHeaders() });
      if (!res.ok) return [];
      const json = await res.json();
      return (json.success && Array.isArray(json.data)) ? json.data : [];
    } catch (e) {
      return [];
    }
  }

  async function removeDevice(id) {
    if (!hasAuthToken()) return false;
    try {
      const res = await fetch('/api/push/unsubscribe', {
        method: 'DELETE',
        headers: getHeaders(),
        body: JSON.stringify({ id }),
      });
      return res.ok;
    } catch (e) {
      return false;
    }
  }

  async function cleanupOnLogout() {
    try {
      const sub = await getCurrentSubscription();
      if (sub && hasAuthToken()) {
        const endpoint = sub.endpoint;
        await fetch('/api/push/unsubscribe', {
          method: 'DELETE',
          headers: getHeaders(),
          body: JSON.stringify({ endpoint }),
          keepalive: true,
        }).catch(() => {});
        await sub.unsubscribe().catch(() => {});
      }
    } catch (e) {}
  }

  // Handle Service Worker messages (smooth sound on incoming push when app is alive!)
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', (event) => {
      const msg = event.data;
      if (!msg || !msg.type) return;

      if (msg.type === 'VYORA_PUSH_RECEIVED' && msg.payload) {
        const data = msg.payload;
        if (data.event === 'test') {
          if (typeof window.playNotificationSound === 'function') {
            window.playNotificationSound('order', true);
          }
          notify(data.title || 'Vyora Alerts Active', 'bell');
          return;
        }

        // Deduplicate against Pusher / polling so we never double-chime for the same order/request
        if (data.event === 'order:new' && data.id) {
          window.__seenPendingOrderIds = window.__seenPendingOrderIds || new Set();
          if (window.__seenPendingOrderIds.has(data.id)) return;
          window.__seenPendingOrderIds.add(data.id);
        } else if (data.event === 'service:request' && data.id) {
          window.__seenServiceReqIds = window.__seenServiceReqIds || new Set();
          if (window.__seenServiceReqIds.has(data.id)) return;
          window.__seenServiceReqIds.add(data.id);
        }

        if (typeof window.playNotificationSound === 'function') {
          window.playNotificationSound(data.variant === 'waiter' ? 'waiter' : 'order');
        }
        if (data.title) {
          notify(`${data.title}${data.body ? ' — ' + data.body : ''}`, data.variant === 'waiter' ? 'waiter' : 'order');
        }
        window.dispatchEvent(new CustomEvent(
          data.event === 'service:request' ? 'qrestro:service:request' : 'qrestro:order:new',
          { detail: data }
        ));
      } else if (msg.type === 'VYORA_PUSH_RESUBSCRIBE') {
        if (hasAuthToken() && Notification.permission === 'granted') {
          subscribe({ silent: true }).catch(() => {});
        }
      }
    });
  }

  // Capture standard Chromium install prompt
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    emitStateChange();
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    localStorage.removeItem(LS_INSTALL_DISMISSED);
    emitStateChange();
  });

  // Boot automatically on dashboard / login / superadmin pages
  document.addEventListener('DOMContentLoaded', async () => {
    await registerServiceWorker();

    // Keep existing server subscription fresh after login/reload
    if (hasAuthToken() && isPushSupported() && Notification.permission === 'granted') {
      const sub = await getCurrentSubscription();
      if (sub) {
        syncSubscriptionWithServer(sub).catch(() => {});
      }
    }
  });

  window.vyoraPwa = {
    registerServiceWorker,
    getState,
    isStandalone,
    isIos,
    isPushSupported,
    promptInstall,
    subscribe,
    unsubscribe,
    updatePrefs,
    sendTest,
    listDevices,
    removeDevice,
    cleanupOnLogout,
    dismissBanner() {
      localStorage.setItem(LS_INSTALL_DISMISSED, String(Date.now()));
    },
    shouldShowSoftBanner() {
      const dismissed = Number(localStorage.getItem(LS_INSTALL_DISMISSED) || '0');
      // Don't re-prompt for 3 days after user dismisses
      return (Date.now() - dismissed) > (3 * 24 * 60 * 60 * 1000);
    },
  };
})();
