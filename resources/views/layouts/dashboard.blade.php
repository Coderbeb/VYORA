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
            <a href="/dashboard/hotel/housekeeping" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/hotel/housekeeping*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="sparkles" class="w-4 h-4 shrink-0 text-amber-600"></i>
              <span class="sidebar-label truncate">Turnover Checklists</span>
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
            <a href="/dashboard/combos" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/combos*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="layers" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Combos &amp; Import</span>
            </a>
            <a href="/dashboard/reservations" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/reservations*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="calendar-clock" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Reservations</span>
            </a>
            <a href="/dashboard/floor-plan" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/floor-plan*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="layout-grid" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Floor Plan</span>
            </a>
            <a href="/dashboard/waiter" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/waiter*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="smartphone" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Waiter View</span>
            </a>
            <a href="/dashboard/qr-print" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] text-inkSecondary hover:bg-canvas hover:text-ink font-medium">
              <i data-lucide="printer" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Print QR Cards</span>
            </a>
            <a href="/dashboard/bills" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/bills*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Bills &amp; Invoices</span>
            </a>
            <a href="/dashboard/coupons" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/coupons*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="ticket-percent" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Coupons</span>
            </a>
            <a href="/dashboard/cash-reconciliation" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/cash-reconciliation*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="wallet" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Cash Closing</span>
            </a>
            <a href="/dashboard/hotel-requests" id="nav-hotel-requests-link" style="display:none;" class="nav-link items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/hotel-requests*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="building-2" class="w-4 h-4 shrink-0"></i>
              <span id="nav-hotel-requests-label" class="sidebar-label truncate">Hotel Requests</span>
              <span id="nav-hotel-requests-badge" class="hidden ml-auto px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-bold">0</span>
            </a>
            <a href="/dashboard/inventory" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/inventory*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="package" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Inventory</span>
            </a>
            <a href="/dashboard/staff-hr" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/staff-hr*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="calendar-check" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Attendance &amp; Leave</span>
            </a>
            <a href="/dashboard/feedback" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/feedback*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="star" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Feedback</span>
            </a>
            <a href="/dashboard/notifications" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/notifications*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="bell" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Notifications</span>
            </a>
            <a href="/dashboard/audit-logs" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition min-h-[40px] {{ request()->is('dashboard/audit-logs*') ? 'bg-brand-700 text-white font-semibold shadow-micro' : 'text-inkSecondary hover:bg-canvas hover:text-ink font-medium' }}">
              <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
              <span class="sidebar-label truncate">Audit Logs</span>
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

        <!-- App Install & Background Alerts Quick Control (All Roles) -->
        <button onclick="window.openAppAlertsModal()" id="topbar-alerts-btn" class="btn-surface relative flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold cursor-pointer min-h-[38px]" title="Install App &amp; Background Alerts" aria-label="Install App and Background Alerts">
          <i data-lucide="bell" id="topbar-alerts-icon" class="w-4 h-4 text-brand-700"></i>
          <span id="topbar-alerts-label" class="hidden lg:inline">Alerts</span>
          <span id="topbar-alerts-dot" class="hidden absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-emerald-500 ring-2 ring-white"></span>
        </button>

        <!-- Sound Alert Toggle -->
        <button onclick="window.toggleGlobalSoundMute()" id="topbar-sound-btn" class="btn-surface flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold cursor-pointer min-h-[38px]" title="Toggle &amp; Test Alert Chime">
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

    <!-- Soft Dismissible Banner for Installing PWA & Enabling Closed-App Order Alerts -->
    <div id="pwa-alerts-banner" class="hidden mx-4 md:mx-7 mt-4 p-3.5 rounded-2xl bg-brand-700 text-white shadow-layer-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-start sm:items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
          <i data-lucide="bell-ring" class="w-4 h-4 text-emerald-200"></i>
        </div>
        <div class="min-w-0">
          <p class="font-display font-bold text-xs sm:text-sm leading-tight">Get order alerts even when Vyora is closed</p>
          <p class="text-[11px] text-emerald-100/90 mt-0.5 truncate sm:whitespace-normal">Install the Vyora app &amp; turn on background notifications for instant alerts with our smooth chime.</p>
        </div>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="window.openAppAlertsModal()" class="px-3.5 py-2 rounded-xl bg-white text-brand-800 hover:bg-emerald-50 text-xs font-bold transition min-h-[38px] cursor-pointer">
          Set Up Now
        </button>
        <button type="button" onclick="window.dismissPwaBanner()" aria-label="Dismiss alert setup banner" class="p-2 rounded-xl text-emerald-100 hover:text-white hover:bg-white/10 transition min-h-[38px] min-w-[38px] flex items-center justify-center cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
    </div>

    <!-- Main Dashboard Body Content -->
    <main class="flex-1 p-4 md:p-7 max-w-7xl w-full mx-auto">
      @yield('dashboard_content')
    </main>
  </div>
</div>

<!-- App Install & Background Alerts Modal (Accessible to Owners & All Staff Roles) -->
<div id="app-alerts-modal" class="fixed inset-0 bg-ink/40 z-50 flex items-center justify-center p-4 hidden backdrop-blur-xs">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2 w-full max-w-md max-h-[92dvh] overflow-y-auto">
    <div class="ui-sheet rounded-[20px] p-5 sm:p-6 space-y-5">
      <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-emerald-950/10">
        <div class="flex items-center gap-2.5">
          <img src="/icons/icon-192.png" alt="Vyora" class="w-10 h-10 rounded-xl shadow-micro shrink-0" />
          <div>
            <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Vyora App</span>
            <h3 class="font-display font-bold text-base text-ink leading-tight">Install &amp; Background Alerts</h3>
          </div>
        </div>
        <button type="button" onclick="window.closeAppAlertsModal()" aria-label="Close alerts dialog" class="p-1.5 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[38px] min-w-[38px] flex items-center justify-center cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <!-- 1. Install App Card -->
      <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <i data-lucide="smartphone" class="w-4 h-4 text-brand-700"></i>
            <span class="text-xs font-bold text-ink">1. Install Vyora App</span>
          </div>
          <span id="modal-pwa-install-badge" class="px-2 py-0.5 rounded-full bg-white border border-emerald-950/10 font-mono text-[10px] font-bold text-inkMuted">Checking…</span>
        </div>
        <p id="modal-pwa-install-desc" class="text-xs text-inkSecondary leading-relaxed">Add Vyora to your phone, tablet, or desktop home screen for quick launch and reliable alerts.</p>
        <button type="button" id="modal-pwa-install-btn" onclick="window.handleModalInstallClick()" class="btn-surface w-full py-2.5 px-4 rounded-xl text-xs font-bold flex items-center justify-center gap-2 min-h-[42px] cursor-pointer">
          <i data-lucide="download" class="w-4 h-4 text-brand-700"></i>
          <span>Install App</span>
        </button>
      </div>

      <!-- 2. Background Push Notifications Card -->
      <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <i data-lucide="bell-ring" class="w-4 h-4 text-brand-700"></i>
            <span class="text-xs font-bold text-ink">2. Alerts When App Is Closed</span>
          </div>
          <span id="modal-push-status-badge" class="px-2 py-0.5 rounded-full bg-white border border-emerald-950/10 font-mono text-[10px] font-bold text-inkMuted">Checking…</span>
        </div>
        <p id="modal-push-status-desc" class="text-xs text-inkSecondary leading-relaxed">Receive instant notifications for incoming orders and service calls even if the browser is closed.</p>
        <div class="flex items-center gap-2">
          <button type="button" id="modal-push-toggle-btn" onclick="window.handleModalPushToggle()" class="btn-brand flex-1 py-2.5 px-4 rounded-xl text-xs font-bold flex items-center justify-center gap-2 min-h-[42px] cursor-pointer">
            <i data-lucide="bell" class="w-4 h-4"></i>
            <span>Enable Alerts</span>
          </button>
          <button type="button" id="modal-push-test-btn" onclick="window.handleModalPushTest()" class="btn-surface py-2.5 px-3.5 rounded-xl text-xs font-bold min-h-[42px] hidden cursor-pointer">
            Test
          </button>
        </div>
        <p id="modal-push-feedback" class="hidden text-[11px] font-semibold rounded-xl px-3 py-2"></p>
        <p class="text-[10px] text-inkMuted leading-snug">Tip: On closed devices, your phone/OS plays its default notification chime. Inside Vyora, our custom smooth chime plays automatically.</p>
      </div>

      <!-- 3. Smooth Sound Preview -->
      <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <i data-lucide="music" class="w-4 h-4 text-brand-700"></i>
            <span class="text-xs font-bold text-ink">3. In-App Chime Preview</span>
          </div>
          <span id="modal-sound-vol-label" class="font-mono text-[10px] font-bold text-inkMuted">90%</span>
        </div>
        <input type="range" id="modal-sound-volume" min="10" max="100" step="5" value="90" oninput="window.handleModalVolumeChange(this.value)" class="w-full accent-[#064E3B] cursor-pointer" />
        <div class="grid grid-cols-2 gap-2">
          <button type="button" onclick="window.playNotificationSound('order', true)" class="btn-surface py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 min-h-[40px] cursor-pointer">
            <i data-lucide="play" class="w-3.5 h-3.5 text-brand-700"></i>
            <span>Order Chime</span>
          </button>
          <button type="button" onclick="window.playNotificationSound('waiter', true)" class="btn-surface py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 min-h-[40px] cursor-pointer">
            <i data-lucide="bell" class="w-3.5 h-3.5 text-amber-600"></i>
            <span>Service Bell</span>
          </button>
        </div>
      </div>
    </div>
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

  window.syncAlertsUi = async function() {
    if (!window.vyoraPwa) return;
    try {
      const state = await window.vyoraPwa.getState();
      const dot = document.getElementById('topbar-alerts-dot');
      const icon = document.getElementById('topbar-alerts-icon');
      const banner = document.getElementById('pwa-alerts-banner');

      if (dot) dot.classList.toggle('hidden', !state.subscribed);
      if (icon) {
        icon.setAttribute('data-lucide', state.subscribed ? 'bell-ring' : 'bell');
        icon.className = state.subscribed ? 'w-4 h-4 text-emerald-600' : 'w-4 h-4 text-brand-700';
      }

      if (banner) {
        const needsAction = (!state.subscribed && state.configured && state.permission !== 'denied') || (!state.standalone && state.canInstallPrompt);
        if (needsAction && window.vyoraPwa.shouldShowSoftBanner()) {
          banner.classList.remove('hidden');
        } else {
          banner.classList.add('hidden');
        }
      }

      // Sync modal UI if open
      const instBadge = document.getElementById('modal-pwa-install-badge');
      const instDesc = document.getElementById('modal-pwa-install-desc');
      const instBtn = document.getElementById('modal-pwa-install-btn');
      if (instBadge && instDesc && instBtn) {
        if (state.standalone) {
          instBadge.textContent = 'Installed';
          instBadge.className = 'px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
          instDesc.textContent = 'Vyora is running as an installed app on this device.';
          instBtn.classList.add('hidden');
        } else if (state.ios) {
          instBadge.textContent = 'iOS Steps';
          instBadge.className = 'px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 font-mono text-[10px] font-bold text-amber-700';
          instDesc.textContent = 'In Safari, tap the Share button (□↑) then choose "Add to Home Screen". Open Vyora from your Home Screen to turn on push alerts.';
          instBtn.classList.remove('hidden');
          instBtn.querySelector('span').textContent = 'Show Install Tip';
        } else if (state.canInstallPrompt) {
          instBadge.textContent = 'Ready';
          instBadge.className = 'px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
          instDesc.textContent = 'Install Vyora directly on this device for app-like speed and instant background notifications.';
          instBtn.classList.remove('hidden');
          instBtn.querySelector('span').textContent = 'Install Vyora App';
        } else {
          instBadge.textContent = 'Browser Menu';
          instBadge.className = 'px-2 py-0.5 rounded-full bg-white border border-emerald-950/10 font-mono text-[10px] font-bold text-inkMuted';
          instDesc.textContent = 'Open your browser menu (⋮) and tap "Install app" or "Add to Home Screen" to install Vyora.';
          instBtn.classList.add('hidden');
        }
      }

      const pushBadge = document.getElementById('modal-push-status-badge');
      const pushDesc = document.getElementById('modal-push-status-desc');
      const pushBtn = document.getElementById('modal-push-toggle-btn');
      const testBtn = document.getElementById('modal-push-test-btn');
      if (pushBadge && pushDesc && pushBtn && testBtn) {
        if (!state.pushSupported) {
          pushBadge.textContent = state.ios && !state.standalone ? 'Install First' : 'Unavailable';
          pushBadge.className = 'px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 font-mono text-[10px] font-bold text-amber-700';
          pushDesc.textContent = state.ios && !state.standalone
            ? 'On iPhone/iPad, install Vyora to your Home Screen first to enable background notifications.'
            : 'Background push requires HTTPS and a modern browser (Chrome, Edge, Firefox, or iOS 16.4+ installed app).';
          pushBtn.disabled = true;
          pushBtn.classList.add('opacity-60');
          testBtn.classList.add('hidden');
        } else if (!state.configured) {
          pushBadge.textContent = 'Setup Needed';
          pushBadge.className = 'px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 font-mono text-[10px] font-bold text-amber-700';
          pushDesc.textContent = 'Server VAPID push keys are not set yet. Ask the administrator to run php artisan webpush:vapid --write.';
          pushBtn.disabled = true;
          pushBtn.classList.add('opacity-60');
          testBtn.classList.add('hidden');
        } else if (state.permission === 'denied') {
          pushBadge.textContent = 'Blocked';
          pushBadge.className = 'px-2 py-0.5 rounded-full bg-red-50 border border-red-200 font-mono text-[10px] font-bold text-red-700';
          pushDesc.textContent = 'Notifications are blocked in your browser site settings. Re-allow them there to receive alerts.';
          pushBtn.disabled = true;
          pushBtn.classList.add('opacity-60');
          testBtn.classList.add('hidden');
        } else if (state.subscribed) {
          pushBadge.textContent = 'Active';
          pushBadge.className = 'px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
          pushDesc.textContent = 'This device will receive order and service alerts even when the browser is closed.';
          pushBtn.disabled = false;
          pushBtn.className = 'btn-surface flex-1 py-2.5 px-4 rounded-xl text-xs font-bold flex items-center justify-center gap-2 min-h-[42px] cursor-pointer text-red-600';
          pushBtn.querySelector('span').textContent = 'Disable Alerts';
          testBtn.classList.remove('hidden');
        } else {
          pushBadge.textContent = 'Off';
          pushBadge.className = 'px-2 py-0.5 rounded-full bg-white border border-emerald-950/10 font-mono text-[10px] font-bold text-inkMuted';
          pushDesc.textContent = 'Turn on background alerts so incoming orders and table/room calls wake this device immediately.';
          pushBtn.disabled = false;
          pushBtn.className = 'btn-brand flex-1 py-2.5 px-4 rounded-xl text-xs font-bold flex items-center justify-center gap-2 min-h-[42px] cursor-pointer';
          pushBtn.querySelector('span').textContent = 'Enable Alerts';
          testBtn.classList.add('hidden');
        }
      }

      const volSlider = document.getElementById('modal-sound-volume');
      const volLabel = document.getElementById('modal-sound-vol-label');
      if (volSlider && volLabel) {
        const pct = Math.round((state.audioVolume || 0.9) * 100);
        volSlider.value = pct;
        volLabel.textContent = pct + '%';
      }

      if (window.lucide) lucide.createIcons();
    } catch (e) {}
  };

  window.openAppAlertsModal = function() {
    const modal = document.getElementById('app-alerts-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    window.syncAlertsUi();
  };

  window.closeAppAlertsModal = function() {
    const modal = document.getElementById('app-alerts-modal');
    if (modal) modal.classList.add('hidden');
  };

  window.dismissPwaBanner = function() {
    const banner = document.getElementById('pwa-alerts-banner');
    if (banner) banner.classList.add('hidden');
    window.vyoraPwa?.dismissBanner();
  };

  window.handleModalInstallClick = async function() {
    await window.vyoraPwa?.promptInstall();
    window.syncAlertsUi();
  };

  window.handleModalPushToggle = async function() {
    const fb = document.getElementById('modal-push-feedback');
    if (fb) fb.classList.add('hidden');
    const state = await window.vyoraPwa?.getState();
    const res = state?.subscribed
      ? await window.vyoraPwa.unsubscribe()
      : await window.vyoraPwa.subscribe();
    if (fb && res) {
      fb.textContent = res.message || '';
      fb.className = res.ok
        ? 'text-[11px] font-semibold rounded-xl px-3 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800'
        : 'text-[11px] font-semibold rounded-xl px-3 py-2 bg-red-50 border border-red-200 text-red-700';
      fb.classList.remove('hidden');
    }
    window.syncAlertsUi();
  };

  window.handleModalPushTest = async function() {
    const fb = document.getElementById('modal-push-feedback');
    if (fb) {
      fb.textContent = 'Sending test notification…';
      fb.className = 'text-[11px] font-semibold rounded-xl px-3 py-2 bg-canvas border border-emerald-950/10 text-inkSecondary';
      fb.classList.remove('hidden');
    }
    const res = await window.vyoraPwa?.sendTest();
    if (fb && res) {
      fb.textContent = res.message || '';
      fb.className = res.ok
        ? 'text-[11px] font-semibold rounded-xl px-3 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800'
        : 'text-[11px] font-semibold rounded-xl px-3 py-2 bg-red-50 border border-red-200 text-red-700';
    }
    window.syncAlertsUi();
  };

  window.handleModalVolumeChange = function(pct) {
    const vol = Math.max(0.1, Math.min(1, Number(pct) / 100));
    window.setNotificationVolume?.(vol);
    const volLabel = document.getElementById('modal-sound-vol-label');
    if (volLabel) volLabel.textContent = Math.round(vol * 100) + '%';
  };

  window.addEventListener('vyora:pwa:state', () => {
    window.syncAlertsUi();
  });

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
    setTimeout(() => window.syncAlertsUi(), 400);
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

      // Strict 4-state UI isolation for independent restaurants vs requested/connected restaurants
      const hrLink = document.getElementById('nav-hotel-requests-link');
      const hrLabel = document.getElementById('nav-hotel-requests-label');
      const hrBadge = document.getElementById('nav-hotel-requests-badge');
      const bType = (window.VYORA_AUTH && window.VYORA_AUTH.businessType) || 'RESTAURANT';
      const pendingReqs = Number(s.pendingHotelRequestsCount || 0);
      const activeHotels = Number(s.activeConnectedHotelsCount || 0);
      if (hrLink) {
        if (bType === 'RESTAURANT' && (pendingReqs > 0 || activeHotels > 0)) {
          hrLink.style.display = 'flex';
          if (hrLabel) hrLabel.textContent = activeHotels > 0 ? 'Hotel Partners' : 'Hotel Requests';
          if (hrBadge) {
            if (pendingReqs > 0) { hrBadge.textContent = pendingReqs; hrBadge.classList.remove('hidden'); }
            else { hrBadge.classList.add('hidden'); }
          }
        } else {
          hrLink.style.display = 'none';
        }
      }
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

  async function logoutOwner() {
    try {
      if (window.vyoraPwa && typeof window.vyoraPwa.cleanupOnLogout === 'function') {
        await window.vyoraPwa.cleanupOnLogout();
      }
    } catch (e) {}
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
<script src="/js/vyora-offline.js" defer></script>
@endsection
