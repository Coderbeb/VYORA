@extends('layouts.dashboard')

@section('title', 'Table Billing & Receipts - Vyora')
@section('page_title', 'Table Billing & Settlement')

@section('dashboard_content')
<div class="space-y-6">
  <!-- Top Filter & Search Bar -->
  <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div class="flex flex-wrap items-center gap-2">
      <button onclick="setFilter('active')" id="filter-btn-active" class="px-3 py-1.5 rounded-[var(--radius-sm)] text-xs font-bold transition bg-[var(--accent)] text-white shadow-sm">
        Active (<span id="count-active">0</span>)
      </button>
      <button onclick="setFilter('unpaid')" id="filter-btn-unpaid" class="px-3 py-1.5 rounded-[var(--radius-sm)] text-xs font-semibold transition border border-[var(--border)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]">
        Unpaid (<span id="count-unpaid">0</span>)
      </button>
      <button onclick="setFilter('idle')" id="filter-btn-idle" class="px-3 py-1.5 rounded-[var(--radius-sm)] text-xs font-semibold transition border border-[var(--border)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]">
        Idle (<span id="count-idle">0</span>)
      </button>
      <button onclick="setFilter('all')" id="filter-btn-all" class="px-3 py-1.5 rounded-[var(--radius-sm)] text-xs font-semibold transition border border-[var(--border)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]">
        All (<span id="count-all">0</span>)
      </button>
    </div>

    <div class="flex items-center gap-3 w-full sm:w-auto">
      <div class="relative flex-1 sm:w-48">
        <input type="text" id="billing-search" oninput="applySearch()" placeholder="Search table #..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]">
        <i data-lucide="search" class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2"></i>
      </div>
      <button onclick="loadBillingData()" class="p-2 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] transition" title="Refresh">
        <i data-lucide="refresh-cw" id="billing-refresh-icon" class="w-4 h-4"></i>
      </button>
    </div>
  </div>

  <!-- Tables Billing Grid (Minimum 2 per row) -->
  <div id="billing-grid" class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
    <div class="col-span-full p-8 text-center text-[var(--text-muted)]">Loading table billing statuses...</div>
  </div>
</div>

<!-- Receipt & Settlement Modal -->
<div id="receipt-modal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden backdrop-blur-sm">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-[var(--shadow-lg)] w-full max-w-md p-6 relative max-h-[90vh] flex flex-col justify-between">
    <div class="overflow-y-auto pr-1">
      <!-- Modal Brand Header -->
      <div class="flex items-start justify-between gap-3 pb-3 border-b border-[var(--border)] mb-4">
        <div class="flex items-center gap-3 min-w-0">
          <div id="receipt-venue-logo-wrap" class="hidden w-11 h-11 rounded-xl border border-[var(--border)] overflow-hidden shrink-0 bg-white">
            <img id="receipt-venue-logo" src="" alt="Logo" class="w-full h-full object-contain">
          </div>
          <div class="min-w-0">
            <h3 id="receipt-modal-venue" class="font-serif font-bold text-base text-[var(--text-primary)] truncate">Table # Session Bill</h3>
            <p id="receipt-modal-title" class="text-xs font-semibold text-[var(--accent)]">Table # Session Bill</p>
            <p id="receipt-modal-time" class="text-[11px] text-[var(--text-muted)]">Session details</p>
          </div>
        </div>
        <button onclick="closeReceiptModal()" class="p-1 rounded-md text-[var(--text-muted)] hover:text-[var(--text-primary)] shrink-0">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Itemized Table List -->
      <div class="space-y-2.5 mb-5">
        <div id="receipt-items-list" class="divide-y divide-[var(--border)] text-xs">
          <!-- Populated by JS -->
        </div>

        <div id="receipt-subtotal-row" class="pt-2.5 border-t border-[var(--border)] flex justify-between items-center text-xs text-[var(--text-secondary)]">
          <span>Subtotal</span>
          <span id="receipt-subtotal-total" class="font-mono font-semibold text-[var(--text-primary)]">₹0.00</span>
        </div>

        <div id="receipt-tax-rows" class="hidden space-y-1 text-xs text-[var(--text-secondary)]">
          <div class="flex justify-between items-center">
            <span id="receipt-cgst-label">CGST (2.5%)</span>
            <span id="receipt-cgst-val" class="font-mono">₹0.00</span>
          </div>
          <div class="flex justify-between items-center">
            <span id="receipt-sgst-label">SGST (2.5%)</span>
            <span id="receipt-sgst-val" class="font-mono">₹0.00</span>
          </div>
        </div>

        <div id="receipt-paid-online-row" class="hidden pt-1 flex justify-between items-center text-xs font-bold text-emerald-700">
          <span>Already Paid Online (Razorpay)</span>
          <span id="receipt-paid-online-total" class="font-mono">-₹0.00</span>
        </div>

        <div class="pt-2.5 border-t-2 border-[var(--border)] flex justify-between items-center text-sm font-bold text-[var(--text-primary)]">
          <span id="receipt-balance-label">Balance Due</span>
          <span id="receipt-grand-total" class="font-mono text-base text-[var(--accent)]">₹0.00</span>
        </div>
      </div>
    </div>

    <!-- Optional Cashier Adjustments & Cash Change Calculator -->
    <details class="mt-3 rounded-[var(--radius-md)] border border-[var(--border)] bg-[var(--bg-base)] p-3 text-xs">
      <summary class="cursor-pointer font-bold text-[var(--text-secondary)]">Discount, Coupon, Tip &amp; Cash Calculator (optional)</summary>
      <div class="grid grid-cols-2 gap-2 mt-3">
        <select id="settle-disc-type" oninput="updateCashChange()" class="px-2 py-1.5 rounded border border-[var(--border)] bg-[var(--bg-surface)]">
          <option value="">No Discount</option>
          <option value="percent">Discount %</option>
          <option value="flat">Discount ₹</option>
        </select>
        <input type="number" step="0.01" min="0" id="settle-disc-val" oninput="updateCashChange()" placeholder="Value" class="px-2 py-1.5 rounded border border-[var(--border)] bg-[var(--bg-surface)]">
        <input type="text" id="settle-disc-reason" placeholder="Discount reason" class="col-span-2 px-2 py-1.5 rounded border border-[var(--border)] bg-[var(--bg-surface)]">
        <input type="text" id="settle-coupon" placeholder="Coupon code" class="px-2 py-1.5 uppercase rounded border border-[var(--border)] bg-[var(--bg-surface)]">
        <input type="number" step="0.01" min="0" id="settle-tip" oninput="updateCashChange()" placeholder="Tip (₹)" class="px-2 py-1.5 rounded border border-[var(--border)] bg-[var(--bg-surface)]">
        <select id="settle-method" class="px-2 py-1.5 rounded border border-[var(--border)] bg-[var(--bg-surface)]">
          <option value="cash">Cash</option>
          <option value="upi">UPI</option>
          <option value="card">Card</option>
          <option value="razorpay">Razorpay</option>
        </select>
        <input type="number" step="0.01" min="0" id="settle-received" oninput="updateCashChange()" placeholder="Cash Received (₹)" class="px-2 py-1.5 rounded border border-[var(--border)] bg-[var(--bg-surface)]">
      </div>
      <div id="settle-change-preview" class="hidden mt-2 text-[11px] font-bold text-emerald-700"></div>
    </details>

    <!-- Settlement Actions -->
    <div class="pt-4 border-t border-[var(--border)] space-y-2">
      <div class="flex items-center gap-2">
        <button onclick="printReceipt()" class="flex-1 py-2.5 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-bold text-[var(--text-primary)] transition flex items-center justify-center gap-1.5">
          <i data-lucide="printer" class="w-4 h-4"></i>
          <span>Print Receipt</span>
        </button>
        <button onclick="settleTableBill()" id="settle-btn" class="flex-1 py-2.5 rounded-[var(--radius-sm)] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-1.5">
          <i data-lucide="check-circle" class="w-4 h-4"></i>
          <span>Settle & Reset</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  let tablesData = [];
  let venueInfo = {
    name: 'Restaurant',
    logoUrl: '',
    address: '',
    phone: '',
    email: '',
    upiId: '',
    gstin: '',
    fssaiNumber: '',
    taxRate: 0,
    currencySymbol: '₹',
    currencyCode: 'INR',
  };
  let currentFilter = 'active';
  let activeSelectedTable = null;

  document.addEventListener('DOMContentLoaded', () => {
    loadBillingData();

    const refreshOnDineInEvent = (ev) => {
      const ot = ev?.detail?.orderType;
      if (ot && ot !== 'dine_in') return;
      loadBillingData();
    };
    window.addEventListener('qrestro:order:new', refreshOnDineInEvent);
    window.addEventListener('qrestro:order:updated', refreshOnDineInEvent);
    window.addEventListener('qrestro:table:reset', () => loadBillingData());
  });

  async function loadBillingData() {
    const icon = document.getElementById('billing-refresh-icon');
    if (icon) icon.classList.add('animate-spin');

    try {
      const res = await fetch('/api/billing', { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && data.data) {
        tablesData = data.data;
        if (data.venue) {
          venueInfo = { ...venueInfo, ...data.venue };
        }
        updateCounts();
        renderBillingGrid();
      }
    } catch(e) {
      console.error(e);
    } finally {
      if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 400);
    }
  }

  function updateCounts() {
    const active = tablesData.filter(t => t.status !== 'idle').length;
    const unpaid = tablesData.filter(t => t.status === 'completed_unpaid').length;
    const idle = tablesData.filter(t => t.status === 'idle').length;
    const all = tablesData.length;

    document.getElementById('count-active').textContent = active;
    document.getElementById('count-unpaid').textContent = unpaid;
    document.getElementById('count-idle').textContent = idle;
    document.getElementById('count-all').textContent = all;
  }

  function setFilter(f) {
    currentFilter = f;
    ['active', 'unpaid', 'idle', 'all'].forEach(k => {
      const btn = document.getElementById(`filter-btn-${k}`);
      if (k === f) {
        btn.className = 'px-3 py-1.5 rounded-[var(--radius-sm)] text-xs font-bold transition bg-[var(--accent)] text-white shadow-sm';
      } else {
        btn.className = 'px-3 py-1.5 rounded-[var(--radius-sm)] text-xs font-semibold transition border border-[var(--border)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]';
      }
    });
    renderBillingGrid();
  }

  function applySearch() {
    renderBillingGrid();
  }

  function renderBillingGrid() {
    const grid = document.getElementById('billing-grid');
    const q = document.getElementById('billing-search').value.toLowerCase().trim();

    let filtered = tablesData;
    if (currentFilter === 'active') filtered = filtered.filter(t => t.status !== 'idle');
    else if (currentFilter === 'unpaid') filtered = filtered.filter(t => t.status === 'completed_unpaid');
    else if (currentFilter === 'idle') filtered = filtered.filter(t => t.status === 'idle');

    if (q) {
      filtered = filtered.filter(t => String(t.tableNumber).includes(q));
    }

    if (filtered.length === 0) {
      grid.innerHTML = '<div class="col-span-full p-8 text-center text-xs text-[var(--text-muted)]">No tables found matching criteria.</div>';
      return;
    }

    grid.innerHTML = '';
    filtered.forEach(table => {
      const card = document.createElement('div');
      card.className = 'p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm flex flex-col justify-between space-y-4 transition hover:shadow-md';

      let statusBadge = '';
      let btnAction = '';

      if (table.status === 'idle') {
        statusBadge = '<span class="px-2.5 py-0.5 rounded-full bg-slate-500/10 text-slate-600 font-bold text-[11px]">Idle</span>';
        btnAction = `<button disabled class="w-full py-2 rounded-[var(--radius-sm)] bg-[var(--bg-base)] text-[var(--text-muted)] text-xs font-medium cursor-not-allowed">No Active Bill</button>`;
      } else if (table.status === 'active') {
        const isKitchenOnly = table.session && table.session.servedOrdersCount === 0;
        statusBadge = isKitchenOnly
          ? '<span class="px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-600 font-bold text-[11px] animate-pulse">Kitchen Cooking</span>'
          : '<span class="px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-600 font-bold text-[11px] animate-pulse">Dining / Active</span>';
        btnAction = `<button onclick="openReceiptModal(${Number(table.tableNumber)})" class="w-full py-2 rounded-[var(--radius-sm)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white text-xs font-bold shadow-sm transition">${isKitchenOnly ? 'View Running Order' : 'View Bill'} (₹${parseFloat(table.session.totalAmount).toFixed(2)})</button>`;
      } else {
        statusBadge = '<span class="px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 font-bold text-[11px]">Served / Ready to Pay</span>';
        btnAction = `<button onclick="openReceiptModal(${Number(table.tableNumber)})" class="w-full py-2 rounded-[var(--radius-sm)] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">Settle Bill (₹${parseFloat(table.session.totalAmount).toFixed(2)})</button>`;
      }

      const itemCount = table.session ? table.session.items.reduce((sum, i) => sum + i.quantity, 0) : 0;
      const orderCount = table.session ? table.session.orders.length : 0;

      card.innerHTML = `
        <div>
          <div class="flex items-center justify-between pb-3 border-b border-[var(--border)]">
            <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Table #${table.tableNumber}</h3>
            ${statusBadge}
          </div>
          <div class="py-3 space-y-1.5 text-xs text-[var(--text-secondary)]">
            <div class="flex justify-between">
              <span>Orders Placed:</span>
              <span class="font-semibold text-[var(--text-primary)]">${orderCount} ticket(s)</span>
            </div>
            <div class="flex justify-between">
              <span>Items Ordered:</span>
              <span class="font-semibold text-[var(--text-primary)]">${itemCount} dish(es)</span>
            </div>
            ${(table.session && parseFloat(table.session.paidOnlineAmount || 0) > 0) ? `
              <div class="flex justify-between text-emerald-700 font-semibold">
                <span>Paid Online (Razorpay):</span>
                <span class="font-mono">₹${parseFloat(table.session.paidOnlineAmount).toFixed(2)}</span>
              </div>
            ` : ''}
            <div class="flex justify-between font-bold text-[var(--text-primary)] pt-1 border-t border-[var(--border)]">
              <span>Balance Due:</span>
              <span class="font-mono text-sm text-[var(--accent)]">₹${table.session ? parseFloat(table.session.totalAmount).toFixed(2) : '0.00'}</span>
            </div>
          </div>
        </div>
        <div>
          ${btnAction}
        </div>
      `;

      grid.appendChild(card);
    });

    lucide.createIcons();
  }

  function getCurrencySymbol() {
    return venueInfo.currencySymbol || '₹';
  }

  function formatMoney(amount) {
    return `${getCurrencySymbol()}${Number(amount || 0).toFixed(2)}`;
  }

  function amountToWords(num, currencyCode = 'INR') {
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
      'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    function twoDigits(n) {
      if (n < 20) return ones[n];
      return tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
    }

    function threeDigits(n) {
      const h = Math.floor(n / 100);
      const rem = n % 100;
      return (h ? ones[h] + ' Hundred' + (rem ? ' ' : '') : '') + (rem ? twoDigits(rem) : '');
    }

    function convertInt(n) {
      if (n === 0) return 'Zero';
      if (currencyCode === 'INR') {
        let out = '';
        const crore = Math.floor(n / 10000000); n %= 10000000;
        const lakh = Math.floor(n / 100000); n %= 100000;
        const thousand = Math.floor(n / 1000); n %= 1000;
        if (crore) out += convertInt(crore) + ' Crore ';
        if (lakh) out += twoDigits(lakh) + ' Lakh ';
        if (thousand) out += twoDigits(thousand) + ' Thousand ';
        if (n) out += threeDigits(n);
        return out.trim();
      }
      let out = '';
      const billion = Math.floor(n / 1000000000); n %= 1000000000;
      const million = Math.floor(n / 1000000); n %= 1000000;
      const thousand = Math.floor(n / 1000); n %= 1000;
      if (billion) out += threeDigits(billion) + ' Billion ';
      if (million) out += threeDigits(million) + ' Million ';
      if (thousand) out += threeDigits(thousand) + ' Thousand ';
      if (n) out += threeDigits(n);
      return out.trim();
    }

    const abs = Math.max(0, Number(num) || 0);
    const whole = Math.floor(abs);
    const frac = Math.round((abs - whole) * 100);
    const major = currencyCode === 'INR' ? 'Rupees' : (currencyCode === 'USD' ? 'Dollars' : (currencyCode === 'EUR' ? 'Euros' : currencyCode));
    const minor = currencyCode === 'INR' ? 'Paise' : 'Cents';
    let words = `${major} ${convertInt(whole)}`;
    if (frac > 0) words += ` and ${twoDigits(frac)} ${minor}`;
    return words + ' Only';
  }

  function computeBillBreakdown(session) {
    const subtotal = (session.items || []).reduce((sum, i) => sum + (Number(i.price) * Number(i.quantity)), 0);
    const taxRate = Number(venueInfo.taxRate || 0);
    const taxAmount = taxRate > 0 ? Math.round((subtotal * taxRate) / 100 * 100) / 100 : 0;
    const cgst = taxRate > 0 ? Math.round((taxAmount / 2) * 100) / 100 : 0;
    const sgst = taxRate > 0 ? Math.round((taxAmount - cgst) * 100) / 100 : 0;
    const rawGross = subtotal + taxAmount;
    const grandTotal = taxRate > 0 ? Math.round(rawGross) : Math.round(rawGross * 100) / 100;
    const roundOff = Math.round((grandTotal - rawGross) * 100) / 100;
    const paidOnline = Number(session.paidOnlineAmount || 0);
    const balanceDue = Math.max(0, Math.round((grandTotal - paidOnline) * 100) / 100);
    return {
      subtotal: Math.round(subtotal * 100) / 100,
      taxRate,
      cgst,
      sgst,
      taxAmount,
      roundOff,
      grandTotal,
      paidOnline,
      balanceDue,
    };
  }

  function buildThermalBillNumber(table) {
    const now = new Date();
    const fyStart = now.getMonth() >= 3 ? now.getFullYear() : now.getFullYear() - 1;
    const fy = `${String(fyStart).slice(-2)}-${String(fyStart + 1).slice(-2)}`;
    const firstOrderId = table.session?.orders?.[0]?.id || '';
    const suffix = firstOrderId ? String(firstOrderId).replace(/-/g, '').slice(-4).toUpperCase() : String(Date.now()).slice(-4);
    return `BILL/${fy}/T${String(table.tableNumber).padStart(2, '0')}-${suffix}`;
  }

  function openReceiptModal(tableNumber) {
    const table = tablesData.find(t => t.tableNumber === tableNumber);
    if (!table || !table.session) return;
    activeSelectedTable = table;

    const venueNameEl = document.getElementById('receipt-modal-venue');
    const logoWrap = document.getElementById('receipt-venue-logo-wrap');
    const logoImg = document.getElementById('receipt-venue-logo');
    if (venueNameEl) venueNameEl.textContent = venueInfo.name || 'Restaurant';
    if (logoWrap && logoImg) {
      if (venueInfo.logoUrl) {
        logoImg.src = venueInfo.logoUrl;
        logoImg.onerror = () => logoWrap.classList.add('hidden');
        logoWrap.classList.remove('hidden');
      } else {
        logoWrap.classList.add('hidden');
      }
    }

    document.getElementById('receipt-modal-title').textContent = `Table #${table.tableNumber} Session Bill`;
    const started = new Date(table.session.createdAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    document.getElementById('receipt-modal-time').textContent = `Session started at ${started} • ${buildThermalBillNumber(table)}`;

    const itemsContainer = document.getElementById('receipt-items-list');
    itemsContainer.innerHTML = '';

    if (table.session.items.length === 0) {
      itemsContainer.innerHTML = `
        <div class="p-4 text-center text-xs font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg">
          No items served yet. Items are only added to billing once served at the table.
        </div>
      `;
    } else {
      table.session.items.forEach(item => {
        const row = document.createElement('div');
        row.className = 'flex justify-between items-start py-2';
        const esc = window.escapeHtml;
        const variantText = item.selectedVariant ? `<span class="px-1.5 py-0.5 rounded bg-tray text-[10px] font-bold text-inkSecondary mr-1">${esc(item.selectedVariant)}</span>` : '';
        const addonsText = (item.selectedAddons && item.selectedAddons.length > 0)
          ? item.selectedAddons.map(a => `<span class="px-1.5 py-0.5 rounded bg-brand-50 border border-brand-200/70 text-brand-700 text-[9px] font-bold mr-1">+ ${esc(a.name || a)}</span>`).join('')
          : '';
        const notesText = item.notes ? `<div class="text-[10px] text-amber-700 font-semibold italic mt-0.5">Note: ${esc(item.notes)}</div>` : '';

        row.innerHTML = `
          <div>
            <p class="font-bold text-[var(--text-primary)]">
              <span class="text-[var(--accent)] font-extrabold mr-1">${Number(item.quantity)}x</span> ${esc(item.menuItemName)}
              ${variantText}
            </p>
            ${addonsText ? `<div class="mt-0.5 flex flex-wrap gap-1">${addonsText}</div>` : ''}
            ${notesText}
            <p class="text-[10px] text-[var(--text-muted)] mt-0.5">${formatMoney(item.price)} each • <span class="text-emerald-700 font-bold">Served</span></p>
          </div>
          <span class="font-mono font-bold text-[var(--text-primary)] shrink-0 pt-0.5">${formatMoney(item.price * item.quantity)}</span>
        `;
        itemsContainer.appendChild(row);
      });
    }

    // Display unserved notice if items are still in kitchen
    if (table.session.unservedOrdersCount > 0) {
      const notice = document.createElement('div');
      notice.className = 'mt-3 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium flex items-center gap-2';
      notice.innerHTML = `
        <i data-lucide="clock" class="w-4 h-4 text-amber-600 shrink-0"></i>
        <span><strong>${table.session.unservedOrdersCount} active ticket(s)</strong> still cooking in kitchen. Only served dishes are billed.</span>
      `;
      itemsContainer.appendChild(notice);
    }

    const totals = computeBillBreakdown(table.session);
    const subtotalEl = document.getElementById('receipt-subtotal-total');
    if (subtotalEl) subtotalEl.textContent = formatMoney(totals.subtotal);

    const taxRows = document.getElementById('receipt-tax-rows');
    if (taxRows) {
      if (totals.taxRate > 0) {
        const half = (totals.taxRate / 2).toFixed(totals.taxRate % 2 === 0 ? 1 : 2);
        document.getElementById('receipt-cgst-label').textContent = `CGST @ ${half}%`;
        document.getElementById('receipt-cgst-val').textContent = formatMoney(totals.cgst);
        document.getElementById('receipt-sgst-label').textContent = `SGST @ ${half}%`;
        document.getElementById('receipt-sgst-val').textContent = formatMoney(totals.sgst);
        taxRows.classList.remove('hidden');
      } else {
        taxRows.classList.add('hidden');
      }
    }

    const paidOnlineRow = document.getElementById('receipt-paid-online-row');
    const paidOnlineEl = document.getElementById('receipt-paid-online-total');
    if (paidOnlineRow && paidOnlineEl) {
      if (totals.paidOnline > 0) {
        paidOnlineEl.textContent = `-${formatMoney(totals.paidOnline)}`;
        paidOnlineRow.classList.remove('hidden');
      } else {
        paidOnlineRow.classList.add('hidden');
      }
    }

    const balLabel = document.getElementById('receipt-balance-label');
    if (balLabel) {
      balLabel.textContent = totals.paidOnline > 0 ? 'Balance Due (Cash/UPI)' : (totals.taxRate > 0 ? 'Grand Total (Incl. GST)' : 'Total Amount Due');
    }
    document.getElementById('receipt-grand-total').textContent = formatMoney(totals.balanceDue);
    document.getElementById('receipt-modal').classList.remove('hidden');
    lucide.createIcons();
  }

  function closeReceiptModal() {
    activeSelectedTable = null;
    document.getElementById('receipt-modal').classList.add('hidden');
  }

  function updateCashChange() {
    if (!activeSelectedTable || !activeSelectedTable.session) return;
    const base = computeBillBreakdown(activeSelectedTable.session).balanceDue;
    const discType = document.getElementById('settle-disc-type')?.value || '';
    const discVal = parseFloat(document.getElementById('settle-disc-val')?.value || '0') || 0;
    const tip = parseFloat(document.getElementById('settle-tip')?.value || '0') || 0;
    const received = parseFloat(document.getElementById('settle-received')?.value || '0') || 0;
    const discAmt = discType === 'percent' ? base * Math.min(100, discVal) / 100 : (discType === 'flat' ? Math.min(base, discVal) : 0);
    const estDue = Math.max(0, base - discAmt + tip);
    const preview = document.getElementById('settle-change-preview');
    if (preview) {
      if (received > 0) {
        preview.textContent = `Est. Due: ₹${estDue.toFixed(2)} • Change to Return: ₹${Math.max(0, received - estDue).toFixed(2)}`;
        preview.classList.remove('hidden');
      } else if (discAmt > 0 || tip > 0) {
        preview.textContent = `Est. Payable (incl. adjustment/tip): ₹${estDue.toFixed(2)}`;
        preview.classList.remove('hidden');
      } else {
        preview.classList.add('hidden');
      }
    }
  }

  async function settleTableBill() {
    if (!activeSelectedTable) return;
    const btn = document.getElementById('settle-btn');
    btn.disabled = true;
    btn.textContent = 'Settling...';

    const payload = {
      tableNumber: activeSelectedTable.tableNumber,
      discountType: document.getElementById('settle-disc-type')?.value || undefined,
      discountValue: parseFloat(document.getElementById('settle-disc-val')?.value || '0') || 0,
      discountReason: document.getElementById('settle-disc-reason')?.value.trim() || undefined,
      couponCode: document.getElementById('settle-coupon')?.value.trim() || undefined,
      tipAmount: parseFloat(document.getElementById('settle-tip')?.value || '0') || 0,
      paymentMethod: document.getElementById('settle-method')?.value || undefined,
      amountReceived: parseFloat(document.getElementById('settle-received')?.value || '0') || 0,
    };

    try {
      const res = await fetch('/api/billing', {
        method: 'PUT',
        headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (data.success) {
        const changeMsg = (data.data && data.data.changeReturned > 0) ? ` Change: ₹${Number(data.data.changeReturned).toFixed(2)}.` : '';
        window.showToast(`Table #${activeSelectedTable.tableNumber} bill settled!${changeMsg}`);
        closeReceiptModal();
        loadBillingData();
        window.syncSidebarDots?.();
      } else {
        alert(data.error?.message || 'Failed to settle bill');
      }
    } catch(e) {
      console.error(e);
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i data-lucide="check-circle" class="w-4 h-4"></i><span>Settle & Reset</span>';
      lucide.createIcons();
    }
  }

  function printReceipt() {
    if (!activeSelectedTable || !activeSelectedTable.session) return;
    const t = activeSelectedTable;
    const esc = window.escapeHtml;
    const sym = esc(getCurrencySymbol());
    const currencyCode = venueInfo.currencyCode || 'INR';
    const totals = computeBillBreakdown(t.session);
    const billNo = buildThermalBillNumber(t);
    const now = new Date();
    const dateStr = now.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const timeStr = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', hour12: true });

    let absoluteLogoUrl = '';
    if (venueInfo.logoUrl) {
      try {
        absoluteLogoUrl = new URL(venueInfo.logoUrl, window.location.origin).href;
      } catch (_) {
        absoluteLogoUrl = venueInfo.logoUrl;
      }
    }

    const hasTax = totals.taxRate > 0 || Boolean(venueInfo.gstin);
    const docTitle = hasTax ? 'TAX INVOICE' : 'BILL / RECEIPT';
    const halfRateStr = totals.taxRate > 0 ? (totals.taxRate / 2).toFixed(totals.taxRate % 2 === 0 ? 1 : 2) : '0';

    const servedOrders = (t.session.orders || []).filter(o => o.isServed);
    const hasOnline = totals.paidOnline > 0;
    const hasCash = totals.balanceDue > 0;
    const paymentMode = (hasOnline && hasCash)
      ? 'Split (Online + Cash/UPI)'
      : (hasOnline ? 'Paid Online (Razorpay)' : 'Cash / UPI');

    const totalQty = (t.session.items || []).reduce((s, i) => s + Number(i.quantity || 0), 0);

    const itemsHtml = (t.session.items || []).map(i => {
      const variantStr = i.selectedVariant ? ` (${esc(i.selectedVariant)})` : '';
      const addonsStr = (i.selectedAddons && i.selectedAddons.length > 0)
        ? `<div class="item-sub">+ ${i.selectedAddons.map(a => esc(a.name || a)).join(', ')}</div>`
        : '';
      const notesStr = i.notes ? `<div class="item-sub italic">Note: ${esc(i.notes)}</div>` : '';
      const lineAmt = (Number(i.price) * Number(i.quantity)).toFixed(2);

      return `
        <tr>
          <td class="col-item">
            <div class="item-name">${esc(i.menuItemName)}${variantStr}</div>
            ${addonsStr}
            ${notesStr}
          </td>
          <td class="col-qty">${Number(i.quantity)}</td>
          <td class="col-rate">${Number(i.price).toFixed(2)}</td>
          <td class="col-amt">${lineAmt}</td>
        </tr>
      `;
    }).join('');

    const taxRowsHtml = totals.taxRate > 0 ? `
      <div class="row"><span>Taxable Value (SAC 996331)</span><span class="mono">${totals.subtotal.toFixed(2)}</span></div>
      <div class="row"><span>CGST @ ${halfRateStr}%</span><span class="mono">${totals.cgst.toFixed(2)}</span></div>
      <div class="row"><span>SGST @ ${halfRateStr}%</span><span class="mono">${totals.sgst.toFixed(2)}</span></div>
      ${Math.abs(totals.roundOff) > 0.001 ? `<div class="row"><span>Round Off</span><span class="mono">${totals.roundOff >= 0 ? '+' : ''}${totals.roundOff.toFixed(2)}</span></div>` : ''}
    ` : '';

    const paidOnlineRowHtml = hasOnline ? `
      <div class="row" style="margin-top:3px;"><span>Paid Online (Razorpay)</span><span class="mono">-${totals.paidOnline.toFixed(2)}</span></div>
    ` : '';

    const printContent = `<!DOCTYPE html>
      <html>
      <head>
        <meta charset="utf-8">
        <title>${esc(venueInfo.name || 'Bill')} - Table #${t.tableNumber}</title>
        <style>
          @page { size: 80mm auto; margin: 3mm; }
          * { box-sizing: border-box; }
          body {
            font-family: "Courier New", Courier, "Segoe UI", monospace;
            font-size: 11px;
            line-height: 1.35;
            color: #000;
            background: #fff;
            width: 72mm;
            margin: 0 auto;
            padding: 4px 2px 12px;
          }
          .center { text-align: center; }
          .right { text-align: right; }
          .bold { font-weight: 700; }
          .italic { font-style: italic; }
          .mono { font-family: "Courier New", Courier, monospace; font-variant-numeric: tabular-nums; }
          .logo-wrap { text-align: center; margin-bottom: 5px; }
          .logo-img {
            max-width: 56px;
            max-height: 56px;
            object-fit: contain;
            display: inline-block;
            border-radius: 6px;
          }
          .venue-name {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin: 2px 0;
          }
          .venue-sub { font-size: 10px; color: #222; margin: 1px 0; }
          .doc-title {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.2px;
            padding: 3px 0;
            margin: 6px 0;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            text-align: center;
          }
          .divider { border: none; border-top: 1px dashed #333; margin: 6px 0; }
          .divider-solid { border: none; border-top: 1.5px solid #000; margin: 6px 0; }
          .meta-grid { font-size: 10px; }
          .row { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; margin: 2px 0; }
          table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
          thead th {
            border-top: 1px dashed #333;
            border-bottom: 1px dashed #333;
            padding: 4px 0;
            font-weight: 700;
            text-align: left;
            font-size: 10px;
          }
          tbody td { padding: 3.5px 0; vertical-align: top; }
          .col-item { width: 52%; padding-right: 4px; }
          .col-qty { width: 12%; text-align: center; }
          .col-rate { width: 17%; text-align: right; }
          .col-amt { width: 19%; text-align: right; font-weight: 700; }
          th.col-qty { text-align: center; }
          th.col-rate, th.col-amt { text-align: right; }
          .item-name { font-weight: 700; word-break: break-word; }
          .item-sub { font-size: 9px; color: #333; padding-left: 4px; }
          .grand-total {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            font-size: 14px;
            font-weight: 800;
            padding: 4px 0;
          }
          .words {
            font-size: 9.5px;
            color: #222;
            padding: 3px 0;
            border-bottom: 1px dashed #333;
            margin-bottom: 5px;
          }
          .footer-note { font-size: 10px; margin-top: 5px; }
          .tiny { font-size: 9px; color: #444; }
          @media print {
            body { width: 100%; margin: 0; padding: 0; }
          }
        </style>
      </head>
      <body>
        ${absoluteLogoUrl ? `<div class="logo-wrap"><img id="bill-logo" class="logo-img" src="${esc(absoluteLogoUrl)}" alt="Logo" /></div>` : ''}
        <div class="center venue-name">${esc(venueInfo.name || 'Restaurant')}</div>
        ${venueInfo.address ? `<div class="center venue-sub">${esc(venueInfo.address)}</div>` : ''}
        ${(venueInfo.phone || venueInfo.email) ? `<div class="center venue-sub">${venueInfo.phone ? 'Ph: ' + esc(venueInfo.phone) : ''}${venueInfo.phone && venueInfo.email ? ' | ' : ''}${venueInfo.email ? esc(venueInfo.email) : ''}</div>` : ''}
        ${venueInfo.gstin ? `<div class="center venue-sub bold">GSTIN: ${esc(venueInfo.gstin)}</div>` : ''}
        ${venueInfo.fssaiNumber ? `<div class="center venue-sub">FSSAI Lic No: ${esc(venueInfo.fssaiNumber)}</div>` : ''}

        <div class="doc-title">${docTitle}</div>

        <div class="meta-grid">
          <div class="row"><span><strong>Bill No:</strong> ${esc(billNo)}</span><span><strong>Date:</strong> ${esc(dateStr)}</span></div>
          <div class="row"><span><strong>Table:</strong> T-${t.tableNumber} (Dine-In)</span><span><strong>Time:</strong> ${esc(timeStr)}</span></div>
          <div class="row"><span><strong>Tickets:</strong> ${servedOrders.length || (t.session.orders || []).length}</span><span><strong>Items Qty:</strong> ${totalQty}</span></div>
        </div>

        <table style="margin-top:5px;">
          <thead>
            <tr>
              <th class="col-item">Item</th>
              <th class="col-qty">Qty</th>
              <th class="col-rate">Rate</th>
              <th class="col-amt">Amt</th>
            </tr>
          </thead>
          <tbody>
            ${itemsHtml || '<tr><td colspan="4" class="center" style="padding:8px 0;">No served items</td></tr>'}
          </tbody>
        </table>

        <hr class="divider" />
        <div class="row"><span>Sub Total (${totalQty} items)</span><span class="mono bold">${sym}${totals.subtotal.toFixed(2)}</span></div>
        ${taxRowsHtml}
        ${paidOnlineRowHtml}

        <hr class="divider-solid" />
        <div class="row grand-total">
          <span>${hasOnline ? 'BALANCE DUE' : 'GRAND TOTAL'}</span>
          <span class="mono">${sym}${(hasOnline ? totals.balanceDue : totals.grandTotal).toFixed(2)}</span>
        </div>
        ${hasOnline ? `<div class="row tiny"><span>Bill Total:</span><span class="mono">${sym}${totals.grandTotal.toFixed(2)}</span></div>` : ''}
        <hr class="divider" />

        <div class="words"><strong>In Words:</strong> ${esc(amountToWords(hasOnline ? totals.balanceDue : totals.grandTotal, currencyCode))}</div>

        <div class="meta-grid">
          <div class="row"><span><strong>Payment Mode:</strong></span><span>${esc(paymentMode)}</span></div>
          ${venueInfo.upiId ? `<div class="row"><span><strong>UPI ID:</strong></span><span class="mono">${esc(venueInfo.upiId)}</span></div>` : ''}
        </div>

        <hr class="divider" />
        <div class="center footer-note bold">Thank You! Please Visit Again</div>
        <div class="center tiny" style="margin-top:2px;">This is a computer-generated bill.</div>
        <div class="center tiny" style="margin-top:4px;">*** END OF BILL ***</div>
      </body>
      </html>`;

    let printFrame = document.getElementById('receipt-print-frame');
    if (printFrame) printFrame.remove();

    printFrame = document.createElement('iframe');
    printFrame.id = 'receipt-print-frame';
    printFrame.style.position = 'fixed';
    printFrame.style.right = '0';
    printFrame.style.bottom = '0';
    printFrame.style.width = '0';
    printFrame.style.height = '0';
    printFrame.style.border = '0';
    document.body.appendChild(printFrame);

    const doc = printFrame.contentWindow.document;
    doc.open();
    doc.write(printContent);
    doc.close();

    const triggerPrint = () => {
      try {
        printFrame.contentWindow.focus();
        printFrame.contentWindow.print();
      } catch (err) {
        console.error('Print failed:', err);
      }
    };

    const logoEl = doc.getElementById('bill-logo');
    if (logoEl && !logoEl.complete) {
      let printed = false;
      const done = () => {
        if (printed) return;
        printed = true;
        triggerPrint();
      };
      logoEl.onload = done;
      logoEl.onerror = () => {
        logoEl.remove();
        done();
      };
      setTimeout(done, 1500);
    } else {
      setTimeout(triggerPrint, 200);
    }
  }
</script>
@endsection
