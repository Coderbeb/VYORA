<?php

use App\Models\Owner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('subscriptions:expire', function () {
    $count = 0;
    Owner::with('plan')
        ->whereNotNull('subscription_expires_at')
        ->where('subscription_expires_at', '<=', now())
        ->chunkById(100, function ($owners) use (&$count) {
            foreach ($owners as $owner) {
                if ($owner->syncSubscriptionExpiry()) {
                    $count++;
                }
            }
        });
    $this->info("Downgraded {$count} expired subscription(s) to FREE.");
})->purpose('Automatically downgrade expired paid subscriptions to FREE plan');

Schedule::command('subscriptions:expire')->daily();
