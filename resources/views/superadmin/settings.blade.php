@extends('layouts.superadmin')

@section('title', 'Plans & SaaS Settings — ' . \App\Models\PlatformSetting::get('platform_name', 'Vyora') . ' Admin')
@section('breadcrumb', 'Plans & Settings')
@section('page_title', 'SaaS Customizations, Tiers & Diagnostics')

@section('topbar_actions')
  <button type="button" onclick="openPlanModal()" class="btn-brand px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 min-h-[40px]">
    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
    <span>Create Tier</span>
  </button>
@endsection

@push('styles')
<style>
  .sa-tablist {
    display: flex;
    overflow-x: auto;
    gap: 0.25rem;
    scrollbar-width: none;
    border-bottom: 1px solid rgba(6, 40, 30, 0.10);
  }
  .sa-tablist::-webkit-scrollbar { display: none; }
  .sa-tab {
    position: relative;
    flex: none;
    padding: 0.75rem 1rem;
    font-size: 12px;
    font-weight: 600;
    color: #445750;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    min-height: 44px;
    transition: color 0.18s ease;
    cursor: pointer;
  }
  .sa-tab:hover { color: #0F1C18; }
  .sa-tab[aria-selected="true"] { color: #064E3B; }
  .sa-tab[aria-selected="true"]::after {
    content: "";
    position: absolute;
    inset: auto 0 0;
    border-block-end: 3px solid #064E3B;
  }
</style>
@endpush

@section('superadmin_content')
<div class="space-y-6">
  <!-- Main Layered Settings Container -->
  <div class="ui-tray rounded-[24px] p-2">
    <div class="ui-sheet rounded-[18px] p-4 sm:p-6">
      <!-- WAI-ARIA Tablist -->
      <div role="tablist" aria-label="SaaS configuration sections" class="sa-tablist" id="settings-tablist">
        <button type="button" role="tab" id="tab-btn-branding" aria-selected="true" tabindex="0" data-tab="branding" data-panel="tab-pane-branding" class="sa-tab">
          <i data-lucide="palette" class="w-4 h-4"></i>
          <span>Branding &amp; White-Label</span>
        </button>
        <button type="button" role="tab" id="tab-btn-plans" aria-selected="false" tabindex="-1" data-tab="plans" data-panel="tab-pane-plans" class="sa-tab">
          <i data-lucide="layers" class="w-4 h-4"></i>
          <span>Subscription Plans</span>
        </button>
        <button type="button" role="tab" id="tab-btn-gateways" aria-selected="false" tabindex="-1" data-tab="gateways" data-panel="tab-pane-gateways" class="sa-tab">
          <i data-lucide="credit-card" class="w-4 h-4"></i>
          <span>Billing &amp; Gateways</span>
        </button>
        <button type="button" role="tab" id="tab-btn-realtime" aria-selected="false" tabindex="-1" data-tab="realtime" data-panel="tab-pane-realtime" class="sa-tab">
          <i data-lucide="cpu" class="w-4 h-4"></i>
          <span>Live Sync &amp; Diagnostics</span>
        </button>
      </div>

      <!-- 1. Branding & White-Label Tab -->
      <div role="tabpanel" id="tab-pane-branding" aria-labelledby="tab-btn-branding" tabindex="0">
        <div class="pt-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
          <form onsubmit="saveSettings(event)" class="lg:col-span-8 space-y-4">
            <div>
              <h2 class="font-display font-bold text-base sm:text-lg text-ink">Platform Identity &amp; White-Label Controls</h2>
              <p class="text-xs text-inkSecondary">Customize your SaaS product brand, default currency, support channels, and trial rules.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="set-platform-name" class="block text-xs font-semibold text-ink mb-1">Platform Brand Name *</label>
                <input type="text" id="set-platform-name" oninput="updateBrandPreview()" required placeholder="e.g. Vyora" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink">
              </div>
              <div>
                <label for="set-tagline" class="block text-xs font-semibold text-ink mb-1">Tagline / Headline</label>
                <input type="text" id="set-tagline" oninput="updateBrandPreview()" placeholder="e.g. Unified OS for Stays & Dining" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="set-support-email" class="block text-xs font-semibold text-ink mb-1">Support Email Address</label>
                <input type="email" id="set-support-email" placeholder="support@vyora.com" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink">
              </div>
              <div>
                <label for="set-support-phone" class="block text-xs font-semibold text-ink mb-1">Support Phone / WhatsApp</label>
                <x-phone-input id="set-support-phone" variant="canvas" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div>
                <label for="set-currency-symbol" class="block text-xs font-semibold text-ink mb-1">Currency Symbol *</label>
                <input type="text" id="set-currency-symbol" oninput="updateBrandPreview()" required placeholder="₹" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink font-mono">
              </div>
              <div>
                <label for="set-currency-code" class="block text-xs font-semibold text-ink mb-1">Currency Code *</label>
                <input type="text" id="set-currency-code" oninput="updateBrandPreview()" required placeholder="INR" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink font-mono">
              </div>
              <div>
                <label for="set-trial-days" class="block text-xs font-semibold text-ink mb-1">Default Trial (Days)</label>
                <input type="number" id="set-trial-days" value="14" min="0" max="365" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink font-mono">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="set-primary-color" class="block text-xs font-semibold text-ink mb-1">Primary Brand Color</label>
                <div class="flex items-center gap-2">
                  <input type="color" id="set-primary-color" value="#034d37" oninput="updateBrandPreview()" class="w-11 h-10 p-1 rounded-xl border border-emerald-950/15 bg-canvas cursor-pointer">
                  <input type="text" id="set-primary-hex" oninput="document.getElementById('set-primary-color').value=this.value;updateBrandPreview()" value="#034d37" class="flex-1 px-3 py-2 text-xs font-mono bg-canvas border border-emerald-950/15 rounded-xl text-ink">
                </div>
              </div>
              <div>
                <label for="set-accent-color" class="block text-xs font-semibold text-ink mb-1">Secondary Accent Color</label>
                <div class="flex items-center gap-2">
                  <input type="color" id="set-accent-color" value="#c5a880" oninput="updateBrandPreview()" class="w-11 h-10 p-1 rounded-xl border border-emerald-950/15 bg-canvas cursor-pointer">
                  <input type="text" id="set-accent-hex" oninput="document.getElementById('set-accent-color').value=this.value;updateBrandPreview()" value="#c5a880" class="flex-1 px-3 py-2 text-xs font-mono bg-canvas border border-emerald-950/15 rounded-xl text-ink">
                </div>
              </div>
            </div>

            <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 flex items-center justify-between gap-4">
              <div>
                <h3 class="text-xs font-bold text-ink">Allow Public Tenant Self-Registration</h3>
                <p class="text-[11px] text-inkSecondary">When disabled, new venues can only be provisioned by Super Admin.</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" id="set-allow-registration" class="sr-only peer" checked>
                <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-700"></div>
              </label>
            </div>

            <div class="flex justify-end pt-2">
              <button type="submit" class="btn-brand px-6 py-2.5 rounded-xl text-xs font-bold min-h-[42px]">Save Branding Customizations</button>
            </div>
          </form>

          <!-- Live White-Label Preview Card -->
          <div class="lg:col-span-4 space-y-3">
            <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-inkMuted">Live Portal Preview</p>
            <div class="p-4 rounded-2xl bg-canvas border border-emerald-950/10 space-y-4">
              <div class="p-4 rounded-xl bg-white shadow-layer-1 space-y-3">
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <x-vyora-logo size="sm" />
                    <span id="prev-brand-name" class="font-display font-extrabold text-base text-ink">Vyora</span>
                  </div>
                  <span id="prev-currency-pill" class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold bg-brand-50 text-brand-700">₹ INR</span>
                </div>
                <p id="prev-tagline" class="text-xs text-inkSecondary">Unified OS for Stays &amp; Dining</p>
                <div class="flex items-center gap-2 pt-2">
                  <span id="prev-primary-btn" class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-white" style="background:#034d37">Primary CTA</span>
                  <span id="prev-accent-badge" class="px-2.5 py-1 rounded-lg text-[11px] font-bold" style="background:#c5a880;color:#0F1C18">Gold Accent</span>
                </div>
              </div>
              <p class="text-[11px] text-inkMuted leading-relaxed">Changes sync live to your public landing header, pricing calculator, and tenant onboarding defaults.</p>
            </div>

            <!-- Super Admin Security Card -->
            <div class="p-4 rounded-2xl bg-white border border-emerald-950/10 shadow-layer-1 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-ink flex items-center gap-1.5">
                  <i data-lucide="shield-check" class="w-4 h-4 text-brand-700 shrink-0"></i>
                  Admin Account Security
                </p>
                <p class="text-[11px] text-inkSecondary mt-0.5">Update your Super Admin login password.</p>
              </div>
              <button type="button" onclick="window.openSaPasswordModal()" class="btn-surface px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shrink-0 min-h-[40px]">
                <i data-lucide="key-round" class="w-3.5 h-3.5 text-brand-700"></i>
                Change Password
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Subscription Plans Manager Tab -->
      <div role="tabpanel" id="tab-pane-plans" aria-labelledby="tab-btn-plans" hidden="until-found">
        <div class="pt-6 space-y-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h2 class="font-display font-bold text-base sm:text-lg text-ink">SaaS Subscription Tiers &amp; MRR</h2>
              <p class="text-xs text-inkSecondary">Configure Monthly and Half-Yearly billing cycles &amp; pricing for Restaurants, Hotels, and Combo properties. Changes reflect on the public homepage.</p>
            </div>
            <button type="button" onclick="openPlanModal()" class="btn-brand px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5 min-h-[40px]">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              <span>Create New Tier</span>
            </button>
          </div>

          <div id="plans-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="col-span-full p-8 text-center text-xs text-inkMuted">Loading subscription plans...</div>
          </div>
        </div>
      </div>

      <!-- 3. Billing & Gateways Tab -->
      <div role="tabpanel" id="tab-pane-gateways" aria-labelledby="tab-btn-gateways" hidden="until-found">
        <div class="pt-6 max-w-3xl space-y-5">
          <div>
            <h2 class="font-display font-bold text-base sm:text-lg text-ink">Payment Gateways &amp; Commission Controls</h2>
            <p class="text-xs text-inkSecondary">Configure tenant plan checkout gateways and platform service fee splits.</p>
          </div>

          <form onsubmit="saveSettings(event)" class="space-y-5">
            <div>
              <label for="set-gateway-mode" class="block text-xs font-semibold text-ink mb-1.5">Active SaaS Billing Gateway</label>
              <select id="set-gateway-mode" class="w-full px-3 py-2.5 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 focus:bg-white text-ink font-medium">
                <option value="manual">Manual / Offline Bank Transfer &amp; Invoice</option>
                <option value="stripe">Stripe Connect (Global Cards &amp; Apple Pay)</option>
                <option value="razorpay">Razorpay (India UPI, Cards, Netbanking)</option>
              </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div>
                <label for="set-commission-percent" class="block text-xs font-semibold text-ink mb-1">Service Commission (%)</label>
                <input type="number" step="0.1" id="set-commission-percent" placeholder="0.0" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink font-mono">
              </div>
              <div>
                <label for="set-terms-url" class="block text-xs font-semibold text-ink mb-1">Terms of Service URL</label>
                <input type="text" id="set-terms-url" placeholder="/terms" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              </div>
              <div>
                <label for="set-privacy-url" class="block text-xs font-semibold text-ink mb-1">Privacy Policy URL</label>
                <input type="text" id="set-privacy-url" placeholder="/privacy" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              </div>
            </div>

            <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 space-y-3">
              <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-ink">Stripe Gateway Keys</h3>
                <span id="badge-stripe-ready" class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-white border border-emerald-950/10 text-inkMuted">Optional</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label for="set-stripe-pub" class="block text-[11px] text-inkSecondary mb-1">Publishable Key</label>
                  <input type="text" id="set-stripe-pub" placeholder="pk_live_..." class="w-full px-3 py-2 text-xs font-mono bg-white border border-emerald-950/15 rounded-xl focus:outline-none text-ink">
                </div>
                <div>
                  <label for="set-stripe-sec" class="block text-[11px] text-inkSecondary mb-1">Secret Key</label>
                  <input type="password" id="set-stripe-sec" placeholder="sk_live_..." class="w-full px-3 py-2 text-xs font-mono bg-white border border-emerald-950/15 rounded-xl focus:outline-none text-ink">
                </div>
              </div>
            </div>

            <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 space-y-3">
              <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-ink">Razorpay Gateway Keys</h3>
                <span id="badge-rzp-ready" class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-white border border-emerald-950/10 text-inkMuted">Optional</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label for="set-rzp-id" class="block text-[11px] text-inkSecondary mb-1">Key ID</label>
                  <input type="text" id="set-rzp-id" placeholder="rzp_live_..." class="w-full px-3 py-2 text-xs font-mono bg-white border border-emerald-950/15 rounded-xl focus:outline-none text-ink">
                </div>
                <div>
                  <label for="set-rzp-sec" class="block text-[11px] text-inkSecondary mb-1">Key Secret</label>
                  <input type="password" id="set-rzp-sec" placeholder="••••••••" class="w-full px-3 py-2 text-xs font-mono bg-white border border-emerald-950/15 rounded-xl focus:outline-none text-ink">
                </div>
              </div>
            </div>

            <div class="flex justify-end pt-2">
              <button type="submit" class="btn-brand px-6 py-2.5 rounded-xl text-xs font-bold min-h-[42px]">Save Billing Settings</button>
            </div>
          </form>
        </div>
      </div>

      <!-- 4. Live Sync & Infrastructure Diagnostics Tab -->
      <div role="tabpanel" id="tab-pane-realtime" aria-labelledby="tab-btn-realtime" hidden="until-found">
        <div class="pt-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
          <form onsubmit="saveSettings(event)" class="lg:col-span-6 space-y-4">
            <div>
              <h2 class="font-display font-bold text-base sm:text-lg text-ink">Real-Time WebSocket Channels</h2>
              <p class="text-xs text-inkSecondary">Manage Pusher keys for KDS tickets, room service alerts, and housekeeping dispatch.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="set-pusher-id" class="block text-xs font-semibold text-ink mb-1">App ID *</label>
                <input type="text" id="set-pusher-id" required placeholder="2188435" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              </div>
              <div>
                <label for="set-pusher-cluster" class="block text-xs font-semibold text-ink mb-1">Cluster *</label>
                <input type="text" id="set-pusher-cluster" required placeholder="ap2" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="set-pusher-key" class="block text-xs font-semibold text-ink mb-1">App Key *</label>
                <input type="text" id="set-pusher-key" required class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              </div>
              <div>
                <label for="set-pusher-secret" class="block text-xs font-semibold text-ink mb-1">App Secret *</label>
                <input type="password" id="set-pusher-secret" required placeholder="••••••••" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              </div>
            </div>

            <div class="flex justify-end pt-2">
              <button type="submit" class="btn-brand px-6 py-2.5 rounded-xl text-xs font-bold min-h-[42px]">Save Real-Time Keys</button>
            </div>
          </form>

          <!-- Live System Health Diagnostics -->
          <div class="lg:col-span-6 p-5 rounded-2xl bg-canvas border border-emerald-950/10 space-y-4">
            <div class="flex items-center justify-between">
              <div>
                <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Live Telemetry</span>
                <h3 class="font-display font-bold text-base text-ink">Runtime &amp; Database Diagnostics</h3>
              </div>
              <button type="button" onclick="loadHealthDiagnostics()" class="btn-surface px-3 py-1.5 rounded-lg text-[11px] font-semibold">Run Check</button>
            </div>

            <div id="sa-health-panel" class="space-y-3 text-xs">
              <div class="p-6 text-center text-inkMuted">Checking server runtime &amp; database...</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Plan Modal (Native <dialog closedby="any">) -->
<dialog id="plan-modal" closedby="any" aria-labelledby="plan-modal-title" class="sa-dialog" style="--dialog-max-w: 34rem;">
  <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[20px] p-6 max-h-[88vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3.5 border-b border-emerald-950/10 mb-4">
        <h2 id="plan-modal-title" class="font-display font-bold text-lg text-ink">Create Subscription Tier</h2>
        <button type="button" onclick="closeSaDialog('plan-modal')" aria-label="Close plan modal" class="p-2 rounded-lg text-inkMuted hover:text-ink hover:bg-canvas min-h-[40px] min-w-[40px] flex items-center justify-center">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form onsubmit="submitPlanForm(event)" class="space-y-4">
        <input type="hidden" id="plan-form-id">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="plan-form-tier" class="block text-xs font-semibold text-ink mb-1">Tier Name *</label>
            <input type="text" id="plan-form-tier" required autofocus placeholder="e.g. PRO or ENTERPRISE" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
          </div>
          <div>
            <label for="plan-form-btype" class="block text-xs font-semibold text-ink mb-1">Business Target *</label>
            <select id="plan-form-btype" class="w-full px-3 py-2 text-sm bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
              <option value="RESTAURANT">Dining Restaurant</option>
              <option value="HOTEL">Hotel PMS</option>
              <option value="COMBO">Combo (Hotel + Restaurant)</option>
            </select>
          </div>
        </div>

        <div class="p-3.5 rounded-xl bg-canvas border border-emerald-950/10 space-y-2">
          <span class="block text-xs font-semibold text-ink">Billing Cycles Enabled *</span>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-white border border-emerald-950/10 cursor-pointer min-h-[42px]">
              <input type="checkbox" id="plan-form-allow-monthly" checked onchange="syncPlanBillingFields()" class="rounded border-emerald-950/20 text-brand-700 w-4 h-4">
              <div>
                <span class="block text-xs font-bold text-ink">Monthly Billing</span>
                <span class="block text-[10px] text-inkMuted">Billed every 1 month</span>
              </div>
            </label>
            <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-white border border-emerald-950/10 cursor-pointer min-h-[42px]">
              <input type="checkbox" id="plan-form-allow-half-yearly" checked onchange="syncPlanBillingFields()" class="rounded border-emerald-950/20 text-brand-700 w-4 h-4">
              <div>
                <span class="block text-xs font-bold text-ink">Half-Yearly Billing</span>
                <span class="block text-[10px] text-inkMuted">Billed once every 6 months</span>
              </div>
            </label>
          </div>
          <p id="plan-cycle-error" class="hidden text-[11px] font-semibold text-red-600">Select at least one billing cycle (Monthly or Half-Yearly).</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div id="plan-monthly-wrap">
            <label id="plan-price-label" for="plan-form-price" class="block text-xs font-semibold text-ink mb-1">Monthly Price (₹)</label>
            <input type="number" step="0.01" min="0" id="plan-form-price" value="0.00" oninput="onMonthlyPlanPriceInput()" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
          </div>
          <div id="plan-hy-wrap">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label id="plan-hy-price-label" for="plan-form-half-yearly-price" class="block text-xs font-semibold text-ink">Half-Yearly 6-Mo Price (₹)</label>
              <button type="button" onclick="autoFillHalfYearlyPrice()" class="text-[10px] font-mono font-bold text-brand-700 hover:underline">Auto -15%</button>
            </div>
            <input type="number" step="0.01" min="0" id="plan-form-half-yearly-price" value="0.00" oninput="onHalfYearlyPlanPriceInput()" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="plan-form-tables" class="block text-xs font-semibold text-ink mb-1">Max Tables (0 = ∞)</label>
            <input type="number" id="plan-form-tables" value="10" oninput="syncPlanFeaturesInput()" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
          </div>
          <div>
            <label for="plan-form-rooms" class="block text-xs font-semibold text-ink mb-1">Max Rooms (0 = ∞)</label>
            <input type="number" id="plan-form-rooms" value="0" oninput="syncPlanFeaturesInput()" class="w-full px-3 py-2 text-sm font-mono bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink">
          </div>
        </div>

        <div id="plan-hy-preview" class="px-3.5 py-2.5 rounded-xl bg-brand-50/70 border border-brand-200/80 text-xs font-mono text-brand-800">
          Half-Yearly (6 mo): ₹0.00/mo • ₹0.00 billed every 6 months
        </div>

        <div>
          <label for="plan-form-features" class="block text-xs font-semibold text-ink mb-1">Features (One per line)</label>
          <textarea id="plan-form-features" rows="4" placeholder="Unified Hotel PMS & Restaurant POS&#10;Up to 25 Tables & 30 Rooms&#10;Real-time KDS Kitchen Tickets" class="w-full px-3 py-2 text-xs bg-canvas border border-emerald-950/15 rounded-xl focus:outline-none focus:border-brand-700 text-ink"></textarea>
        </div>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-emerald-950/10">
          <button type="button" onclick="closeSaDialog('plan-modal')" class="btn-surface px-4 py-2 rounded-xl text-xs font-semibold min-h-[40px]">Cancel</button>
          <button type="submit" class="btn-brand px-5 py-2 rounded-xl text-xs font-bold min-h-[40px]">Save Tier</button>
        </div>
      </form>
    </div>
  </div>
</dialog>

<!-- Delete Plan Confirm Dialog -->
<dialog id="delete-plan-modal" closedby="any" aria-labelledby="del-plan-title" class="sa-dialog" style="--dialog-max-w: 26rem;">
  <div class="ui-tray rounded-[24px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[18px] p-6 space-y-4">
      <div>
        <h2 id="del-plan-title" class="font-display font-bold text-base text-ink">Delete Subscription Plan?</h2>
        <p id="del-plan-desc" class="text-xs text-inkSecondary mt-1">Assigned properties will keep their account access until reassigned.</p>
      </div>
      <div class="flex justify-end gap-2.5 pt-2 border-t border-emerald-950/10">
        <button type="button" onclick="closeSaDialog('delete-plan-modal')" autofocus class="btn-surface px-4 py-2 rounded-xl text-xs font-bold min-h-[40px]">Cancel</button>
        <button type="button" id="del-plan-confirm-btn" class="px-4 py-2 rounded-xl text-xs font-bold bg-red-600 hover:bg-red-700 text-white min-h-[40px]">Delete Tier</button>
      </div>
    </div>
  </div>
</dialog>

<script>
  let currentSettings = {};
  let currentPlans = [];
  let settingsLoaded = false;

  function escHtml(str) { return window.escHtml(str); }

  function setupSettingsTabs() {
    const tablist = document.getElementById('settings-tablist');
    const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
    const panels = tabs.map(t => document.getElementById(t.dataset.panel));

    window.switchTab = function(tabName, moveFocus = false) {
      const targetTab = tabs.find(t => t.dataset.tab === tabName) || tabs[0];
      tabs.forEach((t, idx) => {
        const selected = t === targetTab;
        t.setAttribute('aria-selected', selected ? 'true' : 'false');
        t.setAttribute('tabindex', selected ? '0' : '-1');
        const p = panels[idx];
        if (selected) {
          p.removeAttribute('hidden');
          p.setAttribute('tabindex', '0');
        } else {
          p.setAttribute('hidden', 'until-found');
          p.removeAttribute('tabindex');
        }
      });
      targetTab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
      if (moveFocus) targetTab.focus();
      if (tabName === 'realtime') loadHealthDiagnostics();
    };

    tabs.forEach((t, idx) => {
      t.addEventListener('click', () => window.switchTab(t.dataset.tab));
      t.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') {
          e.preventDefault();
          window.switchTab(tabs[(idx + 1) % tabs.length].dataset.tab, true);
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault();
          window.switchTab(tabs[(idx - 1 + tabs.length) % tabs.length].dataset.tab, true);
        }
      });
    });

    panels.forEach((p, idx) => {
      p.addEventListener('beforematch', () => window.switchTab(tabs[idx].dataset.tab));
    });

    const params = new URLSearchParams(window.location.search);
    const reqTab = params.get('tab') || (window.location.hash ? window.location.hash.slice(1) : '');
    if (reqTab) window.switchTab(reqTab);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    setupSettingsTabs();
    await loadSettings();
    loadPlans();
    loadHealthDiagnostics();
  });

  function updateBrandPreview() {
    const name = document.getElementById('set-platform-name')?.value || 'Vyora';
    const tag = document.getElementById('set-tagline')?.value || 'Unified OS for Stays & Dining';
    const sym = document.getElementById('set-currency-symbol')?.value || '₹';
    const code = document.getElementById('set-currency-code')?.value || 'INR';
    const pri = document.getElementById('set-primary-color')?.value || '#034d37';
    const acc = document.getElementById('set-accent-color')?.value || '#c5a880';

    document.getElementById('set-primary-hex').value = pri;
    document.getElementById('set-accent-hex').value = acc;
    document.getElementById('prev-brand-name').textContent = name;
    document.getElementById('prev-tagline').textContent = tag;
    document.getElementById('prev-currency-pill').textContent = `${sym} ${code}`;
    document.getElementById('prev-primary-btn').style.background = pri;
    document.getElementById('prev-accent-badge').style.background = acc;
  }

  async function loadSettings() {
    try {
      const res = await fetch('/api/superadmin/settings', { headers: window.getAuthHeader(), cache: 'no-store' });
      const data = await res.json();
      if (data.success && data.data) {
        currentSettings = data.data;
        settingsLoaded = true;
        document.getElementById('set-platform-name').value = currentSettings.platform_name ?? 'Vyora';
        document.getElementById('set-tagline').value = currentSettings.tagline ?? '';
        document.getElementById('set-support-email').value = currentSettings.support_email ?? '';
        window.vyoraSetPhoneValue('set-support-phone', currentSettings.support_phone ?? '');
        document.getElementById('set-currency-symbol').value = currentSettings.currency_symbol ?? '₹';
        document.getElementById('set-currency-code').value = currentSettings.currency_code ?? 'INR';
        document.getElementById('set-trial-days').value = currentSettings.default_trial_days ?? 14;
        document.getElementById('set-primary-color').value = currentSettings.primary_color ?? '#034d37';
        document.getElementById('set-accent-color').value = currentSettings.accent_color ?? '#c5a880';
        document.getElementById('set-allow-registration').checked = !!currentSettings.allow_self_registration;

        document.getElementById('set-gateway-mode').value = currentSettings.payment_gateway_mode || 'manual';
        document.getElementById('set-commission-percent').value = currentSettings.commission_percent ?? 0;
        document.getElementById('set-terms-url').value = currentSettings.terms_url ?? '/terms';
        document.getElementById('set-privacy-url').value = currentSettings.privacy_url ?? '/privacy';
        document.getElementById('set-stripe-pub').value = currentSettings.stripe_public_key ?? '';
        document.getElementById('set-stripe-sec').value = currentSettings.stripe_secret_key ?? '';
        document.getElementById('set-rzp-id').value = currentSettings.razorpay_key_id ?? '';
        document.getElementById('set-rzp-sec').value = currentSettings.razorpay_key_secret ?? '';

        document.getElementById('set-pusher-id').value = currentSettings.pusher_app_id ?? '';
        document.getElementById('set-pusher-cluster').value = currentSettings.pusher_app_cluster ?? 'ap2';
        document.getElementById('set-pusher-key').value = currentSettings.pusher_app_key ?? '';
        document.getElementById('set-pusher-secret').value = currentSettings.pusher_app_secret ?? '';

        const stripeReady = !!(currentSettings.stripe_public_key && currentSettings.stripe_secret_key);
        const rzpReady = !!(currentSettings.razorpay_key_id && currentSettings.razorpay_key_secret);
        document.getElementById('badge-stripe-ready').textContent = stripeReady ? 'Configured' : 'Not configured';
        document.getElementById('badge-rzp-ready').textContent = rzpReady ? 'Configured' : 'Not configured';

        const priceLabel = document.getElementById('plan-price-label');
        if (priceLabel) priceLabel.textContent = `Price / Month (${currentSettings.currency_symbol || '₹'})`;
        updateBrandPreview();
      }
    } catch (err) {
      window.showToast?.('Failed to load platform settings', 'error');
    }
  }

  async function saveSettings(e) {
    e.preventDefault();
    if (!settingsLoaded) {
      window.showToast?.('Please wait for settings to finish loading', 'error');
      return;
    }

    const trialRaw = parseInt(document.getElementById('set-trial-days').value, 10);
    const commRaw = parseFloat(document.getElementById('set-commission-percent').value);

    const payload = {
      platform_name: document.getElementById('set-platform-name').value.trim(),
      tagline: document.getElementById('set-tagline').value.trim(),
      support_email: document.getElementById('set-support-email').value.trim(),
      support_phone: window.vyoraGetPhoneValue('set-support-phone'),
      currency_symbol: document.getElementById('set-currency-symbol').value.trim(),
      currency_code: document.getElementById('set-currency-code').value.trim(),
      primary_color: document.getElementById('set-primary-color').value,
      accent_color: document.getElementById('set-accent-color').value,
      default_trial_days: Number.isNaN(trialRaw) ? 14 : trialRaw,
      allow_self_registration: document.getElementById('set-allow-registration').checked,
      payment_gateway_mode: document.getElementById('set-gateway-mode').value,
      commission_percent: Number.isNaN(commRaw) ? 0.0 : commRaw,
      terms_url: document.getElementById('set-terms-url').value.trim(),
      privacy_url: document.getElementById('set-privacy-url').value.trim(),
      stripe_public_key: document.getElementById('set-stripe-pub').value.trim(),
      stripe_secret_key: document.getElementById('set-stripe-sec').value.trim(),
      razorpay_key_id: document.getElementById('set-rzp-id').value.trim(),
      razorpay_key_secret: document.getElementById('set-rzp-sec').value.trim(),
      pusher_app_id: document.getElementById('set-pusher-id').value.trim(),
      pusher_app_cluster: document.getElementById('set-pusher-cluster').value.trim(),
      pusher_app_key: document.getElementById('set-pusher-key').value.trim(),
      pusher_app_secret: document.getElementById('set-pusher-secret').value.trim(),
    };

    try {
      const res = await fetch('/api/superadmin/settings', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        currentSettings = { ...currentSettings, ...payload };
        renderPlans();
        window.showToast('Platform customizations saved!', 'success');
      } else {
        window.showToast?.(data.error?.message || 'Failed to save settings', 'error');
      }
    } catch (err) {
      window.showToast?.('Error communicating with server', 'error');
    }
  }

  async function loadPlans() {
    try {
      const res = await fetch('/api/superadmin/plans', { headers: window.getAuthHeader(), cache: 'no-store' });
      const data = await res.json();
      if (data.success) {
        currentPlans = data.data || [];
        renderPlans();
      }
    } catch (err) {
      console.error(err);
    }
  }

  function renderPlans() {
    const container = document.getElementById('plans-container');
    if (currentPlans.length === 0) {
      container.innerHTML = '<div class="col-span-full p-8 text-center text-xs text-inkMuted">No subscription plans configured yet.</div>';
      return;
    }

    const sym = currentSettings.currency_symbol || '₹';

    container.innerHTML = currentPlans.map(p => {
      const monthly = parseFloat(p.price || 0);
      const allowM = p.allow_monthly !== undefined ? !!p.allow_monthly : true;
      const allowHY = p.allow_half_yearly !== undefined ? !!p.allow_half_yearly : true;
      const hyTotal = p.half_yearly_price !== null && p.half_yearly_price !== undefined
        ? parseFloat(p.half_yearly_price)
        : Math.round(monthly * 6 * 0.85 * 100) / 100;
      const hyMo = window.formatPlanPrice(hyTotal / 6);
      const hy6m = window.formatPlanPrice(hyTotal);
      const isFree = monthly <= 0 && hyTotal <= 0 && String(p.tier || '').toUpperCase() === 'FREE';
      const subs = p.subscriber_count ?? 0;
      const effectiveMonthlyForMrr = allowM && monthly > 0 ? monthly : (allowHY && hyTotal > 0 ? (hyTotal / 6) : 0);
      const tierMrr = window.formatMoney(effectiveMonthlyForMrr * subs, sym);

      const cycleBadges = [];
      if (allowM) cycleBadges.push('<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-mono font-bold">Monthly</span>');
      if (allowHY) cycleBadges.push('<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[9px] font-mono font-bold">Half-Yearly</span>');

      const mainFigure = !allowM && allowHY
        ? `<span class="font-display text-2xl font-extrabold text-ink tabular-nums">${escHtml(sym)}${hy6m}</span><span class="font-mono text-[11px] text-inkMuted">/6 months</span>`
        : `<span class="font-display text-2xl font-extrabold text-ink tabular-nums">${escHtml(sym)}${window.formatPlanPrice(monthly)}</span><span class="font-mono text-[11px] text-inkMuted">/month</span>`;

      let subPriceNote = '';
      if (isFree) {
        subPriceNote = `<p class="text-[11px] text-inkMuted font-mono mt-0.5">Free forever starter tier</p>`;
      } else if (allowHY && allowM) {
        const saved = Math.max(0, Math.round((monthly * 6 - hyTotal) * 100) / 100);
        const saveTag = saved > 0 ? ` • Save ${escHtml(sym)}${window.formatPlanPrice(saved)}` : '';
        subPriceNote = `<p class="text-[11px] text-brand-700 font-semibold mt-0.5 font-mono">Half-Yearly (6 mo): ${escHtml(sym)}${hy6m} (${escHtml(sym)}${hyMo}/mo${saveTag})</p>`;
      } else if (allowHY) {
        subPriceNote = `<p class="text-[11px] text-brand-700 font-semibold mt-0.5 font-mono">Half-Yearly only (${escHtml(sym)}${hyMo}/mo equivalent)</p>`;
      } else {
        subPriceNote = `<p class="text-[11px] text-inkMuted font-mono mt-0.5">Monthly billing only</p>`;
      }

      return `
      <div class="p-5 rounded-2xl bg-canvas border border-emerald-950/10 flex flex-col justify-between gap-4">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="px-2.5 py-0.5 rounded-full bg-brand-700 text-white font-mono text-[10px] font-bold uppercase tracking-wider">${escHtml(p.tier)}</span>
            <span class="font-mono text-[10px] font-bold text-inkMuted uppercase">${escHtml(p.business_type)}</span>
          </div>

          <div class="mt-2.5 flex flex-wrap items-center gap-1">${cycleBadges.join('')}</div>

          <div class="mt-2.5 flex items-baseline gap-1">
            ${mainFigure}
          </div>
          ${subPriceNote}

          <div class="mt-3 p-2.5 rounded-xl bg-white border border-emerald-950/5 flex items-center justify-between text-[11px] font-mono">
            <span class="text-inkSecondary"><strong>${subs}</strong> venue${subs === 1 ? '' : 's'}</span>
            <span class="font-bold text-brand-700">MRR: ${tierMrr}</span>
          </div>

          <div class="mt-3 text-xs text-inkSecondary space-y-1.5">
            <p class="flex items-center gap-2">
              <i data-lucide="layout-grid" class="w-3.5 h-3.5 text-brand-700 shrink-0"></i>
              <span>Max Tables: <strong class="font-mono text-ink">${p.max_tables > 0 ? p.max_tables : 'Unlimited'}</strong></span>
            </p>
            <p class="flex items-center gap-2">
              <i data-lucide="hotel" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
              <span>Max Rooms: <strong class="font-mono text-ink">${p.max_rooms > 0 ? p.max_rooms : 'Unlimited'}</strong></span>
            </p>
          </div>

          ${Array.isArray(p.features) && p.features.length > 0 ? `
            <ul class="mt-3 text-[11px] text-inkSecondary space-y-1 border-t border-emerald-950/10 pt-2.5">
              ${p.features.map(f => `<li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i> <span>${escHtml(syncPlanFeatureLine(f, p.max_tables, p.max_rooms))}</span></li>`).join('')}
            </ul>
          ` : ''}
        </div>

        <div class="flex items-center justify-between gap-2 pt-3 border-t border-emerald-950/10">
          <button type="button" onclick="duplicatePlanById('${escHtml(p.id)}')" class="text-[11px] font-semibold text-inkMuted hover:text-ink transition">Duplicate</button>
          <div class="flex items-center gap-1.5">
            <button type="button" onclick="openPlanModalById('${escHtml(p.id)}')" class="btn-surface px-3 py-1.5 rounded-lg text-xs font-semibold min-h-[34px]">Edit</button>
            <button type="button" onclick="confirmDeletePlan('${escHtml(p.id)}')" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-xs font-semibold text-red-700 min-h-[34px]">Delete</button>
          </div>
        </div>
      </div>
    `;
    }).join('');
    if (window.lucide) lucide.createIcons();
  }

  function syncPlanFeatureLine(line, maxTables, maxRooms) {
    const t = parseInt(maxTables, 10) || 0;
    const r = parseInt(maxRooms, 10) || 0;
    const tText = t > 0 ? `Up to ${t} tables` : 'Unlimited tables';
    const rText = r > 0 ? `Up to ${r} rooms` : 'Unlimited rooms';
    const rShort = r > 0 ? `${r} rooms` : 'Unlimited rooms';
    return String(line || '')
      .replace(/(?:Up to \d+|Unlimited)\s+tables?\s*&\s*(?:\d+|Unlimited)\s+rooms?/gi, `${tText} & ${rShort}`)
      .replace(/\b(?:Up to \d+|Unlimited)\s+tables?\b/gi, tText)
      .replace(/\b(?:Up to \d+|Unlimited)\s+rooms?\b/gi, rText);
  }

  function syncPlanFeaturesInput() {
    const ta = document.getElementById('plan-form-features');
    if (!ta || !ta.value.trim()) return;
    const maxT = parseInt(document.getElementById('plan-form-tables')?.value, 10) || 0;
    const maxR = parseInt(document.getElementById('plan-form-rooms')?.value, 10) || 0;
    ta.value = ta.value.split('\n').map(l => syncPlanFeatureLine(l, maxT, maxR)).join('\n');
  }

  let halfYearlyPriceDirty = false;

  function syncPlanBillingFields() {
    const allowM = document.getElementById('plan-form-allow-monthly')?.checked;
    const allowHY = document.getElementById('plan-form-allow-half-yearly')?.checked;
    const priceInput = document.getElementById('plan-form-price');
    const hyInput = document.getElementById('plan-form-half-yearly-price');
    const monthlyWrap = document.getElementById('plan-monthly-wrap');
    const hyWrap = document.getElementById('plan-hy-wrap');
    const errEl = document.getElementById('plan-cycle-error');

    if (errEl) errEl.classList.toggle('hidden', !!(allowM || allowHY));
    if (priceInput) priceInput.disabled = !allowM;
    if (hyInput) hyInput.disabled = !allowHY;
    if (monthlyWrap) monthlyWrap.classList.toggle('opacity-50', !allowM);
    if (hyWrap) hyWrap.classList.toggle('opacity-50', !allowHY);

    if (allowHY && hyInput && !halfYearlyPriceDirty && (!hyInput.value || parseFloat(hyInput.value) === 0)) {
      const mVal = parseFloat(priceInput?.value || 0) || 0;
      if (mVal > 0) hyInput.value = (mVal * 6 * 0.85).toFixed(2);
    }
    updatePlanHalfYearlyPreview();
  }

  function onMonthlyPlanPriceInput() {
    const allowHY = document.getElementById('plan-form-allow-half-yearly')?.checked;
    const hyInput = document.getElementById('plan-form-half-yearly-price');
    const monthly = parseFloat(document.getElementById('plan-form-price')?.value || 0) || 0;
    if (allowHY && hyInput && !halfYearlyPriceDirty) {
      hyInput.value = (monthly * 6 * 0.85).toFixed(2);
    }
    updatePlanHalfYearlyPreview();
  }

  function onHalfYearlyPlanPriceInput() {
    halfYearlyPriceDirty = true;
    updatePlanHalfYearlyPreview();
  }

  function autoFillHalfYearlyPrice() {
    const monthly = parseFloat(document.getElementById('plan-form-price')?.value || 0) || 0;
    const hyInput = document.getElementById('plan-form-half-yearly-price');
    if (hyInput) {
      hyInput.value = (monthly * 6 * 0.85).toFixed(2);
      halfYearlyPriceDirty = false;
      updatePlanHalfYearlyPreview();
    }
  }

  function updatePlanHalfYearlyPreview() {
    const sym = currentSettings.currency_symbol || '₹';
    const allowM = document.getElementById('plan-form-allow-monthly')?.checked;
    const allowHY = document.getElementById('plan-form-allow-half-yearly')?.checked;
    const monthly = parseFloat(document.getElementById('plan-form-price')?.value || 0) || 0;
    const hyTotal = parseFloat(document.getElementById('plan-form-half-yearly-price')?.value || 0) || 0;
    const hyMo = window.formatPlanPrice(hyTotal / 6);
    const hy6m = window.formatPlanPrice(hyTotal);
    const previewEl = document.getElementById('plan-hy-preview');
    if (!previewEl) return;

    if (!allowM && !allowHY) {
      previewEl.textContent = 'Select at least one billing cycle (Monthly or Half-Yearly).';
      return;
    }
    const parts = [];
    if (allowM) parts.push(`Monthly: ${sym}${window.formatPlanPrice(monthly)}/mo`);
    if (allowHY) {
      const saveAmt = allowM && monthly > 0 ? Math.max(0, Math.round((monthly * 6 - hyTotal) * 100) / 100) : 0;
      const saveNote = saveAmt > 0 ? `, save ${sym}${window.formatPlanPrice(saveAmt)}` : '';
      parts.push(`Half-Yearly: ${sym}${hy6m} / 6 mo (${sym}${hyMo}/mo${saveNote})`);
    }
    previewEl.textContent = parts.join(' • ');
  }

  function openPlanModalById(id) {
    const plan = currentPlans.find(x => x.id === id) || null;
    openPlanModal(plan);
  }

  function duplicatePlanById(id) {
    const src = currentPlans.find(x => x.id === id);
    if (!src) return;
    openPlanModal({ ...src, id: '', tier: src.tier + '_COPY' });
  }

  function openPlanModal(plan = null) {
    const sym = currentSettings.currency_symbol || '₹';
    const priceLabel = document.getElementById('plan-price-label');
    if (priceLabel) priceLabel.textContent = `Monthly Price (${sym})`;
    const hyPriceLabel = document.getElementById('plan-hy-price-label');
    if (hyPriceLabel) hyPriceLabel.textContent = `Half-Yearly 6-Mo Price (${sym})`;

    const allowM = plan ? (plan.allow_monthly !== undefined ? !!plan.allow_monthly : true) : true;
    const allowHY = plan ? (plan.allow_half_yearly !== undefined ? !!plan.allow_half_yearly : true) : true;
    const monthlyVal = plan ? parseFloat(plan.price || 0) : 0;
    const hyVal = plan && plan.half_yearly_price !== null && plan.half_yearly_price !== undefined
      ? parseFloat(plan.half_yearly_price)
      : Math.round(monthlyVal * 6 * 0.85 * 100) / 100;

    document.getElementById('plan-form-id').value = plan ? (plan.id || '') : '';
    document.getElementById('plan-form-tier').value = plan ? plan.tier : '';
    document.getElementById('plan-form-btype').value = plan ? plan.business_type : 'RESTAURANT';
    document.getElementById('plan-form-allow-monthly').checked = allowM;
    document.getElementById('plan-form-allow-half-yearly').checked = allowHY;
    document.getElementById('plan-form-price').value = monthlyVal.toFixed(2);
    document.getElementById('plan-form-half-yearly-price').value = hyVal.toFixed(2);
    halfYearlyPriceDirty = !!(plan && plan.half_yearly_price !== null && plan.half_yearly_price !== undefined);

    document.getElementById('plan-form-tables').value = plan ? (plan.max_tables ?? 0) : '10';
    document.getElementById('plan-form-rooms').value = plan ? (plan.max_rooms ?? 0) : '0';
    document.getElementById('plan-form-features').value = plan && Array.isArray(plan.features) ? plan.features.join('\n') : '';
    syncPlanFeaturesInput();
    document.getElementById('plan-modal-title').textContent = (plan && plan.id) ? 'Edit Subscription Tier' : 'Create Subscription Tier';
    syncPlanBillingFields();
    window.openSaDialog('plan-modal');
  }

  async function submitPlanForm(e) {
    e.preventDefault();
    const allowMonthly = document.getElementById('plan-form-allow-monthly').checked;
    const allowHalfYearly = document.getElementById('plan-form-allow-half-yearly').checked;
    if (!allowMonthly && !allowHalfYearly) {
      document.getElementById('plan-cycle-error')?.classList.remove('hidden');
      window.showToast?.('Select Monthly, Half-Yearly, or both billing cycles.', 'error');
      return;
    }

    const monthlyPrice = allowMonthly ? (parseFloat(document.getElementById('plan-form-price').value) || 0) : 0;
    const halfYearlyPrice = allowHalfYearly ? (parseFloat(document.getElementById('plan-form-half-yearly-price').value) || 0) : null;

    const payload = {
      id: document.getElementById('plan-form-id').value || null,
      tier: document.getElementById('plan-form-tier').value.trim(),
      business_type: document.getElementById('plan-form-btype').value,
      allow_monthly: allowMonthly,
      allow_half_yearly: allowHalfYearly,
      price: monthlyPrice,
      half_yearly_price: halfYearlyPrice,
      max_tables: parseInt(document.getElementById('plan-form-tables').value, 10) || 0,
      max_rooms: parseInt(document.getElementById('plan-form-rooms').value, 10) || 0,
      features: document.getElementById('plan-form-features').value,
    };

    try {
      const res = await fetch('/api/superadmin/plans', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.closeSaDialog('plan-modal');
        window.showToast('Subscription plan saved!', 'success');
        loadPlans();
      } else {
        window.showToast?.(data.error?.message || 'Failed to save plan', 'error');
      }
    } catch (err) {
      window.showToast?.('Server error saving plan', 'error');
    }
  }

  function confirmDeletePlan(id) {
    const plan = currentPlans.find(x => x.id === id);
    document.getElementById('del-plan-title').textContent = `Delete ${plan?.tier || 'this'} (${plan?.business_type || ''})?`;
    document.getElementById('del-plan-confirm-btn').onclick = () => executeDeletePlan(id);
    window.openSaDialog('delete-plan-modal');
  }

  async function executeDeletePlan(id) {
    try {
      const res = await fetch('/api/superadmin/plans/' + encodeURIComponent(id), {
        method: 'DELETE',
        headers: window.getAuthHeader(),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.closeSaDialog('delete-plan-modal');
        window.showToast('Plan deleted');
        loadPlans();
      } else {
        window.showToast?.(data.error?.message || 'Failed to delete plan', 'error');
      }
    } catch (err) {
      window.showToast?.('Error deleting plan', 'error');
    }
  }

  async function loadHealthDiagnostics() {
    const box = document.getElementById('sa-health-panel');
    if (!box) return;
    try {
      const res = await fetch('/api/superadmin/health', { headers: window.getAuthHeader(), cache: 'no-store' });
      const json = await res.json();
      if (!res.ok || !json.success || !json.data) throw new Error('Health endpoint unavailable');
      const h = json.data;
      const dbSize = h.dbSizeBytes ? `${(h.dbSizeBytes / 1024).toFixed(1)} KB` : 'Connected';

      box.innerHTML = `
        <div class="grid grid-cols-2 gap-2.5">
          <div class="p-3 rounded-xl bg-white border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">PHP / Laravel</span>
            <p class="font-mono font-bold text-ink mt-0.5">${escHtml(h.phpVersion)} / ${escHtml(h.laravelVersion)}</p>
          </div>
          <div class="p-3 rounded-xl bg-white border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Database (${escHtml(h.dbDriver)})</span>
            <p class="font-mono font-bold text-emerald-700 mt-0.5">${escHtml(dbSize)}</p>
          </div>
          <div class="p-3 rounded-xl bg-white border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Pusher Live Sync</span>
            <p class="font-mono font-bold mt-0.5 ${h.pusherConfigured ? 'text-emerald-700' : 'text-amber-700'}">${h.pusherConfigured ? 'Ready (' + escHtml(h.pusherCluster) + ')' : 'Missing Keys'}</p>
          </div>
          <div class="p-3 rounded-xl bg-white border border-emerald-950/10">
            <span class="font-mono text-[10px] text-inkMuted uppercase">Storage Uploads</span>
            <p class="font-mono font-bold mt-0.5 ${h.uploadsWritable ? 'text-emerald-700' : 'text-red-600'}">${h.uploadsWritable ? 'Writable' : 'Read-Only'}</p>
          </div>
        </div>
        <div class="p-3 rounded-xl bg-white border border-emerald-950/10">
          <p class="font-mono text-[10px] uppercase text-inkMuted mb-2">Live Database Row Counts</p>
          <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 font-mono text-[11px]">
            ${Object.entries(h.tables || {}).map(([tbl, cnt]) => `
              <div class="px-2 py-1 rounded bg-canvas flex items-center justify-between">
                <span class="text-inkMuted truncate">${escHtml(tbl)}</span>
                <strong class="text-ink">${cnt}</strong>
              </div>
            `).join('')}
          </div>
        </div>
      `;
    } catch (e) {
      box.innerHTML = `<div class="p-4 text-center text-red-600 font-semibold">${escHtml(e.message)}</div>`;
    }
  }
</script>
@endsection
