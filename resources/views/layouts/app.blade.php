<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>@yield('title', 'Vyora - Unified OS for Stays & Dining')</title>
  <meta name="description" content="Manage hotel stays, in-room QR services, table ordering, and kitchen display operations.">
  @if(!request()->is('order*') && !request()->is('room*') && !request()->is('takeaway*'))
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/vyora-logo.svg') }}">
  <link rel="alternate icon" href="{{ asset('images/vyora-logo.svg') }}">
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#064E3B">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Vyora">
  <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png">
  @endif

  <!-- Modern 2D SaaS Typography: Plus Jakarta Sans + Inter + JetBrains Mono -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

  <!-- Lucide Icons (deferred) -->
  <script defer src="https://unpkg.com/lucide@latest"></script>

  @if(request()->is('dashboard*') || request()->is('order*') || request()->is('room*') || request()->is('takeaway/*/track*'))
  <!-- Pusher JS (deferred, loaded only on real-time views) -->
  <script defer src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
  @endif

  <!-- Compiled Tailwind CSS v4 (falls back to CDN only if build manifest is missing) -->
  @if(file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css'])
  @else
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              canvas: '#F6F9F7',
              tray: '#EBF1EE',
              surface: '#FFFFFF',
              ink: '#0F1C18',
              inkSecondary: '#445750',
              inkMuted: '#647871',
              brand: {
                50: '#ECFDF5',
                100: '#D1FAE5',
                200: '#A7F3D0',
                500: '#10B981',
                600: '#065F46',
                700: '#064E3B',
                800: '#04382A',
                900: '#03281E',
              },
            },
            fontFamily: {
              display: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
              serif: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
              sans: ['"Inter"', 'system-ui', '-apple-system', 'sans-serif'],
              mono: ['"JetBrains Mono"', 'monospace'],
            },
            boxShadow: {
              'micro': '0 1px 1px rgba(6, 40, 30, 0.04), 0 2px 4px rgba(6, 40, 30, 0.04)',
              'layer-1': '0 0 0 1px rgba(6, 40, 30, 0.06), 0 1px 2px rgba(6, 40, 30, 0.04), 0 4px 12px -2px rgba(6, 40, 30, 0.05)',
              'layer-2': '0 0 0 1px rgba(6, 40, 30, 0.08), 0 2px 4px rgba(6, 40, 30, 0.04), 0 14px 30px -6px rgba(6, 40, 30, 0.10)',
              'tray-inset': 'inset 0 1px 2px rgba(6, 40, 30, 0.05)',
            }
          }
        }
      };
    </script>
  @endif
  <link rel="stylesheet" href="/css/globals.css?v=2d1">

  <script>
    // Theme Initializer (Vyora default is light mode; clean slate prevents stale dark mode bleed)
    (function() {
      document.documentElement.removeAttribute('data-theme');
      document.documentElement.classList.remove('dark');
      if (localStorage.getItem('theme') === 'dark') {
        localStorage.removeItem('theme');
      }

      // Business Type & Hotel Integration Initializer (Eliminates sidebar/filter flash on navigation)
      try {
        const ownerRaw = localStorage.getItem('owner');
        const owner = ownerRaw ? JSON.parse(ownerRaw) : null;
        const bType = (owner && owner.businessType) ? owner.businessType : (localStorage.getItem('businessType') || 'RESTAURANT');
        const hasHotel = owner ? !!owner.hasConnectedHotel : (bType === 'HOTEL' || bType === 'BOTH');
        document.documentElement.setAttribute('data-business-type', bType);
        document.documentElement.setAttribute('data-has-hotel', hasHotel ? 'true' : 'false');
      } catch (e) {
        document.documentElement.setAttribute('data-business-type', 'RESTAURANT');
        document.documentElement.setAttribute('data-has-hotel', 'false');
      }
    })();

    // Pusher Config global
    window.PUSHER_KEY = "{{ env('PUSHER_APP_KEY') }}";
    window.PUSHER_CLUSTER = "{{ env('PUSHER_APP_CLUSTER', 'mt1') }}";

    // Smooth Audio Chime Engine (preloaded WAV buffers + warm harmonic Web Audio fallback)
    window.__vyoraAudioCtx = null;
    window.__vyoraAudioUnlocked = false;
    window.__vyoraAudioBuffers = { order: null, waiter: null };
    window.__vyoraAudioLoading = false;
    window.__vyoraAudioLastPlayedAt = 0;

    window.VYORA_AUDIO_FILES = {
      order: '/audio/vyora-order-chime.wav',
      waiter: '/audio/vyora-service-bell.wav',
    };

    window.getAudioContext = function() {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return null;
      if (!window.__vyoraAudioCtx) {
        window.__vyoraAudioCtx = new AudioCtx();
      }
      return window.__vyoraAudioCtx;
    };

    window.getNotificationVolume = function() {
      const raw = parseFloat(localStorage.getItem('vyora_audio_volume'));
      if (!Number.isFinite(raw)) return 0.9;
      return Math.max(0.05, Math.min(1, raw));
    };

    window.setNotificationVolume = function(vol) {
      const v = Math.max(0.05, Math.min(1, Number(vol) || 0.9));
      localStorage.setItem('vyora_audio_volume', String(v));
      window.dispatchEvent(new CustomEvent('vyora:sound:changed', { detail: { muted: window.isNotificationMuted(), volume: v } }));
    };

    window.preloadNotificationAudio = function() {
      if (window.__vyoraAudioLoading) return;
      const ctx = window.getAudioContext();
      if (!ctx) return;
      window.__vyoraAudioLoading = true;
      Object.entries(window.VYORA_AUDIO_FILES).forEach(([key, url]) => {
        if (window.__vyoraAudioBuffers[key]) return;
        fetch(url, { cache: 'force-cache' })
          .then(res => res.ok ? res.arrayBuffer() : null)
          .then(buf => buf ? ctx.decodeAudioData(buf) : null)
          .then(decoded => {
            if (decoded) window.__vyoraAudioBuffers[key] = decoded;
          })
          .catch(() => {});
      });
    };

    window.unlockNotificationAudio = function() {
      if (window.__vyoraAudioUnlocked) return;
      try {
        const ctx = window.getAudioContext();
        if (!ctx) return;
        window.preloadNotificationAudio();
        const cleanup = () => {
          ['pointerdown', 'keydown', 'touchstart'].forEach(evt => {
            document.removeEventListener(evt, window.unlockNotificationAudio);
          });
        };
        if (ctx.state === 'suspended') {
          ctx.resume().then(() => {
            window.__vyoraAudioUnlocked = true;
            cleanup();
            window.dispatchEvent(new CustomEvent('vyora:audio:unlocked'));
          }).catch(() => {});
        } else {
          window.__vyoraAudioUnlocked = true;
          cleanup();
          window.dispatchEvent(new CustomEvent('vyora:audio:unlocked'));
        }
      } catch (e) {}
    };
    @if(request()->is('dashboard*') || request()->is('order*') || request()->is('room*') || request()->is('takeaway/*/track*'))
    ['pointerdown', 'keydown', 'touchstart'].forEach(evt => {
      document.addEventListener(evt, window.unlockNotificationAudio, { passive: true });
    });
    @endif

    window.isNotificationMuted = function() {
      return localStorage.getItem('vyora_audio_muted') === 'true';
    };

    window.playNotificationSound = function(variant = 'default', force = false) {
      try {
        if (!force && window.isNotificationMuted()) return;
        // Short debounce when not forced prevents duplicate chimes on simultaneous Pusher + Push events
        const nowMs = Date.now();
        if (!force && (nowMs - window.__vyoraAudioLastPlayedAt) < 450) return;
        window.__vyoraAudioLastPlayedAt = nowMs;

        const key = (variant === 'waiter' || variant === 'bell') ? 'waiter' : 'order';
        const volume = window.getNotificationVolume();
        const ctx = window.getAudioContext();

        const playFallbackOsc = (audioCtx) => {
          const now = audioCtx.currentTime;
          const playTone = (freq, start, dur, peak = 0.22) => {
            const osc = audioCtx.createOscillator();
            const overtone = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            const overGain = audioCtx.createGain();
            osc.type = 'sine';
            overtone.type = 'sine';
            osc.frequency.setValueAtTime(freq, start);
            overtone.frequency.setValueAtTime(freq * 2, start);
            osc.connect(gain);
            overtone.connect(overGain);
            overGain.connect(gain);
            gain.connect(audioCtx.destination);
            overGain.gain.setValueAtTime(0.18, start);
            gain.gain.setValueAtTime(0, start);
            gain.gain.linearRampToValueAtTime(peak * volume, start + 0.015);
            gain.gain.exponentialRampToValueAtTime(0.0008, start + dur);
            osc.start(start);
            overtone.start(start);
            osc.stop(start + dur);
            overtone.stop(start + dur);
          };

          if (key === 'waiter') {
            playTone(783.99, now, 0.42, 0.24);
            playTone(987.77, now + 0.12, 0.44, 0.24);
            playTone(1174.66, now + 0.24, 0.72, 0.26);
          } else {
            playTone(523.25, now, 0.50, 0.22);
            playTone(659.25, now + 0.11, 0.52, 0.24);
            playTone(783.99, now + 0.22, 0.65, 0.25);
            playTone(1046.50, now + 0.34, 0.75, 0.20);
          }
        };

        const playDecodedOrFallback = (audioCtx) => {
          const decoded = window.__vyoraAudioBuffers[key];
          if (decoded) {
            const src = audioCtx.createBufferSource();
            const gain = audioCtx.createGain();
            src.buffer = decoded;
            gain.gain.setValueAtTime(volume, audioCtx.currentTime);
            src.connect(gain);
            gain.connect(audioCtx.destination);
            src.start(0);
            return;
          }
          window.preloadNotificationAudio();
          playFallbackOsc(audioCtx);
        };

        if (ctx) {
          if (ctx.state === 'suspended') {
            ctx.resume().then(() => {
              window.__vyoraAudioUnlocked = true;
              playDecodedOrFallback(ctx);
            }).catch(() => {
              // Secondary HTMLAudio attempt if AudioContext resume is restricted
              const el = new Audio(window.VYORA_AUDIO_FILES[key]);
              el.volume = volume;
              el.play().catch(() => {});
            });
          } else {
            window.__vyoraAudioUnlocked = true;
            playDecodedOrFallback(ctx);
          }
        } else {
          const el = new Audio(window.VYORA_AUDIO_FILES[key]);
          el.volume = volume;
          el.play().catch(() => {});
        }
      } catch (err) {
        console.warn('Audio chime blocked or failed:', err);
      }
    };

    // Shared Auth Helper
    window.getAuthToken = function() { return localStorage.getItem('token') || localStorage.getItem('qrestro_token') || ''; };
    window.getAuthHeader = function() {
      return {
        'Authorization': 'Bearer ' + window.getAuthToken(),
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      };
    };

    window.escapeHtml = function(str) {
      if (str === null || str === undefined) return '';
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    };
    window.escHtml = window.escapeHtml;

    // Global Toast Notification with Premium Vector Icons
    window.showToast = function(message, type = 'success') {
      let toast = document.getElementById('global-toast');
      if (!toast) {
        toast = document.createElement('div');
        toast.id = 'global-toast';
        toast.style.cssText = 'position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(12px);z-index:9999;background:rgba(20,28,24,0.94);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);color:#fff;padding:10px 20px;border-radius:9999px;box-shadow:0 12px 32px -4px rgba(0,0,0,0.35),0 0 0 1px rgba(255,255,255,0.15);font-weight:600;font-size:13px;transition:all 0.35s cubic-bezier(0.16,1,0.3,1);opacity:0;pointer-events:none;display:flex;align-items:center;gap:10px;max-width:90vw;';
        document.body.appendChild(toast);
      }

      let iconSvg = `<svg class="w-4 h-4 text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`;
      if (type === 'error') {
        iconSvg = `<svg class="w-4 h-4 text-red-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`;
      } else if (type === 'water') {
        iconSvg = `<svg class="w-4 h-4 text-blue-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>`;
      } else if (type === 'waiter' || type === 'bell') {
        iconSvg = `<svg class="w-4 h-4 text-amber-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>`;
      } else if (type === 'order') {
        iconSvg = `<svg class="w-4 h-4 text-orange-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>`;
      }

      toast.innerHTML = iconSvg;
      const msgSpan = document.createElement('span');
      msgSpan.className = 'truncate';
      msgSpan.textContent = String(message ?? '');
      toast.appendChild(msgSpan);
      toast.style.opacity = '1';
      toast.style.transform = 'translateX(-50%) translateY(0)';
      clearTimeout(window.__toastTimeout);
      window.__toastTimeout = setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) translateY(12px)';
      }, 3500);
    };
  </script>
  @stack('styles')
</head>
<body class="antialiased min-h-screen text-[var(--text-primary)] bg-[var(--bg-base)] transition-colors duration-200">
  @yield('content')

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) lucide.createIcons();
    });
  </script>
  @if(!request()->is('order*') && !request()->is('room*') && !request()->is('takeaway*'))
  <script defer src="/js/vyora-pwa.js?v=1"></script>
  @endif
  @stack('scripts')
</body>
</html>
