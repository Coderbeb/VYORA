@extends('layouts.dashboard')

@section('title', 'Notifications — Vyora')
@section('page_title', 'Notification Center')

@section('dashboard_content')
<div class="max-w-4xl space-y-5">
  <div class="flex items-center justify-between p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div>
      <h2 class="font-serif text-lg font-bold text-[var(--text-primary)]">Alerts &amp; Updates</h2>
      <p class="text-xs text-[var(--text-secondary)]">Unread: <strong id="notif-unread-count">0</strong></p>
    </div>
    <button onclick="markAllNotificationsRead()" class="px-4 py-2 min-h-[44px] rounded-[var(--radius-md)] border border-[var(--border)] hover:bg-[var(--bg-hover)] text-xs font-bold text-[var(--text-primary)] transition cursor-pointer">
      Mark All Read
    </button>
  </div>

  <div id="notif-list" class="space-y-3">
    <div class="p-8 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">Loading notifications...</div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadNotifications);

  async function loadNotifications() {
    try {
      const res = await fetch('/api/notifications', { headers: window.getAuthHeader() });
      const data = await res.json();
      if (!data.success) return;

      document.getElementById('notif-unread-count').textContent = data.data.unreadCount || 0;
      const list = document.getElementById('notif-list');
      const items = data.data.notifications || [];
      if (items.length === 0) {
        list.innerHTML = '<div class="p-10 text-center text-xs text-[var(--text-muted)] rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)]">No notifications yet.</div>';
        return;
      }

      list.innerHTML = items.map(n => `
        <div class="p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border ${n.isRead ? 'border-[var(--border)]' : 'border-[var(--accent)]'} flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              ${n.isRead ? '' : '<span class="w-2 h-2 rounded-full bg-[var(--accent)] shrink-0"></span>'}
              <h3 class="text-sm font-bold text-[var(--text-primary)]">${escapeHtml(n.title)}</h3>
            </div>
            <p class="text-xs text-[var(--text-secondary)] mt-1">${escapeHtml(n.message)}</p>
            <p class="text-[11px] text-[var(--text-muted)] mt-1.5">${n.createdAt ? new Date(n.createdAt).toLocaleString() : ''}</p>
          </div>
          ${n.isRead ? '' : `<button onclick="markOneRead('${n.id}')" class="px-3 py-1.5 text-[11px] font-bold rounded-[var(--radius-sm)] border border-[var(--border)] hover:bg-[var(--bg-hover)] shrink-0 cursor-pointer">Read</button>`}
        </div>
      `).join('');
    } catch (e) {
      console.error(e);
    }
  }

  function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }

  async function markOneRead(id) {
    await fetch(`/api/notifications/${id}/read`, { method: 'PUT', headers: window.getAuthHeader() });
    loadNotifications();
  }

  async function markAllNotificationsRead() {
    await fetch('/api/notifications/read-all', { method: 'POST', headers: window.getAuthHeader() });
    loadNotifications();
  }
</script>
@endsection
