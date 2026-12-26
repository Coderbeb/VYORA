@extends('layouts.app')

@section('title', $area->name . ' — ' . $hotel->restaurant_name)

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[var(--bg-base)]">
  <div class="w-full max-w-md bg-[var(--bg-surface)] border border-[var(--border)] rounded-[var(--radius-xl)] shadow-[var(--shadow-lg)] p-6 sm:p-8 space-y-5">
    <div class="text-center space-y-1.5">
      <span class="inline-block px-3 py-1 rounded-full bg-[var(--accent-glow)] text-[var(--accent)] text-[10px] font-bold uppercase tracking-wider">
        {{ ucfirst($area->area_type) }} Service
      </span>
      <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[var(--text-primary)]">{{ $hotel->restaurant_name }}</h1>
      <p class="text-xs text-[var(--text-secondary)]">Ordering from <strong>{{ $area->name }}</strong>. Enter your active room number to link orders to your stay.</p>
    </div>

    @if(!empty($error))
      <div class="p-3 rounded-[var(--radius-md)] bg-red-50 border border-red-200 text-xs font-medium text-red-700">
        {{ $error }}
      </div>
    @endif

    <form method="GET" action="{{ request()->url() }}" class="space-y-4">
      <div>
        <label for="roomNumber" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">Your Room Number</label>
        <input type="text" id="roomNumber" name="roomNumber" required placeholder="e.g. 101"
               class="w-full px-3.5 py-2.5 min-h-[44px] text-sm bg-[var(--bg-base)] border border-[var(--border)] rounded-[var(--radius-md)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent)]">
      </div>
      <button type="submit"
              class="w-full py-2.5 min-h-[44px] rounded-[var(--radius-md)] bg-[var(--accent)] hover:bg-[var(--accent-hover)] text-white text-sm font-bold transition cursor-pointer">
        Continue to Dining &amp; Services
      </button>
    </form>
  </div>
</div>
@endsection
