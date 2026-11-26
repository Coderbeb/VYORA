@props([
    'id',
    'name' => null,
    'value' => '',
    'required' => false,
    'placeholder' => '9876543210',
    'autocomplete' => 'tel-national',
    'variant' => 'base',
    'oninput' => '',
    'inputClass' => '',
])

@php
    $digits = preg_replace('/\D+/', '', (string) $value);
    if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    }
    $digits = substr($digits, 0, 10);

    $wrapperClasses = $variant === 'canvas'
        ? 'flex items-center w-full rounded-xl bg-canvas border border-emerald-950/15 focus-within:border-brand-700 focus-within:bg-white overflow-hidden transition-all shadow-tray-inset'
        : 'flex items-center w-full rounded-[var(--radius-sm)] bg-[var(--bg-base)] border border-[var(--border)] focus-within:border-[var(--accent)] overflow-hidden transition';

    $prefixClasses = $variant === 'canvas'
        ? 'px-3 py-2.5 text-sm font-bold text-inkSecondary bg-emerald-950/5 border-r border-emerald-950/10 select-none shrink-0 font-mono'
        : 'px-3 py-2 text-xs sm:text-sm font-bold text-[var(--text-secondary)] bg-black/5 border-r border-[var(--border)] select-none shrink-0 font-mono';

    $fieldClasses = $variant === 'canvas'
        ? 'w-full px-3 py-2.5 text-sm bg-transparent outline-none text-ink font-medium font-mono tracking-wide'
        : 'w-full px-3 py-2 text-xs sm:text-sm bg-transparent outline-none text-[var(--text-primary)] font-medium font-mono tracking-wide';
@endphp

<div class="{{ $wrapperClasses }}">
  <span class="{{ $prefixClasses }}">+91</span>
  <input
    type="tel"
    id="{{ $id }}"
    @if($name) name="{{ $name }}" @endif
    value="{{ $digits }}"
    @if($required) required @endif
    inputmode="numeric"
    maxlength="10"
    pattern="[0-9]{10}"
    title="Enter a valid 10-digit mobile number"
    autocomplete="{{ $autocomplete }}"
    placeholder="{{ $placeholder }}"
    oninput="window.vyoraSanitizePhoneInput(this); {{ $oninput }}"
    class="{{ $fieldClasses }} {{ $inputClass }}"
  />
</div>

@once
<script>
  window.vyoraNormalizePhone10 = function(raw) {
    let digits = String(raw || '').replace(/\D/g, '');
    if (digits.length > 10 && digits.startsWith('91')) {
      digits = digits.slice(2);
    }
    return digits.slice(0, 10);
  };
  window.vyoraSanitizePhoneInput = function(el) {
    if (!el) return;
    const clean = window.vyoraNormalizePhone10(el.value);
    if (el.value !== clean) el.value = clean;
  };
  window.vyoraSetPhoneValue = function(id, raw) {
    const el = document.getElementById(id);
    if (el) el.value = window.vyoraNormalizePhone10(raw);
  };
  window.vyoraGetPhoneValue = function(id) {
    const el = document.getElementById(id);
    if (!el) return '';
    const digits = window.vyoraNormalizePhone10(el.value);
    return digits ? ('+91 ' + digits) : '';
  };
</script>
@endonce
