@extends('layouts.app')

@section('title', 'Bulk QR Tent Cards — ' . $owner->restaurant_name)

@section('content')
<style>
  @media print { .no-print { display: none !important; } body { background: #fff !important; } .qr-card { break-inside: avoid; border: 1px solid #000 !important; } }
</style>
<div class="max-w-5xl mx-auto p-6 space-y-6">
  <div class="no-print flex items-center justify-between p-4 rounded-xl bg-white border border-slate-200">
    <div>
      <h1 class="font-serif text-xl font-bold">{{ $owner->restaurant_name }} — Printable QR Tent Cards</h1>
      <p class="text-xs text-slate-600">All existing printed QR signatures remain valid. Click Print / Save as PDF.</p>
    </div>
    <div class="flex gap-2">
      <a href="/dashboard/tables" class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-300">Back</a>
      <button onclick="window.print()" class="px-5 py-2 text-xs font-bold rounded-lg bg-[#034d37] text-white cursor-pointer">Print / Save PDF</button>
    </div>
  </div>

  <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
    @foreach($tables as $table)
      <div class="qr-card p-5 rounded-xl bg-white border-2 border-emerald-900/20 text-center space-y-2">
        <div class="font-serif font-bold text-lg">{{ $owner->restaurant_name }}</div>
        <div class="text-xs uppercase tracking-widest text-emerald-800 font-bold">Scan to Order</div>
        <img src="{{ $table->qr_code_image_url }}" alt="Table {{ $table->table_number }} QR" class="w-40 h-40 mx-auto">
        <div class="font-mono font-extrabold text-xl">TABLE #{{ $table->table_number }}</div>
        <div class="text-[10px] text-slate-500">Zero app download • Powered by Vyora</div>
      </div>
    @endforeach

    @foreach($rooms as $room)
      <div class="qr-card p-5 rounded-xl bg-white border-2 border-emerald-900/20 text-center space-y-2">
        <div class="font-serif font-bold text-lg">{{ $owner->restaurant_name }}</div>
        <div class="text-xs uppercase tracking-widest text-emerald-800 font-bold">In-Room Dining &amp; Services</div>
        <img src="{{ $room->qr_code_image_url }}" alt="Room {{ $room->room_number }} QR" class="w-40 h-40 mx-auto">
        <div class="font-mono font-extrabold text-xl">ROOM #{{ $room->room_number }}</div>
        <div class="text-[10px] text-slate-500">Scan for menu &amp; concierge • Powered by Vyora</div>
      </div>
    @endforeach
  </div>
</div>
@endsection
