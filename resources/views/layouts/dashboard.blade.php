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
</style>
@endpush

@section('content')
<div class="flex min-h-screen relative" id="dashboard-wrapper">
  <!-- Mobile Sidebar Backdrop Overlay -->
  <div id="mobile-overlay" class="fixed inset-0 bg-black/50 z-40 md:hidden hidden transition-opacity duration-300" onclick="toggleMobileSidebar()"></div>

  <!-- Sidebar Navigation -->
  <aside id="main-sidebar" class="fixed md:sticky top-0 left-0 h-screen z-50 flex flex-col justify-between bg-[var(--bg-sidebar)] text-[var(--text-sidebar-primary)] transition-all duration-300 -translate-x-full md:translate-x-0 w-[240px] md:w-[var(--sidebar-width)] shadow-xl md:shadow-none border-r border-[var(--border-sidebar)]">
    <div class="flex flex-col h-full overflow-y-auto overflow-x-hidden">
      <!-- Brand Logo Header -->
      <div class="flex items-center justify-between p-4 border-b border-[var(--border-sidebar)]">
        <a href="/dashboard" class="flex items-center gap-2.5 text-white text-xl font-bold tracking-tight font-serif">
          <x-vyora-logo size="sm" dark />
          <span class="sidebar-label transition-opacity duration-200 font-bold tracking-tight">Vyora</span>
        </a>
        <button onclick="toggleSidebarCollapse()" class="hidden md:flex p-1.5 rounded-lg hover:bg-white/10 text-white/70 hover:text-white transition" title="Toggle Sidebar">
          <i data-lucide="chevron-left" id="collapse-icon" class="w-4 h-4 transition-transform duration-200"></i>
        </button>
        <button onclick="toggleMobileSidebar()" class="md:hidden p-1.5 rounded-lg hover:bg-white/10 text-white transition">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Navigation Menu Items -->
      <nav class="flex-1 px-3 py-4 space-y-6">
        <!-- Overview Link -->
        <div>
          <a href="/dashboard" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-[var(--radius-md)] text-sm font-medium transition {{ request()->is('dashboard') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-semibold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
            <span class="sidebar-label">Overview</span>
          </a>
        </div>

        <!-- Dining & Kitchen Operations (Visible for Restaurant & Both) -->
        <div id="nav-restaurant-section" class="restaurant-only-nav">
          <div class="sidebar-section-title px-3 mb-2 text-xs font-bold uppercase tracking-wider text-white/50">Dining & Kitchen</div>
          <div class="space-y-1">
            <a href="/dashboard/orders" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/orders*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Live Orders</span>
            </a>
            <a href="/dashboard/kds" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/kds*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="chef-hat" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Kitchen KDS</span>
            </a>
            <a href="/dashboard/billing" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/billing*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="credit-card" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Table Billing</span>
            </a>
            <a href="/dashboard/menu" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/menu*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="utensils-crossed" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Menu Catalog</span>
            </a>
            <a href="/dashboard/tables" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/tables*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="qr-code" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Tables & QR</span>
            </a>
          </div>
        </div>

        <!-- Hotel Management Section (Visible for Hotel & Both) -->
        <div id="nav-hotel-section" class="hotel-only-nav" style="display: none;">
          <div class="sidebar-section-title px-3 mb-2 text-xs font-bold uppercase tracking-wider text-amber-400">Hotel PMS</div>
          <div class="space-y-1">
            <a href="/dashboard/hotel/rooms" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/hotel/rooms*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="bed-double" class="w-4 h-4 shrink-0 text-amber-400"></i>
              <span class="sidebar-label">Rooms & Grid</span>
            </a>
            <a href="/dashboard/hotel/guests" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/hotel/guests*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="users" class="w-4 h-4 shrink-0 text-amber-400"></i>
              <span class="sidebar-label">Guests & Stays</span>
            </a>
            <a href="/dashboard/hotel/services" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/hotel/services*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="bell" class="w-4 h-4 shrink-0 text-amber-400"></i>
              <span class="sidebar-label">Housekeeping</span>
            </a>
            <a href="/dashboard/hotel/partner" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/hotel/partner*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="link" class="w-4 h-4 shrink-0 text-amber-400"></i>
              <span class="sidebar-label">Partner Dining</span>
            </a>
            <a href="/dashboard/orders" id="hotel-orders-nav-link" style="display: none;" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-semibold transition {{ request()->is('dashboard/orders*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-bold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0 text-amber-400"></i>
              <span class="sidebar-label">Room Dining Orders</span>
            </a>
          </div>
        </div>

        <!-- Analytics & Settings -->
        <div>
          <div class="sidebar-section-title px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-white/40">Analytics & Admin</div>
          <div class="space-y-1">
            <a href="/dashboard/reports" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-medium transition {{ request()->is('dashboard/reports*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-semibold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="trending-up" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Reports</span>
            </a>
            <a href="/dashboard/staff" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-medium transition {{ request()->is('dashboard/staff*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-semibold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Team & Staff</span>
            </a>
            <a href="/dashboard/settings" class="nav-link flex items-center gap-3 px-3 py-2 rounded-[var(--radius-md)] text-sm font-medium transition {{ request()->is('dashboard/settings*') ? 'bg-[var(--bg-sidebar-active)] text-[var(--text-sidebar-active)] font-semibold' : 'text-white/80 hover:bg-[var(--bg-sidebar-hover)] hover:text-white' }}">
              <i data-lucide="settings" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label">Settings</span>
            </a>
          </div>
        </div>
      </nav>

      <!-- Venue Info Footer -->
      <div class="p-4 border-t border-[var(--border-sidebar)] text-xs text-white/60 flex items-center gap-3">
        <div class="w-8 h-8 rounded-full bg-[var(--accent-2)]/20 text-[var(--accent-2)] flex items-center justify-center font-bold shrink-0">
          <span id="sidebar-avatar-initial">V</span>
        </div>
        <div class="overflow-hidden sidebar-label min-w-0">
          <p id="sidebar-restaurant-name" class="font-semibold text-white truncate">My Venue</p>
          <div class="flex items-center gap-1.5 truncate mt-0.5">
            <p id="sidebar-username" class="text-[10px] text-white/50 truncate">@owner</p>
            <span id="sidebar-role-badge" class="hidden px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-white/10 text-white/90 shrink-0"></span>
          </div>
        </div>
      </div>
    </div>
  </aside>

  <!-- Main Content Body -->
  <div class="flex-1 flex flex-col min-w-0 bg-[var(--bg-base)]">
    <!-- Topbar Header -->
    <header id="dashboard-topbar" class="sticky top-0 z-30 flex items-center justify-between px-4 md:px-8 py-3 bg-[var(--bg-topbar)] backdrop-blur-md border-b border-[var(--border)] transition-colors">
      <div class="flex items-center gap-3">
        <button onclick="toggleMobileSidebar()" class="md:hidden p-2 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] transition">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div>
          <h1 class="font-sans font-black text-xl md:text-2xl text-slate-900 tracking-tight">
            @yield('page_title', 'Dashboard')
          </h1>
          <span id="business-type-badge" class="hidden sm:inline-block text-[10px] font-extrabold text-[var(--accent)] uppercase tracking-wider">RESTAURANT POS</span>
        </div>
      </div>

      <!-- Topbar Actions -->
      <div class="flex items-center gap-2 sm:gap-3">
        <!-- Live Waiter Call Indicator (shown when tables call waiter/water) -->
        <a href="/dashboard/orders" id="topbar-waiter-alert-pill" class="hidden items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-amber-500/15 border border-amber-500/40 text-amber-700 hover:bg-amber-500/25 text-xs font-bold transition animate-pulse">
          <i data-lucide="bell-ring" class="w-3.5 h-3.5 text-amber-600"></i>
          <span id="topbar-waiter-alert-count">0</span>
          <span class="hidden sm:inline">Table Call</span>
        </a>

        <!-- Sound Alert Toggle & Test -->
        <button onclick="window.toggleGlobalSoundMute()" id="topbar-sound-btn" class="flex items-center gap-1.5 px-2.5 py-2 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] text-xs font-semibold transition cursor-pointer" title="Toggle & Test Alert Chime">
          <i data-lucide="volume-2" id="topbar-sound-icon" class="w-4 h-4 text-emerald-600"></i>
          <span id="topbar-sound-label" class="hidden md:inline">Sound On</span>
        </button>

        <!-- User Profile Dropdown -->
        <div class="relative" id="profile-dropdown-container">
          <button onclick="toggleProfileDropdown()" class="flex items-center gap-2 p-1.5 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] transition">
            <div class="w-7 h-7 rounded-full bg-[var(--accent)] text-white flex items-center justify-center text-xs font-bold font-serif">
              <span id="topbar-avatar-initial">V</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-[var(--text-muted)]"></i>
          </button>

          <!-- Dropdown Menu -->
          <div id="profile-dropdown" class="absolute right-0 mt-2 w-56 bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-lg)] shadow-[var(--shadow-lg)] py-2 hidden z-50">
            <div class="px-4 py-2 border-b border-[var(--border)]">
              <p class="text-xs font-bold text-[var(--text-primary)]" id="dropdown-owner-name">Owner</p>
              <p class="text-[10px] text-[var(--text-muted)] truncate" id="dropdown-email">owner@example.com</p>
              <span id="dropdown-role-label" class="inline-block mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-[var(--accent)]/10 text-[var(--accent)] hidden"></span>
            </div>
            <a href="/dashboard/settings" id="dropdown-settings-link" class="flex items-center gap-2 px-4 py-2 text-xs text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]">
              <i data-lucide="settings" class="w-3.5 h-3.5"></i>
              <span>Venue Settings</span>
            </a>
            <button onclick="openChangePasswordModal()" class="w-full flex items-center gap-2 px-4 py-2 text-xs text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
              <span>Change Password</span>
            </button>
            <div class="border-t border-[var(--border)] my-1"></div>
            <button onclick="logoutOwner()" class="w-full flex items-center gap-2 px-4 py-2 text-xs text-red-600 hover:bg-red-500/10">
              <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
              <span>Sign Out</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Dashboard Body Content -->
    <main class="flex-1 p-4 md:p-8 max-w-7xl w-full mx-auto">
      @yield('dashboard_content')
    </main>
  </div>
</div>

<!-- Change Password Modal -->
<div id="password-modal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden backdrop-blur-sm">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-[var(--shadow-lg)] w-full max-w-md p-6">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border)] mb-4">
      <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Change Password</h3>
      <button onclick="closeChangePasswordModal()" class="p-1 rounded-md text-[var(--text-muted)] hover:text-[var(--text-primary)]">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form onsubmit="submitChangePassword(event)" class="space-y-4">
      <div>
        <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Current Password or PIN</label>
        <input type="password" id="modal-curr-pass" required class="w-full px-3 py-2 text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]">
      </div>
      <div>
        <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">New Password or Quick PIN (min 4 characters)</label>
        <input type="password" id="modal-new-pass" required minlength="4" class="w-full px-3 py-2 text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]">
      </div>
      <div id="modal-pass-error" class="text-xs text-red-500 hidden"></div>
      <div class="flex justify-end gap-3 pt-2">
        <button type="button" onclick="closeChangePasswordModal()" class="px-4 py-2 text-xs font-semibold rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)]">Cancel</button>
        <button type="submit" id="modal-pass-btn" class="px-4 py-2 text-xs font-bold rounded-[var(--radius-sm)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white shadow-sm">Update Password</button>
      </div>
    </form>
  </div>
</div>

<!-- Subscription Expiring Soon Daily Pop-up -->
<div id="expiry-warning-modal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden backdrop-blur-sm">
  <div class="w-full max-w-md bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-2xl overflow-hidden">
    <div class="px-6 py-4 bg-amber-500/10 border-b border-amber-500/20 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <span class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-600 flex items-center justify-center shrink-0">
          <i data-lucide="alert-triangle" class="w-5 h-5"></i>
        </span>
        <div>
          <h3 class="font-serif font-bold text-base text-[var(--text-primary)]">Subscription Expiring Soon</h3>
          <p id="expiry-modal-subtitle" class="text-[11px] font-semibold text-amber-700"></p>
        </div>
      </div>
      <button type="button" onclick="closeExpiryWarningModal()" aria-label="Close notification" class="p-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-hover)] transition">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div class="p-6 space-y-4">
      <p id="expiry-modal-message" class="text-sm text-[var(--text-secondary)] leading-relaxed"></p>
      <div class="p-3 rounded-[var(--radius-md)] bg-[var(--bg-base)] border border-[var(--border)] text-xs text-[var(--text-muted)]">
        After expiration, your account will automatically switch to the <strong class="text-[var(--text-primary)]">Free</strong> plan. Renew now to keep your current limits and features uninterrupted.
      </div>
      <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-1">
        <button type="button" onclick="closeExpiryWarningModal()" class="px-4 py-2.5 min-h-[44px] text-xs font-semibold rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] transition">
          Close
        </button>
        <button type="button" onclick="renewFromExpiryModal()" class="px-5 py-2.5 min-h-[44px] text-xs font-bold rounded-[var(--radius-md)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white shadow-sm flex items-center justify-center gap-1.5 transition">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          <span>Renew Now</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  let isSidebarCollapsed = false;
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

  function initRealtimeFallbackPolling(u) {
    if (window.__realtimePollTimer) clearInterval(window.__realtimePollTimer);
    const role = (u.role || '').toUpperCase();
    const isStaff = Boolean(u.isStaff);
    const canPollWaiterCalls = !isStaff || ['MANAGER', 'WAITER', 'FRONT_DESK', 'CASHIER'].includes(role);
    const canPollOrders = !isStaff || ['MANAGER', 'WAITER', 'CHEF', 'CASHIER', 'FRONT_DESK'].includes(role);

    const pollOnce = async (isInitial) => {
      try {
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
        window.dispatchEvent(new CustomEvent('qrestro:order:new', { detail: data }));
      });

      channel.bind('order:updated', function(data) {
        window.dispatchEvent(new CustomEvent('qrestro:order:updated', { detail: data }));
      });

      channel.bind('service:request', function(data) {
        handleIncomingServiceRequest(data, true);
      });

      channel.bind('service:updated', function(data) {
        window.dispatchEvent(new CustomEvent('qrestro:service:updated', { detail: data }));
      });

      channel.bind('room:status', function(data) {
        window.dispatchEvent(new CustomEvent('qrestro:room:status', { detail: data }));
      });

      channel.bind('table:reset', function(data) {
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

  function toggleSidebarCollapse() {
    isSidebarCollapsed = !isSidebarCollapsed;
    const sb = document.getElementById('main-sidebar');
    const labels = document.querySelectorAll('.sidebar-label');
    const icon = document.getElementById('collapse-icon');

    if (isSidebarCollapsed) {
      sb.style.width = '70px';
      labels.forEach(l => l.style.display = 'none');
      if (icon) icon.style.transform = 'rotate(180deg)';
    } else {
      sb.style.width = 'var(--sidebar-width)';
      labels.forEach(l => l.style.display = '');
      if (icon) icon.style.transform = 'rotate(0deg)';
    }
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
