@extends('layouts.dashboard')
@section('title', 'Attendance & Leave — Vyora')
@section('page_title', 'Staff Attendance & Leave')
@section('dashboard_content')
<div class="space-y-6 max-w-5xl">
  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] p-5 space-y-3">
    <h2 class="font-serif text-lg font-bold">Recent Attendance</h2>
    <div id="hr-att" class="text-xs space-y-2">Loading...</div>
  </div>
  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] p-5 space-y-3">
    <h2 class="font-serif text-lg font-bold">Leave Requests</h2>
    <div id="hr-leaves" class="text-xs space-y-2">Loading...</div>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', loadHr);
  async function loadHr() {
    const r = await fetch('/api/staff-hr', { headers: window.getAuthHeader() });
    const d = await r.json();
    const att = (d.data && d.data.attendance) || [];
    const lv = (d.data && d.data.leaves) || [];
    document.getElementById('hr-att').innerHTML = att.length === 0 ? '<p class="text-[var(--text-muted)]">No attendance logs yet.</p>' : att.map(a => `<div class="p-3 rounded border border-[var(--border)] flex justify-between"><span>${a.work_date}</span><strong class="uppercase">${a.status}</strong></div>`).join('');
    document.getElementById('hr-leaves').innerHTML = lv.length === 0 ? '<p class="text-[var(--text-muted)]">No leave requests.</p>' : lv.map(l => `<div class="p-3 rounded border border-[var(--border)] flex justify-between items-center"><span>${l.leave_type} (${l.start_date} → ${l.end_date}) — <strong>${l.status}</strong></span>${l.status === 'pending' ? `<div class="flex gap-1"><button onclick="rev('${l.id}','approved')" class="px-2 py-1 bg-emerald-600 text-white rounded cursor-pointer">Approve</button><button onclick="rev('${l.id}','rejected')" class="px-2 py-1 border border-rose-200 text-rose-600 rounded cursor-pointer">Reject</button></div>` : ''}</div>`).join('');
  }
  async function rev(id, status) { await fetch(`/api/staff-hr/leave/${id}`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) }); loadHr(); }
</script>
@endsection
