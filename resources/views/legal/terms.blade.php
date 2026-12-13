<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  @php
    $brandName = $settings['platform_name'] ?? 'Vyora';
    $supportEmail = $settings['support_email'] ?? 'support@vyora.app';
    $supportPhone = $settings['support_phone'] ?? '';
  @endphp
  <title>Terms of Service — {{ $brandName }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas saas-grid text-ink font-sans antialiased">
  <header class="bg-white/95 backdrop-blur-md border-b border-emerald-950/10 sticky top-0 z-30">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-4">
      <a href="/" class="flex items-center gap-2.5">
        <x-vyora-logo size="xs" />
        <span class="font-display font-bold text-lg tracking-[-0.03em] text-ink">{{ $brandName }}</span>
      </a>
      <nav class="flex items-center gap-4 text-xs font-semibold text-inkSecondary">
        <a href="/policy" class="hover:text-brand-700 transition-colors">Privacy Policy</a>
        <a href="/" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold">Back to Home</a>
      </nav>
    </div>
  </header>

  <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <div class="ui-tray rounded-[26px] p-2 shadow-layer-1">
    <div class="ui-sheet rounded-[20px] p-6 sm:p-10 space-y-8">
      <div class="border-b border-emerald-950/10 pb-6">
        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Legal</p>
        <h1 class="font-display font-bold text-3xl sm:text-4xl text-ink mt-1">Terms of Service</h1>
        <p class="text-xs text-inkMuted mt-2">Last updated: {{ date('F j, Y') }}</p>
      </div>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">1. Acceptance of Terms</h2>
        <p>By accessing or using {{ $brandName }} (our Hospitality Operating System covering Hotel Property Management, In-Room QR Services, Restaurant POS, Kitchen Display System, Takeaway Ordering, and SaaS dashboards), you agree to be bound by these Terms of Service. If you are using {{ $brandName }} on behalf of a hotel, restaurant, or hospitality business, you represent that you have authority to bind that entity.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">2. Venue Accounts &amp; Staff Access</h2>
        <p>Venue owners are responsible for safeguarding account passwords, staff PINs, and API credentials. QR ordering links for dining tables and hotel rooms are cryptographically signed to prevent tampering. You must not attempt to bypass authentication, rate limits, or tenant isolation controls.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">3. Subscriptions, Billing &amp; Auto-Fallback</h2>
        <p>Paid subscription plans are billed on a Monthly or Half-Yearly cycle as selected at checkout. Upon successful payment verification, the upgraded plan is activated immediately for your account. If a paid subscription is not renewed before its expiration date, your account will automatically fall back to the Free tier at the end of the billing duration.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">4. Payments &amp; Razorpay Processing</h2>
        <p>Online payments on {{ $brandName }} are processed securely through Razorpay:</p>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>Platform Subscriptions:</strong> Plan upgrades and renewals are paid directly to {{ $brandName }} via Razorpay.</li>
          <li><strong>Customer Orders (Dine-In &amp; Prepaid Takeaway):</strong> When a restaurant or hotel configures its own Razorpay credentials, customer payments are settled directly to that venue's Razorpay merchant account. {{ $brandName }} does not hold or commingle customer order funds between venues.</li>
        </ul>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">5. Cancellations &amp; Refunds</h2>
        <p>For customer food, beverage, or room orders placed at a venue, cancellations and refunds are governed by the respective restaurant or hotel where the order was placed. For {{ $brandName }} SaaS subscriptions, charges for an active billing period are non-refundable once activated, except in cases of verified duplicate billing or technical failure where service was not delivered.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">6. Service Availability &amp; Liability</h2>
        <p>{{ $brandName }} is provided on an "as-is" and "as-available" basis. To the maximum extent permitted by law, {{ $brandName }} is not liable for indirect, incidental, or consequential damages, including loss of revenue or data arising from third-party gateway outages, network interruptions, or venue-side misconfiguration.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed border-t border-gray-100 pt-6">
        <h2 class="font-display font-bold text-xl text-[#111827]">7. Contact Us</h2>
        <p>If you have questions about these Terms of Service, please contact us at <a href="mailto:{{ $supportEmail }}" class="text-[#034d37] font-semibold hover:underline">{{ $supportEmail }}</a>@if(!empty($supportPhone)) or call {{ $supportPhone }}@endif.</p>
      </section>
    </div>
    </div>
  </main>

  <footer class="border-t border-emerald-950/10 bg-white mt-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-inkMuted">
      <span>&copy; {{ date('Y') }} {{ $brandName }} Hospitality. All rights reserved.</span>
      <div class="flex items-center gap-4">
        <a href="/terms" class="text-brand-700 font-semibold">Terms of Service</a>
        <a href="/policy" class="hover:text-ink">Privacy Policy</a>
      </div>
    </div>
  </footer>
</body>
</html>
