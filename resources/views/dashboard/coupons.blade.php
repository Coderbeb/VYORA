@extends('layouts.dashboard')

@section('title', 'Coupons & Discounts — Vyora')
@section('page_title', 'Coupons & Promo Codes')

@section('dashboard_content')
<div class="space-y-5 max-w-5xl">
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <h2 class="font-serif text-lg font-bold mb-3">Create New Coupon</h2>
    <form onsubmit="createCoupon(event)" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <input type="text" id="cp-code" required placeholder="Code (e.g. WELCOME10)" class="px-3 py-2.5 min-h-[44px] text-xs uppercase bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <select id="cp-type" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
        <option value="percent">Percentage (%)</option>
        <option value="flat">Flat Amount (₹)</option>
      </select>
      <input type="number" step="0.01" min="0.01" id="cp-value" required placeholder="Value" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" step="0.01" min="0" id="cp-min" placeholder="Min order (₹)" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" step="0.01" min="0" id="cp-cap" placeholder="Max discount cap (₹)" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="number" min="1" id="cp-limit" placeholder="Total usage limit" class="px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <input type="text" id="cp-desc" placeholder="Description (optional)" class="sm:col-span-2 px-3 py-2.5 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)]">
      <button type="submit" class="px-4 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] text-white text-xs font-bold cursor-pointer">+ Create Coupon</button>
    </form>
  </div>

  <div id="coupons-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <div class="col-span-full p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">Loading coupons...</div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadCoupons);

  async function loadCoupons() {
    const res = await fetch('/api/coupons', { headers: window.getAuthHeader() });
    const data = await res.json();
    const grid = document.getElementById('coupons-grid');
    if (!data.success || !data.data || data.data.length === 0) {
      grid.innerHTML = '<div class="col-span-full p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">No coupons created yet.</div>';
      return;
    }
    grid.innerHTML = data.data.map(c => `
      <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] space-y-2">
        <div class="flex items-center justify-between">
          <span class="font-mono font-extrabold text-sm text-[var(--accent)]">${c.code}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${c.isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}">${c.isActive ? 'Active' : 'Paused'}</span>
        </div>
        <div class="text-sm font-bold">${c.discountType === 'percent' ? c.discountValue + '% OFF' : '₹' + c.discountValue + ' OFF'}</div>
        <p class="text-[11px] text-[var(--text-secondary)]">Min: ₹${c.minOrderValue}${c.maxDiscountAmount ? ' • Cap: ₹' + c.maxDiscountAmount : ''} • Used: ${c.usedCount}${c.usageLimit ? '/' + c.usageLimit : ''}</p>
        <div class="flex gap-2 pt-2">
          <button onclick="toggleCoupon('${c.id}', ${!c.isActive})" class="flex-1 py-1.5 text-[11px] font-bold rounded-[var(--radius-sm)] border border-[var(--border)] cursor-pointer">${c.isActive ? 'Pause' : 'Activate'}</button>
          <button onclick="deleteCoupon('${c.id}')" class="px-3 py-1.5 text-[11px] font-bold rounded-[var(--radius-sm)] text-rose-600 border border-rose-200 cursor-pointer">Delete</button>
        </div>
      </div>
    `).join('');
  }

  async function createCoupon(e) {
    e.preventDefault();
    const payload = {
      code: document.getElementById('cp-code').value.trim(),
      discount_type: document.getElementById('cp-type').value,
      discount_value: parseFloat(document.getElementById('cp-value').value),
      min_order_value: parseFloat(document.getElementById('cp-min').value || '0'),
      max_discount_amount: document.getElementById('cp-cap').value ? parseFloat(document.getElementById('cp-cap').value) : null,
      usage_limit: document.getElementById('cp-limit').value ? parseInt(document.getElementById('cp-limit').value, 10) : null,
      description: document.getElementById('cp-desc').value.trim() || null,
    };
    const res = await fetch('/api/coupons', {
      method: 'POST',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (window.showToast) window.showToast(data.message || (data.error && data.error.message) || 'Saved');
    if (data.success) { e.target.reset(); loadCoupons(); }
  }

  async function toggleCoupon(id, isActive) {
    await fetch(`/api/coupons/${id}`, {
      method: 'PUT',
      headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ is_active: isActive })
    });
    loadCoupons();
  }

  async function deleteCoupon(id) {
    await fetch(`/api/coupons/${id}`, { method: 'DELETE', headers: window.getAuthHeader() });
    loadCoupons();
  }
</script>
@endsection
