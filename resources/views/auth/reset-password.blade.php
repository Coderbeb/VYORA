@extends('layouts.app')

@section('title', 'Set New Password — Vyora')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[var(--bg-base)]">
  <div class="w-full max-w-md bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-[var(--shadow-lg)] p-6 sm:p-8 space-y-6">
    <div class="text-center space-y-2">
      <h1 class="font-serif text-3xl font-bold text-[var(--text-primary)]">Set New Password</h1>
      <p class="text-xs text-[var(--text-secondary)]">Choose a new password for your Vyora account. All previous sessions will be signed out.</p>
    </div>

    <div id="reset-alert" class="hidden p-3 rounded-[var(--radius-md)] text-xs font-medium"></div>

    <form onsubmit="submitResetPassword(event)" class="space-y-4">
      <input type="hidden" id="reset-token" value="{{ $token }}">
      <div>
        <label for="reset-email" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">Email Address</label>
        <input type="email" id="reset-email" required value="{{ $email }}"
               class="w-full px-3.5 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent)]">
      </div>
      <div>
        <label for="reset-password" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">New Password (min. 6 characters)</label>
        <input type="password" id="reset-password" required minlength="6"
               class="w-full px-3.5 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent)]">
      </div>
      <div>
        <label for="reset-password-confirm" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">Confirm New Password</label>
        <input type="password" id="reset-password-confirm" required minlength="6"
               class="w-full px-3.5 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent)]">
      </div>
      <button type="submit" id="reset-btn"
              class="w-full py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white text-sm font-bold transition cursor-pointer">
        Update Password
      </button>
    </form>

    <div class="text-center">
      <a href="/auth/login" class="text-xs font-semibold text-[var(--accent)] hover:underline">Back to Sign In</a>
    </div>
  </div>
</div>

<script>
  async function submitResetPassword(e) {
    e.preventDefault();
    const btn = document.getElementById('reset-btn');
    const alertEl = document.getElementById('reset-alert');
    const email = document.getElementById('reset-email').value.trim();
    const token = document.getElementById('reset-token').value;
    const password = document.getElementById('reset-password').value;
    const confirm = document.getElementById('reset-password-confirm').value;

    if (password !== confirm) {
      alertEl.className = 'p-3 rounded-[var(--radius-md)] text-xs font-medium bg-red-50 border border-red-200 text-red-700';
      alertEl.textContent = 'Passwords do not match.';
      alertEl.classList.remove('hidden');
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Updating...';
    alertEl.classList.add('hidden');

    try {
      const res = await fetch('/api/auth/reset-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ email, token, password })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        alertEl.className = 'p-3 rounded-[var(--radius-md)] text-xs font-medium bg-emerald-50 border border-emerald-200 text-emerald-800';
        alertEl.textContent = data.message || 'Password updated! Redirecting to login...';
        alertEl.classList.remove('hidden');
        setTimeout(() => { window.location.href = '/auth/login'; }, 1500);
      } else {
        alertEl.className = 'p-3 rounded-[var(--radius-md)] text-xs font-medium bg-red-50 border border-red-200 text-red-700';
        alertEl.textContent = (data.error && data.error.message) || 'Invalid or expired reset link.';
        alertEl.classList.remove('hidden');
      }
    } catch (err) {
      alertEl.className = 'p-3 rounded-[var(--radius-md)] text-xs font-medium bg-red-50 border border-red-200 text-red-700';
      alertEl.textContent = 'Network error. Please try again.';
      alertEl.classList.remove('hidden');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Update Password';
    }
  }
</script>
@endsection
