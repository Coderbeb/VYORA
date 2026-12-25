@extends('layouts.dashboard')

@section('title', 'Property & Venue Settings - Vyora')
@section('page_title', 'Settings & Subscription')

@section('dashboard_content')
<style>
  /* Modern Web Guidance: Accessible Tablist with Horizontal Touch Scrolling */
  .settings-tablist {
    display: flex;
    overflow-x: auto;
    scroll-snap-type: inline proximity;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    -ms-overflow-style: none;
  }
  .settings-tablist::-webkit-scrollbar {
    display: none;
  }

  .settings-tab {
    flex: none;
    scroll-snap-align: start;
    position: relative;
    min-height: 44px; /* Mobile touch target standard */
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--text-secondary);
    border-radius: var(--radius-md);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
    cursor: pointer;
  }

  .settings-tab:hover {
    color: var(--text-primary);
    background-color: var(--bg-hover);
  }

  .settings-tab[aria-selected="true"] {
    color: var(--accent);
    background-color: var(--bg-surface);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
  }

  /* Accessible non-color indicator (WCAG 1.4.1) */
  .settings-tab[aria-selected="true"]::after {
    content: "";
    position: absolute;
    bottom: -1px;
    left: 20%;
    right: 20%;
    height: 2.5px;
    background-color: var(--accent);
    border-radius: 9999px;
  }

  /* Fade transitions for tab panels */
  .tab-panel {
    animation: fadeInPanel 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  }

  @keyframes fadeInPanel {
    from {
      opacity: 0;
      transform: translateY(4px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
</style>

<div class="space-y-6 max-w-5xl pb-16">

  <!-- Compact Venue Quick-Status Header (Mobile-Friendly) -->
  <div class="p-4 sm:p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div class="flex items-center gap-3 min-w-0">
      <div id="sett-avatar-box" class="w-12 h-12 rounded-[16px] bg-[var(--accent)] text-white font-bold text-lg flex items-center justify-center font-serif shrink-0 shadow-sm overflow-hidden border border-[var(--border)]">
        @if($owner && $owner->logo_url)
          <img src="{{ $owner->logo_url }}" alt="Logo" class="w-full h-full object-cover">
        @else
          <span id="sett-avatar">{{ strtoupper(substr($owner->restaurant_name ?? 'V', 0, 1)) }}</span>
        @endif
      </div>
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 flex-wrap">
          <h2 id="sett-rest-name-header" class="font-serif font-bold text-lg text-[var(--text-primary)] leading-tight truncate">
            {{ $owner->restaurant_name ?? 'Loading Venue...' }}
          </h2>
          <span id="sett-plan-badge" class="px-2 py-0.5 rounded-full bg-[var(--accent-glow)] text-[var(--accent)] font-bold text-[10px] uppercase tracking-wider shrink-0">
            {{ $owner && $owner->plan ? $owner->plan->tier . ' TIER' : 'FREE TIER' }}
          </span>
        </div>
        <div class="flex items-center gap-2 mt-0.5 text-xs text-[var(--text-muted)] flex-wrap">
          <span id="sett-username-header" class="font-mono text-[var(--accent)] font-medium">{{ '@' . ($owner->username ?? 'username') }}</span>
          <span>•</span>
          <span id="sett-cuisine-header" class="truncate">{{ $owner->cuisine ?? 'General Cuisine' }}</span>
        </div>
      </div>
    </div>

    <!-- Quick Links & Takeaway Admin Status -->
    <div class="flex items-center gap-2 w-full sm:w-auto shrink-0 border-t sm:border-t-0 pt-3 sm:pt-0 border-[var(--border)] flex-wrap">
      @php
        $ownerHasPaymentKeys = $owner && !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret);
      @endphp
      <div id="sett-takeaway-status-badge" class="px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wider flex items-center gap-1 {{ $owner && $owner->takeaway_enabled ? ($ownerHasPaymentKeys ? 'bg-emerald-500/10 text-emerald-600 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-700 border border-amber-500/30') : 'bg-gray-100 text-gray-500 border border-gray-200' }}">
        @if($owner && $owner->takeaway_enabled && $ownerHasPaymentKeys)
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
          <span>Takeaway: Active (Prepaid)</span>
        @elseif($owner && $owner->takeaway_enabled)
          <i data-lucide="alert-circle" class="w-3 h-3 text-amber-600"></i>
          <span>Takeaway: Needs Razorpay</span>
        @else
          <i data-lucide="info" class="w-3 h-3 text-gray-400"></i>
          <span>Takeaway: Disabled by Admin</span>
        @endif
      </div>
      <a id="sett-takeaway-preview-link" href="{{ $owner ? '/takeaway/' . $owner->username : '#' }}" target="_blank" class="{{ $owner && $owner->takeaway_enabled ? '' : 'hidden' }} px-3.5 py-2 rounded-[var(--radius-md)] bg-[var(--accent)]/10 text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-bold transition flex items-center justify-center gap-1.5">
        <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
        <span>Takeaway Menu</span>
        <i data-lucide="external-link" class="w-3 h-3 opacity-70"></i>
      </a>
      <a href="/takeaway" target="_blank" class="px-3 py-2 rounded-[var(--radius-md)] border border-[var(--border)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-hover)] text-xs font-semibold transition flex items-center justify-center gap-1" title="Browse Takeaway Directory">
        <i data-lucide="compass" class="w-3.5 h-3.5"></i>
        <span class="hidden md:inline">Directory</span>
      </a>
    </div>
  </div>

  <!-- Mobile-Optimized Horizontal Navigation Tabs -->
  <div class="sticky top-16 z-20 -mx-4 px-4 sm:mx-0 sm:px-0 py-1 bg-[var(--bg-base)]/95 backdrop-blur-md border-b border-[var(--border)]">
    <div 
      class="settings-tablist p-1 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]/70 gap-1"
      role="tablist"
      aria-label="Settings Categories"
    >
      <button 
        type="button" 
        role="tab" 
        id="tab-profile" 
        aria-selected="true" 
        aria-controls="panel-profile" 
        onclick="switchSettingsTab('profile')"
        class="settings-tab"
      >
        <i data-lucide="store" class="w-4 h-4 text-purple-600"></i>
        <span>Venue Profile & Brand</span>
      </button>

      <button 
        type="button" 
        role="tab" 
        id="tab-payments" 
        aria-selected="false" 
        aria-controls="panel-payments" 
        onclick="switchSettingsTab('payments')"
        class="settings-tab"
      >
        <i data-lucide="credit-card" class="w-4 h-4 text-blue-500"></i>
        <span>Payment Gateway</span>
      </button>

      <button 
        type="button" 
        role="tab" 
        id="tab-plan" 
        aria-selected="false" 
        aria-controls="panel-plan" 
        onclick="switchSettingsTab('plan')"
        class="settings-tab"
      >
        <i data-lucide="zap" class="w-4 h-4 text-amber-600"></i>
        <span>Subscription & Plan</span>
      </button>

      <button 
        type="button" 
        role="tab" 
        id="tab-security" 
        aria-selected="false" 
        aria-controls="panel-security" 
        onclick="switchSettingsTab('security')"
        class="settings-tab"
      >
        <i data-lucide="lock" class="w-4 h-4 text-rose-500"></i>
        <span>Security</span>
      </button>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════════════
       PANEL 1: VENUE PROFILE & BRAND IDENTITY (Logo, Banner, Details, Location)
       ═══════════════════════════════════════════════════════════════════ -->
  <div role="tabpanel" id="panel-profile" aria-labelledby="tab-profile" class="tab-panel space-y-6">
    <div class="p-5 sm:p-7 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm space-y-6">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-4 border-b border-[var(--border)]">
        <div>
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-600 flex items-center justify-center shrink-0">
              <i data-lucide="store" class="w-4 h-4"></i>
            </div>
            <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Venue Profile & Brand Identity</h3>
          </div>
          <p class="text-xs text-[var(--text-secondary)] mt-0.5">Customize your brand visuals (logo & cover photo), property details, and physical pickup location.</p>
        </div>
        <span class="text-[11px] font-semibold text-[var(--text-muted)] flex items-center gap-1">
          <i data-lucide="pencil" class="w-3.5 h-3.5 text-amber-500"></i>
          <span>Click to edit fields below</span>
        </span>
      </div>

      <form id="sett-venue-form" onsubmit="saveVenueProfile(event)" class="space-y-6">
        
        <!-- Section 1: Brand Visuals (Logo & Banner) -->
        <div>
          <h4 class="text-xs font-bold text-[var(--text-primary)] uppercase tracking-wider mb-3 flex items-center gap-1.5">
            <i data-lucide="image" class="w-3.5 h-3.5 text-amber-500"></i>
            <span>Brand Visual Assets</span>
          </h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            
            <!-- 1. Restaurant Logo Section -->
            <div class="p-4 sm:p-5 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)] space-y-4">
              <div class="flex items-center justify-between">
                <div>
                  <h5 class="text-xs font-bold text-[var(--text-primary)] uppercase tracking-wider">Restaurant Logo</h5>
                  <p class="text-[11px] text-[var(--text-muted)] mt-0.5">Square avatar (1:1 ratio, min 256x256px)</p>
                </div>
                <button 
                  type="button" 
                  onclick="removeLogo()" 
                  id="btn-remove-logo"
                  class="{{ $owner && $owner->logo_url ? '' : 'hidden' }} text-[11px] font-bold text-red-500 hover:text-red-700 flex items-center gap-1"
                >
                  <i data-lucide="trash-2" class="w-3 h-3"></i>
                  <span>Remove</span>
                </button>
              </div>

              <!-- Logo Preview Box -->
              <div class="flex items-center gap-4">
                <div id="sett-logo-preview-box" class="w-20 h-20 rounded-[20px] bg-[var(--bg-surface)] border-2 border-[var(--border)] shadow-md flex items-center justify-center overflow-hidden shrink-0 relative group">
                  <span id="sett-logo-fallback" class="font-serif font-black text-3xl text-[var(--accent)] {{ $owner && $owner->logo_url ? 'hidden' : '' }}">{{ strtoupper(substr($owner->restaurant_name ?? 'V', 0, 1)) }}</span>
                  <img id="sett-logo-img" src="{{ $owner->logo_url ?? '' }}" alt="Logo" onerror="handlePreviewImgError('logo')" class="{{ $owner && $owner->logo_url ? '' : 'hidden' }} w-full h-full object-cover">
                  <!-- Uploading Spinner -->
                  <div id="sett-logo-spinner" class="hidden absolute inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center">
                    <svg class="w-5 h-5 animate-spin text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg>
                  </div>
                </div>

                <div class="space-y-2 flex-1">
                  <input type="file" id="sett-logo-file" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="hidden" onchange="handleFileUpload(event, 'logo')">
                  <button 
                    type="button" 
                    onclick="document.getElementById('sett-logo-file').click()" 
                    class="w-full sm:w-auto px-4 py-2.5 rounded-[var(--radius-sm)] bg-[var(--bg-surface)] hover:bg-[var(--bg-hover)] border border-[var(--border)] text-xs font-bold text-[var(--text-primary)] shadow-2xs transition flex items-center justify-center gap-1.5 min-h-[44px]"
                  >
                    <i data-lucide="upload-cloud" class="w-3.5 h-3.5 text-[var(--accent)]"></i>
                    <span>Upload Logo File</span>
                  </button>
                  <p class="text-[10px] text-[var(--text-muted)]">PNG, JPG, WebP, GIF, or SVG (auto-converted to PNG). Large files are auto-optimized.</p>
                </div>
              </div>

              <!-- Direct URL Option -->
              <div>
                <label class="block text-[11px] font-semibold text-[var(--text-secondary)] mb-1">Or Direct Logo Image URL / Path</label>
                <input 
                  type="text" 
                  id="sett-logo-url" 
                  value="{{ $owner->logo_url ?? '' }}"
                  placeholder="https://.../logo.png or /uploads/..." 
                  oninput="previewLogoUrl(this.value); checkVenueDirty();"
                  class="w-full px-3 py-2 text-xs bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]"
                >
              </div>
            </div>

            <!-- 2. Restaurant Cover / Banner Image Section -->
            <div class="p-4 sm:p-5 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)] space-y-4">
              <div class="flex items-center justify-between">
                <div>
                  <h5 class="text-xs font-bold text-[var(--text-primary)] uppercase tracking-wider">Cover / Banner Photo</h5>
                  <p class="text-[11px] text-[var(--text-muted)] mt-0.5">Atmospheric dining/food banner (16:9 ratio, min 1200x675px)</p>
                </div>
                <button 
                  type="button" 
                  onclick="removeCover()" 
                  id="btn-remove-cover"
                  class="{{ $owner && $owner->cover_image_url ? '' : 'hidden' }} text-[11px] font-bold text-red-500 hover:text-red-700 flex items-center gap-1"
                >
                  <i data-lucide="trash-2" class="w-3 h-3"></i>
                  <span>Remove</span>
                </button>
              </div>

              <!-- Cover Image Preview Banner -->
              <div class="relative h-24 rounded-2xl bg-brand-800 border border-emerald-950/15 overflow-hidden shadow-micro flex items-center justify-center group">
                <img id="sett-cover-img" src="{{ $owner->cover_image_url ?? '' }}" alt="Cover" onerror="handlePreviewImgError('cover')" class="{{ $owner && $owner->cover_image_url ? '' : 'hidden' }} absolute inset-0 w-full h-full object-cover">
                <div id="sett-cover-fallback" class="{{ $owner && $owner->cover_image_url ? 'hidden' : '' }} text-center text-white/70 text-xs font-medium flex items-center gap-1.5 px-3">
                  <i data-lucide="image" class="w-4 h-4 shrink-0"></i>
                  <span class="truncate">No cover uploaded (Default gradient active)</span>
                </div>
                <!-- Uploading Spinner -->
                <div id="sett-cover-spinner" class="hidden absolute inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center">
                  <svg class="w-6 h-6 animate-spin text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg>
                </div>
              </div>

              <div class="flex items-center gap-3">
                <input type="file" id="sett-cover-file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="handleFileUpload(event, 'cover')">
                <button 
                  type="button" 
                  onclick="document.getElementById('sett-cover-file').click()" 
                  class="w-full sm:w-auto px-4 py-2.5 rounded-[var(--radius-sm)] bg-[var(--bg-surface)] hover:bg-[var(--bg-hover)] border border-[var(--border)] text-xs font-bold text-[var(--text-primary)] shadow-2xs transition flex items-center justify-center gap-1.5 min-h-[44px]"
                >
                  <i data-lucide="upload-cloud" class="w-3.5 h-3.5 text-[var(--accent)]"></i>
                  <span>Upload Cover Photo</span>
                </button>
                <p class="text-[10px] text-[var(--text-muted)] hidden sm:block">PNG, JPG, WebP, GIF (auto-optimized).</p>
              </div>

              <!-- Direct URL Option -->
              <div>
                <label class="block text-[11px] font-semibold text-[var(--text-secondary)] mb-1">Or Direct Cover Photo URL / Path</label>
                <input 
                  type="text" 
                  id="sett-cover-url" 
                  value="{{ $owner->cover_image_url ?? '' }}"
                  placeholder="https://images.unsplash.com/photo-... or /uploads/..." 
                  oninput="previewCoverUrl(this.value); checkVenueDirty();"
                  class="w-full px-3 py-2 text-xs bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]"
                >
              </div>
            </div>

          </div>
        </div>

        <!-- Section 2: Property & Profile Information -->
        <div class="pt-5 border-t border-[var(--border)]">
          <h4 class="text-xs font-bold text-[var(--text-primary)] uppercase tracking-wider mb-3 flex items-center gap-1.5">
            <i data-lucide="building-2" class="w-3.5 h-3.5 text-purple-600"></i>
            <span>Property & Profile Details</span>
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Restaurant / Venue Name *</label>
              <input 
                type="text" 
                id="sett-input-rest-name" 
                value="{{ $owner->restaurant_name ?? '' }}" 
                required 
                placeholder="e.g. SpiceHub Dining" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Owner / Manager Name</label>
              <input 
                type="text" 
                id="sett-input-owner-name" 
                value="{{ $owner->owner_name ?? '' }}" 
                placeholder="e.g. Rahul Sharma" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Cuisine / Category</label>
              <input 
                type="text" 
                id="sett-input-cuisine" 
                value="{{ $owner->cuisine ?? '' }}" 
                placeholder="e.g. North Indian, Continental, Cafe" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Contact Phone Number</label>
              <x-phone-input id="sett-input-phone" :value="$owner->phone ?? ''" oninput="checkVenueDirty()" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1 flex items-center justify-between">
                <span>Business UPI ID (VPA)</span>
                <span class="text-[10px] text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded">UPI Direct</span>
              </label>
              <input 
                type="text" 
                id="sett-input-upi-id" 
                value="{{ $owner->upi_id ?? '' }}" 
                placeholder="e.g. spicehub@upi or 9876543210@paytm" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium font-mono"
              >
              <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Customers scan QR or pay to this UPI ID on GPay, PhonePe, Paytm, or BHIM.</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Email Address</label>
              <input 
                type="email" 
                id="sett-input-email" 
                value="{{ $owner->email ?? '' }}" 
                disabled 
                class="w-full px-3.5 py-2 text-xs sm:text-sm bg-[var(--bg-base)]/60 border border-[var(--border)] rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed font-medium"
              >
              <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Primary login credential.</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Login Username</label>
              <input 
                type="text" 
                id="sett-input-username" 
                value="{{ '@' . ($owner->username ?? '') }}" 
                disabled 
                class="w-full px-3.5 py-2 text-xs sm:text-sm font-mono bg-[var(--bg-base)]/60 border border-[var(--border)] rounded-[var(--radius-sm)] text-[var(--accent)] cursor-not-allowed font-medium"
              >
              <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Permanent account handle.</p>
            </div>
          </div>
        </div>

        <!-- Section 3: Tax & Invoice Details (For Printed Bills) -->
        <div class="pt-5 border-t border-[var(--border)]">
          <h4 class="text-xs font-bold text-[var(--text-primary)] uppercase tracking-wider mb-3 flex items-center gap-1.5">
            <i data-lucide="receipt" class="w-3.5 h-3.5 text-emerald-600"></i>
            <span>Tax & Invoice Details (Optional — Printed on Bills)</span>
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">GSTIN / Tax Registration No.</label>
              <input 
                type="text" 
                id="sett-input-gstin" 
                value="{{ $owner->gstin ?? '' }}" 
                maxlength="32"
                placeholder="e.g. 27AAAAA0000A1Z5" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm uppercase font-mono bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
              <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Shown on tax invoices & receipts.</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">FSSAI License No.</label>
              <input 
                type="text" 
                id="sett-input-fssai" 
                value="{{ $owner->fssai_number ?? '' }}" 
                maxlength="32"
                placeholder="e.g. 12345678901234" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm font-mono bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
              <p class="text-[10px] text-[var(--text-muted)] mt-0.5">14-digit food safety number for dining bills.</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">GST Rate (%) — Split CGST/SGST</label>
              <input 
                type="number" 
                step="0.5"
                min="0"
                max="50"
                id="sett-input-tax-rate" 
                value="{{ $owner ? (float) ($owner->tax_rate ?? 0) : 0 }}" 
                oninput="checkVenueDirty()"
                class="w-full px-3.5 py-2 text-xs sm:text-sm font-mono bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
              <p class="text-[10px] text-[var(--text-muted)] mt-0.5">0 = no GST breakdown. Typical: 5% (2.5% + 2.5%).</p>
            </div>
          </div>
        </div>

        <!-- Section 4: Physical Location & Address -->
        <div class="pt-5 border-t border-[var(--border)]">
          <h4 class="text-xs font-bold text-[var(--text-primary)] uppercase tracking-wider mb-3 flex items-center gap-1.5">
            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-red-500"></i>
            <span>Physical Location & Address</span>
          </h4>
          <div class="space-y-4">
            <div>
              <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Physical Store / Pickup Address</label>
              <textarea 
                id="sett-venue-address" 
                rows="2" 
                oninput="checkVenueDirty()"
                placeholder="e.g. Shop #4, Ground Floor, Linking Road, Bandra West, Mumbai 400050" 
                class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] leading-relaxed font-medium"
              >{{ $owner->address ?? '' }}</textarea>
              <p class="text-[11px] text-[var(--text-muted)] mt-0.5">Displayed prominently to customers on receipts, menus, and takeaway cards.</p>
            </div>

            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-semibold text-[var(--text-secondary)]">Google Maps Location Link</label>
                <a 
                  id="sett-maps-test-link" 
                  href="{{ $owner && $owner->google_maps_link ? $owner->google_maps_link : '#' }}" 
                  target="_blank" 
                  class="{{ $owner && $owner->google_maps_link ? '' : 'hidden' }} text-[11px] font-bold text-[var(--accent)] hover:underline flex items-center gap-1"
                >
                  <span>Test Maps Link</span>
                  <i data-lucide="external-link" class="w-3 h-3"></i>
                </a>
              </div>
              <input 
                type="url" 
                id="sett-venue-maps" 
                value="{{ $owner->google_maps_link ?? '' }}" 
                placeholder="https://maps.google.com/?q=..." 
                oninput="checkMapsLink(this.value); checkVenueDirty();" 
                class="w-full px-3.5 py-2 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium"
              >
              <p class="text-[11px] text-[var(--text-muted)] mt-0.5">Powers the "Directions" button on the customer's pickup and live tracking screen.</p>
            </div>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[var(--border)]">
          <div id="sett-dirty-indicator" class="text-xs text-[var(--text-muted)] flex items-center gap-1.5 order-2 sm:order-1">
            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
            <span>All changes saved</span>
          </div>
          <button 
            type="submit" 
            id="sett-venue-btn" 
            disabled
            class="w-full sm:w-auto px-6 py-2.5 rounded-[var(--radius-sm)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white font-bold text-xs shadow-sm transition flex items-center justify-center gap-1.5 opacity-50 cursor-not-allowed pointer-events-none order-1 sm:order-2"
          >
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span>Save Venue Profile & Brand</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════════════
       PANEL 3: ONLINE PAYMENT GATEWAY (Razorpay)
       ═══════════════════════════════════════════════════════════════════ -->
  <div role="tabpanel" id="panel-payments" aria-labelledby="tab-payments" class="tab-panel space-y-6" hidden>
    <div class="p-5 sm:p-7 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm space-y-6">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-4 border-b border-[var(--border)]">
        <div>
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
              <i data-lucide="credit-card" class="w-4 h-4"></i>
            </div>
            <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Payment Gateway (Direct Payouts)</h3>
          </div>
          <p class="text-xs text-[var(--text-secondary)] mt-0.5">Direct settlement: Customer payments for Dine-In Online Pay and Prepaid Takeaway Pickup go directly into YOUR bank account via Razorpay.</p>
        </div>
        <span id="sett-gateway-status" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600">
          Not Configured
        </span>
      </div>

      <!-- Security & Direct Settlement Notice -->
      <div class="p-4 rounded-[var(--radius-md)] bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-900 space-y-1">
        <div class="flex items-center gap-2 font-bold text-emerald-800">
          <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0"></i>
          <span>100% Direct Payouts to Your Business</span>
        </div>
        <p class="text-[11px] text-emerald-700 leading-relaxed">
          Vyora does not hold or delay your revenue. When you enter your Razorpay API keys below, all customer payments (UPI, Cards, Netbanking) are settled straight into your linked business account.
        </p>
      </div>

      <form onsubmit="savePaymentSettings(event)" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Your Razorpay Key ID *</label>
            <input type="text" id="sett-rzp-key-id" placeholder="rzp_live_..." class="w-full px-3.5 py-2.5 text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]">
            <p class="text-[10px] text-[var(--text-muted)] mt-1">Found in Razorpay Dashboard → Settings → API Keys.</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Your Razorpay Key Secret *</label>
            <input type="password" id="sett-rzp-key-secret" placeholder="••••••••••••••••" class="w-full px-3.5 py-2.5 text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)]">
            <p class="text-[10px] text-[var(--text-muted)] mt-1">Kept encrypted. Never exposed to customers or public endpoints.</p>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-3 border-t border-[var(--border)]">
          <a href="https://dashboard.razorpay.com/app/keys" target="_blank" class="text-xs text-[var(--accent)] hover:underline flex items-center gap-1">
            <span>Get keys from Razorpay Dashboard</span>
            <i data-lucide="external-link" class="w-3 h-3"></i>
          </a>
          <div class="flex items-center gap-2 w-full sm:w-auto">
            <button type="button" id="sett-payment-disconnect-btn" onclick="disconnectPaymentGateway()" class="hidden px-4 py-2.5 rounded-[var(--radius-sm)] border border-red-300 text-red-600 hover:bg-red-50 font-bold text-xs transition cursor-pointer">
              Disconnect Keys
            </button>
            <button type="submit" id="sett-payment-btn" class="w-full sm:w-auto px-6 py-2.5 rounded-[var(--radius-sm)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white font-bold text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
              <i data-lucide="check" class="w-3.5 h-3.5"></i>
              <span>Save Payment Gateway</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>



  <!-- ═══════════════════════════════════════════════════════════════════
       PANEL 5: SUBSCRIPTION & RESOURCE LIMITS
       ═══════════════════════════════════════════════════════════════════ -->
  <div role="tabpanel" id="panel-plan" aria-labelledby="tab-plan" class="tab-panel space-y-6" hidden>
    <div class="p-5 sm:p-7 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm space-y-6">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-4 border-b border-[var(--border)]">
        <div>
          <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Subscription Plan</h3>
          <p class="text-xs text-[var(--text-secondary)]">Your active service tier and resource allowance.</p>
        </div>
        <span id="sett-plan-badge-tab" class="px-3 py-1 rounded-full bg-[var(--accent-glow)] text-[var(--accent)] font-bold text-xs uppercase">
          FREE TIER
        </span>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
          <span class="text-[var(--text-muted)] font-semibold">Tier</span>
          <h4 id="sett-plan-tier" class="font-bold text-base text-[var(--text-primary)] mt-1">FREE</h4>
        </div>
        <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
          <span class="text-[var(--text-muted)] font-semibold">Table Limit</span>
          <h4 id="sett-plan-tables" class="font-bold text-base text-[var(--text-primary)] mt-1">5 Tables</h4>
        </div>
        <div id="sett-plan-rooms-card" class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
          <span class="text-[var(--text-muted)] font-semibold">Room Limit</span>
          <h4 id="sett-plan-rooms" class="font-bold text-base text-[var(--text-primary)] mt-1">0 Rooms</h4>
        </div>
        <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
          <span class="text-[var(--text-muted)] font-semibold">Monthly Cost</span>
          <h4 id="sett-plan-price" class="font-bold text-base text-[var(--accent)] mt-1">₹0.00</h4>
        </div>
      </div>

      <!-- Current Plan Features -->
      <div id="sett-plan-features" class="hidden">
        <p class="text-xs font-semibold text-[var(--text-secondary)] mb-2">Included Features</p>
        <ul id="sett-plan-features-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-[var(--text-secondary)]"></ul>
      </div>

      <!-- Upgrade Button -->
      <div class="pt-2">
        <button onclick="openUpgradeModal()" class="btn-brand w-full sm:w-auto px-6 py-3 rounded-xl font-bold text-sm flex items-center justify-center gap-2 min-h-[44px]">
          <i data-lucide="zap" class="w-4 h-4"></i>
          <span>Upgrade Plan</span>
        </button>
      </div>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════════════
       PANEL 6: SECURITY & CREDENTIALS
       ═══════════════════════════════════════════════════════════════════ -->
  <div role="tabpanel" id="panel-security" aria-labelledby="tab-security" class="tab-panel space-y-6" hidden>
    <div class="p-5 sm:p-7 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
      <div>
        <h3 class="font-serif font-bold text-base text-[var(--text-primary)]">Security & Access</h3>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">Update your account password and administrative credentials.</p>
      </div>
      <button onclick="openChangePasswordModal()" class="w-full sm:w-auto px-5 py-2.5 text-xs font-bold rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-primary)] transition flex items-center justify-center gap-1.5">
        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
        <span>Change Password</span>
      </button>
    </div>
  </div>

</div>

<!-- ═══════════════════════════════════════════════════════════════════
     PLAN UPGRADE MODAL — Full-screen overlay with plan cards + Razorpay
     ═══════════════════════════════════════════════════════════════════ -->
<div id="upgrade-modal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4 hidden backdrop-blur-md" style="animation: fadeIn 0.25s ease">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-2xl w-full max-w-4xl relative max-h-[92vh] overflow-y-auto">
    <!-- Modal Header -->
    <div class="sticky top-0 z-10 bg-[var(--bg-surface)] border-b border-[var(--border)] px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-t-[var(--radius-xl)]">
      <div>
        <h3 class="font-serif font-bold text-xl text-[var(--text-primary)]">Upgrade Your Plan</h3>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">Choose monthly or half-yearly (6-month) billing.</p>
      </div>
      <div class="flex items-center gap-3">
        <div class="inline-flex p-1 rounded-xl bg-[var(--bg-base)] border border-[var(--border)] text-xs font-bold">
          <button type="button" id="upg-bill-monthly" onclick="setUpgradeBillingCycle('monthly')" class="px-3 py-1.5 rounded-lg bg-[var(--accent)] text-white transition">Monthly</button>
          <button type="button" id="upg-bill-halfyearly" onclick="setUpgradeBillingCycle('half_yearly')" class="px-3 py-1.5 rounded-lg text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition">Half-Yearly</button>
        </div>
        <button onclick="closeUpgradeModal()" class="p-2 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-hover)] transition">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
    </div>

    <!-- Plans Grid -->
    <div class="p-6">
      <div id="upgrade-plans-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="col-span-full p-12 text-center">
          <div class="inline-flex items-center gap-2 text-sm text-[var(--text-muted)]">
            <svg class="w-5 h-5 animate-spin text-[var(--accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg>
            Loading available plans...
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Status Bar (Hidden by default) -->
    <div id="upgrade-status-bar" class="hidden px-6 pb-6">
      <div id="upgrade-status-content" class="p-4 rounded-[var(--radius-md)] border flex items-center gap-3 text-sm"></div>
    </div>
  </div>
</div>

<!-- Razorpay Checkout SDK -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
  let currentProfile = null;
  let availablePlans = [];
  let upgradeCurrencySymbol = '₹';
  let upgradeCurrencyCode = 'INR';
  let upgradeInProgress = false;
  let upgradeBillingCycle = 'monthly';

  // ─── TAB NAVIGATION LOGIC (Mobile Optimized & Accessible) ───────────

  function switchSettingsTab(tabName, updateHash = true) {
    if (tabName === 'brand' || tabName === 'takeaway') {
      tabName = 'profile';
    }
    const validTabs = ['profile', 'payments', 'plan', 'security'];
    if (!validTabs.includes(tabName)) {
      tabName = 'profile';
    }

    validTabs.forEach(t => {
      const tabBtn = document.getElementById('tab-' + t);
      const panel = document.getElementById('panel-' + t);
      const isSelected = (t === tabName);

      if (tabBtn) {
        tabBtn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        if (isSelected) {
          // Scroll tab into view on mobile without scrolling window
          tabBtn.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        }
      }

      if (panel) {
        if (isSelected) {
          panel.removeAttribute('hidden');
        } else {
          panel.setAttribute('hidden', '');
        }
      }
    });

    if (updateHash && window.location.hash !== '#' + tabName) {
      history.replaceState(null, '', '#' + tabName);
    }

    if (window.lucide) {
      lucide.createIcons();
    }
  }

  // ─── DIRTY STATE TRACKING (Button activates only on changes) ───────

  let initialVenueData = {
    restaurant_name: '',
    owner_name: '',
    cuisine: '',
    phone: '',
    upi_id: '',
    gstin: '',
    fssai_number: '',
    tax_rate: '0',
    address: '',
    google_maps_link: '',
    logo_url: '',
    cover_image_url: ''
  };

  function getVenueFormSnapshot() {
    return {
      restaurant_name: (document.getElementById('sett-input-rest-name')?.value || '').trim(),
      owner_name: (document.getElementById('sett-input-owner-name')?.value || '').trim(),
      cuisine: (document.getElementById('sett-input-cuisine')?.value || '').trim(),
      phone: window.vyoraGetPhoneValue('sett-input-phone'),
      upi_id: (document.getElementById('sett-input-upi-id')?.value || '').trim(),
      gstin: (document.getElementById('sett-input-gstin')?.value || '').trim().toUpperCase(),
      fssai_number: (document.getElementById('sett-input-fssai')?.value || '').trim(),
      tax_rate: String(parseFloat(document.getElementById('sett-input-tax-rate')?.value || '0') || 0),
      address: (document.getElementById('sett-venue-address')?.value || '').trim(),
      google_maps_link: (document.getElementById('sett-venue-maps')?.value || '').trim(),
      logo_url: (document.getElementById('sett-logo-url')?.value || '').trim(),
      cover_image_url: (document.getElementById('sett-cover-url')?.value || '').trim(),
    };
  }

  function snapshotInitialData() {
    initialVenueData = getVenueFormSnapshot();
    checkVenueDirty();
  }

  function checkVenueDirty() {
    const current = getVenueFormSnapshot();
    const isDirty = Object.keys(current).some(k => current[k] !== initialVenueData[k]);

    const btn = document.getElementById('sett-venue-btn');
    const indicator = document.getElementById('sett-dirty-indicator');
    if (!btn) return;

    if (isDirty) {
      btn.disabled = false;
      btn.classList.remove('opacity-50', 'cursor-not-allowed', 'pointer-events-none');
      btn.classList.add('cursor-pointer', 'shadow-sm');
      if (indicator) {
        indicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span><span class="text-amber-600 font-bold">Unsaved changes detected</span>';
      }
    } else {
      btn.disabled = true;
      btn.classList.add('opacity-50', 'cursor-not-allowed', 'pointer-events-none');
      btn.classList.remove('cursor-pointer', 'shadow-sm');
      if (indicator) {
        indicator.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i><span>All changes saved</span>';
        if (window.lucide) lucide.createIcons();
      }
    }
  }

  // ─── INITIALIZATION ──────────────────────────────────────────────────

  document.addEventListener('DOMContentLoaded', async () => {
    // Attach input & change listener to form so any edit immediately updates dirty status
    const venueForm = document.getElementById('sett-venue-form');
    if (venueForm) {
      venueForm.addEventListener('input', checkVenueDirty);
      venueForm.addEventListener('change', checkVenueDirty);
    }

    // Snapshot initial Blade values
    snapshotInitialData();

    // Check initial query/hash (e.g. ?tab=plan&renew=1 or #payments)
    const urlParams = new URLSearchParams(window.location.search);
    const queryTab = urlParams.get('tab');
    const hash = window.location.hash.replace('#', '');
    if (queryTab) {
      switchSettingsTab(queryTab, false);
    } else if (hash) {
      switchSettingsTab(hash, false);
    }

    try {
      const res = await fetch('/api/auth/profile', { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && data.data) {
        currentProfile = data.data;
        populateProfile(currentProfile);
      }
    } catch(err) {
      console.error('Failed to load profile:', err);
    }
    await loadVenueSettings();
    snapshotInitialData();

    if (urlParams.get('renew') === '1' && typeof openUpgradeModal === 'function') {
      openUpgradeModal();
    }
  });

  // Handle browser back/forward with hash
  window.addEventListener('hashchange', () => {
    const hash = window.location.hash.replace('#', '');
    if (hash) {
      switchSettingsTab(hash, false);
    }
  });

  // ─── VENUE SETTINGS LOAD & POPULATE ──────────────────────────────────

  function checkMapsLink(url) {
    const testLink = document.getElementById('sett-maps-test-link');
    if (!testLink) return;
    if (url && (url.startsWith('http://') || url.startsWith('https://'))) {
      testLink.href = url.trim();
      testLink.classList.remove('hidden');
    } else {
      testLink.classList.add('hidden');
    }
  }

  async function loadVenueSettings() {
    try {
      const res = await fetch('/api/settings/venue', { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && data.data) {
        const v = data.data;

        // Populate Venue Profile inputs
        if (document.getElementById('sett-input-rest-name')) {
          document.getElementById('sett-input-rest-name').value = v.restaurantName || '';
        }
        if (document.getElementById('sett-input-owner-name')) {
          document.getElementById('sett-input-owner-name').value = v.ownerName || '';
        }
        if (document.getElementById('sett-input-cuisine')) {
          document.getElementById('sett-input-cuisine').value = v.cuisine || '';
        }
        if (document.getElementById('sett-input-phone')) {
          window.vyoraSetPhoneValue('sett-input-phone', v.phone || '');
        }
        if (document.getElementById('sett-input-upi-id')) {
          document.getElementById('sett-input-upi-id').value = v.upiId || '';
        }
        if (document.getElementById('sett-input-gstin')) {
          document.getElementById('sett-input-gstin').value = v.gstin || '';
        }
        if (document.getElementById('sett-input-fssai')) {
          document.getElementById('sett-input-fssai').value = v.fssaiNumber || '';
        }
        if (document.getElementById('sett-input-tax-rate')) {
          document.getElementById('sett-input-tax-rate').value = v.taxRate ?? 0;
        }
        if (document.getElementById('sett-input-email')) {
          document.getElementById('sett-input-email').value = v.email || '';
        }
        if (document.getElementById('sett-input-username')) {
          document.getElementById('sett-input-username').value = '@' + (v.username || '');
        }

        // Location inputs
        if (document.getElementById('sett-venue-address')) {
          document.getElementById('sett-venue-address').value = v.address || '';
        }
        if (document.getElementById('sett-venue-maps')) {
          document.getElementById('sett-venue-maps').value = v.googleMapsLink || '';
          checkMapsLink(v.googleMapsLink || '');
        }

        // Populate Brand Logo & Cover Photo
        const logoInput = document.getElementById('sett-logo-url');
        if (logoInput) logoInput.value = v.logoUrl || '';
        previewLogoUrl(v.logoUrl || '');
        const coverInput = document.getElementById('sett-cover-url');
        if (coverInput) coverInput.value = v.coverImageUrl || '';
        previewCoverUrl(v.coverImageUrl || '');

        // Update Takeaway Status Badge & Preview Link (Controlled by SuperAdmin)
        const statusBadge = document.getElementById('sett-takeaway-status-badge');
        const tHeaderLink = document.getElementById('sett-takeaway-preview-link');
        const takeawayUrl = '/takeaway/' + (v.username || currentProfile?.username || '');

        if (statusBadge) {
          if (v.takeawayEnabled && v.hasRazorpayKeys) {
            statusBadge.className = 'px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 text-[10px] font-bold tracking-wider flex items-center gap-1';
            statusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span><span>Takeaway: Active (Prepaid)</span>';
            if (tHeaderLink) {
              tHeaderLink.href = takeawayUrl;
              tHeaderLink.classList.remove('hidden');
            }
          } else if (v.takeawayEnabled) {
            statusBadge.className = 'px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-700 border border-amber-500/30 text-[10px] font-bold tracking-wider flex items-center gap-1';
            statusBadge.innerHTML = '<i data-lucide="alert-circle" class="w-3 h-3 text-amber-600"></i><span>Takeaway: Needs Razorpay</span>';
            if (tHeaderLink) {
              tHeaderLink.href = takeawayUrl;
              tHeaderLink.classList.remove('hidden');
            }
          } else {
            statusBadge.className = 'px-2.5 py-1 rounded-full bg-gray-100 text-gray-500 border border-gray-200 text-[10px] font-medium tracking-wider flex items-center gap-1';
            statusBadge.innerHTML = '<i data-lucide="info" class="w-3 h-3 text-gray-400"></i><span>Takeaway: Disabled by Admin</span>';
            if (tHeaderLink) {
              tHeaderLink.classList.add('hidden');
            }
          }
        }

        // Razorpay Gateway status
        const gatewayBadge = document.getElementById('sett-gateway-status');
        const disconnectBtn = document.getElementById('sett-payment-disconnect-btn');
        if (v.hasRazorpayKeys) {
          gatewayBadge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800';
          gatewayBadge.textContent = 'Active & Linked';
          document.getElementById('sett-rzp-key-id').value = v.rawKeyId || '';
          document.getElementById('sett-rzp-key-secret').value = '';
          document.getElementById('sett-rzp-key-secret').placeholder = '•••••••••••••••• (Configured)';
          if (disconnectBtn) disconnectBtn.classList.remove('hidden');
        } else {
          gatewayBadge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800';
          gatewayBadge.textContent = 'Action Required';
          document.getElementById('sett-rzp-key-id').value = '';
          document.getElementById('sett-rzp-key-secret').value = '';
          document.getElementById('sett-rzp-key-secret').placeholder = '••••••••••••••••';
          if (disconnectBtn) disconnectBtn.classList.add('hidden');
        }

        if (window.lucide) lucide.createIcons();
      }
    } catch(err) {
      console.error('Failed to load venue settings:', err);
    }
  }

  // ─── BRANDING & MEDIA HANDLERS ───────────────────────────────────────

  function isSafePreviewUrl(url) {
    const u = (url || '').trim();
    if (!u) return false;
    return u.startsWith('/uploads/') || u.startsWith('https://') || u.startsWith('http://') || u.startsWith('data:image/');
  }

  function renderAvatarBox(url) {
    const avatarBox = document.getElementById('sett-avatar-box');
    if (!avatarBox) return;
    avatarBox.innerHTML = '';
    const trimmed = (url || '').trim();
    if (trimmed && isSafePreviewUrl(trimmed)) {
      const img = document.createElement('img');
      img.src = trimmed;
      img.alt = 'Logo';
      img.className = 'w-full h-full object-cover';
      img.onerror = () => renderAvatarBox('');
      avatarBox.appendChild(img);
    } else {
      const span = document.createElement('span');
      span.id = 'sett-avatar';
      const restName = (document.getElementById('sett-input-rest-name')?.value || currentProfile?.restaurantName || 'V').trim();
      span.textContent = (restName || 'V').charAt(0).toUpperCase();
      avatarBox.appendChild(span);
    }
  }

  function handlePreviewImgError(type) {
    if (type === 'logo') {
      document.getElementById('sett-logo-img')?.classList.add('hidden');
      document.getElementById('sett-logo-fallback')?.classList.remove('hidden');
      renderAvatarBox('');
    } else {
      document.getElementById('sett-cover-img')?.classList.add('hidden');
      document.getElementById('sett-cover-fallback')?.classList.remove('hidden');
    }
  }

  function previewLogoUrl(url) {
    const img = document.getElementById('sett-logo-img');
    const fallback = document.getElementById('sett-logo-fallback');
    const removeBtn = document.getElementById('btn-remove-logo');
    const trimmed = (url || '').trim();
    if (trimmed && isSafePreviewUrl(trimmed)) {
      img.src = trimmed;
      img.classList.remove('hidden');
      fallback.classList.add('hidden');
      removeBtn.classList.remove('hidden');
      renderAvatarBox(trimmed);
    } else {
      img.removeAttribute('src');
      img.classList.add('hidden');
      fallback.classList.remove('hidden');
      removeBtn.classList.add('hidden');
      renderAvatarBox('');
    }
  }

  function previewCoverUrl(url) {
    const img = document.getElementById('sett-cover-img');
    const fallback = document.getElementById('sett-cover-fallback');
    const removeBtn = document.getElementById('btn-remove-cover');
    const trimmed = (url || '').trim();
    if (trimmed && isSafePreviewUrl(trimmed)) {
      img.src = trimmed;
      img.classList.remove('hidden');
      fallback.classList.add('hidden');
      removeBtn.classList.remove('hidden');
    } else {
      img.removeAttribute('src');
      img.classList.add('hidden');
      fallback.classList.remove('hidden');
      removeBtn.classList.add('hidden');
    }
  }

  async function removeLogo() {
    document.getElementById('sett-logo-url').value = '';
    previewLogoUrl('');
    const saved = await autoSaveMediaField('logo', null);
    if (saved) {
      window.showToast?.('Logo removed & saved.', 'info');
    } else {
      checkVenueDirty();
    }
  }

  async function removeCover() {
    document.getElementById('sett-cover-url').value = '';
    previewCoverUrl('');
    const saved = await autoSaveMediaField('cover', null);
    if (saved) {
      window.showToast?.('Cover photo removed & saved.', 'info');
    } else {
      checkVenueDirty();
    }
  }

  async function autoSaveMediaField(type, url) {
    const fieldKey = type === 'logo' ? 'logo_url' : 'cover_image_url';
    const normalized = (url || '').trim() || null;
    try {
      const res = await fetch('/api/settings/venue', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ [fieldKey]: normalized }),
      });
      const data = await res.json();
      if (res.ok && data?.success) {
        initialVenueData[fieldKey] = normalized || '';
        if (type === 'logo') {
          try {
            const cached = JSON.parse(localStorage.getItem('owner') || '{}');
            cached.logoUrl = normalized;
            localStorage.setItem('owner', JSON.stringify(cached));
          } catch (_) {}
        }
        checkVenueDirty();
        return true;
      }
      const msg = data?.error?.message || data?.message || 'Could not auto-save image';
      window.showToast?.(`${msg} — click Save to retry.`, 'error');
      return false;
    } catch (err) {
      console.error('Auto-save media error:', err);
      window.showToast?.(normalized ? 'Uploaded, but auto-save failed. Please click Save.' : 'Could not save removal. Please click Save.', 'error');
      return false;
    }
  }

  // Safely rasterize SVG logos to PNG and optimize oversized images (> 1.5MB) so uploads always pass server size limits
  async function prepareImageForUpload(file, type) {
    const isSvg = file.type === 'image/svg+xml' || /\.svg$/i.test(file.name || '');
    const isGif = file.type === 'image/gif' || /\.gif$/i.test(file.name || '');
    const maxDirectBytes = 1500 * 1024; // stay safely below common 2MB PHP upload_max_filesize

    if (isGif) {
      if (file.size > maxDirectBytes) {
        throw new Error('GIF exceeds 1.5MB. Please upload a smaller GIF or convert to WebP/PNG.');
      }
      return file;
    }

    if (!isSvg && file.size <= maxDirectBytes) {
      return file;
    }

    return await new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onerror = () => reject(new Error('Could not read the selected image file.'));
      reader.onload = () => {
        const img = new Image();
        img.onerror = () => reject(new Error('Could not process this image. Please try a PNG, JPG, or WebP file.'));
        img.onload = () => {
          const maxDim = type === 'logo' ? 800 : 1600;
          let width = img.naturalWidth || img.width || (type === 'logo' ? 512 : 1280);
          let height = img.naturalHeight || img.height || (type === 'logo' ? 512 : 720);
          if (isSvg && width < 512 && height < 512) {
            const scaleUp = 512 / Math.max(width, height);
            width = Math.round(width * scaleUp);
            height = Math.round(height * scaleUp);
          }
          if (width > maxDim || height > maxDim) {
            const ratio = Math.min(maxDim / width, maxDim / height);
            width = Math.max(1, Math.round(width * ratio));
            height = Math.max(1, Math.round(height * ratio));
          }

          const canvas = document.createElement('canvas');
          canvas.width = width;
          canvas.height = height;
          const ctx = canvas.getContext('2d');
          ctx.drawImage(img, 0, 0, width, height);

          const targetMime = (type === 'logo' && (isSvg || file.type === 'image/png' || file.type === 'image/webp'))
            ? 'image/png'
            : (file.type === 'image/png' ? 'image/webp' : 'image/jpeg');
          const ext = targetMime === 'image/png' ? 'png' : (targetMime === 'image/webp' ? 'webp' : 'jpg');
          const quality = targetMime === 'image/png' ? 1.0 : 0.85;

          const finalize = (blob) => {
            if (!blob) return reject(new Error('Failed to optimize image for upload.'));
            const baseName = (file.name || type).replace(/\.[^.]+$/, '');
            resolve(new File([blob], `${baseName}.${ext}`, { type: targetMime }));
          };

          canvas.toBlob((blob) => {
            if (blob && blob.size > maxDirectBytes && targetMime !== 'image/jpeg') {
              canvas.toBlob(finalize, 'image/jpeg', 0.82);
            } else {
              finalize(blob);
            }
          }, targetMime, quality);
        };
        img.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  async function handleFileUpload(event, type) {
    const rawFile = event.target.files[0];
    if (!rawFile) return;

    const spinner = document.getElementById(type === 'logo' ? 'sett-logo-spinner' : 'sett-cover-spinner');
    if (spinner) spinner.classList.remove('hidden');

    try {
      const preparedFile = await prepareImageForUpload(rawFile, type);
      const formData = new FormData();
      formData.append('file', preparedFile);

      const headers = window.getAuthHeader();
      delete headers['Content-Type']; // Let browser set multipart boundary

      const res = await fetch('/api/upload', {
        method: 'POST',
        headers: headers,
        body: formData,
      });

      let data = null;
      try {
        data = await res.json();
      } catch (_) {
        throw new Error(`Upload failed (HTTP ${res.status}). Server returned an unexpected response.`);
      }

      if (res.ok && data?.success && data.url) {
        if (type === 'logo') {
          document.getElementById('sett-logo-url').value = data.url;
          previewLogoUrl(data.url);
        } else {
          document.getElementById('sett-cover-url').value = data.url;
          previewCoverUrl(data.url);
        }
        const label = type === 'logo' ? 'Logo' : 'Cover photo';
        const saved = await autoSaveMediaField(type, data.url);
        if (saved) {
          window.showToast?.(`${label} uploaded & saved!`, 'success');
        } else {
          checkVenueDirty();
        }
      } else {
        const msg = data?.error?.message || data?.errors?.file?.[0] || data?.message || 'Upload failed';
        alert(msg);
      }
    } catch (err) {
      console.error(err);
      alert(err?.message || 'Upload failed due to network error');
    } finally {
      if (spinner) spinner.classList.add('hidden');
      event.target.value = '';
    }
  }

  // ─── UNIFIED VENUE PROFILE & BRAND SAVER ──────────────────────────────

  async function saveVenueProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('sett-venue-btn');
    btn.disabled = true;
    btn.classList.add('opacity-50', 'cursor-not-allowed', 'pointer-events-none');
    btn.innerHTML = '<svg class="w-4 h-4 animate-spin inline mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg> Saving...';

    const payload = {
      logo_url: document.getElementById('sett-logo-url').value.trim() || null,
      cover_image_url: document.getElementById('sett-cover-url').value.trim() || null,
      restaurant_name: document.getElementById('sett-input-rest-name').value.trim(),
      owner_name: document.getElementById('sett-input-owner-name').value.trim(),
      cuisine: document.getElementById('sett-input-cuisine').value.trim(),
      phone: window.vyoraGetPhoneValue('sett-input-phone'),
      upi_id: document.getElementById('sett-input-upi-id')?.value.trim() || null,
      gstin: document.getElementById('sett-input-gstin')?.value.trim().toUpperCase() || null,
      fssai_number: document.getElementById('sett-input-fssai')?.value.trim() || null,
      tax_rate: parseFloat(document.getElementById('sett-input-tax-rate')?.value || '0') || 0,
      address: document.getElementById('sett-venue-address').value.trim(),
      google_maps_link: document.getElementById('sett-venue-maps').value.trim(),
    };

    try {
      const res = await fetch('/api/settings/venue', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.showToast?.('Venue profile & brand saved successfully!', 'success');
        document.getElementById('sett-rest-name-header').textContent = payload.restaurant_name;
        document.getElementById('sett-cuisine-header').textContent = payload.cuisine || 'General Restaurant';
        try {
          const cached = JSON.parse(localStorage.getItem('owner') || '{}');
          cached.restaurantName = payload.restaurant_name;
          cached.logoUrl = payload.logo_url;
          localStorage.setItem('owner', JSON.stringify(cached));
        } catch (_) {}
        await loadVenueSettings();
        snapshotInitialData();
      } else {
        const msg = data?.error?.message || data?.message || 'Failed to save venue profile';
        alert(msg);
      }
    } catch(err) {
      alert('Network error saving venue profile');
    } finally {
      btn.innerHTML = '<i data-lucide="save" class="w-3.5 h-3.5"></i><span>Save Venue Profile & Brand</span>';
      checkVenueDirty();
      if (window.lucide) lucide.createIcons();
    }
  }

  async function disconnectPaymentGateway() {
    if (!confirm('Disconnect your Razorpay keys? Customers will only see Cash / Pay at Counter until you link keys again.')) return;
    try {
      const res = await fetch('/api/settings/venue', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ razorpay_key_id: '' }),
      });
      const data = await res.json();
      if (data.success) {
        window.showToast?.('Razorpay keys disconnected.', 'info');
        await loadVenueSettings();
      } else {
        alert(data.error?.message || 'Failed to disconnect keys');
      }
    } catch (err) {
      alert('Network error disconnecting keys');
    }
  }

  async function savePaymentSettings(e) {
    e.preventDefault();
    const btn = document.getElementById('sett-payment-btn');
    btn.disabled = true;

    const keyId = document.getElementById('sett-rzp-key-id').value.trim();
    const keySecret = document.getElementById('sett-rzp-key-secret').value.trim();

    if (!keyId) {
      alert('Please enter your Razorpay Key ID');
      btn.disabled = false;
      return;
    }

    const payload = {
      razorpay_key_id: keyId,
    };
    if (keySecret) {
      payload.razorpay_key_secret = keySecret;
    }

    try {
      const res = await fetch('/api/settings/venue', {
        method: 'PUT',
        headers: window.getAuthHeader(),
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (data.success) {
        window.showToast?.('Payment gateway credentials saved!', 'success');
        await loadVenueSettings();
      } else {
        alert(data.error?.message || 'Failed to save payment keys');
      }
    } catch(err) {
      alert('Network error saving payment credentials');
    } finally {
      btn.disabled = false;
    }
  }

  function populateProfile(u) {
    // Header summary
    document.getElementById('sett-rest-name-header').textContent = u.restaurantName || 'Venue';
    document.getElementById('sett-username-header').textContent = '@' + u.username;
    document.getElementById('sett-cuisine-header').textContent = u.cuisine || 'General Restaurant';

    // Editable Inputs
    if (document.getElementById('sett-input-rest-name') && !document.getElementById('sett-input-rest-name').value) {
      document.getElementById('sett-input-rest-name').value = u.restaurantName || '';
    }
    if (document.getElementById('sett-input-owner-name') && !document.getElementById('sett-input-owner-name').value) {
      document.getElementById('sett-input-owner-name').value = u.ownerName || '';
    }
    if (document.getElementById('sett-input-cuisine') && !document.getElementById('sett-input-cuisine').value) {
      document.getElementById('sett-input-cuisine').value = u.cuisine || '';
    }
    if (document.getElementById('sett-input-phone') && !document.getElementById('sett-input-phone').value) {
      window.vyoraSetPhoneValue('sett-input-phone', u.phone || '');
    }
    if (document.getElementById('sett-input-email')) {
      document.getElementById('sett-input-email').value = u.email || '';
    }
    if (document.getElementById('sett-input-username')) {
      document.getElementById('sett-input-username').value = '@' + u.username;
    }

    renderAvatarBox(u.logoUrl || '');

    if (u.plan) {
      document.getElementById('sett-plan-badge').textContent = u.plan.tier + ' PLAN';
      document.getElementById('sett-plan-badge-tab').textContent = u.plan.tier + ' PLAN';
      document.getElementById('sett-plan-tier').textContent = u.plan.tier;
      document.getElementById('sett-plan-tables').textContent = (u.plan.max_tables > 0 ? u.plan.max_tables : '∞') + ' Tables';
      document.getElementById('sett-plan-rooms').textContent = (u.plan.max_rooms > 0 ? u.plan.max_rooms : '0') + ' Rooms';
      document.getElementById('sett-plan-price').textContent = '₹' + parseFloat(u.plan.price).toFixed(2);

      const roomsCard = document.getElementById('sett-plan-rooms-card');
      if (roomsCard) {
        if (u.businessType === 'RESTAURANT') {
          roomsCard.style.display = 'none';
        } else {
          roomsCard.style.display = 'block';
        }
      }

      // Show features
      if (Array.isArray(u.plan.features) && u.plan.features.length > 0) {
        document.getElementById('sett-plan-features').classList.remove('hidden');
        document.getElementById('sett-plan-features-list').innerHTML = u.plan.features.map(f =>
          `<li class="flex items-center gap-1.5">
            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
            <span>${f}</span>
          </li>`
        ).join('');
        if (window.lucide) lucide.createIcons();
      }

      // If not on FREE tier, change button text (and show Renew when expiring soon)
      if (u.plan.tier !== 'FREE') {
        const btn = document.querySelector('[onclick="openUpgradeModal()"]');
        if (btn) {
          const label = u.isExpiringSoon ? 'Renew / Change Plan' : 'Change Plan';
          btn.innerHTML = `<i data-lucide="repeat" class="w-4 h-4"></i><span>${label}</span>`;
          if (window.lucide) lucide.createIcons();
        }
      }
    }
  }

  // ─── UPGRADE MODAL ──────────────────────────────────────────────────

  async function openUpgradeModal() {
    document.getElementById('upgrade-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    hideUpgradeStatus();
    await loadAvailablePlans();
  }

  function closeUpgradeModal() {
    if (upgradeInProgress) return;
    document.getElementById('upgrade-modal').classList.add('hidden');
    document.body.style.overflow = '';
  }

  async function loadAvailablePlans() {
    const container = document.getElementById('upgrade-plans-container');
    container.innerHTML = `
      <div class="col-span-full p-12 text-center">
        <div class="inline-flex items-center gap-2 text-sm text-[var(--text-muted)]">
          <svg class="w-5 h-5 animate-spin text-[var(--accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg>
          Loading available plans...
        </div>
      </div>`;

    try {
      const res = await fetch('/api/plans/available', { headers: window.getAuthHeader() });
      const data = await res.json();

      if (data.success && data.data) {
        availablePlans = data.data.plans || [];
        upgradeCurrencySymbol = data.data.currency_symbol || '₹';
        upgradeCurrencyCode = data.data.currency_code || 'INR';
        renderUpgradePlans();
      } else {
        container.innerHTML = `<div class="col-span-full p-8 text-center text-sm text-red-500">${data.error?.message || 'Failed to load plans'}</div>`;
      }
    } catch(err) {
      console.error(err);
      container.innerHTML = `<div class="col-span-full p-8 text-center text-sm text-red-500">Network error loading plans. Please try again.</div>`;
    }
  }

  function setUpgradeBillingCycle(cycle) {
    upgradeBillingCycle = cycle;
    const mBtn = document.getElementById('upg-bill-monthly');
    const hyBtn = document.getElementById('upg-bill-halfyearly');
    if (mBtn && hyBtn) {
      mBtn.className = cycle === 'monthly'
        ? 'px-3 py-1.5 rounded-lg bg-[var(--accent)] text-white transition'
        : 'px-3 py-1.5 rounded-lg text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition';
      hyBtn.className = cycle === 'half_yearly'
        ? 'px-3 py-1.5 rounded-lg bg-[var(--accent)] text-white transition'
        : 'px-3 py-1.5 rounded-lg text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition';
    }
    renderUpgradePlans();
  }

  function renderUpgradePlans() {
    const container = document.getElementById('upgrade-plans-container');

    if (availablePlans.length === 0) {
      container.innerHTML = `<div class="col-span-full p-8 text-center text-sm text-[var(--text-muted)]">No upgrade plans available for your business type.</div>`;
      return;
    }

    const sorted = [...availablePlans].sort((a, b) => {
      if (a.is_current) return -1;
      if (b.is_current) return 1;
      return a.price - b.price;
    });

    container.innerHTML = sorted.map(plan => {
      const isCurrent = plan.is_current;
      const formatPlanNum = (val) => {
        const rounded = Math.round((Number(val ?? 0) + Number.EPSILON) * 100) / 100;
        if (!Number.isFinite(rounded)) return '0';
        return Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(2);
      };
      const basePrice = parseFloat(plan.price || 0);
      const hyTotal = plan.half_yearly_price !== null && plan.half_yearly_price !== undefined
        ? parseFloat(plan.half_yearly_price)
        : Math.round(basePrice * 6 * 0.85 * 100) / 100;
      const allowM = plan.allow_monthly !== undefined ? !!plan.allow_monthly : true;
      const allowHY = plan.allow_half_yearly !== undefined ? !!plan.allow_half_yearly : true;
      const isFree = basePrice <= 0 && hyTotal <= 0 && String(plan.tier || '').toUpperCase() === 'FREE';
      const cycleAllowed = isFree || (upgradeBillingCycle === 'half_yearly' ? allowHY : allowM);

      const effectiveMonthly = upgradeBillingCycle === 'half_yearly' ? (hyTotal / 6) : basePrice;
      const formattedDisplay = formatPlanNum(upgradeBillingCycle === 'half_yearly' && allowHY ? hyTotal : effectiveMonthly);
      const unitLabel = (upgradeBillingCycle === 'half_yearly' && allowHY && !isFree) ? '/6 months' : '/month';
      const isUpgrade = !isCurrent && (basePrice > (currentProfile?.plan?.price || 0) || hyTotal > ((currentProfile?.plan?.price || 0) * 6));

      let buttonHtml = '';
      if (isCurrent && isFree) {
        buttonHtml = `<button disabled class="w-full py-3 px-4 rounded-[var(--radius-md)] bg-[var(--bg-base)] text-[var(--text-muted)] font-bold text-xs cursor-not-allowed flex items-center justify-center gap-2">
          <i data-lucide="check-circle" class="w-4 h-4"></i>
          Current Plan
        </button>`;
      } else if (!cycleAllowed) {
        const altLabel = allowHY ? 'Half-Yearly Only' : 'Monthly Only';
        const altCycle = allowHY ? 'half_yearly' : 'monthly';
        buttonHtml = `<button type="button" onclick="setUpgradeBillingCycle('${altCycle}')" class="w-full py-3 px-4 rounded-[var(--radius-md)] border border-[var(--border)] bg-[var(--bg-surface)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] font-bold text-xs transition flex items-center justify-center gap-2">
          <i data-lucide="repeat" class="w-4 h-4"></i>
          Switch to ${altLabel}
        </button>`;
      } else if (isCurrent && !isFree) {
        buttonHtml = `<button onclick="initiateUpgrade('${plan.id}')" class="btn-brand w-full py-3 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 upgrade-btn min-h-[42px]" data-plan-id="${plan.id}">
          <i data-lucide="refresh-cw" class="w-4 h-4"></i>
          Renew Plan — ${upgradeCurrencySymbol}${formattedDisplay}${unitLabel === '/6 months' ? '/6mo' : '/mo'}
        </button>`;
      } else if (isFree) {
        buttonHtml = `<button onclick="initiateUpgrade('${plan.id}')" class="btn-surface w-full py-3 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 upgrade-btn min-h-[42px]" data-plan-id="${plan.id}">
          <i data-lucide="arrow-down" class="w-4 h-4"></i>
          Switch to Free
        </button>`;
      } else {
        buttonHtml = `<button onclick="initiateUpgrade('${plan.id}')" class="btn-brand w-full py-3 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 upgrade-btn min-h-[42px]" data-plan-id="${plan.id}">
          <i data-lucide="zap" class="w-4 h-4"></i>
          ${isUpgrade ? 'Upgrade Now' : 'Switch Plan'} — ${upgradeCurrencySymbol}${formattedDisplay}${unitLabel === '/6 months' ? '/6mo' : '/mo'}
        </button>`;
      }

      const featuresHtml = Array.isArray(plan.features) && plan.features.length > 0
        ? `<ul class="space-y-2 mt-4 flex-1">
            ${plan.features.map(f => `<li class="flex items-start gap-2 text-xs text-[var(--text-secondary)]">
              <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5"></i>
              <span>${f}</span>
            </li>`).join('')}
          </ul>`
        : '';

      return `
        <div class="p-6 rounded-[var(--radius-xl)] bg-[var(--bg-base)] border border-[var(--border)] flex flex-col justify-between relative ${isCurrent ? 'ring-2 ring-[var(--accent)]/30' : ''}">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--accent)]">${plan.tier}</span>
              ${isCurrent ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[var(--accent)]/10 text-[var(--accent)]">Active</span>' : ''}
            </div>
            <div class="flex items-baseline gap-1 mb-1">
              <span class="text-3xl font-black font-serif text-[var(--text-primary)]">${upgradeCurrencySymbol}${formattedDisplay}</span>
              <span class="text-xs text-[var(--text-muted)]">${unitLabel}</span>
            </div>
            <p class="text-[11px] text-[var(--text-muted)] mb-3">
              ${isFree ? 'Free forever' : (upgradeBillingCycle === 'half_yearly'
                ? (allowHY ? `Equivalent to ${upgradeCurrencySymbol}${formatPlanNum(hyTotal / 6)}/mo • Billed every 6 months` : 'Monthly billing only for this plan')
                : (allowM ? 'Billed monthly' : `Half-Yearly only (${upgradeCurrencySymbol}${formatPlanNum(hyTotal)} / 6 months)`))}
            </p>
            <div class="space-y-1.5 py-3 border-y border-[var(--border)] text-xs text-[var(--text-secondary)]">
              <div class="flex items-center justify-between">
                <span>Tables Allowance</span>
                <span class="font-bold text-[var(--text-primary)]">${plan.max_tables > 0 ? plan.max_tables : 'Unlimited'}</span>
              </div>
              ${(plan.business_type !== 'RESTAURANT' || plan.max_rooms > 0) ? `
              <div class="flex items-center justify-between">
                <span>Rooms Allowance</span>
                <span class="font-bold text-[var(--text-primary)]">${plan.max_rooms > 0 ? plan.max_rooms : 'Unlimited'}</span>
              </div>` : ''}
            </div>
            ${featuresHtml}
          </div>
          <div class="mt-6 pt-2">
            ${buttonHtml}
          </div>
        </div>
      `;
    }).join('');

    if (window.lucide) lucide.createIcons();
  }

  async function initiateUpgrade(planId) {
    const targetPlan = availablePlans.find(p => p.id === planId);
    if (!targetPlan) return;

    if (targetPlan.price <= 0) {
      if (!confirm('Are you sure you want to switch to the Free plan? Resource allowances will be adjusted.')) return;
    }

    upgradeInProgress = true;
    showUpgradeStatus('Processing plan update...', 'info');

    try {
      const res = await fetch('/api/plans/create-order', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ plan_id: planId, billing_cycle: upgradeBillingCycle }),
      });
      const data = await res.json();

      if (!res.ok || !data.success || !data.data) {
        showUpgradeStatus(data.error?.message || 'Failed to initialize upgrade', 'error');
        upgradeInProgress = false;
        return;
      }

      const orderData = data.data;

      if (orderData.free_upgrade) {
        showUpgradeStatus(orderData.message || 'Plan updated successfully!', 'success');
        setTimeout(() => {
          upgradeInProgress = false;
          closeUpgradeModal();
          location.reload();
        }, 1100);
        return;
      }

      const options = {
        key: orderData.razorpay_key_id,
        amount: orderData.amount,
        currency: orderData.currency,
        name: orderData.platform_name || 'Vyora Platform',
        description: `Upgrade to ${targetPlan.tier} (${upgradeBillingCycle === 'half_yearly' ? 'Half-Yearly' : 'Monthly'})`,
        order_id: orderData.razorpay_order_id,
        prefill: {
          name: orderData.owner_name || currentProfile?.ownerName || '',
          email: orderData.owner_email || currentProfile?.email || '',
          contact: orderData.owner_phone || currentProfile?.phone || '',
        },
        theme: {
          color: '#064E3B',
        },
        handler: async function(response) {
          await verifyUpgradePayment(planId, response);
        },
        modal: {
          ondismiss: function() {
            upgradeInProgress = false;
            hideUpgradeStatus();
          }
        }
      };

      const rzp = new Razorpay(options);
      rzp.on('payment.failed', function(resp) {
        showUpgradeStatus(`Payment failed: ${resp.error.description}`, 'error');
        upgradeInProgress = false;
      });
      rzp.open();

    } catch(err) {
      console.error(err);
      showUpgradeStatus('Failed to connect to payment gateway', 'error');
      upgradeInProgress = false;
    }
  }

  async function verifyUpgradePayment(planId, rzpResponse) {
    showUpgradeStatus('Verifying payment confirmation...', 'info');
    try {
      const res = await fetch('/api/plans/verify-payment', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify({
          plan_id: planId,
          razorpay_payment_id: rzpResponse.razorpay_payment_id,
          razorpay_order_id: rzpResponse.razorpay_order_id,
          razorpay_signature: rzpResponse.razorpay_signature,
        }),
      });
      const data = await res.json();
      if (data.success) {
        showUpgradeStatus('Payment confirmed! Plan upgraded successfully.', 'success');
        setTimeout(() => {
          closeUpgradeModal();
          location.reload();
        }, 1500);
      } else {
        showUpgradeStatus(data.error?.message || 'Payment verification failed', 'error');
      }
    } catch(err) {
      showUpgradeStatus('Network error verifying payment', 'error');
    } finally {
      upgradeInProgress = false;
    }
  }

  function showUpgradeStatus(msg, type) {
    const bar = document.getElementById('upgrade-status-bar');
    const content = document.getElementById('upgrade-status-content');
    if (!bar || !content) return;
    bar.classList.remove('hidden');

    if (type === 'error') {
      content.className = 'p-4 rounded-[var(--radius-md)] border border-red-500/20 bg-red-500/10 text-red-700 text-xs flex items-center gap-2';
      content.innerHTML = `<i data-lucide="alert-circle" class="w-4 h-4 text-red-500 shrink-0"></i><span>${msg}</span>`;
    } else if (type === 'success') {
      content.className = 'p-4 rounded-[var(--radius-md)] border border-emerald-500/20 bg-emerald-500/10 text-emerald-700 text-xs flex items-center gap-2';
      content.innerHTML = `<i data-lucide="check-circle" class="w-4 h-4 text-emerald-500 shrink-0"></i><span>${msg}</span>`;
    } else {
      content.className = 'p-4 rounded-[var(--radius-md)] border border-blue-500/20 bg-blue-500/10 text-blue-700 text-xs flex items-center gap-2';
      content.innerHTML = `<i data-lucide="loader" class="w-4 h-4 text-blue-500 shrink-0 animate-spin"></i><span>${msg}</span>`;
    }
    if (window.lucide) lucide.createIcons();
  }

  function hideUpgradeStatus() {
    const bar = document.getElementById('upgrade-status-bar');
    if (bar) bar.classList.add('hidden');
  }
</script>
@endsection
