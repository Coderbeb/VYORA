@extends('layouts.dashboard')

@section('title', 'Setup Wizard — Vyora')
@section('page_title', 'Property Setup Wizard')

@section('dashboard_content')
<div class="max-w-3xl space-y-6">
  <div class="p-6 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm space-y-2">
    <h2 class="font-serif text-2xl font-bold text-[var(--text-primary)]">Welcome to Vyora, {{ $owner->restaurant_name }}</h2>
    <p class="text-xs text-[var(--text-secondary)]">Complete these quick steps to make your venue ready for live QR ordering and operations.</p>
  </div>

  <div class="space-y-3">
    <a href="/dashboard/settings" class="flex items-center justify-between p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] hover:border-[var(--accent)] transition min-h-[64px]">
      <div>
        <h3 class="text-sm font-bold text-[var(--text-primary)]">1. Complete Property Profile &amp; Location</h3>
        <p class="text-xs text-[var(--text-secondary)]">Logo, GSTIN/FSSAI, tax rate, operating hours, and Google Maps link.</p>
      </div>
      <i data-lucide="chevron-right" class="w-4 h-4 text-[var(--text-muted)]"></i>
    </a>

    @if(in_array($owner->business_type, ['HOTEL', 'BOTH']))
    <a href="/dashboard/hotel/rooms" class="flex items-center justify-between p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] hover:border-[var(--accent)] transition min-h-[64px]">
      <div>
        <h3 class="text-sm font-bold text-[var(--text-primary)]">2. Configure Rooms &amp; Room Types</h3>
        <p class="text-xs text-[var(--text-secondary)]">Set up floors, room categories, pricing, and signed Room QR codes.</p>
      </div>
      <i data-lucide="chevron-right" class="w-4 h-4 text-[var(--text-muted)]"></i>
    </a>
    @endif

    @if(in_array($owner->business_type, ['RESTAURANT', 'BOTH']))
    <a href="/dashboard/tables" class="flex items-center justify-between p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] hover:border-[var(--accent)] transition min-h-[64px]">
      <div>
        <h3 class="text-sm font-bold text-[var(--text-primary)]">{{ $owner->business_type === 'BOTH' ? '3.' : '2.' }} Set Up Tables &amp; Download QR Codes</h3>
        <p class="text-xs text-[var(--text-secondary)]">Print high-resolution PNG or SVG QR codes for your dining tables.</p>
      </div>
      <i data-lucide="chevron-right" class="w-4 h-4 text-[var(--text-muted)]"></i>
    </a>
    @endif

    <a href="/dashboard/menu" class="flex items-center justify-between p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] hover:border-[var(--accent)] transition min-h-[64px]">
      <div>
        <h3 class="text-sm font-bold text-[var(--text-primary)]">Add Your Menu &amp; Categories</h3>
        <p class="text-xs text-[var(--text-secondary)]">Create categories, dishes, veg/non-veg flags, variants, and add-ons.</p>
      </div>
      <i data-lucide="chevron-right" class="w-4 h-4 text-[var(--text-muted)]"></i>
    </a>

    <a href="/dashboard/staff" class="flex items-center justify-between p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] hover:border-[var(--accent)] transition min-h-[64px]">
      <div>
        <h3 class="text-sm font-bold text-[var(--text-primary)]">Add Staff Accounts &amp; Roles</h3>
        <p class="text-xs text-[var(--text-secondary)]">Assign Chefs, Waiters, Cashiers, Front Desk, Housekeeping, or Accountants.</p>
      </div>
      <i data-lucide="chevron-right" class="w-4 h-4 text-[var(--text-muted)]"></i>
    </a>
  </div>

  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
      <h3 class="text-sm font-bold text-[var(--text-primary)]">Ready to go live?</h3>
      <p class="text-xs text-[var(--text-secondary)]">Mark setup complete and ensure your venue is open for guest QR orders.</p>
    </div>
    <button onclick="finishSetupWizard()" id="btn-finish-setup"
            class="px-5 py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white text-xs font-bold transition cursor-pointer shrink-0">
      Mark Setup Complete &amp; Go Live
    </button>
  </div>
</div>

<script>
  async function finishSetupWizard() {
    const btn = document.getElementById('btn-finish-setup');
    btn.disabled = true;
    btn.textContent = 'Saving...';
    try {
      const res = await fetch('/api/settings/setup-complete', {
        method: 'POST',
        headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' },
        body: JSON.stringify({ goLive: true })
      });
      const data = await res.json();
      if (data.success) {
        if (window.showToast) window.showToast('Setup complete! Your venue is live.');
        setTimeout(() => { window.location.href = '/dashboard'; }, 800);
      }
    } catch (e) {
      btn.disabled = false;
      btn.textContent = 'Mark Setup Complete & Go Live';
    }
  }
</script>
@endsection
