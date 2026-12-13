<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $settings['platform_name'] }} — {{ $settings['tagline'] ?: 'Hotel & Restaurant Management Software' }}</title>
  <meta name="description" content="Manage room bookings, check-ins, room cleaning, QR menus, kitchen KDS, and partner restaurant tie-ups from one unified hospitality OS." />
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
              mint: {
                50: '#ECFDF5',
                100: '#D1FAE5',
                200: '#A7F3D0',
                600: '#059669',
                700: '#047857',
              },
              amberSoft: '#FFFBEB',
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
              'layer-brand': '0 0 0 1px rgba(6, 78, 59, 0.28), 0 6px 20px -4px rgba(6, 78, 59, 0.16)',
              'btn-primary': '0 1px 2px rgba(6, 40, 30, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.22)',
              'btn-secondary': '0 1px 2px rgba(6, 40, 30, 0.05), inset 0 1px 0 rgba(255, 255, 255, 0.90)',
              'tray-inset': 'inset 0 1px 2px rgba(6, 40, 30, 0.05)',
            }
          }
        }
      };
    </script>
  @endif

  <!-- Modern SaaS Typography: Plus Jakarta Sans (Display) + Inter (UI) + JetBrains Mono (Data) -->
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

    /* Subtle architectural dot grid for 2D SaaS precision */
    .saas-grid {
      background-image: radial-gradient(rgba(6, 78, 59, 0.08) 1px, transparent 1px);
      background-size: 22px 22px;
    }

    /* 2D Recessed Outer Tray -> Elevated White Sheet Layering */
    .ui-tray {
      background-color: #EBF1EE;
      border: 1px solid rgba(6, 40, 30, 0.06);
      box-shadow: inset 0 1px 2px rgba(6, 40, 30, 0.04);
    }

    .ui-sheet {
      background-color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(6, 40, 30, 0.06), 0 1px 2px rgba(6, 40, 30, 0.04), 0 6px 16px -4px rgba(6, 40, 30, 0.05);
      transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                  box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ui-sheet-hover:hover {
      transform: translateY(-2.5px);
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 0.20), 0 4px 8px rgba(6, 40, 30, 0.04), 0 16px 32px -8px rgba(6, 78, 59, 0.12);
    }

    /* Tactile 2D SaaS Buttons with Signature Forest Emerald & Micro-Shadow */
    .btn-brand {
      background: linear-gradient(180deg, #067A59 0%, #064E3B 100%);
      color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 0.95), 0 2px 5px rgba(6, 78, 59, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, filter 0.2s ease;
    }
    .btn-brand:hover {
      filter: brightness(1.06);
      transform: translateY(-1px);
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 1), 0 6px 16px -3px rgba(6, 78, 59, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.28);
    }
    .btn-brand:active {
      transform: translateY(0.5px) scale(0.98);
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 1), 0 1px 2px rgba(6, 78, 59, 0.2);
    }

    .btn-ink {
      background: linear-gradient(180deg, #163027 0%, #0F1C18 100%);
      color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(15, 28, 24, 0.95), 0 2px 5px rgba(15, 28, 24, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.16);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, filter 0.2s ease;
    }
    .btn-ink:hover {
      filter: brightness(1.08);
      transform: translateY(-1px);
      box-shadow: 0 0 0 1px rgba(15, 28, 24, 1), 0 6px 14px -3px rgba(15, 28, 24, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
    }
    .btn-ink:active {
      transform: translateY(0.5px) scale(0.98);
    }

    .btn-surface {
      background: linear-gradient(180deg, #FFFFFF 0%, #F8FAF9 100%);
      color: #0F1C18;
      box-shadow: 0 0 0 1px rgba(6, 40, 30, 0.10), 0 1px 2px rgba(6, 40, 30, 0.05), inset 0 1px 0 rgba(255, 255, 255, 1);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, background 0.2s ease;
    }
    .btn-surface:hover {
      background: #FFFFFF;
      transform: translateY(-1px);
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 0.20), 0 4px 10px -2px rgba(6, 40, 30, 0.08), inset 0 1px 0 rgba(255, 255, 255, 1);
    }
    .btn-surface:active {
      transform: translateY(0.5px) scale(0.98);
    }

    /* Smooth 2D framed photo zoom */
    @media (prefers-reduced-motion: no-preference) {
      .photo-zoom {
        transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
      }
      .group:hover .photo-zoom {
        transform: scale(1.04);
      }
    }

    /* Softly blended hospitality imagery behind 2D dashboard showcase */
    .hero-photo-blend {
      mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.28) 0%, rgba(0, 0, 0, 0.08) 55%, transparent 100%);
      -webkit-mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.28) 0%, rgba(0, 0, 0, 0.08) 55%, transparent 100%);
    }

    /* Elevated Deep Forest Emerald Flagship Pricing Card */
    .pricing-featured {
      background: linear-gradient(180deg, #065F46 0%, #054735 55%, #043427 100%);
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 0.9), 0 10px 28px -6px rgba(4, 52, 39, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.16);
      transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .pricing-featured:hover {
      transform: translateY(-3px);
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 1), 0 20px 40px -10px rgba(4, 52, 39, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.22);
    }

    /* Arrow glide micro-interaction */
    .arrow-glide {
      transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .group:hover .arrow-glide {
      transform: translateX(3px);
    }

    /* Opt-in Scroll reveal respecting prefers-reduced-motion */
    @media (prefers-reduced-motion: no-preference) {
      .reveal {
        opacity: 0;
        transform: translateY(16px);
        transition: opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1),
                    transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
      }
      .reveal.visible {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Accessible Focus Ring */
    :is(a, button, input, select, textarea):focus-visible {
      outline: 2px solid #065F46;
      outline-offset: 2px;
    }

    /* Native Modal Dialog Containment */
    dialog#vyora-modal {
      margin: auto;
      padding: 0;
      border: 0;
      background: transparent;
      max-width: min(100dvw - 2rem, 28rem);
      width: 100%;
      overflow: visible;
    }
    dialog#vyora-modal:modal {
      overscroll-behavior: contain;
    }
    dialog#vyora-modal::backdrop {
      background: rgba(15, 28, 24, 0.42);
      backdrop-filter: blur(4px);
      overflow: hidden;
      overscroll-behavior: contain;
    }

    /* Mobile Navigation Popover */
    .mobile-menu-trigger {
      anchor-name: --mobile-menu-btn;
    }
    #mobile-nav-popover {
      position: fixed;
      inset: auto;
      inset-block-start: 4.5rem;
      inset-block-start: anchor(--mobile-menu-btn bottom);
      inset-inline-end: 1rem;
      inline-size: min(86dvw, 22rem);
      max-inline-size: calc(100dvw - 2rem);
      max-block-size: calc(100dvh - 5.5rem);
      margin-block-start: 0.5rem;
      overflow: auto;
    }
    @supports not selector(:popover-open) {
      [popover]:not(.\:popover-open) {
        display: none;
      }
    }
    [popover]:is(:popover-open, .\:popover-open) {
      display: block;
    }

    /* Subtle scrollbar */
    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: #F6F9F7; }
    ::-webkit-scrollbar-thumb { background: #B8C9C2; border-radius: 999px; }
    ::-webkit-scrollbar-thumb:hover { background: #065F46; }
  </style>
</head>

<body class="selection:bg-brand-700 selection:text-white">

  <!-- ========================================================= -->
  <!-- STICKY HEADER NAVBAR (MATCHING THEME & EXISTING NAV)      -->
  <!-- ========================================================= -->
  <header class="sticky top-0 z-40 bg-canvas/90 backdrop-blur-md border-b border-emerald-950/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
      <!-- Brand Logo -->
      <a href="/" class="flex items-center gap-2.5 shrink-0 group">
        <x-vyora-logo size="md" class="group-hover:scale-[1.03] transition-transform" />
        <div class="flex items-center gap-2">
          <span class="font-display font-extrabold text-xl tracking-[-0.03em] text-ink">{{ $settings['platform_name'] }}</span>
          <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 font-mono text-[10px] font-semibold border border-brand-200/80">OS</span>
        </div>
      </a>

      <!-- Primary Desktop Navigation -->
      <nav class="hidden md:flex items-center gap-6 lg:gap-7 text-[13px] font-medium text-inkSecondary" aria-label="Primary">
        <a href="#platform" class="hover:text-ink transition-colors whitespace-nowrap">Features</a>
        <a href="#who-connects" class="hover:text-ink transition-colors whitespace-nowrap">Partners</a>
        <a href="#why-vyora" class="hover:text-ink transition-colors whitespace-nowrap">Why {{ $settings['platform_name'] }}</a>
        <a href="/takeaway" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white/80 hover:bg-white text-ink font-semibold border border-emerald-950/10 shadow-micro transition-all whitespace-nowrap">
          <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-brand-700"></i>
          <span>Takeaway</span>
          @if($liveStats['takeaway_venues'] > 0)
            <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 font-mono text-[10px] font-bold">{{ $liveStats['takeaway_venues'] }}</span>
          @endif
        </a>
        <a href="#pricing" class="hover:text-ink transition-colors whitespace-nowrap">Pricing</a>
      </nav>

      <!-- Header Right Actions + Mobile Menu Trigger -->
      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <!-- Mobile Topbar Takeaway Shortcut (Shown below md; hidden on md+ where primary nav displays it) -->
        <a href="/takeaway" class="md:hidden inline-flex items-center gap-1.5 px-3 py-2 min-h-[44px] rounded-xl bg-white hover:bg-brand-50 text-ink font-semibold text-xs border border-emerald-950/15 shadow-micro transition-colors whitespace-nowrap">
          <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-brand-700 shrink-0"></i>
          <span>Takeaway</span>
          @if($liveStats['takeaway_venues'] > 0)
            <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 font-mono text-[10px] font-bold">{{ $liveStats['takeaway_venues'] }}</span>
          @endif
        </a>

        <div id="header-guest-actions" class="hidden sm:flex items-center gap-2.5">
          <a href="/auth/login" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px] inline-flex items-center justify-center">
            Sign In
          </a>
          @if($settings['allow_self_registration'])
            <a href="/auth/register" class="btn-brand px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px] inline-flex items-center justify-center gap-1.5 group">
              <span>Get Started</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5 arrow-glide"></i>
            </a>
          @endif
        </div>

        <div id="header-auth-actions" class="hidden items-center gap-2.5">
          <a id="header-dashboard-link" href="/dashboard" class="btn-brand px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px] inline-flex items-center justify-center gap-1.5 group">
            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
            <span>Open Dashboard</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 arrow-glide"></i>
          </a>
        </div>

        <!-- Mobile Menu Button -->
        <button
          type="button"
          popovertarget="mobile-nav-popover"
          popovertargetaction="toggle"
          aria-controls="mobile-nav-popover"
          aria-label="Open navigation menu"
          class="md:hidden mobile-menu-trigger btn-surface w-11 h-11 rounded-xl inline-flex items-center justify-center text-ink"
        >
          <i data-lucide="menu" class="w-5 h-5" aria-hidden="true"></i>
        </button>

        <!-- Mobile Navigation Popover -->
        <div id="mobile-nav-popover" popover="auto" class="ui-tray rounded-2xl p-1.5 shadow-layer-2">
          <nav aria-label="Mobile Navigation" class="bg-white rounded-[14px] p-3 space-y-1">
            <a href="#platform" onclick="closeMobilePopover()" class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium text-ink hover:bg-canvas transition-colors">
              <span>Features</span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-inkMuted"></i>
            </a>
            <a href="#who-connects" onclick="closeMobilePopover()" class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium text-ink hover:bg-canvas transition-colors">
              <span>Partners &amp; Venues</span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-inkMuted"></i>
            </a>
            <a href="#why-vyora" onclick="closeMobilePopover()" class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium text-ink hover:bg-canvas transition-colors">
              <span>Why {{ $settings['platform_name'] }}</span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-inkMuted"></i>
            </a>
            <a href="#pricing" onclick="closeMobilePopover()" class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium text-ink hover:bg-canvas transition-colors">
              <span>Pricing</span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-inkMuted"></i>
            </a>
            <div class="pt-2 mt-2 border-t border-emerald-950/10 grid grid-cols-2 gap-2" id="mobile-guest-actions">
              <a href="/auth/login" class="btn-surface py-2.5 min-h-[44px] rounded-xl text-xs font-semibold flex items-center justify-center">Sign In</a>
              @if($settings['allow_self_registration'])
                <a href="/auth/register" class="btn-brand py-2.5 min-h-[44px] rounded-xl text-xs font-semibold flex items-center justify-center">Get Started</a>
              @endif
            </div>
            <div class="pt-2 mt-2 border-t border-emerald-950/10 hidden" id="mobile-auth-actions">
              <a id="mobile-dashboard-link" href="/dashboard" class="btn-brand w-full py-2.5 min-h-[44px] rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5">
                <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                <span>Open Dashboard</span>
              </a>
            </div>
          </nav>
        </div>
      </div>
    </div>
  </header>

  <!-- ========================================================= -->
  <!-- HERO: SPLIT SAAS LAYOUT (TEXT LEFT + LAYERED UI RIGHT)    -->
  <!-- ========================================================= -->
  <section id="top" class="relative pt-10 pb-16 sm:pt-14 lg:pt-16 lg:pb-24 px-4 sm:px-6 lg:px-8 saas-grid border-b border-emerald-950/10">
    <div class="max-w-7xl mx-auto">

      <!-- Split Hero Grid: Left Copy + Right Blended Desktop & Mobile Showcase -->
      <div class="grid lg:grid-cols-12 gap-10 lg:gap-10 xl:gap-12 items-center">

        <!-- LEFT COLUMN: Positioning Copy & CTAs -->
        <div class="lg:col-span-5 text-left">
          <!-- Layered Badge -->
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white shadow-layer-1 text-xs font-medium text-brand-700 mb-6">
            <span class="flex h-2 w-2 rounded-full bg-brand-500"></span>
            <span>{{ $settings['tagline'] ?: 'All-in-One Hotel & Restaurant Software' }}</span>
          </div>

          <h1 class="font-display font-extrabold text-[36px] sm:text-[46px] lg:text-[48px] xl:text-[54px] leading-[1.07] tracking-[-0.035em] text-ink">
            The smarter way to run your
            <span class="text-brand-700">hotel &amp; restaurant.</span>
          </h1>

          <p class="mt-5 text-[15px] sm:text-[16px] text-inkSecondary leading-relaxed max-w-xl">
            Manage room bookings, check-ins, room cleaning, QR menus, and kitchen orders from one simple dashboard. Don't have a hotel kitchen? <strong class="text-ink font-semibold">Tie up with nearby restaurants</strong> so your guests can still order fresh food straight to their room.
          </p>

          <!-- Primary & Secondary Tactile Buttons -->
          <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            @if($settings['allow_self_registration'])
              <button type="button" onclick="openModal('connect')" class="btn-brand px-6 py-3.5 min-h-[46px] rounded-xl text-sm font-semibold flex items-center justify-center gap-2 group">
                <span>Register Your Property</span>
                <i data-lucide="arrow-right" class="w-4 h-4 arrow-glide"></i>
              </button>
            @else
              <a href="/auth/login" class="btn-brand px-6 py-3.5 min-h-[46px] rounded-xl text-sm font-semibold flex items-center justify-center gap-2 group">
                <span>Partner Login</span>
                <i data-lucide="arrow-right" class="w-4 h-4 arrow-glide"></i>
              </a>
            @endif
            <a href="#pricing" class="btn-surface px-6 py-3.5 min-h-[46px] rounded-xl text-sm font-semibold flex items-center justify-center gap-2">
              <span>See Pricing</span>
            </a>
          </div>

          <!-- Compact Capability Highlights (Backed by Live DB Counts) -->
          <div class="mt-7 pt-6 border-t border-emerald-950/10 grid grid-cols-3 gap-3">
            <div>
              <p class="font-display font-bold text-sm text-ink">Hotel Manager</p>
              <p class="text-[11px] text-inkMuted mt-0.5">{{ $liveStats['total_rooms'] }} active rooms</p>
            </div>
            <div>
              <p class="font-display font-bold text-sm text-ink">Partner Tie-Ups</p>
              <p class="text-[11px] text-inkMuted mt-0.5">No-kitchen dining</p>
            </div>
            <div>
              <p class="font-display font-bold text-sm text-ink">Live Kitchen</p>
              <p class="text-[11px] text-inkMuted mt-0.5">{{ $liveStats['total_orders'] }} orders synced</p>
            </div>
          </div>
        </div>

        <!-- RIGHT COLUMN: 2D Layered Desktop Dashboard + Mobile QR App (Live DB Data) -->
        <div class="lg:col-span-7 relative reveal">
          <!-- Recessed Outer 2D Tray with Blended Atmospheric Backdrop -->
          <div class="ui-tray rounded-[26px] p-2.5 sm:p-3.5 relative overflow-hidden lg:overflow-visible">
            <!-- Blended Ambient Hotel & Dining Backdrop -->
            <div class="absolute inset-0 rounded-[26px] overflow-hidden pointer-events-none">
              <img
                src="{{ asset('images/landing/hero-hotel-suite.jpg') }}"
                alt=""
                aria-hidden="true"
                decoding="async"
                class="hero-photo-blend w-full h-full object-cover opacity-80"
              />
            </div>

            <!-- DESKTOP SAAS DASHBOARD WINDOW -->
            <div class="relative z-10 bg-white/95 backdrop-blur-md rounded-[18px] shadow-layer-2 overflow-hidden border border-white/80">
              <!-- Desktop Window Chrome -->
              <div class="px-4 py-2.5 bg-canvas/95 border-b border-emerald-950/10 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                  <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-900/20"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-900/20"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-900/20"></span>
                  </div>
                  <div class="h-3.5 w-px bg-emerald-950/10"></div>
                  <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-white border border-emerald-950/10 shadow-micro">
                    <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
                    <span class="font-mono text-[10px] font-medium text-ink">vyora.app / {{ $showcaseHotel?->username ?? 'grandhorizon' }}</span>
                  </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 font-mono text-[9px] font-semibold border border-brand-200/80">
                  <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span> LIVE DB SYNC
                </span>
              </div>

              <!-- Compact Workspace Navigation Bar -->
              <div class="px-4 py-2 bg-white border-b border-emerald-950/10 flex items-center justify-between gap-2 overflow-x-auto">
                <div class="flex items-center gap-1.5 shrink-0">
                  <span class="px-2.5 py-1 rounded-lg bg-brand-700 text-white text-[11px] font-semibold flex items-center gap-1.5 shadow-micro">
                    <i data-lucide="layout-grid" class="w-3 h-3 text-brand-200"></i> Dashboard
                  </span>
                  <span class="px-2.5 py-1 rounded-lg text-inkSecondary text-[11px] font-medium flex items-center gap-1.5">
                    <i data-lucide="bed-double" class="w-3 h-3 text-inkMuted"></i> Rooms
                  </span>
                  <span class="px-2.5 py-1 rounded-lg text-inkSecondary text-[11px] font-medium flex items-center gap-1.5">
                    <i data-lucide="chef-hat" class="w-3 h-3 text-inkMuted"></i> Kitchen
                  </span>
                  <span class="hidden sm:inline-flex px-2.5 py-1 rounded-lg text-inkSecondary text-[11px] font-medium items-center gap-1.5">
                    <i data-lucide="network" class="w-3 h-3 text-inkMuted"></i> Partners
                  </span>
                </div>
                <div class="hidden sm:flex items-center gap-2 shrink-0">
                  <img
                    src="{{ $showcaseHotel?->logo_url ?: asset('images/landing/guest-qr-resort.jpg') }}"
                    alt="{{ $showcaseHotel?->restaurant_name ?? 'Grand Horizon Hotel & Suites' }}"
                    class="w-5 h-5 rounded-md object-cover"
                  />
                  <span class="text-[11px] font-semibold text-ink">{{ $showcaseHotel?->restaurant_name ?? 'Grand Horizon Hotel & Suites' }}</span>
                </div>
              </div>

              <!-- Main Desktop Workspace Body -->
              <div class="p-4 sm:p-5 bg-canvas/45 space-y-3.5">
                <!-- Top KPI Row (Real DB Metrics) -->
                <div class="grid grid-cols-3 gap-2.5">
                  <div class="bg-white rounded-xl p-3 border border-emerald-950/10 shadow-micro">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-[9px] uppercase text-inkMuted">Occupancy</span>
                      <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 font-mono text-[9px] font-semibold">{{ $liveStats['hotels_count'] }} {{ $liveStats['hotels_count'] === 1 ? 'Hotel' : 'Hotels' }}</span>
                    </div>
                    <p class="font-display font-extrabold text-lg sm:text-xl text-ink mt-1">{{ $liveStats['occupancy_percent'] }}%</p>
                    <p class="text-[10px] text-inkMuted">{{ $liveStats['showcase_occupied_rooms'] }} / {{ $liveStats['showcase_total_rooms'] }} rooms</p>
                  </div>
                  <div class="bg-white rounded-xl p-3 border border-emerald-950/10 shadow-micro">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-[9px] uppercase text-inkMuted">Live Orders</span>
                      <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                    </div>
                    <p class="font-display font-extrabold text-lg sm:text-xl text-brand-700 mt-1">{{ $liveStats['active_orders'] }}</p>
                    <p class="text-[10px] text-inkMuted">Avg {{ $liveStats['avg_prep_time'] }} min prep</p>
                  </div>
                  <div class="bg-white rounded-xl p-3 border border-emerald-950/10 shadow-micro">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-[9px] uppercase text-inkMuted">{{ $liveStats['revenue_label'] }}</span>
                      <i data-lucide="trending-up" class="w-3 h-3 text-brand-600"></i>
                    </div>
                    <p class="font-display font-extrabold text-lg sm:text-xl text-ink mt-1">{{ $liveStats['display_revenue'] }}</p>
                    <p class="text-[10px] text-inkMuted">Rooms + Food</p>
                  </div>
                </div>

                <!-- Lower Section (Leaves clean right space on lg+ for floating Mobile Mockup) -->
                <div class="lg:pr-44 space-y-3">
                  <!-- Blended Luxury Suite + Live Room Board -->
                  <div class="bg-white rounded-2xl border border-emerald-950/10 shadow-micro overflow-hidden">
                    <div class="relative h-24 sm:h-28 overflow-hidden border-b border-emerald-950/10">
                      <img
                        src="{{ asset('images/landing/hero-hotel-suite.jpg') }}"
                        alt="Luxury Hotel Room Overview"
                        fetchpriority="high"
                        decoding="async"
                        class="w-full h-full object-cover"
                      />
                      <div class="absolute inset-0 bg-gradient-to-r from-brand-900/90 via-brand-900/50 to-transparent p-3.5 flex flex-col justify-between">
                        <span class="inline-flex self-start items-center gap-1.5 px-2 py-0.5 rounded-md bg-white/15 backdrop-blur-md text-white font-mono text-[9px] font-semibold">
                          LIVE ROOM STATUS
                        </span>
                        <div>
                          <p class="font-display font-bold text-sm text-white">Reception &amp; Housekeeping Sync</p>
                          <p class="text-[10px] text-emerald-100/85">Bookings, room cleaning &amp; food orders in one view</p>
                        </div>
                      </div>
                    </div>

                    <div class="p-3 grid grid-cols-3 gap-2">
                      @forelse($previewRooms as $room)
                        @if($room['status'] === 'cleaning')
                          <div class="p-2 rounded-xl bg-amberSoft border border-amber-200/80">
                            <div class="flex items-center justify-between mb-0.5">
                              <span class="font-mono text-[10px] font-semibold text-amber-800">{{ $room['number'] }}</span>
                              <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            </div>
                            <p class="text-[10px] font-semibold text-ink truncate">{{ $room['label'] }}</p>
                            <p class="text-[9px] text-amber-700 truncate">{{ $room['sub'] }}</p>
                          </div>
                        @elseif($room['status'] === 'available')
                          <div class="p-2 rounded-xl bg-brand-50 border border-brand-200/80">
                            <div class="flex items-center justify-between mb-0.5">
                              <span class="font-mono text-[10px] font-semibold text-brand-700">{{ $room['number'] }}</span>
                              <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
                            </div>
                            <p class="text-[10px] font-semibold text-ink truncate">{{ $room['label'] }}</p>
                            <p class="text-[9px] text-brand-700 truncate">{{ $room['sub'] }}</p>
                          </div>
                        @elseif($room['status'] === 'maintenance')
                          <div class="p-2 rounded-xl bg-red-50 border border-red-200/80">
                            <div class="flex items-center justify-between mb-0.5">
                              <span class="font-mono text-[10px] font-semibold text-red-700">{{ $room['number'] }}</span>
                              <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                            </div>
                            <p class="text-[10px] font-semibold text-ink truncate">{{ $room['label'] }}</p>
                            <p class="text-[9px] text-red-700 truncate">{{ $room['sub'] }}</p>
                          </div>
                        @else
                          <div class="p-2 rounded-xl bg-canvas border border-emerald-950/10">
                            <div class="flex items-center justify-between mb-0.5">
                              <span class="font-mono text-[10px] font-semibold text-ink">{{ $room['number'] }}</span>
                              <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
                            </div>
                            <p class="text-[10px] font-semibold text-ink truncate">{{ $room['label'] }}</p>
                            <p class="text-[9px] text-inkMuted truncate">{{ $room['sub'] }}</p>
                          </div>
                        @endif
                      @empty
                        <div class="col-span-3 p-2 rounded-xl bg-canvas border border-emerald-950/10 text-center text-[10px] text-inkMuted">
                          Add rooms in Hotel PMS to see live room status here
                        </div>
                      @endforelse
                    </div>
                  </div>

                  <!-- Compact Live KDS & Partner Ticket Bar (Real Latest DB Order) -->
                  <div class="bg-white rounded-xl p-2.5 border border-emerald-950/10 shadow-micro flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center shrink-0">
                        <i data-lucide="network" class="w-3.5 h-3.5"></i>
                      </span>
                      <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-ink truncate">{{ $latestOrderInfo['headline'] ?? 'No active orders yet' }}</p>
                        <p class="text-[9px] text-inkMuted truncate">{{ $latestOrderInfo['subline'] ?? 'Orders from rooms & tables appear here in real time' }}</p>
                      </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 font-mono text-[9px] font-semibold border border-brand-200/70">{{ $latestOrderInfo['status'] ?? 'Ready' }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- OVERLAPPING MOBILE GUEST QR APP (Crisp Layered Phone Mockup with Real Dish) -->
            <div class="relative z-20 mt-4 lg:mt-0 lg:absolute lg:-bottom-6 lg:-right-2 xl:-right-4 w-full max-w-[270px] lg:w-[218px] xl:w-[232px] mx-auto">
              <div class="rounded-[28px] bg-ink p-1.5 shadow-layer-2 border border-emerald-950/20">
                <div class="bg-white rounded-[22px] overflow-hidden">
                  <!-- Phone Blended Hero Dish Header -->
                  <div class="relative h-24 overflow-hidden">
                    <img
                      src="{{ $featuredDish?->image_url ?: asset('images/landing/partner-dining-spread.jpg') }}"
                      alt="In-Room QR Dining Spread"
                      decoding="async"
                      class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-900/35 to-black/20 p-2.5 flex flex-col justify-between">
                      <div class="flex items-center justify-between text-white/90">
                        <span class="font-mono text-[8px] bg-white/20 backdrop-blur-md px-2 py-0.5 rounded-full">ROOM {{ $featuredRoomNumber }} QR</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
                      </div>
                      <div>
                        <p class="font-display font-bold text-xs text-white leading-tight">In-Room Guest QR</p>
                        <p class="text-[9px] text-emerald-100/90">Order Food &amp; Room Services</p>
                      </div>
                    </div>
                  </div>

                  <!-- Phone Body: Instant Service & Food Actions -->
                  <div class="p-2.5 space-y-2 bg-canvas/60">
                    <div class="grid grid-cols-3 gap-1.5 text-center">
                      <div class="p-1.5 rounded-lg bg-white border border-emerald-950/10 shadow-micro">
                        <i data-lucide="spray-can" class="w-3 h-3 text-brand-700 mx-auto"></i>
                        <span class="block text-[8px] font-semibold text-ink mt-0.5">Cleaning</span>
                      </div>
                      <div class="p-1.5 rounded-lg bg-white border border-emerald-950/10 shadow-micro">
                        <i data-lucide="droplets" class="w-3 h-3 text-brand-700 mx-auto"></i>
                        <span class="block text-[8px] font-semibold text-ink mt-0.5">Water</span>
                      </div>
                      <div class="p-1.5 rounded-lg bg-white border border-emerald-950/10 shadow-micro">
                        <i data-lucide="bell-ring" class="w-3 h-3 text-brand-700 mx-auto"></i>
                        <span class="block text-[8px] font-semibold text-ink mt-0.5">Call Staff</span>
                      </div>
                    </div>

                    <div class="p-2 rounded-lg bg-white border border-emerald-950/10 shadow-micro flex items-center justify-between gap-1.5">
                      <div class="min-w-0">
                        <span class="font-mono text-[8px] uppercase text-brand-700 font-semibold">Partner Kitchen</span>
                        <p class="text-[10px] font-bold text-ink truncate">{{ $featuredDish?->name ?? 'Paneer Tikka' }}</p>
                        <p class="text-[9px] text-inkMuted truncate">{{ $featuredDish?->owner?->restaurant_name ?? 'Partner Kitchen' }} &bull; {{ $settings['currency_symbol'] }}{{ $featuredDish ? number_format((float) $featuredDish->price, 0) : '280' }}</p>
                      </div>
                      <span class="px-2 py-1 rounded-md bg-brand-700 text-white text-[9px] font-semibold shrink-0 shadow-micro">
                        + Add
                      </span>
                    </div>

                    <div class="px-2.5 py-1.5 rounded-lg bg-brand-50 border border-brand-200/80 flex items-center justify-between">
                      <span class="text-[9px] font-semibold text-brand-800">Add to Room Bill</span>
                      <span class="font-mono text-[9px] font-bold text-brand-700">1-Tap</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- Trusted Venues Strip (100% Real DB Venues) -->
      <div class="mt-14 lg:mt-20 pt-8 border-t border-emerald-950/10 flex flex-col md:flex-row items-center justify-between gap-4">
        <span class="font-mono text-[11px] uppercase tracking-wider text-inkMuted font-medium">
          Trusted by {{ $liveStats['venues_count'] }} live {{ $liveStats['venues_count'] === 1 ? 'property' : 'properties' }} on {{ $settings['platform_name'] }}
        </span>
        <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm font-display font-bold text-inkSecondary">
          @forelse($featuredVenues as $idx => $venue)
            @if($idx > 0)
              <span class="text-emerald-900/25">&bull;</span>
            @endif
            @if($venue->takeaway_enabled && $venue->business_type !== 'HOTEL')
              <a href="/takeaway/{{ $venue->username }}" class="inline-flex items-center gap-1.5 hover:text-brand-700 transition-colors" title="Order takeaway from {{ $venue->restaurant_name }}">
                <span>{{ $venue->restaurant_name }}</span>
                <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 font-mono text-[9px] font-semibold border border-brand-200/70">Takeaway</span>
              </a>
            @else
              <span class="inline-flex items-center gap-1.5">
                <span>{{ $venue->restaurant_name }}</span>
                @if($venue->business_type === 'HOTEL')
                  <span class="px-1.5 py-0.5 rounded bg-white text-inkMuted font-mono text-[9px] font-semibold border border-emerald-950/10">Hotel</span>
                @elseif($venue->business_type === 'BOTH')
                  <span class="px-1.5 py-0.5 rounded bg-white text-inkMuted font-mono text-[9px] font-semibold border border-emerald-950/10">Hotel + Dining</span>
                @endif
              </span>
            @endif
          @empty
            <span>No venues published yet</span>
          @endforelse
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================= -->
  <!-- SECTION 2: WHAT WE PROVIDE (LAYERED 2D PHOTO MODULES)     -->
  <!-- ========================================================= -->
  <section id="platform" class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
    <div class="max-w-2xl mb-14 reveal">
      <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-brand-50 text-brand-700 font-mono text-[11px] font-semibold border border-brand-200/80">WHAT WE PROVIDE</span>
      <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-[44px] tracking-[-0.03em] text-ink mt-3 leading-[1.1]">
        Everything you need to run your property, all in one place.
      </h2>
      <p class="text-sm sm:text-base text-inkSecondary mt-3.5 leading-relaxed">
        From reception check-ins and room cleaning to kitchen orders and nearby restaurant tie-ups—built to be so simple your staff can learn it in minutes.
      </p>
    </div>

    <!-- 2x2 Recessed Tray + Elevated Visual Sheet Feature Grid -->
    <div class="grid md:grid-cols-2 gap-6">

      <!-- Module 1: Complete Hotel PMS -->
      <div class="ui-tray rounded-3xl p-2 reveal">
        <div class="group ui-sheet ui-sheet-hover rounded-[20px] overflow-hidden h-full flex flex-col justify-between">
          <div>
            <!-- 2D Framed Editorial Photo Header -->
            <div class="relative h-48 sm:h-52 overflow-hidden bg-brand-900/5 border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/hotel-room-management.jpg') }}"
                alt="Hotel room ready for guest check-in"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute top-3.5 left-3.5 px-2.5 py-1 rounded-lg bg-white/95 backdrop-blur-sm font-mono text-[10px] font-semibold text-brand-700 shadow-layer-1">
                01 &middot; HOTEL MANAGEMENT
              </div>
              <div class="absolute bottom-3.5 right-3.5 px-2.5 py-1 rounded-lg bg-brand-700/95 text-white text-[11px] font-medium shadow-layer-1 flex items-center gap-1.5">
                <i data-lucide="key-round" class="w-3 h-3 text-brand-200"></i>
                Check-In &bull; Cleaning &bull; Billing
              </div>
            </div>

            <div class="p-6 sm:p-7">
              <h3 class="font-display font-bold text-xl sm:text-2xl tracking-[-0.02em] text-ink">Complete Hotel &amp; Room Management</h3>
              <p class="text-sm text-inkSecondary mt-2 leading-relaxed">
                Keep track of every room without register chaos—manage bookings, smooth check-ins &amp; check-outs, live room cleaning status, and combined room + food bills at checkout.
              </p>
              <div class="mt-5 pt-5 border-t border-emerald-950/10 grid sm:grid-cols-2 gap-2.5 text-xs font-medium text-ink">
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Room Booking &amp; Calendar</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Fast Check-In &amp; Check-Out</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Live Cleaning Status</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Combined Room &amp; Food Bill</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Module 2: Partner Restaurant Network -->
      <div class="ui-tray rounded-3xl p-2 reveal">
        <div class="group ui-sheet ui-sheet-hover rounded-[20px] overflow-hidden h-full flex flex-col justify-between">
          <div>
            <!-- 2D Framed Editorial Photo Header -->
            <div class="relative h-48 sm:h-52 overflow-hidden bg-brand-900/5 border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/partner-dining-spread.jpg') }}"
                alt="Fresh food ordered from nearby partner restaurant"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute top-3.5 left-3.5 px-2.5 py-1 rounded-lg bg-brand-700 text-white font-mono text-[10px] font-semibold shadow-layer-1">
                02 &middot; PARTNER TIE-UPS
              </div>
              <div class="absolute bottom-3.5 right-3.5 px-2.5 py-1 rounded-lg bg-white/95 backdrop-blur-sm text-brand-700 text-[11px] font-semibold shadow-layer-1 flex items-center gap-1.5">
                <i data-lucide="network" class="w-3 h-3 text-brand-600"></i>
                For Hotels Without a Kitchen
              </div>
            </div>

            <div class="p-6 sm:p-7">
              <h3 class="font-display font-bold text-xl sm:text-2xl tracking-[-0.02em] text-ink">Room Dining — Even Without a Kitchen</h3>
              <p class="text-sm text-inkSecondary mt-2 leading-relaxed">
                Have your own kitchen? Orders go straight to your chef's screen. Don't have a kitchen in your hotel? Connect with trusted nearby restaurants so guests still order fresh meals to their room via QR.
              </p>
              <div class="mt-5 pt-5 border-t border-emerald-950/10 grid sm:grid-cols-2 gap-2.5 text-xs font-medium text-ink">
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Nearby Restaurant Tie-Ups</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Zero Kitchen Setup Cost</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Live Delivery Updates</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Easy Bill Settlement</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Module 3: Universal Guest QR Concierge -->
      <div class="ui-tray rounded-3xl p-2 reveal">
        <div class="group ui-sheet ui-sheet-hover rounded-[20px] overflow-hidden h-full flex flex-col justify-between">
          <div>
            <!-- 2D Framed Editorial Photo Header -->
            <div class="relative h-48 sm:h-52 overflow-hidden bg-brand-900/5 border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/guest-qr-resort.jpg') }}"
                alt="Resort courtyard and guest service experience"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute top-3.5 left-3.5 px-2.5 py-1 rounded-lg bg-white/95 backdrop-blur-sm font-mono text-[10px] font-semibold text-brand-700 shadow-layer-1">
                03 &middot; GUEST QR SERVICE
              </div>
              <div class="absolute bottom-3.5 right-3.5 px-2.5 py-1 rounded-lg bg-brand-700/95 text-white text-[11px] font-medium shadow-layer-1 flex items-center gap-1.5">
                <i data-lucide="qr-code" class="w-3 h-3 text-brand-200"></i>
                One Scan &bull; Any Request
              </div>
            </div>

            <div class="p-6 sm:p-7">
              <h3 class="font-display font-bold text-xl sm:text-2xl tracking-[-0.02em] text-ink">One QR for Food &amp; Every Room Service</h3>
              <p class="text-sm text-inkSecondary mt-2 leading-relaxed">
                No more printed menus or busy intercom calls. Guests simply scan one room or table QR to order food, ask for room cleaning, extra towels, drinking water, or call a waiter.
              </p>
              <div class="mt-5 pt-5 border-t border-emerald-950/10 grid sm:grid-cols-2 gap-2.5 text-xs font-medium text-ink">
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> No App Download Needed</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Cleaning &amp; Towel Requests</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Waiter &amp; Water Call Alerts</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Anti-Spam Cooldown Timer</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Module 4: Restaurant KDS & Billing -->
      <div class="ui-tray rounded-3xl p-2 reveal">
        <div class="group ui-sheet ui-sheet-hover rounded-[20px] overflow-hidden h-full flex flex-col justify-between">
          <div>
            <!-- 2D Framed Editorial Photo Header -->
            <div class="relative h-48 sm:h-52 overflow-hidden bg-brand-900/5 border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/kitchen-kds.jpg') }}"
                alt="Modern chef kitchen preparing restaurant orders"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute top-3.5 left-3.5 px-2.5 py-1 rounded-lg bg-white/95 backdrop-blur-sm font-mono text-[10px] font-semibold text-brand-700 shadow-layer-1">
                04 &middot; KITCHEN &amp; BILLING
              </div>
              <div class="absolute bottom-3.5 right-3.5 px-2.5 py-1 rounded-lg bg-brand-700/95 text-white text-[11px] font-medium shadow-layer-1 flex items-center gap-1.5">
                <i data-lucide="chef-hat" class="w-3 h-3 text-brand-200"></i>
                Live KDS &bull; Thermal Bills
              </div>
            </div>

            <div class="p-6 sm:p-7">
              <h3 class="font-display font-bold text-xl sm:text-2xl tracking-[-0.02em] text-ink">Kitchen Display (KDS) &amp; Fast Billing</h3>
              <p class="text-sm text-inkSecondary mt-2 leading-relaxed">
                Keep orders moving even during peak dinner rush. Send tickets live to your kitchen screen with sound alerts, hide sold-out dishes in one tap, and print thermal receipts instantly.
              </p>
              <div class="mt-5 pt-5 border-t border-emerald-950/10 grid sm:grid-cols-2 gap-2.5 text-xs font-medium text-ink">
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Live Kitchen Screen (KDS)</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> 1-Tap Out-of-Stock Toggle</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Table-Wise Thermal Billing</span>
                <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600 shrink-0"></i> Daily Sales &amp; Item Reports</span>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- ========================================================= -->
  <!-- SECTION 3: WHO CAN CONNECT WITH US (WITH PHOTO CARDS)     -->
  <!-- ========================================================= -->
  <section id="who-connects" class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8 bg-white border-y border-emerald-950/10">
    <div class="max-w-7xl mx-auto">
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-14 reveal">
        <div class="max-w-2xl">
          <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-brand-50 text-brand-700 font-mono text-[11px] font-semibold border border-brand-200/80">WHO CAN JOIN US</span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-[44px] tracking-[-0.03em] text-ink mt-3 leading-[1.1]">
            Made for every kind of hotel, café, and restaurant.
          </h2>
        </div>
        <p class="text-sm sm:text-base text-inkSecondary max-w-md">
          Whether you run a neighbourhood café, a hotel without a kitchen, or a multi-branch resort, {{ $settings['platform_name'] }} fits right into your daily operations.
        </p>
      </div>

      <!-- 4 Crisp 2D Audience Cards with Downloaded Local Photography -->
      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="group ui-sheet ui-sheet-hover rounded-2xl overflow-hidden flex flex-col justify-between reveal">
          <div>
            <div class="h-36 overflow-hidden relative bg-tray border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/audience-boutique-stay.jpg') }}"
                alt="Boutique hotel room interior"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute bottom-2.5 left-2.5 w-8 h-8 rounded-lg bg-white/95 text-brand-700 flex items-center justify-center shadow-micro">
                <i data-lucide="bed-double" class="w-4 h-4"></i>
              </div>
            </div>
            <div class="p-5">
              <h3 class="font-display font-bold text-base text-ink">Hotels Without a Kitchen</h3>
              <p class="text-xs sm:text-[13px] text-inkSecondary mt-2 leading-relaxed">
                Handle bookings, rooms &amp; cleaning easily, and tie up with nearby restaurants so guests enjoy hot food right in their room.
              </p>
            </div>
          </div>
          <div class="px-5 pb-5 pt-3 border-t border-emerald-950/10">
            <span class="font-mono text-[10px] font-semibold text-brand-700 uppercase">Best Fit: Hotel OS</span>
          </div>
        </div>

        <div class="group ui-sheet ui-sheet-hover rounded-2xl overflow-hidden flex flex-col justify-between reveal">
          <div>
            <div class="h-36 overflow-hidden relative bg-tray border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/audience-full-hotel.jpg') }}"
                alt="Full service hotel and resort"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute bottom-2.5 left-2.5 w-8 h-8 rounded-lg bg-white/95 text-brand-700 flex items-center justify-center shadow-micro">
                <i data-lucide="hotel" class="w-4 h-4"></i>
              </div>
            </div>
            <div class="p-5">
              <h3 class="font-display font-bold text-base text-ink">Full-Service Hotels &amp; Resorts</h3>
              <p class="text-xs sm:text-[13px] text-inkSecondary mt-2 leading-relaxed">
                Connect your reception, housekeeping team, in-house kitchen, dining tables, and room service under one branded QR code.
              </p>
            </div>
          </div>
          <div class="px-5 pb-5 pt-3 border-t border-emerald-950/10">
            <span class="font-mono text-[10px] font-semibold text-brand-700 uppercase">Best Fit: Combo OS</span>
          </div>
        </div>

        <div class="group ui-sheet ui-sheet-hover rounded-2xl overflow-hidden flex flex-col justify-between reveal">
          <div>
            <div class="h-36 overflow-hidden relative bg-tray border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/audience-restaurant-cafe.jpg') }}"
                alt="Modern restaurant and cafe interior"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute bottom-2.5 left-2.5 w-8 h-8 rounded-lg bg-white/95 text-brand-700 flex items-center justify-center shadow-micro">
                <i data-lucide="utensils" class="w-4 h-4"></i>
              </div>
            </div>
            <div class="p-5">
              <h3 class="font-display font-bold text-base text-ink">Restaurants, Cafés &amp; Lounges</h3>
              <p class="text-xs sm:text-[13px] text-inkSecondary mt-2 leading-relaxed">
                Serve tables faster with QR menus, kitchen display, takeaway pickup &amp; thermal billing—plus get extra orders from nearby hotels.
              </p>
            </div>
          </div>
          <div class="px-5 pb-5 pt-3 border-t border-emerald-950/10">
            <span class="font-mono text-[10px] font-semibold text-brand-700 uppercase">Best Fit: Restaurant POS</span>
          </div>
        </div>

        <div class="group ui-sheet ui-sheet-hover rounded-2xl overflow-hidden flex flex-col justify-between reveal">
          <div>
            <div class="h-36 overflow-hidden relative bg-tray border-b border-emerald-950/10">
              <img
                src="{{ asset('images/landing/audience-hotel-group.jpg') }}"
                alt="Multi-property luxury resort architecture"
                loading="lazy"
                decoding="async"
                class="photo-zoom w-full h-full object-cover"
              />
              <div class="absolute bottom-2.5 left-2.5 w-8 h-8 rounded-lg bg-white/95 text-brand-700 flex items-center justify-center shadow-micro">
                <i data-lucide="layers" class="w-4 h-4"></i>
              </div>
            </div>
            <div class="p-5">
              <h3 class="font-display font-bold text-base text-ink">Hotel Groups &amp; Food Chains</h3>
              <p class="text-xs sm:text-[13px] text-inkSecondary mt-2 leading-relaxed">
                Keep operations consistent across floors, outlets, or cities with your own branding, central reports, and priority support.
              </p>
            </div>
          </div>
          <div class="px-5 pb-5 pt-3 border-t border-emerald-950/10">
            <span class="font-mono text-[10px] font-semibold text-inkMuted uppercase">Best Fit: Enterprise</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================= -->
  <!-- SECTION 4: WHY CHOOSE VYORA                               -->
  <!-- ========================================================= -->
  <section id="why-vyora" class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
    <div class="grid lg:grid-cols-12 gap-12 items-start">
      <!-- Left Sticky Summary + Layered Hospitality Photo -->
      <div class="lg:col-span-5 lg:sticky lg:top-24 reveal">
        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-brand-50 text-brand-700 font-mono text-[11px] font-semibold border border-brand-200/80">WHY CHOOSE {{ strtoupper($settings['platform_name']) }}</span>
        <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-[42px] tracking-[-0.03em] text-ink mt-3 leading-[1.1]">
          Say goodbye to messy registers and multiple apps.
        </h2>
        <p class="text-sm sm:text-base text-inkSecondary mt-4 leading-relaxed">
          Why pay separately for hotel booking software, a QR menu app, and a kitchen billing tool? {{ $settings['platform_name'] }} puts everything you need in one fast, easy-to-use cloud app.
        </p>

        <!-- Layered 2D Visual Feature Photo -->
        <div class="mt-6 ui-tray rounded-2xl p-1.5">
          <div class="group relative rounded-[14px] overflow-hidden h-48 shadow-micro">
            <img
              src="{{ asset('images/landing/why-vyora-dining.jpg') }}"
              alt="Guests enjoying smooth dining service"
              loading="lazy"
              decoding="async"
              class="photo-zoom w-full h-full object-cover"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-brand-900/75 via-transparent to-transparent"></div>
            <div class="absolute bottom-3 left-3.5 right-3.5 flex items-center justify-between text-white">
              <span class="text-xs font-semibold">Smooth service, even during peak rush</span>
              <span class="px-2 py-0.5 rounded-md bg-white/20 backdrop-blur-md font-mono text-[10px]">24/7 Cloud</span>
            </div>
          </div>
        </div>

        <!-- Layered Metric Cards (Real DB Settings) -->
        <div class="mt-4 grid grid-cols-2 gap-3.5">
          <div class="ui-sheet rounded-2xl p-4">
            <p class="font-display font-extrabold text-3xl text-brand-700 tracking-tight">{{ rtrim(rtrim(number_format($settings['commission_percent'], 1), '0'), '.') }}%</p>
            <p class="text-xs text-inkSecondary mt-1">Commission on your orders</p>
          </div>
          <div class="ui-sheet rounded-2xl p-4">
            <p class="font-display font-extrabold text-3xl text-ink tracking-tight">{{ $settings['default_trial_days'] > 0 ? $settings['default_trial_days'] . ' Days' : '10 min' }}</p>
            <p class="text-xs text-inkSecondary mt-1">{{ $settings['default_trial_days'] > 0 ? 'Free trial & 10-min setup' : 'Quick setup & staff training' }}</p>
          </div>
        </div>
      </div>

      <!-- Right 6 Layered Differentiator Cards -->
      <div class="lg:col-span-7 grid sm:grid-cols-2 gap-4">
        <div class="ui-sheet ui-sheet-hover rounded-2xl p-5 reveal">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 font-mono text-[11px] font-semibold text-brand-700 border border-brand-200/70">01</span>
          <h3 class="font-display font-bold text-[15px] text-ink mt-2.5">One QR Does Everything</h3>
          <p class="text-xs sm:text-[13px] text-inkSecondary mt-1.5 leading-relaxed">
            Food orders, room cleaning, fresh towels, drinking water, and billing—guests get it all from one simple scan.
          </p>
        </div>

        <div class="ui-sheet ui-sheet-hover rounded-2xl p-5 reveal">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 font-mono text-[11px] font-semibold text-brand-700 border border-brand-200/70">02</span>
          <h3 class="font-display font-bold text-[15px] text-ink mt-2.5">Room Dining Without a Kitchen</h3>
          <p class="text-xs sm:text-[13px] text-inkSecondary mt-1.5 leading-relaxed">
            Hotels without kitchens can partner with trusted nearby restaurants inside {{ $settings['platform_name'] }} and offer full in-room dining.
          </p>
        </div>

        <div class="ui-sheet ui-sheet-hover rounded-2xl p-5 reveal">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 font-mono text-[11px] font-semibold text-brand-700 border border-brand-200/70">03</span>
          <h3 class="font-display font-bold text-[15px] text-ink mt-2.5">Reception &amp; Kitchen Stay in Sync</h3>
          <p class="text-xs sm:text-[13px] text-inkSecondary mt-1.5 leading-relaxed">
            Front desk, housekeeping, and kitchen screens update live—no missed orders, no shouting across floors.
          </p>
        </div>

        <div class="ui-sheet ui-sheet-hover rounded-2xl p-5 reveal">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 font-mono text-[11px] font-semibold text-brand-700 border border-brand-200/70">04</span>
          <h3 class="font-display font-bold text-[15px] text-ink mt-2.5">Works on Your Existing Devices</h3>
          <p class="text-xs sm:text-[13px] text-inkSecondary mt-1.5 leading-relaxed">
            Runs smoothly on any phone, tablet, or laptop with standard thermal printers—no expensive POS hardware needed.
          </p>
        </div>

        <div class="ui-sheet ui-sheet-hover rounded-2xl p-5 reveal">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 font-mono text-[11px] font-semibold text-brand-700 border border-brand-200/70">05</span>
          <h3 class="font-display font-bold text-[15px] text-ink mt-2.5">Simple, Honest Flat Pricing</h3>
          <p class="text-xs sm:text-[13px] text-inkSecondary mt-1.5 leading-relaxed">
            Pay only for what your property needs with clear monthly or half-yearly plans—zero commission and no hidden charges.
          </p>
        </div>

        <div class="ui-sheet ui-sheet-hover rounded-2xl p-5 reveal">
          <span class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 font-mono text-[11px] font-semibold text-brand-700 border border-brand-200/70">06</span>
          <h3 class="font-display font-bold text-[15px] text-ink mt-2.5">Your Brand, Front &amp; Centre</h3>
          <p class="text-xs sm:text-[13px] text-inkSecondary mt-1.5 leading-relaxed">
            Display your own hotel or restaurant logo, colours, and dish photos so every guest screen feels 100% yours.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================= -->
  <!-- SECTION 5: PRICING FROM DATABASE (subscription_plans)     -->
  <!-- ========================================================= -->
  <section id="pricing" class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8 bg-canvas border-t border-emerald-950/10">
    <div class="max-w-7xl mx-auto">
      <div class="text-center max-w-2xl mx-auto mb-12 reveal">
        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-brand-50 text-brand-700 font-mono text-[11px] font-semibold border border-brand-200/80">SIMPLE PRICING</span>
        <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-[44px] tracking-[-0.03em] text-ink mt-3 leading-[1.1]">
          Honest plans for every stage of your business.
        </h2>
        <p class="text-sm sm:text-base text-inkSecondary mt-3">
          Start free for small cafés or boutique hotels, or upgrade anytime for full kitchen billing, hotel room management, and partner restaurant tie-ups.
        </p>

        <!-- Tactile Segmented Billing Switch + Category Filter -->
        <div class="mt-7 flex flex-col items-center gap-3">
          <div class="inline-flex p-1 rounded-xl bg-tray border border-emerald-950/10 shadow-tray-inset">
            <button type="button" id="bill-m" onclick="setBilling('monthly')" class="px-5 py-2 rounded-lg text-xs font-semibold bg-white text-ink shadow-micro transition-all">Monthly</button>
            <button type="button" id="bill-hy" onclick="setBilling('halfyearly')" class="px-5 py-2 rounded-lg text-xs font-medium text-inkSecondary hover:text-ink transition-all flex items-center gap-1.5">
              Half-Yearly <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 font-mono text-[10px] font-semibold border border-brand-200">6 Months</span>
            </button>
          </div>
          <span id="billing-subnote" class="font-mono text-[11px] text-inkMuted">Monthly billing &bull; Upgrade or cancel anytime</span>

          <!-- Plan Business Type Filter -->
          <div class="mt-2 inline-flex flex-wrap justify-center p-1 rounded-xl bg-white border border-emerald-950/10 shadow-micro gap-1">
            <button type="button" onclick="filterPlans('ALL')" data-plan-filter="ALL" class="plan-filter-btn px-3.5 py-1.5 rounded-lg text-[11px] font-semibold bg-brand-700 text-white transition-all">All Plans</button>
            <button type="button" onclick="filterPlans('RESTAURANT')" data-plan-filter="RESTAURANT" class="plan-filter-btn px-3.5 py-1.5 rounded-lg text-[11px] font-medium text-inkSecondary hover:text-ink transition-all">Restaurant</button>
            <button type="button" onclick="filterPlans('HOTEL')" data-plan-filter="HOTEL" class="plan-filter-btn px-3.5 py-1.5 rounded-lg text-[11px] font-medium text-inkSecondary hover:text-ink transition-all">Hotel</button>
            <button type="button" onclick="filterPlans('COMBO')" data-plan-filter="COMBO" class="plan-filter-btn px-3.5 py-1.5 rounded-lg text-[11px] font-medium text-inkSecondary hover:text-ink transition-all">Hotel + Dining</button>
          </div>
        </div>
      </div>

      <!-- Real Database Subscription Plans + Enterprise Card -->
      <div id="pricing-grid" class="grid md:grid-cols-2 xl:grid-cols-3 gap-5 items-stretch">
        @foreach($plans as $plan)
          @php
            $price = (float) $plan->price;
            $allowMonthly = $plan->allow_monthly !== null ? (bool) $plan->allow_monthly : true;
            $allowHalfYearly = $plan->allow_half_yearly !== null ? (bool) $plan->allow_half_yearly : true;
            $halfYearlyTotal = $plan->getHalfYearlyTotal();
            $halfYearlyMonthly = round($halfYearlyTotal / 6, 2);
            $isPaid = $price > 0 || $halfYearlyTotal > 0;
            $halfYearlySavings = ($allowMonthly && $price > 0) ? max(0, round(($price * 6) - $halfYearlyTotal, 0)) : 0;
            $formatNum = fn (float $n): string => rtrim(rtrim(number_format($n, 2), '0'), '.');
            $monthlyLabel = $settings['currency_symbol'] . $formatNum($price);
            $halfYearlyTotalLabel = $settings['currency_symbol'] . $formatNum($halfYearlyTotal);
            $halfYearlyMoLabel = $settings['currency_symbol'] . $formatNum($halfYearlyMonthly);
            $defaultFigure = $allowMonthly ? $monthlyLabel : $halfYearlyTotalLabel;
            $defaultUnit = $allowMonthly ? '/month' : '/6 months';
            $hyFigure = $allowHalfYearly ? $halfYearlyTotalLabel : $monthlyLabel;
            $hyUnit = $allowHalfYearly ? '/6 months' : '/month';
            $ctaPriceSummary = ($allowMonthly && $allowHalfYearly && $isPaid)
              ? "{$monthlyLabel}/mo or {$halfYearlyTotalLabel}/6mo"
              : ($allowMonthly ? "{$monthlyLabel}/mo" : "{$halfYearlyTotalLabel}/6mo");
            $cycleLabel = ($allowMonthly && $allowHalfYearly)
              ? 'Monthly & Half-Yearly'
              : ($allowHalfYearly ? 'Half-Yearly Only' : 'Monthly Only');

            $isFeatured = $plan->id === $featuredPlanId;
            $bizLabel = match($plan->business_type) {
              'HOTEL' => 'Hotel OS',
              'COMBO' => 'Hotel + Dining',
              default => 'Restaurant POS',
            };
            $bizModalValue = $plan->business_type === 'COMBO' ? 'BOTH' : $plan->business_type;
            $tierDisplay = match($plan->tier) {
              'FREE' => $plan->business_type === 'HOTEL' ? 'Hotel Starter' : 'Starter',
              'PRO' => $plan->business_type === 'COMBO' ? 'Combo OS Pro' : 'Pro Dining',
              'PREMIUM' => 'Premium Suite',
              default => ucwords(strtolower(str_replace('_', ' ', (string) $plan->tier))),
            };
            $iconName = match($plan->business_type) {
              'HOTEL' => 'bed-double',
              'COMBO' => 'building-2',
              default => $isPaid ? 'chef-hat' : 'coffee',
            };
            $planDesc = match($plan->business_type) {
              'HOTEL' => 'Complete hotel software for room bookings, housekeeping & guest QR services.',
              'COMBO' => 'Complete hotel & restaurant suite—with your own kitchen or nearby partner restaurants.',
              default => $isPaid
                ? 'For busy restaurants needing kitchen display, table billing & detailed reports.'
                : 'For small cafés & eateries getting started with contactless QR ordering.',
            };
            $filteredFeatures = collect($plan->features ?? [])->reject(function ($feat) use ($plan) {
              $text = trim((string) $feat);
              $isTableQuota = $plan->max_tables > 0 && preg_match('/^(up\s+to\s+\d+|unlimited)\s+.*\btables?\b/i', $text);
              $isRoomQuota = $plan->max_rooms > 0 && preg_match('/^(up\s+to\s+\d+|unlimited)\s+.*\brooms?\b/i', $text);
              return $isTableQuota || $isRoomQuota;
            })->values();
          @endphp

          @if($isFeatured)
            <!-- Flagship Featured Plan Card -->
            <div data-plan-type="{{ $plan->business_type }}" class="plan-card p-1.5 rounded-[26px] bg-brand-200/60 border border-brand-500/30 shadow-layer-brand relative reveal">
              <span class="absolute -top-3 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full bg-ink text-white font-mono text-[10px] font-semibold uppercase tracking-wider shadow-layer-1 flex items-center gap-1.5 whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span> Most Popular
              </span>
              <div class="pricing-featured rounded-[20px] p-6 h-full flex flex-col justify-between text-white">
                <div>
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                      <div class="w-8 h-8 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-brand-200">
                        <i data-lucide="{{ $iconName }}" class="w-4 h-4"></i>
                      </div>
                      <span class="font-display font-bold text-base text-white">{{ $tierDisplay }}</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-white/10 border border-white/15 font-mono text-[10px] text-brand-200 font-semibold">{{ $bizLabel }}</span>
                  </div>

                  <div class="mt-6 pb-5 border-b border-white/15">
                    <div class="flex items-baseline gap-1.5 flex-wrap">
                      <span class="font-display font-extrabold text-4xl tracking-tight text-white price-figure" data-monthly="{{ $defaultFigure }}" data-halfyearly="{{ $hyFigure }}">{{ $defaultFigure }}</span>
                      <span class="text-xs font-medium text-emerald-100/70 price-unit" data-monthly="{{ $defaultUnit }}" data-halfyearly="{{ $hyUnit }}">{{ $defaultUnit }}</span>
                      @if($isPaid && $allowHalfYearly && $halfYearlySavings > 0)
                        <span class="halfyearly-save-tag hidden ml-auto px-2 py-0.5 rounded-md bg-white/15 text-brand-200 font-mono text-[10px] font-semibold">Save {{ $settings['currency_symbol'] }}{{ number_format($halfYearlySavings, 0) }} / 6mo</span>
                      @elseif($isPaid && !$allowHalfYearly)
                        <span class="halfyearly-save-tag hidden ml-auto px-2 py-0.5 rounded-md bg-white/15 text-emerald-100/80 font-mono text-[10px] font-semibold">Monthly Only</span>
                      @endif
                    </div>
                    @if($isPaid)
                      <p class="font-mono text-[11px] text-brand-200/90 mt-2">
                        @if($allowMonthly && $allowHalfYearly)
                          {{ $cycleLabel }} &bull; {{ $halfYearlyTotalLabel }} / 6 mo ({{ $halfYearlyMoLabel }}/mo)
                        @elseif($allowHalfYearly)
                          {{ $cycleLabel }} &bull; {{ $halfYearlyMoLabel }}/mo equivalent
                        @else
                          {{ $cycleLabel }}
                        @endif
                      </p>
                    @endif
                    <p class="text-xs text-emerald-100/80 mt-2 leading-relaxed">{{ $planDesc }}</p>
                  </div>

                  <div class="mt-5">
                    <p class="font-mono text-[10px] uppercase tracking-wider text-brand-200/80 font-semibold mb-3">Included Quotas &amp; Features</p>
                    <ul class="space-y-3 text-xs text-emerald-50 font-medium">
                      @if($plan->max_tables > 0)
                        <li class="flex items-start gap-2.5">
                          <span class="w-4 h-4 rounded-full bg-brand-500/25 text-brand-200 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                          <span>Up to {{ $plan->max_tables }} Dining Tables</span>
                        </li>
                      @endif
                      @if($plan->max_rooms > 0)
                        <li class="flex items-start gap-2.5">
                          <span class="w-4 h-4 rounded-full bg-brand-500/25 text-brand-200 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                          <span>Up to {{ $plan->max_rooms }} Hotel Rooms</span>
                        </li>
                      @endif
                      @foreach($filteredFeatures as $feat)
                        <li class="flex items-start gap-2.5">
                          <span class="w-4 h-4 rounded-full bg-brand-500/25 text-brand-200 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                          <span>{{ $feat }}</span>
                        </li>
                      @endforeach
                    </ul>
                  </div>
                </div>
                <button type="button" onclick="openModal('connect', '{{ addslashes($tierDisplay) }} ({{ $ctaPriceSummary }})', '{{ $bizModalValue }}')" class="w-full py-3 rounded-xl text-xs font-bold mt-8 bg-white hover:bg-brand-50 text-brand-800 shadow-layer-1 transition-all flex items-center justify-center gap-1.5 group">
                  <span>Start {{ $tierDisplay }}</span>
                  <i data-lucide="arrow-right" class="w-3.5 h-3.5 arrow-glide"></i>
                </button>
              </div>
            </div>
          @else
            <!-- Standard Layered Plan Card -->
            <div data-plan-type="{{ $plan->business_type }}" class="plan-card ui-tray rounded-[26px] p-1.5 reveal">
              <div class="ui-sheet ui-sheet-hover rounded-[20px] p-6 h-full flex flex-col justify-between">
                <div>
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                      <div class="w-8 h-8 rounded-xl {{ $isPaid ? 'bg-brand-50 border-brand-200/80' : 'bg-canvas border-emerald-950/10' }} border flex items-center justify-center text-brand-700 shadow-micro">
                        <i data-lucide="{{ $iconName }}" class="w-4 h-4"></i>
                      </div>
                      <span class="font-display font-bold text-base text-ink">{{ $tierDisplay }}</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-md {{ $isPaid ? 'bg-brand-50 border-brand-200/80 text-brand-700 font-semibold' : 'bg-canvas border-emerald-950/10 text-inkMuted' }} border font-mono text-[10px]">{{ $bizLabel }}</span>
                  </div>

                  <div class="mt-6 pb-5 border-b border-emerald-950/10">
                    <div class="flex items-baseline gap-1.5 flex-wrap">
                      <span class="font-display font-extrabold text-4xl tracking-tight text-ink @if($isPaid) price-figure @endif" @if($isPaid) data-monthly="{{ $defaultFigure }}" data-halfyearly="{{ $hyFigure }}" @endif>{{ $defaultFigure }}</span>
                      <span class="text-xs font-medium text-inkMuted @if($isPaid) price-unit @endif" @if($isPaid) data-monthly="{{ $defaultUnit }}" data-halfyearly="{{ $hyUnit }}" @endif>{{ $defaultUnit }}</span>
                      @if($isPaid && $allowHalfYearly && $halfYearlySavings > 0)
                        <span class="halfyearly-save-tag hidden ml-auto px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 font-mono text-[10px] font-semibold">Save {{ $settings['currency_symbol'] }}{{ number_format($halfYearlySavings, 0) }} / 6mo</span>
                      @elseif($isPaid && !$allowHalfYearly)
                        <span class="halfyearly-save-tag hidden ml-auto px-2 py-0.5 rounded-md bg-canvas border border-emerald-950/10 text-inkMuted font-mono text-[10px] font-semibold">Monthly Only</span>
                      @endif
                    </div>
                    @if($isPaid)
                      <p class="font-mono text-[11px] text-brand-700 font-medium mt-2">
                        @if($allowMonthly && $allowHalfYearly)
                          {{ $cycleLabel }} &bull; {{ $halfYearlyTotalLabel }} / 6 mo ({{ $halfYearlyMoLabel }}/mo)
                        @elseif($allowHalfYearly)
                          {{ $cycleLabel }} &bull; {{ $halfYearlyMoLabel }}/mo equivalent
                        @else
                          {{ $cycleLabel }}
                        @endif
                      </p>
                    @endif
                    <p class="text-xs text-inkSecondary mt-2 leading-relaxed">{{ $planDesc }}</p>
                  </div>

                  <div class="mt-5">
                    <p class="font-mono text-[10px] uppercase tracking-wider text-inkMuted font-semibold mb-3">What's included</p>
                    <ul class="space-y-3 text-xs text-inkSecondary">
                      @if($plan->max_tables > 0)
                        <li class="flex items-start gap-2.5">
                          <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                          <span>Up to {{ $plan->max_tables }} Dining Tables</span>
                        </li>
                      @endif
                      @if($plan->max_rooms > 0)
                        <li class="flex items-start gap-2.5">
                          <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                          <span>Up to {{ $plan->max_rooms }} Hotel Rooms</span>
                        </li>
                      @endif
                      @foreach($filteredFeatures as $feat)
                        <li class="flex items-start gap-2.5">
                          <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                          <span>{{ $feat }}</span>
                        </li>
                      @endforeach
                    </ul>
                  </div>
                </div>
                <button type="button" onclick="openModal('connect', '{{ addslashes($tierDisplay) }} ({{ $ctaPriceSummary }})', '{{ $bizModalValue }}')" class="btn-surface w-full py-3 rounded-xl text-xs font-semibold mt-8">
                  {{ !$isPaid ? 'Start Free' : 'Choose ' . $tierDisplay }}
                </button>
              </div>
            </div>
          @endif
        @endforeach

        <!-- Enterprise Chain Card -->
        <div data-plan-type="ENTERPRISE" class="plan-card ui-tray rounded-[26px] p-1.5 reveal">
          <div class="ui-sheet ui-sheet-hover rounded-[20px] p-6 h-full flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-xl bg-canvas border border-emerald-950/10 flex items-center justify-center text-ink shadow-micro">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                  </div>
                  <span class="font-display font-bold text-base text-ink">Enterprise</span>
                </div>
                <span class="px-2 py-0.5 rounded-md bg-canvas border border-emerald-950/10 font-mono text-[10px] text-inkMuted">Chains</span>
              </div>

              <div class="mt-6 pb-5 border-b border-emerald-950/10">
                <div class="flex items-baseline gap-1">
                  <span class="font-display font-extrabold text-4xl tracking-tight text-ink">Custom</span>
                </div>
                <p class="text-xs text-inkSecondary mt-2.5 leading-relaxed">
                  For hotel groups, large resorts &amp; multi-city restaurant chains.
                </p>
              </div>

              <div class="mt-5">
                <p class="font-mono text-[10px] uppercase tracking-wider text-inkMuted font-semibold mb-3">Scale &amp; Priority Support</p>
                <ul class="space-y-3 text-xs text-inkSecondary">
                  <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                    <span>Unlimited Rooms &amp; Branches</span>
                  </li>
                  <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                    <span>Combined Multi-Branch Reports</span>
                  </li>
                  <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                    <span>Custom Integrations &amp; APIs</span>
                  </li>
                  <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="check" class="w-2.5 h-2.5"></i></span>
                    <span>Dedicated Support ({{ $settings['support_email'] }})</span>
                  </li>
                </ul>
              </div>
            </div>
            <button type="button" onclick="openModal('connect', 'Enterprise Chain Inquiry', 'BOTH')" class="btn-ink w-full py-3 rounded-xl text-xs font-semibold mt-8">
              Talk to Sales
            </button>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ========================================================= -->
  <!-- FINAL CTA BANNER (LAYERED DEEP FOREST EMERALD + PHOTO)    -->
  <!-- ========================================================= -->
  <section class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
    <div class="ui-tray rounded-[28px] p-2.5 reveal">
      <div class="bg-brand-800 rounded-[20px] overflow-hidden grid lg:grid-cols-12 shadow-layer-2">
        <div class="lg:col-span-7 p-8 sm:p-12 lg:p-14 flex flex-col justify-center">
          <span class="inline-flex items-center self-start px-2.5 py-1 rounded-md bg-white/10 text-brand-200 font-mono text-[10px] font-semibold uppercase tracking-wider border border-white/10">Ready to Get Started?</span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-[-0.03em] text-white mt-3 leading-[1.1]">
            Upgrade your hotel &amp; restaurant operations today.
          </h2>
          <p class="text-sm sm:text-base text-emerald-100/80 mt-3 leading-relaxed max-w-xl">
            Go live in minutes—whether you need QR ordering &amp; kitchen display, complete hotel room management, or nearby restaurant tie-ups.
          </p>
          <div class="mt-7 flex flex-col sm:flex-row gap-3">
            @if($settings['allow_self_registration'])
              <button type="button" onclick="openModal('connect')" class="bg-white hover:bg-brand-50 text-brand-800 px-6 py-3.5 min-h-[46px] rounded-xl text-sm font-bold shadow-layer-1 transition-all flex items-center justify-center gap-2 group">
                <span>Connect with Us</span>
                <i data-lucide="arrow-right" class="w-4 h-4 arrow-glide"></i>
              </button>
            @endif
            <button type="button" onclick="openModal('signin')" class="px-5 py-3.5 min-h-[46px] rounded-xl text-sm font-semibold bg-white/10 hover:bg-white/15 border border-white/15 text-white transition-colors">
              Log in
            </button>
          </div>
        </div>
        <div class="lg:col-span-5 relative min-h-[220px]">
          <img
            src="{{ asset('images/landing/cta-hotel-interior.jpg') }}"
            alt="Warm welcoming hotel room interior"
            loading="lazy"
            decoding="async"
            class="absolute inset-0 w-full h-full object-cover"
          />
          <div class="absolute inset-0 bg-gradient-to-r from-brand-800 via-brand-800/30 to-transparent hidden lg:block"></div>
          <div class="absolute inset-0 bg-gradient-to-t from-brand-800/50 to-transparent lg:hidden"></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================= -->
  <!-- CLEAN SAAS FOOTER                                         -->
  <!-- ========================================================= -->
  <footer class="border-t border-emerald-950/10 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col sm:flex-row items-center justify-between gap-6">
      <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
        <x-vyora-logo size="xs" />
        <span class="font-display font-bold text-base tracking-[-0.03em] text-ink">{{ $settings['platform_name'] }}</span>
        <span class="text-xs text-inkMuted ml-1">&copy; {{ date('Y') }} {{ $settings['platform_name'] }} Hospitality. All rights reserved.</span>
      </div>
      <div class="flex flex-wrap items-center justify-center gap-6 text-xs font-medium text-inkSecondary">
        <a href="#platform" class="hover:text-ink transition-colors">What We Provide</a>
        <a href="#who-connects" class="hover:text-ink transition-colors">Who Can Join</a>
        <a href="/takeaway" class="hover:text-ink transition-colors">Takeaway</a>
        <a href="#why-vyora" class="hover:text-ink transition-colors">Why {{ $settings['platform_name'] }}</a>
        <a href="#pricing" class="hover:text-ink transition-colors">Pricing</a>
        <a href="/terms" class="hover:text-ink transition-colors">Terms</a>
        <a href="/policy" class="hover:text-ink transition-colors">Privacy Policy</a>
        <button type="button" onclick="openModal('signin')" class="hover:text-ink transition-colors">Log in</button>
      </div>
    </div>
  </footer>

  <!-- ========================================================= -->
  <!-- NATIVE ACCESSIBLE LAYERED MODAL (REAL DB AUTH / REGISTER) -->
  <!-- ========================================================= -->
  <dialog id="vyora-modal" closedby="any" aria-labelledby="modal-title">
    <div class="ui-tray rounded-3xl p-2 shadow-layer-2">
      <div class="bg-white rounded-[20px] p-6 sm:p-7 relative shadow-micro">
        <button type="button" onclick="closeModal()" aria-label="Close modal" class="btn-surface absolute top-5 right-5 w-9 h-9 rounded-lg flex items-center justify-center text-inkSecondary">
          <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
        </button>

        <span id="modal-tag" class="inline-flex px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 font-mono text-[10px] font-semibold uppercase border border-brand-200/80">Connect with {{ $settings['platform_name'] }}</span>
        <h1 id="modal-title" class="font-display font-bold text-2xl tracking-[-0.02em] text-ink mt-2">Get started with {{ $settings['platform_name'] }}</h1>
        <p id="modal-desc" class="text-xs text-inkSecondary mt-1">Create your property portal in seconds and launch QR dining or Hotel PMS right away.</p>

        <!-- Mode Switcher Inside Modal -->
        <div class="mt-4 grid grid-cols-2 p-1 rounded-xl bg-canvas border border-emerald-950/10 text-xs font-semibold">
          <button type="button" id="modal-tab-connect" onclick="openModal('connect')" class="py-2 rounded-lg bg-white text-ink shadow-micro transition-all">Create Property</button>
          <button type="button" id="modal-tab-signin" onclick="openModal('signin')" class="py-2 rounded-lg text-inkSecondary hover:text-ink transition-all">Log in</button>
        </div>

        <!-- REGISTER / PROPERTY SETUP FORM -->
        <form id="modal-register-form" onsubmit="handleRealRegister(event)" class="mt-4 space-y-3">
          <div>
            <label for="reg-modal-property" class="block text-xs font-semibold text-ink mb-1">Hotel or Restaurant Name <span aria-hidden="true">*</span></label>
            <input type="text" id="reg-modal-property" name="restaurantName" required placeholder="e.g. Hotel Grand Veranda" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="reg-modal-owner" class="block text-xs font-semibold text-ink mb-1">Your Name <span aria-hidden="true">*</span></label>
              <input type="text" id="reg-modal-owner" name="ownerName" autocomplete="name" required placeholder="e.g. Alex Vance" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
            </div>
            <div>
              <label for="reg-modal-username" class="block text-xs font-semibold text-ink mb-1">Login Username <span aria-hidden="true">*</span></label>
              <input type="text" id="reg-modal-username" name="username" minlength="3" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" required placeholder="e.g. grandveranda" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
            </div>
          </div>

          <div>
            <label for="reg-modal-email" class="block text-xs font-semibold text-ink mb-1">Work Email <span aria-hidden="true">*</span></label>
            <input type="email" id="reg-modal-email" name="email" autocomplete="email" spellcheck="false" required placeholder="owner@yourhotel.com" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
          </div>

          <div>
            <label for="reg-modal-type" class="block text-xs font-semibold text-ink mb-1">What do you run?</label>
            <select id="reg-modal-type" name="businessType" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset">
              <option value="HOTEL">Hotel (Room PMS &amp; Nearby Restaurant Tie-Ups)</option>
              <option value="BOTH">Hotel &amp; Resort (With Own Kitchen + Dining)</option>
              <option value="RESTAURANT">Restaurant / Café / Lounge</option>
            </select>
          </div>

          <div>
            <label for="reg-modal-password" class="block text-xs font-semibold text-ink mb-1">Create Password (min 6 chars) <span aria-hidden="true">*</span></label>
            <div class="relative">
              <input type="password" id="reg-modal-password" name="password" minlength="6" autocomplete="new-password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              <button type="button" onclick="toggleInputVisibility('reg-modal-password', this)" aria-pressed="false" aria-label="Show password" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-inkMuted hover:text-ink rounded-lg">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <div id="modal-reg-error" role="status" aria-live="polite" class="hidden p-2.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700"></div>

          <label class="flex items-start gap-2.5 pt-0.5 cursor-pointer select-none">
            <input type="checkbox" id="modal-reg-accept-terms" required class="mt-0.5 w-4 h-4 rounded border-emerald-950/25 text-brand-700 focus:ring-brand-700 accent-[#034d37] shrink-0 cursor-pointer" />
            <span class="text-[11px] text-inkSecondary leading-relaxed">
              I agree to the
              <a href="/terms" target="_blank" rel="noopener" class="text-brand-700 font-semibold underline">Terms of Service</a>
              and
              <a href="/policy" target="_blank" rel="noopener" class="text-brand-700 font-semibold underline">Privacy Policy</a>.
            </span>
          </label>

          <button type="submit" id="modal-reg-submit" class="btn-brand w-full py-3 min-h-[44px] rounded-xl text-sm font-semibold mt-1">
            Create Property Account
          </button>

          <p class="text-[11px] text-center text-inkMuted pt-1">
            Need custom tables/rooms setup? <a href="/auth/register" class="font-semibold text-brand-700 hover:underline">Open full registration &rarr;</a>
          </p>
        </form>

        <!-- SIGN IN FORM -->
        <form id="modal-signin-form" onsubmit="handleRealLogin(event)" class="hidden mt-4 space-y-3.5">
          <div>
            <label for="login-modal-username" class="block text-xs font-semibold text-ink mb-1">Username <span aria-hidden="true">*</span></label>
            <input type="text" id="login-modal-username" name="username" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" required placeholder="e.g. spicehub or grandhorizon" class="w-full px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
          </div>

          <div>
            <label for="login-modal-password" class="block text-xs font-semibold text-ink mb-1">Password <span aria-hidden="true">*</span></label>
            <div class="relative">
              <input type="password" id="login-modal-password" name="password" autocomplete="current-password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white outline-none text-sm text-ink transition-all shadow-tray-inset" />
              <button type="button" onclick="toggleInputVisibility('login-modal-password', this)" aria-pressed="false" aria-label="Show password" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-inkMuted hover:text-ink rounded-lg">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <div id="modal-login-error" role="status" aria-live="polite" class="hidden p-2.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700"></div>

          <button type="submit" id="modal-login-submit" class="btn-brand w-full py-3 min-h-[44px] rounded-xl text-sm font-semibold">
            Sign In to {{ $settings['platform_name'] }}
          </button>

          <p class="text-[11px] text-center text-inkMuted pt-1">
            Waiter, Chef, or Front Desk? <a href="/auth/login?tab=staff" class="font-semibold text-brand-700 hover:underline">Staff Station PIN Login &rarr;</a>
          </p>
        </form>
      </div>
    </div>
  </dialog>

  <!-- TOAST NOTIFICATION STACK -->
  <div id="toast-stack" class="fixed bottom-5 right-5 z-[110] flex flex-col gap-2 pointer-events-none" aria-live="polite"></div>

  <!-- ========================================================= -->
  <!-- UI MICRO-INTERACTION & DB AUTH SCRIPT                     -->
  <!-- ========================================================= -->
  <script>
    // Progressive Enhancement Polyfill for Popover API (Only when unsupported)
    if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
      const s = document.createElement('script');
      s.src = 'https://unpkg.com/@oddbird/popover-polyfill@latest/dist/popover.min.js';
      document.head.appendChild(s);
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) {
        lucide.createIcons();
      }

      // Update header buttons cleanly if already logged in (without blocking landing view)
      const token = localStorage.getItem('token');
      const ownerStr = localStorage.getItem('owner');
      if (token && ownerStr) {
        try {
          const owner = JSON.parse(ownerStr);
          const role = (owner.role || '').toUpperCase();
          let dashUrl = '/dashboard';
          if (role === 'SUPER_ADMIN') dashUrl = '/superadmin';
          else if (owner.businessType === 'HOTEL') dashUrl = '/dashboard/hotel/rooms';

          const guestHeader = document.getElementById('header-guest-actions');
          const authHeader = document.getElementById('header-auth-actions');
          const dashLink = document.getElementById('header-dashboard-link');
          if (guestHeader && authHeader && dashLink) {
            guestHeader.classList.add('hidden');
            guestHeader.classList.remove('sm:flex');
            authHeader.classList.remove('hidden');
            authHeader.classList.add('sm:flex');
            dashLink.href = dashUrl;
          }

          const mobGuest = document.getElementById('mobile-guest-actions');
          const mobAuth = document.getElementById('mobile-auth-actions');
          const mobLink = document.getElementById('mobile-dashboard-link');
          if (mobGuest && mobAuth && mobLink) {
            mobGuest.classList.add('hidden');
            mobAuth.classList.remove('hidden');
            mobLink.href = dashUrl;
          }
        } catch (e) {}
      }

      // Smooth scroll reveal for layered sections (respecting reduced-motion)
      const reveals = document.querySelectorAll('.reveal');
      const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!prefersReduced && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('visible');
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.08 });
        reveals.forEach((el) => observer.observe(el));
      } else {
        reveals.forEach((el) => el.classList.add('visible'));
      }

      // Light-dismiss fallback for browsers lacking <dialog closedby="any">
      if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
          const r = dialog.getBoundingClientRect();
          return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
          let pressedOutside = false;
          dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
          dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && outside(e, dialog)) dialog.close();
          });
        }
      }
    });

    function closeMobilePopover() {
      const pop = document.getElementById('mobile-nav-popover');
      if (pop && typeof pop.hidePopover === 'function' && pop.matches(':popover-open')) {
        pop.hidePopover();
      }
    }

    // Monthly / Half-Yearly Pricing Switcher
    function setBilling(cycle) {
      const mBtn = document.getElementById('bill-m');
      const hyBtn = document.getElementById('bill-hy');
      const subnote = document.getElementById('billing-subnote');

      if (cycle === 'monthly') {
        mBtn.className = 'px-5 py-2 rounded-lg text-xs font-semibold bg-white text-ink shadow-micro transition-all';
        hyBtn.className = 'px-5 py-2 rounded-lg text-xs font-medium text-inkSecondary hover:text-ink transition-all flex items-center gap-1.5';
        if (subnote) subnote.textContent = 'Monthly billing • Upgrade or cancel anytime';
      } else {
        hyBtn.className = 'px-5 py-2 rounded-lg text-xs font-semibold bg-white text-ink shadow-micro transition-all flex items-center gap-1.5';
        mBtn.className = 'px-5 py-2 rounded-lg text-xs font-medium text-inkSecondary hover:text-ink transition-all';
        if (subnote) subnote.textContent = 'Half-yearly billing (6 months) • Custom or discounted 6-month rates';
      }

      document.querySelectorAll('.price-figure').forEach((el) => {
        if (el.dataset[cycle]) el.textContent = el.dataset[cycle];
      });

      document.querySelectorAll('.price-unit').forEach((el) => {
        if (el.dataset[cycle]) el.textContent = el.dataset[cycle];
      });

      document.querySelectorAll('.halfyearly-save-tag').forEach((tag) => {
        tag.classList.toggle('hidden', cycle !== 'halfyearly');
      });
    }

    // Filter Subscription Plans by Business Type
    function filterPlans(type) {
      document.querySelectorAll('.plan-filter-btn').forEach((btn) => {
        const active = btn.dataset.planFilter === type;
        btn.className = active
          ? 'plan-filter-btn px-3.5 py-1.5 rounded-lg text-[11px] font-semibold bg-brand-700 text-white transition-all'
          : 'plan-filter-btn px-3.5 py-1.5 rounded-lg text-[11px] font-medium text-inkSecondary hover:text-ink transition-all';
      });

      document.querySelectorAll('.plan-card').forEach((card) => {
        const cardType = card.dataset.planType;
        if (type === 'ALL' || cardType === type || cardType === 'ENTERPRISE') {
          card.classList.remove('hidden');
        } else {
          card.classList.add('hidden');
        }
      });
    }

    // Native <dialog> Modal Controls
    function openModal(mode, planContext = '', bizType = '') {
      const dialog = document.getElementById('vyora-modal');
      const tag = document.getElementById('modal-tag');
      const title = document.getElementById('modal-title');
      const desc = document.getElementById('modal-desc');
      const regForm = document.getElementById('modal-register-form');
      const loginForm = document.getElementById('modal-signin-form');
      const tabConnect = document.getElementById('modal-tab-connect');
      const tabSignin = document.getElementById('modal-tab-signin');

      document.getElementById('modal-reg-error')?.classList.add('hidden');
      document.getElementById('modal-login-error')?.classList.add('hidden');

      if (mode === 'signin') {
        tag.textContent = 'Partner Login';
        title.textContent = 'Log in to {{ addslashes($settings['platform_name']) }}';
        desc.textContent = 'Open your hotel rooms, QR menus, and kitchen orders dashboard.';
        regForm.classList.add('hidden');
        loginForm.classList.remove('hidden');
        tabSignin.className = 'py-2 rounded-lg bg-white text-ink shadow-micro transition-all';
        tabConnect.className = 'py-2 rounded-lg text-inkSecondary hover:text-ink transition-all';
      } else {
        tag.textContent = planContext || 'Connect with {{ addslashes($settings['platform_name']) }}';
        title.textContent = 'Get started with {{ addslashes($settings['platform_name']) }}';
        desc.textContent = 'Create your property account and launch your portal right away.';
        loginForm.classList.add('hidden');
        regForm.classList.remove('hidden');
        tabConnect.className = 'py-2 rounded-lg bg-white text-ink shadow-micro transition-all';
        tabSignin.className = 'py-2 rounded-lg text-inkSecondary hover:text-ink transition-all';
        if (bizType) {
          const sel = document.getElementById('reg-modal-type');
          if (sel) sel.value = bizType;
        }
      }

      if (!dialog.open) {
        dialog.showModal();
      }
      if (window.lucide) lucide.createIcons();
    }

    function closeModal() {
      const dialog = document.getElementById('vyora-modal');
      if (dialog && dialog.open) {
        dialog.close();
      }
    }

    function toggleInputVisibility(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(isHidden));
      btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
      const icon = btn.querySelector('i');
      if (icon) {
        icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
        if (window.lucide) lucide.createIcons();
      }
    }

    function redirectAfterLogin(owner) {
      const role = (owner.role || '').toUpperCase();
      const bType = owner.businessType;
      if (role === 'SUPER_ADMIN') window.location.href = '/superadmin';
      else if (role === 'CHEF') window.location.href = '/dashboard/kds';
      else if (role === 'WAITER') window.location.href = '/dashboard/orders';
      else if (role === 'CASHIER') window.location.href = '/dashboard/billing';
      else if (role === 'HOUSEKEEPING') window.location.href = '/dashboard/hotel/services';
      else if (role === 'FRONT_DESK' || bType === 'HOTEL') window.location.href = '/dashboard/hotel/rooms';
      else window.location.href = '/dashboard';
    }

    async function handleRealLogin(e) {
      e.preventDefault();
      const username = document.getElementById('login-modal-username').value.trim();
      const password = document.getElementById('login-modal-password').value;
      const btn = document.getElementById('modal-login-submit');
      const errBox = document.getElementById('modal-login-error');

      btn.disabled = true;
      btn.textContent = 'Signing in...';
      errBox.classList.add('hidden');

      try {
        const res = await fetch('/api/auth/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({ username, password }),
        });
        const data = await res.json();

        if (data.success && data.data) {
          localStorage.setItem('token', data.data.token);
          localStorage.setItem('owner', JSON.stringify(data.data.owner));
          document.cookie = `token=${data.data.token}; path=/; max-age=86400; SameSite=Lax`;
          showToast('Signed in', 'Opening your dashboard...');
          closeModal();
          setTimeout(() => redirectAfterLogin(data.data.owner), 400);
        } else {
          errBox.textContent = data.error?.message || 'Invalid username or password.';
          errBox.classList.remove('hidden');
        }
      } catch (err) {
        errBox.textContent = 'Unable to connect to server. Please try again.';
        errBox.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Sign In to {{ addslashes($settings['platform_name']) }}';
      }
    }

    async function handleRealRegister(e) {
      e.preventDefault();
      const restaurantName = document.getElementById('reg-modal-property').value.trim();
      const ownerName = document.getElementById('reg-modal-owner').value.trim();
      const username = document.getElementById('reg-modal-username').value.trim();
      const email = document.getElementById('reg-modal-email').value.trim();
      const businessType = document.getElementById('reg-modal-type').value;
      const password = document.getElementById('reg-modal-password').value;
      const btn = document.getElementById('modal-reg-submit');
      const errBox = document.getElementById('modal-reg-error');

      btn.disabled = true;
      btn.textContent = 'Setting up property...';
      errBox.classList.add('hidden');

      try {
        const res = await fetch('/api/auth/register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({
            restaurantName,
            ownerName,
            username,
            email,
            password,
            businessType,
            tableCount: businessType === 'HOTEL' ? 0 : 5,
            roomCount: businessType === 'RESTAURANT' ? 0 : 5,
          }),
        });
        const data = await res.json();

        if (data.success) {
          showToast('Account created', 'Signing you into your new portal...');
          // Automatically sign in the newly created property owner
          const loginRes = await fetch('/api/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ username, password }),
          });
          const loginData = await loginRes.json();
          if (loginData.success && loginData.data) {
            localStorage.setItem('token', loginData.data.token);
            localStorage.setItem('owner', JSON.stringify(loginData.data.owner));
            document.cookie = `token=${loginData.data.token}; path=/; max-age=86400; SameSite=Lax`;
            closeModal();
            setTimeout(() => redirectAfterLogin(loginData.data.owner), 450);
          } else {
            window.location.href = '/auth/login';
          }
        } else {
          errBox.textContent = data.error?.message || 'Registration failed. Please check your details.';
          errBox.classList.remove('hidden');
        }
      } catch (err) {
        errBox.textContent = 'Unable to connect to server. Please try again.';
        errBox.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Create Property Account';
      }
    }

    function showToast(title, message) {
      const stack = document.getElementById('toast-stack');
      const el = document.createElement('div');
      el.className = 'pointer-events-auto bg-brand-800 text-white px-4 py-3 rounded-xl shadow-layer-2 flex items-center gap-3 text-xs transform translate-y-3 opacity-0 transition-all duration-300 max-w-xs border border-white/10';
      el.innerHTML = `
        <span class="w-2 h-2 rounded-full bg-brand-500 shrink-0"></span>
        <div>
          <p class="font-semibold">${title}</p>
          <p class="text-emerald-100/80 text-[11px]">${message}</p>
        </div>
      `;
      stack.appendChild(el);
      requestAnimationFrame(() => el.classList.remove('translate-y-3', 'opacity-0'));
      setTimeout(() => {
        el.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => el.remove(), 300);
      }, 3200);
    }

    document.addEventListener('DOMContentLoaded', () => {
      const bar = document.getElementById('cookie-consent-bar');
      if (bar && localStorage.getItem('vyora_cookies_accepted') !== '1') {
        bar.classList.remove('hidden');
      }
    });

    function acceptCookies() {
      localStorage.setItem('vyora_cookies_accepted', '1');
      const bar = document.getElementById('cookie-consent-bar');
      if (bar) bar.classList.add('hidden');
    }
  </script>

  <!-- Simple Classic Cookie Consent Bar -->
  <div id="cookie-consent-bar" class="hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-gray-200 shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
      <p class="text-xs text-gray-700 leading-relaxed">
        We use essential cookies to keep your session secure and improve your experience. By continuing, you agree to our
        <a href="/policy" class="text-[#034d37] font-semibold underline">Privacy Policy</a> and
        <a href="/terms" class="text-[#034d37] font-semibold underline">Terms of Service</a>.
      </p>
      <button type="button" onclick="acceptCookies()" class="shrink-0 px-4 py-2.5 min-h-[44px] rounded-md bg-[#034d37] hover:bg-[#023828] text-white text-xs font-semibold transition-colors cursor-pointer">
        Accept Cookies
      </button>
    </div>
  </div>
</body>
</html>
