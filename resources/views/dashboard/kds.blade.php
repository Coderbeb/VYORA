@extends('layouts.dashboard')

@section('title', 'Kitchen Display System (KDS) - Vyora')
@section('page_title', 'Kitchen KDS Station')

@section('dashboard_content')
<div class="space-y-6">
  <!-- KDS Top Bar -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center font-bold shrink-0">
        <i data-lucide="chef-hat" class="w-5 h-5"></i>
      </div>
      <div>
        <h2 class="font-serif font-bold text-base text-[var(--text-primary)]">Chef Station Tickets</h2>
        <p class="text-xs text-[var(--text-secondary)]">Real-time incoming orders & cooking queue (FIFO).</p>
      </div>
    </div>

    <!-- Filter Tabs & Refresh -->
    <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
      <div class="flex items-center bg-[var(--bg-base)] p-1 rounded-[var(--radius-sm)] border border-[var(--border)] text-xs">
        <button onclick="setKdsFilter('all')" id="kds-filter-all" class="px-2.5 py-1 rounded-[var(--radius-sm)] font-bold bg-[var(--accent)] text-white shadow-xs transition">
          Accepted Queue (<span id="kds-count-all">0</span>)
        </button>
        <button onclick="setKdsFilter('preparing')" id="kds-filter-preparing" class="px-2.5 py-1 rounded-[var(--radius-sm)] font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition">
          Cooking (<span id="kds-count-preparing">0</span>)
        </button>
        <button onclick="setKdsFilter('ready')" id="kds-filter-ready" class="px-2.5 py-1 rounded-[var(--radius-sm)] font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition">
          Pass Ready (<span id="kds-count-ready">0</span>)
        </button>
      </div>

      <select id="kds-station-filter" onchange="loadKDS()" class="px-2.5 py-1.5 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] font-semibold">
        <option value="all">All Stations</option>
        <option value="main_kitchen">Main Kitchen</option>
        <option value="tandoor">Tandoor</option>
        <option value="grill">Grill</option>
        <option value="bar">Bar</option>
        <option value="dessert">Desserts</option>
      </select>
      <button onclick="setKdsFilter('recall')" id="kds-filter-recall" class="px-2.5 py-1.5 rounded-[var(--radius-sm)] border border-[var(--border)] text-xs font-semibold text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] cursor-pointer">
        Recall Done
      </button>
      <button onclick="loadKDS()" class="p-2 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] transition shrink-0" title="Refresh">
        <i data-lucide="refresh-cw" id="kds-refresh-icon" class="w-4 h-4"></i>
      </button>
    </div>
  </div>

  <!-- KDS Ticket Grid -->
  <div id="kds-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 items-start">
    <div class="col-span-full p-12 text-center rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] text-[var(--text-muted)]">
      <i data-lucide="check-circle-2" class="w-10 h-10 text-emerald-500 mx-auto mb-3"></i>
      <h3 class="font-bold text-sm text-[var(--text-primary)] mb-1">Kitchen All Clear!</h3>
      <p class="text-xs">No active cooking tickets in the kitchen right now.</p>
    </div>
  </div>
</div>

<script>
  let kdsOrders = [];
  let kdsActiveFilter = 'all';

  // Filter out non-kitchen items like water bottles, mineral water, and packaged drinks
  function isKitchenDish(item) {
    const name = (item.menuItemName || item.name || '').toLowerCase().trim();
    const nonKitchenKeywords = [
      'water bottle', 'bottle water', 'mineral water', 'packaged water',
      'bisleri', 'aquafina', 'kinley', 'packaged drink', 'packaged beverage'
    ];
    for (const kw of nonKitchenKeywords) {
      if (name.includes(kw)) return false;
    }
    if (name === 'water') return false;
    return true;
  }

  document.addEventListener('DOMContentLoaded', () => {
    loadKDS();
    setInterval(updateAgeTimers, 1000);
    // Auto-poll every 5 seconds for resilience
    setInterval(loadKDS, 5000);

    window.addEventListener('qrestro:order:new', (e) => {
      loadKDS();
    });
    window.addEventListener('qrestro:order:updated', () => {
      loadKDS();
    });
  });

  function setKdsFilter(f) {
    kdsActiveFilter = f;
    ['all', 'preparing', 'ready'].forEach(k => {
      const btn = document.getElementById(`kds-filter-${k}`);
      if (!btn) return;
      if (k === f) {
        btn.className = 'px-2.5 py-1 rounded-[var(--radius-sm)] font-bold bg-[var(--accent)] text-white shadow-xs transition';
      } else {
        btn.className = 'px-2.5 py-1 rounded-[var(--radius-sm)] font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition';
      }
    });
    renderKDS(kdsOrders);
  }

  async function loadKDS() {
    const icon = document.getElementById('kds-refresh-icon');
    if (icon) icon.classList.add('animate-spin');

    try {
      const station = document.getElementById('kds-station-filter')?.value || 'all';
      const qs = station && station !== 'all' ? `&station=${encodeURIComponent(station)}` : '';
      const res = await fetch('/api/orders?limit=100' + qs, { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && Array.isArray(data.data)) {
        // KDS shows preparing, ready, paid takeaway tickets, or recalled completed tickets
        const acceptedOrders = kdsActiveFilter === 'recall'
          ? data.data.filter(o => o.status === 'completed' || o.status === 'delivered').slice(0, 20)
          : data.data.filter(o => o.status === 'preparing' || o.status === 'ready' || (o.status === 'pending' && o.orderType === 'takeaway'));

        // As requested: exclude water bottles / non-kitchen items. If an order ONLY has water bottles, hide ticket entirely from chef.
        const kitchenTickets = acceptedOrders.filter(o => {
          const kitchenItems = (o.items || []).filter(isKitchenDish);
          return kitchenItems.length > 0;
        });

        // FIFO queue: oldest tickets first
        kdsOrders = kitchenTickets.sort((a, b) => new Date(a.createdAt).getTime() - new Date(b.createdAt).getTime());
        renderKDS(kdsOrders);
      }
    } catch (e) {
      console.error('Error in loadKDS:', e);
    } finally {
      if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 400);
    }
  }

  function renderKDS(orders) {
    const grid = document.getElementById('kds-grid');
    const prepCount = orders.filter(o => o.status === 'preparing').length;
    const readyCount = orders.filter(o => o.status === 'ready').length;

    const cntAll = document.getElementById('kds-count-all');
    const cntPrep = document.getElementById('kds-count-preparing');
    const cntReady = document.getElementById('kds-count-ready');
    if (cntAll) cntAll.textContent = orders.length;
    if (cntPrep) cntPrep.textContent = prepCount;
    if (cntReady) cntReady.textContent = readyCount;

    let filtered = orders;
    if (kdsActiveFilter === 'preparing') filtered = orders.filter(o => o.status === 'preparing');
    else if (kdsActiveFilter === 'ready') filtered = orders.filter(o => o.status === 'ready');

    if (filtered.length === 0) {
      grid.innerHTML = `
        <div class="col-span-full p-12 text-center rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] text-[var(--text-muted)] animate-in fade-in">
          <i data-lucide="check-circle-2" class="w-10 h-10 text-emerald-500 mx-auto mb-3"></i>
          <h3 class="font-bold text-sm text-[var(--text-primary)] mb-1">Kitchen All Clear!</h3>
          <p class="text-xs">No active cooking tickets in the queue right now.</p>
        </div>
      `;
      if (window.lucide) lucide.createIcons();
      return;
    }

    grid.innerHTML = '';
    filtered.forEach((order, idx) => {
      const card = document.createElement('div');
      const isReady = order.status === 'ready';
      const borderClass = isReady ? 'border-emerald-500/40 bg-emerald-50/[0.03]' : 'border-amber-500/40 bg-[var(--bg-surface)]';
      card.className = `p-5 rounded-[var(--radius-xl)] ${borderClass} border-2 shadow-md space-y-4 flex flex-col justify-between transition hover:border-[var(--accent)] animate-in fade-in duration-200`;

      // Filter out water bottles from ticket line items
      const esc = window.escapeHtml;
      const kitchenItems = (order.items || []).filter(isKitchenDish);
      const itemsList = kitchenItems.map(i => {
        const variantTag = i.selectedVariant ? `<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200 ml-1.5">${esc(i.selectedVariant)}</span>` : '';
        const addonsTags = (i.selectedAddons && i.selectedAddons.length > 0)
          ? i.selectedAddons.map(a => `<span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 text-[9px] font-bold border border-brand-200 mr-1">+ ${esc(a.name || a)}</span>`).join('')
          : '';
        const notesTag = i.notes ? `<div class="text-[10px] text-amber-800 font-semibold italic mt-0.5 flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span> ${esc(i.notes)}</div>` : '';

        return `
          <li class="flex flex-col py-1.5 border-b border-[var(--border)] last:border-0">
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold text-[var(--text-primary)] text-sm">
                <strong class="text-amber-600 font-extrabold mr-1.5">${Number(i.quantity)}x</strong> ${esc(i.menuItemName)}
                ${variantTag}
              </span>
            </div>
            ${addonsTags ? `<div class="mt-1 flex flex-wrap gap-1">${addonsTags}</div>` : ''}
            ${notesTag}
          </li>
        `;
      }).join('');

      const notes = order.notes ? `
        <div class="p-2.5 rounded-[var(--radius-sm)] bg-amber-500/10 border border-amber-500/20 text-xs text-amber-900 font-semibold">
          <strong>Special Request:</strong> ${esc(order.notes)}
        </div>
      ` : '';

      let locBadge = '';
      if (order.orderType === 'takeaway') {
        locBadge = `
          <div class="flex flex-col">
            <span class="px-2.5 py-1 rounded-[var(--radius-sm)] bg-purple-700 text-white font-black text-xs flex items-center gap-1.5 font-mono shadow-xs">
              <i data-lucide="shopping-bag" class="w-3.5 h-3.5 shrink-0"></i>
              <span>TAKEAWAY ${esc(order.pickupToken || '')}</span>
            </span>
            <span class="text-[10px] font-bold text-[var(--text-secondary)] mt-0.5 truncate">
              ${esc(order.customerName || 'Customer')} • ${esc(order.customerPhone || '')}
            </span>
            <span class="text-[9px] font-bold ${order.paymentStatus === 'paid' ? 'text-emerald-600' : 'text-emerald-700'} flex items-center gap-1 mt-0.5">
              <i data-lucide="${order.paymentStatus === 'paid' ? 'shield-check' : 'smartphone'}" class="w-3 h-3 shrink-0"></i>
              <span>${order.paymentStatus === 'paid' ? 'PAID ONLINE' : 'UPI AT PICKUP'}</span>
            </span>
          </div>`;
      } else if (order.orderType === 'room_service') {
        locBadge = `
          <span class="px-2.5 py-1 rounded-[var(--radius-sm)] bg-purple-600 text-white font-bold text-xs flex items-center gap-1 font-sans">
            <i data-lucide="hotel" class="w-3.5 h-3.5 shrink-0"></i>
            <span>${esc(order.hotelName || 'Partner Hotel')} • Room #${esc(order.roomNumber)}</span>
          </span>`;
      } else {
        const payTag = order.paymentMethod === 'razorpay'
          ? `<span class="text-[9px] font-bold text-emerald-600 flex items-center gap-1 mt-0.5"><i data-lucide="credit-card" class="w-3 h-3"></i> PAID ONLINE</span>`
          : `<span class="text-[9px] font-bold text-amber-600 flex items-center gap-1 mt-0.5"><i data-lucide="banknote" class="w-3 h-3"></i> CASH AT TABLE</span>`;
        locBadge = `
          <div>
            <span class="font-serif font-bold text-base text-[var(--text-primary)]">Table #${Number(order.tableNumber)}</span>
            ${payTag}
          </div>`;
      }

      const isReadyState = order.status === 'ready';
      const isPendingState = order.status === 'pending';

      const statusBadge = isReadyState
        ? `<span class="px-2.5 py-1 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-800 font-black text-[11px] uppercase tracking-wider flex items-center gap-1">
             <i data-lucide="check-check" class="w-3.5 h-3.5 text-emerald-700"></i> Pass Ready
           </span>`
        : (isPendingState
          ? `<span class="px-2.5 py-1 rounded-full bg-blue-100 border border-blue-300 text-blue-900 font-black text-[11px] uppercase tracking-wider flex items-center gap-1">
               <i data-lucide="clock" class="w-3.5 h-3.5 text-blue-700"></i> New Ticket
             </span>`
          : `<span class="px-2.5 py-1 rounded-full bg-amber-100 border border-amber-300 text-amber-900 font-black text-[11px] uppercase tracking-wider flex items-center gap-1">
               <i data-lucide="flame" class="w-3.5 h-3.5 text-amber-700"></i> Cooking
             </span>`);

      let actionBtn = '';
      if (isReadyState) {
        const readyText = order.orderType === 'takeaway' ? 'Handed to Customer' : 'Served to Guest';
        actionBtn = `
          <button onclick="updateKdsStatus('${order.id}', 'completed')" class="w-full py-3 rounded-[var(--radius-md)] bg-[var(--accent)] hover:bg-[#023d2b] text-white font-bold text-xs shadow-sm transition active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
            <i data-lucide="check-check" class="w-4 h-4"></i>
            <span>${readyText}</span>
          </button>`;
      } else if (isPendingState) {
        actionBtn = `
          <button onclick="updateKdsStatus('${order.id}', 'preparing')" class="w-full py-3 rounded-[var(--radius-md)] bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-sm transition active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
            <i data-lucide="flame" class="w-4 h-4"></i>
            <span>Start Preparing Food</span>
          </button>`;
      } else {
        const markReadyText = order.orderType === 'takeaway' ? 'Ready for Pickup / Call #' + (order.pickupToken || '') : 'Order Ready / Plate Up';
        actionBtn = `
          <button onclick="updateKdsStatus('${order.id}', 'ready')" class="w-full py-3 rounded-[var(--radius-md)] bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
            <i data-lucide="check" class="w-4 h-4 stroke-[3]"></i>
            <span>${markReadyText}</span>
          </button>`;
      }

      card.innerHTML = `
        <div>
          <div class="flex items-center justify-between pb-3 border-b border-[var(--border)]">
            <div class="flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-[var(--accent)] text-white font-bold text-xs flex items-center justify-center font-mono">#${idx + 1}</span>
              ${locBadge}
            </div>
            <div class="flex items-center gap-2">
              ${statusBadge}
              <div class="flex items-center gap-1 font-mono text-xs font-bold text-amber-600 bg-amber-500/10 px-2.5 py-1 rounded-full kds-timer" data-created="${order.createdAt}">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                <span class="timer-text">0m 00s</span>
              </div>
            </div>
          </div>
          <ul class="space-y-1 my-3">
            ${itemsList}
          </ul>
          ${notes}
        </div>
        <div class="flex gap-2">
          <div class="flex-1">${actionBtn}</div>
          <button onclick="printKot('${order.id}')" class="px-3 py-3 rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-bold cursor-pointer" title="Print Thermal KOT">
            <i data-lucide="printer" class="w-4 h-4"></i>
          </button>
        </div>
      `;
      grid.appendChild(card);
    });

    if (window.lucide) lucide.createIcons();
    updateAgeTimers();
  }

  function updateAgeTimers() {
    const timers = document.querySelectorAll('.kds-timer');
    timers.forEach(t => {
      const created = new Date(t.getAttribute('data-created')).getTime();
      const elapsedSec = Math.floor((Date.now() - created) / 1000);
      const mins = Math.floor(elapsedSec / 60);
      const secs = elapsedSec % 60;
      const text = `${mins}m ${secs < 10 ? '0' : ''}${secs}s`;
      const span = t.querySelector('.timer-text');
      if (span) span.textContent = text;

      // Color coding based on ticket wait time
      if (mins >= 15) {
        t.className = 'flex items-center gap-1 font-mono text-xs font-bold text-red-600 bg-red-500/10 px-2.5 py-1 rounded-full kds-timer animate-pulse';
      } else if (mins >= 10) {
        t.className = 'flex items-center gap-1 font-mono text-xs font-bold text-amber-600 bg-amber-500/10 px-2.5 py-1 rounded-full kds-timer';
      }
    });
  }

  function printKot(orderId) {
    const order = kdsOrders.find(o => o.id === orderId);
    if (!order) return;
    const itemsHtml = (order.items || []).filter(isKitchenDish).map(i => `<div style="display:flex;justify-content:space-between;margin:4px 0;"><strong>${i.quantity}x ${window.escapeHtml ? window.escapeHtml(i.menuItemName) : i.menuItemName}</strong><span>${i.selectedVariant || ''}</span></div>${i.notes ? `<div style="font-size:11px;font-style:italic;">Note: ${i.notes}</div>` : ''}`).join('');
    const loc = order.orderType === 'room_service' ? `Room #${order.roomNumber}` : (order.orderType === 'takeaway' ? `Takeaway ${order.pickupToken || ''}` : `Table #${order.tableNumber}`);
    const win = window.open('', '_blank', 'width=320,height=500');
    if (!win) return;
    win.document.write(`<html><head><title>KOT ${loc}</title><style>body{font-family:monospace;padding:12px;width:72mm;}h2{margin:0 0 6px;font-size:16px;}hr{border:none;border-top:1px dashed #000;margin:8px 0;}</style></head><body><h2>KOT — ${loc}</h2><div>${new Date(order.createdAt).toLocaleString()}</div><hr/>${itemsHtml}${order.notes ? `<hr/><div><strong>ORDER NOTE:</strong> ${order.notes}</div>` : ''}<hr/><script>window.print();setTimeout(()=>window.close(),300);<\/script></body></html>`);
    win.document.close();
  }

  async function updateKdsStatus(orderId, nextStatus) {
    try {
      const res = await fetch(`/api/orders/${orderId}`, {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ status: nextStatus }),
      });
      const data = await res.json();
      if (data.success) {
        const msg = nextStatus === 'preparing' ? 'Ticket moved to Cooking queue' : 'Ticket marked Ready for serving!';
        window.showToast(msg, nextStatus === 'preparing' ? 'order' : 'success');
        loadKDS();
        window.syncSidebarDots?.();
      }
    } catch(e) {
      console.error('Error updating order:', e);
    }
  }
</script>
@endsection
