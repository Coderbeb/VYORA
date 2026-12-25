<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register Venue — Vyora</title>
  <meta name="description" content="Create your Vyora hotel or restaurant portal in minutes." />
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/vyora-logo.svg') }}" />
  <link rel="alternate icon" href="{{ asset('images/vyora-logo.svg') }}" />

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
        <a href="/auth/login" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px] inline-flex items-center">
          Sign In
        </a>
      </div>
    </div>
  </header>

  <!-- Main Registration Container -->
  <main class="flex-1 flex flex-col justify-center items-center px-4 py-8 sm:py-12">
    <div class="w-full max-w-xl">
      <div class="text-center mb-6">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white shadow-layer-1 text-[11px] font-mono font-semibold text-brand-700 mb-3">
          <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
          PROPERTY ONBOARDING
        </span>
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-[-0.03em] text-ink">Launch your Vyora portal</h1>
        <p class="text-xs sm:text-sm text-inkSecondary mt-1.5">Choose your hospitality model and start managing stays, QR dining, and kitchen orders in minutes.</p>
      </div>

      <!-- Layered 2D Tray & Sheet -->
      <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
        <div class="ui-sheet rounded-[20px] p-6 sm:p-8 space-y-5">
          <!-- Business Model Selector Tabs -->
          <div>
            <span class="block text-xs font-semibold text-ink mb-2">Select Business Model <span aria-hidden="true">*</span></span>
            <div class="grid grid-cols-3 gap-2.5">
              <button type="button" onclick="selectBizType('RESTAURANT')" id="biz-btn-RESTAURANT" class="p-3 rounded-xl border border-brand-700 bg-brand-700 text-white text-center shadow-micro transition-all cursor-pointer">
                <i data-lucide="utensils" class="w-5 h-5 mx-auto mb-1"></i>
                <span class="block font-display font-bold text-xs">Restaurant</span>
              </button>
              <button type="button" onclick="selectBizType('HOTEL')" id="biz-btn-HOTEL" class="p-3 rounded-xl border border-emerald-950/15 bg-canvas text-inkSecondary hover:border-brand-600 hover:text-ink text-center transition-all cursor-pointer">
                <i data-lucide="hotel" class="w-5 h-5 mx-auto mb-1"></i>
                <span class="block font-display font-bold text-xs">Hotel Only</span>
              </button>
              <button type="button" onclick="selectBizType('BOTH')" id="biz-btn-BOTH" class="p-3 rounded-xl border border-emerald-950/15 bg-canvas text-inkSecondary hover:border-brand-600 hover:text-ink text-center transition-all cursor-pointer">
                <span class="flex items-center justify-center gap-1 mb-1">
                  <i data-lucide="hotel" class="w-4 h-4"></i>
                  <i data-lucide="utensils" class="w-4 h-4"></i>
                </span>
                <span class="block font-display font-bold text-xs">Both (Combo)</span>
              </button>
            </div>
          </div>

          <form onsubmit="handleRegister(event)" class="space-y-4">
            <input type="hidden" id="reg-biz-type" value="RESTAURANT" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="reg-rest-name" class="block text-xs font-semibold text-ink mb-1.5" id="label-venue-name">Restaurant / Cafe Name *</label>
                <input type="text" id="reg-rest-name" name="restaurantName" required placeholder="e.g. Grand Horizon" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              </div>
              <div>
                <label for="reg-owner-name" class="block text-xs font-semibold text-ink mb-1.5">Owner / Manager Name *</label>
                <input type="text" id="reg-owner-name" name="ownerName" autocomplete="name" required placeholder="e.g. Alex Vance" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="reg-email" class="block text-xs font-semibold text-ink mb-1.5">Email Address *</label>
                <input type="email" id="reg-email" name="email" autocomplete="email" spellcheck="false" required placeholder="alex@hospitality.com" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              </div>
              <div>
                <label for="reg-phone" class="block text-xs font-semibold text-ink mb-1.5">Phone Number</label>
                <x-phone-input id="reg-phone" name="phone" variant="canvas" autocomplete="tel-national" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="reg-username" class="block text-xs font-semibold text-ink mb-1.5">Username (Login ID) *</label>
                <input type="text" id="reg-username" name="username" minlength="3" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" required placeholder="alexvance" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              </div>
              <div>
                <label for="reg-cuisine" class="block text-xs font-semibold text-ink mb-1.5">Cuisine / Category</label>
                <input type="text" id="reg-cuisine" name="cuisine" placeholder="e.g. North Indian, Boutique Stay" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              @php
                $initRestMaxTables = (int) ($planLimits['RESTAURANT']['maxTables'] ?? 5);
                $initHotelMaxRooms = (int) ($planLimits['HOTEL']['maxRooms'] ?? 5);
              @endphp
              <div id="wrapper-counts">
                <div id="box-tables">
                  <label for="reg-table-count" id="label-reg-tables" class="block text-xs font-semibold text-ink mb-1.5">Initial Tables ({{ $initRestMaxTables > 0 ? 'Max ' . $initRestMaxTables : 'Unlimited' }})</label>
                  <input type="number" id="reg-table-count" name="tableCount" min="1" @if($initRestMaxTables > 0) max="{{ $initRestMaxTables }}" @endif value="{{ $initRestMaxTables > 0 ? min(5, $initRestMaxTables) : 5 }}" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
                </div>
                <div id="box-rooms" class="hidden">
                  <label for="reg-room-count" id="label-reg-rooms" class="block text-xs font-semibold text-ink mb-1.5">Initial Rooms ({{ $initHotelMaxRooms > 0 ? 'Max ' . $initHotelMaxRooms : 'Unlimited' }})</label>
                  <input type="number" id="reg-room-count" name="roomCount" min="1" @if($initHotelMaxRooms > 0) max="{{ $initHotelMaxRooms }}" @endif value="{{ $initHotelMaxRooms > 0 ? min(5, $initHotelMaxRooms) : 5 }}" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
                </div>
              </div>
              <div>
                <label for="reg-password" class="block text-xs font-semibold text-ink mb-1.5">Password * (Min 6 chars)</label>
                <div class="relative">
                  <input type="password" id="reg-password" name="password" minlength="6" autocomplete="new-password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
                  <button type="button" onclick="toggleRegPassword(this)" aria-pressed="false" aria-label="Show password" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded-lg text-inkMuted hover:text-ink transition-colors">
                    <i data-lucide="eye" id="reg-pass-eye" class="w-4 h-4"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- Venue Location & Address (Mandatory) -->
            <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 space-y-3 shadow-tray-inset">
              <div class="flex items-center gap-1.5 text-xs font-bold text-ink">
                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-brand-700"></i>
                <span>Physical Location &amp; Address *</span>
              </div>
              <div>
                <label for="reg-address" class="block text-[11px] font-semibold text-inkSecondary mb-1">Street Address *</label>
                <input type="text" id="reg-address" name="address" required autocomplete="street-address" placeholder="e.g. 104 Heritage Walk, Downtown" class="w-full px-3 py-2 rounded-xl bg-white border border-emerald-950/15 focus:border-brand-700 outline-none text-xs text-ink transition-all" />
              </div>
              <div>
                <label for="reg-maps" class="block text-[11px] font-semibold text-inkSecondary mb-1">Google Maps Link *</label>
                <input type="url" id="reg-maps" name="googleMapsLink" required spellcheck="false" placeholder="https://maps.google.com/?q=..." class="w-full px-3 py-2 rounded-xl bg-white border border-emerald-950/15 focus:border-brand-700 outline-none text-xs text-ink transition-all" />
              </div>
            </div>

            <!-- Brand Visuals: Logo & Store Image (Optional) -->
            <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 space-y-4 shadow-tray-inset">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 text-xs font-bold text-ink">
                  <i data-lucide="image" class="w-3.5 h-3.5 text-brand-700"></i>
                  <span>Brand Logo &amp; Store Image (Optional)</span>
                </div>
                <span class="text-[10px] text-inkMuted">Can be updated later</span>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <!-- Logo Upload / URL -->
                <div class="p-3 rounded-xl bg-white border border-emerald-950/10 space-y-2.5">
                  <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-ink">Venue Logo</span>
                    <button type="button" id="reg-logo-clear" onclick="clearRegImage('logo')" class="hidden text-[10px] font-bold text-red-600 hover:underline">Remove</button>
                  </div>
                  <div class="flex items-center gap-2.5">
                    <div class="w-12 h-12 rounded-xl bg-canvas border border-emerald-950/10 flex items-center justify-center overflow-hidden shrink-0">
                      <img id="reg-logo-preview" src="" alt="Logo preview" class="hidden w-full h-full object-cover">
                      <i data-lucide="store" id="reg-logo-placeholder" class="w-5 h-5 text-inkMuted"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                      <input type="file" id="reg-logo-file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden" onchange="previewRegFile(event, 'logo')">
                      <button type="button" onclick="document.getElementById('reg-logo-file').click()" class="w-full px-3 py-2 rounded-lg bg-canvas hover:bg-emerald-950/5 border border-emerald-950/15 text-[11px] font-semibold text-ink transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="upload-cloud" class="w-3.5 h-3.5 text-brand-700"></i>
                        <span>Upload Logo</span>
                      </button>
                    </div>
                  </div>
                  <input type="url" id="reg-logo-url" placeholder="Or paste logo image URL" oninput="previewRegUrl(this.value, 'logo')" class="w-full px-2.5 py-1.5 rounded-lg bg-canvas border border-emerald-950/15 focus:border-brand-700 outline-none text-[11px] text-ink" />
                </div>

                <!-- Store Image Upload / URL -->
                <div class="p-3 rounded-xl bg-white border border-emerald-950/10 space-y-2.5">
                  <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-ink">Store Image</span>
                    <button type="button" id="reg-store-clear" onclick="clearRegImage('store')" class="hidden text-[10px] font-bold text-red-600 hover:underline">Remove</button>
                  </div>
                  <div class="flex items-center gap-2.5">
                    <div class="w-16 h-12 rounded-xl bg-canvas border border-emerald-950/10 flex items-center justify-center overflow-hidden shrink-0">
                      <img id="reg-store-preview" src="" alt="Store preview" class="hidden w-full h-full object-cover">
                      <i data-lucide="camera" id="reg-store-placeholder" class="w-5 h-5 text-inkMuted"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                      <input type="file" id="reg-store-file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="previewRegFile(event, 'store')">
                      <button type="button" onclick="document.getElementById('reg-store-file').click()" class="w-full px-3 py-2 rounded-lg bg-canvas hover:bg-emerald-950/5 border border-emerald-950/15 text-[11px] font-semibold text-ink transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="upload-cloud" class="w-3.5 h-3.5 text-brand-700"></i>
                        <span>Upload Store Photo</span>
                      </button>
                    </div>
                  </div>
                  <input type="url" id="reg-store-url" placeholder="Or paste store image URL" oninput="previewRegUrl(this.value, 'store')" class="w-full px-2.5 py-1.5 rounded-lg bg-canvas border border-emerald-950/15 focus:border-brand-700 outline-none text-[11px] text-ink" />
                </div>
              </div>
            </div>

            <div id="register-error" role="status" aria-live="polite" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 hidden"></div>

            <label class="flex items-start gap-2.5 py-1 cursor-pointer select-none">
              <input type="checkbox" id="reg-accept-terms" required class="mt-0.5 w-4 h-4 rounded border-emerald-950/25 text-brand-700 focus:ring-brand-700 accent-[#034d37] shrink-0 cursor-pointer" />
              <span class="text-xs text-inkSecondary leading-relaxed">
                I agree to the
                <a href="/terms" target="_blank" rel="noopener" class="text-brand-700 font-semibold underline">Terms of Service</a>
                and
                <a href="/policy" target="_blank" rel="noopener" class="text-brand-700 font-semibold underline">Privacy Policy</a>.
              </span>
            </label>

            <button type="submit" id="register-btn" class="btn-brand w-full py-3.5 min-h-[46px] rounded-xl font-semibold text-sm flex items-center justify-center gap-2 cursor-pointer">
              <span>Create Account &amp; Setup Portal</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </form>
        </div>
      </div>

      <p class="text-center text-xs text-inkSecondary mt-6">
        Already registered?
        <a href="/auth/login" class="font-bold text-brand-700 hover:underline ml-1">Sign In &rarr;</a>
      </p>
    </div>
  </main>

  <div id="toast-stack" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none" aria-live="polite"></div>

  @php
    $effectivePlanLimits = $planLimits ?? [
      'RESTAURANT' => ['maxTables' => 5, 'maxRooms' => 0],
      'HOTEL' => ['maxTables' => 0, 'maxRooms' => 5],
      'BOTH' => ['maxTables' => 5, 'maxRooms' => 5],
    ];
  @endphp
  <script>
    let activeBizType = 'RESTAURANT';
    const FREE_PLAN_LIMITS = @json($effectivePlanLimits);

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) lucide.createIcons();
      const params = new URLSearchParams(window.location.search);
      const t = (params.get('type') || '').toUpperCase();
      if (['RESTAURANT', 'HOTEL', 'BOTH'].includes(t)) {
        selectBizType(t);
      } else {
        selectBizType(activeBizType);
      }
    });

    function showToast(title, message = '') {
      const stack = document.getElementById('toast-stack');
      if (!stack) return;
      const el = document.createElement('div');
      el.className = 'pointer-events-auto bg-brand-800 text-white px-4 py-3 rounded-xl shadow-layer-2 flex items-center gap-3 text-xs transform translate-y-3 opacity-0 transition-all duration-300 max-w-xs border border-white/10';
      el.innerHTML = `
        <span class="w-2 h-2 rounded-full bg-brand-500 shrink-0"></span>
        <div>
          <p class="font-semibold">${title}</p>
          ${message ? `<p class="text-emerald-100/80 text-[11px]">${message}</p>` : ''}
        </div>
      `;
      stack.appendChild(el);
      requestAnimationFrame(() => el.classList.remove('translate-y-3', 'opacity-0'));
      setTimeout(() => {
        el.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => el.remove(), 300);
      }, 3200);
    }

    function toggleRegPassword(btn) {
      const input = document.getElementById('reg-password');
      const icon = document.getElementById('reg-pass-eye');
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      if (btn) {
        btn.setAttribute('aria-pressed', String(isHidden));
        btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
      }
      icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
      if (window.lucide) lucide.createIcons();
    }

    function selectBizType(t) {
      activeBizType = t;
      document.getElementById('reg-biz-type').value = t;

      ['RESTAURANT', 'HOTEL', 'BOTH'].forEach(k => {
        const btn = document.getElementById(`biz-btn-${k}`);
        if (k === t) {
          btn.className = 'p-3 rounded-xl border border-brand-700 bg-brand-700 text-white text-center shadow-micro transition-all cursor-pointer';
        } else {
          btn.className = 'p-3 rounded-xl border border-emerald-950/15 bg-canvas text-inkSecondary hover:border-brand-600 hover:text-ink text-center transition-all cursor-pointer';
        }
      });

      const labelVenue = document.getElementById('label-venue-name');
      const boxTables = document.getElementById('box-tables');
      const boxRooms = document.getElementById('box-rooms');
      const labelTables = document.getElementById('label-reg-tables');
      const labelRooms = document.getElementById('label-reg-rooms');
      const inputTables = document.getElementById('reg-table-count');
      const inputRooms = document.getElementById('reg-room-count');

      const lim = FREE_PLAN_LIMITS[t] || { maxTables: 5, maxRooms: 5 };
      if (labelTables) {
        labelTables.textContent = `Initial Tables (${lim.maxTables > 0 ? 'Max ' + lim.maxTables : 'Unlimited'})`;
      }
      if (inputTables) {
        if (lim.maxTables > 0) {
          inputTables.max = String(lim.maxTables);
          if (parseInt(inputTables.value || '0', 10) > lim.maxTables) inputTables.value = String(lim.maxTables);
        } else {
          inputTables.removeAttribute('max');
        }
      }
      if (labelRooms) {
        labelRooms.textContent = `Initial Rooms (${lim.maxRooms > 0 ? 'Max ' + lim.maxRooms : 'Unlimited'})`;
      }
      if (inputRooms) {
        if (lim.maxRooms > 0) {
          inputRooms.max = String(lim.maxRooms);
          if (parseInt(inputRooms.value || '0', 10) > lim.maxRooms) inputRooms.value = String(lim.maxRooms);
        } else {
          inputRooms.removeAttribute('max');
        }
      }

      if (t === 'HOTEL') {
        labelVenue.textContent = 'Hotel / Resort Name *';
        boxTables.classList.add('hidden');
        boxRooms.classList.remove('hidden');
      } else if (t === 'RESTAURANT') {
        labelVenue.textContent = 'Restaurant / Cafe Name *';
        boxTables.classList.remove('hidden');
        boxRooms.classList.add('hidden');
      } else {
        labelVenue.textContent = 'Hotel & Restaurant Name *';
        boxTables.classList.remove('hidden');
        boxRooms.classList.remove('hidden');
      }
    }

    const preparedRegFiles = { logo: null, store: null };

    async function prepareRegImageForUpload(file, kind) {
      const isSvg = file.type === 'image/svg+xml' || /\.svg$/i.test(file.name || '');
      const isGif = file.type === 'image/gif' || /\.gif$/i.test(file.name || '');
      const maxDirectBytes = 1500 * 1024;
      if (isGif) {
        if (file.size > maxDirectBytes) throw new Error('GIF exceeds 1.5MB. Please pick a smaller image.');
        return file;
      }
      if (!isSvg && file.size <= maxDirectBytes) return file;

      return await new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Could not read the image file.'));
        reader.onload = () => {
          const img = new Image();
          img.onerror = () => reject(new Error('Could not process this image. Please use PNG, JPG, or WebP.'));
          img.onload = () => {
            const maxDim = kind === 'logo' ? 800 : 1600;
            let width = img.naturalWidth || img.width || 512;
            let height = img.naturalHeight || img.height || 512;
            if (isSvg && width < 512 && height < 512) {
              const s = 512 / Math.max(width, height);
              width = Math.round(width * s);
              height = Math.round(height * s);
            }
            if (width > maxDim || height > maxDim) {
              const r = Math.min(maxDim / width, maxDim / height);
              width = Math.max(1, Math.round(width * r));
              height = Math.max(1, Math.round(height * r));
            }
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            canvas.getContext('2d').drawImage(img, 0, 0, width, height);
            const targetMime = (kind === 'logo' && (isSvg || file.type === 'image/png' || file.type === 'image/webp'))
              ? 'image/png' : (file.type === 'image/png' ? 'image/webp' : 'image/jpeg');
            const ext = targetMime === 'image/png' ? 'png' : (targetMime === 'image/webp' ? 'webp' : 'jpg');
            const finalize = (blob) => {
              if (!blob) return reject(new Error('Failed to optimize image.'));
              resolve(new File([blob], `${(file.name || kind).replace(/\.[^.]+$/, '')}.${ext}`, { type: targetMime }));
            };
            canvas.toBlob((blob) => {
              if (blob && blob.size > maxDirectBytes && targetMime !== 'image/jpeg') {
                canvas.toBlob(finalize, 'image/jpeg', 0.82);
              } else {
                finalize(blob);
              }
            }, targetMime, targetMime === 'image/png' ? 1.0 : 0.85);
          };
          img.src = reader.result;
        };
        reader.readAsDataURL(file);
      });
    }

    async function previewRegFile(event, kind) {
      const file = event.target?.files?.[0];
      if (!file) return;
      const errDiv = document.getElementById('register-error');
      try {
        const prepared = await prepareRegImageForUpload(file, kind);
        preparedRegFiles[kind] = prepared;
        const reader = new FileReader();
        reader.onload = (ev) => {
          setRegPreview(kind, ev.target.result);
          const urlInput = document.getElementById(`reg-${kind}-url`);
          if (urlInput) urlInput.value = '';
        };
        reader.readAsDataURL(prepared);
        if (errDiv) errDiv.classList.add('hidden');
      } catch (err) {
        clearRegImage(kind);
        if (errDiv) {
          errDiv.textContent = err?.message || 'Selected image could not be processed.';
          errDiv.classList.remove('hidden');
        }
      }
    }

    function previewRegUrl(val, kind) {
      const trimmed = (val || '').trim();
      if (trimmed) {
        const fileInput = document.getElementById(`reg-${kind}-file`);
        if (fileInput) fileInput.value = '';
        preparedRegFiles[kind] = null;
        setRegPreview(kind, trimmed);
      } else {
        clearRegImage(kind);
      }
    }

    function setRegPreview(kind, src) {
      const img = document.getElementById(`reg-${kind}-preview`);
      const ph = document.getElementById(`reg-${kind}-placeholder`);
      const clr = document.getElementById(`reg-${kind}-clear`);
      if (img && src) {
        img.src = src;
        img.classList.remove('hidden');
      }
      if (ph) ph.classList.add('hidden');
      if (clr) clr.classList.remove('hidden');
    }

    function clearRegImage(kind) {
      const fileInput = document.getElementById(`reg-${kind}-file`);
      const urlInput = document.getElementById(`reg-${kind}-url`);
      const img = document.getElementById(`reg-${kind}-preview`);
      const ph = document.getElementById(`reg-${kind}-placeholder`);
      const clr = document.getElementById(`reg-${kind}-clear`);
      if (fileInput) fileInput.value = '';
      if (urlInput) urlInput.value = '';
      if (img) {
        img.src = '';
        img.classList.add('hidden');
      }
      if (ph) ph.classList.remove('hidden');
      if (clr) clr.classList.add('hidden');
    }

    async function handleRegister(e) {
      e.preventDefault();
      const btn = document.getElementById('register-btn');
      const errDiv = document.getElementById('register-error');

      const formData = new FormData();
      formData.append('restaurantName', document.getElementById('reg-rest-name').value.trim());
      formData.append('ownerName', document.getElementById('reg-owner-name').value.trim());
      formData.append('email', document.getElementById('reg-email').value.trim());
      const phoneVal = window.vyoraGetPhoneValue('reg-phone');
      if (phoneVal) formData.append('phone', phoneVal);
      formData.append('username', document.getElementById('reg-username').value.trim());
      formData.append('password', document.getElementById('reg-password').value);
      const cuisineVal = document.getElementById('reg-cuisine')?.value.trim();
      if (cuisineVal) formData.append('cuisine', cuisineVal);
      formData.append('address', document.getElementById('reg-address').value.trim());
      formData.append('googleMapsLink', document.getElementById('reg-maps').value.trim());
      formData.append('businessType', activeBizType);
      formData.append('tableCount', String(activeBizType === 'HOTEL' ? 0 : parseInt(document.getElementById('reg-table-count').value || 5, 10)));
      formData.append('roomCount', String(activeBizType === 'RESTAURANT' ? 0 : parseInt(document.getElementById('reg-room-count').value || 5, 10)));

      const logoFile = preparedRegFiles.logo || document.getElementById('reg-logo-file')?.files?.[0];
      const logoUrl = document.getElementById('reg-logo-url')?.value.trim();
      if (logoFile) formData.append('logoFile', logoFile);
      else if (logoUrl) formData.append('logoUrl', logoUrl);

      const storeFile = preparedRegFiles.store || document.getElementById('reg-store-file')?.files?.[0];
      const storeUrl = document.getElementById('reg-store-url')?.value.trim();
      if (storeFile) formData.append('storeImageFile', storeFile);
      else if (storeUrl) formData.append('coverImageUrl', storeUrl);

      btn.disabled = true;
      btn.innerHTML = '<svg class="w-4 h-4 animate-spin inline mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg> Setting up your portal...';
      errDiv.classList.add('hidden');

      try {
        const res = await fetch('/api/auth/register', {
          method: 'POST',
          headers: { 'Accept': 'application/json' },
          body: formData,
        });
        const data = await res.json();

        if (data.success) {
          showToast('Registration complete!', 'Redirecting you to sign in...');
          setTimeout(() => {
            window.location.href = '/auth/login';
          }, 1100);
        } else {
          const firstFieldErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
          errDiv.textContent = firstFieldErr || data.error?.message || data.message || 'Registration failed. Please review your input.';
          errDiv.classList.remove('hidden');
        }
      } catch (err) {
        errDiv.textContent = 'Server connection error. Please try again.';
        errDiv.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Create Account &amp; Setup Portal</span><i data-lucide="arrow-right" class="w-4 h-4"></i>';
        if (window.lucide) lucide.createIcons();
      }
    }
  </script>
</body>
</html>
