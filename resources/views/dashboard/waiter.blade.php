@extends('layouts.dashboard')

@section('title', 'Waiter Station — Vyora')
@section('page_title', 'Mobile Waiter Dashboard')

@section('dashboard_content')
<div class="space-y-5 max-w-4xl">
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" id="waiter-tables-grid"></div>
  <div class="p-4 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h3 class="font-serif text-base font-bold">Ready for Table Delivery</h3>
    <div id="waiter-ready-list" class="space-y-2 text-xs"></div>
  </div>
  <div class="p-4 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h3 class="font-serif text-base font-bold">Active Table Calls &amp; Bill Requests</h3>
    <div id="waiter-calls-list" class="space-y-2 text-xs"></div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadWaiter);
  async function loadWaiter() {
    const [bRes, oRes, cRes] = await Promise.all([
      fetch('/api/billing', { headers: window.getAuthHeader() }),
      fetch('/api/orders?status=ready', { headers: window.getAuthHeader() }),
      fetch('/api/service-requests?status=pending,acknowledged', { headers: window.getAuthHeader() }),
    ]);
    const b = await bRes.json(), o = await oRes.json(), c = await cRes.json();
    document.getElementById('waiter-tables-grid').innerHTML = (b.data || []).map(t => `<div class="p-3 rounded-[var(--radius-lg)] border ${t.status === 'idle' ? 'border-[var(--border)] bg-[var(--bg-surface)]' : 'border-[var(--accent)] bg-[var(--accent-glow)]'} text-center"><div class="font-bold text-sm">Table #${t.tableNumber}</div><div class="text-[10px] uppercase mt-0.5">${t.status === 'idle' ? 'Available' : 'Active'}</div></div>`).join('');
    document.getElementById('waiter-ready-list').innerHTML = (o.data || []).length === 0 ? '<p class="text-[var(--text-muted)]">No orders waiting at the kitchen pass.</p>' : (o.data || []).map(x => `<div class="p-3 rounded border border-[var(--border)] flex justify-between items-center"><strong>Table #${x.tableNumber} • ${(x.items || []).length} items</strong><button onclick="markServed('${x.id}')" class="px-3 py-1.5 min-h-[40px] rounded bg-emerald-600 text-white font-bold cursor-pointer">Mark Served</button></div>`).join('');
    document.getElementById('waiter-calls-list').innerHTML = (c.data || []).length === 0 ? '<p class="text-[var(--text-muted)]">No active waiter calls.</p>' : (c.data || []).map(r => `<div class="p-3 rounded border border-amber-200 bg-amber-50 flex justify-between items-center"><strong>Table #${r.tableNumber} — ${r.type.toUpperCase()}</strong><button onclick="doneCall('${r.id}')" class="px-3 py-1.5 min-h-[40px] rounded bg-amber-600 text-white font-bold cursor-pointer">Done</button></div>`).join('');
  }
  async function markServed(id) { await fetch(`/api/orders/${id}`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ status: 'completed' }) }); loadWaiter(); }
  async function doneCall(id) { await fetch(`/api/service-requests/${id}`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ status: 'completed' }) }); loadWaiter(); }
</script>
@endsection
