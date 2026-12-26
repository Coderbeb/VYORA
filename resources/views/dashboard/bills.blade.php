@extends('layouts.dashboard')

@section('title', 'Bills & Invoices — Vyora')
@section('page_title', 'Bills & Invoice History')

@section('dashboard_content')
<div class="space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div class="flex flex-wrap items-center gap-2">
      <select id="bill-filter-type" onchange="loadBills()" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
        <option value="">All Types</option>
        <option value="dine_in">Dine-In</option>
        <option value="room_folio">Room Folio</option>
        <option value="takeaway">Takeaway</option>
      </select>
      <select id="bill-filter-status" onchange="loadBills()" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
        <option value="">All Statuses</option>
        <option value="paid">Paid</option>
        <option value="partially_paid">Partially Paid</option>
        <option value="unpaid">Unpaid</option>
      </select>
      <input type="date" id="bill-filter-date" onchange="loadBills()" class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
    </div>
    <button onclick="loadBills()" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-bold cursor-pointer">Refresh</button>
  </div>

  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] overflow-x-auto">
    <table class="w-full text-left text-xs min-w-[740px]">
      <thead class="bg-[var(--bg-base)] border-b border-[var(--border)] text-[var(--text-muted)] uppercase text-[10px]">
        <tr>
          <th class="p-3">Bill #</th>
          <th class="p-3">Type</th>
          <th class="p-3">Subtotal</th>
          <th class="p-3">Discount</th>
          <th class="p-3">Tax</th>
          <th class="p-3">Grand Total</th>
          <th class="p-3">Status</th>
          <th class="p-3">Method</th>
          <th class="p-3">Actions</th>
        </tr>
      </thead>
      <tbody id="bills-tbody" class="divide-y divide-[var(--border)]">
        <tr><td colspan="9" class="p-8 text-center text-[var(--text-muted)]">Loading bills...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Email Receipt Modal -->
<div id="email-bill-modal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] w-full max-w-md p-6 space-y-4">
    <h3 class="font-serif text-lg font-bold">Email Digital Receipt</h3>
    <input type="hidden" id="email-bill-id">
    <input type="email" id="email-bill-to" required placeholder="guest@example.com" class="w-full px-3 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
    <div class="flex justify-end gap-2">
      <button onclick="document.getElementById('email-bill-modal').classList.add('hidden');document.getElementById('email-bill-modal').classList.remove('flex')" class="px-4 py-2 text-xs font-semibold rounded-[var(--radius-sm)] border border-[var(--border)]">Cancel</button>
      <button onclick="sendBillEmail()" class="px-4 py-2 text-xs font-bold rounded-[var(--radius-sm)] bg-[var(--accent)] text-white cursor-pointer">Send Email</button>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadBills);

  async function loadBills() {
    const params = new URLSearchParams();
    const type = document.getElementById('bill-filter-type').value;
    const status = document.getElementById('bill-filter-status').value;
    const date = document.getElementById('bill-filter-date').value;
    if (type) params.set('billType', type);
    if (status) params.set('paymentStatus', status);
    if (date) params.set('date', date);

    const res = await fetch('/api/bills?' + params.toString(), { headers: window.getAuthHeader() });
    const data = await res.json();
    const tbody = document.getElementById('bills-tbody');
    if (!data.success || !data.data || data.data.length === 0) {
      tbody.innerHTML = '<tr><td colspan="9" class="p-8 text-center text-[var(--text-muted)]">No bills found yet. Settle a table bill to generate one.</td></tr>';
      return;
    }

    tbody.innerHTML = data.data.map(b => `
      <tr>
        <td class="p-3 font-mono font-bold text-[var(--accent)]">${b.billNumber}</td>
        <td class="p-3 uppercase text-[10px] font-bold">${b.billType.replace('_', ' ')}</td>
        <td class="p-3">₹${Number(b.foodSubtotal + b.roomCharges + b.servicesSubtotal).toFixed(2)}</td>
        <td class="p-3 text-rose-600">${b.discountAmount > 0 ? '-₹' + Number(b.discountAmount).toFixed(2) : '—'}</td>
        <td class="p-3">₹${Number(b.totalTax).toFixed(2)}</td>
        <td class="p-3 font-bold">₹${Number(b.grandTotal).toFixed(2)}</td>
        <td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${b.paymentStatus === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}">${b.paymentStatus}</span></td>
        <td class="p-3 uppercase text-[10px]">${b.paymentMethod || '—'}</td>
        <td class="p-3">
          <button onclick="openEmailModal('${b.id}')" class="px-2.5 py-1 rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[11px] font-semibold cursor-pointer">Email</button>
        </td>
      </tr>
    `).join('');
  }

  function openEmailModal(id) {
    document.getElementById('email-bill-id').value = id;
    const modal = document.getElementById('email-bill-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }

  async function sendBillEmail() {
    const id = document.getElementById('email-bill-id').value;
    const email = document.getElementById('email-bill-to').value.trim();
    const res = await fetch(`/api/bills/${id}/email`, {
      method: 'POST',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ email })
    });
    const data = await res.json();
    if (window.showToast) window.showToast(data.message || (data.error && data.error.message) || 'Done');
    document.getElementById('email-bill-modal').classList.add('hidden');
    document.getElementById('email-bill-modal').classList.remove('flex');
    loadBills();
  }
</script>
@endsection
