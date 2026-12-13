@extends('layouts.app')

@section('title', 'Order Received')

@section('content')
<div class="min-h-screen flex flex-col justify-center items-center p-4 bg-canvas saas-grid text-ink">
  <div class="w-full max-w-md text-center">
    <div class="ui-tray rounded-[26px] p-2 shadow-layer-2">
    <div class="ui-sheet rounded-[20px] p-7 sm:p-8 space-y-6">
      <div class="w-14 h-14 rounded-2xl bg-brand-50 border border-brand-200 text-brand-700 flex items-center justify-center mx-auto shadow-micro">
        <i data-lucide="check-circle" class="w-7 h-7"></i>
      </div>

      <div>
        <h2 class="font-display font-extrabold text-2xl tracking-tight text-ink mb-1">
          Order Placed! <span class="block text-base font-sans font-bold text-brand-700 mt-0.5">ऑर्डर दर्ज हो गया!</span>
        </h2>
        <p class="text-xs text-inkSecondary">Your order has been transmitted directly to the kitchen chefs.</p>
        <p class="text-[11px] text-inkMuted mt-0.5">आपका ऑर्डर सीधा किचन में भेज दिया गया है।</p>
      </div>

      <div class="p-4 rounded-xl bg-canvas border border-emerald-950/10 text-xs text-inkSecondary space-y-2">
        <div class="flex justify-between items-center">
          <span>Dining Table · मेज़:</span>
          <span class="font-mono font-bold text-ink">Table #{{ $tableNumber }}</span>
        </div>
        <div class="flex justify-between items-center">
          <span>Status · स्थिति:</span>
          <span class="font-bold text-amber-700 text-right">
            <span>Cooking in Kitchen</span>
            <span class="block text-[11px] font-semibold text-amber-800">किचन में पक रहा है</span>
          </span>
        </div>
      </div>

      <div class="pt-1">
        <a href="/order/{{ $ownerId }}/{{ $tableNumber }}" class="btn-brand w-full py-3 rounded-xl font-bold text-xs flex items-center justify-center gap-2 min-h-[44px]">
          <i data-lucide="utensils" class="w-4 h-4"></i>
          <span>Return to Digital Menu · मेनू पर लौटें</span>
        </a>
      </div>

      <div class="pt-2 border-t border-emerald-950/10 flex items-center justify-center gap-1.5 text-[11px] text-inkMuted">
        <i data-lucide="check-check" class="w-3.5 h-3.5 text-brand-700"></i>
        <span>Sent directly to kitchen &bull; Thank you for dining with us</span>
      </div>
    </div>
    </div>
  </div>
</div>
@endsection
