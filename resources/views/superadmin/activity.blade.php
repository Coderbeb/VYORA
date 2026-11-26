@extends('layouts.superadmin')

@section('title', 'Live Activity & Network — ' . \App\Models\PlatformSetting::get('platform_name', 'Vyora') . ' Admin')
@section('breadcrumb', 'Live Activity & Network')
@section('page_title', 'Live Operations & Partner Network')

@section('topbar_actions')
  <button type="button" onclick="loadActivity()" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 min-h-[40px]">
    <i data-lucide="refresh-cw" id="act-ref-icon" class="w-3.5 h-3.5 text-inkSecondary"></i>
    <span>Refresh Feed</span>
  </button>
@endsection

@push('styles')
<style>
  .sa-tablist {
    display: flex;
    overflow-x: auto;
    gap: 0.25rem;
    scrollbar-width: none;
    border-bottom: 1px solid rgba(6, 40, 30, 0.10);
  }
  .sa-tablist::-webkit-scrollbar { display: none; }

  .sa-tab {
    position: relative;
    flex: none;
    padding: 0.75rem 1rem;
    font-size: 12px;
    font-weight: 600;
    color: #445750;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    min-height: 44px;
    transition: color 0.18s ease;
    cursor: pointer;
  }
  .sa-tab:hover { color: #0F1C18; }
  .sa-tab[aria-selected="true"] {
    color: #064E3B;
  }
  .sa-tab[aria-selected="true"]::after {
    content: "";
    position: absolute;
    inset: auto 0 0;
    border-block-end: 3px solid #064E3B;
  }
</style>
@endpush

@section('superadmin_content')
<div class="space-y-6">
  <!-- 1. Summary Strip -->
  <section class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="ui-sheet rounded-2xl p-4">
      <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Total Orders</span>
      <p id="act-orders-total" class="font-display text-xl font-extrabold text-ink mt-0.5 tabular-nums">0</p>
    </div>
    <div class="ui-sheet rounded-2xl p-4">
      <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Active Kitchen Queue</span>
      <p id="act-active-queue" class="font-display text-xl font-extrabold text-amber-700 mt-0.5 tabular-nums">0</p>
    </div>
    <div class="ui-sheet rounded-2xl p-4">
      <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Active Hotel Stays</span>
      <p id="act-active-stays" class="font-display text-xl font-extrabold text-sky-700 mt-0.5 tabular-nums">0</p>
    </div>
    <div class="ui-sheet rounded-2xl p-4">
      <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Open Service Tickets</span>
      <p id="act-open-tickets" class="font-display text-xl font-extrabold text-brand-700 mt-0.5 tabular-nums">0</p>
    </div>
    <div class="col-span-2 md:col-span-1 ui-sheet rounded-2xl p-4">
      <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Partner Dining Links</span>
      <p id="act-partner-links" class="font-display text-xl font-extrabold text-ink mt-0.5 tabular-nums">0</p>
    </div>
  </section>

  <!-- 2. Tabbed Monitor Tray -->
  <div class="ui-tray rounded-[24px] p-2">
    <div class="ui-sheet rounded-[18px] p-4 sm:p-5">
      <!-- Accessible WAI-ARIA Tablist -->
      <div role="tablist" aria-label="Live platform operations views" class="sa-tablist" id="act-tablist">
        <button type="button" role="tab" id="tab-orders" aria-selected="true" tabindex="0" data-panel="panel-orders" class="sa-tab">
          <i data-lucide="shopping-bag" class="w-4 h-4"></i>
          <span>Orders Stream</span>
        </button>
        <button type="button" role="tab" id="tab-stays" aria-selected="false" tabindex="-1" data-panel="panel-stays" class="sa-tab">
          <i data-lucide="bed-double" class="w-4 h-4"></i>
          <span>Hotel Stays &amp; Guests</span>
        </button>
        <button type="button" role="tab" id="tab-services" aria-selected="false" tabindex="-1" data-panel="panel-services" class="sa-tab">
          <i data-lucide="concierge-bell" class="w-4 h-4"></i>
          <span>Housekeeping Tickets</span>
        </button>
        <button type="button" role="tab" id="tab-partners" aria-selected="false" tabindex="-1" data-panel="panel-partners" class="sa-tab">
          <i data-lucide="link-2" class="w-4 h-4"></i>
          <span>Partner Dining Network</span>
        </button>
      </div>

      <!-- Tab Panel 1: Orders Stream -->
      <div role="tabpanel" id="panel-orders" aria-labelledby="tab-orders" tabindex="0">
        <div class="pt-4 space-y-4">
          <div class="flex flex-wrap items-center gap-2">
            <div class="relative flex-1 min-w-[200px]">
              <i data-lucide="search" class="w-4 h-4 text-inkMuted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input type="search" id="act-q" oninput="debouncedOrdersFetch()" placeholder="Filter by venue, hotel, room #, pickup token, customer..." class="w-full pl-9 pr-3 py-2 text-xs bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none min-h-[40px]">
            </div>
            <select id="act-channel" onchange="loadActivity()" aria-label="Filter orders by channel" class="px-3 py-2 text-xs bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:outline-none min-h-[40px]">
              <option value="">All Channels</option>
              <option value="dine_in">Dine-In Table</option>
              <option value="room_service">In-Room Dining</option>
              <option value="takeaway">Self-Pickup</option>
            </select>
            <select id="act-status" onchange="loadActivity()" aria-label="Filter orders by status" class="px-3 py-2 text-xs bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:outline-none min-h-[40px]">
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="preparing">Preparing</option>
              <option value="ready">Ready</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>

          <div tabindex="0" role="region" aria-label="Platform-wide live orders table" class="overflow-x-auto rounded-xl border border-emerald-950/10">
            <table class="w-full text-left text-xs">
              <thead class="bg-canvas text-inkMuted font-mono uppercase text-[10px] tracking-wider border-b border-emerald-950/10">
                <tr>
                  <th scope="col" class="p-3">Venue / Origin</th>
                  <th scope="col" class="p-3">Channel &amp; Context</th>
                  <th scope="col" class="p-3">Status</th>
                  <th scope="col" class="p-3">Payment</th>
                  <th scope="col" class="p-3 text-right">Amount</th>
                  <th scope="col" class="p-3 text-right">Placed</th>
                </tr>
              </thead>
              <tbody id="act-orders-body" class="divide-y divide-emerald-950/5">
                <tr><td colspan="6" class="p-8 text-center text-inkMuted">Loading live orders...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Tab Panel 2: Hotel Stays -->
      <div role="tabpanel" id="panel-stays" aria-labelledby="tab-stays" hidden="until-found">
        <div class="pt-4">
          <div tabindex="0" role="region" aria-label="Hotel guest stays table" class="overflow-x-auto rounded-xl border border-emerald-950/10">
            <table class="w-full text-left text-xs">
              <thead class="bg-canvas text-inkMuted font-mono uppercase text-[10px] tracking-wider border-b border-emerald-950/10">
                <tr>
                  <th scope="col" class="p-3">Guest</th>
                  <th scope="col" class="p-3">Property</th>
                  <th scope="col" class="p-3">Room</th>
                  <th scope="col" class="p-3">Status</th>
                  <th scope="col" class="p-3 text-right">Rate / Deposit</th>
                  <th scope="col" class="p-3 text-right">Check-In</th>
                </tr>
              </thead>
              <tbody id="act-stays-body" class="divide-y divide-emerald-950/5">
                <tr><td colspan="6" class="p-8 text-center text-inkMuted">Loading hotel stays...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Tab Panel 3: Housekeeping & Concierge -->
      <div role="tabpanel" id="panel-services" aria-labelledby="tab-services" hidden="until-found">
        <div class="pt-4">
          <div tabindex="0" role="region" aria-label="Housekeeping and concierge service tickets table" class="overflow-x-auto rounded-xl border border-emerald-950/10">
            <table class="w-full text-left text-xs">
              <thead class="bg-canvas text-inkMuted font-mono uppercase text-[10px] tracking-wider border-b border-emerald-950/10">
                <tr>
                  <th scope="col" class="p-3">Service Requested</th>
                  <th scope="col" class="p-3">Hotel &amp; Room</th>
                  <th scope="col" class="p-3">Category</th>
                  <th scope="col" class="p-3">Status</th>
                  <th scope="col" class="p-3 text-right">Created</th>
                </tr>
              </thead>
              <tbody id="act-services-body" class="divide-y divide-emerald-950/5">
                <tr><td colspan="5" class="p-8 text-center text-inkMuted">Loading service requests...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Tab Panel 4: Cross-Business Partner Network -->
      <div role="tabpanel" id="panel-partners" aria-labelledby="tab-partners" hidden="until-found">
        <div class="pt-4">
          <div id="act-partners-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            <div class="col-span-full p-8 text-center text-xs text-inkMuted">Loading partner network...</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  let actCurrency = @json($currencySymbol ?? '₹');
  let actDebounceTimer = null;

  function setupAccessibleTabs() {
    const tablist = document.getElementById('act-tablist');
    const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
    const panels = tabs.map(t => document.getElementById(t.dataset.panel));

    function activateTab(tab, moveFocus = false) {
      tabs.forEach((t, idx) => {
        const selected = t === tab;
        t.setAttribute('aria-selected', selected ? 'true' : 'false');
        t.setAttribute('tabindex', selected ? '0' : '-1');
        const p = panels[idx];
        if (selected) {
          p.removeAttribute('hidden');
          p.setAttribute('tabindex', '0');
        } else {
          p.setAttribute('hidden', 'until-found');
          p.removeAttribute('tabindex');
        }
      });
      tab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
      if (moveFocus) tab.focus();
    }

    tabs.forEach((t, idx) => {
      t.addEventListener('click', () => activateTab(t));
      t.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') {
          e.preventDefault();
          activateTab(tabs[(idx + 1) % tabs.length], true);
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault();
          activateTab(tabs[(idx - 1 + tabs.length) % tabs.length], true);
        } else if (e.key === 'Home') {
          e.preventDefault();
          activateTab(tabs[0], true);
        } else if (e.key === 'End') {
          e.preventDefault();
          activateTab(tabs[tabs.length - 1], true);
        }
      });
    });

    panels.forEach((p, idx) => {
      p.addEventListener('beforematch', () => activateTab(tabs[idx]));
    });
  }

  function debouncedOrdersFetch() {
    clearTimeout(actDebounceTimer);
    actDebounceTimer = setTimeout(loadActivity, 250);
  }

  document.addEventListener('DOMContentLoaded', () => {
    setupAccessibleTabs();
    loadActivity();
  });

  async function loadActivity() {
    const icon = document.getElementById('act-ref-icon');
    if (icon) icon.classList.add('animate-spin');

    const params = new URLSearchParams();
    const channel = document.getElementById('act-channel')?.value;
    const status = document.getElementById('act-status')?.value;
    const q = document.getElementById('act-q')?.value.trim();
    if (channel) params.set('channel', channel);
    if (status) params.set('status', status);
    if (q) params.set('q', q);

    try {
      const res = await fetch('/api/superadmin/activity?' + params.toString(), {
        headers: window.getAuthHeader(),
        cache: 'no-store'
      });
      const json = await res.json();
      if (!res.ok || !json.success || !json.data) {
        throw new Error(json.error?.message || 'Unable to load activity feed');
      }

      const d = json.data;
      actCurrency = d.currencySymbol || actCurrency;

      document.getElementById('act-orders-total').textContent = d.summary?.ordersCount ?? 0;
      document.getElementById('act-active-queue').textContent = d.summary?.activeQueue ?? 0;
      document.getElementById('act-active-stays').textContent = d.summary?.activeStays ?? 0;
      document.getElementById('act-open-tickets').textContent = d.summary?.openTickets ?? 0;
      document.getElementById('act-partner-links').textContent = d.summary?.partnerLinks ?? 0;

      renderOrdersTable(d.orders || []);
      renderStaysTable(d.bookings || []);
      renderServicesTable(d.services || []);
      renderPartnersGrid(d.partners || []);
    } catch (e) {
      console.error(e);
      window.showToast?.(e.message || 'Error loading live activity', 'error');
    } finally {
      if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 350);
    }
  }

  function statusBadge(st) {
    const map = {
      pending: 'bg-amber-50 text-amber-800 border-amber-200',
      preparing: 'bg-orange-50 text-orange-800 border-orange-200',
      in_progress: 'bg-sky-50 text-sky-800 border-sky-200',
      ready: 'bg-emerald-50 text-emerald-700 border-emerald-200',
      active: 'bg-emerald-50 text-emerald-700 border-emerald-200',
      completed: 'bg-canvas text-inkSecondary border-emerald-950/15',
      checked_out: 'bg-canvas text-inkSecondary border-emerald-950/15',
      cancelled: 'bg-red-50 text-red-700 border-red-200',
    };
    const cls = map[st] || 'bg-canvas text-inkSecondary border-emerald-950/15';
    return `<span class="px-2 py-0.5 rounded-full border font-mono text-[10px] font-bold uppercase ${cls}">${window.escHtml(st)}</span>`;
  }

  function renderOrdersTable(orders) {
    const tbody = document.getElementById('act-orders-body');
    if (!orders.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-inkMuted">No matching orders found.</td></tr>';
      return;
    }
    tbody.innerHTML = orders.map(o => {
      const ctx = o.orderType === 'room_service'
        ? `Room #${o.roomNumber || '—'}`
        : (o.orderType === 'takeaway' ? `Pickup ${o.pickupToken ? '#' + o.pickupToken : ''} ${o.customerName ? '• ' + o.customerName : ''}` : `Table #${o.tableNumber || '—'}`);
      const origin = o.hotelName ? `${o.ownerName} ← 🏨 ${o.hotelName}` : o.ownerName;

      return `
        <tr class="hover:bg-canvas/70 transition">
          <td class="p-3">
            <a href="/superadmin/restaurants?inspect=${encodeURIComponent(o.ownerId)}" class="font-bold text-ink hover:text-brand-700 transition">${window.escHtml(origin)}</a>
            <span class="block font-mono text-[10px] text-inkMuted">${o.itemsCount} item${o.itemsCount === 1 ? '' : 's'}</span>
          </td>
          <td class="p-3">
            <span class="font-mono text-[10px] font-bold uppercase text-brand-700">${window.escHtml(o.orderType.replace('_', ' '))}</span>
            <span class="block text-inkSecondary">${window.escHtml(ctx)}</span>
          </td>
          <td class="p-3">${statusBadge(o.status)}</td>
          <td class="p-3 font-mono text-[11px] text-inkSecondary uppercase">${window.escHtml(o.paymentMethod)} • ${window.escHtml(o.paymentStatus)}</td>
          <td class="p-3 text-right font-mono font-bold text-ink tabular-nums">${window.formatMoney(o.totalAmount, actCurrency)}</td>
          <td class="p-3 text-right font-mono text-[11px] text-inkMuted">${window.timeAgo(o.createdAt)}</td>
        </tr>
      `;
    }).join('');
  }

  function renderStaysTable(stays) {
    const tbody = document.getElementById('act-stays-body');
    if (!stays.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-inkMuted">No hotel bookings recorded yet.</td></tr>';
      return;
    }
    tbody.innerHTML = stays.map(b => `
      <tr class="hover:bg-canvas/70 transition">
        <td class="p-3">
          <span class="font-bold text-ink">${window.escHtml(b.guestName)}</span>
          <span class="block font-mono text-[10px] text-inkMuted">${window.escHtml(b.guestPhone || '—')}</span>
        </td>
        <td class="p-3">
          <a href="/superadmin/restaurants?inspect=${encodeURIComponent(b.hotelId)}" class="font-semibold text-ink hover:text-brand-700 transition">${window.escHtml(b.hotelName)}</a>
        </td>
        <td class="p-3 font-mono font-bold text-ink">Room #${window.escHtml(b.roomNumber)} <span class="text-inkMuted font-normal">(F${b.floor})</span></td>
        <td class="p-3">${statusBadge(b.status)}</td>
        <td class="p-3 text-right font-mono tabular-nums">
          <strong class="text-ink">${window.formatMoney(b.roomRate, actCurrency)}</strong>
          <span class="block text-[10px] text-inkMuted">Dep: ${window.formatMoney(b.advanceDeposit, actCurrency)}</span>
        </td>
        <td class="p-3 text-right font-mono text-[11px] text-inkMuted">${window.timeAgo(b.checkIn)}</td>
      </tr>
    `).join('');
  }

  function renderServicesTable(services) {
    const tbody = document.getElementById('act-services-body');
    if (!services.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-inkMuted">No service requests logged yet.</td></tr>';
      return;
    }
    tbody.innerHTML = services.map(s => `
      <tr class="hover:bg-canvas/70 transition">
        <td class="p-3">
          <span class="font-bold text-ink">${window.escHtml(s.serviceName)}</span>
          ${s.notes ? `<span class="block text-[11px] text-inkMuted">${window.escHtml(s.notes)}</span>` : ''}
        </td>
        <td class="p-3">
          <span class="font-semibold text-ink">${window.escHtml(s.hotelName)}</span>
          <span class="block font-mono text-[10px] text-inkMuted">Room #${window.escHtml(s.roomNumber)}</span>
        </td>
        <td class="p-3 font-mono text-[10px] font-semibold uppercase text-brand-700">${window.escHtml(s.category)}</td>
        <td class="p-3">${statusBadge(s.status)}</td>
        <td class="p-3 text-right font-mono text-[11px] text-inkMuted">${window.timeAgo(s.createdAt)}</td>
      </tr>
    `).join('');
  }

  function renderPartnersGrid(partners) {
    const grid = document.getElementById('act-partners-grid');
    if (!partners.length) {
      grid.innerHTML = '<div class="col-span-full p-8 text-center text-xs text-inkMuted">No hotel ↔ restaurant partner links configured yet.</div>';
      return;
    }
    grid.innerHTML = partners.map(p => `
      <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between gap-2">
          <span class="font-mono text-[10px] font-bold uppercase px-2 py-0.5 rounded-full ${p.isActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-white text-inkMuted border border-emerald-950/10'}">
            ${p.isActive ? 'ACTIVE TIE-UP' : 'PAUSED'}
          </span>
          <span class="font-mono text-[10px] text-inkMuted">${window.escHtml(p.restaurantCuisine)}</span>
        </div>
        <div class="space-y-1.5">
          <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white border border-emerald-950/5">
            <span class="text-xs font-bold text-ink truncate">🏨 ${window.escHtml(p.hotelName)}</span>
            <span class="font-mono text-[10px] text-inkMuted">@${window.escHtml(p.hotelUsername)}</span>
          </div>
          <div class="text-center font-mono text-[10px] text-brand-700 font-bold">⇄ Room Dining Provider</div>
          <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white border border-emerald-950/5">
            <span class="text-xs font-bold text-ink truncate">🍽️ ${window.escHtml(p.restaurantName)}</span>
            <span class="font-mono text-[10px] text-inkMuted">@${window.escHtml(p.restaurantUsername)}</span>
          </div>
        </div>
      </div>
    `).join('');
  }
</script>
@endsection
