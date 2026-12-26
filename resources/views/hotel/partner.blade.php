@extends('layouts.dashboard')

@section('title', 'Partner Dining Network — Vyora')
@section('page_title', 'Partner Dining Network')

@section('dashboard_content')
<div class="space-y-6">
  <!-- Intro -->
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h2 class="font-serif text-xl font-bold text-[var(--text-primary)]">Discover Nearby Partner Restaurants</h2>
      <p class="text-xs text-[var(--text-secondary)]">Distances are calculated automatically from saved Google Maps locations. Restaurants must accept your request before appearing in rooms.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <select id="partner-dist-filter" onchange="loadPartners()" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
        <option value="">Any Distance</option>
        <option value="2">Within 2 km</option>
        <option value="5">Within 5 km</option>
        <option value="10">Within 10 km</option>
      </select>
      <input type="text" id="partner-search" oninput="loadPartners()" placeholder="Search restaurant or city..." class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
    </div>
  </div>

  <!-- Active Connected Partners -->
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <div class="flex items-center justify-between">
      <h3 class="font-serif text-base font-bold">Active Partners</h3>
      <span id="active-partners-count" class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">0 Linked</span>
    </div>
    <div id="linked-partners-list" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs"></div>
  </div>

  <!-- Outgoing Requests (Including Visible Rejection Reasons!) -->
  <div id="outgoing-section" class="hidden p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h3 class="font-serif text-base font-bold">Sent Requests &amp; Responses</h3>
    <div id="outgoing-list" class="space-y-2 text-xs"></div>
  </div>

  <!-- Nearby Restaurant Directory -->
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h3 class="font-serif text-base font-bold">Available Restaurants</h3>
    <div id="available-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs"></div>
  </div>
</div>

<!-- Send Partnership Request Modal -->
<div id="send-req-modal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
  <form onsubmit="submitPartnerRequest(event)" class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] w-full max-w-md p-6 space-y-3">
    <h3 class="font-serif text-lg font-bold">Send Partnership Request</h3>
    <p id="req-rest-label" class="text-xs text-[var(--text-secondary)]"></p>
    <input type="hidden" id="req-rest-id">
    <div class="grid grid-cols-2 gap-2">
      <div>
        <label class="block text-[11px] font-semibold mb-1">Billing Mode</label>
        <select id="req-billing-mode" class="w-full px-2.5 py-2 min-h-[42px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
          <option value="folio">Charge to Room Folio</option>
          <option value="direct">Guest Pays Direct</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-semibold mb-1">Commission %</label>
        <input type="number" step="0.5" min="0" max="80" id="req-commission" value="10" class="w-full px-2.5 py-2 min-h-[42px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      </div>
      <div>
        <label class="block text-[11px] font-semibold mb-1">Delivery Setup</label>
        <select id="req-delivery" class="w-full px-2.5 py-2 min-h-[42px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
          <option value="restaurant_delivers_lobby">Deliver to Lobby</option>
          <option value="restaurant_delivers_room">Deliver to Room</option>
          <option value="hotel_picks_up">Hotel Picks Up</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-semibold mb-1">Settlement Cycle</label>
        <select id="req-settlement" class="w-full px-2.5 py-2 min-h-[42px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
          <option value="weekly">Weekly</option>
          <option value="daily">Daily</option>
          <option value="monthly">Monthly</option>
        </select>
      </div>
    </div>
    <textarea id="req-msg" rows="2" placeholder="Optional note to the restaurant..." class="w-full px-3 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]"></textarea>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="closeReqModal()" class="px-4 py-2 min-h-[42px] text-xs font-semibold rounded-[var(--radius-sm)] border border-[var(--border)] cursor-pointer">Cancel</button>
      <button type="submit" class="px-4 py-2 min-h-[42px] text-xs font-bold rounded-[var(--radius-sm)] bg-[var(--accent)] text-white cursor-pointer">Send Request</button>
    </div>
  </form>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadPartners);
  function escP(s) { return String(s || '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }

  async function loadPartners() {
    const params = new URLSearchParams();
    const d = document.getElementById('partner-dist-filter').value;
    const s = document.getElementById('partner-search').value.trim();
    if (d) params.set('maxDistanceKm', d);
    if (s) params.set('search', s);

    const res = await fetch('/api/hotel/partner?' + params.toString(), { headers: window.getAuthHeader() });
    const json = await res.json();
    if (!json.success) return;
    const data = json.data;

    // Active
    const linked = data.linkedPartners || [];
    document.getElementById('active-partners-count').textContent = `${linked.length} Linked`;
    document.getElementById('linked-partners-list').innerHTML = linked.length === 0
      ? '<p class="text-[var(--text-muted)] col-span-full">No active restaurant partners yet.</p>'
      : linked.map(r => `
        <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)] flex justify-between items-start gap-2">
          <div>
            <div class="font-bold text-sm">${escP(r.name)}</div>
            <div class="text-[11px] text-[var(--text-secondary)]">${r.billingMode === 'folio' ? 'Room Folio Billing' : 'Direct Pay'} • ${r.commissionPercentage}% comm.</div>
          </div>
          <button onclick="endPartner('${r.id}')" class="px-2.5 py-1 text-[11px] font-bold text-rose-600 border border-rose-200 rounded-[var(--radius-sm)] cursor-pointer">End</button>
        </div>`).join('');

    // Outgoing & Rejected (with rejection reason!)
    const outgoing = data.outgoingRequests || [];
    const outSec = document.getElementById('outgoing-section');
    if (outgoing.length > 0) {
      outSec.classList.remove('hidden');
      document.getElementById('outgoing-list').innerHTML = outgoing.map(r => `
        <div class="p-3.5 rounded-[var(--radius-md)] border border-[var(--border)] bg-[var(--bg-base)] flex flex-col gap-1.5">
          <div class="flex items-center justify-between gap-2">
            <strong>${escP(r.name)}</strong>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${r.status === 'rejected' ? 'bg-rose-50 text-rose-700' : (r.status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600')}">${escP(r.status)}</span>
          </div>
          ${r.status === 'rejected' && r.rejectedReason ? `<div class="p-2 rounded bg-rose-50 border border-rose-200 text-rose-800"><strong>Restaurant Reason:</strong> ${escP(r.rejectedReason)}</div>` : ''}
          ${r.status === 'pending' ? `<div class="flex justify-end"><button onclick="withdrawReq('${r.id}')" class="text-[11px] text-rose-600 font-semibold cursor-pointer">Withdraw</button></div>` : ''}
        </div>`).join('');
    } else {
      outSec.classList.add('hidden');
    }

    // Available directory sorted by distance
    const avail = data.availableRestaurants || [];
    document.getElementById('available-list').innerHTML = avail.length === 0
      ? '<p class="text-[var(--text-muted)] col-span-full">No matching restaurants found.</p>'
      : avail.map(r => {
        const distBadge = r.distanceKm !== null
          ? `<span class="px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-mono text-[10px] font-bold">${r.distanceKm} km away</span>`
          : `<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px]">Location unpinned</span>`;
        const btn = r.isLinked
          ? '<span class="text-emerald-700 font-bold text-[11px]">✓ Connected</span>'
          : (r.partnershipStatus === 'pending'
              ? '<span class="text-amber-700 font-bold text-[11px]">⏳ Pending Approval</span>'
              : `<button onclick="openReqModal('${r.id}', '${escP(r.name)}')" class="w-full py-2 min-h-[40px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white font-bold cursor-pointer">${r.partnershipStatus === 'rejected' ? 'Resend Request' : 'Send Request'}</button>`);
        return `
          <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)] flex flex-col justify-between gap-3">
            <div>
              <div class="flex items-start justify-between gap-2"><strong class="text-sm">${escP(r.name)}</strong>${distBadge}</div>
              <p class="text-[11px] text-[var(--text-secondary)] mt-1">${escP(r.cuisine || 'Dining')} • ${r.itemCount} items</p>
              ${r.rejectedReason ? `<p class="mt-2 text-[11px] text-rose-700 bg-rose-50 border border-rose-200 p-2 rounded">Last rejection: ${escP(r.rejectedReason)}</p>` : ''}
            </div>
            <div>${btn}</div>
          </div>`;
      }).join('');
  }

  function openReqModal(id, name) {
    document.getElementById('req-rest-id').value = id;
    document.getElementById('req-rest-label').textContent = `Requesting partnership with ${name}`;
    const m = document.getElementById('send-req-modal');
    m.classList.remove('hidden'); m.classList.add('flex');
  }
  function closeReqModal() {
    const m = document.getElementById('send-req-modal');
    m.classList.add('hidden'); m.classList.remove('flex');
  }
  async function submitPartnerRequest(e) {
    e.preventDefault();
    const res = await fetch('/api/hotel/partner/request', {
      method: 'POST',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({
        restaurantId: document.getElementById('req-rest-id').value,
        billing_mode: document.getElementById('req-billing-mode').value,
        commission_percentage: parseFloat(document.getElementById('req-commission').value || '0'),
        delivery_arrangement: document.getElementById('req-delivery').value,
        settlement_frequency: document.getElementById('req-settlement').value,
        request_message: document.getElementById('req-msg').value.trim() || null,
      })
    });
    const d = await res.json();
    if (window.showToast) window.showToast(d.message || (d.error && d.error.message) || 'Sent');
    if (d.success) { closeReqModal(); loadPartners(); }
  }
  async function withdrawReq(id) {
    await fetch(`/api/hotel/partner/requests/${id}/withdraw`, { method: 'POST', headers: window.getAuthHeader() });
    loadPartners();
  }
  async function endPartner(id) {
    const reason = prompt('Optional reason for ending this partnership:') || '';
    await fetch(`/api/partnerships/${id}/status`, {
      method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: 'terminated', reason })
    });
    loadPartners();
  }
</script>
@endsection
