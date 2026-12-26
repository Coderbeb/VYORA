@extends('layouts.dashboard')

@section('title', 'Hotel Requests & Partners — Vyora')
@section('page_title', 'Hotel Requests & Connections')

@section('dashboard_content')
<div class="max-w-5xl space-y-6">
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
      <h2 class="font-serif text-lg font-bold text-[var(--text-primary)]">Incoming Hotel Partnership Requests</h2>
      <p class="text-xs text-[var(--text-secondary)]">Accept to serve in-room guests, or reject with a clear reason (visible to the hotel).</p>
    </div>
    <button onclick="loadIncomingRequests()" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-bold cursor-pointer">Refresh</button>
  </div>

  <div id="hr-list" class="space-y-4">
    <div class="p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">Loading requests...</div>
  </div>
</div>

<!-- Reject with Mandatory Reason Modal -->
<div id="reject-modal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] w-full max-w-md p-6 space-y-4">
    <h3 class="font-serif text-lg font-bold text-[var(--text-primary)]">Reject Partnership Request</h3>
    <p class="text-xs text-[var(--text-secondary)]">Please explain why you are declining. This reason will be shown to the hotel.</p>
    <input type="hidden" id="reject-partnership-id">
    <textarea id="reject-reason" rows="3" required minlength="3" placeholder="e.g. Outside our delivery range / Commission terms don't work / Not accepting hotel partners right now"
              class="w-full px-3 py-2 text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)]"></textarea>
    <div class="flex justify-end gap-2">
      <button onclick="closeRejectModal()" class="px-4 py-2 min-h-[44px] text-xs font-semibold rounded-[var(--radius-sm)] border border-[var(--border)] cursor-pointer">Cancel</button>
      <button onclick="confirmReject()" class="px-4 py-2 min-h-[44px] text-xs font-bold rounded-[var(--radius-sm)] bg-rose-600 hover:bg-rose-700 text-white cursor-pointer">Reject &amp; Notify Hotel</button>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadIncomingRequests);

  function escHr(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }

  async function loadIncomingRequests() {
    const res = await fetch('/api/restaurant/hotel-requests', { headers: window.getAuthHeader() });
    const data = await res.json();
    const list = document.getElementById('hr-list');
    if (!data.success || !data.data || !data.data.requests.length) {
      list.innerHTML = '<div class="p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">No active hotel connections or pending requests.</div>';
      return;
    }

    list.innerHTML = data.data.requests.map(r => {
      const badge = r.status === 'pending'
        ? '<span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold uppercase">Pending Review</span>'
        : r.status === 'active'
          ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold uppercase">Connected</span>'
          : `<span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">${escHr(r.status)}</span>`;

      const actions = r.status === 'pending'
        ? `<div class="flex flex-wrap gap-2 pt-3 border-t border-[var(--border)]">
             <button onclick="respondReq('${r.id}', 'accept')" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">Accept Partnership</button>
             <button onclick="openRejectModal('${r.id}')" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold cursor-pointer">Reject (with Reason)</button>
           </div>`
        : (r.status === 'active'
            ? `<div class="flex flex-wrap gap-2 pt-3 border-t border-[var(--border)]">
                 <button onclick="setPartnerStatus('${r.id}', 'paused')" class="px-3 py-2 min-h-[40px] rounded-[var(--radius-md)] border border-[var(--border)] text-xs font-semibold cursor-pointer">Pause</button>
                 <button onclick="setPartnerStatus('${r.id}', 'terminated')" class="px-3 py-2 min-h-[40px] rounded-[var(--radius-md)] border border-rose-200 text-rose-700 text-xs font-semibold cursor-pointer">End Partnership</button>
               </div>`
            : '');

      return `
        <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h3 class="font-serif text-lg font-bold text-[var(--text-primary)]">${escHr(r.name)}</h3>
              <p class="text-xs text-[var(--text-secondary)]">${escHr(r.address || r.city || '')}${r.phone ? ' • ' + escHr(r.phone) : ''}</p>
            </div>
            ${badge}
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs bg-[var(--bg-base)] p-3 rounded-[var(--radius-md)]">
            <div><span class="text-[var(--text-muted)] block text-[10px] uppercase">Billing</span><strong>${r.billingMode === 'folio' ? 'Room Folio' : 'Direct Pay'}</strong></div>
            <div><span class="text-[var(--text-muted)] block text-[10px] uppercase">Commission</span><strong>${r.commissionPercentage}%</strong></div>
            <div><span class="text-[var(--text-muted)] block text-[10px] uppercase">Delivery</span><strong>${escHr(r.deliveryArrangement.replaceAll('_', ' '))}</strong></div>
            <div><span class="text-[var(--text-muted)] block text-[10px] uppercase">Settlement</span><strong class="capitalize">${escHr(r.settlementFrequency)}</strong></div>
          </div>
          ${r.requestMessage ? `<p class="text-xs text-[var(--text-secondary)] italic">"${escHr(r.requestMessage)}"</p>` : ''}
          ${r.rejectedReason ? `<div class="p-3 rounded-[var(--radius-md)] bg-rose-50 border border-rose-200 text-xs text-rose-800"><strong>Your rejection reason:</strong> ${escHr(r.rejectedReason)}</div>` : ''}
          ${actions}
        </div>
      `;
    }).join('');
  }

  async function respondReq(id, action, reason) {
    const res = await fetch(`/api/restaurant/hotel-requests/${id}/respond`, {
      method: 'POST',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, reason: reason || null })
    });
    const data = await res.json();
    if (window.showToast) window.showToast(data.message || (data.error && data.error.message) || 'Updated');
    if (data.success) {
      closeRejectModal();
      loadIncomingRequests();
      window.syncSidebarDots?.();
    }
  }

  function openRejectModal(id) {
    document.getElementById('reject-partnership-id').value = id;
    document.getElementById('reject-reason').value = '';
    const m = document.getElementById('reject-modal');
    m.classList.remove('hidden'); m.classList.add('flex');
  }

  function closeRejectModal() {
    const m = document.getElementById('reject-modal');
    m.classList.add('hidden'); m.classList.remove('flex');
  }

  function confirmReject() {
    const id = document.getElementById('reject-partnership-id').value;
    const reason = document.getElementById('reject-reason').value.trim();
    if (reason.length < 3) {
      if (window.showToast) window.showToast('Please enter a reason (min 3 characters).');
      return;
    }
    respondReq(id, 'reject', reason);
  }

  async function setPartnerStatus(id, status) {
    const reason = prompt(`Optional reason to ${status === 'paused' ? 'pause' : 'end'} this partnership:`) || '';
    const res = await fetch(`/api/partnerships/${id}/status`, {
      method: 'PUT',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ status, reason })
    });
    const data = await res.json();
    if (window.showToast) window.showToast(data.message || 'Updated');
    loadIncomingRequests();
    window.syncSidebarDots?.();
  }
</script>
@endsection
