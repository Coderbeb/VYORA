@extends('layouts.dashboard')

@section('title', 'Floor Plan Designer — Vyora')
@section('page_title', 'Visual Floor Plan & Table Transfer')

@section('dashboard_content')
<div class="space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div>
      <h2 class="font-serif text-lg font-bold">Drag Tables to Arrange Floor Layout</h2>
      <p class="text-xs text-[var(--text-secondary)]">Saving layout preserves all printed QR codes and active dining sessions.</p>
    </div>
    <button onclick="saveLayout()" class="px-5 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">Save Layout</button>
  </div>

  <div id="floor-canvas" class="relative w-full h-[460px] rounded-[var(--radius-xl)] bg-[var(--bg-base)] border-2 border-dashed border-[var(--border)] overflow-hidden"></div>

  <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] flex flex-wrap items-center gap-3">
    <strong class="text-xs">Transfer Active Table Session:</strong>
    <input type="number" min="1" id="tr-from" placeholder="From Table #" class="w-32 px-3 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)]">
    <input type="number" min="1" id="tr-to" placeholder="To Table #" class="w-32 px-3 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)]">
    <button onclick="transferTable()" class="px-4 py-2 text-xs font-bold rounded-[var(--radius-sm)] bg-[var(--accent)] text-white cursor-pointer">Transfer Orders</button>
  </div>
</div>

<script>
  let fpTables = [];
  document.addEventListener('DOMContentLoaded', loadFloorPlan);

  async function loadFloorPlan() {
    const res = await fetch('/api/floor-plan', { headers: window.getAuthHeader() });
    const data = await res.json();
    if (!data.success) return;
    fpTables = data.data.tables || [];
    const canvas = document.getElementById('floor-canvas');
    canvas.innerHTML = '';
    fpTables.forEach((t, idx) => {
      const el = document.createElement('div');
      const x = t.position_x || ((idx % 5) * 140 + 24);
      const y = t.position_y || (Math.floor(idx / 5) * 110 + 24);
      t.position_x = x; t.position_y = y;
      el.className = 'absolute w-24 h-20 rounded-xl bg-[var(--bg-surface)] border-2 border-[var(--accent)] shadow-sm flex flex-col items-center justify-center cursor-move select-none text-xs font-bold';
      el.style.left = x + 'px'; el.style.top = y + 'px';
      el.innerHTML = `<span>T${t.table_number}</span><span class="text-[10px] font-normal text-[var(--text-muted)]">${t.seating_capacity || 4} seats</span>`;
      let dragging = false, offX = 0, offY = 0;
      el.onpointerdown = (e) => { dragging = true; offX = e.clientX - el.offsetLeft; offY = e.clientY - el.offsetTop; el.setPointerCapture(e.pointerId); };
      el.onpointermove = (e) => { if (!dragging) return; const nx = Math.max(0, Math.min(canvas.clientWidth - 96, e.clientX - offX)); const ny = Math.max(0, Math.min(canvas.clientHeight - 80, e.clientY - offY)); el.style.left = nx + 'px'; el.style.top = ny + 'px'; t.position_x = Math.round(nx); t.position_y = Math.round(ny); };
      el.onpointerup = () => { dragging = false; };
      canvas.appendChild(el);
    });
  }

  async function saveLayout() {
    const res = await fetch('/api/floor-plan/positions', { method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ tables: fpTables.map(t => ({ id: t.id, position_x: t.position_x, position_y: t.position_y })) }) });
    const d = await res.json(); if (window.showToast) window.showToast(d.message || 'Saved');
  }

  async function transferTable() {
    const fromTableNumber = parseInt(document.getElementById('tr-from').value, 10);
    const toTableNumber = parseInt(document.getElementById('tr-to').value, 10);
    const res = await fetch('/api/floor-plan/transfer', { method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ fromTableNumber, toTableNumber }) });
    const d = await res.json(); if (window.showToast) window.showToast(d.message || (d.error && d.error.message) || 'Done');
  }
</script>
@endsection
