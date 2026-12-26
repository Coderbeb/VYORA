@extends('layouts.dashboard')
@section('title', 'Guest Feedback — Vyora')
@section('page_title', 'Feedback & Ratings')
@section('dashboard_content')
<div class="space-y-5 max-w-4xl">
  <div class="p-5 rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] flex items-center justify-between">
    <div><h2 class="font-serif text-lg font-bold">Average Guest Rating</h2><p class="text-xs text-[var(--text-secondary)]">Low ratings (1–2★) automatically notify management.</p></div>
    <div id="fb-avg" class="font-serif text-3xl font-bold text-[var(--accent)]">—</div>
  </div>
  <div id="fb-list" class="space-y-3"></div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', loadFb);
  async function loadFb() {
    const r = await fetch('/api/feedback', { headers: window.getAuthHeader() });
    const d = await r.json();
    document.getElementById('fb-avg').textContent = (d.data && d.data.count > 0) ? `${d.data.averageRating} ★` : 'No reviews';
    const items = (d.data && d.data.items) || [];
    document.getElementById('fb-list').innerHTML = items.length === 0 ? '<div class="p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">No feedback submitted yet.</div>'
      : items.map(f => `<div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border ${f.flagged_followup ? 'border-rose-300' : 'border-[var(--border)]'} space-y-2 text-xs"><div class="flex justify-between"><strong>${f.guest_name || 'Guest'}</strong><span class="font-bold text-amber-600">${'★'.repeat(f.overall_rating)}</span></div><p>${f.comment || ''}</p>${f.staff_response ? `<div class="p-2 rounded bg-emerald-50 text-emerald-800"><strong>Reply:</strong> ${f.staff_response}</div>` : `<button onclick="replyFb('${f.id}')" class="px-3 py-1 rounded border border-[var(--border)] font-semibold cursor-pointer">Reply</button>`}</div>`).join('');
  }
  async function replyFb(id) {
    const staff_response = prompt('Enter your response:'); if (!staff_response) return;
    await fetch(`/api/feedback/${id}/respond`, { method: 'PUT', headers: { ...window.getAuthHeader(), 'Content-Type': 'application/json' }, body: JSON.stringify({ staff_response }) });
    loadFb();
  }
</script>
@endsection
