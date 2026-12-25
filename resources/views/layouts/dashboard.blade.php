@extends('layouts.app')

@push('styles')
<style>
  @view-transition {
    navigation: auto;
  }
  #main-sidebar {
    view-transition-name: main-sidebar;
  }
  #dashboard-topbar {
    view-transition-name: dashboard-topbar;
  }
  ::view-transition-old(main-sidebar),
  ::view-transition-new(main-sidebar) {
    animation: none;
    mix-blend-mode: normal;
  }
  ::view-transition-old(dashboard-topbar),
  ::view-transition-new(dashboard-topbar) {
    animation: none;
    mix-blend-mode: normal;
  }

  /* Clean subtle scrollbar for sidebar */
  .sidebar-scroll {
    scrollbar-width: none;
    -ms-overflow-style: none;
  }
  .sidebar-scroll::-webkit-scrollbar {
    display: none;
  }

  /* Polished Collapsed Icon-Rail Sidebar (desktop only so mobile drawer stays full-width) */
  @media (min-width: 768px) {
    #main-sidebar.sidebar-collapsed {
      width: 68px !important;
    }
    #main-sidebar.sidebar-collapsed .sidebar-label,
    #main-sidebar.sidebar-collapsed .sidebar-section-title {
      display: none !important;
    }
    #main-sidebar.sidebar-collapsed .sidebar-brand-header {
      height: 64px;
      padding: 0;
      justify-content: center;
    }
    #main-sidebar.sidebar-collapsed #collapse-btn {
      position: static;
      width: 40px;
      height: 32px;
      padding: 0;
      margin: 10px auto 0;
      border-radius: 10px;
      border: 1px solid rgba(6, 40, 30, 0.12);
      background: #F6F9F7;
      color: #445750;
      box-shadow: none;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    #main-sidebar.sidebar-collapsed #collapse-btn:hover {
      color: #064E3B;
      border-color: rgba(6, 78, 59, 0.28);
      background: #ECFDF5;
    }
    #main-sidebar.sidebar-collapsed #collapse-icon {
      width: 16px;
      height: 16px;
      transform: rotate(180deg);
    }
    #main-sidebar.sidebar-collapsed nav {
      padding: 10px 0 12px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
    }
    #main-sidebar.sidebar-collapsed nav > div {
      width: 100%;
      margin: 0 !important;
    }
    #main-sidebar.sidebar-collapsed nav > div + div {
      position: relative;
      padding-top: 8px;
    }
    #main-sidebar.sidebar-collapsed nav > div + div::before {
      content: "";
      position: absolute;
      top: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 28px;
      height: 1px;
      background: rgba(6, 40, 30, 0.10);
    }
    #main-sidebar.sidebar-collapsed nav > div > div.space-y-1 {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
    }
    #main-sidebar.sidebar-collapsed nav > div > div.space-y-1 > * {
      margin: 0 !important;
    }
    #main-sidebar.sidebar-collapsed .nav-link {
      width: 40px;
      height: 40px;
      min-height: 40px;
      padding: 0;
      margin: 0 auto;
      justify-content: center;
      border-radius: 10px;
    }
    #main-sidebar.sidebar-collapsed .nav-link span[id^="nav-dot-"] {
      position: absolute;
      top: 7px;
      right: 7px;
      margin-left: 0;
    }
    #main-sidebar.sidebar-collapsed .sidebar-footer {
      height: 60px;
      padding: 0;
      justify-content: center;
    }
  }
</style>
@endpush

@section('content')
<div class="flex min-h-screen relative bg-canvas saas-grid text-ink" id="dashboard-wrapper">
  <!-- Mobile Sidebar Backdrop Overlay -->
  <div id="mobile-overlay" class="fixed inset-0 bg-ink/40 z-40 md:hidden hidden transition-opacity duration-200 backdrop-blur-[2px]" onclick="toggleMobileSidebar()"></div>

  <!-- Crisp Light 2D Architectural Sidebar (Matches Landing & Super Admin) -->
  <aside id="main-sidebar" class="fixed md:sticky top-0 left-0 h-dvh z-50 flex flex-col justify-between bg-white text-ink transition-all duration-200 -translate-x-full md:translate-x-0 w-[240px] md:w-[var(--sidebar-width)] border-r border-emerald-950/10 shadow-layer-2 md:shadow-none">
    <div class="sidebar-scroll flex flex-col h-full overflow-y-auto overflow-x-hidden">
      <!-- Brand Logo Header -->
      <div class="sidebar-brand-header h-16 px-4 pr-12 flex items-center justify-between border-b border-emerald-950/10 shrink-0">
        <a href="/dashboard" class="flex items-center gap-2.5 min-w-0" title="Vyora Overview">
          <x-vyora-logo size="sm" />
          <div class="sidebar-label min-w-0">
            <span class="block font-display font-extrabold text-base tracking-[-0.03em] text-ink leading-none">Vyora</span>
            <span class="block font-mono text-[9px] font-semibold uppercase tracking-widest text-brand-700 mt-0.5">Workspace</span>
          </div>
        </a>
        <button onclick="toggleMobileSidebar()" class="md:hidden p-1.5 rounded-lg text-inkSecondary hover:bg-canvas transition min-h-[36px] min-w-[36px] flex items-center justify-center" aria-label="Close Menu">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <!-- Desktop Collapse / Expand Toggle (top-right when expanded, centered inside rail when collapsed) -->
      <button id="collapse-btn" onclick="toggleSidebarCollapse()" class="hidden md:flex absolute top-4 right-3.5 p-1.5 rounded-lg border border-emerald-950/10 text-inkMuted hover:text-ink hover:bg-canvas transition cursor-pointer z-60" title="Collapse Sidebar" aria-label="Toggle Sidebar">
        <i data-lucide="chevron-left" id="collapse-icon" class="w-4 h-4 transition-transform duration-200"></i>
      </button>

      <!-- Navigation Menu Items -->
      <nav class="flex-1 px-3 py-4 space-y-5" aria-label="Workspace Navigation">
        <!-- Overview Link -->
        <div>
          <a href="/dashboard" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
            <span class="sidebar-label truncate">Overview</span>
          </a>
        </div>

        <!-- Dining & Kitchen Operations (Visible for Restaurant & Both) -->
        <div id="nav-restaurant-section" class="restaurant-only-nav">
          <div class="sidebar-section-title px-3 mb-2 font-mono text-[10px] font-bold uppercase tracking-wider text-inkMuted">Dining &amp; Kitchen</div>
          <div class="space-y-1">
            @php $actOrders = request()->is('dashboard/orders*'); @endphp
            <a href="/dashboard/orders" class="nav-link relative flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actOrders ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Live Orders</span>
              <span id="nav-dot-orders" class="hidden ml-auto w-2 h-2 rounded-full bg-orange-500 shrink-0 {{ $actOrders ? 'ring-2 ring-white/80' : '' }}" aria-hidden="true" title="Pending orders or table calls"></span>
            </a>
            @php $actKds = request()->is('dashboard/kds*'); @endphp
            <a href="/dashboard/kds" class="nav-link relative flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actKds ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="chef-hat" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Kitchen KDS</span>
              <span id="nav-dot-kds" class="hidden ml-auto w-2 h-2 rounded-full bg-amber-500 shrink-0 {{ $actKds ? 'ring-2 ring-white/80' : '' }}" aria-hidden="true" title="Orders cooking in kitchen"></span>
            </a>
            @php $actBilling = request()->is('dashboard/billing*'); @endphp
            <a href="/dashboard/billing" class="nav-link relative flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actBilling ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="credit-card" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Table Billing</span>
              <span id="nav-dot-billing" class="hidden ml-auto w-2 h-2 rounded-full bg-emerald-500 shrink-0 {{ $actBilling ? 'ring-2 ring-white/80' : '' }}" aria-hidden="true" title="Active or unsettled table bills"></span>
            </a>
            <a href="/dashboard/menu" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/menu*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="utensils-crossed" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Menu Catalog</span>
            </a>
            <a href="/dashboard/tables" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/tables*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="qr-code" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Tables &amp; QR</span>
            </a>
          </div>
        </div>

        <!-- Hotel Management Section (Visible for Hotel & Both) -->
        <div id="nav-hotel-section" class="hotel-only-nav" style="display: none;">
          <div class="sidebar-section-title px-3 mb-2 font-mono text-[10px] font-bold uppercase tracking-wider text-amber-700">Hotel PMS</div>
          <div class="space-y-1">
            @php $actRooms = request()->is('dashboard/hotel/rooms*'); @endphp
            <a href="/dashboard/hotel/rooms" class="nav-link relative flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actRooms ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="bed-double" class="w-4 h-4 shrink-0 {{ $actRooms ? 'text-white' : 'text-amber-600' }}"></i>
              <span class="sidebar-label truncate">Rooms &amp; Grid</span>
              <span id="nav-dot-hotel-rooms" class="hidden ml-auto w-2 h-2 rounded-full bg-amber-500 shrink-0 {{ $actRooms ? 'ring-2 ring-white/80' : '' }}" aria-hidden="true" title="Rooms needing cleaning"></span>
            </a>
            @php $actGuests = request()->is('dashboard/hotel/guests*'); @endphp
            <a href="/dashboard/hotel/guests" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actGuests ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="users" class="w-4 h-4 shrink-0 {{ $actGuests ? 'text-white' : 'text-amber-600' }}"></i>
              <span class="sidebar-label truncate">Guests &amp; Stays</span>
            </a>
            @php $actServices = request()->is('dashboard/hotel/services*'); @endphp
            <a href="/dashboard/hotel/services" class="nav-link relative flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actServices ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="bell" class="w-4 h-4 shrink-0 {{ $actServices ? 'text-white' : 'text-amber-600' }}"></i>
              <span class="sidebar-label truncate">Housekeeping</span>
              <span id="nav-dot-hotel-services" class="hidden ml-auto w-2 h-2 rounded-full bg-orange-500 shrink-0 {{ $actServices ? 'ring-2 ring-white/80' : '' }}" aria-hidden="true" title="Pending housekeeping requests"></span>
            </a>
            @php $actPartner = request()->is('dashboard/hotel/partner*'); @endphp
            <a href="/dashboard/hotel/partner" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actPartner ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="link" class="w-4 h-4 shrink-0 {{ $actPartner ? 'text-white' : 'text-amber-600' }}"></i>
              <span class="sidebar-label truncate">Partner Dining</span>
            </a>
            @php $actHotelOrders = request()->is('dashboard/orders*'); @endphp
            <a href="/dashboard/orders" id="hotel-orders-nav-link" style="display: none;" class="nav-link relative flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ $actHotelOrders ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0 {{ $actHotelOrders ? 'text-white' : 'text-amber-600' }}"></i>
              <span class="sidebar-label truncate">Room Dining Orders</span>
              <span id="nav-dot-hotel-orders" class="hidden ml-auto w-2 h-2 rounded-full bg-orange-500 shrink-0 {{ $actHotelOrders ? 'ring-2 ring-white/80' : '' }}" aria-hidden="true" title="Pending room service orders"></span>
            </a>
          </div>
        </div>

        <!-- Analytics & Settings -->
        <div>
          <div class="sidebar-section-title px-3 mb-2 font-mono text-[10px] font-bold uppercase tracking-wider text-inkMuted">Analytics &amp; Admin</div>
          <div class="space-y-1">
            <a href="/dashboard/reports" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/reports*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="trending-up" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Reports</span>
            </a>
            <a href="/dashboard/staff" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/staff*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Team &amp; Staff</span>
            </a>
            <a href="/dashboard/settings" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/settings*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="settings" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Settings</span>
            </a>
          </div>
        </div>
      </nav>

      <!-- Venue Info Footer -->
      <div class="sidebar-footer p-3.5 border-t border-emerald-950/10 bg-canvas/60 text-xs flex items-center gap-2.5 shrink-0">
        <div class="w-8 h-8 rounded-lg bg-brand-700 text-white flex items-center justify-center font-display font-bold text-xs shrink-0">
          <span id="sidebar-avatar-initial">V</span>
        </div>
        <div class="overflow-hidden sidebar-label min-w-0">
          <p id="sidebar-restaurant-name" class="font-bold text-ink truncate">My Venue</p>
          <div class="flex items-center gap-1.5 truncate mt-0.5">
            <p id="sidebar-username" class="font-mono text-[10px] text-inkMuted truncate">@owner</p>
            <span id="sidebar-role-badge" class="hidden px-1.5 py-0.5 rounded bg-brand-50 border border-brand-200 font-mono text-[9px] font-bold uppercase tracking-wider text-brand-700 shrink-0"></span>
          </div>
        </div>
      </div>
    </div>
  </aside>
  <script>
    // Apply saved collapsed state before paint to prevent reload flicker
    (function() {
      try {
        if (localStorage.getItem('vyora_sidebar_collapsed') === 'true') {
          var sb = document.getElementById('main-sidebar');
          if (sb) {
            sb.classList.add('sidebar-collapsed');
            var btn = document.getElementById('collapse-btn');
            if (btn) btn.setAttribute('title', 'Expand Sidebar');
            sb.querySelectorAll('.nav-link').forEach(function(link) {
              var lbl = link.querySelector('.sidebar-label');
              if (lbl && lbl.textContent.trim()) link.setAttribute('title', lbl.textContent.trim());
            });
          }
        }
      } catch (e) {}
    })();
  </script>

  <!-- Main Content Body -->
  <div class="flex-1 flex flex-col min-w-0">
    <!-- Topbar Header (Matches SuperAdmin frosted 2D header) -->
    <header id="dashboard-topbar" class="sticky top-0 z-30 flex items-center justify-between px-4 md:px-7 py-3 md:h-16 md:py-0 bg-white/90 backdrop-blur-md border-b border-emerald-950/10">
      <div class="flex items-center gap-3 min-w-0">
        <button onclick="toggleMobileSidebar()" class="md:hidden p-2 rounded-xl border border-emerald-950/10 bg-white hover:bg-canvas transition min-h-[40px] min-w-[40px] flex items-center justify-center" aria-label="Open menu">
          <i data-lucide="menu" class="w-4 h-4 text-ink"></i>
        </button>
        <div class="min-w-0">
          <h1 class="font-display font-extrabold text-lg sm:text-xl text-ink tracking-tight truncate">
            @yield('page_title', 'Dashboard')
          </h1>
          <span id="business-type-badge" class="hidden sm:inline-block font-mono text-[10px] font-bold text-brand-700 uppercase tracking-wider">RESTAURANT POS</span>
        </div>
      </div>

      <!-- Topbar Actions -->
      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <!-- Live Waiter Call Indicator -->
        <a href="/dashboard/orders" id="topbar-waiter-alert-pill" class="hidden items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-amber-50 border border-amber-300 text-amber-800 hover:bg-amber-100 text-xs font-bold transition min-h-[36px]">
          <i data-lucide="bell-ring" class="w-3.5 h-3.5 text-amber-600"></i>
          <span id="topbar-waiter-alert-count">0</span>
          <span class="hidden sm:inline">Table Call</span>
        </a>

        <!-- Sound Alert Toggle -->
        <button onclick="window.toggleGlobalSoundMute()" id="topbar-sound-btn" class="btn-surface flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold cursor-pointer min-h-[38px]" title="Toggle & Test Alert Chime">
          <i data-lucide="volume-2" id="topbar-sound-icon" class="w-4 h-4 text-brand-700"></i>
          <span id="topbar-sound-label" class="hidden md:inline">Sound On</span>
        </button>

        <!-- User Profile Dropdown -->
        <div class="relative" id="profile-dropdown-container">
          <button onclick="toggleProfileDropdown()" class="btn-surface flex items-center gap-2 p-1.5 rounded-xl min-h-[38px]" aria-label="Account Menu">
            <div class="w-7 h-7 rounded-lg bg-brand-700 text-white flex items-center justify-center text-xs font-display font-bold">
              <span id="topbar-avatar-initial">V</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-inkMuted"></i>
          </button>

          <!-- Dropdown Menu -->
          <div id="profile-dropdown" class="absolute right-0 mt-2 w-56 bg-white border border-emerald-950/10 rounded-2xl shadow-layer-2 py-2 hidden z-50">
            <div class="px-4 py-2 border-b border-emerald-950/10">
              <p class="text-xs font-bold text-ink" id="dropdown-owner-name">Owner</p>
              <p class="font-mono text-[10px] text-inkMuted truncate" id="dropdown-email">owner@example.com</p>
              <span id="dropdown-role-label" class="inline-block mt-1 px-1.5 py-0.5 rounded bg-brand-50 border border-brand-200 font-mono text-[9px] font-bold uppercase tracking-wider text-brand-700 hidden"></span>
            </div>
            <a href="/dashboard/settings" id="dropdown-settings-link" class="flex items-center gap-2 px-4 py-2 text-xs text-inkSecondary hover:bg-canvas hover:text-ink font-medium">
              <i data-lucide="settings" class="w-3.5 h-3.5"></i>
              <span>Venue Settings</span>
            </a>
            <button onclick="openChangePasswordModal()" class="w-full flex items-center gap-2 px-4 py-2 text-xs text-inkSecondary hover:bg-canvas hover:text-ink font-medium">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
              <span>Change Password</span>
            </button>
            <div class="border-t border-emerald-950/10 my-1"></div>
            <button onclick="logoutOwner()" class="w-full flex items-center gap-2 px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">
              <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
              <span>Sign Out</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Dashboard Body Content -->
    <main class="flex-1 p-4 md:p-7 max-w-7xl w-full mx-auto">
      @yield('dashboard_content')
    </main>
  </div>
</div>

<!-- Change Password Modal (2D Tray/Sheet Layering) -->
<div id="password-modal" class="fixed inset-0 bg-ink/40 z-50 flex items-center justify-center p-4 hidden backdrop-blur-xs">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2 w-full max-w-md">
    <div class="ui-sheet rounded-[20px] p-6">
      <div class="flex items-center justify-between pb-3.5 border-b border-emerald-950/10 mb-4">
        <div>
          <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Security</span>
          <h3 class="font-display font-bold text-lg text-ink">Change Password</h3>
        </div>
        <button onclick="closeChangePasswordModal()" class="p-1.5 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[36px] min-w-[36px] flex items-center justify-center" aria-label="Close modal">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <form onsubmit="submitChangePassword(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-ink mb-1">Current Password or PIN</label>
          <input type="password" id="modal-curr-pass" required class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink min-h-[42px]">
        </div>
        <div>
          <label class="block text-xs font-semibold text-ink mb-1">New Password or Quick PIN (min 4 characters)</label>
          <input type="password" id="modal-new-pass" required minlength="4" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink min-h-[42px]">
        </div>
        <div id="modal-pass-error" class="text-xs font-semibold text-red-600 hidden"></div>
        <div class="flex justify-end gap-2.5 pt-2">
          <button type="button" onclick="closeChangePasswordModal()" class="btn-surface px-4 py-2 text-xs font-semibold rounded-xl min-h-[40px]">Cancel</button>
          <button type="submit" id="modal-pass-btn" class="btn-brand px-5 py-2 text-xs font-bold rounded-xl min-h-[40px]">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Subscription Expiring Soon Daily Pop-up (2D Tray/Sheet Layering) -->
<div id="expiry-warning-modal" class="fixed inset-0 bg-ink/40 z-50 flex items-center justify-center p-4 hidden backdrop-blur-xs">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2 w-full max-w-md">
    <div class="ui-sheet rounded-[20px] overflow-hidden">
      <div class="px-6 py-4 bg-amber-50 border-b border-amber-200/80 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
          </span>
          <div>
            <h3 class="font-display font-bold text-base text-ink">Subscription Expiring Soon</h3>
            <p id="expiry-modal-subtitle" class="text-[11px] font-semibold text-amber-700"></p>
          </div>
        </div>
        <button type="button" onclick="closeExpiryWarningModal()" aria-label="Close notification" class="p-2 min-w-[40px] min-h-[40px] flex items-center justify-center rounded-lg text-inkMuted hover:text-ink hover:bg-white transition">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <div class="p-6 space-y-4">
        <p id="expiry-modal-message" class="text-sm text-inkSecondary leading-relaxed"></p>
        <div class="p-3 rounded-xl bg-canvas border border-emerald-950/10 text-xs text-inkMuted">
          After expiration, your account will automatically switch to the <strong class="text-ink">Free</strong> plan. Renew now to keep your current limits and features uninterrupted.
        </div>
        <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-1">
          <button type="button" onclick="closeExpiryWarningModal()" class="btn-surface px-4 py-2.5 min-h-[44px] text-xs font-semibold rounded-xl">
            Close
          </button>
          <button type="button" onclick="renewFromExpiryModal()" class="btn-brand px-5 py-2.5 min-h-[44px] text-xs font-bold rounded-xl flex items-center justify-center gap-1.5">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
            <span>Renew Now</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  let isSidebarCollapsed = (() => {
    try { return localStorage.getItem('vyora_sidebar_collapsed') === 'true'; } catch (e) { return false; }
  })();
  let activeOwnerId = null;
  window.VYORA_AUTH = window.VYORA_AUTH || { isStaff: false, role: '', businessType: 'RESTAURANT' };
  window.__seenServiceReqIds = window.__seenServiceReqIds || new Set();
  window.__seenPendingOrderIds = window.__seenPendingOrderIds || new Set();
  window.__realtimePollInitialized = false;
  window.__realtimePollTimer = null;

  window.syncSoundUi = function() {
    const muted = window.isNotificationMuted ? window.isNotificationMuted() : false;
    const icon = document.getElementById('topbar-sound-icon');
    const label = document.getElementById('topbar-sound-label');
    if (icon) {
      icon.setAttribute('data-lucide', muted ? 'volume-x' : 'volume-2');
      icon.className = muted ? 'w-4 h-4 text-slate-400' : 'w-4 h-4 text-emerald-600';
    }
    if (label) {
      label.textContent = muted ? 'Muted' : 'Sound On';
    }
    if (window.lucide) lucide.createIcons();
    window.dispatchEvent(new CustomEvent('vyora:sound:changed', { detail: { muted } }));
  };

  window.toggleGlobalSoundMute = function() {
    const nextMuted = !(localStorage.getItem('vyora_audio_muted') === 'true');
    localStorage.setItem('vyora_audio_muted', nextMuted ? 'true' : 'false');
    window.syncSoundUi();
    if (!nextMuted) {
      window.playNotificationSound('waiter', true);
      window.showToast('Alert chimes enabled!', 'bell');
    } else {
      window.showToast('Alert chimes muted.', 'info');
    }
  };

  function applyBusinessNavVisibility(u) {
    const bType = (u && u.businessType) ? u.businessType : 'RESTAURANT';
    const hotelSection = document.getElementById('nav-hotel-section');
    const restSection = document.getElementById('nav-restaurant-section');
    const hotelOrdersLink = document.getElementById('hotel-orders-nav-link');

    if (bType === 'HOTEL') {
      if (restSection) restSection.style.display = 'none';
      if (hotelSection) hotelSection.style.display = 'block';
      if (hotelOrdersLink) hotelOrdersLink.style.display = 'flex';
    } else if (bType === 'RESTAURANT') {
      if (hotelSection) hotelSection.style.display = 'none';
      if (restSection) restSection.style.display = 'block';
      if (hotelOrdersLink) hotelOrdersLink.style.display = 'none';
    } else {
      if (hotelSection) hotelSection.style.display = 'block';
      if (restSection) restSection.style.display = 'block';
      if (hotelOrdersLink) hotelOrdersLink.style.display = 'none';
    }
  }

  function applyStaffRbac(u) {
    window.VYORA_AUTH = {
      isStaff: Boolean(u && u.isStaff),
      role: ((u && u.role) || '').toUpperCase(),
      businessType: ((u && u.businessType) || 'RESTAURANT').toUpperCase(),
    };
    window.dispatchEvent(new CustomEvent('vyora:auth:ready', { detail: window.VYORA_AUTH }));

    if (!u || !u.isStaff) return;

    const role = (u.role || '').toUpperCase();
    const roleBadge = document.getElementById('sidebar-role-badge');
    if (roleBadge) {
      roleBadge.textContent = role.replace('_', ' ');
      roleBadge.classList.remove('hidden');
    }

    const dropdownRole = document.getElementById('dropdown-role-label');
    if (dropdownRole) {
      dropdownRole.textContent = role.replace('_', ' ');
      dropdownRole.classList.remove('hidden');
    }

    const bBadge = document.getElementById('business-type-badge');
    if (bBadge) {
      bBadge.textContent = role.replace('_', ' ') + ' STATION';
    }

    // Hide Settings in dropdown for non-managers
    if (role !== 'MANAGER') {
      const settingsDropdownItem = document.getElementById('dropdown-settings-link');
      if (settingsDropdownItem) settingsDropdownItem.style.display = 'none';
    }

    // Role-based allowed path prefixes
    const permissions = {
      'CHEF': ['/dashboard/orders', '/dashboard/kds'],
      'WAITER': ['/dashboard/orders', '/dashboard/billing', '/dashboard/tables', '/dashboard/menu'],
      'CASHIER': ['/dashboard/orders', '/dashboard/billing', '/dashboard/reports'],
      'HOUSEKEEPING': ['/dashboard/hotel/services', '/dashboard/hotel/rooms'],
      'FRONT_DESK': ['/dashboard/hotel/rooms', '/dashboard/hotel/guests', '/dashboard/hotel/services', '/dashboard/hotel/partner', '/dashboard/orders', '/dashboard/billing'],
      'MANAGER': null
    };

    const allowed = permissions[role];
    if (allowed) {
      // Hide Overview nav item if not in allowed
      const overviewLink = document.querySelector('a[href="/dashboard"]');
      if (overviewLink && !allowed.includes('/dashboard')) {
        const parent = overviewLink.closest('div');
        if (parent) parent.style.display = 'none';
      }

      // Hide Team & Staff and Settings links individually for non-managers (never hide parent wrapper shared with Reports)
      const staffLink = document.querySelector('a[href="/dashboard/staff"]');
      if (staffLink) staffLink.style.display = 'none';
      const settingsLink = document.querySelector('a[href="/dashboard/settings"]');
      if (settingsLink) settingsLink.style.display = 'none';

      // Filter all sidebar nav links
      document.querySelectorAll('.nav-link').forEach(link => {
        const href = link.getAttribute('href');
        if (!href) return;
        const isAllowed = allowed.some(prefix => href === prefix || href.startsWith(prefix + '/'));
        if (!isAllowed) {
          link.style.display = 'none';
        }
      });

      // Hide entire sections if all children links are hidden
      ['nav-restaurant-section', 'nav-hotel-section'].forEach(secId => {
        const sec = document.getElementById(secId);
        if (sec) {
          const visibleLinks = Array.from(sec.querySelectorAll('.nav-link')).filter(el => el.style.display !== 'none');
          if (visibleLinks.length === 0) {
            sec.style.display = 'none';
          }
        }
      });

      // If user landed on an unauthorized route, redirect to a compatible workspace (guard against businessType loops)
      const currentPath = window.location.pathname;
      const isCurrentAllowed = allowed.some(prefix => currentPath === prefix || currentPath.startsWith(prefix + '/'));
      if (!isCurrentAllowed && currentPath.startsWith('/dashboard')) {
        const bType = (u.businessType || 'RESTAURANT').toUpperCase();
        const nonHotelFallback = allowed.find(p => !p.startsWith('/dashboard/hotel')) || '/dashboard/orders';
        const target = (bType === 'RESTAURANT' && allowed[0].startsWith('/dashboard/hotel')) ? nonHotelFallback : allowed[0];
        if (currentPath !== target) {
          window.location.replace(target);
        }
      }
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    window.syncSoundUi();
    // 1. Instant Cache Hydration (Zero Millisecond Flash)
    try {
      const cachedOwner = JSON.parse(localStorage.getItem('owner') || '{}');
      if (String(cachedOwner.role || '').toUpperCase() === 'SUPER_ADMIN') {
        window.location.replace('/superadmin');
        return;
      }
      if (cachedOwner.businessType) {
        document.documentElement.setAttribute('data-business-type', cachedOwner.businessType);
        applyBusinessNavVisibility(cachedOwner);
      }
      if (cachedOwner.restaurantName) {
        const nameEl = document.getElementById('sidebar-restaurant-name');
        if (nameEl) nameEl.textContent = cachedOwner.restaurantName;
        const init = cachedOwner.restaurantName.charAt(0).toUpperCase();
        const sInit = document.getElementById('sidebar-avatar-initial');
        const tInit = document.getElementById('topbar-avatar-initial');
        if (sInit) sInit.textContent = init;
        if (tInit) tInit.textContent = init;
      }
      if (cachedOwner.username) {
        const uEl = document.getElementById('sidebar-username');
        if (uEl) uEl.textContent = '@' + cachedOwner.username;
      }
      const badge = document.getElementById('business-type-badge');
      if (badge && cachedOwner.businessType) {
        badge.textContent = cachedOwner.businessType === 'HOTEL' ? 'HOTEL PMS' : (cachedOwner.businessType === 'BOTH' ? 'HOTEL & RESTAURANT' : 'RESTAURANT POS');
      }
      if (cachedOwner.isStaff) {
        applyStaffRbac(cachedOwner);
      }
    } catch(e) {}

    const token = window.getAuthToken();
    if (!token) {
      window.location.href = '/auth/login';
      return;
    }

    try {
      const res = await fetch('/api/auth/profile', {
        headers: { 'Authorization': 'Bearer ' + token }
      });

      // Only redirect to login on true 401 Unauthorized (expired or invalid token)
      if (res.status === 401) {
        localStorage.removeItem('token');
        localStorage.removeItem('qrestro_token');
        window.location.href = '/auth/login';
        return;
      }

      // If server error (500, 502, 503) or offline, DO NOT log out the user
      if (!res.ok) {
        console.warn('Profile sync returned HTTP status ' + res.status + ' - preserving active session.');
        return;
      }

      let data;
      try {
        data = await res.json();
      } catch (parseErr) {
        console.warn('Failed to parse profile response:', parseErr);
        return;
      }

      if (!data || !data.success || !data.data) {
        console.warn('Profile sync payload unsuccessful:', data);
        return;
      }

      const u = data.data;
      if (String(u.role || '').toUpperCase() === 'SUPER_ADMIN') {
        localStorage.setItem('owner', JSON.stringify(u));
        window.location.replace('/superadmin');
        return;
      }
      activeOwnerId = u.id;
      localStorage.setItem('owner', JSON.stringify(u));
      localStorage.setItem('businessType', u.businessType || 'RESTAURANT');

      // Update Topbar & Sidebar info
      document.getElementById('sidebar-restaurant-name').textContent = u.restaurantName || 'Vyora Property';
      document.getElementById('sidebar-username').textContent = '@' + u.username;
      document.getElementById('dropdown-owner-name').textContent = u.ownerName || u.restaurantName;
      document.getElementById('dropdown-email').textContent = u.email;

      const initial = (u.restaurantName || 'V').charAt(0).toUpperCase();
      document.getElementById('sidebar-avatar-initial').textContent = initial;
      document.getElementById('topbar-avatar-initial').textContent = initial;

      const badge = document.getElementById('business-type-badge');
      if (badge) {
        badge.textContent = u.businessType === 'HOTEL' ? 'HOTEL PMS' : (u.businessType === 'BOTH' ? 'HOTEL & RESTAURANT' : 'RESTAURANT POS');
      }

      // Adaptive Navigation based on Business Type
      const bType = u.businessType || 'RESTAURANT';
      document.documentElement.setAttribute('data-business-type', bType);
      applyBusinessNavVisibility(u);

      // Apply Staff RBAC (also notifies child views of current role)
      applyStaffRbac(u);

      // Show daily expiry reminder popup during the last 7 days before plan expiration
      maybeShowExpiryWarning(u);

      // Init Pusher + Polling fallback for realtime orders & waiter calls
      initPusherForOwner(u.id);
      initRealtimeFallbackPolling(u);

    } catch (err) {
      console.error(err);
    }
  });

  function handleIncomingServiceRequest(data, playSound = true) {
    if (!data) return;
    if (data.id && window.__seenServiceReqIds.has(data.id)) return;
    if (data.id) window.__seenServiceReqIds.add(data.id);

    const role = (window.VYORA_AUTH?.role || '').toUpperCase();
    const isStaff = Boolean(window.VYORA_AUTH?.isStaff);
    const isDiningCall = Boolean(data.tableNumber);
    const shouldAlert = !isStaff || (isDiningCall ? ['MANAGER', 'WAITER', 'FRONT_DESK', 'CASHIER'].includes(role) : ['MANAGER', 'FRONT_DESK', 'HOUSEKEEPING'].includes(role));

    if (playSound && shouldAlert) {
      window.playNotificationSound('waiter');
      const loc = data.roomNumber ? `Room #${data.roomNumber}` : `Table #${data.tableNumber}`;
      const label = data.serviceName || (data.type === 'water' ? 'Water Requested' : 'Calling Waiter!');
      window.showToast(`${loc}: ${label}`, data.type === 'water' ? 'water' : 'waiter');
    }
    window.dispatchEvent(new CustomEvent('qrestro:service:request', { detail: data }));
  }

  function updateWaiterAlertPill(count) {
    const pill = document.getElementById('topbar-waiter-alert-pill');
    const countEl = document.getElementById('topbar-waiter-alert-count');
    if (!pill || !countEl) return;
    if (count > 0) {
      countEl.textContent = count;
      pill.classList.remove('hidden');
      pill.classList.add('inline-flex');
    } else {
      pill.classList.add('hidden');
      pill.classList.remove('inline-flex');
    }
  }

  window.syncSidebarDots = async function() {
    try {
      const res = await fetch('/api/sidebar-status', { headers: window.getAuthHeader() });
      if (!res.ok) return;
      const json = await res.json();
      const s = json?.data;
      if (!s) return;

      const setDot = (id, active) => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('hidden', !active);
      };

      setDot('nav-dot-orders', Boolean(s.liveOrdersPending));
      setDot('nav-dot-hotel-orders', Boolean(s.liveOrdersPending));
      setDot('nav-dot-kds', Boolean(s.kdsActive));
      setDot('nav-dot-billing', Boolean(s.tableBillingActive));
      setDot('nav-dot-hotel-rooms', Boolean(s.hotelRoomsDirty));
      setDot('nav-dot-hotel-services', Boolean(s.hotelServicesPending));
    } catch (e) {}
  };

  function initRealtimeFallbackPolling(u) {
    if (window.__realtimePollTimer) clearInterval(window.__realtimePollTimer);
    const role = (u.role || '').toUpperCase();
    const isStaff = Boolean(u.isStaff);
    const canPollWaiterCalls = !isStaff || ['MANAGER', 'WAITER', 'FRONT_DESK', 'CASHIER'].includes(role);
    const canPollOrders = !isStaff || ['MANAGER', 'WAITER', 'CHEF', 'CASHIER', 'FRONT_DESK'].includes(role);

    const pollOnce = async (isInitial) => {
      try {
        window.syncSidebarDots();
        if (canPollWaiterCalls) {
          const res = await fetch('/api/service-requests?status=pending,acknowledged', { headers: window.getAuthHeader() });
          if (res.ok) {
            const payload = await res.json();
            const list = Array.isArray(payload.data) ? payload.data : [];
            const pendingCount = list.filter(item => item.status === 'pending').length;
            updateWaiterAlertPill(pendingCount);

            list.forEach(item => {
              if (isInitial) {
                window.__seenServiceReqIds.add(item.id);
              } else if (item.status === 'pending' && !window.__seenServiceReqIds.has(item.id)) {
                handleIncomingServiceRequest(item, true);
              }
            });
          }
        }

        if (canPollOrders) {
          const ordRes = await fetch('/api/orders?limit=25', { headers: window.getAuthHeader() });
          if (ordRes.ok) {
            const ordPayload = await ordRes.json();
            const orders = Array.isArray(ordPayload.data) ? ordPayload.data : [];
            orders.forEach(o => {
              if (isInitial) {
                window.__seenPendingOrderIds.add(o.id);
              } else if (!window.__seenPendingOrderIds.has(o.id)) {
                window.__seenPendingOrderIds.add(o.id);
                if (o.status === 'pending' || o.status === 'preparing') {
                  window.playNotificationSound('order');
                  const label = o.orderType === 'takeaway'
                    ? `Takeaway ${o.pickupToken || '#TK'}`
                    : (o.orderType === 'room_service' ? `Room #${o.roomNumber || ''}` : `Table #${o.tableNumber || ''}`);
                  window.showToast(`New ${label} Order!`, 'order');
                  window.dispatchEvent(new CustomEvent('qrestro:order:new', { detail: o }));
                }
              }
            });
          }
        }
      } catch (e) {
        // Silent fallback on transient network hiccups
      }
    };

    pollOnce(true);
    window.__realtimePollTimer = setInterval(() => pollOnce(false), 4000);
  }

  function initPusherForOwner(ownerId) {
    if (window.PUSHER_KEY && ownerId) {
      const pusher = new Pusher(window.PUSHER_KEY, {
        cluster: window.PUSHER_CLUSTER || 'mt1',
      });
      const channel = pusher.subscribe('restaurant.' + ownerId);

      channel.bind('order:new', function(data) {
        if (data && data.id && window.__seenPendingOrderIds.has(data.id)) return;
        if (data && data.id) window.__seenPendingOrderIds.add(data.id);
        window.playNotificationSound('order');
        const label = data.orderType === 'takeaway'
          ? `Takeaway ${data.pickupToken || '#TK'}`
          : (data.orderType === 'room_service'
            ? `Room #${data.roomNumber || ''}`
            : `Table #${data.tableNumber || ''}`);
        window.showToast(`New ${label} Order!`, 'order');
        window.syncSidebarDots();
        window.dispatchEvent(new CustomEvent('qrestro:order:new', { detail: data }));
      });

      channel.bind('order:updated', function(data) {
        window.syncSidebarDots();
        window.dispatchEvent(new CustomEvent('qrestro:order:updated', { detail: data }));
      });

      channel.bind('service:request', function(data) {
        window.syncSidebarDots();
        handleIncomingServiceRequest(data, true);
      });

      channel.bind('service:updated', function(data) {
        window.syncSidebarDots();
        window.dispatchEvent(new CustomEvent('qrestro:service:updated', { detail: data }));
      });

      channel.bind('room:status', function(data) {
        window.syncSidebarDots();
        window.dispatchEvent(new CustomEvent('qrestro:room:status', { detail: data }));
      });

      channel.bind('table:reset', function(data) {
        window.syncSidebarDots();
        window.dispatchEvent(new CustomEvent('qrestro:table:reset', { detail: data }));
      });
    }
  }

  function toggleMobileSidebar() {
    const sb = document.getElementById('main-sidebar');
    const ov = document.getElementById('mobile-overlay');
    sb.classList.toggle('-translate-x-full');
    ov.classList.toggle('hidden');
  }

  function applySidebarCollapsedState(collapsed) {
    const sb = document.getElementById('main-sidebar');
    const btn = document.getElementById('collapse-btn');
    if (!sb) return;
    sb.classList.toggle('sidebar-collapsed', collapsed);
    if (btn) btn.setAttribute('title', collapsed ? 'Expand Sidebar' : 'Collapse Sidebar');
    sb.querySelectorAll('.nav-link').forEach(link => {
      if (collapsed) {
        const label = link.querySelector('.sidebar-label')?.textContent?.trim();
        if (label) link.setAttribute('title', label);
      } else {
        link.removeAttribute('title');
      }
    });
  }

  function toggleSidebarCollapse() {
    isSidebarCollapsed = !isSidebarCollapsed;
    try { localStorage.setItem('vyora_sidebar_collapsed', String(isSidebarCollapsed)); } catch (e) {}
    applySidebarCollapsedState(isSidebarCollapsed);
  }

  function toggleProfileDropdown() {
    const dd = document.getElementById('profile-dropdown');
    dd.classList.toggle('hidden');
  }

  document.addEventListener('click', (e) => {
    const container = document.getElementById('profile-dropdown-container');
    const dd = document.getElementById('profile-dropdown');
    if (container && !container.contains(e.target) && dd) {
      dd.classList.add('hidden');
    }
  });

  function logoutOwner() {
    localStorage.removeItem('token');
    localStorage.removeItem('qrestro_token');
    localStorage.removeItem('owner');
    document.cookie = "token=; path=/; expires=Thu, 01 Jan 1970 00:00:00 UTC; SameSite=Lax";
    window.location.href = '/auth/login';
  }

  function openChangePasswordModal() {
    document.getElementById('password-modal').classList.remove('hidden');
  }

  function closeChangePasswordModal() {
    document.getElementById('password-modal').classList.add('hidden');
    document.getElementById('modal-curr-pass').value = '';
    document.getElementById('modal-new-pass').value = '';
    document.getElementById('modal-pass-error').classList.add('hidden');
  }

  function getLocalDateKey() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function maybeShowExpiryWarning(u) {
    if (!u || !u.isExpiringSoon) return;
    const role = String(u.role || '').toUpperCase();
    if (u.isStaff && role !== 'MANAGER') return;

    const storageKey = `vyora_expiry_dismissed_${u.id}`;
    const todayKey = getLocalDateKey();
    if (localStorage.getItem(storageKey) === todayKey) return;

    const days = Number(u.daysRemaining ?? 0);
    const tier = u.plan?.tier || 'Paid';
    const expiryDate = u.subscriptionExpiresAt ? new Date(u.subscriptionExpiresAt).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '';
    const sub = document.getElementById('expiry-modal-subtitle');
    const msg = document.getElementById('expiry-modal-message');
    const modal = document.getElementById('expiry-warning-modal');
    if (!modal || !sub || !msg) return;

    sub.textContent = days <= 0 ? 'Expires today' : `${days} day${days === 1 ? '' : 's'} remaining`;
    msg.innerHTML = days <= 0
      ? `Your <strong>${tier}</strong> plan expires <strong>today</strong>${expiryDate ? ` (${expiryDate})` : ''}. Renew now to avoid service interruption.`
      : `Your <strong>${tier}</strong> plan is expiring soon — <strong>${days} day${days === 1 ? '' : 's'} left</strong>${expiryDate ? ` (expires on ${expiryDate})` : ''}.`;

    modal.dataset.ownerId = u.id;
    modal.classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
  }

  function closeExpiryWarningModal() {
    const modal = document.getElementById('expiry-warning-modal');
    if (!modal) return;
    const ownerId = modal.dataset.ownerId || activeOwnerId;
    if (ownerId) {
      localStorage.setItem(`vyora_expiry_dismissed_${ownerId}`, getLocalDateKey());
    }
    modal.classList.add('hidden');
  }

  function renewFromExpiryModal() {
    const modal = document.getElementById('expiry-warning-modal');
    if (modal) modal.classList.add('hidden');
    if (window.location.pathname === '/dashboard/settings' && typeof switchSettingsTab === 'function' && typeof openUpgradeModal === 'function') {
      switchSettingsTab('plan', true);
      openUpgradeModal();
      return;
    }
    window.location.href = '/dashboard/settings?tab=plan&renew=1';
  }

  async function submitChangePassword(e) {
    e.preventDefault();
    const curr = document.getElementById('modal-curr-pass').value;
    const next = document.getElementById('modal-new-pass').value;
    const btn = document.getElementById('modal-pass-btn');
    const err = document.getElementById('modal-pass-error');

    btn.disabled = true;
    err.classList.add('hidden');

    try {
      const res = await fetch('/api/auth/change-password', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ currentPassword: curr, newPassword: next })
      });
      const data = await res.json();
      if (data.success) {
        window.showToast('Password updated successfully!');
        closeChangePasswordModal();
      } else {
        err.textContent = data.error?.message || 'Failed to update password';
        err.classList.remove('hidden');
      }
    } catch(e) {
      err.textContent = 'Network error. Please try again.';
      err.classList.remove('hidden');
    } finally {
      btn.disabled = false;
    }
  }

  // Instant hover prefetching to make navigations instantaneous and flicker-free
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('#main-sidebar a[href]').forEach(link => {
      link.addEventListener('mouseenter', () => {
        const href = link.getAttribute('href');
        if (href && !href.startsWith('#') && !document.querySelector(`link[rel="prefetch"][href="${href}"]`)) {
          const prefetch = document.createElement('link');
          prefetch.rel = 'prefetch';
          prefetch.href = href;
          document.head.appendChild(prefetch);
        }
      }, { once: true });
    });
  });
</script>
@endsection
