@props([
    'size' => 'md',
    'dark' => false,
    'class' => '',
])

@php
    $uid = 'vy_' . \Illuminate\Support\Str::random(6);
    $dims = match ($size) {
        'xs' => 'w-6 h-6 rounded-md',
        'sm' => 'w-8 h-8 rounded-lg',
        'lg' => 'w-10 h-10 rounded-xl',
        'xl' => 'w-12 h-12 rounded-2xl',
        default => 'w-9 h-9 rounded-xl',
    };
    $ring = $dark
        ? 'ring-1 ring-white/25 shadow-sm'
        : 'shadow-[0_1px_2px_rgba(6,40,30,0.12),0_4px_10px_-2px_rgba(6,78,59,0.22)]';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center shrink-0 overflow-hidden {$dims} {$ring} {$class}"]) }} aria-hidden="true">
  <svg viewBox="0 0 40 40" class="w-full h-full block" fill="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
      <linearGradient id="{{ $uid }}-bg" x1="4" y1="2" x2="36" y2="38" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#07825F" />
        <stop offset="55%" stop-color="#064E3B" />
        <stop offset="100%" stop-color="#033124" />
      </linearGradient>
      <linearGradient id="{{ $uid }}-wl" x1="9.5" y1="12" x2="20" y2="31" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#FFFFFF" />
        <stop offset="100%" stop-color="#E6F8F1" />
      </linearGradient>
      <linearGradient id="{{ $uid }}-wr" x1="30.5" y1="12" x2="20" y2="31" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#F2FCF8" />
        <stop offset="100%" stop-color="#C8F2E2" />
      </linearGradient>
      <linearGradient id="{{ $uid }}-gm" x1="20" y1="7.5" x2="20" y2="16.2" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#FFFFFF" />
        <stop offset="45%" stop-color="#A7F3D0" />
        <stop offset="100%" stop-color="#34D399" />
      </linearGradient>
    </defs>
    <rect x="0" y="0" width="40" height="40" rx="10" fill="url(#{{ $uid }}-bg)" />
    <rect x="0.75" y="0.75" width="38.5" height="38.5" rx="9.25" stroke="rgba(255,255,255,0.2)" stroke-width="1.2" />
    <path d="M20 7.6L23.1 11.8L20 16.0L16.9 11.8L20 7.6Z" fill="url(#{{ $uid }}-gm)" />
    <path d="M9.6 12.2C9.4 11.8 9.7 11.4 10.1 11.4H14.2C14.5 11.4 14.8 11.6 14.9 11.9L20 23.6L18.2 29.8L9.6 12.2Z" fill="url(#{{ $uid }}-wl)" />
    <path d="M30.4 12.2C30.6 11.8 30.3 11.4 29.9 11.4H25.8C25.5 11.4 25.2 11.6 25.1 11.9L20 23.6L18.2 29.8C18.9 31.1 21.1 31.1 21.8 29.8L30.4 12.2Z" fill="url(#{{ $uid }}-wr)" />
    <path d="M20 23.6L21.8 29.8C21.1 31.1 18.9 31.1 18.2 29.8L20 23.6Z" fill="#A7F3D0" fill-opacity="0.45" />
  </svg>
</span>
