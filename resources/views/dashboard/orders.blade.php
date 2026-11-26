@extends('layouts.dashboard')

@section('title', 'Live Orders Board - Vyora')
@section('page_title', 'Real-time Orders Board')

@push('styles')
<style>
  /* Premium Micro-Animations & Scroll Architecture */
  @keyframes livePulse {
    0% { transform: scale(0.95); opacity: 0.8; }
    50% { transform: scale(1.08); opacity: 1; }
    100% { transform: scale(0.95); opacity: 0.8; }
  }
  .animate-live-beacon {
    animation: livePulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
  }
  @keyframes urgentPulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
    50% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
  }
  .animate-urgent-ring {
    animation: urgentPulse 1.8s infinite;
  }
  /* Independent lane scrollbar */
  .lane-scroll::-webkit-scrollbar {
    width: 5px;
  }
  .lane-scroll::-webkit-scrollbar-track {
    background: transparent;
  }
  .lane-scroll::-webkit-scrollbar-thumb {
    background: rgba(3, 77, 55, 0.15);
    border-radius: 9999px;
  }
  [data-theme="dark"] .lane-scroll::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.15);
  }
</style>
@endpush

@section('dashboard_content')
<div class="space-y-4">

  <!-- 1. COMPACT KPI STATUS STRIP -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
    <!-- Metric 1: Pending -->
    <div class="flex items-center justify-between p-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border)] shadow-xs">
      <div class="flex items-center gap-2">
        <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
        <span class="text-xs font-bold text-slate-700">1. Pending</span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <h3 id="stat-pending-count" class="font-sans font-black text-lg sm:text-xl text-slate-900">0</h3>
        <span id="stat-pending-sum" class="font-mono text-xs font-semibold text-orange-600">₹0</span>
      </div>
    </div>

    <!-- Metric 2: Cooking -->
    <div class="flex items-center justify-between p-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border)] shadow-xs">
      <div class="flex items-center gap-2">
        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
        <span class="text-xs font-bold text-slate-700">2. Cooking</span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <h3 id="stat-cooking-count" class="font-sans font-black text-lg sm:text-xl text-slate-900">0</h3>
        <span id="stat-cooking-sum" class="font-mono text-xs font-semibold text-amber-600">₹0</span>
      </div>
    </div>

    <!-- Metric 3: Ready -->
    <div class="flex items-center justify-between p-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border)] shadow-xs">
      <div class="flex items-center gap-2">
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
        <span class="text-xs font-bold text-slate-700">3. Ready</span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <h3 id="stat-ready-count" class="font-sans font-black text-lg sm:text-xl text-slate-900">0</h3>
        <span id="stat-ready-sum" class="font-mono text-xs font-semibold text-emerald-600">₹0</span>
      </div>
    </div>
  </div>

  <!-- 2. STREAMLINED CONTROL TOOLBAR -->
  <div class="p-3 sm:p-3.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border)] shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-2.5">
    <!-- Left: Search Box -->
    <div class="relative flex-1 max-w-sm">
      <input type="text" id="order-search" oninput="filterOrders()" placeholder="Search table #, token, or dish..." class="w-full pl-9 pr-8 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-lg focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] transition">
      <i data-lucide="search" class="w-4 h-4 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <button id="search-clear-btn" onclick="clearSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-[var(--text-muted)] hover:text-[var(--text-primary)]">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
      </button>
    </div>

    <!-- Center: Origin Filter Pills -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 md:pb-0 scrollbar-none">
      <button onclick="setOriginFilter('all')" id="filter-origin-all" class="px-3 py-1.5 rounded-lg text-xs font-bold transition bg-[var(--accent)] text-white shadow-xs shrink-0 cursor-pointer">
        All Orders
      </button>
      <button onclick="setOriginFilter('dine_in')" id="filter-origin-dine_in" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[var(--border)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] transition flex items-center gap-1.5 shrink-0 cursor-pointer">
        <i data-lucide="utensils" class="w-3.5 h-3.5"></i>
        <span>Dine-In</span>
      </button>
      <button onclick="setOriginFilter('takeaway')" id="filter-origin-takeaway" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[var(--border)] text-purple-700 hover:bg-purple-50 transition flex items-center gap-1.5 shrink-0 cursor-pointer">
        <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-purple-600"></i>
        <span>Takeaway</span>
      </button>
      <button onclick="setOriginFilter('urgent')" id="filter-origin-urgent" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[var(--border)] text-red-600 hover:bg-red-50 transition flex items-center gap-1.5 shrink-0 cursor-pointer">
        <i data-lucide="clock" class="w-3.5 h-3.5 text-red-500"></i>
        <span>Urgent (>10m)</span>
      </button>
      <button onclick="setOriginFilter('room_service')" id="filter-origin-room_service" class="hidden px-3 py-1.5 rounded-lg text-xs font-semibold border border-[var(--border)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] transition items-center gap-1.5 shrink-0 cursor-pointer">
        <i data-lucide="hotel" class="w-3.5 h-3.5 text-purple-500"></i>
        <span>Room Service</span>
      </button>
    </div>

    <!-- Right: Quick Actions -->
    <div class="flex items-center gap-2 justify-end shrink-0">
      <button onclick="toggleAudioAlerts()" id="audio-toggle-btn" class="px-2.5 py-1.5 rounded-lg border border-[var(--border)] bg-[var(--bg-base)] hover:bg-[var(--bg-hover)] text-xs font-semibold text-[var(--text-secondary)] transition flex items-center gap-1.5 cursor-pointer" title="Toggle audio chime">
        <i data-lucide="volume-2" id="audio-icon" class="w-3.5 h-3.5 text-emerald-600"></i>
        <span id="audio-text" class="hidden sm:inline">Chime</span>
      </button>

      <button onclick="loadOrders()" class="p-2 rounded-lg border border-[var(--border)] bg-[var(--bg-base)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] transition active:scale-95 cursor-pointer" title="Refresh orders">
        <i data-lucide="refresh-cw" id="refresh-icon" class="w-3.5 h-3.5"></i>
      </button>
    </div>
  </div>

  <!-- Live Waiter & Water Table Calls Strip (Auto-shown when tables call) -->
  <div id="waiter-calls-panel" class="hidden p-3.5 rounded-xl bg-amber-50/90 border-2 border-amber-300 shadow-xs space-y-2.5">
    <div class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span>
        <h3 class="font-bold text-xs uppercase tracking-wider text-amber-900">Active Table Service Calls</h3>
        <span id="waiter-calls-count" class="px-2 py-0.5 rounded-full bg-amber-200 text-amber-900 font-mono font-bold text-[11px]">0</span>
      </div>
      <span class="text-[11px] font-medium text-amber-800 hidden sm:inline">Tap Acknowledge when heading to the table</span>
    </div>
    <div id="waiter-calls-list" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
  </div>

  <!-- Mobile Stage Switcher Tabs (Compact) -->
  <div class="flex lg:hidden items-center gap-1 p-1 rounded-xl bg-[var(--bg-surface)] border border-[var(--border)] overflow-x-auto text-xs font-bold scrollbar-none">
    <button onclick="switchMobileStage('all')" id="m-stage-all" class="flex-1 min-w-[60px] py-1.5 rounded-lg bg-[var(--accent)] text-white text-center cursor-pointer">All</button>
    <button onclick="switchMobileStage('pending')" id="m-stage-pending" class="flex-1 min-w-[75px] py-1.5 rounded-lg text-[var(--text-secondary)] text-center cursor-pointer">Pending (<span id="m-cnt-pending">0</span>)</button>
    <button onclick="switchMobileStage('preparing')" id="m-stage-preparing" class="flex-1 min-w-[75px] py-1.5 rounded-lg text-[var(--text-secondary)] text-center cursor-pointer">Cooking (<span id="m-cnt-preparing">0</span>)</button>
    <button onclick="switchMobileStage('ready')" id="m-stage-ready" class="flex-1 min-w-[70px] py-1.5 rounded-lg text-[var(--text-secondary)] text-center cursor-pointer">Ready (<span id="m-cnt-ready">0</span>)</button>
  </div>

  <!-- 3. KANBAN 3-LANE BOARD (Active Orders: Pending, Cooking, Ready) -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-3 xl:gap-4 items-start">
    
    <!-- LANE 1: PENDING -->
    <div id="lane-container-pending" class="rounded-xl bg-[var(--bg-surface)] border border-orange-300 shadow-xs flex flex-col overflow-hidden">
      <div class="sticky top-0 z-20 px-3.5 py-2.5 bg-orange-50/80 backdrop-blur-md border-b border-orange-200 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-orange-500"></span>
          <h3 class="font-bold text-xs uppercase tracking-wider text-orange-800">1. Pending</h3>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="count-pending" class="px-2 py-0.5 rounded-full bg-orange-200/70 text-orange-800 font-bold font-mono text-xs">0</span>
          <span id="sum-pending" class="text-[10px] font-mono text-slate-500 hidden xl:inline">₹0</span>
        </div>
      </div>
      <div id="col-pending" class="p-3 space-y-2.5 min-h-[350px] max-h-[calc(100vh-230px)] overflow-y-auto lane-scroll">
        <div class="p-8 text-center text-xs text-slate-400 flex flex-col items-center justify-center gap-1.5">
          <i data-lucide="check-circle" class="w-6 h-6 opacity-30"></i>
          <span class="font-semibold text-slate-600">All tickets accepted</span>
        </div>
      </div>
    </div>

    <!-- LANE 2: PREPARING -->
    <div id="lane-container-preparing" class="rounded-xl bg-[var(--bg-surface)] border border-amber-300 shadow-xs flex flex-col overflow-hidden">
      <div class="sticky top-0 z-20 px-3.5 py-2.5 bg-amber-50/80 backdrop-blur-md border-b border-amber-200 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-amber-500"></span>
          <h3 class="font-bold text-xs uppercase tracking-wider text-amber-800">2. Cooking</h3>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="count-preparing" class="px-2 py-0.5 rounded-full bg-amber-200/70 text-amber-800 font-bold font-mono text-xs">0</span>
          <span id="sum-preparing" class="text-[10px] font-mono text-slate-500 hidden xl:inline">₹0</span>
        </div>
      </div>
      <div id="col-preparing" class="p-3 space-y-2.5 min-h-[350px] max-h-[calc(100vh-230px)] overflow-y-auto lane-scroll">
        <div class="p-8 text-center text-xs text-slate-400 flex flex-col items-center justify-center gap-1.5">
          <i data-lucide="chef-hat" class="w-6 h-6 opacity-30"></i>
          <span class="font-semibold text-slate-600">Kitchen clear</span>
        </div>
      </div>
    </div>

    <!-- LANE 3: READY -->
    <div id="lane-container-ready" class="rounded-xl bg-[var(--bg-surface)] border border-emerald-300 shadow-xs flex flex-col overflow-hidden">
      <div class="sticky top-0 z-20 px-3.5 py-2.5 bg-emerald-50/80 backdrop-blur-md border-b border-emerald-200 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
          <h3 class="font-bold text-xs uppercase tracking-wider text-emerald-800">3. Ready</h3>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="count-ready" class="px-2 py-0.5 rounded-full bg-emerald-200/70 text-emerald-800 font-bold font-mono text-xs">0</span>
          <span id="sum-ready" class="text-[10px] font-mono text-slate-500 hidden xl:inline">₹0</span>
        </div>
      </div>
      <div id="col-ready" class="p-3 space-y-2.5 min-h-[350px] max-h-[calc(100vh-230px)] overflow-y-auto lane-scroll">
        <div class="p-8 text-center text-xs text-slate-400 flex flex-col items-center justify-center gap-1.5">
          <i data-lucide="bell" class="w-6 h-6 opacity-30"></i>
          <span class="font-semibold text-slate-600">No ready dishes</span>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- CANCEL ORDER REASON MODAL -->
<div id="cancel-modal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden backdrop-blur-sm">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-2xl w-full max-w-md p-6 animate-in zoom-in-95 duration-200">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border)] mb-4">
      <div class="flex items-center gap-2 text-red-600">
        <div class="w-8 h-8 rounded-lg bg-red-500/10 flex items-center justify-center">
          <i data-lucide="alert-triangle" class="w-4 h-4"></i>
        </div>
        <h3 class="font-serif font-bold text-base text-[var(--text-primary)]">Cancel Meal Ticket</h3>
      </div>
      <button onclick="closeCancelModal()" class="p-1.5 rounded-full text-[var(--text-muted)] hover:text-[var(--text-primary)]">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <p class="text-xs text-[var(--text-secondary)] mb-3">Please specify why this order is being cancelled. This will notify the guest session and cancel kitchen billing.</p>

    <!-- Quick Preset Reasons -->
    <div class="mb-3 space-y-1.5">
      <label class="block text-[11px] font-bold uppercase tracking-wider text-[var(--text-muted)]">Quick Reason</label>
      <div class="flex flex-wrap gap-1.5 text-xs">
        <button type="button" onclick="setCancelReason('Dish item 86\'d (Out of stock)')" class="px-2.5 py-1 rounded-full border border-[var(--border)] bg-[var(--bg-base)] text-[var(--text-secondary)] hover:border-red-500 hover:text-red-600 text-[11px] transition">Item Out of Stock</button>
        <button type="button" onclick="setCancelReason('Guest requested cancellation')" class="px-2.5 py-1 rounded-full border border-[var(--border)] bg-[var(--bg-base)] text-[var(--text-secondary)] hover:border-red-500 hover:text-red-600 text-[11px] transition">Guest Cancelled</button>
        <button type="button" onclick="setCancelReason('Duplicate order placed')" class="px-2.5 py-1 rounded-full border border-[var(--border)] bg-[var(--bg-base)] text-[var(--text-secondary)] hover:border-red-500 hover:text-red-600 text-[11px] transition">Duplicate Order</button>
        <button type="button" onclick="setCancelReason('Kitchen closing / Over capacity')" class="px-2.5 py-1 rounded-full border border-[var(--border)] bg-[var(--bg-base)] text-[var(--text-secondary)] hover:border-red-500 hover:text-red-600 text-[11px] transition">Kitchen Closing</button>
      </div>
    </div>

    <textarea id="cancel-reason-input" rows="2" placeholder="Provide additional details..." class="w-full px-3 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] focus:outline-none focus:border-red-500 text-[var(--text-primary)] mb-4"></textarea>

    <div class="flex justify-end gap-2.5 pt-2 border-t border-[var(--border)]">
      <button onclick="closeCancelModal()" class="px-4 py-2 text-xs font-semibold rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] transition">Back</button>
      <button onclick="confirmCancelOrder()" class="px-4 py-2 text-xs font-bold rounded-[var(--radius-md)] bg-red-600 hover:bg-red-700 text-white shadow-sm transition active:scale-95">Confirm Cancellation</button>
    </div>
  </div>
</div>

<script>
  // Bespoke Vector Dietary Emblems
  const VYORA_DIET = {
    vegDot: `<svg class="w-3 h-3 shrink-0" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="3.5" stroke="#059669" stroke-width="1.8" fill="#ECFDF5"/><circle cx="8" cy="8" r="3.5" fill="#059669"/></svg>`,
    nonVegDot: `<svg class="w-3 h-3 shrink-0" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="3.5" stroke="#DC2626" stroke-width="1.8" fill="#FEF2F2"/><polygon points="8,4.2 12,11.5 4,11.5" fill="#DC2626"/></svg>`
  };

  let allOrders = [];
  let activeServiceCalls = [];
  let pendingCancelOrderId = null;
  let activeOriginFilter = 'all';
  let activeMobileStage = 'all';
  let audioAlertsActive = !(window.isNotificationMuted && window.isNotificationMuted());
  let pollTimer = null;

  document.addEventListener('DOMContentLoaded', () => {
    checkHotelConditionality();
    syncOrdersChimeBtn();
    loadOrders();
    loadServiceCalls();
    pollTimer = setInterval(() => {
      loadOrders();
      loadServiceCalls();
    }, 5000);

    window.addEventListener('qrestro:order:new', () => loadOrders());
    window.addEventListener('qrestro:order:updated', () => loadOrders());
    window.addEventListener('qrestro:service:request', () => loadServiceCalls());
    window.addEventListener('qrestro:service:updated', () => loadServiceCalls());
    window.addEventListener('vyora:sound:changed', () => {
      audioAlertsActive = !(window.isNotificationMuted && window.isNotificationMuted());
      syncOrdersChimeBtn();
    });
  });

  function syncOrdersChimeBtn() {
    const icon = document.getElementById('audio-icon');
    const text = document.getElementById('audio-text');
    if (!icon || !text) return;
    if (audioAlertsActive) {
      icon.setAttribute('data-lucide', 'volume-2');
      icon.className = 'w-3.5 h-3.5 text-emerald-600';
      text.textContent = 'Chime Active';
    } else {
      icon.setAttribute('data-lucide', 'volume-x');
      icon.className = 'w-3.5 h-3.5 text-slate-400';
      text.textContent = 'Chime Muted';
    }
    if (window.lucide) lucide.createIcons();
  }

  async function loadServiceCalls() {
    const role = (window.VYORA_AUTH?.role || '').toUpperCase();
    if (window.VYORA_AUTH?.isStaff && role === 'CHEF') return;

    try {
      const res = await fetch('/api/service-requests?status=pending,acknowledged', { headers: window.getAuthHeader() });
      if (!res.ok) return;
      const data = await res.json();
      if (data.success && Array.isArray(data.data)) {
        activeServiceCalls = data.data;
        renderServiceCalls();
      }
    } catch (e) {
      console.error('Error loading service calls:', e);
    }
  }

  function renderServiceCalls() {
    const panel = document.getElementById('waiter-calls-panel');
    const listEl = document.getElementById('waiter-calls-list');
    const countEl = document.getElementById('waiter-calls-count');
    if (!panel || !listEl) return;

    if (activeServiceCalls.length === 0) {
      panel.classList.add('hidden');
      listEl.innerHTML = '';
      if (countEl) countEl.textContent = '0';
      return;
    }

    panel.classList.remove('hidden');
    if (countEl) countEl.textContent = activeServiceCalls.length;

    listEl.innerHTML = activeServiceCalls.map(sr => {
      const isWater = sr.type === 'water';
      const isAck = sr.status === 'acknowledged';
      const timeInfo = formatTimeAgo(sr.createdAt);
      const badgeClass = isWater ? 'bg-blue-600 text-white' : 'bg-amber-600 text-white';
      const label = isWater ? 'Water Requested' : 'Waiter Called';
      const iconName = isWater ? 'droplet' : 'bell-ring';

      return `
        <div class="p-3 rounded-xl bg-white border ${isAck ? 'border-emerald-300' : 'border-amber-300'} shadow-xs flex items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-lg ${badgeClass} flex items-center justify-center shrink-0">
              <i data-lucide="${iconName}" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <p class="font-bold text-xs text-slate-900 truncate">Table #${Number(sr.tableNumber)} • ${label}</p>
              <p class="text-[11px] font-medium ${isAck ? 'text-emerald-700' : 'text-amber-700'}">${isAck ? 'Acknowledged' : 'Waiting'} • ${timeInfo.text}</p>
            </div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            ${!isAck ? `
              <button onclick="updateServiceCallStatus('${sr.id}', 'acknowledged')" class="px-2.5 py-1.5 min-h-[36px] rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold transition cursor-pointer">
                On My Way
              </button>
            ` : ''}
            <button onclick="updateServiceCallStatus('${sr.id}', 'completed')" class="px-2.5 py-1.5 min-h-[36px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer">
              Done
            </button>
          </div>
        </div>
      `;
    }).join('');

    if (window.lucide) lucide.createIcons();
  }

  async function updateServiceCallStatus(id, status) {
    try {
      const res = await fetch(`/api/service-requests/${id}`, {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ status }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.showToast(status === 'acknowledged' ? 'Marked as On My Way' : 'Table call completed!', 'success');
        loadServiceCalls();
      }
    } catch (e) {
      console.error(e);
    }
  }

  function checkHotelConditionality() {
    try {
      const ownerStr = localStorage.getItem('owner');
      const owner = ownerStr ? JSON.parse(ownerStr) : null;
      const bType = owner ? (owner.businessType || 'RESTAURANT') : (localStorage.getItem('businessType') || 'RESTAURANT');

      const roomServiceBtn = document.getElementById('filter-origin-room_service');
      const searchInput = document.getElementById('order-search');

      const hasConnectedHotel = Boolean(owner && owner.hasConnectedHotel);
      if (bType === 'RESTAURANT' && !hasConnectedHotel) {
        if (roomServiceBtn) roomServiceBtn.style.display = 'none';
        if (searchInput) searchInput.placeholder = 'Search table #, token, or dish...';
      } else {
        if (roomServiceBtn) roomServiceBtn.style.display = 'inline-flex';
        if (searchInput) searchInput.placeholder = 'Filter by room, table, or dish...';
      }
    } catch(e) {}
  }

  function toggleAudioAlerts() {
    if (window.toggleGlobalSoundMute) {
      window.toggleGlobalSoundMute();
      return;
    }
    audioAlertsActive = !audioAlertsActive;
    syncOrdersChimeBtn();
  }

  function formatTimeAgo(isoString) {
    if (!isoString) return { text: 'just now', minutes: 0 };
    const diffSec = Math.max(0, Math.floor((Date.now() - new Date(isoString).getTime()) / 1000));
    const mins = Math.floor(diffSec / 60);
    if (mins < 1) return { text: 'just now', minutes: 0 };
    if (mins < 60) return { text: `${mins}m ago`, minutes: mins };
    const hours = Math.floor(mins / 60);
    if (hours < 24) return { text: `${hours}h ago`, minutes: mins };
    return { text: `${Math.floor(hours / 24)}d ago`, minutes: mins };
  }

  async function loadOrders() {
    const icon = document.getElementById('refresh-icon');
    if (icon) icon.classList.add('animate-spin');

    try {
      const res = await fetch('/api/orders?limit=100', { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && Array.isArray(data.data)) {
        allOrders = data.data;
        updateHUDMetrics(allOrders);
        filterOrders();
      }
    } catch(e) {
      console.error('Error loading orders:', e);
    } finally {
      if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 350);
    }
  }

  function updateHUDMetrics(orders) {
    let pCount = 0, pSum = 0;
    let cCount = 0, cSum = 0;
    let rCount = 0, rSum = 0;

    orders.forEach(o => {
      const amt = parseFloat(o.totalAmount) || 0;
      if (o.status === 'pending') { pCount++; pSum += amt; }
      else if (o.status === 'preparing') { cCount++; cSum += amt; }
      else if (o.status === 'ready') { rCount++; rSum += amt; }
    });

    const elPCount = document.getElementById('stat-pending-count'); if (elPCount) elPCount.textContent = pCount;
    const elPSum = document.getElementById('stat-pending-sum'); if (elPSum) elPSum.textContent = `₹${pSum.toFixed(2)}`;
    const elCCount = document.getElementById('stat-cooking-count'); if (elCCount) elCCount.textContent = cCount;
    const elCSum = document.getElementById('stat-cooking-sum'); if (elCSum) elCSum.textContent = `₹${cSum.toFixed(2)}`;
    const elRCount = document.getElementById('stat-ready-count'); if (elRCount) elRCount.textContent = rCount;
    const elRSum = document.getElementById('stat-ready-sum'); if (elRSum) elRSum.textContent = `₹${rSum.toFixed(2)}`;

    // Mobile badge counters
    const mP = document.getElementById('m-cnt-pending'); if (mP) mP.textContent = pCount;
    const mC = document.getElementById('m-cnt-preparing'); if (mC) mC.textContent = cCount;
    const mR = document.getElementById('m-cnt-ready'); if (mR) mR.textContent = rCount;

    // Header sum labels
    const sP = document.getElementById('sum-pending'); if (sP) sP.textContent = `₹${pSum.toFixed(0)}`;
    const sC = document.getElementById('sum-preparing'); if (sC) sC.textContent = `₹${cSum.toFixed(0)}`;
    const sR = document.getElementById('sum-ready'); if (sR) sR.textContent = `₹${rSum.toFixed(0)}`;
  }

  function setOriginFilter(filter) {
    activeOriginFilter = filter;
    ['all', 'dine_in', 'room_service', 'takeaway', 'urgent'].forEach(f => {
      const btn = document.getElementById(`filter-origin-${f}`);
      if (!btn) return;
      if (f === filter) {
        btn.className = 'px-3 py-1.5 rounded-full text-xs font-bold transition bg-[var(--accent)] text-white shadow-xs shrink-0 flex items-center gap-1';
      } else {
        const textCol = f === 'urgent' ? 'text-red-600' : (f === 'takeaway' ? 'text-purple-700' : 'text-[var(--text-secondary)]');
        btn.className = `px-3 py-1.5 rounded-full text-xs font-semibold border border-[var(--border)] ${textCol} hover:bg-[var(--bg-hover)] transition flex items-center gap-1 shrink-0`;
      }
    });
    filterOrders();
  }

  function switchMobileStage(stage) {
    activeMobileStage = stage;
    ['all', 'pending', 'preparing', 'ready'].forEach(s => {
      const btn = document.getElementById(`m-stage-${s}`);
      if (!btn) return;
      if (s === stage) {
        btn.className = 'flex-1 min-w-[70px] py-1.5 rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-center';
      } else {
        btn.className = 'flex-1 min-w-[70px] py-1.5 rounded-[var(--radius-md)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] text-center';
      }
    });

    ['pending', 'preparing', 'ready'].forEach(lane => {
      const container = document.getElementById(`lane-container-${lane}`);
      if (!container) return;
      if (stage === 'all' || stage === lane) {
        container.classList.remove('hidden');
      } else {
        container.classList.add('hidden');
      }
    });
  }

  function filterOrders() {
    const searchEl = document.getElementById('order-search');
    const q = searchEl ? searchEl.value.toLowerCase().trim() : '';
    const clearBtn = document.getElementById('search-clear-btn');
    if (clearBtn) {
      if (q) clearBtn.classList.remove('hidden');
      else clearBtn.classList.add('hidden');
    }

    let filtered = allOrders;

    // Origin / Type Filter
    if (activeOriginFilter === 'dine_in') {
      filtered = filtered.filter(o => o.orderType === 'dine_in' || (!o.orderType && o.tableNumber > 0));
    } else if (activeOriginFilter === 'room_service') {
      filtered = filtered.filter(o => o.orderType === 'room_service');
    } else if (activeOriginFilter === 'takeaway') {
      filtered = filtered.filter(o => o.orderType === 'takeaway');
    } else if (activeOriginFilter === 'urgent') {
      filtered = filtered.filter(o => {
        if (o.status === 'completed' || o.status === 'cancelled') return false;
        const timeInfo = formatTimeAgo(o.createdAt);
        return timeInfo.minutes >= 10;
      });
    }

    // Search Query Filter
    if (q) {
      filtered = filtered.filter(o => {
        const matchTable = `table #${o.tableNumber}`.toLowerCase().includes(q) || String(o.tableNumber).includes(q);
        const matchRoom = o.roomNumber ? (`room #${o.roomNumber}`.toLowerCase().includes(q) || String(o.roomNumber).includes(q)) : false;
        const matchHotel = o.hotelName ? o.hotelName.toLowerCase().includes(q) : false;
        const matchToken = o.pickupToken ? o.pickupToken.toLowerCase().includes(q) : false;
        const matchCust = o.customerName ? o.customerName.toLowerCase().includes(q) : false;
        const matchPhone = o.customerPhone ? o.customerPhone.includes(q) : false;
        const matchNotes = o.notes ? o.notes.toLowerCase().includes(q) : false;
        const matchItems = (o.items || []).some(i => (i.menuItemName || '').toLowerCase().includes(q));
        return matchTable || matchRoom || matchHotel || matchToken || matchCust || matchPhone || matchNotes || matchItems;
      });
    }

    renderKanban(filtered);
  }

  function clearSearch() {
    const searchInput = document.getElementById('order-search');
    searchInput.value = '';
    const clearBtn = document.getElementById('search-clear-btn');
    if (clearBtn) clearBtn.classList.add('hidden');
    filterOrders();
  }

  function renderKanban(orders) {
    const cols = {
      pending: document.getElementById('col-pending'),
      preparing: document.getElementById('col-preparing'),
      ready: document.getElementById('col-ready'),
    };

    const counts = { pending: 0, preparing: 0, ready: 0 };
    Object.values(cols).forEach(col => { if (col) col.innerHTML = ''; });

    orders.forEach((order, idx) => {
      // Completed and cancelled orders are excluded from live active board
      if (order.status === 'cancelled' || order.status === 'completed') return;
      if (counts[order.status] !== undefined) counts[order.status]++;

      const col = cols[order.status];
      if (!col) return;

      const card = createOrderCard(order, idx + 1);
      col.appendChild(card);
    });

    // Update count labels and empty states
    Object.keys(counts).forEach(key => {
      const badge = document.getElementById(`count-${key}`);
      if (badge) badge.textContent = counts[key];
      if (counts[key] === 0 && cols[key]) {
        let emptyIcon = 'check-circle';
        let emptyTitle = 'No tickets';
        let emptySubtitle = 'All tickets processed';
        if (key === 'pending') {
          emptyIcon = 'check-circle';
          emptyTitle = 'All Pending Tickets Accepted';
          emptySubtitle = 'New customer orders will chime here live.';
        } else if (key === 'preparing') {
          emptyIcon = 'chef-hat';
          emptyTitle = 'Kitchen Station Clear';
          emptySubtitle = 'Accepted tickets move here for prep.';
        } else if (key === 'ready') {
          emptyIcon = 'bell';
          emptyTitle = 'No Plated Orders Waiting';
          emptySubtitle = 'Dishes ready for delivery will appear here.';
        }

        cols[key].innerHTML = `
          <div class="p-10 text-center text-xs text-[var(--text-muted)] flex flex-col items-center justify-center gap-2">
            <i data-lucide="${emptyIcon}" class="w-8 h-8 opacity-40"></i>
            <span class="font-bold text-[var(--text-primary)]">${emptyTitle}</span>
            <span class="text-[10px]">${emptySubtitle}</span>
          </div>
        `;
      }
    });

    if (window.lucide) lucide.createIcons();
  }

  function createOrderCard(order, seqIndex) {
    const card = document.createElement('div');
    const isPending = order.status === 'pending';
    const isRoomService = order.orderType === 'room_service';
    const isTakeaway = order.orderType === 'takeaway';
    const timeInfo = formatTimeAgo(order.createdAt);
    const isUrgent = isPending && timeInfo.minutes >= 10;

    // Card Surface: Clean 1px border with soft micro-shadow
    let cardAccent = 'border-slate-200 hover:border-slate-300';
    if (isUrgent) {
      cardAccent = 'border-red-400 bg-red-50/20 shadow-xs ring-1 ring-red-400';
    } else if (isPending) {
      cardAccent = 'border-orange-300 hover:border-orange-400';
    } else if (order.status === 'preparing') {
      cardAccent = 'border-amber-300 hover:border-amber-400';
    } else if (order.status === 'ready') {
      cardAccent = 'border-emerald-300 hover:border-emerald-400';
    }

    card.className = `p-3.5 rounded-xl bg-white border ${cardAccent} shadow-xs hover:shadow-sm transition-all duration-150 space-y-2.5`;

    // Location Header: Table vs Takeaway
    let locationPill = '';
    if (isTakeaway) {
      locationPill = `
        <div class="flex items-center gap-1.5 min-w-0">
          <span class="px-2 py-0.5 rounded-md bg-purple-600 text-white font-mono font-bold text-xs shrink-0">
            ${order.pickupToken || '#TK'}
          </span>
          <span class="font-bold text-xs text-purple-950 truncate max-w-[130px]">
            ${escapeHtml(order.customerName || 'Takeaway')}
          </span>
        </div>`;
    } else if (isRoomService) {
      locationPill = `
        <div class="flex items-center gap-1.5 min-w-0">
          <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 font-bold text-xs shrink-0">
            Room #${order.roomNumber}
          </span>
          <span class="text-[11px] font-semibold text-purple-700 truncate max-w-[120px]">${escapeHtml(order.hotelName || 'Hotel')}</span>
        </div>`;
    } else {
      locationPill = `
        <div class="flex items-center gap-1.5 min-w-0">
          <span class="px-2 py-0.5 rounded-md bg-[var(--accent)] text-white font-sans font-black text-xs shrink-0">
            Table #${order.tableNumber}
          </span>
          <span class="text-[11px] font-bold text-slate-500">Dine-in</span>
        </div>`;
    }

    // Time pill
    const timeDisplay = isUrgent
      ? `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-red-100 text-red-700 animate-pulse flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> ${timeInfo.text}</span>`
      : `<span class="text-[11px] font-mono text-slate-400 flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> ${timeInfo.text}</span>`;

    // Clean, readable item list (Clean bold quantities, no distracting price tags per line)
    const itemsHtml = (order.items || []).map(i => {
      const isVeg = i.isVeg !== false && i.is_veg !== false && i.isVeg !== 0 && i.is_veg !== 0;
      const dietDot = isVeg ? VYORA_DIET.vegDot : VYORA_DIET.nonVegDot;

      return `
        <div class="flex items-center justify-between text-xs py-0.5">
          <div class="flex items-center gap-1.5 min-w-0">
            <span class="font-mono font-black text-slate-900 text-xs w-4 shrink-0">${i.quantity}×</span>
            ${dietDot}
            <span class="font-bold text-slate-800 truncate text-xs">${escapeHtml(i.menuItemName)}</span>
          </div>
        </div>
      `;
    }).join('');

    // Chef Note Callout (Subtle, clean)
    const notesHtml = order.notes ? `
      <div class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-medium flex items-start gap-1.5 leading-snug">
        <i data-lucide="message-square" class="w-3.5 h-3.5 text-amber-600 shrink-0 mt-0.5"></i>
        <span class="truncate">${escapeHtml(order.notes)}</span>
      </div>
    ` : '';

    // Action Controls per Lane Stage
    let actionBtn = '';
    if (order.status === 'pending') {
      actionBtn = `
        <button onclick="updateOrderStatus('${order.id}', 'preparing')" class="px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1 active:scale-95 cursor-pointer">
          <i data-lucide="flame" class="w-3.5 h-3.5"></i>
          <span>Accept</span>
        </button>
      `;
    } else if (order.status === 'preparing') {
      actionBtn = `
        <button onclick="updateOrderStatus('${order.id}', 'ready')" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1 active:scale-95 cursor-pointer">
          <i data-lucide="check" class="w-3.5 h-3.5"></i>
          <span>Ready</span>
        </button>
      `;
    } else if (order.status === 'ready') {
      const readyLabel = isTakeaway ? 'Hand Over' : 'Mark Served';
      actionBtn = `
        <button onclick="updateOrderStatus('${order.id}', 'completed')" class="px-3 py-1.5 rounded-lg bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white font-bold text-xs shadow-xs transition flex items-center gap-1 active:scale-95 cursor-pointer">
          <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
          <span>${readyLabel}</span>
        </button>
      `;
    } else if (order.status === 'completed') {
      actionBtn = `
        <span class="px-2 py-1 rounded-md bg-slate-100 text-slate-600 font-bold text-[11px] flex items-center gap-1">
          <i data-lucide="check-circle" class="w-3 h-3 text-emerald-600"></i> Done
        </span>
      `;
    }

    const cancelBtn = order.status !== 'completed' ? `
      <button onclick="openCancelModal('${order.id}')" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer" title="Cancel Order">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
      </button>
    ` : '';

    const isPaid = order.paymentStatus === 'paid';

    card.innerHTML = `
      <!-- Header -->
      <div class="flex items-center justify-between pb-2 border-b border-slate-100 gap-2">
        ${locationPill}
        ${timeDisplay}
      </div>

      <!-- Items List -->
      <div class="space-y-0.5 py-0.5">
        ${itemsHtml}
      </div>

      <!-- Special Notes -->
      ${notesHtml}

      <!-- Bottom Row -->
      <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
        <div class="flex items-center gap-1.5">
          <span class="font-mono font-black text-sm text-slate-900">₹${parseFloat(order.totalAmount).toFixed(0)}</span>
          <span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${isPaid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
            ${isPaid ? 'PAID' : (isTakeaway ? 'UPI DUE' : 'UNPAID')}
          </span>
        </div>
        <div class="flex items-center gap-1">
          ${actionBtn}
          ${cancelBtn}
        </div>
      </div>
    `;

    return card;
  }

  async function updateOrderStatus(id, newStatus) {
    try {
      const res = await fetch(`/api/orders/${id}`, {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ status: newStatus }),
      });
      const data = await res.json();
      if (data.success) {
        let msg = `Order moved to ${newStatus}`;
        if (newStatus === 'preparing') msg = 'Ticket accepted • Chef cooking started';
        else if (newStatus === 'ready') msg = 'Order plated • Ready for table dispatch';
        else if (newStatus === 'completed') msg = 'Order served & settled';
        
        window.showToast(msg, newStatus === 'preparing' ? 'order' : 'success');
        loadOrders();
      }
    } catch(e) {
      console.error(e);
    }
  }

  function openCancelModal(id) {
    pendingCancelOrderId = id;
    document.getElementById('cancel-modal').classList.remove('hidden');
  }

  function closeCancelModal() {
    pendingCancelOrderId = null;
    document.getElementById('cancel-modal').classList.add('hidden');
    document.getElementById('cancel-reason-input').value = '';
  }

  function setCancelReason(reason) {
    document.getElementById('cancel-reason-input').value = reason;
  }

  async function confirmCancelOrder() {
    const reason = document.getElementById('cancel-reason-input').value.trim();
    if (!reason) {
      alert('Please specify a cancellation reason.');
      return;
    }
    try {
      const res = await fetch(`/api/orders/${pendingCancelOrderId}`, {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ status: 'cancelled', cancellationReason: reason }),
      });
      const data = await res.json();
      if (data.success) {
        window.showToast('Order ticket cancelled.', 'info');
        closeCancelModal();
        loadOrders();
      }
    } catch(e) {
      console.error(e);
    }
  }
</script>
@endsection
