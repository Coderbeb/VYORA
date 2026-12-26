@extends('layouts.dashboard')

@section('title', 'Day-End Cash Closing — Vyora')
@section('page_title', 'Day-End Cash Reconciliation')

@section('dashboard_content')
<div class="space-y-6 max-w-4xl">
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
      <h2 class="font-serif text-lg font-bold">Cash Drawer Closing</h2>
      <p class="text-xs text-[var(--text-secondary)]">Compare expected cash sales against physically counted cash.</p>
    </div>
    <input type="date" id="recon-date" onchange="loadRecon()" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
  </div>

  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
      <div class="text-[10px] font-bold uppercase text-[var(--text-muted)]">Expected Cash</div>
      <div id="rc-exp-cash" class="font-serif text-xl font-bold mt-1">₹0.00</div>
    </div>
    <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
      <div class="text-[10px] font-bold uppercase text-[var(--text-muted)]">Online / UPI</div>
      <div id="rc-online" class="font-serif text-xl font-bold mt-1">₹0.00</div>
    </div>
    <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
      <div class="text-[10px] font-bold uppercase text-[var(--text-muted)]">Tips</div>
      <div id="rc-tips" class="font-serif text-xl font-bold mt-1">₹0.00</div>
    </div>
    <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
      <div class="text-[10px] font-bold uppercase text-[var(--text-muted)]">Discounts</div>
      <div id="rc-discounts" class="font-serif text-xl font-bold mt-1">₹0.00</div>
    </div>
  </div>

  <form onsubmit="saveRecon(event)" class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs font-semibold mb-1">Opening Float (₹)</label>
        <input type="number" step="0.01" min="0" id="rc-float" value="0" class="w-full px-3 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1">Physical Counted Cash (₹) *</label>
        <input type="number" step="0.01" min="0" id="rc-counted" required class="w-full px-3 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      </div>
    </div>
    <textarea id="rc-notes" rows="2" placeholder="Notes on any variance..." class="w-full px-3 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]"></textarea>
    <button type="submit" class="px-5 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">Close &amp; Save Reconciliation</button>
  </form>

  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] overflow-x-auto">
    <table class="w-full text-left text-xs min-w-[600px]">
      <thead class="bg-[var(--bg-base)] border-b border-[var(--border)] text-[var(--text-muted)] uppercase text-[10px]">
        <tr><th class="p-3">Date</th><th class="p-3">Float</th><th class="p-3">Expected</th><th class="p-3">Counted</th><th class="p-3">Variance</th><th class="p-3">Bills</th></tr>
      </thead>
      <tbody id="rc-history" class="divide-y divide-[var(--border)]"></tbody>
    </table>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('recon-date').value = new Date().toISOString().slice(0, 10);
    loadRecon();
  });

  async function loadRecon() {
    const d = document.getElementById('recon-date').value;
    const res = await fetch('/api/cash-reconciliation?date=' + encodeURIComponent(d), { headers: window.getAuthHeader() });
    const data = await res.json();
    if (!data.success) return;
    const s = data.data.liveSummary;
    document.getElementById('rc-exp-cash').textContent = '₹' + Number(s.expectedCash).toFixed(2);
    document.getElementById('rc-online').textContent = '₹' + Number(s.totalOnline).toFixed(2);
    document.getElementById('rc-tips').textContent = '₹' + Number(s.totalTips).toFixed(2);
    document.getElementById('rc-discounts').textContent = '₹' + Number(s.totalDiscounts).toFixed(2);
    if (data.data.reconciliation) {
      document.getElementById('rc-float').value = data.data.reconciliation.opening_float;
      document.getElementById('rc-counted').value = data.data.reconciliation.counted_cash;
      document.getElementById('rc-notes').value = data.data.reconciliation.notes || '';
    }
    const hist = data.data.history || [];
    document.getElementById('rc-history').innerHTML = hist.length === 0
      ? '<tr><td colspan="6" class="p-6 text-center text-[var(--text-muted)]">No closed reconciliations yet.</td></tr>'
      : hist.map(h => `
        <tr>
          <td class="p-3 font-mono">${String(h.business_date).slice(0,10)}</td>
          <td class="p-3">₹${Number(h.opening_float).toFixed(2)}</td>
          <td class="p-3">₹${Number(h.expected_cash).toFixed(2)}</td>
          <td class="p-3 font-bold">₹${Number(h.counted_cash).toFixed(2)}</td>
          <td class="p-3 font-bold ${Number(h.variance) < 0 ? 'text-rose-600' : 'text-emerald-700'}">₹${Number(h.variance).toFixed(2)}</td>
          <td class="p-3">${h.bills_count}</td>
        </tr>
      `).join('');
  }

  async function saveRecon(e) {
    e.preventDefault();
    const res = await fetch('/api/cash-reconciliation', {
      method: 'POST',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({
        business_date: document.getElementById('recon-date').value,
        opening_float: parseFloat(document.getElementById('rc-float').value || '0'),
        counted_cash: parseFloat(document.getElementById('rc-counted').value),
        notes: document.getElementById('rc-notes').value.trim() || null,
      })
    });
    const data = await res.json();
    if (window.showToast) window.showToast(data.message || 'Saved');
    loadRecon();
  }
</script>
@endsection
