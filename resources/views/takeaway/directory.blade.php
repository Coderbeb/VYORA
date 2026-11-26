@extends('layouts.app')

@section('title', 'Takeaway & Self-Pickup Directory')

@section('content')
<style>
  /* 2D Modern Layering & Micro-Shadow System */
  .micro-card {
    background-color: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.04);
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  }

  .micro-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px -2px rgba(0, 0, 0, 0.08), 0 2px 4px -2px rgba(0, 0, 0, 0.04);
    border-color: rgba(3, 77, 55, 0.3);
  }

  .micro-card a.card-link::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 1;
    border-radius: 18px;
  }

  /* Prevent stretched card overlay from intercepting independent controls */
  .micro-card a:not(.card-link),
  .micro-card button {
    position: relative;
    z-index: 2;
  }

  /* Horizontal swipeable chip strip for mobile */
  .chip-scroller {
    display: flex;
    overflow-x: auto;
    scroll-snap-type: inline proximity;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
  }
  .chip-scroller::-webkit-scrollbar {
    display: none;
  }
  .chip-scroller > * {
    flex: none;
    scroll-snap-align: start;
  }

  .card-banner-gradient-1 {
    background: linear-gradient(135deg, #034d37 0%, #06684b 60%, #8ca99b 100%);
  }
  .card-banner-gradient-2 {
    background: linear-gradient(135deg, #1b262c 0%, #174261 60%, #9db5c5 100%);
  }
  .card-banner-gradient-3 {
    background: linear-gradient(135deg, #2b1116 0%, #682333 60%, #c59d9f 100%);
  }

  /* Toast micro-animation */
  #toast-notification {
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  }
</style>

<div class="min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] pb-24 selection:bg-[var(--accent)] selection:text-white">

  <!-- 1. Sleek Compact Header (No Fluff, Direct Utility) -->
  <header class="sticky top-0 z-40 bg-[var(--bg-surface)]/95 backdrop-blur-md border-b border-[var(--border)] px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between">
    <div class="max-w-7xl w-full mx-auto flex items-center justify-between">
      <a href="/takeaway" class="flex items-center gap-2.5 group">
        <div class="w-8 h-8 rounded-lg bg-[var(--accent)] text-white flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform shrink-0">
          <i data-lucide="shopping-bag" class="w-4 h-4"></i>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="font-serif font-bold text-base text-[var(--text-primary)]">Order Pickup</span>
          <span class="text-[11px] font-sans font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-[var(--accent)]/10 text-[var(--accent)]">Takeaway</span>
        </div>
      </a>

      <!-- Quick Status Badge -->
      <div class="flex items-center gap-2">
        <span id="venue-count-badge" class="px-2.5 py-1 rounded-full bg-[var(--bg-base)] border border-[var(--border)] text-[11px] font-bold text-[var(--text-secondary)]">
          {{ count($venues) }} nearby
        </span>
      </div>
    </div>
  </header>

  <!-- 2. Sticky Mobile-First Search & Filter Strip -->
  <div class="sticky top-14 sm:top-16 z-30 bg-[var(--bg-surface)] border-b border-[var(--border)] px-4 sm:px-6 py-2.5 shadow-2xs">
    <div class="max-w-7xl mx-auto space-y-2">
      <!-- Search Input + Sort Row -->
      <div class="flex items-center gap-2">
        <div class="relative flex-1">
          <i data-lucide="search" class="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input 
            type="text" 
            id="venue-search" 
            placeholder="Search restaurant, cuisine, or street..."
            oninput="filterAndSortVenues()"
            class="w-full pl-9 pr-8 py-2 text-xs sm:text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-xl text-[var(--text-primary)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--accent)] transition"
          >
          <button 
            onclick="clearSearch()"
            id="clear-btn"
            title="Clear search"
            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-600 p-0.5"
          >
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>

        <!-- Sort Select -->
        <div class="relative shrink-0">
          <select 
            id="sort-select" 
            onchange="filterAndSortVenues()"
            class="text-xs font-semibold px-2.5 py-2 rounded-xl bg-[var(--bg-base)] border border-[var(--border)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent)] appearance-none pr-7 cursor-pointer"
          >
            <option value="featured">Featured</option>
            <option value="dishes">Most Dishes</option>
            <option value="name">Name (A-Z)</option>
          </select>
          <i data-lucide="chevron-down" class="w-3 h-3 text-[var(--text-muted)] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        </div>
      </div>

      <!-- Horizontal Swipeable Cuisine Chips -->
      <div class="chip-scroller gap-1.5 pt-0.5 pb-0.5" id="cuisine-pills">
        <button 
          onclick="filterByCuisine('all', this)" 
          class="cuisine-pill active px-3 py-1.5 rounded-full text-xs font-bold bg-[var(--accent)] text-white shadow-2xs transition"
        >
          All
        </button>
        @foreach($cuisines as $c)
          <button 
            onclick="filterByCuisine('{{ strtolower($c) }}', this)" 
            class="cuisine-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-[var(--bg-base)] text-[var(--text-secondary)] border border-[var(--border)] hover:text-[var(--text-primary)] transition"
          >
            {{ $c }}
          </button>
        @endforeach
      </div>
    </div>
  </div>

  <!-- 3. Restaurant Cards Grid (Industry Proportions on Desktop & Mobile) -->
  <main class="max-w-7xl mx-auto px-4 sm:px-6 py-5 sm:py-6">
    <div id="venues-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
      @forelse($venues as $index => $venue)
        @php
          $gradientIndex = ($index % 3) + 1;
          $initial = strtoupper(substr($venue->restaurant_name ?? 'V', 0, 1));
          $isHotel = ($venue->business_type === 'HOTEL' || $venue->business_type === 'BOTH');
          $hasOnlinePay = !empty($venue->razorpay_key_id) && !empty($venue->razorpay_key_secret);
          $takeawayUrl = url('/takeaway/' . $venue->username);
        @endphp

        <!-- 2D Modern Restaurant Card -->
        <article 
          class="micro-card overflow-hidden flex flex-col justify-between relative group"
          data-name="{{ strtolower($venue->restaurant_name ?? '') }}"
          data-cuisine="{{ strtolower($venue->cuisine ?? '') }}"
          data-address="{{ strtolower($venue->address ?? '') }}"
          data-dishes="{{ $venue->menu_items_count ?? 0 }}"
        >
          <!-- Top Section: Media, Badges, Name, Address & Highlights -->
          <div class="flex flex-col">
            <!-- Media Region: Cover Banner -->
            <div class="relative h-28 sm:h-32 card-banner-gradient-{{ $gradientIndex }} p-2.5 sm:p-3 flex flex-col justify-between select-none overflow-hidden rounded-t-[18px]">
              @if($venue->cover_image_url)
                <img 
                  src="{{ $venue->cover_image_url }}" 
                  alt="{{ $venue->restaurant_name }} cover" 
                  class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-103"
                  loading="lazy"
                >
                <!-- 2D Legibility tint -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/35 to-black/20 pointer-events-none"></div>
              @else
                <div class="absolute inset-0 bg-black/10 pointer-events-none"></div>
              @endif

              <!-- Top micro badges -->
              <div class="relative z-10 flex items-center justify-between">
                <span class="px-2 py-0.5 rounded-full bg-black/60 backdrop-blur-xs text-white text-[10px] font-bold tracking-wider flex items-center gap-1 border border-white/20">
                  @if($isHotel)
                    <i data-lucide="hotel" class="w-2.5 h-2.5 text-amber-300"></i>
                    <span>Hotel Dining</span>
                  @else
                    <i data-lucide="utensils" class="w-2.5 h-2.5 text-emerald-300"></i>
                    <span>Restaurant</span>
                  @endif
                </span>

                @if($hasOnlinePay)
                  <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold tracking-wider flex items-center gap-1 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    <span>Prepaid Pickup</span>
                  </span>
                @else
                  <span class="px-2 py-0.5 rounded-full bg-amber-600 text-white text-[10px] font-bold tracking-wider flex items-center gap-1 shadow-2xs">
                    <i data-lucide="store" class="w-2.5 h-2.5"></i>
                    <span>Visit Restaurant</span>
                  </span>
                @endif
              </div>
            </div>

            <!-- Overlapping Squircle Logo & Prep Time -->
            <div class="relative px-3 sm:px-3.5 -mt-5 sm:-mt-6 z-20 flex items-end justify-between pointer-events-none">
              <!-- Squircle Logo Avatar -->
              <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-[13px] sm:rounded-[14px] bg-[var(--bg-surface)] text-[var(--accent)] border-2 border-[var(--bg-surface)] shadow-sm flex items-center justify-center font-serif font-black text-lg tracking-tight overflow-hidden ring-1 ring-[var(--border)] shrink-0 pointer-events-auto">
                @if($venue->logo_url)
                  <img src="{{ $venue->logo_url }}" alt="{{ $venue->restaurant_name }} logo" class="w-full h-full object-cover">
                @else
                  {{ $initial }}
                @endif
              </div>

              <!-- Prep Time Pill -->
              <div class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-[var(--bg-surface)] border border-[var(--border)] text-[var(--text-primary)] text-[10px] sm:text-[11px] font-bold flex items-center gap-1 shadow-2xs pointer-events-auto">
                <i data-lucide="clock" class="w-3 h-3 text-emerald-600"></i>
                <span>~15-20m</span>
              </div>
            </div>

            <!-- Header Region: Name & Cuisine Tag -->
            <div class="pt-1.5 px-3 sm:px-3.5 pb-2">
              <h3 class="font-serif font-bold text-base sm:text-lg text-[var(--text-primary)] leading-snug group-hover:text-[var(--accent)] transition-colors truncate">
                <a href="/takeaway/{{ $venue->username }}" class="card-link">
                  {{ $venue->restaurant_name }}
                </a>
              </h3>

              <div class="flex items-center gap-1.5 mt-0.5 text-xs">
                <span class="inline-flex items-center gap-1 font-bold text-[var(--accent)] text-[10px] sm:text-[11px]">
                  <i data-lucide="badge-check" class="w-3 sm:w-3.5 h-3 sm:h-3.5 text-[var(--accent)]"></i>
                  <span>Verified</span>
                </span>
                @if($venue->cuisine)
                  <span class="text-[var(--text-muted)] text-[10px]">•</span>
                  <span class="text-[11px] text-[var(--text-secondary)] font-medium truncate">{{ $venue->cuisine }}</span>
                @endif
              </div>
            </div>

            <!-- Content Region: Address + Menu Dishes -->
            <div class="px-3 sm:px-3.5 space-y-2">
              <!-- Compact 2D Address Micro-Bar -->
              <div class="px-2.5 py-1.5 rounded-xl bg-[var(--bg-base)] border border-[var(--border)] flex items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-1.5 min-w-0 flex-1">
                  <i data-lucide="map-pin" class="w-3.5 h-3.5 text-red-500 shrink-0"></i>
                  <span class="text-[11px] font-medium text-[var(--text-secondary)] truncate" title="{{ $venue->address }}">
                    {{ $venue->address ?: 'Pickup directly at counter' }}
                  </span>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                  @if($venue->google_maps_link && preg_match('/^https?:\/\//i', trim($venue->google_maps_link)))
                    <a 
                      href="{{ $venue->google_maps_link }}" 
                      target="_blank" 
                      rel="noopener noreferrer"
                      title="Open in Google Maps"
                      aria-label="Open in Google Maps"
                      class="p-1 rounded-md bg-[var(--bg-surface)] border border-[var(--border)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white transition shadow-2xs"
                    >
                      <i data-lucide="navigation" class="w-3 h-3"></i>
                    </a>
                  @endif
                  @if($venue->address)
                    <button 
                      type="button"
                      data-address="{{ $venue->address }}"
                      onclick="copyToClipboard(this.dataset.address, 'Address copied!')"
                      title="Copy address"
                      aria-label="Copy address"
                      class="p-1 rounded-md bg-[var(--bg-surface)] border border-[var(--border)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition shadow-2xs"
                    >
                      <i data-lucide="copy" class="w-3 h-3"></i>
                    </button>
                  @endif
                </div>
              </div>

              <!-- Menu Dish Chips (1-line horizontal strip) -->
              <div class="space-y-1">
                <div class="flex items-center justify-between text-[10px] text-[var(--text-muted)] font-bold">
                  <span class="tracking-wider uppercase">Menu Highlights</span>
                  <span class="text-[var(--accent)] font-semibold">{{ $venue->menu_items_count }} Available</span>
                </div>

                <div class="chip-scroller gap-1 py-0.5 -mx-0.5 px-0.5">
                  @forelse($venue->menuItems as $dish)
                    <span class="px-2 py-0.5 rounded-md bg-[var(--bg-base)] border border-[var(--border)] text-[10px] font-medium text-[var(--text-primary)] flex items-center gap-1 shrink-0 shadow-2xs">
                      @if($dish->is_veg)
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                      @else
                        <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
                      @endif
                      <span class="whitespace-nowrap font-semibold">{{ $dish->name }}</span>
                      @if($dish->price)
                        <span class="text-[var(--text-muted)]">₹{{ number_format($dish->price, 0) }}</span>
                      @endif
                    </span>
                  @empty
                    <span class="text-[10px] text-[var(--text-muted)] italic">Fresh specials available</span>
                  @endforelse
                </div>
              </div>
              @if(!$hasOnlinePay)
                <div class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-[10px] font-semibold text-amber-900 flex items-center gap-1.5">
                  <i data-lucide="info" class="w-3 h-3 text-amber-700 shrink-0"></i>
                  <span class="truncate">Online takeaway unavailable — visit restaurant to order</span>
                </div>
              @endif
            </div>
          </div>

          <!-- Footer Region: Compact High-Efficiency Action Bar -->
          <footer class="mt-3 p-3 pt-2.5 border-t border-[var(--border)] flex items-center gap-1.5">
            <!-- Share Icon Button -->
            <button 
              type="button"
              onclick="copyToClipboard('{{ $takeawayUrl }}', 'Link copied to clipboard!')"
              class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl border border-[var(--border)] bg-[var(--bg-base)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] flex items-center justify-center shrink-0 transition shadow-2xs active:scale-95"
              title="Share takeaway menu link"
              aria-label="Share takeaway menu link"
            >
              <i data-lucide="share-2" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
            </button>

            <!-- Direct Phone Button if available -->
            @if($venue->phone)
              <a 
                href="tel:{{ $venue->phone }}"
                class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl border border-[var(--border)] bg-[var(--bg-base)] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] flex items-center justify-center shrink-0 transition shadow-2xs active:scale-95"
                title="Call restaurant"
                aria-label="Call restaurant"
              >
                <i data-lucide="phone" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
              </a>
            @endif

            <!-- Primary Action Button -->
            <a 
              href="/takeaway/{{ $venue->username }}" 
              class="flex-1 h-9 sm:h-10 px-3 rounded-xl {{ $hasOnlinePay ? 'bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white' : 'bg-amber-100 hover:bg-amber-200 text-amber-950 border border-amber-300' }} text-xs font-bold shadow-2xs transition flex items-center justify-center gap-1.5 active:scale-[0.98]"
            >
              <i data-lucide="{{ $hasOnlinePay ? 'shopping-bag' : 'store' }}" class="w-3.5 h-3.5"></i>
              <span>{{ $hasOnlinePay ? 'View Menu & Order' : 'View Menu (Visit Store)' }}</span>
              <i data-lucide="arrow-right" class="w-3 h-3"></i>
            </a>
          </footer>
        </article>
      @empty
        <!-- Empty State -->
        <div class="col-span-full py-16 text-center space-y-3 bg-[var(--bg-surface)] border border-[var(--border)] rounded-2xl p-6 max-w-md mx-auto">
          <div class="w-12 h-12 rounded-xl bg-[var(--accent)]/10 text-[var(--accent)] flex items-center justify-center mx-auto">
            <i data-lucide="store" class="w-6 h-6"></i>
          </div>
          <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">No Takeaway Venues</h3>
          <p class="text-xs text-[var(--text-muted)] leading-relaxed">
            All kitchens have currently paused self-pickup orders. Please check back during operating hours.
          </p>
        </div>
      @endforelse
    </div>

    <!-- Empty Filter State -->
    <div id="no-search-results" class="hidden py-14 text-center space-y-3 bg-[var(--bg-surface)] border border-[var(--border)] rounded-2xl p-6 max-w-md mx-auto mt-4">
      <div class="w-12 h-12 rounded-xl bg-neutral-100 text-neutral-400 flex items-center justify-center mx-auto">
        <i data-lucide="search-x" class="w-6 h-6"></i>
      </div>
      <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">No Matches Found</h3>
      <p class="text-xs text-[var(--text-muted)]">
        Try adjusting your search query or clear the cuisine filter.
      </p>
      <button 
        onclick="clearSearch()"
        class="px-4 py-2 text-xs font-bold rounded-xl bg-[var(--accent)] text-white shadow-2xs transition"
      >
        Clear Filters
      </button>
    </div>
  </main>

  <!-- Mobile Floating Toast Notification -->
  <div 
    id="toast-notification" 
    class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 pointer-events-none opacity-0 translate-y-3 flex items-center gap-2 px-4 py-2.5 rounded-full bg-neutral-900 text-white text-xs font-semibold shadow-lg border border-neutral-700"
  >
    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-400"></i>
    <span id="toast-message">Copied to clipboard</span>
  </div>

</div>

<!-- Filter & Search Script -->
<script>
  let activeCuisine = 'all';

  function filterByCuisine(cuisine, buttonElement) {
    activeCuisine = cuisine;

    document.querySelectorAll('.cuisine-pill').forEach(btn => {
      btn.classList.remove('bg-[var(--accent)]', 'text-white', 'shadow-2xs');
      btn.classList.add('bg-[var(--bg-base)]', 'text-[var(--text-secondary)]');
    });

    if (buttonElement) {
      buttonElement.classList.remove('bg-[var(--bg-base)]', 'text-[var(--text-secondary)]');
      buttonElement.classList.add('bg-[var(--accent)]', 'text-white', 'shadow-2xs');
    }

    filterAndSortVenues();
  }

  function filterAndSortVenues() {
    const query = (document.getElementById('venue-search').value || '').trim().toLowerCase();
    const sortMode = document.getElementById('sort-select').value;
    const cards = Array.from(document.querySelectorAll('.micro-card'));
    const clearBtn = document.getElementById('clear-btn');

    if (clearBtn) {
      clearBtn.classList.toggle('hidden', query.length === 0);
    }

    let visibleCount = 0;

    cards.forEach(card => {
      const name = card.getAttribute('data-name') || '';
      const cuisine = card.getAttribute('data-cuisine') || '';
      const address = card.getAttribute('data-address') || '';

      const matchesSearch = !query || name.includes(query) || cuisine.includes(query) || address.includes(query);
      const matchesCuisine = activeCuisine === 'all' || cuisine.includes(activeCuisine);

      if (matchesSearch && matchesCuisine) {
        card.style.display = 'flex';
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    });

    // Handle Sorting
    const container = document.getElementById('venues-grid');
    if (container) {
      cards.sort((a, b) => {
        if (sortMode === 'dishes') {
          const dishesA = parseInt(a.getAttribute('data-dishes') || '0', 10);
          const dishesB = parseInt(b.getAttribute('data-dishes') || '0', 10);
          return dishesB - dishesA;
        } else if (sortMode === 'name') {
          const nameA = a.getAttribute('data-name') || '';
          const nameB = b.getAttribute('data-name') || '';
          return nameA.localeCompare(nameB);
        }
        return 0; // featured default
      });

      cards.forEach(c => container.appendChild(c));
    }

    // Update Counter Badge
    const badge = document.getElementById('venue-count-badge');
    if (badge) badge.textContent = `${visibleCount} nearby`;

    // Empty Search Result View
    const noResults = document.getElementById('no-search-results');
    if (noResults) {
      noResults.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
    }
  }

  function clearSearch() {
    const searchInput = document.getElementById('venue-search');
    if (searchInput) {
      searchInput.value = '';
    }
    const allPill = document.querySelector('.cuisine-pill');
    filterByCuisine('all', allPill);
  }

  let toastTimeout;
  function copyToClipboard(text, message) {
    if (!text) return;
    navigator.clipboard.writeText(text).then(() => {
      const toast = document.getElementById('toast-notification');
      const toastMsg = document.getElementById('toast-message');
      if (toast && toastMsg) {
        toastMsg.textContent = message || 'Copied to clipboard';
        toast.classList.remove('opacity-0', 'translate-y-3');
        toast.classList.add('opacity-100', 'translate-y-0');

        clearTimeout(toastTimeout);
        toastTimeout = setTimeout(() => {
          toast.classList.remove('opacity-100', 'translate-y-0');
          toast.classList.add('opacity-0', 'translate-y-3');
        }, 2200);
      }
    }).catch(err => {
      console.error('Copy failed', err);
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    if (window.lucide) {
      lucide.createIcons();
    }
  });
</script>
@endsection
