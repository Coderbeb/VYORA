@extends('layouts.dashboard')

@section('title', 'Audit Logs — Vyora')
@section('page_title', 'Security & Audit Trail')

@section('dashboard_content')
<div class="space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-[var(--radius-lg)] bg-[var(--bg-surface)] border border-[var(--border)]">
    <div>
      <h2 class="font-serif text-lg font-bold text-[var(--text-primary)]">Critical Action History</h2>
      <p class="text-xs text-[var(--text-secondary)]">Immutable log of staff, QR, settings, password, and operational actions.</p>
    </div>
    <input type="text" id="audit-filter" oninput="loadAuditLogs()" placeholder="Filter action (e.g. qr., staff.)"
           class="px-3 py-2 min-h-[44px] text-xs bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)] sm:w-64">
  </div>

  <div class="rounded-[var(--radius-xl)] bg-[var(--bg-surface)] border border-[var(--border)] overflow-x-auto">
    <table class="w-full text-left text-xs min-w-[680px]">
      <thead class="bg-[var(--bg-base)] border-b border-[var(--border)] text-[var(--text-muted)] uppercase text-[10px] tracking-wider">
        <tr>
          <th class="p-3">Time</th>
          <th class="p-3">Actor</th>
          <th class="p-3">Action</th>
          <th class="p-3">Entity</th>
          <th class="p-3">Reason</th>
          <th class="p-3">IP</th>
        </tr>
      </thead>
      <tbody id="audit-tbody" class="divide-y divide-[var(--border)]">
        <tr><td colspan="6" class="p-8 text-center text-[var(--text-muted)]">Loading audit logs...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', loadAuditLogs);

  function escapeAudit(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }

  async function loadAuditLogs() {
    const q = (document.getElementById('audit-filter').value || '').trim();
    try {
      const res = await fetch('/api/audit-logs' + (q ? `?action=${encodeURIComponent(q)}` : ''), { headers: window.getAuthHeader() });
      const data = await res.json();
      const tbody = document.getElementById('audit-tbody');
      if (!data.success || !data.data || data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-[var(--text-muted)]">No audit events recorded yet.</td></tr>';
        return;
      }
      tbody.innerHTML = data.data.map(l => `
        <tr>
          <td class="p-3 whitespace-nowrap">${l.createdAt ? new Date(l.createdAt).toLocaleString() : '—'}</td>
          <td class="p-3 font-semibold">${escapeAudit(l.actorName)} <span class="text-[10px] text-[var(--text-muted)]">(${escapeAudit(l.actorType)})</span></td>
          <td class="p-3 font-mono text-[11px] text-[var(--accent)]">${escapeAudit(l.action)}</td>
          <td class="p-3">${escapeAudit(l.entityType || '—')}</td>
          <td class="p-3">${escapeAudit(l.reason || '—')}</td>
          <td class="p-3 font-mono text-[10px] text-[var(--text-muted)]">${escapeAudit(l.ipAddress || '—')}</td>
        </tr>
      `).join('');
    } catch (e) {
      console.error(e);
    }
  }
</script>
@endsection
