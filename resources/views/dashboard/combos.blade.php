@extends('layouts.dashboard')

@section('title', 'Menus, Combos & Bulk Import — Vyora')
@section('page_title', 'Menus, Combos & CSV Import')

@section('dashboard_content')
<div class="space-y-6 max-w-5xl">
  <!-- Menus (Breakfast / Lunch / Dinner / Room Service) -->
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-4">
    <h2 class="font-serif text-lg font-bold">Scheduled Menus</h2>
    <form onsubmit="createMenu(event)" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
      <input type="text" id="mn-name" required placeholder="e.g. Breakfast Menu" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="time" id="mn-from" placeholder="From" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="time" id="mn-until" placeholder="Until" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <button type="submit" class="px-4 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">+ Add Menu</button>
    </form>
    <div id="menus-list" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs"></div>
  </div>

  <!-- Combo / Meal Deal Builder -->
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-4">
    <h2 class="font-serif text-lg font-bold">Combo &amp; Meal Deals</h2>
    <form onsubmit="createCombo(event)" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <input type="text" id="cb-name" required placeholder="Combo name (e.g. Family Feast)" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" step="0.01" min="0" id="cb-price" required placeholder="Combo price (₹)" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <select id="cb-items" multiple required class="px-3 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] min-h-[44px]"></select>
      <input type="text" id="cb-desc" placeholder="Short description (optional)" class="sm:col-span-2 px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <button type="submit" class="px-4 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">+ Save Combo</button>
    </form>
    <div id="combos-list" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs"></div>
  </div>

  <!-- CSV Bulk Import -->
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h2 class="font-serif text-lg font-bold">Bulk Menu Import (CSV)</h2>
    <p class="text-xs text-[var(--text-secondary)]">Columns: <code>name,price,category,is_veg,prep_time,description,kitchen_station</code></p>
    <textarea id="csv-paste" rows="4" placeholder="name,price,category,is_veg,prep_time,description,kitchen_station&#10;Butter Naan,60,Breads,true,10,Fresh tandoori naan,tandoor" class="w-full px-3 py-2 font-mono text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]"></textarea>
    <button onclick="importCsv()" class="px-5 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">Import Dishes</button>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => { loadMenus(); loadCombos(); loadItemsForCombo(); });

  async function loadMenus() {
    const res = await fetch('/api/menus', { headers: window.getAuthHeader() });
    const data = await res.json();
    const el = document.getElementById('menus-list');
    el.innerHTML = (data.data || []).length === 0
      ? '<p class="text-[var(--text-muted)]">No scheduled menus yet.</p>'
      : data.data.map(m => `<div class="p-3 rounded-[var(--radius-md)] border border-[var(--border)] flex justify-between items-center"><div><div class="font-bold">${m.name}</div><div class="text-[11px] text-[var(--text-muted)]">${m.available_from || 'All day'} – ${m.available_until || ''}</div></div><button onclick="delMenu('${m.id}')" class="text-rose-600 text-[11px] font-bold cursor-pointer">Delete</button></div>`).join('');
  }

  async function createMenu(e) {
    e.preventDefault();
    const res = await fetch('/api/menus', {
      method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ name: document.getElementById('mn-name').value.trim(), available_from: document.getElementById('mn-from').value || null, available_until: document.getElementById('mn-until').value || null })
    });
    const d = await res.json();
    if (window.showToast) window.showToast(d.message || 'Done');
    e.target.reset(); loadMenus();
  }

  async function delMenu(id) { await fetch('/api/menus/' + id, { method: 'DELETE', headers: window.getAuthHeader() }); loadMenus(); }

  async function loadItemsForCombo() {
    const res = await fetch('/api/menu', { headers: window.getAuthHeader() });
    const data = await res.json();
    const sel = document.getElementById('cb-items');
    sel.innerHTML = (data.data || []).map(i => `<option value="${i.id}">${i.name} (₹${i.price})</option>`).join('');
  }

  async function loadCombos() {
    const res = await fetch('/api/combos', { headers: window.getAuthHeader() });
    const data = await res.json();
    const el = document.getElementById('combos-list');
    el.innerHTML = (data.data || []).length === 0
      ? '<p class="text-[var(--text-muted)]">No combos created yet.</p>'
      : data.data.map(c => `<div class="p-3 rounded-[var(--radius-md)] border border-[var(--border)] space-y-1"><div class="flex justify-between"><strong>${c.name}</strong><button onclick="delCombo('${c.id}')" class="text-rose-600 text-[11px] font-bold cursor-pointer">Delete</button></div><div class="font-bold text-[var(--accent)]">₹${c.combo_price} <span class="line-through text-[var(--text-muted)] font-normal">₹${c.original_price}</span></div></div>`).join('');
  }

  async function createCombo(e) {
    e.preventDefault();
    const selected = Array.from(document.getElementById('cb-items').selectedOptions).map(o => ({ menu_item_id: o.value, quantity: 1 }));
    const res = await fetch('/api/combos', {
      method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ name: document.getElementById('cb-name').value.trim(), combo_price: parseFloat(document.getElementById('cb-price').value), description: document.getElementById('cb-desc').value.trim() || null, items: selected })
    });
    const d = await res.json();
    if (window.showToast) window.showToast(d.message || 'Done');
    e.target.reset(); loadCombos();
  }

  async function delCombo(id) { await fetch('/api/combos/' + id, { method: 'DELETE', headers: window.getAuthHeader() }); loadCombos(); }

  async function importCsv() {
    const csv = document.getElementById('csv-paste').value.trim();
    const res = await fetch('/api/menu/bulk-import', {
      method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ csv })
    });
    const d = await res.json();
    if (window.showToast) window.showToast(d.message || (d.error && d.error.message) || 'Done');
    if (d.success) { document.getElementById('csv-paste').value = ''; loadItemsForCombo(); }
  }
</script>
@endsection
