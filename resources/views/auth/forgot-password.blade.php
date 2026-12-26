@extends('layouts.app')

@section('title', 'Forgot Password — Vyora')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[var(--bg-base)]">
  <div class="w-full max-w-md bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-[var(--shadow-lg)] p-6 sm:p-8 space-y-6">
    <div class="text-center space-y-2">
      <h1 class="font-serif text-3xl font-bold text-[var(--text-primary)]">Reset Password</h1>
      <p class="text-xs text-[var(--text-secondary)]">Enter your account email and we'll send you a secure reset link (no OTP needed).</p>
    </div>

    <div id="forgot-alert" class="hidden p-3 rounded-[var(--radius-md)] text-xs font-medium"></div>

    <form onsubmit="submitForgotPassword(event)" class="space-y-4">
      <div>
        <label for="forgot-email" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">Email Address</label>
        <input type="email" id="forgot-email" required placeholder="owner@yourvenue.com"
               class="w-full px-3.5 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent)]">
      </div>
      <button type="submit" id="forgot-btn"
              class="w-full py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white text-sm font-bold transition cursor-pointer">
        Send Reset Link
      </button>
    </form>

    <div class="text-center">
      <a href="/auth/login" class="text-xs font-semibold text-[var(--accent)] hover:underline">Back to Sign In</a>
    </div>
  </div>
</div>

<script>
  async function submitForgotPassword(e) {
    e.preventDefault();
    const btn = document.getElementById('forgot-btn');
    const alertEl = document.getElementById('forgot-alert');
    const email = document.getElementById('forgot-email').value.trim();

    btn.disabled = true;
    btn.textContent = 'Sending...';
    alertEl.classList.add('hidden');

    try {
      const res = await fetch('/api/auth/forgot-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ email })
      });
      const data = await res.json();
      alertEl.className = 'p-3 rounded-[var(--radius-md)] text-xs font-medium bg-emerald-50 border border-emerald-200 text-emerald-800';
      alertEl.textContent = data.message || 'If an account matches that email, a reset link has been sent.';
      alertEl.classList.remove('hidden');
    } catch (err) {
      alertEl.className = 'p-3 rounded-[var(--radius-md)] text-xs font-medium bg-red-50 border border-red-200 text-red-700';
      alertEl.textContent = 'Unable to send reset request right now. Please try again.';
      alertEl.classList.remove('hidden');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Send Reset Link';
    }
  }
</script>
@endsection
