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
  <title>Privacy &amp; Cookie Policy — {{ $brandName }}</title>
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
        <a href="/terms" class="hover:text-brand-700 transition-colors">Terms of Service</a>
        <a href="/" class="btn-surface px-3 py-2 rounded-xl text-xs font-semibold">Back to Home</a>
      </nav>
    </div>
  </header>

  <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <div class="ui-tray rounded-[26px] p-2 shadow-layer-1">
    <div class="ui-sheet rounded-[20px] p-6 sm:p-10 space-y-8">
      <div class="border-b border-emerald-950/10 pb-6">
        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-brand-700">Legal</p>
        <h1 class="font-display font-bold text-3xl sm:text-4xl text-ink mt-1">Privacy &amp; Cookie Policy</h1>
        <p class="text-xs text-inkMuted mt-2">Last updated: {{ date('F j, Y') }}</p>
      </div>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">1. Information We Collect</h2>
        <p>When you use {{ $brandName }}, we collect only the information required to operate hospitality services:</p>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>Venue &amp; Staff Accounts:</strong> Property name, owner name, email, phone number, username, role assignments, and encrypted passwords/PINs.</li>
          <li><strong>Guest &amp; Order Data:</strong> Table or room numbers, ordered items, takeaway contact details (such as name and phone number for pickup tracking), and service requests.</li>
          <li><strong>Payment Metadata:</strong> Razorpay order IDs, payment IDs, transaction status, and timestamps for verification and billing records.</li>
        </ul>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">2. How We Use Information</h2>
        <p>We use this data strictly to provide and secure the {{ $brandName }} platform, including routing orders to kitchen displays, managing hotel folios, generating bills and receipts, verifying Razorpay transactions, and sending subscription renewal notices.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">3. Payment Security (Razorpay)</h2>
        <p>All online card, UPI, and netbanking transactions are processed directly by Razorpay in accordance with PCI-DSS standards. {{ $brandName }} never collects or stores raw card numbers, CVV codes, or UPI PINs.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">4. Cookies &amp; Browser Storage</h2>
        <p>We use essential cookies and browser storage (`localStorage`) for:</p>
        <ul class="list-disc pl-5 space-y-1">
          <li>Keeping venue owners and staff securely signed in (JWT session cookies).</li>
          <li>Remembering your UI preferences (such as theme, sound alerts, and cookie consent acknowledgment).</li>
          <li>Temporary guest cart state during table, in-room, or takeaway ordering.</li>
        </ul>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed">
        <h2 class="font-display font-bold text-xl text-[#111827]">5. Data Protection &amp; Retention</h2>
        <p>Passwords are hashed with bcrypt, API sessions use signed JWT tokens, public QR links use HMAC-SHA256 signatures, and tenant data is isolated per venue. We retain operational and billing records only as long as necessary for service delivery and legal compliance.</p>
      </section>

      <section class="space-y-2 text-sm text-gray-700 leading-relaxed border-t border-gray-100 pt-6">
        <h2 class="font-display font-bold text-xl text-[#111827]">6. Contact Us</h2>
        <p>For privacy inquiries or data requests, contact us at <a href="mailto:{{ $supportEmail }}" class="text-[#034d37] font-semibold hover:underline">{{ $supportEmail }}</a>@if(!empty($supportPhone)) or call {{ $supportPhone }}@endif.</p>
      </section>
    </div>
    </div>
  </main>

  <footer class="border-t border-emerald-950/10 bg-white mt-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-inkMuted">
      <span>&copy; {{ date('Y') }} {{ $brandName }} Hospitality. All rights reserved.</span>
      <div class="flex items-center gap-4">
        <a href="/terms" class="hover:text-ink">Terms of Service</a>
        <a href="/policy" class="text-brand-700 font-semibold">Privacy Policy</a>
      </div>
    </div>
  </footer>
</body>
</html>
