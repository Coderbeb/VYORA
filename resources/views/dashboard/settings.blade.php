@extends('layouts.dashboard')

@section('title', 'Property & Venue Settings - Vyora')
@section('page_title', 'Settings & Subscription')

@section('dashboard_content')
<div class="space-y-6 max-w-5xl">
  <!-- Profile & Restaurant Info Card -->
  <div class="p-6 md:p-8 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-[var(--border)]">
      <div>
        <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Venue Profile</h3>
        <p class="text-xs text-[var(--text-secondary)]">Public details visible on your dining menus.</p>
      </div>
      <div class="w-10 h-10 rounded-xl bg-[var(--accent)] text-white font-bold text-lg flex items-center justify-center font-serif">
        <span id="sett-avatar">Q</span>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
      <div>
        <span class="text-[var(--text-muted)] font-semibold uppercase">Restaurant Name</span>
        <p id="sett-rest-name" class="font-bold text-sm text-[var(--text-primary)] mt-1">-</p>
      </div>
      <div>
        <span class="text-[var(--text-muted)] font-semibold uppercase">Owner / Manager</span>
        <p id="sett-owner-name" class="font-bold text-sm text-[var(--text-primary)] mt-1">-</p>
      </div>
      <div>
        <span class="text-[var(--text-muted)] font-semibold uppercase">Email Address</span>
        <p id="sett-email" class="font-semibold text-sm text-[var(--text-primary)] mt-1">-</p>
      </div>
      <div>
        <span class="text-[var(--text-muted)] font-semibold uppercase">Phone</span>
        <p id="sett-phone" class="font-semibold text-sm text-[var(--text-primary)] mt-1">-</p>
      </div>
      <div>
        <span class="text-[var(--text-muted)] font-semibold uppercase">Cuisine / Category</span>
        <p id="sett-cuisine" class="font-semibold text-sm text-[var(--text-primary)] mt-1">-</p>
      </div>
      <div>
        <span class="text-[var(--text-muted)] font-semibold uppercase">Login Username</span>
        <p id="sett-username" class="font-mono font-semibold text-sm text-[var(--accent)] mt-1">-</p>
      </div>
    </div>
  </div>

  <!-- Active Subscription Tier Card -->
  <div class="p-6 md:p-8 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm space-y-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-4 border-b border-[var(--border)]">
      <div>
        <h3 class="font-serif font-bold text-lg text-[var(--text-primary)]">Subscription Plan</h3>
        <p class="text-xs text-[var(--text-secondary)]">Your active service tier and resource allowance.</p>
      </div>
      <span id="sett-plan-badge" class="px-3 py-1 rounded-full bg-[var(--accent-glow)] text-[var(--accent)] font-bold text-xs uppercase">
        FREE TIER
      </span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 text-xs">
      <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
        <span class="text-[var(--text-muted)] font-semibold">Tier</span>
        <h4 id="sett-plan-tier" class="font-bold text-base text-[var(--text-primary)] mt-1">FREE</h4>
      </div>
      <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
        <span class="text-[var(--text-muted)] font-semibold">Table Limit</span>
        <h4 id="sett-plan-tables" class="font-bold text-base text-[var(--text-primary)] mt-1">5 Tables</h4>
      </div>
      <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border border-[var(--border)]">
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
      <ul id="sett-plan-features-list" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs text-[var(--text-secondary)]"></ul>
    </div>

    <!-- Upgrade Button -->
    <div class="pt-2">
      <button onclick="openUpgradeModal()" class="w-full sm:w-auto px-6 py-3 rounded-[var(--radius-md)] bg-gradient-to-r from-[var(--accent)] to-emerald-600 hover:from-emerald-600 hover:to-[var(--accent)] text-white font-bold text-sm shadow-lg transition-all duration-300 flex items-center justify-center gap-2">
        <i data-lucide="sparkles" class="w-4 h-4"></i>
        <span>Upgrade Plan</span>
      </button>
    </div>
  </div>

  <!-- Security & Password Card -->
  <div class="p-6 md:p-8 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] shadow-sm flex items-center justify-between">
    <div>
      <h3 class="font-serif font-bold text-base text-[var(--text-primary)]">Security & Access</h3>
      <p class="text-xs text-[var(--text-secondary)]">Update your administrative credentials.</p>
    </div>
    <button onclick="openChangePasswordModal()" class="px-4 py-2 text-xs font-bold rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-primary)] transition flex items-center gap-1.5">
      <i data-lucide="lock" class="w-3.5 h-3.5"></i>
      <span>Change Password</span>
    </button>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════
     PLAN UPGRADE MODAL — Full-screen overlay with plan cards + Razorpay
     ═══════════════════════════════════════════════════════════════════ -->
<div id="upgrade-modal" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4 hidden backdrop-blur-md" style="animation: fadeIn 0.25s ease">
  <div class="bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-2xl w-full max-w-4xl relative max-h-[92vh] overflow-y-auto">
    <!-- Modal Header -->
    <div class="sticky top-0 z-10 bg-[var(--bg-surface)] border-b border-[var(--border)] px-6 py-4 flex items-center justify-between rounded-t-[var(--radius-xl)]">
      <div>
        <h3 class="font-serif font-bold text-xl text-[var(--text-primary)]">Upgrade Your Plan</h3>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">Choose a plan that fits your business needs. Pay securely via Razorpay.</p>
      </div>
      <button onclick="closeUpgradeModal()" class="p-2 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-hover)] transition">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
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

  document.addEventListener('DOMContentLoaded', async () => {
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
  });

  function populateProfile(u) {
    document.getElementById('sett-rest-name').textContent = u.restaurantName || '-';
    document.getElementById('sett-owner-name').textContent = u.ownerName || '-';
    document.getElementById('sett-email').textContent = u.email || '-';
    document.getElementById('sett-phone').textContent = u.phone || 'Not set';
    document.getElementById('sett-cuisine').textContent = u.cuisine || 'General Restaurant';
    document.getElementById('sett-username').textContent = '@' + u.username;
    document.getElementById('sett-avatar').textContent = (u.restaurantName || 'Q').charAt(0).toUpperCase();

    if (u.plan) {
      document.getElementById('sett-plan-badge').textContent = u.plan.tier + ' PLAN';
      document.getElementById('sett-plan-tier').textContent = u.plan.tier;
      document.getElementById('sett-plan-tables').textContent = (u.plan.max_tables > 0 ? u.plan.max_tables : '∞') + ' Tables';
      document.getElementById('sett-plan-rooms').textContent = (u.plan.max_rooms > 0 ? u.plan.max_rooms : '0') + ' Rooms';
      document.getElementById('sett-plan-price').textContent = '₹' + parseFloat(u.plan.price).toFixed(2);

      // Show features
      if (Array.isArray(u.plan.features) && u.plan.features.length > 0) {
        document.getElementById('sett-plan-features').classList.remove('hidden');
        document.getElementById('sett-plan-features-list').innerHTML = u.plan.features.map(f =>
          `<li class="flex items-center gap-1.5">
            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
            <span>${f}</span>
          </li>`
        ).join('');
        lucide.createIcons();
      }

      // If not on FREE tier, change button text
      if (u.plan.tier !== 'FREE') {
        const btn = document.querySelector('[onclick="openUpgradeModal()"]');
        if (btn) {
          btn.innerHTML = '<i data-lucide="repeat" class="w-4 h-4"></i><span>Change Plan</span>';
          lucide.createIcons();
        }
      }
    }
  }

  // ─── UPGRADE MODAL ──────────────────────────────────────────

  async function openUpgradeModal() {
    document.getElementById('upgrade-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    hideUpgradeStatus();
    await loadAvailablePlans();
  }

  function closeUpgradeModal() {
    if (upgradeInProgress) return; // Don't close during payment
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

  function renderUpgradePlans() {
    const container = document.getElementById('upgrade-plans-container');

    if (availablePlans.length === 0) {
      container.innerHTML = `<div class="col-span-full p-8 text-center text-sm text-[var(--text-muted)]">No upgrade plans available for your business type.</div>`;
      return;
    }

    // Sort: current plan first, then by price ascending
    const sorted = [...availablePlans].sort((a, b) => {
      if (a.is_current) return -1;
      if (b.is_current) return 1;
      return a.price - b.price;
    });

    container.innerHTML = sorted.map(plan => {
      const isCurrent = plan.is_current;
      const isFree = plan.price <= 0;
      const isUpgrade = !isCurrent && plan.price > (currentProfile?.plan?.price || 0);

      // Determine tier accent color
      let tierColor = 'text-[var(--accent)]';
      let tierBg = 'bg-[var(--accent-glow)]';
      let borderClass = 'border-[var(--border)]';
      let ringClass = '';

      if (plan.tier === 'PRO') {
        tierColor = 'text-blue-600';
        tierBg = 'bg-blue-50';
      } else if (plan.tier === 'PREMIUM' || plan.tier === 'ENTERPRISE') {
        tierColor = 'text-amber-600';
        tierBg = 'bg-amber-50';
      }

      if (isCurrent) {
        borderClass = 'border-[var(--accent)]';
        ringClass = 'ring-2 ring-[var(--accent)]/20';
      } else if (isUpgrade) {
        borderClass = 'border-transparent';
      }

      // Button text and style
      let buttonHtml = '';
      if (isCurrent) {
        buttonHtml = `<button disabled class="w-full py-3 px-4 rounded-[var(--radius-md)] bg-[var(--bg-base)] text-[var(--text-muted)] font-bold text-xs cursor-not-allowed flex items-center justify-center gap-2">
          <i data-lucide="check-circle" class="w-4 h-4"></i>
          Current Plan
        </button>`;
      } else if (isFree) {
        buttonHtml = `<button onclick="initiateUpgrade('${plan.id}')" class="w-full py-3 px-4 rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-[var(--text-primary)] font-bold text-xs transition flex items-center justify-center gap-2 upgrade-btn" data-plan-id="${plan.id}">
          <i data-lucide="arrow-down" class="w-4 h-4"></i>
          Switch to Free
        </button>`;
      } else {
        buttonHtml = `<button onclick="initiateUpgrade('${plan.id}')" class="w-full py-3 px-4 rounded-[var(--radius-md)] bg-gradient-to-r from-[var(--accent)] to-emerald-600 hover:from-emerald-600 hover:to-[var(--accent)] text-white font-bold text-xs shadow-md hover:shadow-lg transition-all duration-300 flex items-center justify-center gap-2 upgrade-btn" data-plan-id="${plan.id}">
          <i data-lucide="zap" class="w-4 h-4"></i>
          ${isUpgrade ? 'Upgrade Now' : 'Switch Plan'} — ${upgradeCurrencySymbol}${parseFloat(plan.price).toFixed(0)}/mo
        </button>`;
      }

      const featuresHtml = Array.isArray(plan.features) && plan.features.length > 0
        ? `<ul class="space-y-2 mt-4 flex-1">
            ${plan.features.map(f => `<li class="flex items-start gap-2 text-xs text-[var(--text-secondary)]">
              <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5"></i>
              <span>${f}</span>
            </li>`).join('')}
          </ul>`
        : '<div class="flex-1"></div>';

      return `
        <div class="relative flex flex-col p-5 rounded-[var(--radius-lg)] bg-[var(--bg-base)] border ${borderClass} ${ringClass} transition-all duration-200 hover:shadow-md">
          ${isCurrent ? '<div class="absolute -top-2.5 left-4 px-2.5 py-0.5 rounded-full bg-[var(--accent)] text-white text-[10px] font-bold uppercase tracking-wider shadow-sm">Current</div>' : ''}
          ${isUpgrade && !isCurrent ? '<div class="absolute -top-2.5 right-4 px-2.5 py-0.5 rounded-full bg-emerald-500 text-white text-[10px] font-bold uppercase tracking-wider shadow-sm">Recommended</div>' : ''}

          <div class="flex items-center justify-between mb-3">
            <span class="px-2.5 py-1 rounded-full ${tierBg} ${tierColor} font-bold text-[11px] uppercase tracking-wider">${plan.tier}</span>
            <span class="text-[10px] font-semibold text-[var(--text-muted)] uppercase">${plan.business_type}</span>
          </div>

          <div class="flex items-baseline gap-1 mb-1">
            <span class="font-serif text-3xl font-bold text-[var(--text-primary)]">${upgradeCurrencySymbol}${parseFloat(plan.price).toFixed(0)}</span>
            <span class="text-xs text-[var(--text-muted)]">/month</span>
          </div>

          <div class="flex items-center gap-4 text-xs text-[var(--text-secondary)] mt-2 pb-3 border-b border-[var(--border)]">
            <span class="flex items-center gap-1">
              <i data-lucide="layout-grid" class="w-3.5 h-3.5 text-[var(--accent)]"></i>
              ${plan.max_tables > 0 ? plan.max_tables + ' Tables' : '∞ Tables'}
            </span>
            <span class="flex items-center gap-1">
              <i data-lucide="bed-double" class="w-3.5 h-3.5 text-purple-500"></i>
              ${plan.max_rooms > 0 ? plan.max_rooms + ' Rooms' : '0 Rooms'}
            </span>
          </div>

          ${featuresHtml}

          <div class="mt-4 pt-3 border-t border-[var(--border)]">
            ${buttonHtml}
          </div>
        </div>
      `;
    }).join('');

    lucide.createIcons();
  }

  // ─── RAZORPAY PAYMENT FLOW ─────────────────────────────────

  async function initiateUpgrade(planId) {
    if (upgradeInProgress) return;

    // Disable button
    const btn = document.querySelector(`.upgrade-btn[data-plan-id="${planId}"]`);
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = `<svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg> Processing...`;
    }

    showUpgradeStatus('info', 'Creating payment order...');

    try {
      const res = await fetch('/api/plans/create-order', {
        method: 'POST',
        headers: window.getAuthHeader(),
        body: JSON.stringify({ plan_id: planId }),
      });
      const data = await res.json();

      if (!data.success) {
        showUpgradeStatus('error', data.error?.message || 'Failed to create order');
        resetUpgradeButton(btn);
        return;
      }

      // If free upgrade or manual mode — no payment needed
      if (data.data.free_upgrade) {
        showUpgradeStatus('success', data.data.message);
        upgradeInProgress = false;

        // Refresh profile data
        await refreshProfile();

        // Auto-close modal after a delay
        setTimeout(() => {
          closeUpgradeModal();
        }, 2000);
        return;
      }

      // Open Razorpay Checkout
      upgradeInProgress = true;
      showUpgradeStatus('info', 'Opening Razorpay payment window...');

      const options = {
        key: data.data.razorpay_key_id,
        amount: data.data.amount,
        currency: data.data.currency,
        name: 'Vyora',
        description: `${data.data.plan.tier} Plan — ${upgradeCurrencySymbol}${parseFloat(data.data.plan.price).toFixed(2)}/mo`,
        order_id: data.data.razorpay_order_id,
        prefill: {
          name: data.data.owner_name || '',
          email: data.data.owner_email || '',
          contact: data.data.owner_phone || '',
        },
        notes: {
          venue: data.data.venue_name || '',
          plan: data.data.plan.tier,
        },
        theme: {
          color: '#034d37',
        },
        modal: {
          ondismiss: function() {
            upgradeInProgress = false;
            showUpgradeStatus('warning', 'Payment was cancelled. No changes were made to your plan.');
            resetUpgradeButton(btn);
          },
          confirm_close: true,
          escape: false,
        },
        handler: async function(response) {
          // Payment successful — verify on backend
          showUpgradeStatus('info', 'Verifying payment...');

          try {
            const verifyRes = await fetch('/api/plans/verify-payment', {
              method: 'POST',
              headers: window.getAuthHeader(),
              body: JSON.stringify({
                razorpay_order_id: response.razorpay_order_id,
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_signature: response.razorpay_signature,
                plan_id: planId,
              }),
            });
            const verifyData = await verifyRes.json();

            if (verifyData.success) {
              upgradeInProgress = false;
              showUpgradeStatus('success',
                `🎉 ${verifyData.data.message} (Payment ID: ${verifyData.data.payment_id})`
              );

              // Refresh profile data
              await refreshProfile();

              // Refresh the plans grid to show new current plan
              await loadAvailablePlans();
            } else {
              upgradeInProgress = false;
              showUpgradeStatus('error', verifyData.error?.message || 'Payment verification failed. Please contact support.');
              resetUpgradeButton(btn);
            }
          } catch(verifyErr) {
            upgradeInProgress = false;
            showUpgradeStatus('error', 'Network error during verification. If you were charged, please contact support with your payment ID.');
            resetUpgradeButton(btn);
          }
        },
      };

      const rzp = new Razorpay(options);

      rzp.on('payment.failed', function(response) {
        upgradeInProgress = false;
        const reason = response.error?.description || response.error?.reason || 'Payment failed';
        showUpgradeStatus('error', `Payment failed: ${reason}`);
        resetUpgradeButton(btn);
      });

      rzp.open();

    } catch(err) {
      console.error('Upgrade error:', err);
      showUpgradeStatus('error', 'Network error. Please check your connection and try again.');
      resetUpgradeButton(btn);
    }
  }

  function resetUpgradeButton(btn) {
    if (btn) {
      btn.disabled = false;
      // Re-render plans to restore button text
      renderUpgradePlans();
    }
  }

  async function refreshProfile() {
    try {
      const res = await fetch('/api/auth/profile', { headers: window.getAuthHeader() });
      const data = await res.json();
      if (data.success && data.data) {
        currentProfile = data.data;
        localStorage.setItem('owner', JSON.stringify(data.data));
        populateProfile(data.data);
      }
    } catch(err) {
      console.error('Failed to refresh profile:', err);
    }
  }

  // ─── STATUS BAR HELPERS ────────────────────────────────────

  function showUpgradeStatus(type, message) {
    const bar = document.getElementById('upgrade-status-bar');
    const content = document.getElementById('upgrade-status-content');
    bar.classList.remove('hidden');

    const styles = {
      info: 'bg-blue-50 border-blue-200 text-blue-800',
      success: 'bg-emerald-50 border-emerald-200 text-emerald-800',
      error: 'bg-red-50 border-red-200 text-red-800',
      warning: 'bg-amber-50 border-amber-200 text-amber-800',
    };

    const icons = {
      info: `<svg class="w-5 h-5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.49-8.49l2.83-2.83M2 12h4m12 0h4m-3.93 7.07l-2.83-2.83M7.76 7.76L4.93 4.93"/></svg>`,
      success: `<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`,
      error: `<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`,
      warning: `<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`,
    };

    content.className = `p-4 rounded-[var(--radius-md)] border flex items-center gap-3 text-sm font-medium ${styles[type] || styles.info}`;
    content.innerHTML = `${icons[type] || icons.info}<span>${message}</span>`;

    // Scroll status bar into view
    bar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function hideUpgradeStatus() {
    document.getElementById('upgrade-status-bar').classList.add('hidden');
  }

  // Close modal on backdrop click (only if not during payment)
  document.addEventListener('click', (e) => {
    const modal = document.getElementById('upgrade-modal');
    if (e.target === modal && !upgradeInProgress) {
      closeUpgradeModal();
    }
  });

  // Close modal on Escape key (only if not during payment)
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !upgradeInProgress) {
      closeUpgradeModal();
    }
  });
</script>
@endsection
