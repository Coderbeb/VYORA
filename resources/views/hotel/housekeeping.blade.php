@extends('layouts.dashboard')

@section('title', 'Housekeeping Tasks — Vyora')
@section('page_title', 'Housekeeping Board & Checklists')

@section('dashboard_content')
<div class="space-y-5">
  <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div>
      <h2 class="font-serif text-lg font-bold">Room Turnover &amp; Checklists</h2>
      <p class="text-xs text-[var(--text-secondary)]">Checkout automatically creates a high-priority cleaning task.</p>
    </div>
    <button onclick="loadTasks()" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] border border-[var(--border)] text-xs font-bold cursor-pointer">Refresh</button>
  </div>
  <div id="hk-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadTasks);
  async function loadTasks() {
    const res = await fetch('/api/hotel/housekeeping-tasks', { headers: window.getAuthHeader() });
    const data = await res.json();
    const grid = document.getElementById('hk-grid');
    const items = data.data || [];
    if (!items.length) {
      grid.innerHTML = '<div class="col-span-full p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">No housekeeping tasks pending. Checking out a guest creates one automatically.</div>';
      return;
    }
    grid.innerHTML = items.map(t => `
      <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3 text-xs">
        <div class="flex justify-between items-start">
          <div><strong class="text-sm">Room #${t.room ? t.room.room_number : '—'}</strong><div class="text-[10px] uppercase text-[var(--text-muted)]">${t.task_type.replaceAll('_',' ')}</div></div>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${t.priority === 'urgent' || t.priority === 'high' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600'}">${t.status}</span>
        </div>
        <ul class="space-y-1">${(t.checklist || []).map((c, idx) => `<li class="flex items-center gap-2"><input type="checkbox" ${c.done ? 'checked' : ''} onchange="toggleCheck('${t.id}', ${idx}, this.checked)"> <span>${c.task}</span></li>`).join('')}</ul>
        <div class="flex gap-2">
          ${t.status !== 'completed' && t.status !== 'verified' ? `<button onclick="setHk('${t.id}','completed')" class="flex-1 py-2 min-h-[40px] rounded bg-emerald-600 text-white font-bold cursor-pointer">Mark Clean</button>` : ''}
          ${t.status === 'completed' ? `<button onclick="setHk('${t.id}','verified')" class="flex-1 py-2 min-h-[40px] rounded bg-[var(--accent)] text-white font-bold cursor-pointer">Inspector Verify</button>` : ''}
        </div>
      </div>`).join('');
  }
  async function setHk(id, status) {
    await fetch(`/api/hotel/housekeeping-tasks/${id}`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) });
    loadTasks();
  }
  async function toggleCheck(id, idx, done) {
    const res = await fetch('/api/hotel/housekeeping-tasks', { headers: window.getAuthHeader() });
    const d = await res.json();
    const task = (d.data || []).find(x => x.id === id);
    if (!task) return;
    const cl = task.checklist || [];
    if (cl[idx]) cl[idx].done = done;
    await fetch(`/api/hotel/housekeeping-tasks/${id}`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ checklist: cl }) });
  }
</script>
@endsection
