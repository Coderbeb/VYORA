@extends('layouts.app')

@section('title', 'Self-Pickup & Takeaway Ordering')

@push('styles')
<style>
  @keyframes cartBarBounce {
    0% { transform: translateY(100%); }
    70% { transform: translateY(-4px); }
    100% { transform: translateY(0); }
  }
  .animate-cart-slide-up {
    animation: cartBarBounce 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
  }
  @keyframes pulseRing {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.5); }
    70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(234, 88, 12, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(234, 88, 12, 0); }
  }
  .animate-pulse-ring {
    animation: pulseRing 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
  }
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  button, a { -webkit-tap-highlight-color: transparent; touch-action: manipulation; }
  .dish-card { contain: layout style paint; }
  .takeaway-deferred-section {
    content-visibility: auto;
    contain-intrinsic-size: auto none auto 380px;
  }
</style>
@endpush

@section('content')
<div class="min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] pb-36">
  
  <!-- ═══════════════════════════════════════════════════════════════════
       1. STICKY TOP APP BAR
       ═══════════════════════════════════════════════════════════════════ -->
  <header class="sticky top-0 z-40 bg-[var(--bg-surface)] border-b border-[var(--border)] px-4 py-2.5 shadow-xs">
    <div class="max-w-2xl mx-auto flex items-center justify-between">
      <!-- Brand & Venue Name -->
      <div class="flex items-center gap-2.5 min-w-0">
        <div id="topbar-logo-box" class="w-9 h-9 rounded-[var(--radius-md)] bg-[var(--accent)] text-white flex items-center justify-center font-serif font-black text-base shadow-sm ring-2 ring-[var(--accent)]/20 shrink-0 overflow-hidden">
          <span id="topbar-logo-fallback" class="w-full h-full flex items-center justify-center"><i data-lucide="utensils" class="w-4 h-4"></i></span>
          <img id="topbar-logo-img" src="" alt="Venue logo" width="36" height="36" decoding="async" class="hidden w-full h-full object-cover">
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-1.5">
            <h1 id="header-rest-name" class="font-sans font-extrabold text-base sm:text-lg tracking-tight truncate max-w-[150px] sm:max-w-xs text-slate-900">
              Loading Menu...
            </h1>
            <span id="header-live-dot" class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Takeaway Ordering Live"></span>
          </div>
          <div class="flex items-center gap-1.5 text-xs">
            <span id="header-pickup-badge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-800 font-bold uppercase tracking-wider text-[10px] border border-emerald-500/20">
              <i data-lucide="shopping-bag" class="w-3 h-3 text-emerald-600"></i>
              <span id="header-pickup-label">Self-Pickup</span>
            </span>
            <span id="header-prep-badge" class="text-slate-500 font-medium hidden sm:inline">• Ready ~20m</span>
          </div>
        </div>
      </div>

      <!-- Quick Controls: Active Order Tracker Pill + Language Switcher -->
      <div class="flex items-center gap-2 shrink-0">
        <!-- Live Order Tracking Pill (Appears when active order in localStorage) -->
        <a id="takeaway-track-pill" href="#" class="hidden px-3 py-1.5 rounded-full bg-orange-500/15 text-orange-700 border border-orange-500/30 font-bold text-xs flex items-center gap-1.5 shadow-xs transition-transform duration-75 active:scale-95">
          <span class="w-2 h-2 rounded-full bg-orange-500"></span>
          <span id="track-pill-text">Track <span class="track-token-text font-mono font-black">#TK-000</span></span>
        </a>

        <!-- Bilingual Switcher [ EN | हिन्दी ] -->
        <div class="flex items-center rounded-full p-0.5 border border-slate-300 bg-[var(--bg-base)] text-xs font-bold shadow-2xs">
          <button type="button" id="lang-btn-en" onclick="setLanguage('en')" class="px-2.5 py-1 rounded-full text-[11px] font-bold transition-all bg-[#034d37] text-white shadow-xs cursor-pointer">EN</button>
          <button type="button" id="lang-btn-hi" onclick="setLanguage('hi')" class="px-2.5 py-1 rounded-full text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 cursor-pointer">हिन्दी</button>
        </div>
      </div>
    </div>
  </header>

  <!-- ═══════════════════════════════════════════════════════════════════
       2. VENUE BRAND HERO BANNER & PICKUP LOCATION
       ═══════════════════════════════════════════════════════════════════ -->
  <div class="bg-[var(--bg-surface)] border-b border-[var(--border)] overflow-hidden relative">
    <div class="max-w-2xl mx-auto p-4 sm:p-5 space-y-3.5">
      <!-- Title & Branding Row -->
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div id="hero-logo-box" class="w-14 h-14 sm:w-16 sm:h-16 rounded-[16px] bg-[var(--accent)] text-white flex items-center justify-center font-serif font-black text-2xl shadow-md border-2 border-white overflow-hidden shrink-0">
            <span id="hero-logo-fallback" class="w-full h-full flex items-center justify-center"><i data-lucide="store" class="w-6 h-6"></i></span>
            <img id="hero-logo-img" src="" alt="Venue logo" width="64" height="64" decoding="async" class="hidden w-full h-full object-cover">
          </div>
          <div class="min-w-0">
            <h2 id="hero-rest-name" class="font-serif font-black text-xl sm:text-2xl text-[var(--text-primary)] leading-tight truncate">-</h2>
            <p id="hero-cuisine" class="text-xs text-[var(--text-muted)] font-semibold mt-0.5 truncate">-</p>
            <div class="flex items-center gap-2 mt-1">
              <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                <i data-lucide="clock" class="w-3 h-3 text-emerald-600"></i>
                <span id="text-prep-time">Ready in <strong id="hero-prep-time">~20</strong> mins</span>
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Store Physical Address & Maps Navigation Bar -->
      <div class="p-3.5 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs shadow-2xs">
        <div class="flex items-start gap-2.5 min-w-0">
          <i data-lucide="map-pin" class="w-4 h-4 text-red-500 shrink-0 mt-0.5"></i>
          <div class="min-w-0">
            <span class="font-bold text-[var(--text-primary)]" id="label-pickup-location">Pickup Store Location:</span>
            <p id="hero-address" class="text-[var(--text-secondary)] mt-0.5 leading-relaxed line-clamp-2">Loading store address...</p>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
          <a id="btn-maps-directions" href="#" target="_blank" class="flex-1 sm:flex-none px-3.5 py-1.5 rounded-[var(--radius-sm)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5 active:scale-95">
            <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
            <span id="btn-text-directions">Get Directions</span>
          </a>
          <a id="btn-call-store" href="#" class="px-3.5 py-1.5 rounded-[var(--radius-sm)] border border-[var(--border)] bg-white hover:bg-[var(--bg-hover)] text-[var(--text-primary)] font-bold text-xs transition flex items-center justify-center gap-1.5 active:scale-95 shadow-2xs">
            <i data-lucide="phone" class="w-3.5 h-3.5"></i>
            <span id="btn-text-call">Call</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════════════
       3. CONTROLS, SEARCH, DIETARY TABS & CATEGORIES
       ═══════════════════════════════════════════════════════════════════ -->
  <main class="max-w-2xl mx-auto px-4 pt-3.5 space-y-3.5">

    <!-- Online Takeaway Unavailable Banner (Shown when online Razorpay payment is not configured) -->
    <div id="takeaway-unavailable-banner" role="status" class="hidden p-4 rounded-[var(--radius-lg)] bg-amber-50 border border-amber-300 text-amber-950 shadow-xs space-y-2.5">
      <div class="flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-700 flex items-center justify-center shrink-0">
          <i data-lucide="store" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0 flex-1">
          <h3 id="unavail-title" class="font-sans font-extrabold text-sm text-amber-950">Online Takeaway Unavailable</h3>
          <p id="unavail-desc" class="text-xs text-amber-900 mt-0.5 leading-relaxed">
            Prepaid online payment is not enabled for takeaway at this restaurant. Please visit the restaurant directly to place your order.
          </p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2 pl-12">
        <a id="unavail-directions-btn" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-amber-900 hover:bg-amber-950 text-white font-bold text-xs transition inline-flex items-center gap-1.5">
          <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
          <span>Visit Restaurant (Directions)</span>
        </a>
        <a id="unavail-call-btn" href="#" class="hidden px-3 py-1.5 rounded-lg bg-white border border-amber-300 hover:bg-amber-100 text-amber-950 font-bold text-xs transition inline-flex items-center gap-1.5">
          <i data-lucide="phone" class="w-3.5 h-3.5"></i>
          <span>Call Restaurant</span>
        </a>
      </div>
    </div>
    
    <!-- Search Box with Clear Button -->
    <div class="relative">
      <input 
        type="text" 
        id="cust-search" 
        oninput="filterCustomerDishes()" 
        placeholder="Search dishes, flavours, ingredients..." 
        class="w-full pl-9 pr-9 py-2.5 text-xs bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-lg)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] placeholder-[var(--text-muted)] shadow-xs transition"
      >
      <i data-lucide="search" class="w-4 h-4 text-[var(--text-muted)] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <button id="search-clear-btn" onclick="clearSearch()" class="hidden absolute right-3 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-[var(--text-muted)] hover:text-[var(--text-primary)]">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
      </button>
    </div>

    <!-- Dietary Filter Tabs [ All | Pure Veg | Non-Veg ] -->
    <div class="flex items-center gap-1.5 p-1 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-xs text-xs font-bold">
      <button onclick="setDietFilter('all')" id="diet-tab-all" class="flex-1 py-1.5 rounded-[var(--radius-md)] text-center transition bg-[var(--accent)] text-white shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        <span id="text-diet-all">All Items</span>
      </button>
      <button onclick="setDietFilter('veg')" id="diet-tab-veg" class="flex-1 py-1.5 rounded-[var(--radius-md)] text-center transition text-emerald-800 hover:bg-emerald-50 flex items-center justify-center gap-1.5 cursor-pointer">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none">
          <rect x="1" y="1" width="14" height="14" rx="3.5" stroke="#059669" stroke-width="1.8" fill="#ECFDF5"/>
          <circle cx="8" cy="8" r="3.5" fill="#059669"/>
        </svg>
        <span id="text-diet-veg">Pure Veg</span>
      </button>
      <button onclick="setDietFilter('nonveg')" id="diet-tab-nonveg" class="flex-1 py-1.5 rounded-[var(--radius-md)] text-center transition text-orange-800 hover:bg-orange-50 flex items-center justify-center gap-1.5 cursor-pointer">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none">
          <rect x="1" y="1" width="14" height="14" rx="3.5" stroke="#DC2626" stroke-width="1.8" fill="#FEF2F2"/>
          <polygon points="8,4.2 12,11.5 4,11.5" fill="#DC2626"/>
        </svg>
        <span id="text-diet-nonveg">Non-Veg</span>
      </button>
    </div>

    <!-- Category Filter Pills Bar (Horizontal Scroll) -->
    <div id="category-pills" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
      <button onclick="filterCategory('all')" class="cat-pill px-4 py-2 rounded-full text-xs font-bold transition bg-[var(--accent)] text-white shadow-xs shrink-0 cursor-pointer" data-cat="all">
        All Items
      </button>
    </div>

    <!-- Menu Items Grid Container -->
    <div id="menu-container" class="space-y-6">
      <div class="p-12 text-center text-sm text-[var(--text-muted)] flex items-center justify-center gap-2">
        <svg class="w-5 h-5 animate-spin text-[var(--accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg>
        <span>Loading delicious takeaway dishes...</span>
      </div>
    </div>
  </main>

  <!-- ═══════════════════════════════════════════════════════════════════
       4. STICKY BOTTOM CART DRAWER BAR
       ═══════════════════════════════════════════════════════════════════ -->
  <div id="cart-bar" class="fixed bottom-0 left-0 right-0 z-40 bg-[var(--bg-surface)] border-t border-[var(--border)] shadow-2xl p-3.5 transition-transform duration-150 translate-y-full">
    <div class="max-w-2xl mx-auto flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-[var(--radius-md)] bg-[var(--accent)]/10 text-[var(--accent)] flex items-center justify-center font-bold relative">
          <i data-lucide="shopping-bag" class="w-5 h-5"></i>
          <span id="cart-badge" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-[var(--accent)] text-white text-[10px] font-bold flex items-center justify-center shadow-sm">0</span>
        </div>
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--text-muted)]" id="label-takeaway-cart">Takeaway Cart</span>
          <div class="font-serif font-black text-lg text-[var(--text-primary)]">
            ₹<span id="cart-total-amount">0.00</span>
          </div>
        </div>
      </div>
      <button onclick="openCheckoutModal()" class="px-5 py-2.5 rounded-[var(--radius-md)] bg-gradient-to-r from-[var(--accent)] to-emerald-700 hover:from-emerald-700 hover:to-[var(--accent)] text-white font-bold text-xs sm:text-sm shadow-md transition flex items-center gap-2 active:scale-95 cursor-pointer">
        <span id="btn-text-proceed">Proceed to Pickup & Pay</span>
        <i data-lucide="arrow-right" class="w-4 h-4"></i>
      </button>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════════════
       5. SINGLE PRODUCT DETAILS MODAL / BOTTOM SHEET (Exact Customizer)
       ═══════════════════════════════════════════════════════════════════ -->
  <div id="dish-detail-modal" class="fixed inset-0 bg-black/60 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden overscroll-contain transition-opacity" role="dialog" aria-modal="true" aria-labelledby="detail-title">
    <div id="dish-detail-sheet" class="bg-white border-2 border-slate-200 rounded-t-[28px] sm:rounded-2xl shadow-2xl w-full max-w-lg p-5 sm:p-6 max-h-[88vh] flex flex-col justify-between animate-in slide-in-from-bottom duration-300 relative overscroll-contain">
      <!-- Swipe Down Drag Handle -->
      <div class="w-12 h-1.5 bg-slate-300 rounded-full mx-auto mb-3 cursor-grab"></div>

      <!-- Close Button -->
      <button onclick="closeDishDetailModal()" class="absolute top-3.5 right-3.5 z-10 w-9 h-9 rounded-full bg-slate-900/85 hover:bg-slate-950 text-white transition flex items-center justify-center cursor-pointer active:scale-95 shadow-sm" aria-label="Close dish details">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>

      <div class="overflow-y-auto pr-2 pt-2 space-y-4 overscroll-contain">
        <!-- Hero Dish Image -->
        <div id="detail-image-container" class="relative w-full h-48 sm:h-56 rounded-xl overflow-hidden bg-slate-100 border border-slate-200">
          <img id="detail-image" src="" alt="" class="w-full h-full object-cover">
        </div>

        <!-- Badges & Prep Time -->
        <div class="flex items-center justify-between gap-2 flex-wrap">
          <div class="flex items-center gap-2 flex-wrap">
            <span id="detail-diet-badge"></span>
            <span id="detail-category-badge" class="px-2.5 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-800 text-xs font-bold"></span>
          </div>
          <span id="detail-prep-time" class="text-xs font-mono font-bold text-slate-600 flex items-center gap-1"></span>
        </div>

        <!-- Dish Title & Price -->
        <div class="flex items-baseline justify-between gap-3">
          <h3 id="detail-title" class="font-sans font-black text-xl sm:text-2xl text-slate-900 leading-tight"></h3>
          <span id="detail-price" class="font-mono font-black text-2xl text-[#034d37] shrink-0"></span>
        </div>

        <!-- Description -->
        <div>
          <h4 id="detail-about-label" class="text-xs font-black uppercase tracking-wider text-slate-500 mb-1">About This Dish</h4>
          <p id="detail-desc" class="text-xs sm:text-sm text-slate-700 leading-relaxed font-medium"></p>
        </div>

        <!-- Portion Variants Section (Half / Full / Regular / Large) -->
        <div id="detail-variants-section" class="hidden space-y-2 pt-3 border-t border-slate-200">
          <div class="flex items-center justify-between">
            <h4 id="detail-portion-title" class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
              Portion Size
            </h4>
            <span id="detail-portion-badge" class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">Required</span>
          </div>
          <div id="detail-variants-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <!-- Injected by JS -->
          </div>
        </div>

        <!-- Add-Ons Section -->
        <div id="detail-addons-section" class="hidden space-y-2 pt-3 border-t border-slate-200">
          <div class="flex items-center justify-between">
            <h4 id="detail-addons-title" class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
              Add-Ons & Extras
            </h4>
            <span id="detail-addons-badge" class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">Optional</span>
          </div>
          <div id="detail-addons-list" class="space-y-1.5">
            <!-- Injected by JS -->
          </div>
        </div>

        <!-- Special Cooking Instructions -->
        <div id="detail-notes-section" class="space-y-1.5 pt-3 border-t border-slate-200">
          <label class="block text-xs font-black uppercase tracking-wider text-slate-800 flex items-center justify-between">
            <span id="detail-notes-label">Special Instructions</span>
            <span class="text-[10px] font-normal text-slate-400">Optional</span>
          </label>
          <input type="text" id="detail-item-notes" placeholder="e.g. Less spicy, pack extra chutney, make it crisp" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 bg-slate-50 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#034d37] transition font-medium">
        </div>
      </div>

      <!-- Bottom Order CTA -->
      <div class="pt-4 mt-3 border-t border-slate-200 flex items-center gap-3">
        <!-- Stepper -->
        <div id="detail-qty-stepper" class="flex items-center bg-slate-100 border-2 border-slate-300 rounded-xl p-1 shrink-0">
          <button onclick="decrementDetailQty()" class="min-w-[44px] min-h-[44px] rounded-lg bg-white text-slate-800 font-black hover:bg-slate-200 transition flex items-center justify-center cursor-pointer shadow-xs active:scale-90" aria-label="Decrease quantity">
            <i data-lucide="minus" class="w-4 h-4"></i>
          </button>
          <span id="detail-qty" class="w-8 text-center font-mono font-black text-base text-slate-900">1</span>
          <button onclick="incrementDetailQty()" class="min-w-[44px] min-h-[44px] rounded-lg bg-[#034d37] text-white font-black hover:bg-[#023d2b] transition flex items-center justify-center cursor-pointer shadow-xs active:scale-90" aria-label="Increase quantity">
            <i data-lucide="plus" class="w-4 h-4"></i>
          </button>
        </div>

        <!-- Add to Order Button -->
        <button onclick="addDetailToCart()" id="detail-add-btn" class="flex-1 py-3.5 px-4 rounded-xl bg-[#034d37] hover:bg-[#023d2b] text-white font-black text-sm shadow-md transition-all flex items-center justify-center gap-2 active:scale-95 cursor-pointer">
          <span id="detail-add-btn-text">Add to Order</span>
          <span id="detail-btn-price" class="font-mono opacity-90 font-bold">• ₹0.00</span>
        </button>
      </div>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════════════
       6. CHECKOUT MODAL (Zero Login — Name + Phone + Verification)
       ═══════════════════════════════════════════════════════════════════ -->
  <div id="checkout-modal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4 hidden overscroll-contain">
    <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-2xl w-full max-w-lg relative max-h-[92vh] overflow-y-auto overscroll-contain">
      <!-- Modal Header -->
      <div class="sticky top-0 z-10 bg-[var(--bg-surface)] border-b border-[var(--border)] px-5 py-4 flex items-center justify-between rounded-t-[var(--radius-xl)]">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-[var(--radius-md)] bg-[var(--accent)]/10 text-[var(--accent)] flex items-center justify-center shrink-0">
            <i data-lucide="shopping-bag" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]" id="label-confirm-takeaway">Confirm Takeaway Order</h3>
            <p class="text-xs text-[var(--text-secondary)]">Zero login required • Collect at counter with your token</p>
          </div>
        </div>
        <button onclick="closeCheckoutModal()" class="p-1.5 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-hover)] cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Modal Body -->
      <form onsubmit="submitTakeawayOrder(event)" class="p-5 sm:p-6 space-y-4">
        <!-- Customer Details -->
        <div class="space-y-3">
          <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)] flex items-center gap-1.5">
            <i data-lucide="user" class="w-3.5 h-3.5"></i>
            <span>Your Pickup Credentials</span>
          </h4>
          <div>
            <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Your Full Name *</label>
            <input type="text" id="cust-name" required placeholder="e.g. Rahul Sharma" class="w-full px-3.5 py-2 text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium">
          </div>
          <div>
            <label class="block text-xs font-semibold text-[var(--text-secondary)] mb-1">Phone Number (Pickup Verification) *</label>
            <x-phone-input id="cust-phone" :required="true" />
            <p class="text-[11px] text-[var(--text-muted)] mt-1">Used by the restaurant counter to verify your pickup token when collecting.</p>
          </div>
          <div>
            <div class="flex items-center justify-between mb-1">
              <label class="block text-xs font-semibold text-[var(--text-secondary)]">Kitchen / Packaging Notes</label>
              <span id="notes-char-count" class="text-[10px] font-mono text-[var(--text-muted)]">0/500</span>
            </div>
            <input type="text" id="cust-notes" maxlength="500" oninput="document.getElementById('notes-char-count').textContent = this.value.length + '/500'" placeholder="e.g. Extra napkins, less spicy, pack gravy separately" class="w-full px-3.5 py-2 text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-sm)] focus:outline-none focus:border-[var(--accent)] text-[var(--text-primary)] font-medium">
          </div>
        </div>

        <!-- Prepaid Online Payment Notice (Razorpay UPI / Cards Only) -->
        <div class="pt-2 border-t border-[var(--border)] space-y-2.5">
          <div class="flex items-center justify-between">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text-muted)]">Payment Method</label>
            <span id="payment-badge-tag" class="text-[10px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full flex items-center gap-1">
              Prepaid Direct to Restaurant
            </span>
          </div>

          <div class="p-3 rounded-[var(--radius-md)] border-2 border-emerald-600 bg-emerald-50/60 flex items-center justify-between gap-2">
            <div>
              <span class="block text-xs font-bold text-slate-900">Prepaid Online via Razorpay</span>
              <span class="text-[10px] text-slate-600">Pay via UPI (GPay, PhonePe, Paytm), Cards or Netbanking &bull; <a href="/terms" class="underline hover:text-slate-900">Terms</a> &bull; <a href="/policy" class="underline hover:text-slate-900">Policy</a></span>
            </div>
            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0"></i>
          </div>
        </div>

        <!-- Order Items Summary Review -->
        <div class="border-t border-[var(--border)] pt-3 space-y-2">
          <div class="flex items-center justify-between text-xs font-bold text-[var(--text-primary)]">
            <span>Order Summary</span>
            <span id="summary-items-count">0 items</span>
          </div>
          <div id="summary-items-list" class="max-h-44 overflow-y-auto space-y-2 text-xs text-[var(--text-secondary)] divide-y divide-[var(--border)] pr-1"></div>
          <div class="border-t border-[var(--border)] pt-2 flex items-center justify-between font-serif font-black text-base text-[var(--text-primary)]">
            <span>Total Payable</span>
            <span>₹<span id="summary-total-amount">0.00</span></span>
          </div>
        </div>

        <!-- Status / Error message container -->
        <div id="checkout-error" class="hidden p-3 rounded-[var(--radius-sm)] bg-red-500/10 border border-red-500/20 text-xs text-red-600 font-semibold"></div>

        <!-- Submit Button -->
        <div class="pt-2">
          <button type="submit" id="btn-pay-submit" class="w-full py-3.5 px-4 rounded-[var(--radius-md)] bg-gradient-to-r from-[var(--accent)] to-emerald-700 hover:from-emerald-700 hover:to-[var(--accent)] text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer active:scale-95">
            <i data-lucide="lock" class="w-4 h-4"></i>
            <span>Pay Online (UPI / Card) • ₹<span id="btn-pay-amount">0.00</span></span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Razorpay Checkout SDK -->
<script defer src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
  const RESTAURANT_SLUG = "{{ $username }}";
  const MENU_CACHE_KEY = 'vyora_takeaway_menu_v1_' + RESTAURANT_SLUG.toLowerCase();
  window.__INITIAL_TAKEAWAY_MENU__ = @json($initialMenu ?? null);
  let venueData = null;
  let allCategories = [];
  let allMenuItems = [];
  let currentLanguage = localStorage.getItem('vyora_lang') || 'en';
  let activeDietFilter = 'all';
  let activeCategoryFilter = 'all';

  // Customizer state
  let activeDetailDish = null;
  let detailQty = 1;
  let selectedDetailVariant = null;
  let selectedDetailAddons = new Map();

  // Cart: Map of cartKey -> { item, quantity, unitPrice, selectedVariant, selectedAddons, notes }
  let cart = new Map();

  // Authentic Icons
  const VYORA_ICONS = {
    vegDot: `<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="3.5" stroke="#059669" stroke-width="1.8" fill="#ECFDF5"/><circle cx="8" cy="8" r="3.5" fill="#059669"/></svg>`,
    nonVegDot: `<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="3.5" stroke="#DC2626" stroke-width="1.8" fill="#FEF2F2"/><polygon points="8,4.2 12,11.5 4,11.5" fill="#DC2626"/></svg>`,
    clock: `<svg class="w-3 h-3 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`,
    plus: `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>`,
    minus: `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/></svg>`,
  };

  // Translations
  const TRANSLATIONS = {
    en: {
      searchPlaceholder: "Search dishes, flavours, ingredients...",
      allItems: "All Items",
      pureVeg: "Pure Veg",
      nonVeg: "Non-Veg",
      add: "Add",
      customizable: "Customizable",
      inOrder: "in order",
      readyIn: "Ready in",
      pickupLocation: "Pickup Store Location:",
      directions: "Get Directions",
      call: "Call",
      takeawayCart: "Takeaway Cart",
      proceedPickup: "Proceed to Pickup & Pay",
      aboutDish: "About This Dish",
      portionSize: "Portion Size",
      addonsExtras: "Add-Ons & Extras",
      specialInstructions: "Special Instructions",
      addToOrder: "Add to Order",
      confirmTakeaway: "Confirm Takeaway Order",
      unavailTitle: "Online Takeaway Unavailable",
      unavailDesc: "Prepaid online payment is not enabled for takeaway at this restaurant. Please visit the restaurant directly to place your order.",
      visitToOrder: "Visit Restaurant",
    },
    hi: {
      searchPlaceholder: "व्यंजन, पेय या सामग्री खोजें...",
      allItems: "सभी व्यंजन",
      pureVeg: "शुद्ध शाकाहारी",
      nonVeg: "मांसाहारी",
      add: "जोड़ें",
      customizable: "कस्टमाइज़ेबल",
      inOrder: "ऑर्डर में",
      readyIn: "तैयार होने में",
      pickupLocation: "पिकअप स्टोर का पता:",
      directions: "दिशा निर्देश",
      call: "कॉल करें",
      takeawayCart: "टेकअवे कार्ट",
      proceedPickup: "पिकअप व भुगतान करें",
      aboutDish: "इस व्यंजन के बारे में",
      portionSize: "मात्रा / पोर्शन साइज",
      addonsExtras: "अतिरिक्त ऐड-ऑन्स",
      specialInstructions: "विशेष निर्देश",
      addToOrder: "ऑर्डर में जोड़ें",
      confirmTakeaway: "टेकअवे ऑर्डर कन्फर्म करें",
      unavailTitle: "ऑनलाइन टेकअवे उपलब्ध नहीं है",
      unavailDesc: "इस रेस्टोरेंट में टेकअवे के लिए ऑनलाइन भुगतान चालू नहीं है। कृपया ऑर्डर करने के लिए सीधे रेस्टोरेंट पर जाएँ।",
      visitToOrder: "रेस्टोरेंट पर जाएँ",
    }
  };

  function t(k) {
    return TRANSLATIONS[currentLanguage]?.[k] || TRANSLATIONS['en'][k] || k;
  }

  function setLanguage(lang) {
    currentLanguage = lang;
    localStorage.setItem('vyora_lang', lang);
    applyLanguageUI();
    renderMenuItems();
  }

  function applyLanguageUI() {
    const isEn = currentLanguage === 'en';
    const btnEn = document.getElementById('lang-btn-en');
    const btnHi = document.getElementById('lang-btn-hi');
    if (btnEn && btnHi) {
      if (isEn) {
        btnEn.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold transition-all bg-[#034d37] text-white shadow-xs cursor-pointer';
        btnHi.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
      } else {
        btnHi.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold transition-all bg-[#034d37] text-white shadow-xs cursor-pointer';
        btnEn.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
      }
    }
    document.getElementById('cust-search').placeholder = t('searchPlaceholder');
    document.getElementById('text-diet-all').textContent = t('allItems');
    document.getElementById('text-diet-veg').textContent = t('pureVeg');
    document.getElementById('text-diet-nonveg').textContent = t('nonVeg');
    document.getElementById('label-pickup-location').textContent = t('pickupLocation');
    document.getElementById('btn-text-directions').textContent = t('directions');
    document.getElementById('btn-text-call').textContent = t('call');
    document.getElementById('label-takeaway-cart').textContent = t('takeawayCart');
    document.getElementById('btn-text-proceed').textContent = t('proceedPickup');
    document.getElementById('detail-about-label').textContent = t('aboutDish');
    document.getElementById('detail-portion-title').textContent = t('portionSize');
    document.getElementById('detail-addons-title').textContent = t('addonsExtras');
    document.getElementById('detail-notes-label').textContent = t('specialInstructions');
    document.getElementById('detail-add-btn-text').textContent = (venueData && !venueData.hasPaymentKeys) ? t('visitToOrder') : t('addToOrder');
    document.getElementById('label-confirm-takeaway').textContent = t('confirmTakeaway');
    const unavailTitle = document.getElementById('unavail-title');
    const unavailDesc = document.getElementById('unavail-desc');
    if (unavailTitle) unavailTitle.textContent = t('unavailTitle');
    if (unavailDesc) unavailDesc.textContent = t('unavailDesc');
  }

  // ─── INITIALIZATION ──────────────────────────────────────────────────

  document.addEventListener('DOMContentLoaded', async () => {
    applyLanguageUI();
    checkActiveOrderTracking();
    handleRedirectPaymentError();
    await loadMenu();
  });

  function handleRedirectPaymentError() {
    try {
      const params = new URLSearchParams(window.location.search);
      const paymentErr = params.get('payment_error');
      if (paymentErr) {
        if (window.showToast) window.showToast(paymentErr, 'error');
        params.delete('payment_error');
        const cleanSearch = params.toString();
        const cleanUrl = window.location.pathname + (cleanSearch ? '?' + cleanSearch : '') + window.location.hash;
        history.replaceState(null, '', cleanUrl);
      }
    } catch (e) {}
  }

  // Zero-Login Active Order Detection from LocalStorage
  function checkActiveOrderTracking() {
    const activeToken = localStorage.getItem('vyora_active_takeaway_token_' + RESTAURANT_SLUG);
    const pill = document.getElementById('takeaway-track-pill');
    if (activeToken && pill) {
      pill.href = `/takeaway/${RESTAURANT_SLUG}/track/${encodeURIComponent(activeToken)}`;
      pill.querySelector('.track-token-text').textContent = activeToken.startsWith('#') ? activeToken : '#' + activeToken;
      pill.classList.remove('hidden');
    }
  }

  function applyMenuPayload(menuData) {
    venueData = menuData.restaurant;
    allCategories = menuData.categories || [];
    allMenuItems = [];
    allCategories.forEach(cat => {
      if (cat.items) {
        cat.items.forEach(item => {
          item.categoryName = cat.name;
          item.categoryId = cat.id;
          allMenuItems.push(item);
        });
      }
    });

    // Populate Header & Hero
    document.getElementById('header-rest-name').textContent = venueData.name;
    document.getElementById('hero-rest-name').textContent = venueData.name;
    document.getElementById('hero-cuisine').textContent = venueData.cuisine || 'Restaurant & Kitchen';
    document.getElementById('hero-address').textContent = venueData.address || 'Address on file with restaurant';
    const prepMins = menuData.estimatedPrepTime || 20;
    document.getElementById('hero-prep-time').textContent = '~' + prepMins;
    document.getElementById('header-prep-badge').textContent = `• Ready ~${prepMins}m`;

    // Brand Logo
    if (venueData.logoUrl) {
      const logoImg = document.getElementById('hero-logo-img');
      const logoFallback = document.getElementById('hero-logo-fallback');
      const topLogoImg = document.getElementById('topbar-logo-img');
      const topLogoFallback = document.getElementById('topbar-logo-fallback');
      if (logoImg && logoFallback) {
        logoImg.src = venueData.logoUrl;
        logoImg.classList.remove('hidden');
        logoFallback.classList.add('hidden');
      }
      if (topLogoImg && topLogoFallback) {
        topLogoImg.src = venueData.logoUrl;
        topLogoImg.classList.remove('hidden');
        topLogoFallback.classList.add('hidden');
      }
    } else {
      const char = (venueData.name || 'V').charAt(0).toUpperCase();
      document.getElementById('hero-logo-fallback').textContent = char;
      document.getElementById('topbar-logo-fallback').textContent = char;
    }

    // Maps & Phone Links
    const mapsUrl = venueData.googleMapsLink
      ? venueData.googleMapsLink
      : 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent((venueData.name || '') + ' ' + (venueData.address || ''));
    document.getElementById('btn-maps-directions').href = mapsUrl;
    const unavailDirectionsBtn = document.getElementById('unavail-directions-btn');
    if (unavailDirectionsBtn) unavailDirectionsBtn.href = mapsUrl;

    const unavailCallBtn = document.getElementById('unavail-call-btn');
    if (venueData.phone) {
      document.getElementById('btn-call-store').href = 'tel:' + venueData.phone;
      if (unavailCallBtn) {
        unavailCallBtn.href = 'tel:' + venueData.phone;
        unavailCallBtn.classList.remove('hidden');
      }
    } else {
      document.getElementById('btn-call-store').style.display = 'none';
    }

    // Enforce prepaid Razorpay-only takeaway rule on frontend UI
    const unavailBanner = document.getElementById('takeaway-unavailable-banner');
    const liveDot = document.getElementById('header-live-dot');
    const pickupBadge = document.getElementById('header-pickup-badge');
    const pickupLabel = document.getElementById('header-pickup-label');

    if (!venueData.hasPaymentKeys) {
      cart.clear();
      updateCartBar();
      if (unavailBanner) unavailBanner.classList.remove('hidden');
      if (liveDot) {
        liveDot.className = 'w-2 h-2 rounded-full bg-amber-500 shrink-0';
        liveDot.title = 'Online Takeaway Unavailable — Visit Restaurant';
      }
      if (pickupBadge) {
        pickupBadge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-900 font-bold uppercase tracking-wider text-[10px] border border-amber-500/30';
      }
      if (pickupLabel) pickupLabel.textContent = 'Visit Restaurant';
    } else {
      if (unavailBanner) unavailBanner.classList.add('hidden');
      if (liveDot) {
        liveDot.className = 'w-2 h-2 rounded-full bg-emerald-500 shrink-0';
        liveDot.title = 'Takeaway Ordering Live';
      }
      if (pickupBadge) {
        pickupBadge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-800 font-bold uppercase tracking-wider text-[10px] border border-emerald-500/20';
      }
      if (pickupLabel) pickupLabel.textContent = 'Self-Pickup';
    }

    applyLanguageUI();
    renderCategoryPills();
    renderMenuItems();
    if (window.lucide) lucide.createIcons();
  }

  function renderMenuError(message) {
    document.getElementById('menu-container').innerHTML = `
      <div class="p-10 text-center max-w-md mx-auto bg-amber-50 border border-amber-200 rounded-2xl space-y-3">
        <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-700 mx-auto flex items-center justify-center text-xl font-bold">!</div>
        <h3 class="font-serif font-bold text-lg text-amber-950">${escapeHtml(message || 'Online Takeaway Unavailable')}</h3>
        <p class="text-xs text-amber-900 leading-relaxed">Online takeaway ordering is unavailable right now. Please visit the restaurant directly to place your order.</p>
      </div>`;
  }

  async function loadMenu() {
    let hydratedSnapshot = null;

    // 1. Instant zero-waterfall hydration from server-embedded payload
    const initialBody = window.__INITIAL_TAKEAWAY_MENU__?.body;
    if (initialBody && initialBody.success && initialBody.data) {
      hydratedSnapshot = JSON.stringify(initialBody.data);
      applyMenuPayload(initialBody.data);
      try {
        localStorage.setItem(MENU_CACHE_KEY, JSON.stringify({ ts: Date.now(), data: initialBody.data }));
      } catch (e) {}
      return;
    } else if (initialBody && initialBody.success === false) {
      renderMenuError(initialBody.error?.message);
      return;
    }

    // 2. Client SWR cache fallback before network completes
    try {
      const cachedRaw = localStorage.getItem(MENU_CACHE_KEY);
      if (cachedRaw) {
        const cached = JSON.parse(cachedRaw);
        if (cached?.data && Date.now() - (cached.ts || 0) < 10 * 60 * 1000) {
          hydratedSnapshot = JSON.stringify(cached.data);
          applyMenuPayload(cached.data);
        }
      }
    } catch (e) {}

    try {
      const res = await fetch('/api/public/takeaway/menu?restaurant=' + encodeURIComponent(RESTAURANT_SLUG));
      const data = await res.json();

      if (!data.success) {
        renderMenuError(data.error?.message);
        return;
      }

      const freshSnapshot = JSON.stringify(data.data);
      try {
        localStorage.setItem(MENU_CACHE_KEY, JSON.stringify({ ts: Date.now(), data: data.data }));
      } catch (e) {}

      if (freshSnapshot !== hydratedSnapshot) {
        applyMenuPayload(data.data);
      }
    } catch (err) {
      console.error(err);
      if (!hydratedSnapshot) {
        document.getElementById('menu-container').innerHTML = `
          <div class="p-8 text-center text-xs text-red-500">
            Failed to load takeaway menu. Please check your connection.
          </div>`;
      }
    }
  }

  // ─── CATEGORY & FILTER CONTROLS ──────────────────────────────────────

  function renderCategoryPills() {
    const container = document.getElementById('category-pills');
    const pills = allCategories.map(cat => `
      <button onclick="filterCategory('${cat.id}')" class="cat-pill px-4 py-2 rounded-full text-xs font-semibold transition border border-slate-300 text-slate-700 hover:bg-slate-100 shrink-0 cursor-pointer" data-cat="${cat.id}">
        ${escapeHtml(cat.name)} (${cat.items?.length || 0})
      </button>
    `).join('');
    container.innerHTML = `
      <button onclick="filterCategory('all')" class="cat-pill px-4 py-2 rounded-full text-xs font-bold transition bg-[#034d37] text-white shadow-xs shrink-0 cursor-pointer" data-cat="all">
        ${t('allItems')}
      </button>
      ${pills}
    `;
  }

  function filterCategory(catId) {
    activeCategoryFilter = catId;
    document.querySelectorAll('.cat-pill').forEach(btn => {
      btn.classList.remove('bg-[#034d37]', 'text-white', 'shadow-xs', 'font-bold');
      btn.classList.add('border', 'border-slate-300', 'text-slate-700', 'font-semibold');
    });

    const activeBtn = document.querySelector(`.cat-pill[data-cat="${catId}"]`);
    if (activeBtn) {
      activeBtn.classList.add('bg-[#034d37]', 'text-white', 'shadow-xs', 'font-bold');
      activeBtn.classList.remove('border', 'border-slate-300', 'text-slate-700');
    }

    renderMenuItems();
  }

  function setDietFilter(diet) {
    activeDietFilter = diet;
    ['all', 'veg', 'nonveg'].forEach(d => {
      const btn = document.getElementById(`diet-tab-${d}`);
      if (!btn) return;
      if (d === diet) {
        btn.className = 'flex-1 py-1.5 rounded-[var(--radius-md)] text-center transition bg-[var(--accent)] text-white shadow-xs flex items-center justify-center gap-1.5 cursor-pointer font-bold';
      } else {
        const textCol = d === 'veg' ? 'text-emerald-800 hover:bg-emerald-50' : (d === 'nonveg' ? 'text-orange-800 hover:bg-orange-50' : 'text-slate-700 hover:bg-slate-100');
        btn.className = `flex-1 py-1.5 rounded-[var(--radius-md)] text-center transition ${textCol} flex items-center justify-center gap-1.5 cursor-pointer font-bold`;
      }
    });
    renderMenuItems();
  }

  function filterCustomerDishes() {
    const q = document.getElementById('cust-search').value.trim();
    const clearBtn = document.getElementById('search-clear-btn');
    if (q) clearBtn.classList.remove('hidden');
    else clearBtn.classList.add('hidden');
    renderMenuItems();
  }

  function clearSearch() {
    document.getElementById('cust-search').value = '';
    document.getElementById('search-clear-btn').classList.add('hidden');
    renderMenuItems();
  }

  // ─── DISH RENDERING (Apple HIG Cards) ────────────────────────────────

  function getDishModifiers(dish) {
    let mods = dish.modifiers;
    if (typeof mods === 'string') {
      try { mods = JSON.parse(mods); } catch (e) { mods = null; }
    }
    return mods;
  }

  function isNonVegDish(dish) {
    return dish.isVeg === false || dish.is_veg === false || dish.isVeg === 0 || dish.is_veg === 0;
  }

  function buildDishActionControl(dish, totalQtyInCart, hasModifiers) {
    const canOrderOnline = Boolean(venueData && venueData.hasPaymentKeys);
    if (!canOrderOnline) {
      return `
        <button type="button" disabled class="w-full py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-bold text-[11px] flex items-center justify-center gap-1.5 cursor-not-allowed opacity-90">
          <span>${t('visitToOrder')}</span>
        </button>`;
    }
    if (totalQtyInCart === 0) {
      return `
        <button onclick="event.stopPropagation(); ${hasModifiers ? `openDishDetailModal('${dish.id}')` : `addToCartSimple('${dish.id}', event)`}" class="w-full py-2 rounded-xl bg-[#034d37] hover:bg-[#023d2b] text-white font-black text-xs shadow-xs transition-transform duration-75 flex items-center justify-center gap-1.5 active:scale-95 cursor-pointer">
          ${VYORA_ICONS.plus}
          <span>${t('add')}</span>
        </button>`;
    }
    if (hasModifiers) {
      return `
        <div class="flex items-center justify-between bg-slate-100 border border-slate-300 rounded-xl p-0.5 shadow-xs" onclick="event.stopPropagation()">
          <button onclick="event.stopPropagation(); removeFromCartDish('${dish.id}')" class="w-7 h-7 rounded-lg bg-white text-slate-800 font-black hover:bg-red-50 hover:text-red-600 transition-transform duration-75 flex items-center justify-center shadow-xs active:scale-75 cursor-pointer">
            ${VYORA_ICONS.minus}
          </button>
          <span class="font-mono font-black text-xs text-slate-900 px-1">${totalQtyInCart} ${t('inOrder')}</span>
          <button onclick="event.stopPropagation(); openDishDetailModal('${dish.id}')" class="px-2 py-1.5 rounded-lg bg-[#034d37] text-white font-bold text-[11px] hover:bg-[#023d2b] transition-transform duration-75 flex items-center gap-1 shadow-xs active:scale-95 cursor-pointer">
            ${VYORA_ICONS.plus}
            <span>${t('add')}</span>
          </button>
        </div>`;
    }
    return `
      <div class="flex items-center justify-between bg-slate-100 border border-slate-300 rounded-xl p-0.5 shadow-xs" onclick="event.stopPropagation()">
        <button onclick="event.stopPropagation(); removeFromCartDish('${dish.id}')" class="w-7 h-7 rounded-lg bg-white text-slate-800 font-black hover:bg-red-50 hover:text-red-600 transition-transform duration-75 flex items-center justify-center shadow-xs active:scale-75 cursor-pointer">
          ${VYORA_ICONS.minus}
        </button>
        <span class="font-mono font-black text-xs text-slate-900 px-2">${totalQtyInCart}</span>
        <button onclick="event.stopPropagation(); addToCartSimple('${dish.id}', event)" class="w-7 h-7 rounded-lg bg-[#034d37] text-white font-black hover:bg-[#023d2b] transition-transform duration-75 flex items-center justify-center shadow-xs active:scale-75 cursor-pointer">
          ${VYORA_ICONS.plus}
        </button>
      </div>`;
  }

  function updateDishActionControl(dishId) {
    const slot = document.getElementById('dish-action-' + dishId);
    const dish = allMenuItems.find(i => i.id === dishId);
    if (!slot || !dish) return;

    const mods = getDishModifiers(dish);
    const hasModifiers = mods && ((mods.variants && mods.variants.length > 0) || (mods.addons && mods.addons.length > 0));
    let totalQtyInCart = 0;
    cart.forEach(entry => {
      if (entry.item.id === dish.id) totalQtyInCart += entry.quantity;
    });
    slot.innerHTML = buildDishActionControl(dish, totalQtyInCart, hasModifiers);
  }

  function renderMenuItems() {
    const container = document.getElementById('menu-container');
    const query = (document.getElementById('cust-search')?.value || '').toLowerCase().trim();
    let renderedImageIndex = 0;
    let visibleSectionIndex = 0;

    const sectionsHtml = allCategories.map(cat => {
      if (activeCategoryFilter !== 'all' && activeCategoryFilter !== cat.id) return '';

      let items = cat.items || [];

      // Filter by Diet
      if (activeDietFilter === 'veg') {
        items = items.filter(i => !isNonVegDish(i));
      } else if (activeDietFilter === 'nonveg') {
        items = items.filter(i => isNonVegDish(i));
      }

      // Filter by Search Query
      if (query) {
        items = items.filter(i => 
          (i.name && i.name.toLowerCase().includes(query)) ||
          (i.description && i.description.toLowerCase().includes(query))
        );
      }

      if (items.length === 0) return '';

      const isDeferredSection = visibleSectionIndex >= 2 && !query && activeCategoryFilter === 'all' && activeDietFilter === 'all';
      visibleSectionIndex++;

      const itemsGrid = items.map(dish => {
        const isNonVeg = isNonVegDish(dish);
        const mods = getDishModifiers(dish);
        const hasModifiers = mods && ((mods.variants && mods.variants.length > 0) || (mods.addons && mods.addons.length > 0));

        // Calculate total count of this dish in cart
        let totalQtyInCart = 0;
        cart.forEach(entry => {
          if (entry.item.id === dish.id) totalQtyInCart += entry.quantity;
        });

        // Floating Diet Emblem (solid semi-opaque pill avoids GPU backdrop-blur tile drops on fast mobile scroll)
        const emblemBadge = isNonVeg ? `
          <span class="inline-flex items-center gap-1 bg-white/95 px-1.5 py-0.5 rounded-md border border-red-200 text-[10px] font-black text-red-700 shadow-xs">
            ${VYORA_ICONS.nonVegDot} Non-Veg
          </span>` : `
          <span class="inline-flex items-center gap-1 bg-white/95 px-1.5 py-0.5 rounded-md border border-emerald-200 text-[10px] font-black text-emerald-800 shadow-xs">
            ${VYORA_ICONS.vegDot} Veg
          </span>`;

        const customizableTag = hasModifiers ? `
          <span class="inline-flex items-center gap-1 bg-amber-50/95 border border-amber-500/30 text-[9px] font-bold text-amber-800 px-1.5 py-0.5 rounded shadow-2xs">
            ${t('customizable')}
          </span>` : '';

        let imgPriorityAttrs = 'loading="lazy" decoding="async"';
        if (dish.imageUrl) {
          if (renderedImageIndex < 2) {
            imgPriorityAttrs = 'loading="eager" fetchpriority="high" decoding="async"';
          } else if (renderedImageIndex < 4) {
            imgPriorityAttrs = 'loading="eager" decoding="async"';
          }
          renderedImageIndex++;
        }

        const imgHtml = dish.imageUrl ? `
          <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-slate-100 border border-slate-200 mb-1">
            <img src="${dish.imageUrl}" alt="${escapeHtml(dish.name)}" width="400" height="300" ${imgPriorityAttrs} class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            <div class="absolute top-2 left-2 flex flex-col gap-1">
              ${emblemBadge}
              ${customizableTag}
            </div>
            <div class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-slate-900/80 text-white text-[10px] font-mono font-bold flex items-center gap-1 shadow-xs">
              ${VYORA_ICONS.clock} ${dish.preparationTime || 15}m
            </div>
          </div>` : `
          <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden mb-1 flex items-center justify-center ${isNonVeg ? 'bg-orange-50 text-orange-400' : 'bg-emerald-50 text-emerald-500'} border border-slate-200">
            <svg class="w-8 h-8 opacity-40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4V2"/><path d="M4 18h16"/><path d="M4 18a8 8 0 0 1 16 0"/><circle cx="12" cy="4" r="2"/></svg>
            <div class="absolute top-2 left-2 flex flex-col gap-1">
              ${emblemBadge}
              ${customizableTag}
            </div>
            <div class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-slate-900/80 text-white text-[10px] font-mono font-bold flex items-center gap-1 shadow-xs">
              ${VYORA_ICONS.clock} ${dish.preparationTime || 15}m
            </div>
          </div>`;

        const actionControl = buildDishActionControl(dish, totalQtyInCart, hasModifiers);

        return `
          <div onclick="openDishDetailModal('${dish.id}')" class="dish-card group p-3 sm:p-3.5 rounded-2xl bg-white border border-slate-200 shadow-xs hover:shadow-md transition-shadow duration-200 active:scale-[0.99] flex flex-col justify-between space-y-2 relative overflow-hidden cursor-pointer">
            <div class="overflow-hidden">
              ${imgHtml}
              <h4 class="font-sans font-black text-sm sm:text-base text-slate-900 leading-snug line-clamp-1 group-hover:text-[#034d37] transition-colors mt-1">${escapeHtml(dish.name)}</h4>
              <p class="text-[11px] sm:text-xs text-slate-600 font-medium line-clamp-2 mt-0.5 leading-relaxed min-h-[30px]">${escapeHtml(dish.description || 'Prepared fresh with fine spices and quality ingredients.')}</p>
              <div class="flex items-center justify-between mt-2 pt-1.5 border-t border-slate-100">
                <span class="font-mono font-black text-base text-slate-900">₹${parseFloat(dish.price).toFixed(2)}</span>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">${hasModifiers ? t('customizable') : 'Tap for details'}</span>
              </div>
            </div>
            <div id="dish-action-${dish.id}" class="pt-1 relative">
              ${actionControl}
            </div>
          </div>
        `;
      }).join('');

      return `
        <section class="space-y-3 ${isDeferredSection ? 'takeaway-deferred-section' : ''}">
          <div class="flex items-baseline justify-between border-b border-slate-200 pb-2">
            <h3 class="font-serif font-black text-xl text-slate-900">${escapeHtml(cat.name)}</h3>
            <span class="text-[11px] font-bold text-slate-500 uppercase">${items.length} dishes</span>
          </div>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
            ${itemsGrid}
          </div>
        </section>
      `;
    }).join('');

    if (!sectionsHtml.trim()) {
      container.innerHTML = `
        <div class="p-12 text-center text-slate-500 space-y-2">
          <svg class="w-8 h-8 mx-auto text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
          <p class="text-sm font-bold">No dishes found matching your selection.</p>
          <button onclick="clearSearch(); setDietFilter('all'); filterCategory('all');" class="text-xs text-[#034d37] font-bold underline">Reset Filters</button>
        </div>`;
    } else {
      container.innerHTML = sectionsHtml;
    }
  }

  // ─── ONE PRODUCT DETAILS PAGE (CUSTOMIZATION MODAL) ──────────────────

  function openDishDetailModal(dishId) {
    const dish = allMenuItems.find(i => i.id === dishId);
    if (!dish) return;

    activeDetailDish = dish;
    detailQty = 1;
    selectedDetailAddons.clear();

    const mods = getDishModifiers(dish);

    // Variants (Portion Sizes)
    const variantsSection = document.getElementById('detail-variants-section');
    if (mods && mods.variants && mods.variants.length > 0) {
      selectedDetailVariant = mods.variants[0];
      variantsSection.classList.remove('hidden');
      renderVariantsUI(mods.variants);
    } else {
      selectedDetailVariant = null;
      variantsSection.classList.add('hidden');
    }

    // Add-Ons
    const addonsSection = document.getElementById('detail-addons-section');
    if (mods && mods.addons && mods.addons.length > 0) {
      addonsSection.classList.remove('hidden');
      renderAddonsUI(mods.addons);
    } else {
      addonsSection.classList.add('hidden');
    }

    // Special Instructions
    const notesInput = document.getElementById('detail-item-notes');
    if (notesInput) notesInput.value = '';

    const isNonVeg = isNonVegDish(dish);
    const imgEl = document.getElementById('detail-image');
    if (dish.imageUrl) {
      imgEl.src = dish.imageUrl;
      document.getElementById('detail-image-container').classList.remove('hidden');
    } else {
      document.getElementById('detail-image-container').classList.add('hidden');
    }

    document.getElementById('detail-diet-badge').innerHTML = isNonVeg
      ? `<span class="inline-flex items-center gap-1 bg-red-50 border border-red-300 text-red-800 px-2.5 py-1 rounded-md text-xs font-black shadow-2xs">${VYORA_ICONS.nonVegDot} Non-Veg</span>`
      : `<span class="inline-flex items-center gap-1 bg-emerald-50 border border-emerald-300 text-emerald-800 px-2.5 py-1 rounded-md text-xs font-black shadow-2xs">${VYORA_ICONS.vegDot} Pure Veg</span>`;

    document.getElementById('detail-category-badge').textContent = dish.categoryName || 'Chef Special';
    document.getElementById('detail-prep-time').innerHTML = `${VYORA_ICONS.clock} Prep: ${dish.preparationTime || 15} mins`;
    document.getElementById('detail-title').textContent = dish.name;
    document.getElementById('detail-desc').textContent = dish.description || 'Prepared fresh with fine ingredients and authentic spices by our master culinary team.';

    const canOrderOnline = Boolean(venueData && venueData.hasPaymentKeys);
    const stepperEl = document.getElementById('detail-qty-stepper');
    const addBtn = document.getElementById('detail-add-btn');
    const addBtnText = document.getElementById('detail-add-btn-text');
    const btnPrice = document.getElementById('detail-btn-price');
    if (stepperEl) stepperEl.classList.toggle('hidden', !canOrderOnline);
    if (addBtn) {
      addBtn.disabled = !canOrderOnline;
      addBtn.className = canOrderOnline
        ? 'flex-1 py-3.5 px-4 rounded-xl bg-[#034d37] hover:bg-[#023d2b] text-white font-black text-sm shadow-md transition-all flex items-center justify-center gap-2 active:scale-95 cursor-pointer'
        : 'flex-1 py-3.5 px-4 rounded-xl bg-amber-100 border border-amber-300 text-amber-950 font-black text-sm flex items-center justify-center gap-2 cursor-not-allowed';
    }
    if (addBtnText) addBtnText.textContent = canOrderOnline ? t('addToOrder') : t('visitToOrder');
    if (btnPrice) btnPrice.classList.toggle('hidden', !canOrderOnline);

    updateDetailPriceUI();
    document.getElementById('dish-detail-modal').classList.remove('hidden');
  }

  function renderVariantsUI(variants) {
    const list = document.getElementById('detail-variants-list');
    list.innerHTML = variants.map((v, i) => {
      const isSelected = selectedDetailVariant && selectedDetailVariant.name === v.name;
      const extra = parseFloat(v.price || 0);
      const priceText = extra > 0 ? `+₹${extra.toFixed(2)}` : 'Standard';
      return `
        <button type="button" onclick="selectDetailVariant(${i})" class="min-h-[44px] flex items-center justify-between p-2.5 rounded-xl border-2 ${isSelected ? 'border-[#034d37] bg-emerald-500/10 text-[#034d37]' : 'border-slate-200 bg-slate-50 text-slate-700'} font-bold text-xs transition active:scale-95 cursor-pointer text-left">
          <span class="flex items-center gap-2">
            <span class="w-4 h-4 rounded-full border-2 ${isSelected ? 'border-[#034d37] bg-[#034d37]' : 'border-slate-300'} flex items-center justify-center">
              ${isSelected ? '<span class="w-1.5 h-1.5 rounded-full bg-white"></span>' : ''}
            </span>
            <span>${escapeHtml(v.name)}</span>
          </span>
          <span class="font-mono text-[11px] font-black ${isSelected ? 'text-[#034d37]' : 'text-slate-500'}">${priceText}</span>
        </button>
      `;
    }).join('');
  }

  function selectDetailVariant(index) {
    const mods = getDishModifiers(activeDetailDish);
    if (mods && mods.variants && mods.variants[index]) {
      selectedDetailVariant = mods.variants[index];
      renderVariantsUI(mods.variants);
      updateDetailPriceUI();
    }
  }

  function renderAddonsUI(addons) {
    const list = document.getElementById('detail-addons-list');
    list.innerHTML = addons.map((a, i) => {
      const isSelected = selectedDetailAddons.has(a.name);
      const price = parseFloat(a.price || 0);
      return `
        <button type="button" onclick="toggleDetailAddon(${i})" class="min-h-[44px] w-full flex items-center justify-between p-2.5 rounded-xl border ${isSelected ? 'border-[#034d37] bg-emerald-500/10 text-[#034d37]' : 'border-slate-200 bg-white text-slate-700'} font-bold text-xs transition active:scale-98 cursor-pointer">
          <span class="flex items-center gap-2">
            <span class="w-4 h-4 rounded-md border ${isSelected ? 'border-[#034d37] bg-[#034d37] text-white' : 'border-slate-300'} flex items-center justify-center font-mono text-[10px]">
              ${isSelected ? '✓' : ''}
            </span>
            <span>${escapeHtml(a.name)}</span>
          </span>
          <span class="font-mono text-xs font-black ${isSelected ? 'text-[#034d37]' : 'text-slate-600'}">+₹${price.toFixed(2)}</span>
        </button>
      `;
    }).join('');
  }

  function toggleDetailAddon(index) {
    const mods = getDishModifiers(activeDetailDish);
    if (mods && mods.addons && mods.addons[index]) {
      const addon = mods.addons[index];
      if (selectedDetailAddons.has(addon.name)) {
        selectedDetailAddons.delete(addon.name);
      } else {
        selectedDetailAddons.set(addon.name, addon);
      }
      renderAddonsUI(mods.addons);
      updateDetailPriceUI();
    }
  }

  function closeDishDetailModal() {
    activeDetailDish = null;
    document.getElementById('dish-detail-modal').classList.add('hidden');
  }

  function incrementDetailQty() {
    detailQty++;
    updateDetailPriceUI();
  }

  function decrementDetailQty() {
    if (detailQty > 1) {
      detailQty--;
      updateDetailPriceUI();
    }
  }

  function updateDetailPriceUI() {
    if (!activeDetailDish) return;
    document.getElementById('detail-qty').textContent = detailQty;
    const base = parseFloat(activeDetailDish.price);
    const variantExtra = parseFloat(selectedDetailVariant?.price || 0);
    let addonsExtra = 0;
    selectedDetailAddons.forEach(a => addonsExtra += parseFloat(a.price || 0));
    const unitPrice = base + variantExtra + addonsExtra;
    const total = unitPrice * detailQty;
    document.getElementById('detail-price').textContent = `₹${unitPrice.toFixed(2)}`;
    document.getElementById('detail-btn-price').textContent = `• ₹${total.toFixed(2)}`;
  }

  function addDetailToCart() {
    if (!activeDetailDish || !venueData || !venueData.hasPaymentKeys) return;
    const notes = document.getElementById('detail-item-notes')?.value.trim() || null;
    const variantName = selectedDetailVariant ? selectedDetailVariant.name : 'std';
    const addonsKey = Array.from(selectedDetailAddons.keys()).sort().join('_');
    const notesKey = notes || '';
    const cartKey = `${activeDetailDish.id}__${variantName}__${addonsKey}__${notesKey}`;

    const base = parseFloat(activeDetailDish.price);
    const variantExtra = parseFloat(selectedDetailVariant?.price || 0);
    let addonsExtra = 0;
    selectedDetailAddons.forEach(a => addonsExtra += parseFloat(a.price || 0));
    const unitPrice = base + variantExtra + addonsExtra;

    if (cart.has(cartKey)) {
      cart.get(cartKey).quantity += detailQty;
    } else {
      cart.set(cartKey, {
        key: cartKey,
        item: activeDetailDish,
        quantity: detailQty,
        unitPrice: unitPrice,
        selectedVariant: selectedDetailVariant ? { name: selectedDetailVariant.name, price: variantExtra } : null,
        selectedAddons: Array.from(selectedDetailAddons.values()),
        notes: notes,
      });
    }

    const addedDishId = activeDetailDish.id;
    updateDishActionControl(addedDishId);
    updateCartBar();
    closeDishDetailModal();
  }

  function addToCartSimple(dishId, event) {
    if (!venueData || !venueData.hasPaymentKeys) return;
    const dish = allMenuItems.find(i => i.id === dishId);
    if (!dish) return;

    const cartKey = `${dish.id}__std____`;
    if (cart.has(cartKey)) {
      cart.get(cartKey).quantity += 1;
    } else {
      cart.set(cartKey, {
        key: cartKey,
        item: dish,
        quantity: 1,
        unitPrice: parseFloat(dish.price),
        selectedVariant: null,
        selectedAddons: [],
        notes: null,
      });
    }

    updateDishActionControl(dishId);
    updateCartBar();
  }

  function removeFromCartDish(dishId) {
    // Decrement the first entry found matching this dishId
    for (const [key, entry] of cart.entries()) {
      if (entry.item.id === dishId) {
        entry.quantity -= 1;
        if (entry.quantity <= 0) {
          cart.delete(key);
        }
        break;
      }
    }
    updateDishActionControl(dishId);
    updateCartBar();
  }

  // ─── CART BAR & CHECKOUT MODAL ───────────────────────────────────────

  function updateCartBar() {
    const bar = document.getElementById('cart-bar');
    const badge = document.getElementById('cart-badge');
    const totalEl = document.getElementById('cart-total-amount');

    let totalQty = 0;
    let totalAmt = 0.0;

    cart.forEach(entry => {
      totalQty += entry.quantity;
      totalAmt += entry.quantity * entry.unitPrice;
    });

    badge.textContent = totalQty;
    totalEl.textContent = totalAmt.toFixed(2);

    if (totalQty > 0 && venueData && venueData.hasPaymentKeys) {
      bar.classList.remove('translate-y-full');
      bar.classList.add('animate-cart-slide-up');
    } else {
      bar.classList.add('translate-y-full');
      bar.classList.remove('animate-cart-slide-up');
    }
  }

  function openCheckoutModal() {
    if (cart.size === 0 || !venueData || !venueData.hasPaymentKeys) return;

    let totalQty = 0;
    let totalAmt = 0.0;
    const summaryList = document.getElementById('summary-items-list');

    const rows = [];
    cart.forEach(entry => {
      totalQty += entry.quantity;
      const lineTotal = entry.quantity * entry.unitPrice;
      totalAmt += lineTotal;

      let variantText = '';
      if (entry.selectedVariant && entry.selectedVariant.name) {
        variantText = `<span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 text-[10px] font-bold border border-emerald-200">${escapeHtml(entry.selectedVariant.name)}</span>`;
      }

      let addonsText = '';
      if (entry.selectedAddons && entry.selectedAddons.length > 0) {
        addonsText = `<div class="text-[10px] text-slate-500 pl-1 mt-0.5">+ ${entry.selectedAddons.map(a => escapeHtml(a.name)).join(', ')}</div>`;
      }

      rows.push(`
        <div class="py-2 flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="font-bold text-slate-900">${escapeHtml(entry.item.name)}</span>
              <span class="text-slate-500 font-mono font-bold">× ${entry.quantity}</span>
              ${variantText}
            </div>
            ${addonsText}
            ${entry.notes ? `<div class="text-[10px] text-amber-700 italic">Note: ${escapeHtml(entry.notes)}</div>` : ''}
          </div>
          <span class="font-mono font-black text-slate-900 shrink-0">₹${lineTotal.toFixed(2)}</span>
        </div>
      `);
    });

    summaryList.innerHTML = rows.join('');
    document.getElementById('summary-items-count').textContent = `${totalQty} item${totalQty > 1 ? 's' : ''}`;
    document.getElementById('summary-total-amount').textContent = totalAmt.toFixed(2);

    const payAmountSpan = document.getElementById('btn-pay-amount');
    if (payAmountSpan) {
      payAmountSpan.textContent = totalAmt.toFixed(2);
    }

    document.getElementById('checkout-error').classList.add('hidden');
    document.getElementById('checkout-modal').classList.remove('hidden');
  }

  function closeCheckoutModal() {
    document.getElementById('checkout-modal').classList.add('hidden');
  }

  function reopenCheckoutWithError(message) {
    const modal = document.getElementById('checkout-modal');
    const errEl = document.getElementById('checkout-error');
    const btn = document.getElementById('btn-pay-submit');
    if (modal) modal.classList.remove('hidden');
    if (errEl) {
      errEl.textContent = message;
      errEl.classList.remove('hidden');
    }
    if (btn) resetPayBtn(btn);
  }

  async function verifyTakeawayPayment(orderInfo, paymentResponse) {
    const modal = document.getElementById('checkout-modal');
    const btn = document.getElementById('btn-pay-submit');
    const errEl = document.getElementById('checkout-error');
    if (modal) modal.classList.remove('hidden');
    if (errEl) errEl.classList.add('hidden');
    btn.disabled = true;
    btn.innerHTML = `<svg class="w-4 h-4 animate-spin inline mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg> Verifying Online Payment...`;

    try {
      const verifyRes = await fetch('/api/public/takeaway/verify-payment', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          order_id: orderInfo.order_id,
          razorpay_order_id: paymentResponse.razorpay_order_id,
          razorpay_payment_id: paymentResponse.razorpay_payment_id,
          razorpay_signature: paymentResponse.razorpay_signature,
        }),
      });

      const verifyData = await verifyRes.json();

      if (verifyData.success) {
        localStorage.setItem('vyora_active_takeaway_token_' + RESTAURANT_SLUG, orderInfo.pickup_token);
        localStorage.setItem('vyora_active_takeaway_order_' + RESTAURANT_SLUG, orderInfo.order_id);

        cart.clear();
        window.location.href = verifyData.data.tracking_url;
      } else {
        errEl.textContent = verifyData.error?.message || 'Payment verification failed.';
        errEl.classList.remove('hidden');
        resetPayBtn(btn);
      }
    } catch(vErr) {
      errEl.textContent = 'Network error verifying payment. Please quote payment ID: ' + paymentResponse.razorpay_payment_id;
      errEl.classList.remove('hidden');
      resetPayBtn(btn);
    }
  }

  // ─── ORDER SUBMISSION (PREPAID RAZORPAY ONLY) ───────────────────────

  async function submitTakeawayOrder(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-pay-submit');
    const errEl = document.getElementById('checkout-error');

    if (!venueData || !venueData.hasPaymentKeys) {
      errEl.textContent = 'Online takeaway ordering is unavailable for this restaurant. Please visit the restaurant to place your order.';
      errEl.classList.remove('hidden');
      return;
    }

    if (typeof Razorpay === 'undefined') {
      errEl.textContent = 'Payment gateway SDK failed to load. Please disable ad-blockers or refresh the page.';
      errEl.classList.remove('hidden');
      return;
    }

    if (!window.isSecureContext) {
      errEl.textContent = 'Online payment requires a secure HTTPS connection on mobile browsers.';
      errEl.classList.remove('hidden');
      return;
    }

    btn.disabled = true;
    btn.innerHTML = `<svg class="w-4 h-4 animate-spin inline mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg> Connecting to Razorpay...`;
    errEl.classList.add('hidden');

    const customerName = document.getElementById('cust-name').value.trim();
    const customerPhone = window.vyoraGetPhoneValue('cust-phone');
    const rzpContact = String(customerPhone || '').replace(/\s+/g, '');
    const customerNotes = document.getElementById('cust-notes').value.trim();

    const itemsPayload = [];
    cart.forEach(entry => {
      itemsPayload.push({
        menuItemId: entry.item.id,
        quantity: entry.quantity,
        selectedVariant: entry.selectedVariant,
        selectedAddons: entry.selectedAddons,
        notes: entry.notes,
      });
    });

    try {
      const res = await fetch('/api/public/takeaway/create-order', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          restaurant_id: RESTAURANT_SLUG,
          customer_name: customerName,
          customer_phone: customerPhone,
          notes: customerNotes,
          payment_method: 'razorpay',
          items: itemsPayload,
        })
      });

      const data = await res.json();

      if (!data.success) {
        const firstValidationError = data.errors ? Object.values(data.errors).flat()[0] : null;
        errEl.textContent = data.error?.message || firstValidationError || data.message || 'Failed to initialize payment';
        errEl.classList.remove('hidden');
        resetPayBtn(btn);
        return;
      }

      const orderInfo = data.data;
      const displayToken = String(orderInfo.pickup_token || '').startsWith('#')
        ? orderInfo.pickup_token
        : '#' + orderInfo.pickup_token;

      // Official Razorpay Checkout Modal (close local overlay so mobile viewport stays clean)
      const rzpOptions = {
        key: orderInfo.razorpay_key_id,
        amount: orderInfo.amount,
        currency: orderInfo.currency || 'INR',
        name: orderInfo.restaurant_name,
        description: `Takeaway Order ${displayToken}`,
        order_id: orderInfo.razorpay_order_id,
        callback_url: orderInfo.callback_url,
        prefill: {
          name: customerName,
          contact: rzpContact,
        },
        notes: {
          pickup_token: orderInfo.pickup_token,
          type: 'takeaway',
        },
        theme: {
          color: '#034d37',
        },
        modal: {
          ondismiss: function() {
            reopenCheckoutWithError('Payment cancelled. Your order was not transmitted to the kitchen.');
          },
          confirm_close: true,
        },
        handler: async function(paymentResponse) {
          await verifyTakeawayPayment(orderInfo, paymentResponse);
        }
      };

      const rzp = new Razorpay(rzpOptions);
      rzp.on('payment.failed', function(resp) {
        reopenCheckoutWithError('Payment failed: ' + (resp.error?.description || 'Transaction declined'));
      });

      // Hide checkout modal right before opening Razorpay so mobile checkout owns the viewport cleanly
      closeCheckoutModal();
      rzp.open();

    } catch(err) {
      console.error(err);
      reopenCheckoutWithError('Network error communicating with server.');
    }
  }

  function resetPayBtn(btn) {
    btn.disabled = false;
    const totalAmt = document.getElementById('summary-total-amount').textContent;
    btn.innerHTML = `<i data-lucide="lock" class="w-4 h-4"></i><span>Pay Online (UPI / Card) • ₹<span id="btn-pay-amount">${totalAmt}</span></span>`;
    if (window.lucide) lucide.createIcons();
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, m => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[m]);
  }
</script>
@endsection
