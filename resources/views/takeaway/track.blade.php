@extends('layouts.app')

@section('title', 'Live Order Status')

@section('content')
<div class="min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] py-8 px-4">
  <div class="max-w-2xl mx-auto space-y-6">
    <!-- Header Brand -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-[var(--accent)] text-white flex items-center justify-center shadow-sm shrink-0">
          <i data-lucide="shopping-bag" class="w-4 h-4"></i>
        </div>
        <span class="font-serif font-bold text-lg text-[var(--text-primary)]">Pickup Order Tracker</span>
      </div>
      <a href="/takeaway/{{ $username }}" class="text-xs font-semibold text-[var(--text-secondary)] hover:text-[var(--accent)] flex items-center gap-1">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
        <span>Order More</span>
      </a>
    </div>

    <!-- Main Live Order Card -->
    <div class="p-6 sm:p-8 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-xl space-y-8 text-center relative overflow-hidden">
      <!-- Glow Accent Background -->
      <div class="absolute -top-24 -left-24 w-48 h-48 rounded-full bg-[var(--accent)]/10 blur-3xl pointer-events-none"></div>

      <!-- Success & Token Display -->
      <div class="space-y-3">
        <div class="w-14 h-14 rounded-full bg-emerald-500/10 text-emerald-600 mx-auto flex items-center justify-center shadow-sm">
          <i data-lucide="check-circle-2" class="w-8 h-8"></i>
        </div>
        <div>
          <h2 class="font-serif font-black text-2xl sm:text-3xl text-[var(--text-primary)]">Order Confirmed!</h2>
          <p class="text-xs text-[var(--text-secondary)] mt-1">Show your pickup token at the restaurant counter when your order is ready.</p>
        </div>

        <!-- Prominent Pickup Token Box -->
        <div class="pt-2">
          <div class="inline-block p-4 sm:p-6 rounded-[var(--radius-xl)] bg-[var(--bg-base)] border-2 border-dashed border-[var(--accent)] shadow-inner">
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-[var(--text-muted)]">Your Pickup Token</span>
            <div id="track-token" class="font-mono font-black text-4xl sm:text-5xl text-[var(--accent)] tracking-tight my-1">
              {{ str_starts_with($token, '#') ? $token : '#' . $token }}
            </div>
            <span class="text-[11px] font-semibold text-[var(--text-secondary)]" id="track-cust-name">Valued Customer</span>
          </div>
        </div>
      </div>

      <!-- Real-Time Status Pipeline Progression Bar -->
      <div class="pt-2 pb-4 space-y-4">
        <div class="flex items-center justify-between text-xs font-bold text-[var(--text-muted)] px-2">
          <span class="step-label" id="step-lbl-1">Confirmed</span>
          <span class="step-label" id="step-lbl-2">Preparing</span>
          <span class="step-label" id="step-lbl-3">Ready for Pickup</span>
          <span class="step-label" id="step-lbl-4">Collected</span>
        </div>

        <!-- Pipeline Bar with Indicators -->
        <div class="relative flex items-center justify-between">
          <div class="absolute top-1/2 left-0 right-0 h-1 bg-[var(--border)] -translate-y-1/2 -z-0"></div>
          <div id="progress-bar-fill" class="absolute top-1/2 left-0 h-1 bg-[var(--accent)] -translate-y-1/2 -z-0 transition-all duration-500" style="width: 25%;"></div>

          <!-- Step 1: Confirmed -->
          <div id="step-dot-1" class="w-8 h-8 rounded-full bg-[var(--accent)] text-white flex items-center justify-center text-xs font-bold z-10 shadow-sm transition">
            <i data-lucide="check" class="w-4 h-4"></i>
          </div>

          <!-- Step 2: Preparing -->
          <div id="step-dot-2" class="w-8 h-8 rounded-full bg-[var(--bg-base)] border-2 border-[var(--border)] text-[var(--text-muted)] flex items-center justify-center text-xs font-bold z-10 transition">
            <i data-lucide="chef-hat" class="w-4 h-4"></i>
          </div>

          <!-- Step 3: Ready -->
          <div id="step-dot-3" class="w-8 h-8 rounded-full bg-[var(--bg-base)] border-2 border-[var(--border)] text-[var(--text-muted)] flex items-center justify-center text-xs font-bold z-10 transition">
            <i data-lucide="bell" class="w-4 h-4"></i>
          </div>

          <!-- Step 4: Completed -->
          <div id="step-dot-4" class="w-8 h-8 rounded-full bg-[var(--bg-base)] border-2 border-[var(--border)] text-[var(--text-muted)] flex items-center justify-center text-xs font-bold z-10 transition">
            <i data-lucide="check-check" class="w-4 h-4"></i>
          </div>
        </div>

        <!-- Dynamic Status Message Banner -->
        <div id="status-banner" class="p-3.5 rounded-[var(--radius-md)] bg-[var(--accent)]/10 border border-[var(--accent)]/20 text-xs font-bold text-[var(--accent)] flex items-center justify-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[var(--accent)] animate-ping"></span>
          <span id="status-text">Kitchen has received your order and will start preparing shortly.</span>
        </div>
      </div>

      <!-- Store Pickup Details -->
      <div class="text-left p-4 sm:p-5 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)] space-y-3">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h4 class="font-serif font-bold text-base text-[var(--text-primary)]" id="store-name">SpiceHub Restaurant</h4>
            <p class="text-xs text-[var(--text-secondary)] mt-0.5" id="store-address">Loading pickup address...</p>
          </div>
          <a id="store-directions-btn" href="#" target="_blank" class="px-3.5 py-2 rounded-[var(--radius-sm)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5 shrink-0">
            <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
            <span>Get Directions</span>
          </a>
        </div>
        <div class="flex items-center gap-4 text-xs text-[var(--text-secondary)] border-t border-[var(--border)] pt-2.5">
          <a id="store-call-btn" href="#" class="flex items-center gap-1.5 hover:text-[var(--accent)] font-semibold">
            <i data-lucide="phone" class="w-3.5 h-3.5"></i>
            <span id="store-phone">Call Store</span>
          </a>
          <span class="text-[var(--text-muted)]">•</span>
          <span id="track-payment-badge" class="flex items-center gap-1 text-emerald-700 font-semibold">
            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
            <span>Prepaid Online (Razorpay)</span>
          </span>
        </div>
        <!-- Store UPI Payment Box -->
        <div id="track-store-upi-box" class="hidden p-2.5 rounded-[var(--radius-sm)] bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-center justify-between">
          <span class="flex items-center gap-1.5 font-bold">
            <span class="text-[10px] uppercase text-emerald-700">UPI ID:</span>
            <span id="track-store-upi-id" class="font-mono text-emerald-950 font-bold"></span>
          </span>
          <span class="text-[10px] text-emerald-700 font-semibold">Pay on GPay, PhonePe, Paytm</span>
        </div>
      </div>

      <!-- Itemized Order Summary -->
      <div class="text-left border-t border-[var(--border)] pt-4 space-y-3">
        <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)]">Order Items</h4>
        <div id="track-items-list" class="space-y-1.5 text-xs text-[var(--text-secondary)] divide-y divide-[var(--border)]">
          <div class="text-center py-4 text-[var(--text-muted)]">Loading items...</div>
        </div>
        <div class="flex items-center justify-between font-serif font-black text-base text-[var(--text-primary)] pt-2 border-t border-[var(--border)]">
          <span>Amount Paid</span>
          <span>₹<span id="track-total-amount">0.00</span></span>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  const RESTAURANT_SLUG = "{{ $username }}";
  const PICKUP_TOKEN = "{{ $token }}";
  let activeRestaurantId = null;

  document.addEventListener('DOMContentLoaded', async () => {
    await fetchOrderStatus();
    // Poll every 12 seconds as a fallback
    setInterval(fetchOrderStatus, 12000);
  });

  async function fetchOrderStatus() {
    try {
      const res = await fetch(`/api/public/takeaway/track?restaurant=${encodeURIComponent(RESTAURANT_SLUG)}&token=${encodeURIComponent(PICKUP_TOKEN)}`);
      const data = await res.json();

      if (data.success && data.data) {
        renderOrderDetails(data.data);
        if (!activeRestaurantId && data.data.restaurant?.id) {
          activeRestaurantId = data.data.restaurant.id;
          initPusherTracking(activeRestaurantId);
        }
      } else {
        const banner = document.getElementById('status-banner');
        const msg = data.error?.message || 'Pickup order not found or token expired.';
        if (banner) {
          banner.className = 'p-3.5 rounded-[var(--radius-md)] bg-red-500/10 border border-red-500/20 text-xs font-bold text-red-700 flex items-center justify-center gap-2';
          banner.innerHTML = `<i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> <span id="status-text"></span>`;
          document.getElementById('status-text').textContent = msg;
          if (window.lucide) lucide.createIcons();
        }
      }
    } catch(err) {
      console.error('Failed to sync status:', err);
    }
  }

  function renderOrderDetails(order) {
    document.getElementById('track-token').textContent = order.pickupToken || (PICKUP_TOKEN.startsWith('#') ? PICKUP_TOKEN : '#' + PICKUP_TOKEN);
    if (order.customerName) {
      document.getElementById('track-cust-name').textContent = order.customerName;
    }

    if (order.restaurant) {
      document.getElementById('store-name').textContent = order.restaurant.name;
      document.getElementById('store-address').textContent = order.restaurant.address || 'Address on file';
      if (order.restaurant.googleMapsLink) {
        document.getElementById('store-directions-btn').href = order.restaurant.googleMapsLink;
      } else {
        document.getElementById('store-directions-btn').href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent((order.restaurant.name || '') + ' ' + (order.restaurant.address || ''));
      }
      if (order.restaurant.phone) {
        document.getElementById('store-call-btn').href = 'tel:' + order.restaurant.phone;
        document.getElementById('store-phone').textContent = order.restaurant.phone;
      }
    }

    // Render Items with Variants & Addons
    const esc = window.escapeHtml;
    if (order.items && order.items.length > 0) {
      document.getElementById('track-items-list').innerHTML = order.items.map(i => {
        let addonsText = '';
        if (i.selectedAddons && Array.isArray(i.selectedAddons) && i.selectedAddons.length > 0) {
          addonsText = `<div class="text-[10px] text-slate-500 font-medium pl-1">+ ${i.selectedAddons.map(a => esc(typeof a === 'object' ? a.name : a)).join(', ')}</div>`;
        }
        return `
          <div class="flex items-start justify-between py-1.5 gap-2">
            <div>
              <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-bold text-[var(--text-primary)]">${esc(i.name)}</span>
                <span class="text-[var(--text-muted)] font-mono font-bold">× ${Number(i.quantity)}</span>
                ${i.selectedVariant ? `<span class="inline-block px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-800 text-[10px] font-bold border border-emerald-200">(${esc(i.selectedVariant)})</span>` : ''}
              </div>
              ${addonsText}
              ${i.notes ? `<div class="text-[10px] text-amber-700 italic">Note: ${esc(i.notes)}</div>` : ''}
            </div>
            <span class="font-mono font-bold text-[var(--text-primary)] shrink-0">₹${(i.quantity * i.price).toFixed(2)}</span>
          </div>
        `;
      }).join('');
    }

    // Payment Status Badge
    const payBadge = document.getElementById('track-payment-badge');
    const isPaid = (order.paymentStatus || '').toLowerCase() === 'paid';
    if (payBadge) {
      if (isPaid) {
        payBadge.className = 'flex items-center gap-1 text-emerald-600 font-semibold';
        payBadge.innerHTML = `<i data-lucide="shield-check" class="w-3.5 h-3.5"></i><span>Paid via UPI Online</span>`;
      } else {
        payBadge.className = 'flex items-center gap-1 text-emerald-800 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200';
        payBadge.innerHTML = `<i data-lucide="smartphone" class="w-3.5 h-3.5 text-emerald-700"></i><span>Pay ₹${parseFloat(order.totalAmount || 0).toFixed(2)} via UPI at Pickup</span>`;
      }
    }

    // Store UPI ID Box
    const upiBox = document.getElementById('track-store-upi-box');
    const upiVal = document.getElementById('track-store-upi-id');
    if (upiBox && upiVal) {
      const upiId = order.restaurant?.upiId || '';
      if (upiId) {
        upiVal.textContent = upiId;
        upiBox.classList.remove('hidden');
      } else {
        upiBox.classList.add('hidden');
      }
    }

    // Persist active token in localStorage so user can easily return to this order
    const tokenVal = order.pickupToken || PICKUP_TOKEN;
    if (tokenVal) {
      localStorage.setItem('vyora_active_takeaway_token_' + RESTAURANT_SLUG, tokenVal);
    }

    document.getElementById('track-total-amount').textContent = parseFloat(order.totalAmount || 0).toFixed(2);

    updatePipelineStatus(order.status);
    lucide.createIcons();
  }

  function updatePipelineStatus(status) {
    const s = (status || '').toLowerCase();
    const fill = document.getElementById('progress-bar-fill');
    const dot1 = document.getElementById('step-dot-1');
    const dot2 = document.getElementById('step-dot-2');
    const dot3 = document.getElementById('step-dot-3');
    const dot4 = document.getElementById('step-dot-4');
    const banner = document.getElementById('status-banner');
    let bannerText = document.getElementById('status-text');

    // Reset step dots cleanly
    [dot2, dot3, dot4].forEach(d => {
      d.className = 'w-8 h-8 rounded-full bg-[var(--bg-base)] border-2 border-[var(--border)] text-[var(--text-muted)] flex items-center justify-center text-xs font-bold z-10 transition';
    });

    const setBannerState = (cls, iconName, iconExtraCls, text) => {
      banner.className = cls;
      banner.innerHTML = `<i data-lucide="${iconName}" class="w-4 h-4 shrink-0 ${iconExtraCls}"></i> <span id="status-text"></span>`;
      document.getElementById('status-text').textContent = text;
      if (window.lucide) lucide.createIcons();
    };

    if (s === 'pending') {
      fill.style.width = '25%';
      setBannerState(
        'p-3.5 rounded-[var(--radius-md)] bg-blue-500/10 border border-blue-500/20 text-xs font-bold text-blue-700 flex items-center justify-center gap-2',
        'clock', '', 'Order confirmed! Kitchen received your ticket.'
      );
    } else if (s === 'preparing') {
      fill.style.width = '50%';
      dot2.className = 'w-8 h-8 rounded-full bg-amber-500 text-white flex items-center justify-center text-xs font-bold z-10 shadow-sm animate-pulse';
      setBannerState(
        'p-3.5 rounded-[var(--radius-md)] bg-amber-500/10 border border-amber-500/20 text-xs font-bold text-amber-800 flex items-center justify-center gap-2',
        'flame', '', 'Chef is preparing and packaging your food now.'
      );
    } else if (s === 'ready') {
      fill.style.width = '75%';
      dot2.className = 'w-8 h-8 rounded-full bg-[var(--accent)] text-white flex items-center justify-center text-xs font-bold z-10 shadow-sm';
      dot3.className = 'w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold z-10 shadow-lg ring-4 ring-emerald-500/30 animate-bounce';
      setBannerState(
        'p-4 rounded-[var(--radius-md)] bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-lg',
        'bell-ring', 'animate-bounce', 'YOUR ORDER IS READY FOR PICKUP! Head to the counter with your token.'
      );
      window.playNotificationSound();
    } else if (s === 'completed') {
      fill.style.width = '100%';
      [dot2, dot3, dot4].forEach(d => {
        d.className = 'w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold z-10 shadow-sm';
      });
      setBannerState(
        'p-3.5 rounded-[var(--radius-md)] bg-emerald-500/10 border border-emerald-500/20 text-xs font-bold text-emerald-800 flex items-center justify-center gap-2',
        'check-circle-2', '', 'Order collected. Enjoy your meal!'
      );
    } else if (s === 'cancelled') {
      fill.style.width = '0%';
      setBannerState(
        'p-3.5 rounded-[var(--radius-md)] bg-red-500/10 border border-red-500/20 text-xs font-bold text-red-700 flex items-center justify-center gap-2',
        'x-circle', '', 'This order was cancelled. Please check with the restaurant counter.'
      );
    }
  }

  function initPusherTracking(ownerId) {
    if (window.PUSHER_KEY && ownerId) {
      const pusher = new Pusher(window.PUSHER_KEY, {
        cluster: window.PUSHER_CLUSTER || 'mt1',
      });
      const channel = pusher.subscribe('restaurant.' + ownerId);

      channel.bind('order:updated', function(data) {
        if (data.pickupToken === PICKUP_TOKEN || data.pickupToken === '#' + PICKUP_TOKEN || data.id === PICKUP_TOKEN) {
          updatePipelineStatus(data.status);
        }
      });
    }
  }
</script>
@endsection
