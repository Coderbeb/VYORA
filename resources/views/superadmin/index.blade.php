@extends('layouts.superadmin')

@section('title', 'Executive Overview — ' . \App\Models\PlatformSetting::get('platform_name', 'Vyora') . ' Admin')
@section('breadcrumb', 'Executive Overview')
@section('page_title', 'SaaS Platform Command Center')

@section('topbar_actions')
  <button type="button" onclick="loadDashboardStats()" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 min-h-[40px]" title="Refresh live metrics">
    <i data-lucide="refresh-cw" id="overview-refresh-icon" class="w-3.5 h-3.5 text-inkSecondary"></i>
    <span class="hidden sm:inline">Refresh</span>
  </button>
  <a href="/superadmin/restaurants?onboard=1" class="btn-brand px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 min-h-[40px]">
    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
    <span>Onboard Property</span>
  </a>
@endsection

@section('superadmin_content')
<div class="space-y-6">
  <!-- Actionable Alerts Strip (populated dynamically when DB insights exist) -->
  <div id="sa-alerts-tray" class="hidden ui-tray rounded-2xl p-1.5">
    <div id="sa-alerts-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2"></div>
  </div>

  <!-- 1. Executive KPI Tray (4 Elevated Sheets) -->
  <section aria-label="Key Platform Metrics" class="ui-tray rounded-[24px] p-2">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5">
      <!-- KPI 1: Recurring Revenue (MRR) -->
      <article class="ui-sheet rounded-[18px] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Monthly Recurring (MRR)</p>
            <h2 id="kpi-mrr" class="font-display text-2xl sm:text-3xl font-extrabold text-brand-700 tracking-tight mt-1 tabular-nums">{{ $currencySymbol ?? '₹' }}0.00</h2>
          </div>
          <div class="w-9 h-9 rounded-xl bg-brand-50 border border-brand-200/80 text-brand-700 flex items-center justify-center shrink-0">
            <i data-lucide="repeat" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="pt-3 border-t border-emerald-950/10 flex items-center justify-between text-[11px] text-inkSecondary">
          <span><strong id="kpi-paid-tenants" class="text-ink tabular-nums">0</strong> paid • <strong id="kpi-free-tenants" class="text-ink tabular-nums">0</strong> free</span>
          <span class="font-mono text-[10px] text-brand-700 font-semibold" id="kpi-halfyearly">6m: {{ $currencySymbol ?? '₹' }}0</span>
        </div>
      </article>

      <!-- KPI 2: Platform Gross GMV -->
      <article class="ui-sheet rounded-[18px] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Platform GMV Volume</p>
            <h2 id="kpi-gmv" class="font-display text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mt-1 tabular-nums">{{ $currencySymbol ?? '₹' }}0.00</h2>
          </div>
          <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0">
            <i data-lucide="indian-rupee" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="pt-3 border-t border-emerald-950/10 flex items-center justify-between text-[11px] text-inkSecondary">
          <span>Settled: <strong id="kpi-settled-rev" class="text-ink tabular-nums">{{ $currencySymbol ?? '₹' }}0.00</strong></span>
          <span class="px-1.5 py-0.5 rounded bg-canvas font-mono text-[10px] text-inkMuted uppercase" id="kpi-gateway-badge">manual</span>
        </div>
      </article>

      <!-- KPI 3: Order & Stay Velocity -->
      <article class="ui-sheet rounded-[18px] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Orders &amp; Hotel Stays</p>
            <h2 id="kpi-orders" class="font-display text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mt-1 tabular-nums">0</h2>
          </div>
          <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
            <i data-lucide="shopping-bag" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="pt-3 border-t border-emerald-950/10 flex items-center justify-between text-[11px] text-inkSecondary">
          <span><strong id="kpi-active-orders" class="text-amber-700 tabular-nums">0</strong> live queue</span>
          <span><strong id="kpi-active-stays" class="text-ink tabular-nums">0</strong> active stays (<span id="kpi-bookings" class="tabular-nums">0</span>)</span>
        </div>
      </article>

      <!-- KPI 4: Hospitality Fleet & Capacity -->
      <article class="ui-sheet rounded-[18px] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Properties &amp; Capacity</p>
            <h2 id="kpi-tenants" class="font-display text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mt-1 tabular-nums">0</h2>
          </div>
          <div class="w-9 h-9 rounded-xl bg-sky-50 border border-sky-200/80 text-sky-700 flex items-center justify-center shrink-0">
            <i data-lucide="building-2" class="w-4 h-4"></i>
          </div>
        </div>
        <div class="pt-3 border-t border-emerald-950/10 flex items-center justify-between text-[11px] text-inkSecondary gap-2">
          <span class="truncate"><strong id="kpi-hotels" class="text-ink">0</strong> Hotels • <strong id="kpi-restaurants" class="text-ink">0</strong> Dining</span>
          <span class="font-mono text-[10px] text-inkMuted shrink-0"><span id="kpi-rooms">0</span>R / <span id="kpi-tables">0</span>T</span>
        </div>
      </article>
    </div>
  </section>

  <!-- 2. Visual Analytics Row: Daily Velocity Chart + Channel & Tier Breakdown -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Left 7 Cols: Interactive Trend Chart -->
    <div class="lg:col-span-7 ui-tray rounded-[24px] p-2">
      <div class="ui-sheet rounded-[18px] p-5 h-full flex flex-col justify-between gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-brand-700">Platform Telemetry</p>
            <h3 class="font-display font-bold text-base sm:text-lg text-ink">Daily Order &amp; Revenue Trajectory</h3>
          </div>
          <div class="flex items-center gap-2 flex-wrap">
            <!-- Metric Toggle -->
            <div class="inline-flex p-0.5 rounded-xl bg-canvas border border-emerald-950/10 text-[11px] font-semibold">
              <button type="button" id="chart-metric-orders" onclick="setChartMetric('orders')" class="px-2.5 py-1.5 rounded-lg bg-white text-ink shadow-micro font-bold transition">Orders</button>
              <button type="button" id="chart-metric-revenue" onclick="setChartMetric('revenue')" class="px-2.5 py-1.5 rounded-lg text-inkSecondary hover:text-ink transition">Revenue</button>
            </div>
            <!-- Window Toggle -->
            <div class="inline-flex p-0.5 rounded-xl bg-canvas border border-emerald-950/10 text-[11px] font-semibold">
              <button type="button" id="chart-days-7" onclick="changeTrendWindow(7)" class="px-2.5 py-1.5 rounded-lg bg-brand-700 text-white font-bold transition">7D</button>
              <button type="button" id="chart-days-30" onclick="changeTrendWindow(30)" class="px-2.5 py-1.5 rounded-lg text-inkSecondary hover:text-ink transition">30D</button>
            </div>
          </div>
        </div>

        <!-- Hover Readout Bar -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-canvas border border-emerald-950/10 text-xs">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-brand-600"></span>
            <span id="chart-readout-date" class="font-mono font-semibold text-ink">Last 7 days window</span>
          </div>
          <div class="flex items-center gap-4 font-mono text-[11px]">
            <span>Orders: <strong id="chart-readout-orders" class="text-ink">0</strong></span>
            <span>Stays: <strong id="chart-readout-bookings" class="text-ink">0</strong></span>
            <span>GMV: <strong id="chart-readout-rev" class="text-brand-700">{{ $currencySymbol ?? '₹' }}0.00</strong></span>
          </div>
        </div>

        <!-- SVG Bar Chart -->
        <div id="sa-trend-chart-wrap" class="w-full min-h-[210px] flex items-end" aria-label="Platform daily orders and revenue bar chart">
          <div class="w-full h-[200px] flex items-center justify-center text-xs text-inkMuted">Loading telemetry chart...</div>
        </div>

        <!-- Infrastructure Pulse Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-3 border-t border-emerald-950/10 text-[11px]">
          <div class="p-2.5 rounded-xl bg-canvas">
            <span class="block text-[10px] font-mono text-inkMuted uppercase">Room Occupancy</span>
            <strong id="pulse-occupancy" class="font-mono text-sm text-ink">0 / 0</strong>
          </div>
          <div class="p-2.5 rounded-xl bg-canvas">
            <span class="block text-[10px] font-mono text-inkMuted uppercase">Open Tickets</span>
            <strong id="pulse-services" class="font-mono text-sm text-amber-700">0</strong>
          </div>
          <div class="p-2.5 rounded-xl bg-canvas">
            <span class="block text-[10px] font-mono text-inkMuted uppercase">Active Staff</span>
            <strong id="pulse-staff" class="font-mono text-sm text-ink">0</strong>
          </div>
          <div class="p-2.5 rounded-xl bg-canvas">
            <span class="block text-[10px] font-mono text-inkMuted uppercase">Partner Links</span>
            <strong id="pulse-partners" class="font-mono text-sm text-brand-700">0</strong>
          </div>
        </div>
      </div>
    </div>

    <!-- Right 5 Cols: Order Channel Mix & Plan Adoption -->
    <div class="lg:col-span-5 flex flex-col gap-5">
      <!-- Channel Mix Card -->
      <div class="ui-tray rounded-[24px] p-2">
        <div class="ui-sheet rounded-[18px] p-5 space-y-4">
          <div class="flex items-center justify-between">
            <div>
              <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Order Distribution</p>
              <h3 class="font-display font-bold text-base text-ink">Channel Revenue Split</h3>
            </div>
            <span class="font-mono text-[11px] font-semibold text-inkMuted" id="channel-total-badge">0 orders</span>
          </div>

          <!-- Segmented Progress Bar (Accessible via dl below) -->
          <div class="h-3 w-full rounded-full bg-tray overflow-hidden flex" aria-hidden="true">
            <div id="bar-dinein" class="bg-brand-600 h-full transition-all duration-500" style="width: 34%"></div>
            <div id="bar-roomservice" class="bg-amber-500 h-full transition-all duration-500" style="width: 33%"></div>
            <div id="bar-takeaway" class="bg-emerald-400 h-full transition-all duration-500" style="width: 33%"></div>
          </div>

          <dl class="space-y-2.5 text-xs">
            <div class="flex items-center justify-between">
              <dt class="flex items-center gap-2 text-inkSecondary font-medium">
                <span class="w-2.5 h-2.5 rounded-sm bg-brand-600 shrink-0"></span> Table Dine-In
              </dt>
              <dd class="font-mono text-ink tabular-nums"><span id="mix-dinein-count">0</span> • <strong id="mix-dinein-rev">₹0.00</strong></dd>
            </div>
            <div class="flex items-center justify-between">
              <dt class="flex items-center gap-2 text-inkSecondary font-medium">
                <span class="w-2.5 h-2.5 rounded-sm bg-amber-500 shrink-0"></span> In-Room Dining
              </dt>
              <dd class="font-mono text-ink tabular-nums"><span id="mix-room-count">0</span> • <strong id="mix-room-rev">₹0.00</strong></dd>
            </div>
            <div class="flex items-center justify-between">
              <dt class="flex items-center gap-2 text-inkSecondary font-medium">
                <span class="w-2.5 h-2.5 rounded-sm bg-emerald-400 shrink-0"></span> Self-Pickup Takeaway
              </dt>
              <dd class="font-mono text-ink tabular-nums"><span id="mix-takeaway-count">0</span> • <strong id="mix-takeaway-rev">₹0.00</strong></dd>
            </div>
          </dl>
        </div>
      </div>

      <!-- Subscription Tiers Breakdown Card -->
      <div class="ui-tray rounded-[24px] p-2 flex-1">
        <div class="ui-sheet rounded-[18px] p-5 h-full flex flex-col justify-between gap-3">
          <div class="flex items-center justify-between">
            <div>
              <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">SaaS Monetization</p>
              <h3 class="font-display font-bold text-base text-ink">Subscription Tier Adoption</h3>
            </div>
            <a href="/superadmin/settings?tab=plans" class="text-[11px] font-semibold text-brand-700 hover:underline">Manage Tiers →</a>
          </div>

          <div id="sa-plan-adoption" class="space-y-2.5 text-xs">
            <div class="p-4 text-center text-inkMuted">Loading plan adoption...</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Bottom Operations Deck: Leaderboard + Recent Live Activity -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Left 6 Cols: Top Venues -->
    <div class="lg:col-span-6 ui-tray rounded-[24px] p-2">
      <div class="ui-sheet rounded-[18px] p-5 space-y-4 h-full">
        <div class="flex items-center justify-between">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Performance Leaderboard</p>
            <h3 class="font-display font-bold text-base text-ink">Top Venues by Platform GMV</h3>
          </div>
          <a href="/superadmin/restaurants" class="btn-surface px-3 py-1.5 rounded-lg text-[11px] font-semibold">All Tenants →</a>
        </div>

        <div id="sa-top-venues" class="space-y-2">
          <div class="p-6 text-center text-xs text-inkMuted">Loading venue leaderboard...</div>
        </div>
      </div>
    </div>

    <!-- Right 6 Cols: Live Activity Feed -->
    <div class="lg:col-span-6 ui-tray rounded-[24px] p-2">
      <div class="ui-sheet rounded-[18px] p-5 space-y-4 h-full">
        <div class="flex items-center justify-between">
          <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-inkMuted">Realtime Stream</p>
            <h3 class="font-display font-bold text-base text-ink">Recent Network Activity</h3>
          </div>
          <a href="/superadmin/activity" class="btn-surface px-3 py-1.5 rounded-lg text-[11px] font-semibold">Full Monitor →</a>
        </div>

        <div id="sa-recent-feed" class="space-y-2">
          <div class="p-6 text-center text-xs text-inkMuted">Loading live activity...</div>
        </div>
      </div>
    </div>
  </section>
</div>

<script>
  let overviewStats = null;
  let chartMetric = 'orders';
  let currentDays = 7;

  document.addEventListener('DOMContentLoaded', () => {
    loadDashboardStats(7);
  });

  function changeTrendWindow(days) {
    currentDays = days;
    document.getElementById('chart-days-7').className = days === 7
      ? 'px-2.5 py-1.5 rounded-lg bg-brand-700 text-white font-bold transition'
      : 'px-2.5 py-1.5 rounded-lg text-inkSecondary hover:text-ink transition';
    document.getElementById('chart-days-30').className = days === 30
      ? 'px-2.5 py-1.5 rounded-lg bg-brand-700 text-white font-bold transition'
      : 'px-2.5 py-1.5 rounded-lg text-inkSecondary hover:text-ink transition';
    loadDashboardStats(days);
  }

  function setChartMetric(metric) {
    chartMetric = metric;
    document.getElementById('chart-metric-orders').className = metric === 'orders'
      ? 'px-2.5 py-1.5 rounded-lg bg-white text-ink shadow-micro font-bold transition'
      : 'px-2.5 py-1.5 rounded-lg text-inkSecondary hover:text-ink transition';
    document.getElementById('chart-metric-revenue').className = metric === 'revenue'
      ? 'px-2.5 py-1.5 rounded-lg bg-white text-ink shadow-micro font-bold transition'
      : 'px-2.5 py-1.5 rounded-lg text-inkSecondary hover:text-ink transition';
    if (overviewStats) renderTrendChart(overviewStats);
  }

  async function loadDashboardStats(days = currentDays) {
    const icon = document.getElementById('overview-refresh-icon');
    if (icon) icon.classList.add('animate-spin');

    try {
      const res = await fetch('/api/superadmin/stats?days=' + encodeURIComponent(days), {
        headers: window.getAuthHeader(),
        cache: 'no-store'
      });
      const json = await res.json();
      if (!res.ok || !json.success || !json.data) {
        throw new Error(json.error?.message || 'Unable to load platform stats');
      }

      overviewStats = json.data;
      const s = overviewStats;
      const sym = s.currencySymbol || '₹';

      // KPIs
      document.getElementById('kpi-mrr').textContent = window.formatMoney(s.mrr || 0, sym);
      document.getElementById('kpi-paid-tenants').textContent = s.paidTenants ?? 0;
      document.getElementById('kpi-free-tenants').textContent = s.freeTenants ?? 0;
      document.getElementById('kpi-halfyearly').textContent = '6m: ' + window.formatMoney(s.halfYearlyPotential || 0, sym);

      document.getElementById('kpi-gmv').textContent = window.formatMoney(s.nonCancelledGmv ?? s.platformRevenue ?? 0, sym);
      document.getElementById('kpi-settled-rev').textContent = window.formatMoney(s.platformRevenue || 0, sym);
      document.getElementById('kpi-gateway-badge').textContent = s.paymentGatewayMode || 'manual';

      document.getElementById('kpi-orders').textContent = s.totalOrders ?? 0;
      document.getElementById('kpi-active-orders').textContent = s.activeOrders ?? 0;
      document.getElementById('kpi-active-stays').textContent = s.activeBookingsCount ?? 0;
      document.getElementById('kpi-bookings').textContent = s.totalBookings ?? 0;

      document.getElementById('kpi-tenants').textContent = s.totalTenants ?? 0;
      document.getElementById('kpi-hotels').textContent = s.totalHotels ?? 0;
      document.getElementById('kpi-restaurants').textContent = s.totalRestaurants ?? 0;
      document.getElementById('kpi-rooms').textContent = s.activeRooms ?? 0;
      document.getElementById('kpi-tables').textContent = s.activeTables ?? 0;

      // Infrastructure Pulse
      document.getElementById('pulse-occupancy').textContent = `${s.occupiedRoomsCount ?? 0} / ${s.activeRooms ?? 0}`;
      document.getElementById('pulse-services').textContent = s.openServiceRequestsCount ?? 0;
      document.getElementById('pulse-staff').textContent = s.staffCount ?? 0;
      document.getElementById('pulse-partners').textContent = s.partnerLinksCount ?? 0;

      renderAlerts(s.alerts || []);
      renderTrendChart(s);
      renderChannelMix(s);
      renderPlanAdoption(s);
      renderTopVenues(s);
      renderRecentActivity(s);
    } catch (err) {
      console.error(err);
      window.showToast?.(err.message || 'Failed to load platform overview', 'error');
    } finally {
      if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 350);
    }
  }

  function renderAlerts(alerts) {
    const tray = document.getElementById('sa-alerts-tray');
    const list = document.getElementById('sa-alerts-list');
    if (!alerts.length) {
      tray.classList.add('hidden');
      return;
    }
    tray.classList.remove('hidden');
    list.innerHTML = alerts.map(a => {
      const tone = a.severity === 'warning'
        ? 'bg-amber-50 border-amber-200 text-amber-900'
        : (a.severity === 'info' ? 'bg-sky-50 border-sky-200 text-sky-900' : 'bg-white border-emerald-950/10 text-ink');
      return `
        <a href="${window.escHtml(a.href || '/superadmin')}" class="flex items-start gap-2.5 p-3 rounded-xl border ${tone} hover:shadow-micro transition">
          <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
          <div class="min-w-0">
            <p class="text-xs font-bold truncate">${window.escHtml(a.title)}</p>
            <p class="text-[11px] opacity-80 truncate">${window.escHtml(a.detail)}</p>
          </div>
        </a>
      `;
    }).join('');
    if (window.lucide) lucide.createIcons();
  }

  function renderTrendChart(s) {
    const wrap = document.getElementById('sa-trend-chart-wrap');
    const points = s.dailyTrend || [];
    const sym = s.currencySymbol || '₹';
    if (!points.length) {
      wrap.innerHTML = '<div class="w-full h-[200px] flex items-center justify-center text-xs text-inkMuted">No activity in this window.</div>';
      return;
    }

    const totalOrders = points.reduce((acc, p) => acc + p.orders, 0);
    const totalBookings = points.reduce((acc, p) => acc + p.bookings, 0);
    const totalRev = points.reduce((acc, p) => acc + p.revenue, 0);
    updateReadout(`Last ${points.length} days total`, totalOrders, totalBookings, totalRev, sym);

    const maxVal = Math.max(1, ...points.map(p => chartMetric === 'revenue' ? p.revenue : p.orders));
    const svgW = 680;
    const svgH = 200;
    const padL = 10;
    const padR = 10;
    const padT = 18;
    const padB = 28;
    const plotW = svgW - padL - padR;
    const plotH = svgH - padT - padB;
    const step = plotW / points.length;
    const barW = Math.min(34, Math.max(8, step * 0.56));

    const gridLines = [0.25, 0.5, 0.75, 1].map(frac => {
      const y = (padT + plotH - frac * plotH).toFixed(1);
      return `<line x1="${padL}" y1="${y}" x2="${svgW - padR}" y2="${y}" stroke="rgba(6,40,30,0.08)" stroke-dasharray="3 3" />`;
    }).join('');

    const bars = points.map((p, idx) => {
      const val = chartMetric === 'revenue' ? p.revenue : p.orders;
      const ratio = val / maxVal;
      const h = val > 0 ? Math.max(6, ratio * plotH) : 3;
      const x = (padL + idx * step + (step - barW) / 2).toFixed(1);
      const y = (padT + plotH - h).toFixed(1);
      const showLabel = points.length <= 10 || idx === 0 || idx === points.length - 1 || idx % 5 === 0;
      const fill = val > 0 ? 'url(#saBarGrad)' : '#DDE7E2';

      return `
        <g class="cursor-pointer group" tabindex="0"
           onmouseenter="updateReadout('${window.escHtml(p.date)}', ${p.orders}, ${p.bookings}, ${p.revenue}, '${window.escHtml(sym)}')"
           onfocus="updateReadout('${window.escHtml(p.date)}', ${p.orders}, ${p.bookings}, ${p.revenue}, '${window.escHtml(sym)}')">
          <rect x="${(padL + idx * step).toFixed(1)}" y="${padT}" width="${step.toFixed(1)}" height="${plotH}" fill="transparent" />
          <rect x="${x}" y="${y}" width="${barW.toFixed(1)}" height="${h.toFixed(1)}" rx="5" fill="${fill}" class="transition-opacity group-hover:opacity-80" />
          ${showLabel ? `<text x="${(padL + idx * step + step / 2).toFixed(1)}" y="${svgH - 8}" text-anchor="middle" fill="#647871" font-family="JetBrains Mono, monospace" font-size="10">${window.escHtml(p.label)}</text>` : ''}
        </g>
      `;
    }).join('');

    wrap.innerHTML = `
      <svg viewBox="0 0 ${svgW} ${svgH}" class="w-full h-[210px] overflow-visible" role="img" aria-label="Bar chart of ${chartMetric} over ${points.length} days">
        <defs>
          <linearGradient id="saBarGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#067A59" />
            <stop offset="100%" stop-color="#064E3B" />
          </linearGradient>
        </defs>
        ${gridLines}
        <line x1="${padL}" y1="${padT + plotH}" x2="${svgW - padR}" y2="${padT + plotH}" stroke="rgba(6,40,30,0.14)" />
        ${bars}
      </svg>
    `;
  }

  function updateReadout(label, orders, bookings, rev, sym) {
    document.getElementById('chart-readout-date').textContent = label;
    document.getElementById('chart-readout-orders').textContent = orders;
    document.getElementById('chart-readout-bookings').textContent = bookings;
    document.getElementById('chart-readout-rev').textContent = window.formatMoney(rev, sym);
  }

  function renderChannelMix(s) {
    const sym = s.currencySymbol || '₹';
    const mix = s.orderMix || {};
    const d = mix.dine_in || { count: 0, revenue: 0 };
    const r = mix.room_service || { count: 0, revenue: 0 };
    const t = mix.takeaway || { count: 0, revenue: 0 };
    const total = Math.max(1, d.count + r.count + t.count);

    document.getElementById('channel-total-badge').textContent = `${d.count + r.count + t.count} total`;
    document.getElementById('bar-dinein').style.width = `${(d.count / total) * 100}%`;
    document.getElementById('bar-roomservice').style.width = `${(r.count / total) * 100}%`;
    document.getElementById('bar-takeaway').style.width = `${(t.count / total) * 100}%`;

    document.getElementById('mix-dinein-count').textContent = d.count;
    document.getElementById('mix-dinein-rev').textContent = window.formatMoney(d.revenue, sym);
    document.getElementById('mix-room-count').textContent = r.count;
    document.getElementById('mix-room-rev').textContent = window.formatMoney(r.revenue, sym);
    document.getElementById('mix-takeaway-count').textContent = t.count;
    document.getElementById('mix-takeaway-rev').textContent = window.formatMoney(t.revenue, sym);
  }

  function renderPlanAdoption(s) {
    const box = document.getElementById('sa-plan-adoption');
    const plans = s.planBreakdown || [];
    const sym = s.currencySymbol || '₹';
    if (!plans.length) {
      box.innerHTML = '<div class="p-4 text-center text-inkMuted">No subscription plans configured.</div>';
      return;
    }

    const totalSubs = Math.max(1, plans.reduce((acc, p) => acc + (p.subscriber_count || 0), 0));
    box.innerHTML = plans.map(p => {
      const pct = Math.round(((p.subscriber_count || 0) / totalSubs) * 100);
      return `
        <div class="p-2.5 rounded-xl bg-canvas border border-emerald-950/5 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-semibold text-ink">${window.escHtml(p.tier)} <span class="font-mono text-[10px] text-inkMuted">• ${window.escHtml(p.business_type)} (${window.escHtml(sym)}${window.formatPlanPrice(p.price)}/mo)</span></span>
            <span class="font-mono font-bold text-brand-700">${p.subscriber_count} venue${p.subscriber_count === 1 ? '' : 's'}</span>
          </div>
          <div class="h-1.5 w-full rounded-full bg-tray overflow-hidden">
            <div class="h-full rounded-full bg-brand-600 transition-all" style="width: ${pct}%"></div>
          </div>
        </div>
      `;
    }).join('');
  }

  function renderTopVenues(s) {
    const box = document.getElementById('sa-top-venues');
    const venues = s.topVenues || [];
    const sym = s.currencySymbol || '₹';
    if (!venues.length) {
      box.innerHTML = '<div class="p-6 text-center text-xs text-inkMuted">No active property data yet.</div>';
      return;
    }

    box.innerHTML = venues.map((v, i) => `
      <a href="/superadmin/restaurants?inspect=${encodeURIComponent(v.id)}" class="flex items-center justify-between gap-3 p-3 rounded-xl bg-canvas hover:bg-tray/70 border border-emerald-950/5 transition group">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-7 h-7 rounded-lg bg-white border border-emerald-950/10 font-mono text-xs font-bold text-brand-700 flex items-center justify-center shrink-0">#${i + 1}</span>
          <div class="min-w-0">
            <p class="text-xs font-bold text-ink truncate group-hover:text-brand-700 transition">${window.escHtml(v.restaurantName)}</p>
            <p class="font-mono text-[10px] text-inkMuted truncate">@${window.escHtml(v.username)} • ${window.escHtml(v.planTier)} • ${v.orders} orders</p>
          </div>
        </div>
        <div class="text-right shrink-0">
          <p class="font-mono text-xs font-bold text-ink tabular-nums">${window.formatMoney(v.revenue, sym)}</p>
          <p class="text-[10px] text-inkMuted">${v.businessType === 'HOTEL' ? v.rooms + ' rooms' : v.tables + ' tables'}</p>
        </div>
      </a>
    `).join('');
  }

  function renderRecentActivity(s) {
    const box = document.getElementById('sa-recent-feed');
    const items = s.recentActivity || [];
    const sym = s.currencySymbol || '₹';
    if (!items.length) {
      box.innerHTML = '<div class="p-6 text-center text-xs text-inkMuted">No orders or bookings recorded yet.</div>';
      return;
    }

    box.innerHTML = items.map(item => {
      const badge = item.kind === 'booking'
        ? '<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-mono text-[9px] font-bold">STAY</span>'
        : (item.orderType === 'room_service'
            ? '<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-mono text-[9px] font-bold">ROOM</span>'
            : (item.orderType === 'takeaway'
                ? '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[9px] font-bold">PICKUP</span>'
                : '<span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 font-mono text-[9px] font-bold">DINE</span>'));
      const subOrigin = item.hotelName && item.kind === 'order'
        ? `${item.venueName} ← ${item.hotelName}`
        : (item.kind === 'booking' ? `${item.venueName} • ${item.hotelName}` : item.venueName);

      return `
        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-canvas border border-emerald-950/5">
          <div class="min-w-0">
            <div class="flex items-center gap-1.5 flex-wrap">
              ${badge}
              <span class="text-xs font-bold text-ink truncate">${window.escHtml(subOrigin)}</span>
            </div>
            <p class="font-mono text-[10px] text-inkMuted mt-0.5 truncate">${window.escHtml(item.context)} • ${window.escHtml(item.status)} • ${window.timeAgo(item.createdAt)}</p>
          </div>
          <span class="font-mono text-xs font-bold text-ink shrink-0 tabular-nums">${window.formatMoney(item.amount, sym)}</span>
        </div>
      `;
    }).join('');
  }
</script>
@endsection
