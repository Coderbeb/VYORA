@extends('layouts.dashboard')
@section('title', 'Inventory & Stock — Vyora')
@section('page_title', 'Inventory, Vendors & Wastage')
@section('dashboard_content')
<div class="space-y-6 max-w-5xl">
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-3">
    <h2 class="font-serif text-lg font-bold">Add Raw Material / Amenity Stock</h2>
    <form onsubmit="addIng(event)" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
      <input id="in-name" required placeholder="Name (e.g. Chicken)" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input id="in-unit" required value="kg" placeholder="Unit" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input id="in-qty" type="number" step="0.01" required placeholder="Current stock" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input id="in-min" type="number" step="0.01" value="5" placeholder="Min alert" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <button type="submit" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">+ Add</button>
    </form>
  </div>
  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] overflow-x-auto">
    <table class="w-full text-left text-xs min-w-[600px]">
      <thead class="bg-[var(--bg-base)] border-b border-[var(--border)] text-[10px] uppercase text-[var(--text-muted)]">
        <tr><th class="p-3">Item</th><th class="p-3">Category</th><th class="p-3">Stock</th><th class="p-3">Min</th><th class="p-3">Status</th></tr>
      </thead>
      <tbody id="inv-tbody" class="divide-y divide-[var(--border)]"></tbody>
    </table>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', loadInv);
  async function loadInv() {
    const r = await fetch('/api/inventory', { headers: window.getAuthHeader() });
    const d = await r.json();
    const list = (d.data && d.data.ingredients) || [];
    document.getElementById('inv-tbody').innerHTML = list.length === 0 ? '<tr><td colspan="5" class="p-8 text-center text-[var(--text-muted)]">No inventory items yet.</td></tr>'
      : list.map(i => `<tr><td class="p-3 font-bold">${i.name}</td><td class="p-3">${i.category}</td><td class="p-3 font-mono">${i.current_stock} ${i.unit}</td><td class="p-3 font-mono">${i.minimum_stock_level}</td><td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${Number(i.current_stock) <= Number(i.minimum_stock_level) ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'}">${Number(i.current_stock) <= Number(i.minimum_stock_level) ? 'LOW' : 'OK'}</span></td></tr>`).join('');
  }
  async function addIng(e) {
    e.preventDefault();
    await fetch('/api/inventory/ingredients', { method: 'POST', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ name: document.getElementById('in-name').value.trim(), unit: document.getElementById('in-unit').value.trim(), current_stock: parseFloat(document.getElementById('in-qty').value), minimum_stock_level: parseFloat(document.getElementById('in-min').value || '0') }) });
    e.target.reset(); loadInv();
  }
</script>
@endsection
