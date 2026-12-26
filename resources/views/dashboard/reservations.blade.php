@extends('layouts.dashboard')

@section('title', 'Table Reservations & Waitlist — Vyora')
@section('page_title', 'Reservations & Waitlist')

@section('dashboard_content')
<div class="space-y-6 max-w-5xl">
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h2 class="font-serif text-lg font-bold">New Table Reservation</h2>
    <form onsubmit="createRes(event)" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
      <input type="text" id="rs-name" required placeholder="Guest name" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="text" id="rs-phone" required placeholder="Phone number" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" min="1" id="rs-size" value="2" required placeholder="Guests" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="date" id="rs-date" required class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="time" id="rs-slot" required value="19:30" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="text" id="rs-pref" placeholder="Zone / preference (e.g. Outdoor)" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="text" id="rs-occasion" placeholder="Occasion (Birthday, etc.)" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <button type="submit" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">+ Book Table</button>
    </form>
  </div>

  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] overflow-x-auto">
    <table class="w-full text-left text-xs min-w-[680px]">
      <thead class="bg-[var(--bg-base)] border-b border-[var(--border)] text-[var(--text-muted)] uppercase text-[10px]">
        <tr><th class="p-3">Date &amp; Time</th><th class="p-3">Guest</th><th class="p-3">Party</th><th class="p-3">Preference</th><th class="p-3">Status</th><th class="p-3">Actions</th></tr>
      </thead>
      <tbody id="rs-tbody" class="divide-y divide-[var(--border)]"></tbody>
    </table>
  </div>

  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h2 class="font-serif text-lg font-bold">Live Waitlist</h2>
    <form onsubmit="addWaitlist(event)" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
      <input type="text" id="wl-name" required placeholder="Guest name" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" min="1" id="wl-size" value="2" required placeholder="Party size" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" min="5" id="wl-wait" value="15" placeholder="Est. wait (min)" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <button type="submit" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] border border-[var(--accent)] text-[var(--accent)] text-xs font-bold cursor-pointer">+ Add Waitlist</button>
    </form>
    <div id="wl-list" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs"></div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('rs-date').value = new Date().toISOString().slice(0, 10);
    loadRes();
  });
  async function loadRes() {
    const res = await fetch('/api/reservations', { headers: window.getAuthHeader() });
    const json = await res.json();
    if (!json.success) return;
    const rows = json.data.reservations || [];
    document.getElementById('rs-tbody').innerHTML = rows.length === 0
      ? '<tr><td colspan="6" class="p-6 text-center text-[var(--text-muted)]">No reservations yet.</td></tr>'
      : rows.map(r => `<tr><td class="p-3 font-mono">${String(r.reservation_date).slice(0,10)} ${r.time_slot}</td><td class="p-3 font-bold">${r.guest_name}<div class="text-[10px] font-normal text-[var(--text-muted)]">${r.guest_phone}</div></td><td class="p-3">${r.party_size} pax</td><td class="p-3">${r.table_preference || 'Any'}</td><td class="p-3 uppercase text-[10px] font-bold">${r.status}</td><td class="p-3 flex gap-1"><button onclick="setResStatus('${r.id}','seated')" class="px-2 py-1 rounded bg-emerald-600 text-white text-[10px] cursor-pointer">Seat</button><button onclick="setResStatus('${r.id}','cancelled')" class="px-2 py-1 rounded border border-rose-200 text-rose-600 text-[10px] cursor-pointer">Cancel</button></td></tr>`).join('');
    const wl = json.data.waitlist || [];
    document.getElementById('wl-list').innerHTML = wl.map(w => `<div class="p-3 rounded-[var(--radius-md)] border border-[var(--border)] flex justify-between items-center"><div><strong>${w.guest_name}</strong><div class="text-[10px] text-[var(--text-muted)]">${w.party_size} pax • ~${w.estimated_wait_minutes} min</div></div><button onclick="setWl('${w.id}','seated')" class="px-2 py-1 rounded bg-emerald-600 text-white text-[10px] cursor-pointer">Seat</button></div>`).join('');
  }
  async function createRes(e) {
    e.preventDefault();
    const res = await fetch('/api/reservations', { method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ guest_name: document.getElementById('rs-name').value.trim(), guest_phone: document.getElementById('rs-phone').value.trim(), party_size: parseInt(document.getElementById('rs-size').value, 10), reservation_date: document.getElementById('rs-date').value, time_slot: document.getElementById('rs-slot').value, table_preference: document.getElementById('rs-pref').value.trim() || null, occasion: document.getElementById('rs-occasion').value.trim() || null }) });
    const d = await res.json(); if (window.showToast) window.showToast(d.message || (d.error && d.error.message) || 'Saved'); if (d.success) { e.target.reset(); loadRes(); }
  }
  async function setResStatus(id, status) { await fetch(`/api/reservations/${id}/status`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) }); loadRes(); }
  async function addWaitlist(e) { e.preventDefault(); await fetch('/api/waitlist', { method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ guest_name: document.getElementById('wl-name').value.trim(), party_size: parseInt(document.getElementById('wl-size').value, 10), estimated_wait_minutes: parseInt(document.getElementById('wl-wait').value, 10) }) }); e.target.reset(); loadRes(); }
  async function setWl(id, status) { await fetch(`/api/waitlist/${id}`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) }); loadRes(); }
</script>
@endsection
