@extends('layouts.dashboard')

@section('title', 'Guest Folio & Tax Invoice - Vyora')
@section('page_title', 'Guest Folio & Settlement')

@push('styles')
<style>
  @media print {
    @page {
      size: A4;
      margin: 12mm;
    }
    html, body {
      background: #ffffff !important;
      color: #000000 !important;
      margin: 0 !important;
      padding: 0 !important;
    }
    #main-sidebar,
    #dashboard-topbar,
    #mobile-overlay,
    .no-print,
    #global-toast {
      display: none !important;
    }
    #dashboard-wrapper {
      display: block !important;
      background: #ffffff !important;
    }
    main {
      padding: 0 !important;
      margin: 0 !important;
      max-width: 100% !important;
    }
    #invoice-doc {
      border: 1px solid #d1d5db !important;
      box-shadow: none !important;
      border-radius: 0 !important;
      padding: 20px !important;
      background: #ffffff !important;
      color: #000000 !important;
    }
    #invoice-doc * {
      color-adjust: exact !important;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
  }
</style>
@endpush

@section('dashboard_content')
<div class="space-y-6 max-w-4xl mx-auto pb-12">
  <!-- Actions Header (Hidden on Print) -->
  <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <a href="/dashboard/hotel/rooms" class="px-3.5 py-2 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-semibold text-[var(--text-secondary)] flex items-center justify-center gap-1.5 transition min-h-[40px]">
      <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
      <span>Back to Rooms</span>
    </a>
    <div class="flex items-center gap-2">
      <button onclick="printHotelInvoice()" class="flex-1 sm:flex-none px-4 py-2 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-bold text-[var(--text-primary)] flex items-center justify-center gap-1.5 transition min-h-[40px] cursor-pointer">
        <i data-lucide="printer" class="w-4 h-4"></i>
        <span>Print Tax Invoice</span>
      </button>
      <button onclick="settleAndCheckout()" id="btn-checkout" class="flex-1 sm:flex-none px-4 py-2 rounded-[var(--radius-sm)] bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm flex items-center justify-center gap-1.5 transition min-h-[40px] cursor-pointer">
        <i data-lucide="check-circle" class="w-4 h-4"></i>
        <span>Settle & Check-Out</span>
      </button>
    </div>
  </div>

  <!-- Printable A4 Invoice Document Card -->
  <div class="p-6 sm:p-8 rounded-[var(--radius-xl)] bg-white border border-[var(--border)] shadow-[var(--shadow-lg)] space-y-6 text-slate-900" id="invoice-doc">
    <!-- Invoice Top Header: Hotel Branding + Invoice Title -->
    <div class="flex flex-col sm:flex-row items-start justify-between gap-4 pb-5 border-b-2 border-slate-900">
      <div class="flex items-start gap-3.5 min-w-0">
        <div id="inv-hotel-logo-wrap" class="hidden w-16 h-16 rounded-xl border border-slate-200 bg-white overflow-hidden shrink-0 flex items-center justify-center p-1">
          <img id="inv-hotel-logo" src="" alt="Hotel Logo" class="w-full h-full object-contain">
        </div>
        <div class="min-w-0 space-y-0.5">
          <h2 id="inv-hotel-name" class="font-serif font-extrabold text-2xl text-slate-900 leading-tight">Hotel</h2>
          <p id="inv-hotel-tagline" class="text-xs text-slate-600">Hospitality &amp; Guest Accommodations</p>
          <p id="inv-hotel-address" class="hidden text-[11px] text-slate-600 leading-snug max-w-md"></p>
          <p id="inv-hotel-contact" class="hidden text-[11px] text-slate-600"></p>
          <p id="inv-hotel-tax-ids" class="hidden text-[11px] font-mono font-bold text-slate-800 pt-0.5"></p>
        </div>
      </div>

      <div class="text-left sm:text-right shrink-0 space-y-1">
        <span id="inv-doc-badge" class="inline-block px-3 py-1 rounded-md border border-slate-900 bg-slate-900 text-white font-bold text-[11px] uppercase tracking-widest">
          GUEST FOLIO
        </span>
        <p class="font-mono text-xs font-bold text-slate-900 pt-1">Invoice No: <span id="inv-number">—</span></p>
        <p class="font-mono text-[11px] text-slate-600">Invoice Date: <span id="inv-date">—</span></p>
        <p class="font-mono text-[10px] text-slate-500">Booking Ref: <span id="inv-folio-id">{{ substr($bookingId, -8) }}</span></p>
        <p class="pt-0.5">
          <span id="inv-status-pill" class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">Active Stay</span>
        </p>
      </div>
    </div>

    <!-- Guest & Stay Metadata Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
      <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
        <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Billed To (Guest Details)</span>
        <h3 id="inv-guest-name" class="font-bold text-sm text-slate-900">—</h3>
        <p id="inv-guest-phone" class="text-slate-700">Phone: —</p>
        <p id="inv-guest-email" class="hidden text-slate-700">Email: —</p>
        <p id="inv-guest-address" class="hidden text-slate-600"></p>
        <p id="inv-guest-id" class="text-slate-700 font-mono text-[11px]">ID: —</p>
      </div>
      <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
        <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Room &amp; Stay Information</span>
        <h3 id="inv-room-info" class="font-bold text-sm text-slate-900">Room —</h3>
        <p id="inv-checkin" class="text-slate-700">Check-In: —</p>
        <p id="inv-checkout" class="text-slate-700">Check-Out: —</p>
        <p id="inv-stay-length" class="text-slate-900 font-bold">Duration: 0 Night(s)</p>
      </div>
    </div>

    <!-- Itemized Breakdown Table -->
    <div class="space-y-2.5 overflow-x-auto">
      <h4 class="font-serif font-bold text-sm uppercase tracking-wider text-slate-800">Itemized Charges Breakdown</h4>
      <table class="w-full text-left text-xs border-collapse min-w-[540px]">
        <thead>
          <tr class="bg-slate-100 border-y border-slate-400 text-[10px] uppercase tracking-wider text-slate-700">
            <th class="py-2.5 px-2 w-10 text-center">#</th>
            <th class="py-2.5 px-2">Description of Service</th>
            <th class="py-2.5 px-2 w-20 text-center">SAC</th>
            <th class="py-2.5 px-2 w-20 text-center">Qty / Nights</th>
            <th class="py-2.5 px-2 w-24 text-right">Unit Rate</th>
            <th class="py-2.5 px-2 w-28 text-right">Amount</th>
          </tr>
        </thead>
        <tbody id="inv-items-tbody" class="divide-y divide-slate-200">
          <!-- Populated by JS -->
        </tbody>
      </table>
    </div>

    <!-- Bottom Summary: Words + Totals Box -->
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 pt-4 border-t-2 border-slate-900 items-start">
      <div class="sm:col-span-7 space-y-3 text-xs">
        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Total Amount In Words</span>
          <p id="inv-amount-words" class="font-semibold text-slate-900 leading-snug">—</p>
        </div>

        <div id="inv-upi-box" class="hidden p-3 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
          <div>
            <span class="block text-[10px] font-bold uppercase tracking-wider text-emerald-700">Direct UPI Payment</span>
            <p id="inv-upi-id" class="font-mono font-bold text-emerald-950 text-xs"></p>
          </div>
          <span class="text-[10px] text-emerald-700 font-semibold">GPay / PhonePe / Paytm</span>
        </div>

        <div class="text-[10px] text-slate-500 leading-relaxed space-y-1">
          <p><strong>Declaration:</strong> We declare that this invoice shows the actual price of the services described and that all particulars are true and correct.</p>
          <p>Subject to local jurisdiction. This is a computer-generated invoice.</p>
        </div>
      </div>

      <div class="sm:col-span-5 space-y-1.5 text-xs">
        <div class="flex justify-between text-slate-600">
          <span>Room Accommodation:</span>
          <span id="inv-room-subtotal" class="font-mono font-semibold text-slate-900">₹0.00</span>
        </div>
        <div class="flex justify-between text-slate-600">
          <span>Food &amp; In-Room Dining:</span>
          <span id="inv-food-subtotal" class="font-mono font-semibold text-slate-900">₹0.00</span>
        </div>
        <div class="flex justify-between text-slate-700 pt-1.5 border-t border-slate-200 font-semibold">
          <span>Taxable Subtotal:</span>
          <span id="inv-taxable-subtotal" class="font-mono">₹0.00</span>
        </div>

        <div id="inv-tax-breakdown" class="hidden space-y-1 pt-1">
          <div class="flex justify-between text-slate-600">
            <span id="inv-cgst-label">CGST (2.5%):</span>
            <span id="inv-cgst-amt" class="font-mono">₹0.00</span>
          </div>
          <div class="flex justify-between text-slate-600">
            <span id="inv-sgst-label">SGST (2.5%):</span>
            <span id="inv-sgst-amt" class="font-mono">₹0.00</span>
          </div>
          <div id="inv-roundoff-row" class="hidden flex justify-between text-slate-500">
            <span>Round Off:</span>
            <span id="inv-roundoff-amt" class="font-mono">₹0.00</span>
          </div>
        </div>

        <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1.5 border-t border-slate-300">
          <span>Gross Invoice Total:</span>
          <span id="inv-gross-total" class="font-mono">₹0.00</span>
        </div>
        <div class="flex justify-between text-emerald-700 font-semibold">
          <span>Less: Advance Deposit:</span>
          <span id="inv-advance" class="font-mono font-bold">-₹0.00</span>
        </div>
        <div class="pt-2 mt-1 border-t-2 border-slate-900 flex justify-between items-baseline text-base font-extrabold text-slate-900">
          <span id="inv-balance-label">Balance Due:</span>
          <span id="inv-balance-due" class="font-mono text-lg text-slate-900">₹0.00</span>
        </div>
      </div>
    </div>

    <!-- Signatory Footer -->
    <div class="pt-10 mt-6 grid grid-cols-2 gap-8 text-xs text-slate-700">
      <div>
        <div class="border-t border-slate-400 pt-2 w-48 max-w-full">
          <p class="font-bold text-slate-900">Guest Signature</p>
          <p class="text-[10px] text-slate-500">Acknowledged services received</p>
        </div>
      </div>
      <div class="flex justify-end">
        <div class="border-t border-slate-400 pt-2 w-56 max-w-full text-right">
          <p class="font-bold text-slate-900">For <span id="inv-sign-hotel-name">Hotel</span></p>
          <p class="text-[10px] text-slate-500">Authorized Signatory</p>
        </div>
      </div>
    </div>

    <div class="pt-4 border-t border-dashed border-slate-300 text-center text-[11px] text-slate-500">
      Thank you for staying with us! We look forward to welcoming you again.
    </div>
  </div>
</div>

<script>
  const BOOKING_ID = "{{ $bookingId }}";
  let folioData = null;

  function amountToWords(num, currencyCode = 'INR') {
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
      'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const two = (n) => n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
    const three = (n) => {
      const h = Math.floor(n / 100), r = n % 100;
      return (h ? ones[h] + ' Hundred' + (r ? ' ' : '') : '') + (r ? two(r) : '');
    };
    const conv = (n) => {
      if (n === 0) return 'Zero';
      if (currencyCode === 'INR') {
        let out = '';
        const cr = Math.floor(n / 10000000); n %= 10000000;
        const lk = Math.floor(n / 100000); n %= 100000;
        const th = Math.floor(n / 1000); n %= 1000;
        if (cr) out += conv(cr) + ' Crore ';
        if (lk) out += two(lk) + ' Lakh ';
        if (th) out += two(th) + ' Thousand ';
        if (n) out += three(n);
        return out.trim();
      }
      let out = '';
      const b = Math.floor(n / 1000000000); n %= 1000000000;
      const m = Math.floor(n / 1000000); n %= 1000000;
      const th = Math.floor(n / 1000); n %= 1000;
      if (b) out += three(b) + ' Billion ';
      if (m) out += three(m) + ' Million ';
      if (th) out += three(th) + ' Thousand ';
      if (n) out += three(n);
      return out.trim();
    };
    const abs = Math.max(0, Number(num) || 0);
    const whole = Math.floor(abs);
    const frac = Math.round((abs - whole) * 100);
    const major = currencyCode === 'INR' ? 'Rupees' : (currencyCode === 'USD' ? 'Dollars' : (currencyCode === 'EUR' ? 'Euros' : currencyCode));
    const minor = currencyCode === 'INR' ? 'Paise' : 'Cents';
    let s = `${major} ${conv(whole)}`;
    if (frac > 0) s += ` and ${two(frac)} ${minor}`;
    return s + ' Only';
  }

  document.addEventListener('DOMContentLoaded', () => {
    try {
      const ownerStr = localStorage.getItem('owner');
      const owner = ownerStr ? JSON.parse(ownerStr) : null;
      if (owner && owner.businessType === 'RESTAURANT') {
        window.location.href = '/dashboard';
        return;
      }
    } catch(e) {}
    loadFolio();
  });

  async function loadFolio() {
    try {
      const res = await fetch(`/api/hotel/folio/${BOOKING_ID}`, { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && data.data) {
        folioData = data.data;
        renderFolio(folioData);
      } else {
        alert('Failed to load folio.');
      }
    } catch(err) {
      console.error(err);
    }
  }

  function renderFolio(f) {
    const esc = window.escapeHtml;
    const hotel = f.hotel || { name: f.hotelName || 'Hotel', currencySymbol: '₹', currencyCode: 'INR' };
    const sym = hotel.currencySymbol || '₹';
    const currencyCode = hotel.currencyCode || 'INR';
    const fmt = (v) => `${sym}${Number(v || 0).toFixed(2)}`;

    // Hotel Branding & Logo
    document.getElementById('inv-hotel-name').textContent = hotel.name || 'Hotel';
    document.getElementById('inv-sign-hotel-name').textContent = hotel.name || 'Hotel';
    if (hotel.cuisine) {
      document.getElementById('inv-hotel-tagline').textContent = hotel.cuisine;
    }

    const logoWrap = document.getElementById('inv-hotel-logo-wrap');
    const logoImg = document.getElementById('inv-hotel-logo');
    if (hotel.logoUrl) {
      logoImg.src = hotel.logoUrl;
      logoImg.onerror = () => logoWrap.classList.add('hidden');
      logoWrap.classList.remove('hidden');
    } else {
      logoWrap.classList.add('hidden');
    }

    const addrEl = document.getElementById('inv-hotel-address');
    if (hotel.address) {
      addrEl.textContent = hotel.address;
      addrEl.classList.remove('hidden');
    } else {
      addrEl.classList.add('hidden');
    }

    const contactParts = [];
    if (hotel.phone) contactParts.push(`Ph: ${hotel.phone}`);
    if (hotel.email) contactParts.push(`Email: ${hotel.email}`);
    const contactEl = document.getElementById('inv-hotel-contact');
    if (contactParts.length > 0) {
      contactEl.textContent = contactParts.join('  |  ');
      contactEl.classList.remove('hidden');
    } else {
      contactEl.classList.add('hidden');
    }

    const taxParts = [];
    if (hotel.gstin) taxParts.push(`GSTIN: ${hotel.gstin}`);
    if (hotel.fssaiNumber) taxParts.push(`FSSAI: ${hotel.fssaiNumber}`);
    const taxIdsEl = document.getElementById('inv-hotel-tax-ids');
    if (taxParts.length > 0) {
      taxIdsEl.textContent = taxParts.join('  •  ');
      taxIdsEl.classList.remove('hidden');
    } else {
      taxIdsEl.classList.add('hidden');
    }

    // Invoice Title & Meta
    const hasTax = Number(f.totals.taxRate || 0) > 0 || Boolean(hotel.gstin);
    document.getElementById('inv-doc-badge').textContent = hasTax ? 'TAX INVOICE' : 'GUEST FOLIO / BILL';
    document.getElementById('inv-number').textContent = f.invoiceNumber || `FOL-${BOOKING_ID.slice(-6).toUpperCase()}`;
    const invDateSource = f.stay.checkOut ? new Date(f.stay.checkOut) : new Date();
    document.getElementById('inv-date').textContent = invDateSource.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    document.title = `${hotel.name || 'Hotel'} - ${f.invoiceNumber || 'Guest Folio'}`;

    const statusPill = document.getElementById('inv-status-pill');
    if (f.status === 'checked_out') {
      statusPill.className = 'inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800';
      statusPill.textContent = 'Settled / Checked Out';
    } else if (f.status === 'cancelled') {
      statusPill.className = 'inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-red-100 text-red-800';
      statusPill.textContent = 'Cancelled';
    } else {
      statusPill.className = 'inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800';
      statusPill.textContent = 'Active Stay (Proforma)';
    }

    // Guest Info
    document.getElementById('inv-guest-name').textContent = f.guest.name;
    document.getElementById('inv-guest-phone').textContent = `Phone: ${f.guest.phone || 'N/A'}`;
    const gEmail = document.getElementById('inv-guest-email');
    if (f.guest.email) {
      gEmail.textContent = `Email: ${f.guest.email}`;
      gEmail.classList.remove('hidden');
    } else {
      gEmail.classList.add('hidden');
    }
    const gAddr = document.getElementById('inv-guest-address');
    if (f.guest.address) {
      gAddr.textContent = f.guest.address;
      gAddr.classList.remove('hidden');
    } else {
      gAddr.classList.add('hidden');
    }
    document.getElementById('inv-guest-id').textContent = `${f.guest.idType || 'ID'}: ${f.guest.idNumber || 'N/A'}`;

    // Room & Stay Info
    document.getElementById('inv-room-info').textContent = `Room ${f.room.number} (${f.room.category}) • Floor ${f.room.floor}`;
    const fmtDateTime = (iso) => new Date(iso).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
    document.getElementById('inv-checkin').textContent = `Check-In: ${fmtDateTime(f.stay.checkIn)}`;
    document.getElementById('inv-checkout').textContent = `Check-Out: ${f.stay.checkOut ? fmtDateTime(f.stay.checkOut) : 'Currently Occupied'}`;
    document.getElementById('inv-stay-length').textContent = `Duration: ${f.stay.nights} Night(s) @ ${fmt(f.stay.nightlyRate)}/night`;

    // Line Items Table
    const tbody = document.getElementById('inv-items-tbody');
    tbody.innerHTML = '';
    let sNo = 1;

    // Room Tariff Line (SAC 996311)
    const trRoom = document.createElement('tr');
    trRoom.innerHTML = `
      <td class="py-3 px-2 text-center font-mono text-slate-500">${sNo++}</td>
      <td class="py-3 px-2">
        <div class="font-bold text-slate-900">Room Accommodation — ${esc(f.room.category)}</div>
        <div class="text-[10px] text-slate-500">Room #${esc(f.room.number)} • Floor ${Number(f.room.floor)}</div>
      </td>
      <td class="py-3 px-2 text-center font-mono text-[11px] text-slate-600">996311</td>
      <td class="py-3 px-2 text-center font-mono">${Number(f.stay.nights)} nt(s)</td>
      <td class="py-3 px-2 text-right font-mono">${fmt(f.stay.nightlyRate)}</td>
      <td class="py-3 px-2 text-right font-mono font-bold text-slate-900">${fmt(f.stay.roomTotal)}</td>
    `;
    tbody.appendChild(trRoom);

    // Food Orders Lines (SAC 996332)
    f.foodOrders.forEach(order => {
      const ordDate = new Date(order.createdAt).toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
      const sourceLabel = order.isPartner
        ? `Partner Dining: ${esc(order.providerName || 'Partner Kitchen')}`
        : `In-Room Dining`;

      order.items.forEach(item => {
        const variantStr = item.selectedVariant ? ` (${esc(item.selectedVariant)})` : '';
        const addonsStr = (Array.isArray(item.selectedAddons) && item.selectedAddons.length > 0)
          ? ` + ${item.selectedAddons.map(a => esc(a.name || a)).join(', ')}`
          : '';
        const trFood = document.createElement('tr');
        trFood.innerHTML = `
          <td class="py-2.5 px-2 text-center font-mono text-slate-500">${sNo++}</td>
          <td class="py-2.5 px-2">
            <div class="font-semibold text-slate-900">${esc(item.name)}${variantStr}</div>
            <div class="text-[10px] text-slate-500">${sourceLabel} • ${esc(ordDate)}${addonsStr}</div>
          </td>
          <td class="py-2.5 px-2 text-center font-mono text-[11px] text-slate-600">996332</td>
          <td class="py-2.5 px-2 text-center font-mono">${Number(item.quantity)}</td>
          <td class="py-2.5 px-2 text-right font-mono">${fmt(item.price)}</td>
          <td class="py-2.5 px-2 text-right font-mono font-bold text-slate-900">${fmt(item.lineTotal)}</td>
        `;
        tbody.appendChild(trFood);
      });
    });

    // UPI Box
    const upiBox = document.getElementById('inv-upi-box');
    if (hotel.upiId) {
      document.getElementById('inv-upi-id').textContent = hotel.upiId;
      upiBox.classList.remove('hidden');
    } else {
      upiBox.classList.add('hidden');
    }

    // Totals & Tax Breakdown
    document.getElementById('inv-room-subtotal').textContent = fmt(f.stay.roomTotal);
    document.getElementById('inv-food-subtotal').textContent = fmt(f.foodTotal);
    document.getElementById('inv-taxable-subtotal').textContent = fmt(f.totals.subtotal);

    const taxRate = Number(f.totals.taxRate || 0);
    const taxBox = document.getElementById('inv-tax-breakdown');
    if (taxRate > 0) {
      const half = (taxRate / 2).toFixed(taxRate % 2 === 0 ? 1 : 2);
      document.getElementById('inv-cgst-label').textContent = `CGST @ ${half}%:`;
      document.getElementById('inv-cgst-amt').textContent = fmt(f.totals.cgstAmount);
      document.getElementById('inv-sgst-label').textContent = `SGST @ ${half}%:`;
      document.getElementById('inv-sgst-amt').textContent = fmt(f.totals.sgstAmount);
      const ro = Number(f.totals.roundOff || 0);
      const roRow = document.getElementById('inv-roundoff-row');
      if (Math.abs(ro) > 0.001) {
        document.getElementById('inv-roundoff-amt').textContent = `${ro >= 0 ? '+' : ''}${ro.toFixed(2)}`;
        roRow.classList.remove('hidden');
      } else {
        roRow.classList.add('hidden');
      }
      taxBox.classList.remove('hidden');
    } else {
      taxBox.classList.add('hidden');
    }

    const grossTotal = Number(f.totals.grossTotal ?? f.totals.subtotal);
    document.getElementById('inv-gross-total').textContent = fmt(grossTotal);
    document.getElementById('inv-advance').textContent = `-${fmt(f.totals.advanceDeposit)}`;

    if (f.totals.refundDue && f.totals.refundDue > 0) {
      document.getElementById('inv-balance-label').textContent = 'Refund Due:';
      document.getElementById('inv-balance-due').textContent = fmt(f.totals.refundDue);
      document.getElementById('inv-amount-words').textContent = `Gross Total: ${amountToWords(grossTotal, currencyCode)} (Refund Due: ${amountToWords(f.totals.refundDue, currencyCode)})`;
    } else {
      document.getElementById('inv-balance-label').textContent = f.status === 'checked_out' ? 'Net Payable (Settled):' : 'Balance Due:';
      document.getElementById('inv-balance-due').textContent = fmt(f.totals.balanceDue);
      document.getElementById('inv-amount-words').textContent = amountToWords(grossTotal, currencyCode);
    }

    if (f.status === 'checked_out') {
      const btn = document.getElementById('btn-checkout');
      btn.disabled = true;
      btn.className = 'flex-1 sm:flex-none px-4 py-2 rounded-[var(--radius-sm)] bg-gray-400 text-white font-bold text-xs cursor-not-allowed min-h-[40px]';
      btn.textContent = 'Already Checked Out';
    }
  }

  function printHotelInvoice() {
    const logoImg = document.getElementById('inv-hotel-logo');
    if (logoImg && logoImg.getAttribute('src') && !logoImg.complete) {
      let fired = false;
      const run = () => {
        if (fired) return;
        fired = true;
        window.print();
      };
      logoImg.onload = run;
      logoImg.onerror = run;
      setTimeout(run, 1200);
    } else {
      window.print();
    }
  }

  async function settleAndCheckout() {
    if (!confirm('Confirm settling folio and checking out this guest? Room will be marked for housekeeping.')) return;
    const btn = document.getElementById('btn-checkout');
    btn.disabled = true;
    btn.textContent = 'Checking Out...';

    try {
      const res = await fetch('/api/hotel/check-out', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ booking_id: BOOKING_ID })
      });
      const data = await res.json();
      if (data.success) {
        window.showToast('Guest checked out successfully!');
        window.location.href = '/dashboard/hotel/rooms';
      } else {
        alert(data.error?.message || 'Checkout failed');
        btn.disabled = false;
        btn.textContent = 'Settle & Check-Out';
      }
    } catch(err) {
      console.error(err);
      btn.disabled = false;
    }
  }
</script>
@endsection
