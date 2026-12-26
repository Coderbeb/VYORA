<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In — Vyora</title>
  <meta name="description" content="Sign in to your Vyora hotel, dining, or staff workspace." />
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/vyora-logo.svg') }}" />
  <link rel="alternate icon" href="{{ asset('images/vyora-logo.svg') }}" />
  <link rel="manifest" href="/manifest.webmanifest" />
  <meta name="theme-color" content="#064E3B" />
  <meta name="mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-title" content="Vyora" />
  <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png" />
  <script defer src="/js/vyora-pwa.js?v=1"></script>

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

  <!-- Modern SaaS Typography -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />

  <!-- Lucide Icons (deferred) -->
  <script defer src="https://unpkg.com/lucide@latest"></script>

  <style>
    body {
      background-color: #F6F9F7;
      color: #0F1C18;
      font-family: 'Inter', sans-serif;
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }
    .saas-grid {
      background-image: radial-gradient(rgba(6, 78, 59, 0.08) 1px, transparent 1px);
      background-size: 22px 22px;
    }
    .ui-tray {
      background-color: #EBF1EE;
      border: 1px solid rgba(6, 40, 30, 0.06);
      box-shadow: inset 0 1px 2px rgba(6, 40, 30, 0.04);
    }
    .ui-sheet {
      background-color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(6, 40, 30, 0.06), 0 1px 2px rgba(6, 40, 30, 0.04), 0 6px 16px -4px rgba(6, 40, 30, 0.05);
    }
    .btn-brand {
      background: linear-gradient(180deg, #067A59 0%, #064E3B 100%);
      color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 0.95), 0 2px 5px rgba(6, 78, 59, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, filter 0.2s ease;
    }
    .btn-brand:hover:not(:disabled) {
      filter: brightness(1.06);
      transform: translateY(-1px);
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 1), 0 6px 16px -3px rgba(6, 78, 59, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.28);
    }
    .btn-brand:disabled { opacity: 0.7; cursor: not-allowed; }
    .btn-surface {
      background: linear-gradient(180deg, #FFFFFF 0%, #F8FAF9 100%);
      color: #0F1C18;
      box-shadow: 0 0 0 1px rgba(6, 40, 30, 0.10), 0 1px 2px rgba(6, 40, 30, 0.05), inset 0 1px 0 rgba(255, 255, 255, 1);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease;
    }
    .btn-surface:hover {
      background: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 0.20), 0 4px 10px -2px rgba(6, 40, 30, 0.08);
    }
    :is(a, button, input, select):focus-visible {
      outline: 2px solid #065F46;
      outline-offset: 2px;
    }
    input::-ms-reveal, input::-ms-clear { display: none; }
  </style>
</head>
<body class="min-h-screen flex flex-col saas-grid selection:bg-brand-700 selection:text-white">
  <!-- Minimal Top Header -->
  <header class="sticky top-0 z-30 bg-canvas/90 backdrop-blur-md border-b border-emerald-950/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
      <a href="/" class="flex items-center gap-2.5 group">
        <x-vyora-logo size="md" class="group-hover:scale-[1.03] transition-transform" />
        <div class="flex items-center gap-2">
          <span class="font-display font-extrabold text-xl tracking-[-0.03em] text-ink">Vyora</span>
          <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 font-mono text-[10px] font-semibold border border-brand-200/80">OS</span>
        </div>
      </a>
      <div class="flex items-center gap-2.5">
        <a href="/" class="btn-surface px-3.5 py-2 rounded-xl text-xs font-semibold min-h-[40px] inline-flex items-center gap-1.5">
          <i data-lucide="arrow-left" class="w-3.5 h-3.5 text-inkMuted"></i>
          <span>Back to Home</span>
        </a>
        <a href="/auth/register" class="btn-brand px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px] inline-flex items-center">
          Register Property
        </a>
      </div>
    </div>
  </header>

  <!-- Main Centered Auth Card -->
  <main class="flex-1 flex flex-col justify-center items-center px-4 py-10 sm:py-14">
    <div class="w-full max-w-md">
      <!-- Brand Intro -->
      <div class="text-center mb-6">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white shadow-layer-1 text-[11px] font-mono font-semibold text-brand-700 mb-3">
          <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
          PARTNER &amp; STAFF PORTAL
        </span>
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-[-0.03em] text-ink">Sign in to Vyora</h1>
        <p class="text-xs sm:text-sm text-inkSecondary mt-1.5">Manage your dining tables, hotel rooms, KDS, and orders.</p>
      </div>

      <!-- Layered 2D Recessed Tray -> Elevated Sheet -->
      <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
        <div class="ui-sheet rounded-[20px] p-6 sm:p-7">
          <!-- Segmented Role Selector Tabs -->
          <div class="grid grid-cols-2 p-1 mb-5 rounded-xl bg-canvas border border-emerald-950/10 shadow-tray-inset text-xs font-semibold">
            <button type="button" id="tab-owner" onclick="switchLoginTab('owner')" class="py-2.5 px-3 rounded-lg transition-all flex items-center justify-center gap-1.5 bg-white text-ink shadow-micro font-bold cursor-pointer">
              <i data-lucide="building-2" class="w-3.5 h-3.5 text-brand-700"></i>
              <span>Venue Owner</span>
            </button>
            <button type="button" id="tab-staff" onclick="switchLoginTab('staff')" class="py-2.5 px-3 rounded-lg transition-all flex items-center justify-center gap-1.5 text-inkSecondary hover:text-ink cursor-pointer">
              <i data-lucide="user-check" class="w-3.5 h-3.5 text-brand-600"></i>
              <span>Staff Station</span>
            </button>
          </div>

          <form onsubmit="handleLogin(event)" class="space-y-4">
            <!-- Venue ID container (displayed on Staff Station tab) -->
            <div id="staff-venue-container" class="hidden">
              <div class="flex items-center justify-between mb-1.5">
                <label for="login-venue" class="block text-xs font-semibold text-ink">Venue / Property ID</label>
                <span class="font-mono text-[10px] text-inkMuted">e.g. spicehub</span>
              </div>
              <input
                type="text"
                id="login-venue"
                name="venue"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                placeholder="e.g. spicehub or grandhorizon"
                class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset"
              />
            </div>

            <div>
              <label for="login-username" class="block text-xs font-semibold text-ink mb-1.5" id="username-label">Username</label>
              <input
                type="text"
                id="login-username"
                name="username"
                autocomplete="username"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                required
                placeholder="e.g. spicehub or grandhorizon"
                class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset"
              />
            </div>

            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label for="login-password" class="block text-xs font-semibold text-ink" id="password-label">Password</label>
                <div class="flex items-center gap-2">
                  <span class="font-mono text-[10px] text-inkMuted" id="password-hint"></span>
                  <a href="/auth/forgot-password" class="text-[11px] font-semibold text-brand-700 hover:underline">Forgot?</a>
                </div>
              </div>
              <div class="relative">
                <input
                  type="password"
                  id="login-password"
                  name="password"
                  autocomplete="current-password"
                  required
                  placeholder="••••••••"
                  class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset"
                />
                <button type="button" onclick="togglePassVisibility(this)" aria-pressed="false" aria-label="Show password" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded-lg text-inkMuted hover:text-ink transition-colors">
                  <i data-lucide="eye" id="pass-eye-icon" class="w-4 h-4"></i>
                </button>
              </div>
            </div>

            <div id="login-error" role="status" aria-live="polite" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 hidden"></div>

            <button type="submit" id="login-btn" class="btn-brand w-full py-3 min-h-[46px] rounded-xl font-semibold text-sm flex items-center justify-center gap-2 cursor-pointer">
              <span id="login-btn-text">Sign In as Owner</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </form>
        </div>
      </div>

      <!-- Footer Register CTA -->
      <p class="text-center text-xs text-inkSecondary mt-6">
        Don't have an account yet?
        <a href="/auth/register" class="font-bold text-brand-700 hover:underline ml-1">Register your property &rarr;</a>
      </p>
      <p class="text-center text-[11px] text-inkMuted mt-3">
        <a href="/terms" class="hover:text-ink underline">Terms of Service</a>
        <span class="mx-1.5">&bull;</span>
        <a href="/policy" class="hover:text-ink underline">Privacy Policy</a>
      </p>
    </div>
  </main>

  <script>
    let currentLoginTab = 'owner';

    function switchLoginTab(tab) {
      currentLoginTab = tab;
      const tabOwner = document.getElementById('tab-owner');
      const tabStaff = document.getElementById('tab-staff');
      const venueField = document.getElementById('staff-venue-container');
      const venueInput = document.getElementById('login-venue');
      const userLabel = document.getElementById('username-label');
      const userInput = document.getElementById('login-username');
      const passLabel = document.getElementById('password-label');
      const passHint = document.getElementById('password-hint');
      const btnText = document.getElementById('login-btn-text');
      const errDiv = document.getElementById('login-error');
      errDiv.classList.add('hidden');

      if (tab === 'staff') {
        tabStaff.className = 'py-2.5 px-3 rounded-lg transition-all flex items-center justify-center gap-1.5 bg-white text-ink shadow-micro font-bold cursor-pointer';
        tabOwner.className = 'py-2.5 px-3 rounded-lg transition-all flex items-center justify-center gap-1.5 text-inkSecondary hover:text-ink cursor-pointer';
        venueField.classList.remove('hidden');
        venueInput.required = true;
        userLabel.textContent = 'Staff Username (or unique PIN)';
        userInput.placeholder = 'e.g. waiter_rahul, chef_suresh';
        passLabel.textContent = 'Staff PIN or Password';
        passHint.textContent = 'Use Staff Username + PIN';
        btnText.textContent = 'Sign In to Station';

        const savedVenue = localStorage.getItem('vyora_staff_venue');
        if (savedVenue) {
          venueInput.value = savedVenue;
        }
      } else {
        tabOwner.className = 'py-2.5 px-3 rounded-lg transition-all flex items-center justify-center gap-1.5 bg-white text-ink shadow-micro font-bold cursor-pointer';
        tabStaff.className = 'py-2.5 px-3 rounded-lg transition-all flex items-center justify-center gap-1.5 text-inkSecondary hover:text-ink cursor-pointer';
        venueField.classList.add('hidden');
        venueInput.required = false;
        userLabel.textContent = 'Username';
        userInput.placeholder = 'e.g. spicehub or grandhorizon';
        passLabel.textContent = 'Password';
        passHint.textContent = '';
        btnText.textContent = 'Sign In as Owner';
      }
      if (window.lucide) lucide.createIcons();
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) lucide.createIcons();
      const params = new URLSearchParams(window.location.search);
      if (params.get('tab') === 'staff') {
        switchLoginTab('staff');
      }
    });

    function togglePassVisibility(btn) {
      const input = document.getElementById('login-password');
      const icon = document.getElementById('pass-eye-icon');
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      if (btn) {
        btn.setAttribute('aria-pressed', String(isHidden));
        btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
      }
      icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
      if (window.lucide) lucide.createIcons();
    }

    async function handleLogin(e) {
      e.preventDefault();
      const u = document.getElementById('login-username').value.trim();
      const p = document.getElementById('login-password').value;
      const venue = currentLoginTab === 'staff' ? document.getElementById('login-venue').value.trim() : '';
      const btn = document.getElementById('login-btn');
      const errDiv = document.getElementById('login-error');

      if (venue) {
        localStorage.setItem('vyora_staff_venue', venue);
      }

      btn.disabled = true;
      btn.innerHTML = '<svg class="w-4 h-4 animate-spin inline mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg> Signing in...';
      errDiv.classList.add('hidden');

      try {
        const res = await fetch('/api/auth/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({ username: u, password: p, venue: venue }),
        });
        const data = await res.json();

        if (data.success && data.data) {
          localStorage.setItem('token', data.data.token);
          localStorage.setItem('owner', JSON.stringify(data.data.owner));
          const secureFlag = window.location.protocol === 'https:' ? '; Secure' : '';
          document.cookie = `token=${data.data.token}; path=/; max-age=2592000; SameSite=Lax${secureFlag}`;

          const role = (data.data.owner.role || '').toUpperCase();
          const bType = data.data.owner.businessType;

          if (role === 'SUPER_ADMIN') {
            window.location.href = '/superadmin';
          } else if (role === 'CHEF') {
            window.location.href = '/dashboard/kds';
          } else if (role === 'WAITER') {
            window.location.href = '/dashboard/orders';
          } else if (role === 'CASHIER') {
            window.location.href = '/dashboard/billing';
          } else if (role === 'HOUSEKEEPING') {
            window.location.href = '/dashboard/hotel/services';
          } else if (role === 'FRONT_DESK') {
            window.location.href = '/dashboard/hotel/rooms';
          } else if (bType === 'HOTEL') {
            window.location.href = '/dashboard/hotel/rooms';
          } else {
            window.location.href = '/dashboard';
          }
        } else {
          errDiv.textContent = data.error?.message || 'Invalid username or password';
          errDiv.classList.remove('hidden');
        }
      } catch (err) {
        errDiv.textContent = 'Server connection error. Please try again.';
        errDiv.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        const defaultText = currentLoginTab === 'staff' ? 'Sign In to Station' : 'Sign In as Owner';
        btn.innerHTML = `<span id="login-btn-text">${defaultText}</span><i data-lucide="arrow-right" class="w-4 h-4"></i>`;
        if (window.lucide) lucide.createIcons();
      }
    }
  </script>
</body>
</html>
