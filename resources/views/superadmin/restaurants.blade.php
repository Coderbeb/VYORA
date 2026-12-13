@extends('layouts.superadmin')

@section('title', 'Tenants & Properties — ' . \App\Models\PlatformSetting::get('platform_name', 'Vyora') . ' Admin')
@section('breadcrumb', 'Tenants & Properties')
@section('page_title', 'Tenant Fleet & Subscriptions')

@section('topbar_actions')
  <button type="button" onclick="exportTenantsCsv()" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold hidden sm:inline-flex items-center gap-1.5 min-h-[40px]">
    <i data-lucide="download" class="w-3.5 h-3.5 text-inkSecondary"></i>
    <span>Export CSV</span>
  </button>
  <button type="button" onclick="openOnboardModal()" class="btn-brand px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 min-h-[40px]">
    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
    <span>Onboard Tenant</span>
  </button>
@endsection

@push('styles')
<style>
  /* Modern Responsive Data Table (modern-web-guidance responsive-table) */
  .sa-table-wrapper {
    overflow: auto;
    max-inline-size: 100%;
    max-block-size: min(680px, 74vh);
    container-type: inline-size;
  }

  .sa-tenants-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
  }

  .sa-tenants-table thead {
    position: sticky;
    inset-block-start: 0;
    z-index: 3;
    background: #F6F9F7;
  }

  .sa-tenants-table thead th {
    border-bottom: 1px solid rgba(6, 40, 30, 0.10);
  }

  .sa-tenants-table tbody th[scope="row"] {
    position: sticky;
    inset-inline-start: 0;
    z-index: 2;
    background: #FFFFFF;
    text-align: left;
    font-weight: 500;
  }

  .sa-tenants-table tbody tr:hover th[scope="row"],
  .sa-tenants-table tbody tr:hover td {
    background-color: #F8FBFA;
  }

  .sa-tenants-table tbody td {
    border-bottom: 1px solid rgba(6, 40, 30, 0.06);
  }
  .sa-tenants-table tbody th[scope="row"] {
    border-bottom: 1px solid rgba(6, 40, 30, 0.06);
  }

  @container (width < 780px) {
    .sa-table-wrapper {
      max-block-size: none;
    }
    .sa-tenants-table,
    .sa-tenants-table thead,
    .sa-tenants-table tbody,
    .sa-tenants-table tr,
    .sa-tenants-table th,
    .sa-tenants-table td {
      display: block;
    }
    .sa-tenants-table thead {
      display: none;
    }
    .sa-tenants-table tbody tr {
      margin-block-end: 0.875rem;
      border: 1px solid rgba(6, 40, 30, 0.10);
      border-radius: 16px;
      background: #FFFFFF;
      overflow: hidden;
      box-shadow: 0 1px 2px rgba(6, 40, 30, 0.04);
    }
    .sa-tenants-table tbody th[scope="row"] {
      position: sticky;
      inset-block-start: 0;
      inset-inline-start: auto;
      z-index: 2;
      background: #F6F9F7;
      border-bottom: 1px solid rgba(6, 40, 30, 0.08);
      padding: 0.875rem 1rem;
    }
    .sa-tenants-table tbody td {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.75rem;
      padding: 0.65rem 1rem;
      text-align: right;
    }
    .sa-tenants-table tbody td[colspan] {
      display: block;
      text-align: center;
    }
    .sa-tenants-table tbody td::before {
      font-family: 'JetBrains Mono', monospace;
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: #647871;
      text-align: left;
      flex-shrink: 0;
    }
    .sa-tenants-table tbody td:nth-child(2)::before { content: var(--label-2) ": "; }
    .sa-tenants-table tbody td:nth-child(3)::before { content: var(--label-3) ": "; }
    .sa-tenants-table tbody td:nth-child(4)::before { content: var(--label-4) ": "; }
    .sa-tenants-table tbody td:nth-child(5)::before { content: var(--label-5) ": "; }
    .sa-tenants-table tbody td:nth-child(6)::before { content: var(--label-6) ": "; }
    .sa-tenants-table tbody td:nth-child(7)::before { content: var(--label-7) ": "; }
    .sa-tenants-table tbody td:nth-child(8)::before { content: var(--label-8) ": "; }
  }
</style>
@endpush

@section('superadmin_content')
<div class="space-y-5">
  <!-- 1. Fleet Summary Strip -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="ui-sheet rounded-2xl p-4 flex items-center justify-between">
      <div>
        <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Total Fleet</span>
        <p id="fleet-total" class="font-display text-xl font-extrabold text-ink mt-0.5 tabular-nums">0</p>
      </div>
      <span class="w-8 h-8 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center"><i data-lucide="building-2" class="w-4 h-4"></i></span>
    </div>
    <div class="ui-sheet rounded-2xl p-4 flex items-center justify-between">
      <div>
        <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Active Status</span>
        <p id="fleet-active" class="font-display text-xl font-extrabold text-emerald-700 mt-0.5 tabular-nums">0</p>
      </div>
      <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
    </div>
    <div class="ui-sheet rounded-2xl p-4 flex items-center justify-between">
      <div>
        <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Suspended / Trial</span>
        <p id="fleet-flagged" class="font-display text-xl font-extrabold text-amber-700 mt-0.5 tabular-nums">0</p>
      </div>
      <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center"><i data-lucide="pause-circle" class="w-4 h-4"></i></span>
    </div>
    <div class="ui-sheet rounded-2xl p-4 flex items-center justify-between">
      <div>
        <span class="font-mono text-[10px] uppercase tracking-wider text-inkMuted">Takeaway Enabled</span>
        <p id="fleet-takeaway" class="font-display text-xl font-extrabold text-ink mt-0.5 tabular-nums">0</p>
      </div>
      <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center"><i data-lucide="shopping-bag" class="w-4 h-4"></i></span>
    </div>
  </section>

  <!-- 2. Filter, Search & Sort Control Bar -->
  <div class="ui-tray rounded-[22px] p-2">
    <div class="ui-sheet rounded-[16px] p-3.5 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2 flex-1">
        <div class="relative flex-1 min-w-[200px]">
          <i data-lucide="search" class="w-4 h-4 text-inkMuted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="search" id="tenant-search" oninput="filterTenants()" placeholder="Search property, @username, owner, email..." class="w-full pl-9 pr-3 py-2 text-xs bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink min-h-[40px]">
        </div>

        <select id="type-filter" onchange="filterTenants()" aria-label="Filter by business type" class="px-3 py-2 text-xs font-medium bg-canvas border border-emerald-950/15 rounded-xl text-ink focus:border-brand-700 focus:outline-none min-h-[40px]">
          <option value="ALL">All Property Types</option>
          <option value="HOTEL">Hotel PMS</option>
          <option value="RESTAURANT">Dining Restaurant</option>
          <option value="BOTH">Combo (Hotel &amp; Dining)</option>
        </select>

        <select id="status-filter" onchange="filterTenants()" aria-label="Filter by subscription status" class="px-3 py-2 text-xs font-medium bg-canvas border border-emerald-950/15 rounded-xl text-ink focus:border-brand-700 focus:outline-none min-h-[40px]">
          <option value="ALL">All Statuses</option>
          <option value="active">Active</option>
          <option value="trial">Trial</option>
          <option value="suspended">Suspended</option>
        </select>

        <select id="plan-filter" onchange="filterTenants()" aria-label="Filter by assigned plan" class="px-3 py-2 text-xs font-medium bg-canvas border border-emerald-950/15 rounded-xl text-ink focus:border-brand-700 focus:outline-none min-h-[40px]">
          <option value="ALL">All Plans</option>
        </select>

        <select id="sort-filter" onchange="filterTenants()" aria-label="Sort properties" class="px-3 py-2 text-xs font-medium bg-canvas border border-emerald-950/15 rounded-xl text-ink focus:border-brand-700 focus:outline-none min-h-[40px]">
          <option value="newest">Sort: Newest</option>
          <option value="gmv_desc">Sort: Highest GMV</option>
          <option value="orders_desc">Sort: Most Orders</option>
          <option value="name_asc">Sort: Name (A-Z)</option>
        </select>
      </div>

      <div class="flex items-center justify-end gap-2 shrink-0">
        <button type="button" onclick="loadRestaurants()" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 min-h-[40px]" title="Refresh tenant fleet">
          <i data-lucide="refresh-cw" id="sa-ref-icon" class="w-3.5 h-3.5"></i>
          <span>Sync</span>
        </button>
      </div>
    </div>
  </div>

  <!-- 3. Accessible Responsive Tenants Table (with sticky header, sticky property column & container stack) -->
  <div class="ui-tray rounded-[24px] p-2">
    <div class="ui-sheet rounded-[18px] overflow-hidden">
      <div tabindex="0" role="region" aria-labelledby="tenants-table-caption" class="sa-table-wrapper">
        <table class="sa-tenants-table text-left text-xs" style="--label-2:'Type & Network'; --label-3:'Owner Contact'; --label-4:'Assigned Plan'; --label-5:'Capacity & GMV'; --label-6:'Takeaway'; --label-7:'Landing'; --label-8:'Actions';">
          <caption id="tenants-table-caption" class="sr-only">Vyora SaaS Tenant Fleet and Subscription Assignments</caption>
          <thead class="text-inkMuted font-mono uppercase tracking-[0.08em] text-[10px]">
            <tr>
              <th scope="col" class="p-3.5">Property / Business</th>
              <th scope="col" class="p-3.5">Type &amp; Network</th>
              <th scope="col" class="p-3.5">Owner Contact</th>
              <th scope="col" class="p-3.5">Assigned Plan</th>
              <th scope="col" class="p-3.5">Capacity &amp; GMV</th>
              <th scope="col" class="p-3.5 text-center">Takeaway</th>
              <th scope="col" class="p-3.5 text-center">Landing</th>
              <th scope="col" class="p-3.5 text-right">Controls</th>
            </tr>
          </thead>
          <tbody id="sa-rest-body">
            <tr><td colspan="8" class="p-10 text-center text-inkMuted">Loading tenants &amp; subscriptions...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- 1. Onboard New Property Modal (<dialog closedby="any">) -->
<dialog id="onboard-modal" closedby="any" aria-labelledby="onb-modal-title" class="sa-dialog" style="--dialog-max-w: 36rem;">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[20px] p-6 max-h-[88vh] overflow-y-auto">
      <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-emerald-950/10 mb-4">
        <div>
          <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">New Tenant Provisioning</span>
          <h2 id="onb-modal-title" class="font-display font-bold text-lg text-ink">Onboard Property Tenant</h2>
        </div>
        <button type="button" onclick="closeSaDialog('onboard-modal')" aria-label="Close onboarding modal" class="p-2 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[40px] min-w-[40px] flex items-center justify-center">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form onsubmit="submitOnboard(event)" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="onb-btype" class="block text-xs font-semibold text-ink mb-1">Business Type *</label>
            <select id="onb-btype" required autofocus class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
              <option value="RESTAURANT">Dining Restaurant</option>
              <option value="HOTEL">Hotel PMS</option>
              <option value="BOTH">Combo (Hotel + Dining)</option>
            </select>
          </div>
          <div>
            <label for="onb-restname" class="block text-xs font-semibold text-ink mb-1">Property Name *</label>
            <input type="text" id="onb-restname" required placeholder="e.g. Grand Horizon Hotel" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="onb-username" class="block text-xs font-semibold text-ink mb-1">Username (Slug) *</label>
            <input type="text" id="onb-username" required placeholder="e.g. grandhorizon" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink font-mono">
          </div>
          <div>
            <label for="onb-password" class="block text-xs font-semibold text-ink mb-1">Password *</label>
            <input type="password" id="onb-password" required minlength="6" placeholder="••••••••" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="onb-email" class="block text-xs font-semibold text-ink mb-1">Owner Email *</label>
            <input type="email" id="onb-email" required placeholder="manager@venue.com" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
          <div>
            <label for="onb-ownername" class="block text-xs font-semibold text-ink mb-1">Contact Person</label>
            <input type="text" id="onb-ownername" placeholder="e.g. Alexander Vance" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="onb-phone" class="block text-xs font-semibold text-ink mb-1">Phone</label>
            <x-phone-input id="onb-phone" variant="canvas" />
          </div>
          <div>
            <label for="onb-cuisine" class="block text-xs font-semibold text-ink mb-1">Cuisine / Style</label>
            <input type="text" id="onb-cuisine" placeholder="e.g. Boutique Resort, North Indian" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="onb-plan" class="block text-xs font-semibold text-ink mb-1">Subscription Plan</label>
            <select id="onb-plan" onchange="togglePlanCycleField('onb')" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink"></select>
          </div>
          <div id="onb-cycle-wrap" class="hidden">
            <label for="onb-billing-cycle" class="block text-xs font-semibold text-ink mb-1">Billing Duration</label>
            <select id="onb-billing-cycle" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink font-semibold">
              <option value="monthly" selected>Monthly (1 Month → Free)</option>
              <option value="half_yearly">Half-Yearly (6 Months → Free)</option>
              <option value="lifetime">Unlimited (No Expiry)</option>
            </select>
          </div>
        </div>

        <label class="flex items-start gap-2.5 p-3 rounded-xl bg-canvas border border-emerald-950/10 cursor-pointer">
          <input type="checkbox" id="onb-takeaway" class="mt-0.5 rounded border-emerald-950/20 text-brand-700">
          <div>
            <span class="block text-xs font-bold text-ink">Enable Takeaway Directory (/takeaway)</span>
            <span class="block text-[11px] text-inkSecondary">Automatically seeds signed QR tables/rooms and publishes pickup menu.</span>
          </div>
        </label>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-emerald-950/10">
          <button type="button" onclick="closeSaDialog('onboard-modal')" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px]">Cancel</button>
          <button type="submit" id="onb-submit-btn" class="btn-brand px-5 py-2 rounded-xl text-xs font-bold min-h-[40px]">Complete Provisioning</button>
        </div>
      </form>
    </div>
  </div>
</dialog>

<!-- 2. Edit Tenant Property Modal (<dialog closedby="any">) -->
<dialog id="edit-tenant-modal" closedby="any" aria-labelledby="edit-modal-title" class="sa-dialog" style="--dialog-max-w: 36rem;">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[20px] p-6 max-h-[88vh] overflow-y-auto">
      <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-emerald-950/10 mb-4">
        <div>
          <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Account Control</span>
          <h2 id="edit-modal-title" class="font-display font-bold text-lg text-ink">Edit Property &amp; Status</h2>
        </div>
        <button type="button" onclick="closeSaDialog('edit-tenant-modal')" aria-label="Close edit modal" class="p-2 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[40px] min-w-[40px] flex items-center justify-center">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form onsubmit="submitEditTenant(event)" class="space-y-4">
        <input type="hidden" id="edit-owner-id">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="edit-restname" class="block text-xs font-semibold text-ink mb-1">Property Name *</label>
            <input type="text" id="edit-restname" required autofocus class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
          <div>
            <label for="edit-status" class="block text-xs font-semibold text-ink mb-1">Account Status *</label>
            <select id="edit-status" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink font-semibold">
              <option value="active">Active</option>
              <option value="trial">Trial Period</option>
              <option value="suspended">Suspended</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="edit-btype" class="block text-xs font-semibold text-ink mb-1">Business Type</label>
            <select id="edit-btype" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
              <option value="RESTAURANT">Dining Restaurant</option>
              <option value="HOTEL">Hotel PMS</option>
              <option value="BOTH">Combo (Hotel + Dining)</option>
            </select>
          </div>
          <div>
            <label for="edit-plan" class="block text-xs font-semibold text-ink mb-1">Assigned Plan</label>
            <select id="edit-plan" onchange="togglePlanCycleField('edit')" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink"></select>
          </div>
        </div>

        <div id="edit-cycle-wrap" class="hidden p-3 rounded-xl bg-canvas border border-emerald-950/10 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <label for="edit-billing-cycle" class="text-xs font-semibold text-ink">Plan Duration / Auto-Fallback</label>
            <span id="edit-plan-expiry-hint" class="font-mono text-[10px] font-semibold text-brand-700"></span>
          </div>
          <select id="edit-billing-cycle" class="w-full px-3 py-2 text-xs sm:text-sm bg-white border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:outline-none text-ink font-semibold">
            <option value="monthly">Monthly (1 Month → Auto-fallback to Free)</option>
            <option value="half_yearly">Half-Yearly (6 Months → Auto-fallback to Free)</option>
            <option value="lifetime">Unlimited (No Expiry)</option>
          </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="edit-ownername" class="block text-xs font-semibold text-ink mb-1">Owner Name</label>
            <input type="text" id="edit-ownername" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
          <div>
            <label for="edit-email" class="block text-xs font-semibold text-ink mb-1">Email Address</label>
            <input type="email" id="edit-email" required class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="edit-phone" class="block text-xs font-semibold text-ink mb-1">Phone</label>
            <x-phone-input id="edit-phone" variant="canvas" />
          </div>
          <div>
            <label for="edit-cuisine" class="block text-xs font-semibold text-ink mb-1">Cuisine / Category</label>
            <input type="text" id="edit-cuisine" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
          </div>
        </div>

        <div>
          <label for="edit-address" class="block text-xs font-semibold text-ink mb-1">Venue Address</label>
          <input type="text" id="edit-address" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink">
        </div>

        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80">
          <label for="edit-password" class="block text-xs font-semibold text-amber-900 mb-1">Reset Owner Password (Optional)</label>
          <input type="password" id="edit-password" minlength="6" placeholder="Leave blank to keep existing password" class="w-full px-3 py-2 text-xs bg-white border border-amber-300/80 rounded-xl focus:border-brand-700 focus:outline-none text-ink">
        </div>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-emerald-950/10">
          <button type="button" onclick="closeSaDialog('edit-tenant-modal')" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px]">Cancel</button>
          <button type="submit" id="edit-submit-btn" class="btn-brand px-5 py-2 rounded-xl text-xs font-bold min-h-[40px]">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</dialog>

<!-- 3. 360 Tenant Inspector Dialog (<dialog closedby="any">) -->
<dialog id="inspect-tenant-modal" closedby="any" aria-labelledby="insp-modal-title" class="sa-dialog" style="--dialog-max-w: 54rem;">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[20px] p-6 max-h-[88vh] overflow-y-auto space-y-5">
      <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-emerald-950/10">
        <div>
          <div class="flex items-center gap-2">
            <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">360° Tenant Inspector</span>
            <span id="insp-status-pill" class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700">ACTIVE</span>
          </div>
          <h2 id="insp-modal-title" class="font-display font-bold text-xl text-ink mt-0.5">Loading property...</h2>
          <p id="insp-subtitle" class="font-mono text-xs text-inkMuted"></p>
        </div>

        <div class="flex items-center gap-2">
          <button type="button" id="insp-edit-btn" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold min-h-[40px]">Edit</button>
          <button type="button" onclick="closeSaDialog('inspect-tenant-modal')" autofocus aria-label="Close inspector" class="p-2 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[40px] min-w-[40px] flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <div id="insp-body" class="space-y-5 text-xs">
        <div class="p-8 text-center text-inkMuted">Fetching live tenant telemetry...</div>
      </div>
    </div>
  </div>
</dialog>

<!-- 4. Delete Confirmation Dialog (Safe Cancel Autofocus) -->
<dialog id="delete-tenant-modal" closedby="any" aria-labelledby="del-modal-title" class="sa-dialog" style="--dialog-max-w: 28rem;">
  <div class="ui-tray rounded-[24px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[18px] p-6 space-y-4">
      <div class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center shrink-0">
          <i data-lucide="trash-2" class="w-5 h-5"></i>
        </div>
        <div>
          <h2 id="del-modal-title" class="font-display font-bold text-base text-ink">Remove Tenant Property?</h2>
          <p id="del-modal-desc" class="text-xs text-inkSecondary mt-1">This permanently removes all rooms, tables, menu items, bookings, and order records.</p>
        </div>
      </div>
      <div class="flex justify-end gap-2.5 pt-2 border-t border-emerald-950/10">
        <button type="button" onclick="closeSaDialog('delete-tenant-modal')" autofocus class="btn-surface px-4 py-2 rounded-xl text-xs font-bold min-h-[40px]">Cancel</button>
        <button type="button" id="del-confirm-btn" class="px-4 py-2 rounded-xl text-xs font-bold bg-red-600 hover:bg-red-700 text-white shadow-sm min-h-[40px] transition">Delete Forever</button>
      </div>
    </div>
  </div>
</dialog>

<!-- 5. Admin Plan Upgrade & Duration Dialog (<dialog closedby="any">) -->
<dialog id="plan-upgrade-dialog" closedby="any" aria-labelledby="upg-modal-title" class="sa-dialog" style="--dialog-max-w: 30rem;">
  <div class="ui-tray rounded-[24px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[18px] p-6 space-y-4">
      <div class="flex items-start justify-between gap-3 pb-3 border-b border-emerald-950/10">
        <div>
          <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Subscription Upgrade</span>
          <h2 id="upg-modal-title" class="font-display font-bold text-lg text-ink">Assign Plan &amp; Duration</h2>
          <p id="upg-tenant-label" class="text-xs text-inkMuted mt-0.5"></p>
        </div>
        <button type="button" onclick="cancelPlanUpgradeDialog()" aria-label="Close plan upgrade dialog" class="p-2 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[40px] min-w-[40px] flex items-center justify-center">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form onsubmit="submitPlanUpgradeDialog(event)" class="space-y-4">
        <input type="hidden" id="upg-owner-id">
        <div>
          <label for="upg-plan-select" class="block text-xs font-semibold text-ink mb-1">Choose Plan *</label>
          <select id="upg-plan-select" onchange="togglePlanCycleField('upg')" required class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink font-semibold"></select>
        </div>

        <div id="upg-cycle-wrap" class="space-y-1.5">
          <label for="upg-billing-cycle" class="block text-xs font-semibold text-ink">Billing Duration *</label>
          <select id="upg-billing-cycle" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:border-brand-700 focus:bg-white focus:outline-none text-ink font-semibold">
            <option value="monthly">Monthly (1 Month → Auto-fallback to Free)</option>
            <option value="half_yearly">Half-Yearly (6 Months → Auto-fallback to Free)</option>
            <option value="lifetime">Unlimited (No Expiry)</option>
          </select>
          <p class="text-[11px] text-inkSecondary">Paid plans with Monthly or Half-Yearly duration automatically downgrade to Free if not renewed before expiry.</p>
        </div>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-emerald-950/10">
          <button type="button" onclick="cancelPlanUpgradeDialog()" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px]">Cancel</button>
          <button type="submit" id="upg-submit-btn" class="btn-brand px-5 py-2 rounded-xl text-xs font-bold min-h-[40px]">Apply Plan</button>
        </div>
      </form>
    </div>
  </div>
</dialog>

<script>
  let allTenants = [];
  let currentFiltered = [];
  let availablePlans = @json($plans ?? []);
  let platformCurrency = @json($currencySymbol ?? '₹');
  let editOriginalPlanId = '';
  let editOriginalBillingCycle = '';

  function escHtml(str) { return window.escHtml(str); }
  function formatPlanPrice(val) { return window.formatPlanPrice(val); }

  function formatPlanPriceTag(p) {
    const allowM = p.allow_monthly !== undefined ? !!p.allow_monthly : true;
    const allowHY = p.allow_half_yearly !== undefined ? !!p.allow_half_yearly : true;
    const m = parseFloat(p.price || 0);
    const hy = p.half_yearly_price !== null && p.half_yearly_price !== undefined
      ? parseFloat(p.half_yearly_price)
      : Math.round(m * 6 * 0.85 * 100) / 100;
    if (!allowM && allowHY) return `${platformCurrency}${formatPlanPrice(hy)}/6mo`;
    if (allowM && allowHY && hy > 0) return `${platformCurrency}${formatPlanPrice(m)}/mo · ${platformCurrency}${formatPlanPrice(hy)}/6mo`;
    return `${platformCurrency}${formatPlanPrice(m)}/mo`;
  }

  function isPaidPlanId(planId) {
    const p = availablePlans.find(x => x.id === planId);
    if (!p) return false;
    return parseFloat(p.price || 0) > 0 || parseFloat(p.half_yearly_price || 0) > 0 || String(p.tier || '').toUpperCase() !== 'FREE';
  }

  function togglePlanCycleField(prefix) {
    const planId = document.getElementById(prefix === 'upg' ? 'upg-plan-select' : `${prefix}-plan`)?.value || '';
    const wrap = document.getElementById(`${prefix}-cycle-wrap`);
    const p = availablePlans.find(x => x.id === planId);
    const sel = document.getElementById(`${prefix}-billing-cycle`);
    if (sel && p) {
      const allowM = p.allow_monthly !== undefined ? !!p.allow_monthly : true;
      const allowHY = p.allow_half_yearly !== undefined ? !!p.allow_half_yearly : true;
      const optM = sel.querySelector('option[value="monthly"]');
      const optHY = sel.querySelector('option[value="half_yearly"]');
      if (optM) optM.disabled = !allowM;
      if (optHY) optHY.disabled = !allowHY;
      if (sel.value === 'monthly' && !allowM && allowHY) sel.value = 'half_yearly';
      if (sel.value === 'half_yearly' && !allowHY && allowM) sel.value = 'monthly';
    }
    if (wrap) {
      wrap.classList.toggle('hidden', !isPaidPlanId(planId));
    }
  }

  function formatPlanExpiryMeta(r) {
    const isPaid = r.plan && (parseFloat(r.plan.price || 0) > 0 || parseFloat(r.plan.half_yearly_price || 0) > 0 || String(r.plan.tier || '').toUpperCase() !== 'FREE');
    if (!isPaid) return '<span class="block text-[10px] font-mono text-inkMuted mt-1">Free Forever</span>';
    if (!r.subscriptionExpiresAt) return '<span class="block text-[10px] font-mono text-purple-700 font-semibold mt-1">Unlimited • No Expiry</span>';
    const exp = new Date(r.subscriptionExpiresAt);
    const label = r.billingCycle === 'half_yearly' ? '6 Mo' : 'Monthly';
    const dateStr = exp.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
    return `<span class="block text-[10px] font-mono text-brand-700 font-semibold mt-1">${label} • Exp ${escHtml(dateStr)}</span>`;
  }

  function populatePlanDropdowns() {
    const onbSel = document.getElementById('onb-plan');
    if (onbSel) {
      onbSel.innerHTML = '<option value="">Default (Free / Trial)</option>' + availablePlans.map(p => `
        <option value="${escHtml(p.id)}">${escHtml(p.tier)} (${escHtml(formatPlanPriceTag(p))} • ${escHtml(p.business_type)})</option>
      `).join('');
    }
    const filterSel = document.getElementById('plan-filter');
    if (filterSel) {
      const prev = filterSel.value;
      filterSel.innerHTML = '<option value="ALL">All Plans</option><option value="NONE">Unassigned</option>' + availablePlans.map(p => `
        <option value="${escHtml(p.id)}">${escHtml(p.tier)} (${escHtml(formatPlanPriceTag(p))} • ${escHtml(p.business_type)})</option>
      `).join('');
      if (prev) filterSel.value = prev;
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    populatePlanDropdowns();
    await loadPlatformCurrencyAndPlans();
    await loadRestaurants();

    const params = new URLSearchParams(window.location.search);
    if (params.get('onboard') === '1') openOnboardModal();
    if (params.get('inspect')) inspectTenant(params.get('inspect'));
  });

  async function loadPlatformCurrencyAndPlans() {
    try {
      const [settingsRes, plansRes] = await Promise.all([
        fetch('/api/superadmin/settings', { headers: window.getAuthHeader(), cache: 'no-store' }),
        fetch('/api/superadmin/plans', { headers: window.getAuthHeader(), cache: 'no-store' })
      ]);
      if (!settingsRes.ok) throw new Error('Failed to load platform settings (' + settingsRes.status + ')');
      if (!plansRes.ok) throw new Error('Failed to load subscription plans (' + plansRes.status + ')');

      const settingsData = await settingsRes.json();
      if (settingsData.success && settingsData.data?.currency_symbol) {
        platformCurrency = settingsData.data.currency_symbol;
      }
      const data = await plansRes.json();
      if (!data.success || !Array.isArray(data.data)) {
        throw new Error(data.error?.message || 'Unable to parse subscription plans');
      }
      availablePlans = data.data;
      populatePlanDropdowns();
      if (allTenants.length) filterTenants();
    } catch (e) {
      console.error('loadPlatformCurrencyAndPlans error:', e);
      window.showToast?.(e.message || 'Could not refresh live plans', 'error');
    }
  }

  async function loadRestaurants() {
    const icon = document.getElementById('sa-ref-icon');
    if (icon) icon.classList.add('animate-spin');

    try {
      const res = await fetch('/api/superadmin/restaurants', { headers: window.getAuthHeader(), cache: 'no-store' });
      const data = await res.json();
      if (data.success && data.data) {
        allTenants = data.data;
        updateFleetSummary();
        filterTenants();
      } else {
        window.showToast?.(data.error?.message || 'Failed to load tenants', 'error');
      }
    } catch (e) {
      console.error(e);
      window.showToast?.('Network error loading tenants', 'error');
    } finally {
      if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 350);
    }
  }

  function updateFleetSummary() {
    document.getElementById('fleet-total').textContent = allTenants.length;
    document.getElementById('fleet-active').textContent = allTenants.filter(t => (t.subscriptionStatus || 'active') === 'active').length;
    document.getElementById('fleet-flagged').textContent = allTenants.filter(t => t.subscriptionStatus && t.subscriptionStatus !== 'active').length;
    document.getElementById('fleet-takeaway').textContent = allTenants.filter(t => !!t.takeawayEnabled).length;
  }

  function filterTenants() {
    const search = document.getElementById('tenant-search').value.toLowerCase().trim();
    const type = document.getElementById('type-filter').value;
    const status = document.getElementById('status-filter').value;
    const planFilter = document.getElementById('plan-filter').value;
    const sortBy = document.getElementById('sort-filter').value;

    let filtered = allTenants.filter(t => {
      const matchType = type === 'ALL' || t.businessType === type;
      const tStatus = t.subscriptionStatus || 'active';
      const matchStatus = status === 'ALL' || tStatus === status;
      const matchPlan = planFilter === 'ALL'
        || (planFilter === 'NONE' ? !t.plan?.id : t.plan?.id === planFilter);
      const matchSearch = !search
        || (t.restaurantName || '').toLowerCase().includes(search)
        || (t.username || '').toLowerCase().includes(search)
        || (t.email || '').toLowerCase().includes(search)
        || (t.ownerName || '').toLowerCase().includes(search);
      return matchType && matchStatus && matchPlan && matchSearch;
    });

    filtered = [...filtered].sort((a, b) => {
      if (sortBy === 'gmv_desc') return (b.gmvRevenue || 0) - (a.gmvRevenue || 0);
      if (sortBy === 'orders_desc') return (b._count?.orders || 0) - (a._count?.orders || 0);
      if (sortBy === 'name_asc') return (a.restaurantName || '').localeCompare(b.restaurantName || '');
      return new Date(b.createdAt || 0) - new Date(a.createdAt || 0);
    });

    currentFiltered = filtered;
    renderTable(filtered);
  }

  function buildPlanOptions(r, selectedIdOverride = null) {
    if (!availablePlans.length) {
      return '<option value="">No plans available</option>';
    }
    const targetBiz = r.businessType === 'BOTH' ? 'COMBO' : (r.businessType || 'RESTAURANT');
    const recommended = availablePlans.filter(p => p.business_type === targetBiz || p.business_type === 'COMBO');
    const recIds = new Set(recommended.map(p => p.id));
    const others = availablePlans.filter(p => !recIds.has(p.id));
    const currentPlanId = selectedIdOverride ?? (r.plan?.id || '');

    const renderOpt = (p) => `
      <option value="${escHtml(p.id)}" ${currentPlanId === p.id ? 'selected' : ''}>
        ${escHtml(p.tier)} (${escHtml(platformCurrency)}${formatPlanPrice(p.price)}/mo • ${escHtml(p.business_type)})
      </option>
    `;

    let html = currentPlanId ? '' : '<option value="" selected>Unassigned</option>';
    if (recommended.length && others.length) {
      html += `<optgroup label="Recommended (${escHtml(targetBiz)})">${recommended.map(renderOpt).join('')}</optgroup>`;
      html += `<optgroup label="All Other Plans">${others.map(renderOpt).join('')}</optgroup>`;
    } else {
      html += availablePlans.map(renderOpt).join('');
    }
    if (currentPlanId && !availablePlans.some(p => p.id === currentPlanId) && r.plan) {
      html += `<option value="${escHtml(r.plan.id)}" selected>${escHtml(r.plan.tier)} (${escHtml(platformCurrency)}${formatPlanPrice(r.plan.price)}/mo • ${escHtml(r.plan.business_type)})</option>`;
    }
    return html;
  }

  function renderTable(list) {
    const tbody = document.getElementById('sa-rest-body');
    if (list.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="p-10 text-center text-inkMuted">No matching tenants found.</td></tr>';
      return;
    }

    tbody.innerHTML = list.map(r => {
      const status = r.subscriptionStatus || 'active';
      const statusPill = status === 'suspended'
        ? '<span class="px-1.5 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 font-mono text-[9px] font-bold uppercase">Suspended</span>'
        : (status === 'trial'
            ? '<span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 font-mono text-[9px] font-bold uppercase">Trial</span>'
            : '<span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-mono text-[9px] font-bold uppercase">Active</span>');

      const typePill = r.businessType === 'HOTEL'
        ? '<span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200/80 text-amber-800 text-[10px] font-bold">Hotel PMS</span>'
        : (r.businessType === 'BOTH'
            ? '<span class="px-2 py-0.5 rounded-md bg-purple-50 border border-purple-200/80 text-purple-800 text-[10px] font-bold">Hotel &amp; Dining</span>'
            : '<span class="px-2 py-0.5 rounded-md bg-brand-50 border border-brand-200/80 text-brand-700 text-[10px] font-bold">Dining POS</span>');

      const partnerInfo = (r.partners && r.partners.length)
        ? `<span class="block text-[10px] font-mono text-inkMuted mt-1">Linked: ${escHtml(r.partners[0])}${r.partners.length > 1 ? ' +' + (r.partners.length - 1) : ''}</span>`
        : '';

      return `
        <tr>
          <th scope="row" class="p-3.5 align-top min-w-[200px]">
            <div class="flex items-start justify-between gap-2">
              <button type="button" onclick="inspectTenant('${escHtml(r.id)}')" class="text-left group">
                <span class="block font-display font-bold text-[13px] text-ink group-hover:text-brand-700 transition">${escHtml(r.restaurantName || 'Unnamed')}</span>
                <span class="block font-mono text-[10px] text-inkMuted mt-0.5">@${escHtml(r.username)} • ${escHtml(r.cuisine || 'Hospitality')}</span>
              </button>
              ${statusPill}
            </div>
          </th>

          <td class="p-3.5">
            <div>
              ${typePill}
              ${partnerInfo}
            </div>
          </td>

          <td class="p-3.5">
            <div>
              <p class="font-semibold text-ink">${escHtml(r.ownerName || '—')}</p>
              <p class="font-mono text-[10px] text-inkMuted">${escHtml(r.email)}</p>
            </div>
          </td>

          <td class="p-3.5">
            <div>
              <div class="flex items-center gap-1.5">
                <select onchange="handleInlinePlanChange('${escHtml(r.id)}', this)" aria-label="Assigned subscription plan for ${escHtml(r.restaurantName || r.username)}" class="px-2.5 py-1.5 text-[11px] font-mono font-bold rounded-lg bg-canvas border border-emerald-950/15 focus:border-brand-700 focus:bg-white focus:outline-none text-ink min-h-[36px]">
                  ${buildPlanOptions(r)}
                </select>
                <button type="button" onclick="openPlanUpgradeDialog('${escHtml(r.id)}')" class="px-2 py-1.5 rounded-lg bg-brand-50 border border-brand-200 text-brand-700 hover:bg-brand-100 text-[10px] font-bold min-h-[36px] shrink-0" title="Upgrade Plan &amp; Duration">
                  Upgrade
                </button>
              </div>
              ${formatPlanExpiryMeta(r)}
            </div>
          </td>

          <td class="p-3.5 font-mono text-[11px] tabular-nums">
            <div>
              <span class="block text-ink font-semibold">
                ${r.businessType === 'HOTEL' || r.businessType === 'BOTH' ? `${r._count?.rooms || 0}R • ` : ''}${r._count?.tables || 0}T • ${r._count?.orders || 0} ord
              </span>
              <span class="block text-[10px] text-brand-700 font-bold mt-0.5">${window.formatMoney(r.gmvRevenue || 0, platformCurrency)} GMV • ${r._count?.staff || 0} staff</span>
            </div>
          </td>

          <td class="p-3.5 text-center">
            <label class="inline-flex items-center gap-1.5 cursor-pointer min-h-[36px]">
              <input type="checkbox" onchange="toggleTakeaway('${escHtml(r.id)}', this.checked)" ${r.takeawayEnabled ? 'checked' : ''} class="rounded border-emerald-950/20 text-brand-700">
              <span class="font-mono text-[10px] font-bold ${r.takeawayEnabled ? 'text-emerald-700' : 'text-inkMuted'}">${r.takeawayEnabled ? 'ON' : 'OFF'}</span>
            </label>
          </td>

          <td class="p-3.5 text-center">
            <label class="inline-flex items-center gap-1.5 cursor-pointer min-h-[36px]" title="Feature on landing page">
              <input type="checkbox" onchange="toggleLanding('${escHtml(r.id)}', this.checked)" ${r.showOnLanding ? 'checked' : ''} class="rounded border-emerald-950/20 text-brand-700">
            </label>
          </td>

          <td class="p-3.5 text-right">
            <div class="inline-flex items-center justify-end gap-1">
              <button type="button" onclick="inspectTenant('${escHtml(r.id)}')" class="btn-surface px-2.5 py-1.5 rounded-lg text-[11px] font-semibold min-h-[36px]" title="Inspect tenant 360°">
                Inspect
              </button>
              <button type="button" onclick="openEditTenantModal('${escHtml(r.id)}')" class="p-2 rounded-lg text-inkSecondary hover:bg-canvas hover:text-ink min-h-[36px] min-w-[36px] inline-flex items-center justify-center" title="Edit Property" aria-label="Edit ${escHtml(r.restaurantName || r.username)}">
                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
              </button>
              <button type="button" onclick="confirmDeleteTenant('${escHtml(r.id)}')" class="p-2 rounded-lg text-red-600 hover:bg-red-50 min-h-[36px] min-w-[36px] inline-flex items-center justify-center" title="Delete Tenant" aria-label="Delete tenant ${escHtml(r.restaurantName || r.username)}">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');
    if (window.lucide) lucide.createIcons();
  }

  function openOnboardModal() {
    togglePlanCycleField('onb');
    window.openSaDialog('onboard-modal');
  }

  async function submitOnboard(e) {
    e.preventDefault();
    const btn = document.getElementById('onb-submit-btn');
    btn.disabled = true;
    btn.textContent = 'Provisioning...';

    const selectedOnbPlan = document.getElementById('onb-plan').value || null;
    const payload = {
      business_type: document.getElementById('onb-btype').value,
      restaurant_name: document.getElementById('onb-restname').value.trim(),
      username: document.getElementById('onb-username').value.trim(),
      password: document.getElementById('onb-password').value,
      email: document.getElementById('onb-email').value.trim(),
      owner_name: document.getElementById('onb-ownername').value.trim(),
      phone: window.vyoraGetPhoneValue('onb-phone'),
      cuisine: document.getElementById('onb-cuisine').value.trim(),
      plan_id: selectedOnbPlan,
      takeaway_enabled: document.getElementById('onb-takeaway').checked,
    };
    if (selectedOnbPlan && isPaidPlanId(selectedOnbPlan)) {
      payload.billing_cycle = document.getElementById('onb-billing-cycle').value;
    }

    try {
      const res = await fetch('/api/superadmin/tenants', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.closeSaDialog('onboard-modal');
        e.target.reset();
        window.showToast('Tenant provisioned with signed QR codes!', 'success');
        loadRestaurants();
      } else {
        window.showToast?.(data.error?.message || data.message || 'Failed to onboard tenant', 'error');
      }
    } catch (err) {
      window.showToast?.('Error creating tenant', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Complete Provisioning';
    }
  }

  function openEditTenantModal(id) {
    const r = allTenants.find(x => x.id === id);
    if (!r) return;
    document.getElementById('edit-owner-id').value = r.id;
    document.getElementById('edit-restname').value = r.restaurantName || '';
    document.getElementById('edit-status').value = r.subscriptionStatus || 'active';
    document.getElementById('edit-btype').value = r.businessType || 'RESTAURANT';
    document.getElementById('edit-plan').innerHTML = buildPlanOptions(r);
    editOriginalPlanId = r.plan?.id || '';
    editOriginalBillingCycle = r.billingCycle || (r.subscriptionExpiresAt ? 'monthly' : (isPaidPlanId(editOriginalPlanId) ? 'lifetime' : 'monthly'));
    document.getElementById('edit-billing-cycle').value = editOriginalBillingCycle;
    const expHint = document.getElementById('edit-plan-expiry-hint');
    if (expHint) {
      expHint.textContent = r.subscriptionExpiresAt
        ? 'Expires ' + new Date(r.subscriptionExpiresAt).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
        : (isPaidPlanId(editOriginalPlanId) ? 'Unlimited (No Expiry)' : '');
    }
    togglePlanCycleField('edit');
    document.getElementById('edit-ownername').value = r.ownerName || '';
    document.getElementById('edit-email').value = r.email || '';
    window.vyoraSetPhoneValue('edit-phone', r.phone || '');
    document.getElementById('edit-cuisine').value = r.cuisine || '';
    document.getElementById('edit-address').value = r.address || '';
    document.getElementById('edit-password').value = '';
    window.openSaDialog('edit-tenant-modal');
  }

  async function submitEditTenant(e) {
    e.preventDefault();
    const btn = document.getElementById('edit-submit-btn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const selectedEditPlanId = document.getElementById('edit-plan').value || null;
    const selectedEditCycle = document.getElementById('edit-billing-cycle').value;

    const payload = {
      ownerId: document.getElementById('edit-owner-id').value,
      restaurantName: document.getElementById('edit-restname').value.trim(),
      subscription_status: document.getElementById('edit-status').value,
      business_type: document.getElementById('edit-btype').value,
      plan_id: selectedEditPlanId,
      ownerName: document.getElementById('edit-ownername').value.trim(),
      email: document.getElementById('edit-email').value.trim(),
      phone: window.vyoraGetPhoneValue('edit-phone'),
      cuisine: document.getElementById('edit-cuisine').value.trim(),
      address: document.getElementById('edit-address').value.trim(),
    };
    if (selectedEditPlanId && isPaidPlanId(selectedEditPlanId) && (selectedEditPlanId !== editOriginalPlanId || selectedEditCycle !== editOriginalBillingCycle)) {
      payload.billing_cycle = selectedEditCycle;
    }
    const pass = document.getElementById('edit-password').value;
    if (pass) payload.password = pass;

    try {
      const res = await fetch('/api/superadmin/restaurants', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.closeSaDialog('edit-tenant-modal');
        window.showToast('Property record updated!');
        await loadRestaurants();
      } else {
        window.showToast?.(data.error?.message || 'Failed to save changes', 'error');
      }
    } catch (err) {
      window.showToast?.('Server error saving changes', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Save Changes';
    }
  }

  async function inspectTenant(id) {
    const title = document.getElementById('insp-modal-title');
    const sub = document.getElementById('insp-subtitle');
    const body = document.getElementById('insp-body');
    const editBtn = document.getElementById('insp-edit-btn');

    title.textContent = 'Loading property...';
    sub.textContent = '';
    body.innerHTML = '<div class="p-8 text-center text-inkMuted">Fetching 360° telemetry...</div>';
    window.openSaDialog('inspect-tenant-modal');

    try {
      const res = await fetch('/api/superadmin/restaurants/' + encodeURIComponent(id), {
        headers: window.getAuthHeader(),
        cache: 'no-store'
      });
      const json = await res.json();
      if (!res.ok || !json.success || !json.data) {
        throw new Error(json.error?.message || 'Unable to inspect tenant');
      }

      const { tenant, metrics, partners, staff, recentOrders, recentBookings } = json.data;
      title.textContent = tenant.restaurantName || tenant.username;
      sub.textContent = `@${tenant.username} • ${tenant.email} • Joined ${new Date(tenant.createdAt).toLocaleDateString()}`;

      const pill = document.getElementById('insp-status-pill');
      const st = tenant.subscriptionStatus || 'active';
      pill.textContent = st.toUpperCase();
      pill.className = st === 'suspended'
        ? 'px-2 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase bg-red-50 text-red-700'
        : (st === 'trial'
            ? 'px-2 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase bg-amber-50 text-amber-700'
            : 'px-2 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700');

      editBtn.onclick = () => {
        window.closeSaDialog('inspect-tenant-modal');
        openEditTenantModal(tenant.id);
      };

      const maxTables = tenant.plan?.max_tables || 0;
      const maxRooms = tenant.plan?.max_rooms || 0;
      const tablePct = maxTables > 0 ? Math.min(100, Math.round((metrics.tablesTotal / maxTables) * 100)) : 20;
      const roomPct = maxRooms > 0 ? Math.min(100, Math.round((metrics.rooms.total / maxRooms) * 100)) : 20;

      body.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="p-3.5 rounded-xl bg-canvas border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Gross GMV</span>
            <p class="font-display font-extrabold text-lg text-brand-700 mt-0.5">${window.formatMoney(metrics.gmvRevenue, platformCurrency)}</p>
          </div>
          <div class="p-3.5 rounded-xl bg-canvas border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Total Orders</span>
            <p class="font-display font-extrabold text-lg text-ink mt-0.5">${metrics.totalOrders}</p>
          </div>
          <div class="p-3.5 rounded-xl bg-canvas border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Menu Catalog</span>
            <p class="font-display font-extrabold text-lg text-ink mt-0.5">${metrics.menuAvailableCount}/${metrics.menuItemsCount} dishes</p>
          </div>
          <div class="p-3.5 rounded-xl bg-canvas border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Subscription</span>
            <p class="font-mono font-bold text-sm text-ink mt-1">${escHtml(tenant.plan?.tier || 'UNASSIGNED')} (${escHtml(platformCurrency)}${formatPlanPrice(tenant.plan?.price || 0)})</p>
            <span class="block font-mono text-[10px] text-brand-700 mt-0.5">${tenant.subscriptionExpiresAt ? ('Exp ' + new Date(tenant.subscriptionExpiresAt).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })) : (isPaidPlanId(tenant.plan?.id) ? 'Unlimited' : 'Free Forever')}</span>
          </div>
        </div>

        <!-- Quotas & Room Status -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 space-y-3">
            <h3 class="font-mono text-[10px] font-bold uppercase tracking-wider text-inkMuted">Plan Quota Usage</h3>
            <div>
              <div class="flex justify-between text-xs mb-1"><span>Tables Provisioned</span><strong class="font-mono">${metrics.tablesTotal} / ${maxTables > 0 ? maxTables : '∞'}</strong></div>
              <div class="h-2 rounded-full bg-tray overflow-hidden"><div class="h-full bg-brand-600 rounded-full" style="width:${tablePct}%"></div></div>
            </div>
            <div>
              <div class="flex justify-between text-xs mb-1"><span>Rooms Provisioned</span><strong class="font-mono">${metrics.rooms.total} / ${maxRooms > 0 ? maxRooms : '∞'}</strong></div>
              <div class="h-2 rounded-full bg-tray overflow-hidden"><div class="h-full bg-amber-500 rounded-full" style="width:${roomPct}%"></div></div>
            </div>
            ${metrics.rooms.total > 0 ? `
              <div class="grid grid-cols-4 gap-1.5 pt-2 border-t border-emerald-950/10 text-center font-mono text-[10px]">
                <div class="p-1.5 rounded bg-white">Clean <strong class="block text-emerald-700">${metrics.rooms.vacant_clean}</strong></div>
                <div class="p-1.5 rounded bg-white">Occ <strong class="block text-sky-700">${metrics.rooms.occupied}</strong></div>
                <div class="p-1.5 rounded bg-white">Dirty <strong class="block text-amber-700">${metrics.rooms.vacant_dirty}</strong></div>
                <div class="p-1.5 rounded bg-white">Maint <strong class="block text-red-700">${metrics.rooms.maintenance}</strong></div>
              </div>
            ` : ''}
          </div>

          <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 space-y-2.5">
            <h3 class="font-mono text-[10px] font-bold uppercase tracking-wider text-inkMuted">Staff Seats (${staff.length}) &amp; Partner Network (${partners.length})</h3>
            <div class="flex flex-wrap gap-1.5">
              ${partners.length ? partners.map(p => `<span class="px-2 py-1 rounded-lg bg-white border border-emerald-950/10 font-semibold text-brand-700">⇄ ${escHtml(p.name)}</span>`).join('') : '<span class="text-inkMuted">No external partner links</span>'}
            </div>
            <div class="max-h-28 overflow-y-auto space-y-1 pt-1">
              ${staff.length ? staff.map(stf => `
                <div class="flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-white border border-emerald-950/5">
                  <span class="font-semibold text-ink">${escHtml(stf.name)} <span class="font-mono text-[10px] text-inkMuted">@${escHtml(stf.username)}</span></span>
                  <span class="font-mono text-[10px] font-bold text-brand-700">${escHtml(stf.role)}</span>
                </div>
              `).join('') : '<p class="text-inkMuted">No staff members created yet.</p>'}
            </div>
          </div>
        </div>

        <!-- Recent Activity inside Inspector -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 space-y-2">
            <h3 class="font-mono text-[10px] font-bold uppercase tracking-wider text-inkMuted">Recent Orders (${recentOrders.length})</h3>
            <div class="max-h-44 overflow-y-auto space-y-1.5">
              ${recentOrders.length ? recentOrders.map(o => `
                <div class="flex items-center justify-between p-2 rounded-lg bg-white border border-emerald-950/5">
                  <div>
                    <span class="font-semibold text-ink">${escHtml(o.context)}</span>
                    <span class="block font-mono text-[10px] text-inkMuted">${escHtml(o.orderType)} • ${escHtml(o.status)} • ${window.timeAgo(o.createdAt)}</span>
                  </div>
                  <strong class="font-mono text-ink">${window.formatMoney(o.totalAmount, platformCurrency)}</strong>
                </div>
              `).join('') : '<p class="text-inkMuted py-3">No orders placed yet.</p>'}
            </div>
          </div>

          <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 space-y-2">
            <h3 class="font-mono text-[10px] font-bold uppercase tracking-wider text-inkMuted">Hotel Stays (${recentBookings.length})</h3>
            <div class="max-h-44 overflow-y-auto space-y-1.5">
              ${recentBookings.length ? recentBookings.map(b => `
                <div class="flex items-center justify-between p-2 rounded-lg bg-white border border-emerald-950/5">
                  <div>
                    <span class="font-semibold text-ink">${escHtml(b.guestName)} (Room #${escHtml(b.roomNumber)})</span>
                    <span class="block font-mono text-[10px] text-inkMuted">${escHtml(b.status)} • ${window.timeAgo(b.checkIn)}</span>
                  </div>
                  <strong class="font-mono text-ink">${window.formatMoney(b.roomRate, platformCurrency)}</strong>
                </div>
              `).join('') : '<p class="text-inkMuted py-3">No hotel bookings recorded.</p>'}
            </div>
          </div>
        </div>
      `;
    } catch (e) {
      body.innerHTML = `<div class="p-6 text-center text-red-600 font-semibold">${escHtml(e.message)}</div>`;
    }
  }

  function handleInlinePlanChange(ownerId, selectEl) {
    const planId = selectEl.value;
    if (!planId) return;
    if (isPaidPlanId(planId)) {
      openPlanUpgradeDialog(ownerId, planId);
      return;
    }
    updatePlanById(ownerId, planId, null);
  }

  function openPlanUpgradeDialog(ownerId, preselectedPlanId = null) {
    const r = allTenants.find(x => x.id === ownerId);
    if (!r) return;
    document.getElementById('upg-owner-id').value = r.id;
    document.getElementById('upg-tenant-label').textContent = `${r.restaurantName || r.username} (@${r.username})`;
    const sel = document.getElementById('upg-plan-select');
    sel.innerHTML = buildPlanOptions(r, preselectedPlanId || r.plan?.id || '');
    const cycleSel = document.getElementById('upg-billing-cycle');
    if (cycleSel) {
      cycleSel.value = r.billingCycle || 'monthly';
    }
    togglePlanCycleField('upg');
    window.openSaDialog('plan-upgrade-dialog');
  }

  function cancelPlanUpgradeDialog() {
    window.closeSaDialog('plan-upgrade-dialog');
    filterTenants();
  }

  async function submitPlanUpgradeDialog(e) {
    e.preventDefault();
    const ownerId = document.getElementById('upg-owner-id').value;
    const planId = document.getElementById('upg-plan-select').value;
    const cycle = isPaidPlanId(planId) ? document.getElementById('upg-billing-cycle').value : null;
    const btn = document.getElementById('upg-submit-btn');
    btn.disabled = true;
    btn.textContent = 'Applying...';
    try {
      const ok = await updatePlanById(ownerId, planId, cycle);
      if (ok) {
        window.closeSaDialog('plan-upgrade-dialog');
      }
    } finally {
      btn.disabled = false;
      btn.textContent = 'Apply Plan';
    }
  }

  async function updatePlanById(ownerId, planId, billingCycle = 'monthly') {
    if (!planId) return false;
    try {
      const payload = { ownerId, plan_id: planId };
      if (billingCycle) payload.billing_cycle = billingCycle;
      const res = await fetch('/api/superadmin/restaurants', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (res.ok && data.success) {
        const t = allTenants.find(x => x.id === ownerId);
        if (t && data.data) {
          if (data.data.plan) t.plan = data.data.plan;
          t.billingCycle = data.data.billing_cycle ?? null;
          t.subscriptionExpiresAt = data.data.subscription_expires_at ?? null;
        }
        filterTenants();
        window.showToast('Subscription plan updated!');
        return true;
      } else {
        window.showToast?.(data.error?.message || 'Failed to update subscription plan', 'error');
        filterTenants();
        return false;
      }
    } catch (e) {
      window.showToast?.('Error updating subscription plan', 'error');
      filterTenants();
      return false;
    }
  }

  async function toggleTakeaway(ownerId, takeawayEnabled) {
    try {
      const res = await fetch('/api/superadmin/restaurants', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ ownerId, takeawayEnabled })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        const t = allTenants.find(x => x.id === ownerId);
        if (t) t.takeawayEnabled = takeawayEnabled;
        updateFleetSummary();
        filterTenants();
        window.showToast?.(`Takeaway ${takeawayEnabled ? 'enabled' : 'disabled'}.`);
      } else {
        window.showToast?.(data.error?.message || 'Failed to update takeaway', 'error');
      }
    } catch (e) {
      window.showToast?.('Error updating takeaway', 'error');
    }
  }

  async function toggleLanding(ownerId, showOnLanding) {
    try {
      const res = await fetch('/api/superadmin/restaurants', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ ownerId, showOnLanding })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        const t = allTenants.find(x => x.id === ownerId);
        if (t) t.showOnLanding = showOnLanding;
        window.showToast('Landing showcase updated');
      } else {
        window.showToast?.(data.error?.message || 'Failed to update showcase', 'error');
      }
    } catch (e) {
      window.showToast?.('Error updating landing showcase', 'error');
    }
  }

  function confirmDeleteTenant(id) {
    const target = allTenants.find(x => x.id === id);
    const name = target?.restaurantName || target?.username || 'this tenant';
    document.getElementById('del-modal-title').textContent = `Delete "${name}"?`;
    document.getElementById('del-modal-desc').textContent = `This will permanently delete @${target?.username || 'tenant'} and all its rooms, tables, menu items, bookings, and order history.`;
    document.getElementById('del-confirm-btn').onclick = () => executeDeleteTenant(id);
    window.openSaDialog('delete-tenant-modal');
  }

  async function executeDeleteTenant(id) {
    const btn = document.getElementById('del-confirm-btn');
    btn.disabled = true;
    btn.textContent = 'Deleting...';
    try {
      const res = await fetch('/api/superadmin/restaurants/' + encodeURIComponent(id), {
        method: 'DELETE',
        headers: window.getAuthHeader(),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.closeSaDialog('delete-tenant-modal');
        window.showToast('Tenant removed');
        loadRestaurants();
      } else {
        window.showToast?.(data.error?.message || 'Failed to remove tenant', 'error');
      }
    } catch (e) {
      window.showToast?.('Error deleting tenant', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Delete Forever';
    }
  }

  function exportTenantsCsv() {
    const rows = currentFiltered.length ? currentFiltered : allTenants;
    if (!rows.length) {
      window.showToast?.('No tenants to export', 'error');
      return;
    }
    const headers = ['Property', 'Username', 'Type', 'Status', 'Owner', 'Email', 'Plan', 'MonthlyPrice', 'Tables', 'Rooms', 'Orders', 'GMV', 'Takeaway'];
    const csvEscape = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
    const lines = [headers.join(',')].concat(rows.map(r => [
      csvEscape(r.restaurantName),
      csvEscape(r.username),
      csvEscape(r.businessType),
      csvEscape(r.subscriptionStatus || 'active'),
      csvEscape(r.ownerName),
      csvEscape(r.email),
      csvEscape(r.plan?.tier || 'UNASSIGNED'),
      csvEscape(formatPlanPrice(r.plan?.price || 0)),
      r._count?.tables || 0,
      r._count?.rooms || 0,
      r._count?.orders || 0,
      (r.gmvRevenue || 0).toFixed(2),
      r.takeawayEnabled ? 'Yes' : 'No',
    ].join(',')));

    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `vyora-tenants-${new Date().toISOString().slice(0, 10)}.csv`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    window.showToast('CSV exported cleanly');
  }
</script>
@endsection
