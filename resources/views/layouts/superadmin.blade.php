<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', \App\Models\PlatformSetting::get('platform_name', 'Vyora') . ' — Super Admin Control Plane')</title>
  <meta name="description" content="Vyora SaaS Super Admin Command Center for hospitality tenants, subscriptions, live operations, and platform configuration." />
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

  <!-- Vyora 2D SaaS Typography: Plus Jakarta Sans + Inter + JetBrains Mono -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />

  <!-- Lucide Icons (deferred) -->
  <script defer src="https://unpkg.com/lucide@latest"></script>

  <style>
    :root {
      --bg-base: #F6F9F7;
      --bg-surface: #FFFFFF;
      --accent: #064E3B;
      --accent-hover: #04382A;
      --accent-glow: #ECFDF5;
      --text-primary: #0F1C18;
      --text-secondary: #445750;
      --text-muted: #647871;
      --border: rgba(6, 40, 30, 0.10);
      --radius-sm: 10px;
      --radius-md: 14px;
      --radius-lg: 18px;
      --radius-xl: 22px;
    }

    body {
      background-color: #F6F9F7;
      color: #0F1C18;
      font-family: 'Inter', system-ui, sans-serif;
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    .saas-grid {
      background-image: radial-gradient(rgba(6, 78, 59, 0.075) 1px, transparent 1px);
      background-size: 22px 22px;
    }

    .ui-tray {
      background-color: #EBF1EE;
      border: 1px solid rgba(6, 40, 30, 0.07);
      box-shadow: inset 0 1px 2px rgba(6, 40, 30, 0.04);
    }

    .ui-sheet {
      background-color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(6, 40, 30, 0.06), 0 1px 2px rgba(6, 40, 30, 0.04), 0 6px 16px -4px rgba(6, 40, 30, 0.05);
      transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.24s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ui-sheet-hover:hover {
      transform: translateY(-2px);
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 0.18), 0 4px 8px rgba(6, 40, 30, 0.04), 0 14px 28px -6px rgba(6, 78, 59, 0.10);
    }

    .btn-brand {
      background: linear-gradient(180deg, #067A59 0%, #064E3B 100%);
      color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 0.95), 0 2px 5px rgba(6, 78, 59, 0.26), inset 0 1px 0 rgba(255, 255, 255, 0.22);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, filter 0.2s ease;
    }
    .btn-brand:hover:not(:disabled) {
      filter: brightness(1.06);
      transform: translateY(-1px);
      box-shadow: 0 0 0 1px rgba(4, 56, 42, 1), 0 6px 16px -3px rgba(6, 78, 59, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.28);
    }
    .btn-brand:active:not(:disabled) { transform: translateY(0.5px) scale(0.99); }
    .btn-brand:disabled { opacity: 0.65; cursor: not-allowed; }

    .btn-surface {
      background: linear-gradient(180deg, #FFFFFF 0%, #F8FAF9 100%);
      color: #0F1C18;
      box-shadow: 0 0 0 1px rgba(6, 40, 30, 0.10), 0 1px 2px rgba(6, 40, 30, 0.05), inset 0 1px 0 rgba(255, 255, 255, 1);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease;
    }
    .btn-surface:hover:not(:disabled) {
      background: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(6, 78, 59, 0.22), 0 4px 10px -2px rgba(6, 40, 30, 0.08);
    }

    .btn-ink {
      background: linear-gradient(180deg, #163027 0%, #0F1C18 100%);
      color: #FFFFFF;
      box-shadow: 0 0 0 1px rgba(15, 28, 24, 0.95), 0 2px 5px rgba(15, 28, 24, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.16);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, filter 0.2s ease;
    }
    .btn-ink:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); }

    :is(a, button, input, select, textarea, [tabindex]):focus-visible {
      outline: 2px solid #065F46;
      outline-offset: 2px;
    }

    /* Native Modal Dialogs + Scroll Containment (modern-web-guidance) */
    dialog.sa-dialog:modal {
      overscroll-behavior: contain;
      margin: auto;
      max-height: calc(100dvh - 2rem);
      max-width: min(var(--dialog-max-w, 34rem), calc(100vw - 1.5rem));
      width: 100%;
      border: 0;
      padding: 0;
      background: transparent;
      overflow: visible;
    }
    dialog.sa-dialog::backdrop {
      overflow: hidden;
      overscroll-behavior: contain;
      background: rgba(15, 28, 24, 0.45);
      backdrop-filter: blur(4px);
    }

    /* Native Swipeable Mobile Navigation Drawer (modern-web-guidance navigation-drawer) */
    dialog.Drawer {
      --drawer-width: min(20em, 82dvw, 100dvw - 24px);
      --drawer-backdrop: 0;
      inset: 0;
      width: auto;
      height: auto;
      max-width: none;
      max-height: none;
      margin: 0;
      padding: 0;
      background: transparent;
      border: 0;
      overflow: visible;
    }
    dialog.Drawer::backdrop {
      background: #0F1C18;
      opacity: calc(var(--drawer-backdrop) * 0.52);
    }
    .Drawer-scroller {
      position: relative;
      display: grid;
      grid-template-columns: var(--drawer-width) 100%;
      overflow-x: scroll;
      overscroll-behavior: none;
      scrollbar-width: none;
      scroll-snap-type: x mandatory;
    }
    @media (prefers-reduced-motion: no-preference) {
      .Drawer-scroller { scroll-behavior: smooth; }
    }
    .Drawer-scroller::after {
      content: '';
      scroll-snap-align: end;
      scroll-initial-target: nearest;
    }
    .Drawer-sheet {
      display: grid;
      grid-template-rows: auto 1fr auto;
      height: 100svh;
      background: #FFFFFF;
      color: #0F1C18;
      overflow-y: auto;
      scroll-snap-align: start;
      scrollbar-width: none;
      border-right: 1px solid rgba(6, 40, 30, 0.10);
      box-shadow: 0 20px 50px rgba(6, 40, 30, 0.18);
    }
    @supports (animation-timeline: scroll()) {
      dialog.Drawer {
        timeline-scope: --drawer-fade;
        animation: fade-drawer-backdrop linear both;
        animation-timeline: --drawer-fade;
      }
      .Drawer-scroller {
        scroll-timeline: --drawer-fade x;
      }
      @property --drawer-backdrop {
        syntax: '<number>';
        inherits: true;
        initial-value: 0;
      }
      @keyframes fade-drawer-backdrop {
        0% { --drawer-backdrop: 1; }
        100% { --drawer-backdrop: 0; }
      }
    }

    /* Utility & Scrollbar */
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    .tabular-nums { font-variant-numeric: tabular-nums; }

    /* Desktop Collapsible Icon-Rail Sidebar */
    #sa-desktop-sidebar {
      width: 264px;
    }
    @media (prefers-reduced-motion: no-preference) {
      #sa-desktop-sidebar {
        transition: width 0.22s cubic-bezier(0.22, 1, 0.36, 1);
      }
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar {
      width: 76px;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-sidebar-text,
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-sidebar-section-label,
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-gateway-card,
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-external-arrow {
      display: none;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-sidebar-header {
      padding-inline: 0.5rem;
      justify-content: center;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar #sa-sidebar-collapse-btn {
      display: none;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-nav-container {
      padding: 0.75rem 0.625rem;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-nav-link {
      justify-content: center;
      padding-inline: 0.5rem;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-sidebar-footer {
      padding: 0.75rem 0.625rem;
    }
    html[data-sa-sidebar="collapsed"] #sa-desktop-sidebar .sa-profile-row {
      flex-direction: column;
      justify-content: center;
      gap: 0.5rem;
      padding-inline: 0;
    }
    html[data-sa-sidebar="collapsed"] #sa-topbar-rail-icon {
      transform: rotate(180deg);
    }
  </style>

  <script>
    (function () {
      try {
        if (localStorage.getItem('vyora_sa_sidebar_collapsed') === '1') {
          document.documentElement.setAttribute('data-sa-sidebar', 'collapsed');
        }
      } catch (e) {}
    })();
  </script>

  @stack('styles')
</head>
<body class="antialiased min-h-screen bg-canvas text-ink saas-grid selection:bg-brand-700 selection:text-white">
@php
  $platformName = (string) \App\Models\PlatformSetting::get('platform_name', 'Vyora');
  $platformTagline = (string) \App\Models\PlatformSetting::get('tagline', 'Unified Hospitality OS');
  $gatewayMode = (string) \App\Models\PlatformSetting::get('payment_gateway_mode', 'manual');
@endphp

<div class="flex min-h-screen relative" id="superadmin-wrapper">
  <!-- Desktop Command Sidebar (Collapsible Full <-> Icon Rail) -->
  <aside id="sa-desktop-sidebar" aria-label="Super Admin Sidebar" class="hidden md:flex md:sticky top-0 left-0 h-screen shrink-0 flex-col justify-between bg-surface border-r border-emerald-950/10 z-30 overflow-hidden">
    <div class="flex flex-col flex-1 min-h-0 overflow-y-auto no-scrollbar">
      <!-- Brand Identity + Sidebar Collapse Control -->
      <div class="sa-sidebar-header px-4 h-16 border-b border-emerald-950/10 flex items-center justify-between gap-2 shrink-0">
        <a href="/superadmin" class="flex items-center gap-2.5 group min-w-0" title="{{ $platformName }} Admin">
          <x-vyora-logo size="sm" class="group-hover:scale-[1.03] transition-transform" />
          <div class="sa-sidebar-text min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="font-display font-extrabold text-base tracking-[-0.03em] text-ink truncate">{{ $platformName }}</span>
              <span class="px-1.5 py-0.5 rounded bg-brand-700 text-white font-mono text-[9px] font-semibold uppercase tracking-wider shrink-0">ADMIN</span>
            </div>
            <p class="text-[10px] text-inkMuted truncate">{{ $platformTagline }}</p>
          </div>
        </a>
        <button type="button" id="sa-sidebar-collapse-btn" onclick="toggleSaDesktopSidebar()" title="Collapse sidebar to icon rail" aria-label="Collapse sidebar to icon rail" aria-expanded="true" aria-controls="sa-desktop-sidebar" class="p-1.5 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas transition shrink-0">
          <i data-lucide="panel-left-close" class="w-4 h-4"></i>
        </button>
      </div>

      <!-- Command Center Navigation -->
      <nav aria-label="Primary Admin Navigation" class="sa-nav-container p-3.5 space-y-5 flex-1">
        <div>
          <p class="sa-sidebar-section-label px-3 mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Control Plane</p>
          <div class="space-y-1">
            <a href="/superadmin" title="Executive Overview" @if(request()->is('superadmin')) aria-current="page" @endif class="sa-nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->is('superadmin') ? 'bg-brand-700 text-white shadow-sm' : 'text-inkSecondary hover:bg-canvas hover:text-ink' }}">
              <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
              <span class="sa-sidebar-text truncate">Executive Overview</span>
            </a>

            <a href="/superadmin/restaurants" title="Tenants & Properties" @if(request()->is('superadmin/restaurants*')) aria-current="page" @endif class="sa-nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->is('superadmin/restaurants*') ? 'bg-brand-700 text-white shadow-sm' : 'text-inkSecondary hover:bg-canvas hover:text-ink' }}">
              <i data-lucide="building-2" class="w-4 h-4 shrink-0"></i>
              <span class="sa-sidebar-text truncate">Tenants &amp; Properties</span>
            </a>

            <a href="/superadmin/activity" title="Live Activity & Network" @if(request()->is('superadmin/activity*')) aria-current="page" @endif class="sa-nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->is('superadmin/activity*') ? 'bg-brand-700 text-white shadow-sm' : 'text-inkSecondary hover:bg-canvas hover:text-ink' }}">
              <i data-lucide="activity" class="w-4 h-4 shrink-0"></i>
              <span class="sa-sidebar-text truncate">Live Activity &amp; Network</span>
            </a>

            <a href="/superadmin/settings" title="Plans & SaaS Settings" @if(request()->is('superadmin/settings*')) aria-current="page" @endif class="sa-nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->is('superadmin/settings*') ? 'bg-brand-700 text-white shadow-sm' : 'text-inkSecondary hover:bg-canvas hover:text-ink' }}">
              <i data-lucide="sliders" class="w-4 h-4 shrink-0"></i>
              <span class="sa-sidebar-text truncate">Plans &amp; SaaS Settings</span>
            </a>
          </div>
        </div>

        <div>
          <p class="sa-sidebar-section-label px-3 mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Quick Shortcuts</p>
          <div class="space-y-1">
            <a href="/superadmin/settings?tab=plans" title="Subscription Tiers" class="sa-nav-link flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-inkSecondary hover:bg-canvas hover:text-ink transition">
              <i data-lucide="layers" class="w-4 h-4 shrink-0 text-brand-600"></i>
              <span class="sa-sidebar-text truncate">Subscription Tiers</span>
            </a>
            <a href="/superadmin/settings?tab=gateways" title="Billing Gateways" class="sa-nav-link flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-inkSecondary hover:bg-canvas hover:text-ink transition">
              <i data-lucide="credit-card" class="w-4 h-4 shrink-0 text-brand-600"></i>
              <span class="sa-sidebar-text truncate">Billing Gateways</span>
            </a>
            <a href="/superadmin/settings?tab=realtime" title="System Diagnostics" class="sa-nav-link flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-inkSecondary hover:bg-canvas hover:text-ink transition">
              <i data-lucide="cpu" class="w-4 h-4 shrink-0 text-brand-600"></i>
              <span class="sa-sidebar-text truncate">System Diagnostics</span>
            </a>
          </div>
        </div>

        <div>
          <p class="sa-sidebar-section-label px-3 mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Public Surfaces</p>
          <div class="space-y-1">
            <a href="/" target="_blank" rel="noopener" title="Platform Landing" class="sa-nav-link flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-medium text-inkSecondary hover:bg-canvas hover:text-ink transition">
              <span class="flex items-center gap-2.5 min-w-0">
                <i data-lucide="globe" class="w-4 h-4 shrink-0 text-inkMuted"></i>
                <span class="sa-sidebar-text truncate">Platform Landing</span>
              </span>
              <i data-lucide="arrow-up-right" class="sa-external-arrow w-3.5 h-3.5 text-inkMuted shrink-0"></i>
            </a>
            <a href="/takeaway" target="_blank" rel="noopener" title="Takeaway Directory" class="sa-nav-link flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-medium text-inkSecondary hover:bg-canvas hover:text-ink transition">
              <span class="flex items-center gap-2.5 min-w-0">
                <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0 text-inkMuted"></i>
                <span class="sa-sidebar-text truncate">Takeaway Directory</span>
              </span>
              <i data-lucide="arrow-up-right" class="sa-external-arrow w-3.5 h-3.5 text-inkMuted shrink-0"></i>
            </a>
          </div>
        </div>
      </nav>
    </div>

    <!-- Sidebar Environment & Admin Profile Footer -->
    <div class="sa-sidebar-footer p-3.5 border-t border-emerald-950/10 space-y-2.5 shrink-0 bg-canvas/50">
      <div class="sa-gateway-card p-2.5 rounded-xl bg-white border border-emerald-950/10 shadow-micro">
        <div class="flex items-center justify-between text-[11px] font-medium">
          <span class="flex items-center gap-1.5 text-inkSecondary">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Gateway Mode
          </span>
          <span class="font-mono font-bold uppercase text-brand-700">{{ $gatewayMode }}</span>
        </div>
      </div>

      <div class="sa-profile-row flex items-center justify-between gap-2 px-1">
        <div class="flex items-center gap-2.5 min-w-0" title="Platform Admin">
          <div class="w-8 h-8 rounded-lg bg-brand-700 text-white font-display font-bold text-xs flex items-center justify-center shrink-0" id="sa-avatar-initial">S</div>
          <div class="sa-sidebar-text min-w-0">
            <p class="text-xs font-bold text-ink truncate" id="sa-admin-name">Platform Admin</p>
            <p class="text-[10px] font-mono text-inkMuted truncate" id="sa-admin-email">@superadmin</p>
          </div>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" onclick="openSaPasswordModal()" title="Change Admin Password" aria-label="Change Super Admin password" class="p-2 rounded-lg text-inkSecondary hover:text-brand-700 hover:bg-brand-50 border border-transparent hover:border-brand-200 transition min-h-[36px] min-w-[36px] flex items-center justify-center shrink-0">
            <i data-lucide="key-round" class="w-4 h-4"></i>
          </button>
          <button type="button" onclick="handleLogout()" title="Sign Out" aria-label="Sign out of Super Admin" class="p-2 rounded-lg text-red-600 hover:bg-red-50 border border-transparent hover:border-red-200 transition min-h-[36px] min-w-[36px] flex items-center justify-center shrink-0">
            <i data-lucide="log-out" class="w-4 h-4"></i>
          </button>
        </div>
      </div>
    </div>
  </aside>

  <!-- Mobile Swipeable Drawer (<dialog class="Drawer">) -->
  <dialog class="Drawer md:hidden" id="sa-mobile-drawer" aria-label="Admin navigation drawer">
    <div class="Drawer-scroller">
      <nav class="Drawer-sheet p-4">
        <div class="flex items-center justify-between pb-3.5 border-b border-emerald-950/10">
          <div class="flex items-center gap-2.5">
            <x-vyora-logo size="sm" />
            <div>
              <p class="font-display font-bold text-sm text-ink">{{ $platformName }} Admin</p>
              <p class="text-[10px] font-mono text-inkMuted">Control Plane</p>
            </div>
          </div>
          <button type="button" id="sa-drawer-close" autofocus aria-label="Close navigation menu" class="p-2 rounded-lg hover:bg-canvas text-inkMuted hover:text-ink min-h-[44px] min-w-[44px] flex items-center justify-center">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <div class="py-4 space-y-4 overflow-y-auto">
          <div class="space-y-1">
            <p class="px-2 font-mono text-[10px] font-semibold uppercase tracking-wider text-inkMuted">Pages</p>
            <a href="/superadmin" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold {{ request()->is('superadmin') ? 'bg-brand-700 text-white' : 'text-inkSecondary hover:bg-canvas' }}">
              <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Overview
            </a>
            <a href="/superadmin/restaurants" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold {{ request()->is('superadmin/restaurants*') ? 'bg-brand-700 text-white' : 'text-inkSecondary hover:bg-canvas' }}">
              <i data-lucide="building-2" class="w-4 h-4"></i> Tenants &amp; Properties
            </a>
            <a href="/superadmin/activity" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold {{ request()->is('superadmin/activity*') ? 'bg-brand-700 text-white' : 'text-inkSecondary hover:bg-canvas' }}">
              <i data-lucide="activity" class="w-4 h-4"></i> Live Activity
            </a>
            <a href="/superadmin/settings" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold {{ request()->is('superadmin/settings*') ? 'bg-brand-700 text-white' : 'text-inkSecondary hover:bg-canvas' }}">
              <i data-lucide="sliders" class="w-4 h-4"></i> Plans &amp; Settings
            </a>
          </div>
          <div class="space-y-1 pt-2 border-t border-emerald-950/10">
            <p class="px-2 font-mono text-[10px] font-semibold uppercase tracking-wider text-inkMuted">Portals</p>
            <a href="/" target="_blank" rel="noopener" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-inkSecondary hover:bg-canvas">
              <i data-lucide="globe" class="w-4 h-4"></i> Public Landing
            </a>
            <a href="/takeaway" target="_blank" rel="noopener" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-inkSecondary hover:bg-canvas">
              <i data-lucide="shopping-bag" class="w-4 h-4"></i> Takeaway Directory
            </a>
          </div>
        </div>

        <div class="pt-3 border-t border-emerald-950/10 space-y-2">
          <button type="button" onclick="toggleMobileSidebar(); openSaPasswordModal()" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl text-xs font-bold text-ink bg-canvas hover:bg-brand-50 border border-emerald-950/10 transition min-h-[44px]">
            <i data-lucide="key-round" class="w-4 h-4 text-brand-700"></i> Change Password
          </button>
          <button type="button" onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 transition min-h-[44px]">
            <i data-lucide="log-out" class="w-4 h-4"></i> Sign Out
          </button>
        </div>
      </nav>
    </div>
  </dialog>

  <!-- Main Workspace Container -->
  <div class="flex-1 flex flex-col min-w-0 pb-20 md:pb-8">
    <!-- Topbar Command Header -->
    <header class="sticky top-0 z-20 h-16 px-4 sm:px-6 lg:px-8 bg-canvas/90 backdrop-blur-md border-b border-emerald-950/10 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <button type="button" id="sa-drawer-open" aria-label="Open navigation menu" aria-expanded="false" aria-controls="sa-mobile-drawer" class="md:hidden p-2 rounded-xl btn-surface min-h-[44px] min-w-[44px] flex items-center justify-center">
          <i data-lucide="menu" class="w-5 h-5 text-ink"></i>
        </button>
        <button type="button" id="sa-topbar-rail-btn" onclick="toggleSaDesktopSidebar()" aria-label="Collapse sidebar to icon rail" aria-expanded="true" aria-controls="sa-desktop-sidebar" title="Toggle sidebar width" class="hidden md:inline-flex p-2 rounded-xl btn-surface min-h-[40px] min-w-[40px] items-center justify-center shrink-0">
          <i data-lucide="panel-left-close" id="sa-topbar-rail-icon" class="w-4 h-4 text-ink transition-transform duration-200"></i>
        </button>
        <div class="min-w-0">
          <div class="flex items-center gap-2 text-[10px] font-mono font-semibold uppercase tracking-wider text-inkMuted">
            <span>{{ $platformName }} OS</span>
            <span>/</span>
            <span class="text-brand-700">@yield('breadcrumb', 'Control Plane')</span>
          </div>
          <h1 class="font-display font-extrabold text-base sm:text-lg lg:text-xl tracking-[-0.02em] text-ink truncate">
            @yield('page_title', 'Platform Overview')
          </h1>
        </div>
      </div>

      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <!-- Global Quick Command Trigger -->
        <button type="button" onclick="openCommandDialog()" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 min-h-[40px]" title="Quick jump & search (Ctrl+K)">
          <i data-lucide="search" class="w-3.5 h-3.5 text-inkMuted"></i>
          <span class="hidden sm:inline text-inkSecondary">Quick Jump</span>
          <kbd class="hidden md:inline-block px-1.5 py-0.5 rounded bg-canvas border border-emerald-950/10 font-mono text-[10px] text-inkMuted">Ctrl K</kbd>
        </button>

        @yield('topbar_actions')

        <!-- Super Admin Status Pill -->
        <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white shadow-micro border border-emerald-950/10 text-[11px] font-mono font-semibold text-brand-700">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
          <span>SUPER ADMIN</span>
        </div>
      </div>
    </header>

    <!-- Main View Body -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1400px] w-full mx-auto">
      @yield('superadmin_content')
    </main>
  </div>

  <!-- Mobile Bottom Navigation Dock -->
  <nav aria-label="Mobile bottom navigation" class="md:hidden fixed bottom-0 left-0 right-0 z-20 bg-white/95 backdrop-blur-md border-t border-emerald-950/10 h-16 grid grid-cols-4 px-1 shadow-layer-2">
    <a href="/superadmin" class="flex flex-col items-center justify-center gap-1 text-[10px] font-semibold min-h-[44px] {{ request()->is('superadmin') ? 'text-brand-700 font-bold' : 'text-inkMuted' }}">
      <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
      <span>Overview</span>
    </a>
    <a href="/superadmin/restaurants" class="flex flex-col items-center justify-center gap-1 text-[10px] font-semibold min-h-[44px] {{ request()->is('superadmin/restaurants*') ? 'text-brand-700 font-bold' : 'text-inkMuted' }}">
      <i data-lucide="building-2" class="w-4 h-4"></i>
      <span>Tenants</span>
    </a>
    <a href="/superadmin/activity" class="flex flex-col items-center justify-center gap-1 text-[10px] font-semibold min-h-[44px] {{ request()->is('superadmin/activity*') ? 'text-brand-700 font-bold' : 'text-inkMuted' }}">
      <i data-lucide="activity" class="w-4 h-4"></i>
      <span>Activity</span>
    </a>
    <a href="/superadmin/settings" class="flex flex-col items-center justify-center gap-1 text-[10px] font-semibold min-h-[44px] {{ request()->is('superadmin/settings*') ? 'text-brand-700 font-bold' : 'text-inkMuted' }}">
      <i data-lucide="sliders" class="w-4 h-4"></i>
      <span>Settings</span>
    </a>
  </nav>
</div>

<!-- Quick Command Palette Dialog (Ctrl+K) -->
<dialog id="sa-command-dialog" closedby="any" aria-labelledby="sa-cmd-title" class="sa-dialog" style="--dialog-max-w: 36rem;">
  <div class="ui-tray rounded-[24px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[18px] overflow-hidden">
      <div class="flex items-center gap-3 px-4 py-3 border-b border-emerald-950/10">
        <i data-lucide="terminal" class="w-4 h-4 text-brand-700 shrink-0"></i>
        <h2 id="sa-cmd-title" class="sr-only">Quick Command Palette</h2>
        <input type="search" id="sa-cmd-input" autofocus placeholder="Jump to page or search property by name / @username..." oninput="renderCommandResults()" class="flex-1 bg-transparent text-sm text-ink placeholder-inkMuted focus:outline-none">
        <button type="button" onclick="closeSaDialog('sa-command-dialog')" aria-label="Close palette" class="px-2 py-1 rounded-lg bg-canvas border border-emerald-950/10 font-mono text-[10px] text-inkMuted hover:text-ink">ESC</button>
      </div>
      <div id="sa-cmd-results" class="max-h-80 overflow-y-auto p-2 space-y-1 text-xs">
        <div class="p-4 text-center text-inkMuted">Type to filter pages or tenants...</div>
      </div>
    </div>
  </div>
</dialog>

<!-- Super Admin Change Password Dialog -->
<dialog id="sa-password-modal" closedby="any" aria-labelledby="sa-pwd-title" class="sa-dialog" style="--dialog-max-w: 28rem;">
  <div class="ui-tray rounded-[24px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[18px] p-6">
      <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-emerald-950/10 mb-4">
        <div>
          <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Account Security</span>
          <h2 id="sa-pwd-title" class="font-display font-bold text-lg text-ink">Change Admin Password</h2>
        </div>
        <button type="button" onclick="closeSaDialog('sa-password-modal')" aria-label="Close password modal" class="p-2 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[40px] min-w-[40px] flex items-center justify-center">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form onsubmit="submitSaPasswordChange(event)" class="space-y-4">
        <div>
          <label for="sa-current-pwd" class="block text-xs font-semibold text-ink mb-1">Current Password *</label>
          <input type="password" id="sa-current-pwd" required autocomplete="current-password" placeholder="Enter current password" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink min-h-[42px]">
        </div>

        <div>
          <label for="sa-new-pwd" class="block text-xs font-semibold text-ink mb-1">New Password * <span class="font-normal text-inkMuted">(min 6 chars)</span></label>
          <input type="password" id="sa-new-pwd" required minlength="6" autocomplete="new-password" placeholder="Create strong new password" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink min-h-[42px]">
        </div>

        <div>
          <label for="sa-confirm-pwd" class="block text-xs font-semibold text-ink mb-1">Confirm New Password *</label>
          <input type="password" id="sa-confirm-pwd" required minlength="6" autocomplete="new-password" placeholder="Re-enter new password" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink min-h-[42px]">
        </div>

        <p id="sa-pwd-error" class="hidden text-xs font-semibold text-red-600 bg-red-50 border border-red-200 rounded-xl px-3 py-2"></p>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-emerald-950/10">
          <button type="button" onclick="closeSaDialog('sa-password-modal')" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px]">Cancel</button>
          <button type="submit" id="sa-pwd-submit-btn" class="btn-brand px-5 py-2 rounded-xl text-xs font-bold min-h-[40px]">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</dialog>

<script>
  // Enforce Super Admin auth & hydrate identity
  (function initSuperAdminAuth() {
    const token = localStorage.getItem('token') || localStorage.getItem('qrestro_token');
    const ownerStr = localStorage.getItem('owner');
    if (!token || !ownerStr) {
      window.location.href = '/auth/login';
      return;
    }
    try {
      const owner = JSON.parse(ownerStr);
      if (owner.role !== 'SUPER_ADMIN') {
        window.location.href = '/dashboard';
        return;
      }
      window.__saOwner = owner;
    } catch (e) {
      window.location.href = '/auth/login';
    }
  })();

  window.getAuthToken = function() {
    return localStorage.getItem('token') || localStorage.getItem('qrestro_token') || '';
  };

  window.getAuthHeader = function() {
    return {
      'Authorization': 'Bearer ' + window.getAuthToken(),
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    };
  };

  window.escHtml = function(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
  };

  window.formatPlanPrice = function(val) {
    const num = Math.round((Number(val ?? 0) + Number.EPSILON) * 100) / 100;
    if (!Number.isFinite(num)) return '0';
    return Number.isInteger(num) ? String(num) : num.toFixed(2);
  };

  window.formatMoney = function(val, sym = '₹') {
    const num = Number(val ?? 0);
    if (!Number.isFinite(num)) return sym + '0.00';
    return sym + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  window.timeAgo = function(iso) {
    if (!iso) return '—';
    const diffSec = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
    if (diffSec < 60) return 'just now';
    if (diffSec < 3600) return Math.floor(diffSec / 60) + 'm ago';
    if (diffSec < 86400) return Math.floor(diffSec / 3600) + 'h ago';
    return Math.floor(diffSec / 86400) + 'd ago';
  };

  window.showToast = function(message, type = 'success') {
    let toast = document.getElementById('global-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'global-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      toast.style.cssText = 'position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(12px);z-index:9999;background:rgba(15,28,24,0.95);backdrop-filter:blur(16px);color:#fff;padding:10px 18px;border-radius:9999px;box-shadow:0 12px 32px -4px rgba(6,40,30,0.35),0 0 0 1px rgba(255,255,255,0.16);font-weight:600;font-size:13px;transition:all 0.3s cubic-bezier(0.22,1,0.36,1);opacity:0;pointer-events:none;display:flex;align-items:center;gap:9px;max-width:92vw;';
      document.body.appendChild(toast);
    }
    const iconSvg = type === 'error'
      ? '<svg class="w-4 h-4 text-red-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
      : '<svg class="w-4 h-4 text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>';
    toast.innerHTML = iconSvg + '<span class="truncate">' + window.escHtml(message) + '</span>';
    toast.style.opacity = '1';
    toast.style.transform = 'translateX(-50%) translateY(0)';
    clearTimeout(window.__toastTimeout);
    window.__toastTimeout = setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(-50%) translateY(12px)';
    }, 3400);
  };

  window.openSaDialog = function(idOrEl) {
    const dlg = typeof idOrEl === 'string' ? document.getElementById(idOrEl) : idOrEl;
    if (!dlg || dlg.open) return;
    dlg.showModal();
    if (window.lucide) lucide.createIcons();
  };

  window.closeSaDialog = function(idOrEl) {
    const dlg = typeof idOrEl === 'string' ? document.getElementById(idOrEl) : idOrEl;
    if (dlg && dlg.open) dlg.close();
  };

  // Fallback light-dismiss for Safari (modern-web-guidance light-dismiss-a-dialog)
  window.setupSaDialogs = function() {
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
        if (dialog.dataset.lightDismissBound) continue;
        dialog.dataset.lightDismissBound = '1';
        let pressedOutside = false;
        const outside = (e) => {
          const r = dialog.getBoundingClientRect();
          return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e); });
        dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e)) dialog.close(); });
      }
    }
  };

  // Quick Command Palette
  let cmdTenantsCache = null;
  const cmdStaticRoutes = [
    { label: 'Executive Overview & Revenue Analytics', sub: '/superadmin', href: '/superadmin', icon: 'layout-dashboard' },
    { label: 'Tenants & Subscriptions', sub: '/superadmin/restaurants', href: '/superadmin/restaurants', icon: 'building-2' },
    { label: 'Live Cross-Tenant Orders, Stays & Network', sub: '/superadmin/activity', href: '/superadmin/activity', icon: 'activity' },
    { label: 'White-Label Branding & Customizations', sub: '/superadmin/settings?tab=branding', href: '/superadmin/settings?tab=branding', icon: 'palette' },
    { label: 'Subscription Tiers & Half-Yearly Pricing', sub: '/superadmin/settings?tab=plans', href: '/superadmin/settings?tab=plans', icon: 'layers' },
    { label: 'Payment Gateways (Razorpay / Stripe)', sub: '/superadmin/settings?tab=gateways', href: '/superadmin/settings?tab=gateways', icon: 'credit-card' },
    { label: 'Live Sync & Infrastructure Diagnostics', sub: '/superadmin/settings?tab=realtime', href: '/superadmin/settings?tab=realtime', icon: 'cpu' },
    { label: 'Change Admin Password', sub: 'Security', action: 'openSaPasswordModal', icon: 'key-round' },
  ];

  async function openCommandDialog() {
    const dlg = document.getElementById('sa-command-dialog');
    const input = document.getElementById('sa-cmd-input');
    input.value = '';
    openSaDialog(dlg);
    renderCommandResults();
    if (!cmdTenantsCache) {
      try {
        const res = await fetch('/api/superadmin/restaurants', { headers: window.getAuthHeader() });
        const json = await res.json();
        if (json.success && Array.isArray(json.data)) {
          cmdTenantsCache = json.data;
          renderCommandResults();
        }
      } catch (e) {}
    }
  }

  function renderCommandResults() {
    const q = (document.getElementById('sa-cmd-input')?.value || '').toLowerCase().trim();
    const box = document.getElementById('sa-cmd-results');
    if (!box) return;

    const routes = cmdStaticRoutes.filter(r => !q || r.label.toLowerCase().includes(q) || r.sub.toLowerCase().includes(q));
    const tenants = (cmdTenantsCache || []).filter(t =>
      !q || (t.restaurantName || '').toLowerCase().includes(q) || (t.username || '').toLowerCase().includes(q)
    ).slice(0, 6);

    let html = '';
    if (tenants.length) {
      html += '<p class="px-2.5 py-1 font-mono text-[10px] uppercase tracking-wider text-inkMuted">Tenants</p>';
      html += tenants.map(t => `
        <a href="/superadmin/restaurants?inspect=${encodeURIComponent(t.id)}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl hover:bg-canvas transition">
          <div class="min-w-0">
            <p class="font-semibold text-ink truncate">${window.escHtml(t.restaurantName)}</p>
            <p class="font-mono text-[10px] text-inkMuted">@${window.escHtml(t.username)} • ${window.escHtml(t.businessType)} • ${window.escHtml(t.plan?.tier || 'No Plan')}</p>
          </div>
          <span class="px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-mono text-[10px] font-semibold">Inspect</span>
        </a>
      `).join('');
    }
    if (routes.length) {
      html += '<p class="px-2.5 pt-2 pb-1 font-mono text-[10px] uppercase tracking-wider text-inkMuted">Control Plane Pages</p>';
      html += routes.map(r => r.action
        ? `<button type="button" onclick="closeSaDialog('sa-command-dialog'); window['${r.action}']();" class="w-full text-left flex items-center justify-between gap-2 px-3 py-2 rounded-xl hover:bg-canvas transition">
            <span class="flex items-center gap-2.5 font-medium text-ink">
              <i data-lucide="${r.icon}" class="w-3.5 h-3.5 text-brand-700"></i>
              ${window.escHtml(r.label)}
            </span>
            <span class="font-mono text-[10px] text-inkMuted">${window.escHtml(r.sub)}</span>
          </button>`
        : `<a href="${r.href}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl hover:bg-canvas transition">
            <span class="flex items-center gap-2.5 font-medium text-ink">
              <i data-lucide="${r.icon}" class="w-3.5 h-3.5 text-brand-700"></i>
              ${window.escHtml(r.label)}
            </span>
            <span class="font-mono text-[10px] text-inkMuted">${window.escHtml(r.sub)}</span>
          </a>`).join('');
    }
    if (!html) {
      html = '<div class="p-6 text-center text-inkMuted">No matching pages or tenants.</div>';
    }
    box.innerHTML = html;
    if (window.lucide) lucide.createIcons();
  }

  window.openSaPasswordModal = function() {
    const errEl = document.getElementById('sa-pwd-error');
    if (errEl) { errEl.textContent = ''; errEl.classList.add('hidden'); }
    ['sa-current-pwd', 'sa-new-pwd', 'sa-confirm-pwd'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    window.openSaDialog('sa-password-modal');
    setTimeout(() => document.getElementById('sa-current-pwd')?.focus(), 60);
  };

  async function submitSaPasswordChange(e) {
    e.preventDefault();
    const currentPassword = document.getElementById('sa-current-pwd').value;
    const newPassword = document.getElementById('sa-new-pwd').value;
    const confirmPassword = document.getElementById('sa-confirm-pwd').value;
    const errEl = document.getElementById('sa-pwd-error');
    const btn = document.getElementById('sa-pwd-submit-btn');

    const showErr = (msg) => {
      if (errEl) {
        errEl.textContent = msg;
        errEl.classList.remove('hidden');
      }
      window.showToast?.(msg, 'error');
    };

    if (errEl) errEl.classList.add('hidden');

    if (newPassword.length < 6) {
      showErr('New password must be at least 6 characters.');
      return;
    }
    if (newPassword !== confirmPassword) {
      showErr('New password and confirmation do not match.');
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Updating...';
    try {
      const res = await fetch('/api/auth/change-password', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ currentPassword, newPassword })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.closeSaDialog('sa-password-modal');
        window.showToast('Super Admin password updated successfully!', 'success');
      } else {
        showErr(data.error?.message || data.message || 'Could not update password');
      }
    } catch (err) {
      showErr('Network error while updating password');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Update Password';
    }
  }

  function handleLogout() {
    localStorage.removeItem('token');
    localStorage.removeItem('qrestro_token');
    localStorage.removeItem('owner');
    document.cookie = "token=; path=/; expires=Thu, 01 Jan 1970 00:00:00 UTC; SameSite=Lax";
    window.location.href = '/auth/login';
  }

  window.toggleSaDesktopSidebar = function() {
    const html = document.documentElement;
    const isCollapsed = html.getAttribute('data-sa-sidebar') === 'collapsed';
    if (isCollapsed) {
      html.removeAttribute('data-sa-sidebar');
      localStorage.setItem('vyora_sa_sidebar_collapsed', '0');
    } else {
      html.setAttribute('data-sa-sidebar', 'collapsed');
      localStorage.setItem('vyora_sa_sidebar_collapsed', '1');
    }
    syncSaSidebarButtons(!isCollapsed);
  };

  function syncSaSidebarButtons(collapsed) {
    const label = collapsed ? 'Expand sidebar navigation' : 'Collapse sidebar to icon rail';
    const expanded = collapsed ? 'false' : 'true';
    ['sa-sidebar-collapse-btn', 'sa-topbar-rail-btn'].forEach(id => {
      const btn = document.getElementById(id);
      if (btn) {
        btn.setAttribute('aria-expanded', expanded);
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    syncSaSidebarButtons(document.documentElement.getAttribute('data-sa-sidebar') === 'collapsed');
    if (window.lucide) lucide.createIcons();
    window.setupSaDialogs();

    // Populate admin identity in sidebar
    const o = window.__saOwner;
    if (o) {
      const nameEl = document.getElementById('sa-admin-name');
      const emailEl = document.getElementById('sa-admin-email');
      const avEl = document.getElementById('sa-avatar-initial');
      if (nameEl) nameEl.textContent = o.ownerName || 'Platform Admin';
      if (emailEl) emailEl.textContent = '@' + (o.username || 'superadmin');
      if (avEl) avEl.textContent = (o.ownerName || o.username || 'S').charAt(0).toUpperCase();
    }

    // Keyboard shortcut Ctrl+K / Cmd+K
    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        openCommandDialog();
      }
    });

    // Swipeable Mobile Drawer logic (modern-web-guidance navigation-drawer)
    const drawer = document.getElementById('sa-mobile-drawer');
    const openBtn = document.getElementById('sa-drawer-open');
    const closeBtn = document.getElementById('sa-drawer-close');
    if (drawer && openBtn && closeBtn) {
      const scroller = drawer.querySelector('.Drawer-scroller');
      const sheet = drawer.querySelector('.Drawer-sheet');

      if (!CSS.supports('animation-timeline: scroll()')) {
        scroller.addEventListener('scroll', () => {
          const ratio = 1 - scroller.scrollLeft / Math.max(1, sheet.offsetWidth);
          drawer.style.setProperty('--drawer-backdrop', String(Math.max(0, Math.min(1, ratio))));
        });
      }

      async function openDrawer() {
        drawer.showModal();
        if (!CSS.supports('scroll-initial-target', 'nearest')) {
          scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'instant' });
          await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
        }
        scroller.scrollTo({ left: 0, behavior: 'auto' });
      }

      function closeDrawer() {
        scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'auto' });
      }

      const visibleThreshold = 1 / Math.max(1, window.innerWidth);
      const observer = new IntersectionObserver((entries) => {
        const entry = entries.at(-1);
        if (entry.intersectionRatio < visibleThreshold && drawer.open) {
          drawer.close();
          openBtn.setAttribute('aria-expanded', 'false');
        }
        if (entry.intersectionRatio === 1) {
          openBtn.setAttribute('aria-expanded', 'true');
        }
      }, { root: drawer, threshold: [visibleThreshold, 1] });
      observer.observe(sheet);

      openBtn.addEventListener('click', openDrawer);
      closeBtn.addEventListener('click', closeDrawer);
      drawer.addEventListener('click', (event) => {
        if (!sheet.contains(event.target)) closeDrawer();
      });
      drawer.addEventListener('cancel', (event) => {
        if (event.cancelable) {
          event.preventDefault();
          closeDrawer();
        }
      });
    }
  });
</script>
@stack('scripts')
</body>
</html>
